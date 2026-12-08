<?php

namespace App\Http\Controllers;

use DateTime;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Attendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\MetrixKehadiranExport;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class MetrixKehadiranController extends Controller
{

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-metrix-kehadiran')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }


public function index()
{
    return view('dashboard.dashboard-admin.metrix-kehadiran.index');
}

/**
 * Ambil tanggal aktivitas PERTAMA (sepanjang masa, bukan hanya bulan ini) per user.
 * Aktivitas = attendance, sakit approved, cuti approved, atau WFH.
 * Return: [user_id => Carbon (startOfDay) | null]
 */
private function getFirstActivityDates($users)
{
    $userIds = $users->pluck('id')->toArray();
    $karyawanIds = $users->pluck('karyawan_id')->filter()->toArray();

    $firstAttendance = Attendance::whereIn('user_id', $userIds)
        ->selectRaw('user_id, MIN(time_in) as first_date')
        ->groupBy('user_id')
        ->pluck('first_date', 'user_id');

    $firstSakit = \App\Models\PengajuanSakit::whereIn('karyawan_id', $karyawanIds)
        ->where('status', 'approved')
        ->selectRaw('karyawan_id, MIN(start_date) as first_date')
        ->groupBy('karyawan_id')
        ->pluck('first_date', 'karyawan_id');

    $firstCuti = \App\Models\PengajuanCuti::whereIn('karyawan_id', $karyawanIds)
        ->where('status', 'approved')
        ->selectRaw('karyawan_id, MIN(start_date) as first_date')
        ->groupBy('karyawan_id')
        ->pluck('first_date', 'karyawan_id');

    $firstWfh = \App\Models\PengajuanWorkFromHome::whereIn('karyawan_id', $karyawanIds)
        ->selectRaw('karyawan_id, MIN(date) as first_date')
        ->groupBy('karyawan_id')
        ->pluck('first_date', 'karyawan_id');

    $result = [];
    foreach ($users as $user) {
        $candidates = array_filter([
            $firstAttendance[$user->id] ?? null,
            $firstSakit[$user->karyawan_id] ?? null,
            $firstCuti[$user->karyawan_id] ?? null,
            $firstWfh[$user->karyawan_id] ?? null,
        ]);

        $min = null;
        foreach ($candidates as $c) {
            $d = Carbon::parse($c)->startOfDay();
            if ($min === null || $d->lt($min)) {
                $min = $d;
            }
        }
        $result[$user->id] = $min; // null = belum pernah ada aktivitas sama sekali
    }

    return $result;
}

/**
 * True jika tanggal ini SEBELUM aktivitas pertama user (belum mulai aktif).
 */
private function isBeforeFirstActivity(Carbon $date, $firstActivityDate)
{
    // Belum pernah ada aktivitas sama sekali -> semua hari dianggap belum aktif
    if ($firstActivityDate === null) {
        return true;
    }
    return $date->copy()->startOfDay()->lt($firstActivityDate);
}

public function getData(Request $request)
{
    $month = $request->get('month', now()->month);
    $year = $request->get('year', now()->year);
    $searchValue = $request->get('search_value', '');

    $daysInMonth = Carbon::create($year, $month)->daysInMonth;
    $startDate = Carbon::create($year, $month, 1)->startOfDay();
    $endDate = Carbon::create($year, $month, 1)->endOfMonth()->endOfDay();
    $today = now();

    // Load Public Holidays SEKALI untuk semua user
    $publicHolidays = \App\Models\PublicHoliday::where('is_active', true)
        ->whereBetween('date', [$startDate, $endDate])
        ->pluck('holiday_name', 'date')
        ->toArray();

    $users = User::with('karyawan')
        ->whereNotNull('karyawan_id')
        ->whereHas('karyawan', function($query) {
            $query->where('status_resign', false);
        })
        ->get();

    // FILTER SEARCH berdasarkan input dari user
    if (!empty($searchValue)) {
        $searchLower = strtolower($searchValue);
        $users = $users->filter(function($user) use ($searchLower) {
            $nama = strtolower($user->karyawan->nama_lengkap ?? $user->name);
            $nik = strtolower($user->karyawan->nik ?? '');
            return str_contains($nama, $searchLower) || str_contains($nik, $searchLower);
        })->values();
    }

    // Pre-load SEMUA data attendance untuk bulan ini SEKALI
    $userIds = $users->pluck('id')->toArray();
    $karyawanIds = $users->pluck('karyawan_id')->filter()->toArray();

    $firstActivityDates = $this->getFirstActivityDates($users);

    $attendanceData = Attendance::whereIn('user_id', $userIds)
        ->whereBetween('time_in', [$startDate, $endDate])
        ->get()
        ->groupBy(function($item) {
            return $item->user_id . '_' . Carbon::parse($item->time_in)->format('Y-m-d');
        });

    // Pre-load SEMUA data sakit
    $sakitData = \App\Models\PengajuanSakit::whereIn('karyawan_id', $karyawanIds)
        ->where('status', 'approved')
        ->where(function($q) use ($startDate, $endDate) {
            $q->whereBetween('start_date', [$startDate, $endDate])
              ->orWhereBetween('end_date', [$startDate, $endDate])
              ->orWhere(function($q2) use ($startDate, $endDate) {
                  $q2->where('start_date', '<=', $startDate)
                     ->where('end_date', '>=', $endDate);
              });
        })
        ->get()
        ->groupBy('karyawan_id');

    // Pre-load SEMUA data cuti dengan relasi
    $cutiData = \App\Models\PengajuanCuti::whereIn('karyawan_id', $karyawanIds)
        ->where('status', 'approved')
        ->where(function($q) use ($startDate, $endDate) {
            $q->whereBetween('start_date', [$startDate, $endDate])
              ->orWhereBetween('end_date', [$startDate, $endDate])
              ->orWhere(function($q2) use ($startDate, $endDate) {
                  $q2->where('start_date', '<=', $startDate)
                     ->where('end_date', '>=', $endDate);
              });
        })
        ->with('cuti')
        ->get()
        ->groupBy('karyawan_id');

    // Pre-load SEMUA data WFH
    $wfhData = \App\Models\PengajuanWorkFromHome::whereIn('karyawan_id', $karyawanIds)
        ->whereBetween('date', [$startDate, $endDate])
        ->get()
        ->groupBy(function($item) {
            return $item->karyawan_id . '_' . Carbon::parse($item->date)->format('Y-m-d');
        });

    return DataTables::of($users)
        ->addIndexColumn()
        ->addColumn('nik', function($user) {
            return $user->karyawan->nik ?? '-';
        })
        ->addColumn('nama', function($user) {
            return $user->karyawan->nama_lengkap ?? $user->name;
        })
        ->addColumn('kehadiran', function($user) use ($month, $year, $daysInMonth, $publicHolidays, $startDate, $endDate, $attendanceData, $sakitData, $cutiData, $wfhData, $today, $firstActivityDates) {
            $html = '<div>';
            $firstActivityDate = $firstActivityDates[$user->id] ?? null;

            // Pre-calculate sakit dates untuk user ini
            $sakitDates = [];
            if (isset($sakitData[$user->karyawan_id])) {
                foreach ($sakitData[$user->karyawan_id] as $sakit) {
                    $start = Carbon::parse($sakit->start_date)->max($startDate);
                    $end = Carbon::parse($sakit->end_date)->min($endDate);
                    $current = $start->copy();
                    while ($current->lte($end)) {
                        $sakitDates[$current->format('Y-m-d')] = true;
                        $current->addDay();
                    }
                }
            }

            // Pre-calculate cuti dates dengan pengecekan AKUMULASI per tanggal
            $cutiFullDates = [];
            $cutiHalfDates = [];

            if (isset($cutiData[$user->karyawan_id])) {
                foreach ($cutiData[$user->karyawan_id] as $cuti) {
                    $isHalfDay = optional($cuti->cuti)->is_half_day == 1;
                    $start = Carbon::parse($cuti->start_date)->max($startDate);
                    $end = Carbon::parse($cuti->end_date)->min($endDate);
                    $current = $start->copy();

                    while ($current->lte($end)) {
                        $dateStr = $current->format('Y-m-d');

                        if ($isHalfDay) {
                            if (!isset($cutiHalfDates[$dateStr])) {
                                $cutiHalfDates[$dateStr] = 0.5;
                            } else {
                                $cutiHalfDates[$dateStr] += 0.5;
                            }

                            if ($cutiHalfDates[$dateStr] >= 1) {
                                $cutiFullDates[$dateStr] = true;
                                unset($cutiHalfDates[$dateStr]);
                            }
                        } else {
                            $cutiFullDates[$dateStr] = true;
                        }
                        $current->addDay();
                    }
                }
            }

            // Header hari
            $html .= '<div class="d-flex flex-wrap gap-1 mb-1">';
            for ($day = 1; $day <= $daysInMonth; $day++) {
                $date = Carbon::create($year, $month, $day);
                $dayInitial = substr($date->locale('id')->isoFormat('dd'), 0, 1);

                $isPublicHoliday = isset($publicHolidays[$date->format('Y-m-d')]);
                $isWeekend = $date->isWeekend();
                $dayClass = ($isPublicHoliday || $isWeekend) ? 'text-danger fw-bold' : 'text-muted';

                $html .= '<span class="' . $dayClass . '" style="min-width: 28px; font-size: 9px; text-align: center; display: inline-block;">' .
                        $dayInitial . '</span>';
            }
            $html .= '</div>';

            // Badges tanggal
            $html .= '<div class="d-flex flex-wrap gap-1">';
            for ($day = 1; $day <= $daysInMonth; $day++) {
                $date = Carbon::create($year, $month, $day);
                $dateStr = $date->format('Y-m-d');
                $dayName = $date->locale('id')->isoFormat('dddd');

                $isPublicHoliday = isset($publicHolidays[$dateStr]);
                $holidayName = $isPublicHoliday ? $publicHolidays[$dateStr] : null;
                $isWeekend = $date->isWeekend();
                $isFuture = $date->isFuture();
                $isBeforeFirst = $this->isBeforeFirstActivity($date, $firstActivityDate);

                // Lookup dari pre-loaded data
                $attendanceKey = $user->id . '_' . $dateStr;
                $attendance = $attendanceData->has($attendanceKey)
                    ? $attendanceData->get($attendanceKey)->first()
                    : null;

                $isSakit = isset($sakitDates[$dateStr]);
                $isCutiFull = isset($cutiFullDates[$dateStr]);
                $isCutiHalf = isset($cutiHalfDates[$dateStr]);

                $wfhKey = $user->karyawan_id . '_' . $dateStr;
                $isWfh = $wfhData->has($wfhKey);

                $badgeClass = 'badge-light-danger';
                $tooltip = $dayName . ', ' . $date->format('d/m/Y') . ' - Alpha';
                $customStyle = '';

                if ($isPublicHoliday) {
                    // 1. Libur Nasional
                    $badgeClass = 'badge-danger';
                    $tooltip = $dayName . ', ' . $date->format('d/m/Y') . '<br>' . $holidayName;
                } elseif ($isSakit) {
                    // 2. Sakit
                    $badgeClass = 'badge-light-info';
                    $tooltip = $isFuture
                        ? $dayName . ', ' . $date->format('d/m/Y') . '<br>Sakit (terjadwal)'
                        : $dayName . ', ' . $date->format('d/m/Y') . ' - Sakit';
                } elseif ($isCutiHalf) {
                    // 3. Cuti Setengah Hari
                    $badgeClass = '';
                    if ($attendance && $attendance->time_out) {
                        $customStyle = 'background: linear-gradient(135deg, #b8daff 50%, #c3e6cb 50%); color: #000;';
                        $tooltip = $dayName . ', ' . $date->format('d/m/Y') . '<br>Cuti setengah hari, hadir<br>Masuk ' .
                                Carbon::parse($attendance->time_in)->format('H:i') . ' - Pulang ' . Carbon::parse($attendance->time_out)->format('H:i');
                    } elseif ($attendance && !$attendance->time_out) {
                        $customStyle = 'background: linear-gradient(135deg, #b8daff 50%, #fff3cd 50%); color: #000;';
                        $tooltip = $dayName . ', ' . $date->format('d/m/Y') . '<br>Cuti setengah hari, belum absen pulang<br>Masuk ' .
                                Carbon::parse($attendance->time_in)->format('H:i');
                    } elseif ($isFuture) {
                        $customStyle = 'background: linear-gradient(135deg, #b8daff 50%, #e2e3e5 50%); color: #000;';
                        $tooltip = $dayName . ', ' . $date->format('d/m/Y') . '<br>Cuti setengah hari (terjadwal)';
                    } else {
                        $customStyle = 'background: linear-gradient(135deg, #b8daff 50%, #f8d7da 50%); color: #000;';
                        $tooltip = $dayName . ', ' . $date->format('d/m/Y') . '<br>Cuti setengah hari, tidak absen';
                    }
                } elseif ($isCutiFull) {
                    // 4. Cuti Full Day
                    $badgeClass = 'badge-light-primary';
                    $tooltip = $isFuture
                        ? $dayName . ', ' . $date->format('d/m/Y') . '<br>Cuti (terjadwal)'
                        : $dayName . ', ' . $date->format('d/m/Y') . ' - Cuti';
                } elseif ($isWfh) {
                    // 5. WFH
                    $badgeClass = 'badge-light-purple';
                    $tooltip = $isFuture
                        ? $dayName . ', ' . $date->format('d/m/Y') . '<br>WFH (terjadwal)'
                        : $dayName . ', ' . $date->format('d/m/Y') . ' - Work From Home';
                } elseif ($attendance) {
                    // 6 & 7. Hadir / Masuk Saja
                    if ($attendance->time_out) {
                        $badgeClass = 'badge-light-success';
                        $tooltip = $dayName . ', ' . $date->format('d/m/Y') . ' - Hadir<br>Masuk ' .
                                Carbon::parse($attendance->time_in)->format('H:i') . ' - Pulang ' . Carbon::parse($attendance->time_out)->format('H:i');
                    } else {
                        $badgeClass = 'badge-light-warning';
                        $tooltip = $dayName . ', ' . $date->format('d/m/Y') . ' - Belum absen pulang<br>Masuk ' . Carbon::parse($attendance->time_in)->format('H:i');
                    }
                } elseif ($isFuture) {
                    // Tanggal mendatang tanpa kegiatan
                    if ($isWeekend) {
                        $badgeClass = '';
                        $customStyle = 'background-color: #e2e3e5; color: #6c757d; border: 1px dashed #adb5bd;';
                        $tooltip = $dayName . ', ' . $date->format('d/m/Y') . ' - Akhir pekan';
                    } else {
                        $badgeClass = 'badge-light-secondary';
                        $tooltip = $dayName . ', ' . $date->format('d/m/Y') . ' - Belum lewat';
                    }
                } elseif ($isBeforeFirst) {
                    // Sebelum aktivitas pertama -> BUKAN alpha
                    $badgeClass = '';
                    $customStyle = 'background-color: #f1f1f4; color: #a1a5b7; border: 1px dashed #d8d8e5;';
                    $tooltip = $dayName . ', ' . $date->format('d/m/Y') . ' - Belum aktif' .
                        ($firstActivityDate ? '<br>Mulai aktif: ' . $firstActivityDate->format('d/m/Y') : '<br>Belum ada data absensi');
                } elseif ($isWeekend) {
                    // 8. OFF (Sabtu-Minggu)
                    $badgeClass = 'badge-light-danger';
                    $tooltip = $dayName . ', ' . $date->format('d/m/Y') . ' - Libur akhir pekan';
                } else {
                    // 9. ALPHA (Senin-Jumat tanpa kegiatan, setelah aktivitas pertama)
                    $customStyle = 'background-color: #800000; color: white;';
                    $tooltip = $dayName . ', ' . $date->format('d/m/Y') . ' - Alpha';
                }

                $borderClass = ($isPublicHoliday || $isWeekend) ? 'border border-2 border-danger' : '';

                $html .= '<span class="badge ' . $badgeClass . ' badge-sm ' . $borderClass . '"
                        data-bs-toggle="tooltip"
                        data-bs-html="true"
                        title="' . $tooltip . '"
                        style="min-width: 28px; font-size: 10px; ' . $customStyle . '">' .
                        $day . '</span>';
            }
            $html .= '</div></div>';
            return $html;
        })
        ->addColumn('summary', function($user) use ($startDate, $endDate, $attendanceData, $sakitData, $cutiData, $wfhData, $publicHolidays, $today, $firstActivityDates) {
            $firstActivityDate = $firstActivityDates[$user->id] ?? null;

            $sakitDates = [];
            if (isset($sakitData[$user->karyawan_id])) {
                foreach ($sakitData[$user->karyawan_id] as $sakit) {
                    $start = Carbon::parse($sakit->start_date)->max($startDate);
                    $end = Carbon::parse($sakit->end_date)->min($endDate);
                    $current = $start->copy();
                    while ($current->lte($end)) {
                        $sakitDates[$current->format('Y-m-d')] = true;
                        $current->addDay();
                    }
                }
            }

            $cutiFullDates = [];
            $cutiHalfDayDates = [];

            if (isset($cutiData[$user->karyawan_id])) {
                foreach ($cutiData[$user->karyawan_id] as $cuti) {
                    $isHalfDay = optional($cuti->cuti)->is_half_day == 1;
                    $start = Carbon::parse($cuti->start_date)->max($startDate);
                    $end = Carbon::parse($cuti->end_date)->min($endDate);
                    $current = $start->copy();

                    while ($current->lte($end)) {
                        $dateStr = $current->format('Y-m-d');

                        if ($isHalfDay) {
                            if (!isset($cutiHalfDayDates[$dateStr])) {
                                $cutiHalfDayDates[$dateStr] = 0;
                            }
                            $cutiHalfDayDates[$dateStr] += 0.5;
                        } else {
                            $cutiFullDates[$dateStr] = true;
                        }
                        $current->addDay();
                    }
                }
            }

            // Inisialisasi counter
            $totalHadir = 0;
            $totalMasukSaja = 0;
            $totalSakit = 0;
            $totalCutiFull = 0;
            $totalWfh = 0;
            $totalCutiHalfHadir = 0;
            $totalCutiHalfMasuk = 0;
            $totalCutiHalfAlpha = 0;
            $totalWeekendOff = 0;
            $totalAlpha = 0;
            $totalMendatang = 0;
            $totalBelumAktif = 0;

            $current = $startDate->copy();
            while ($current->lte($endDate)) {
                $dateStr = $current->format('Y-m-d');
                $isWeekend = $current->isWeekend();
                $isHoliday = isset($publicHolidays[$dateStr]);
                $isFuture = $current->isFuture();
                $isBeforeFirst = $this->isBeforeFirstActivity($current, $firstActivityDate);

                $attendanceKey = $user->id . '_' . $dateStr;
                $attendance = $attendanceData->has($attendanceKey) ? $attendanceData->get($attendanceKey)->first() : null;
                $isSakit = isset($sakitDates[$dateStr]);
                $isCutiFull = isset($cutiFullDates[$dateStr]);
                $isCutiHalf = isset($cutiHalfDayDates[$dateStr]);
                $isWfh = $wfhData->has($user->karyawan_id . '_' . $dateStr);

                if ($isHoliday) {
                    // Libur nasional - dihitung di $totalLibur
                } elseif ($isSakit) {
                    $totalSakit++;
                } elseif ($isCutiHalf) {
                    if ($attendance && $attendance->time_out) {
                        $totalCutiHalfHadir++;
                    } elseif ($attendance && !$attendance->time_out) {
                        $totalCutiHalfMasuk++;
                    } else {
                        $totalCutiHalfAlpha++;
                    }
                } elseif ($isCutiFull) {
                    $totalCutiFull++;
                } elseif ($isWfh) {
                    $totalWfh++;
                } elseif ($attendance) {
                    if ($attendance->time_out) {
                        $totalHadir++;
                    } else {
                        $totalMasukSaja++;
                    }
                } elseif ($isFuture) {
                    if (!$isWeekend) {
                        $totalMendatang++;
                    }
                } elseif ($isBeforeFirst) {
                    // Sebelum aktivitas pertama -> tidak dihitung Alpha / Off
                    $totalBelumAktif++;
                } elseif ($isWeekend) {
                    $totalWeekendOff++;
                } else {
                    // Weekday tanpa kegiatan setelah aktivitas pertama = ALPHA
                    $totalAlpha++;
                }

                $current->addDay();
            }

            $totalLibur = count($publicHolidays);

            $totalHariKerja = $totalHadir + $totalSakit + $totalCutiFull + $totalWfh +
                             $totalCutiHalfHadir + $totalCutiHalfMasuk + $totalCutiHalfAlpha;

            $summaryHtml = '<div class="d-flex gap-2 flex-wrap">
                <span class="badge badge-dark badge-sm fw-bold">' . $totalHariKerja . ' Hari Kerja</span>
                <span class="badge badge-success badge-sm">' . $totalHadir . ' Hadir</span>
                <span class="badge badge-warning badge-sm">' . $totalMasukSaja . ' Masuk</span>
                <span class="badge badge-info badge-sm">' . $totalSakit . ' Sakit</span>
                <span class="badge badge-primary badge-sm">' . $totalCutiFull . ' Cuti</span>';

            $summaryHtml .= '<span class="badge badge-sm" style="background: linear-gradient(135deg, #b8daff 50%, #c3e6cb 50%); color: #000;">' . $totalCutiHalfHadir . ' Cuti ½</span>';
            $summaryHtml .= '<span class="badge badge-sm" style="background: linear-gradient(135deg, #b8daff 50%, #fff3cd 50%); color: #000;">' . $totalCutiHalfMasuk . ' Cuti ½</span>';
            $summaryHtml .= '<span class="badge badge-sm" style="background: linear-gradient(135deg, #b8daff 50%, #f8d7da 50%); color: #000;">' . $totalCutiHalfAlpha . ' Cuti ½</span>';

            $summaryHtml .= '<span class="badge" style="background-color: #00494e; color: white; font-size: 0.75rem; padding: 0.35rem 0.5rem;">' . $totalWfh . ' WFH</span>
                <span class="badge badge-danger badge-sm">' . $totalLibur . ' Libur</span>
                <span class="badge badge-sm badge-danger" >' . $totalWeekendOff . ' Off</span>';

            if ($totalBelumAktif > 0) {
                $summaryHtml .= '<span class="badge badge-sm" style="background-color: #f1f1f4; color: #7e8299; border: 1px dashed #d8d8e5;">' . $totalBelumAktif . ' Belum Aktif</span>';
            }

            $summaryHtml .= '<span class="badge  badge-sm" style="background-color: #800000; color: white;">' . $totalAlpha . ' Alpha</span>
            </div>';

            return $summaryHtml;
        })
        ->rawColumns(['kehadiran', 'summary'])
        ->make(true);
}

public function export(Request $request)
{
    $month = $request->get('month', now()->month);
    $year = $request->get('year', now()->year);

    $monthName = DateTime::createFromFormat('!m', $month)->format('F');
    $fileName = 'metrix_kehadiran_' . $monthName . '_' . $year . '_' . now()->format('Y-m-d_His') . '.xlsx';

    return Excel::download(new MetrixKehadiranExport($month, $year), $fileName);
}

    public function create() {}
    public function store(Request $request) {}
    public function show(string $id) {}
    public function edit(string $id) {}
    public function update(Request $request, string $id) {}
    public function destroy(string $id) {}
}
