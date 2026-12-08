<?php

namespace App\Http\Controllers;

use App\Exports\SaldoCutiExport;
use App\Models\PeriodeCuti;
use App\Models\SaldoCutisView;
use App\Services\PeriodeCutiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;

class SaldoCutiController extends Controller
{
    public function __construct(private readonly PeriodeCutiService $periodeCutiService)
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-saldocuti')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->periodeCutiService->ensurePeriodsExist();

        $periodes = PeriodeCuti::orderByRaw("CAST(SUBSTRING_INDEX(periode_tahun, ' - ', 1) AS UNSIGNED) DESC")->get();
        $currentPeriode = $this->periodeCutiService->getActivePeriod();
        $atasanId = $request->get('atasan_id');
        $isAdmin = Auth::user()->role === 'admin';

        // Deteksi karyawan aktif PKWT/PKWTT yang start_date_cuti-nya masih kosong (khusus Admin HR)
        $missingStartDateCuti = collect();
        if ($isAdmin) {
            $missingStartDateCuti = DB::table('karyawans as k')
                ->join('v_kontrak_karyawan_terakhir as vk', 'vk.karyawan_id', '=', 'k.id')
                ->join('jenis_kontraks as jk', 'jk.id', '=', 'vk.jenis_kontrak_id')
                ->where('k.status_resign', 0)
                ->where('jk.hidden_fitur_cuti', 0)
                ->whereNull('k.start_date_cuti')
                ->orderBy('k.nama_lengkap', 'asc')
                ->get(['k.id', 'k.nik', 'k.nama_lengkap', 'jk.kode_kontrak']);
        }

        return view('dashboard.dashboard-admin.saldo-cuti.index', compact(
            'periodes',
            'currentPeriode',
            'atasanId',
            'isAdmin',
            'missingStartDateCuti'
        ));
    }

    public function getData(Request $request)
    {
        $isAdmin = Auth::user()->role === 'admin';
        $query = SaldoCutisView::with(['karyawan', 'periodeCuti']);

        // Filter by periode
        if ($request->filled('periode_cuti_id')) {
            $query->where('periode_cuti_id', $request->periode_cuti_id);
        }

        // Filter by status saldo (minus / habis / tersedia)
        if ($request->filled('status_saldo')) {
            match ($request->status_saldo) {
                'minus' => $query->where('sisa_cuti', '<', 0),
                'habis' => $query->where('sisa_cuti', '=', 0),
                'tersedia' => $query->where('sisa_cuti', '>', 0),
                default => null,
            };
        }

        // Filter by atasan_id (untuk atasan)
        if ($request->filled('atasan_id')) {
            $query->whereHas('karyawan', function ($q) use ($request) {
                $q->where('atasan_id', $request->atasan_id);
            });
        }

        $fmt = fn ($val) => rtrim(rtrim(number_format((float) $val, 1, '.', ''), '0'), '.');

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('nama_karyawan', function ($row) {
                $nama = e($row->karyawan->nama_lengkap ?? '-');
                $nik = e($row->karyawan->nik ?? '-');
                $startCuti = $row->start_date_cuti
                    ? Carbon::parse($row->start_date_cuti)->format('d M Y')
                    : '-';

                return '<div class="d-flex flex-column">'
                    . '<span class="fw-bold text-gray-800">' . $nama . '</span>'
                    . '<span class="text-muted fs-8">NIK: ' . $nik . ' &bull; Cuti: ' . $startCuti . '</span>'
                    . '</div>';
            })
            ->addColumn('masa_kerja', function ($row) {
                $bonus = (float) ($row->bonus_masa_kerja ?? 0);
                if ($bonus >= 2) {
                    return '<span class="badge badge-light-primary fw-bold">10+ Thn</span>';
                }
                if ($bonus >= 1) {
                    return '<span class="badge badge-light-success fw-bold">5+ Thn</span>';
                }
                return '<span class="badge badge-light-secondary">&lt; 5 Thn</span>';
            })
            ->addColumn('periode', function ($row) {
                $label = e($row->periode_tahun ?? ($row->periodeCuti->periode_tahun ?? '-'));
                $badgeMap = [
                    'aktif' => ['success', 'Aktif'],
                    'rollover' => ['warning', 'Rollover'],
                    'belum_aktif' => ['info', 'Belum Aktif'],
                    'expired' => ['dark', 'Expired'],
                ];
                [$color, $text] = $badgeMap[$row->status_periode] ?? ['secondary', ucfirst((string) $row->status_periode)];

                return '<div class="d-flex flex-column">'
                    . '<span class="fw-semibold text-gray-800">' . $label . '</span>'
                    . '<span><span class="badge badge-light-' . $color . ' fs-8">' . $text . '</span></span>'
                    . '</div>';
            })
            ->addColumn('jatah_tahunan_fmt', fn ($row) => $fmt($row->jatah_tahunan))
            ->addColumn('jatah_berjalan_fmt', fn ($row) => $fmt($row->jatah_berjalan))
            ->addColumn('additional_cuti_fmt', function ($row) use ($fmt) {
                $add = (float) ($row->additional_cuti ?? 0);
                $bonus = (float) ($row->bonus_masa_kerja ?? 0);

                if ($add > 0) {
                    return '<span class="badge badge-light-success fw-bold">+' . $fmt($add) . '</span>';
                }
                if ($row->status_periode === 'belum_aktif' && $bonus > 0) {
                    return '<span class="text-muted fs-8" title="Akan aktif +' . $fmt($bonus) . ' mulai 1 Januari">0 (+' . $fmt($bonus) . ')</span>';
                }
                return '<span class="text-muted">0</span>';
            })
            ->addColumn('cuti_terpakai_fmt', fn ($row) => $fmt($row->cuti_terpakai))
            ->addColumn('balance_cuti_fmt', function ($row) use ($fmt) {
                $val = (float) $row->balance_cuti;
                if ($val > 0) {
                    return '<span class="text-primary fw-semibold">+' . $fmt($val) . '</span>';
                }
                if ($val < 0) {
                    return '<span class="text-danger fw-semibold">' . $fmt($val) . '</span>';
                }
                return '<span class="text-muted">0</span>';
            })
            ->addColumn('sisa_cuti_fmt', function ($row) use ($fmt) {
                $sisa = (float) $row->sisa_cuti;
                $formatted = $fmt($sisa);
                if ($sisa < 0) {
                    return '<span class="fw-bolder text-danger fs-5">' . $formatted . '</span>';
                }
                if ($sisa == 0.0) {
                    return '<span class="fw-bold text-muted fs-5">0</span>';
                }
                return '<span class="fw-bolder text-success fs-5">' . $formatted . '</span>';
            })
            ->addColumn('status', function ($row) use ($fmt) {
                $sisa = (float) $row->sisa_cuti;
                $isExpired = $row->status_periode === 'expired';
                $isUpcoming = $row->status_periode === 'belum_aktif';

                if ($isUpcoming) {
                    return '<span class="badge badge-light-info">Belum Aktif</span>';
                }

                if ($sisa < 0) {
                    $badge = 'danger';
                    $text = 'Minus (' . $fmt($sisa) . ')';
                } elseif ($sisa == 0.0) {
                    $badge = 'secondary';
                    $text = 'Habis';
                } elseif ($sisa <= 3) {
                    $badge = 'warning';
                    $text = 'Terbatas';
                } else {
                    $badge = 'success';
                    $text = 'Cukup';
                }

                $html = '<span class="badge badge-light-' . $badge . '">' . $text . '</span>';
                if ($isExpired) {
                    $html .= ' <span class="badge badge-light-dark fs-8 ms-1">Histori</span>';
                }

                return $html;
            })
            ->addColumn('action', function ($row) use ($isAdmin, $fmt) {
                if (!$isAdmin) {
                    return '-';
                }

                $sisa = (float) $row->sisa_cuti;
                if ($sisa < 0) {
                    $adj = $fmt(abs($sisa));
                    $nama = e($row->karyawan->nama_lengkap ?? '-');
                    $periodeLabel = e($row->periode_tahun ?? '-');

                    return '<button type="button" class="btn btn-sm btn-light-danger btn-balance-single" '
                        . 'data-karyawan-id="' . $row->karyawan_id . '" '
                        . 'data-periode-id="' . $row->periode_cuti_id . '" '
                        . 'data-nama="' . $nama . '" '
                        . 'data-periode="' . $periodeLabel . '" '
                        . 'data-sisa="' . $fmt($sisa) . '" '
                        . 'data-adjustment="' . $adj . '" '
                        . 'title="Seimbangkan saldo minus ke 0">'
                        . '<i class="ki-duotone ki-check-square fs-5 me-1"><span class="path1"></span><span class="path2"></span></i>'
                        . 'Balance (+' . $adj . ')'
                        . '</button>';
                }

                return '<span class="text-muted fs-8">-</span>';
            })
            ->rawColumns(['nama_karyawan', 'masa_kerja', 'periode', 'additional_cuti_fmt', 'balance_cuti_fmt', 'sisa_cuti_fmt', 'status', 'action'])
            ->make(true);
    }

    public function export(Request $request)
    {
        $periodeCutiId = $request->get('periode_cuti_id');
        $atasanId = $request->get('atasan_id');
        $statusSaldo = $request->get('status_saldo');

        $periodeName = 'Semua_Periode';
        if ($periodeCutiId) {
            $periode = PeriodeCuti::find($periodeCutiId);
            if ($periode) {
                $periodeName = str_replace(['/', ' '], '_', $periode->periode_tahun);
            }
        }

        $fileName = 'saldo_cuti_' . $periodeName . '_' . now()->format('Y-m-d_His') . '.xlsx';

        return Excel::download(new SaldoCutiExport($periodeCutiId, $atasanId, $statusSaldo), $fileName);
    }

    public function create() {}
    public function store(Request $request) {}

    // Get saldo aktif untuk karyawan tertentu
    public function show($karyawan_id)
    {
        $this->periodeCutiService->ensurePeriodsExist();

        $saldo = SaldoCutisView::where('karyawan_id', $karyawan_id)
            ->where('status_periode', 'aktif')
            ->first();

        if (!$saldo) {
            return response()->json([
                'success' => false,
                'message' => 'Saldo cuti tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $saldo
        ]);
    }

    // Get saldo aktif untuk user yang login
    public function mySaldo()
    {
        $this->periodeCutiService->ensurePeriodsExist();
        $user = auth()->user();

        $saldo = SaldoCutisView::where('karyawan_id', $user->karyawan_id)
            ->where('status_periode', 'aktif')
            ->first();

        return response()->json([
            'success' => true,
            'data' => $saldo
        ]);
    }

    // Get riwayat saldo beberapa tahun
    public function riwayat($karyawan_id)
    {
        $saldos = SaldoCutisView::where('karyawan_id', $karyawan_id)
            ->orderByRaw("CAST(SUBSTRING_INDEX(periode_tahun, ' - ', 1) AS UNSIGNED) DESC")
            ->get();

        return response()->json([
            'success' => true,
            'data' => $saldos
        ]);
    }

    public function edit(string $id) {}
    public function update(Request $request, string $id) {}
    public function destroy(string $id) {}
}
