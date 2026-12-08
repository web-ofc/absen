<?php

namespace App\Http\Controllers;

use App\Exports\AttendanceExport;
use App\Models\Attendance;
use App\Models\Geozone;
use App\Models\Karyawan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;

class AttendanceInpuByAdminController extends Controller
{
    
     public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-attendances-input-by-admin')) {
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
        // Ambil list atasan untuk dropdown filter
        $atasanList = Karyawan::whereHas('bawahan')
            ->orderBy('nama_lengkap', 'asc')
            ->get();
        
        // Ambil atasan_id dari request (jika ada)
        $selectedAtasanId = $request->get('atasan_id');
        $selectedKaryawanId = $request->get('karyawan_id'); // BARU
        $startDate = $request->get('start_date'); // BARU
        $endDate = $request->get('end_date'); // BARU
        $lateOnly = $request->get('late_only'); // BARU
        $izinPulcep = $request->get('izin_pulcep'); // BARU
        
        return view('dashboard.dashboard-admin.attendance.index', compact(
            'atasanList', 
            'selectedAtasanId',
            'selectedKaryawanId', // BARU
            'startDate', // BARU
            'endDate', // BARU
            'lateOnly', // BARU
            'izinPulcep', // BARU
        ));
    }

    public function getData(Request $request)
    {
        $query = Attendance::with(['user.karyawan.atasan']);
        
        // Filter berdasarkan atasan
        if ($request->filled('atasan_id')) {
            $query->whereHas('user.karyawan', function($q) use ($request) {
                $q->where('atasan_id', $request->atasan_id);
            });
        }
        
        // 🔥 TAMBAH INI - Filter berdasarkan karyawan_id spesifik
        if ($request->filled('karyawan_id')) {
            $query->whereHas('user', function($q) use ($request) {
                $q->where('karyawan_id', $request->karyawan_id);
            });
        }
        
        // Filter berdasarkan tanggal mulai
        if ($request->filled('start_date')) {
            $query->whereDate('time_in', '>=', $request->start_date);
        }
        
        // Filter berdasarkan tanggal selesai
        if ($request->filled('end_date')) {
            $query->whereDate('time_in', '<=', $request->end_date);
        }
        
        // Filter berdasarkan status
        if ($request->filled('status')) {
            if ($request->status === 'completed') {
                $query->whereNotNull('time_out');
            } elseif ($request->status === 'checkin_only') {
                $query->whereNull('time_out');
            }
        }

        // 🔥 TAMBAH INI - Filter hanya yang terlambat
        if ($request->filled('late_only') && $request->late_only === 'true') {
            $query->whereHas('user', function($q) {
                $q->whereNotNull('work_schedule_id')
                ->where('can_anytime', false);
            })
            ->where(function($q) {
                $q->whereRaw('TIME(time_in) > COALESCE(
                    (
                        SELECT so.override_start_time
                        FROM schedule_overrides so
                        WHERE so.work_schedule_id = (
                            SELECT work_schedule_id FROM users WHERE users.id = attendances.user_id
                        )
                        AND DATE(attendances.time_in) BETWEEN so.start_date AND so.end_date
                        LIMIT 1
                    ),
                    (
                        SELECT start_time 
                        FROM work_schedules 
                        WHERE work_schedules.id = (
                            SELECT work_schedule_id FROM users WHERE users.id = attendances.user_id
                        )
                    )
                )');
            });
        }

        // 🔥 TAMBAH INI - Filter izin pulang cepat
        if ($request->filled('izin_pulcep') && $request->izin_pulcep === 'true') {
            $query->where('status_izin_pulcep', true);
        }
        
        return DataTables::eloquent($query)
            ->addIndexColumn()
            ->addColumn('user_name', function ($attendance) {
                return $attendance->user->name ?? '-';
            })
            ->addColumn('atasan_name', function ($attendance) {
                return $attendance->user->karyawan->atasan->nama_lengkap ?? '-';
            })
            ->addColumn('date', function ($attendance) {
                return $attendance->time_in ? Carbon::parse($attendance->time_in)->format('d/m/Y') : '-';
            })
            ->addColumn('time_in_formatted', function ($attendance) {
                return $attendance->time_in ? Carbon::parse($attendance->time_in)->format('H:i:s') : '-';
            })
            ->addColumn('time_out_formatted', function ($attendance) {
                return $attendance->time_out ? Carbon::parse($attendance->time_out)->format('H:i:s') : '<span class="badge badge-light-warning">Belum Checkout</span>';
            })
            ->addColumn('duration', function ($attendance) {
                if ($attendance->time_in && $attendance->time_out) {
                    $timeIn = Carbon::parse($attendance->time_in);
                    $timeOut = Carbon::parse($attendance->time_out);
                    $duration = $timeIn->diff($timeOut);

                    $days = $duration->d;
                    $hours = $duration->h;
                    $minutes = $duration->i;

                    $result = '';
                    if ($days > 0) {
                        $result .= $days . ' hari ';
                    }
                    if ($hours > 0) {
                        $result .= $hours . ' jam ';
                    }
                    if ($minutes > 0) {
                        $result .= $minutes . ' menit';
                    }

                    return trim($result);
                }

                return '<span class="badge badge-light-secondary">-</span>';
            })
            ->addColumn('status', function ($attendance) {
                if ($attendance->time_out) {
                    return '<span class="badge badge-light-success">Completed</span>';
                } else {
                    return '<span class="badge badge-light-warning">Check-in Only</span>';
                }
            })
            ->addColumn('photo_in', function ($attendance) {
                if ($attendance->photo_in) {
                    return '<img src="' . Storage::url($attendance->photo_in) . '" class="img-thumbnail" style="width: 50px; height: 50px; object-fit: cover; cursor: pointer;" data-bs-toggle="modal" data-bs-target="#photoModal" onclick="showPhoto(\'' . Storage::url($attendance->photo_in) . '\')">';
                }
                return '-';
            })
            ->addColumn('photo_out', function ($attendance) {
                if ($attendance->photo_out) {
                    return '<img src="' . Storage::url($attendance->photo_out) . '" class="img-thumbnail" style="width: 50px; height: 50px; object-fit: cover; cursor: pointer;" data-bs-toggle="modal" data-bs-target="#photoModal" onclick="showPhoto(\'' . Storage::url($attendance->photo_out) . '\')">';
                }
                return '-';
            })
           ->addColumn('schedule_info', function ($attendance) {
                $user = $attendance->user;
                
                if ($user->can_anytime) {
                    return '<span class="badge badge-light-info">
                                <i class="ki-duotone ki-time fs-6">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                Bebas Waktu
                            </span>';
                } elseif ($user->workSchedule) {
                    $schedule = $user->workSchedule;
                    $scheduleDate = Carbon::parse($attendance->time_in)->toDateString();

                    // ✅ Cek override berdasarkan range tanggal absen
                    $override = DB::table('schedule_overrides')
                        ->where('work_schedule_id', $user->work_schedule_id)
                        ->where('start_date', '<=', $scheduleDate)
                        ->where('end_date', '>=', $scheduleDate)
                        ->first();

                    $badgeClass = $schedule->is_shift ? 'badge-light-warning' : 'badge-light-primary';

                    if ($override) {
                        // ✅ Pakai override — tampilkan reason & jam override
                        $startTime = date('H:i', strtotime($override->override_start_time));
                        $endTime = $override->override_end_time
                            ? date('H:i', strtotime($override->override_end_time))
                            : date('H:i', strtotime($schedule->end_time));

                        return '<div>
                                    <span class="badge badge-light-warning mb-1">
                                        <i class="ki-duotone ki-calendar fs-6">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                        </i>
                                        ' . e($override->reason ?? $schedule->name) . '
                                    </span>
                                    <div class="text-muted fs-7 fw-semibold">
                                        <i class="ki-duotone ki-time fs-7 me-1">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                        </i>
                                        ' . $startTime . ' - ' . $endTime . '
                                    </div>
                                </div>';
                    }

                    // ✅ Tidak ada override — tampilkan jadwal normal
                    $startTime = date('H:i', strtotime($schedule->start_time));
                    $endTime = date('H:i', strtotime($schedule->end_time));

                    $crossMidnightNote = '';
                    if ($schedule->cross_midnight && $schedule->end_time_next_day > 0) {
                        $crossMidnightNote = ' <span class="text-warning">(+' . $schedule->end_time_next_day . ' hari)</span>';
                    }

                    return '<div>
                                <span class="badge ' . $badgeClass . ' mb-1">
                                    <i class="ki-duotone ki-calendar fs-6">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    ' . e($schedule->name) . '
                                </span>
                                <div class="text-muted fs-7 fw-semibold">
                                    <i class="ki-duotone ki-time fs-7 me-1">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    ' . $startTime . ' - ' . $endTime . $crossMidnightNote . '
                                </div>
                            </div>';
                } else {
                    return '<span class="badge badge-light-secondary">Tidak Ada Jadwal</span>';
                }
            })
            ->addColumn('late_status', function ($attendance) {
                $user = $attendance->user;
                
                if ($user->can_anytime || !$user->workSchedule || !$attendance->time_in) {
                    return '<span class="text-muted">-</span>';
                }
                
                $schedule = $user->workSchedule;
                $timeIn = Carbon::parse($attendance->time_in);
                $scheduleDate = $timeIn->toDateString();

                // ✅ Cek override berdasarkan range tanggal absen
                $override = DB::table('schedule_overrides')
                    ->where('work_schedule_id', $user->work_schedule_id)
                    ->where('start_date', '<=', $scheduleDate)
                    ->where('end_date', '>=', $scheduleDate)
                    ->first();

                $effectiveStartTime = $override
                    ? $override->override_start_time
                    : $schedule->start_time;

                $scheduleStart = Carbon::parse($scheduleDate . ' ' . $effectiveStartTime, 'Asia/Jakarta');
                
                if ($timeIn->gt($scheduleStart)) {
                    $minutesLate = $timeIn->diffInMinutes($scheduleStart);
                    $hours = floor($minutesLate / 60);
                    $minutes = $minutesLate % 60;
                    
                    $lateText = '';
                    if ($hours > 0) $lateText .= $hours . ' jam ';
                    if ($minutes > 0) $lateText .= $minutes . ' menit';
                    
                    return '<span class="badge badge-light-danger">
                                <i class="ki-duotone ki-cross-circle fs-6">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                Terlambat ' . trim($lateText) . '
                            </span>';
                } elseif ($timeIn->lt($scheduleStart)) {
                    return '<span class="badge badge-light-success">
                                <i class="ki-duotone ki-check-circle fs-6">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                Lebih Awal
                            </span>';
                } else {
                    return '<span class="badge badge-light-success">
                                <i class="ki-duotone ki-check-circle fs-6">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                Tepat Waktu
                            </span>';
                }
            })
            ->addColumn('updated_by', function($row){
                return $row->updatedBy ? $row->updatedBy->name : '-';
            })
            ->addColumn('action', function ($attendance) {
                // Cek peran pengguna: JIKA BUKAN 'user', tampilkan tombol Edit & Hapus.
                if (auth()->check() && auth()->user()->role !== 'user') {
                    return '
                        <div class="d-flex justify-content-end flex-shrink-0">
                            <button class="btn btn-icon btn-bg-light btn-active-color-primary btn-sm me-1" 
                                onclick="editAttendance(' . $attendance->id . ')" 
                                title="Edit">
                                <i class="ki-duotone ki-pencil fs-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                            </button>
                            <button class="btn btn-icon btn-bg-light btn-active-color-danger btn-sm" 
                                onclick="deleteAttendance(' . $attendance->id . ')" 
                                title="Delete">
                                <i class="ki-duotone ki-trash fs-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                    <span class="path3"></span>
                                    <span class="path4"></span>
                                    <span class="path5"></span>
                                </i>
                            </button>
                        </div>
                    ';
                }
                // JIKA peran adalah 'user', kembalikan string kosong atau tanda strip
                return '-'; // Mengembalikan tanda strip jika tombol dihilangkan
            })
            ->addColumn('note_late', function ($attendance) {
                $noteId = 'note_late_' . $attendance->id;
                $currentNote = e($attendance->note_late ?? '');
                
                // Semua user bisa edit (termasuk role 'user')
                return '
                    <input type="text" 
                        id="' . $noteId . '" 
                        class="form-control form-control-sm form-control-solid note-late-input" 
                        value="' . $currentNote . '" 
                        placeholder="Tambah catatan..."
                        data-attendance-id="' . $attendance->id . '"
                        style="min-width: 200px;">
                ';
            })
           ->addColumn('status_izin_pulcep', function ($attendance) {
                $checked = $attendance->status_izin_pulcep ? 'checked' : '';
                
                return '
                    <div class="form-check form-switch form-check-custom form-check-solid">
                        <input class="form-check-input status-pulcep-toggle disable" 
                            type="checkbox" 
                            data-attendance-id="' . $attendance->id . '" 
                            ' . $checked . '
                            id="pulcep_' . $attendance->id . '"
                            disabled>
                        <label class="form-check-label" for="pulcep_' . $attendance->id . '">
                            <span class="text-muted fs-7">IPC</span>
                        </label>
                    </div>
                ';
            })

            // Filter untuk search - menggunakan whereHas untuk relasi
            ->filter(function ($query) use ($request) {
                if ($request->has('search') && !empty($request->search['value'])) {
                    $search = $request->search['value'];
                    
                    $query->where(function($q) use ($search) {
                        // Search di kolom langsung
                        $q->whereDate('time_in', 'like', "%{$search}%")
                        ->orWhereDate('time_out', 'like', "%{$search}%");
                        
                        // Search di user name
                        $q->orWhereHas('user', function($subQuery) use ($search) {
                            $subQuery->where('name', 'like', "%{$search}%");
                        });
                        
                        // Search di atasan name
                        $q->orWhereHas('user.karyawan.atasan', function($subQuery) use ($search) {
                            $subQuery->where('nama_lengkap', 'like', "%{$search}%");
                        });
                    });
                }
            })
            ->rawColumns([
                'time_out_formatted', 
                'duration', 
                'status', 
                'photo_in', 
                'photo_out', 
                'action',
                'schedule_info', // ✅ TAMBAH
                'late_status',   // ✅ TAMBAH
                'updated_by',    // ✅ TAMBAH
                'note_late', // ✅ TAMBAH INI
                'status_izin_pulcep', // 🔥 TAMBAH INI

            ])
            ->make(true);
    }

    /**
     * Update note_late via AJAX
     */
    public function updateNoteLate(Request $request, $id)
    {
        try {
            $request->validate([
                'note_late' => 'nullable|string|max:255'
            ]);

            $attendance = Attendance::findOrFail($id);
            
            $attendance->note_late = $request->note_late;
            $attendance->updated_by_id = auth()->id(); // ✅ Set user yang update
            $attendance->save();

            return response()->json([
                'success' => true,
                'message' => 'Catatan berhasil disimpan'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan catatan: ' . $e->getMessage()
            ], 500);
        }
    }

    public function export(Request $request)
    {
        $filters = [
            'atasan_id' => $request->get('atasan_id'),
            'start_date' => $request->get('start_date'),
            'end_date' => $request->get('end_date'),
            'status' => $request->get('status'),
        ];

        $fileName = 'attendance_export_' . now()->format('Y-m-d_His') . '.xlsx';
        
        return Excel::download(new AttendanceExport($filters), $fileName);
    }
    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $users = User::where('role', '!=', 'admin')
                    ->orderBy('name', 'asc')
                    ->get();
        
        return view('dashboard.dashboard-admin.attendance.create', compact('users'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'time_in' => 'required|date',
            'time_out' => 'nullable|date|after:time_in',
            'photo_in' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'photo_out' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'check_in_lat' => 'nullable|numeric|between:-90,90',
            'check_in_lng' => 'nullable|numeric|between:-180,180',
            'check_out_lat' => 'nullable|numeric|between:-90,90',
            'check_out_lng' => 'nullable|numeric|between:-180,180',
        ], [
            'user_id.required' => 'User harus dipilih',
            'user_id.exists' => 'User tidak ditemukan',
            'time_in.required' => 'Waktu check-in harus diisi',
            'time_in.date' => 'Format waktu check-in tidak valid',
            'time_out.date' => 'Format waktu check-out tidak valid',
            'time_out.after' => 'Waktu check-out harus setelah check-in',
            'photo_in.image' => 'File foto check-in harus berupa gambar',
            'photo_in.mimes' => 'Foto check-in harus berformat jpeg, png, atau jpg',
            'photo_in.max' => 'Ukuran foto check-in maksimal 2MB',
            'photo_out.image' => 'File foto check-out harus berupa gambar',
            'photo_out.mimes' => 'Foto check-out harus berformat jpeg, png, atau jpg',
            'photo_out.max' => 'Ukuran foto check-out maksimal 2MB',
        ]);

        // Cek apakah user sudah absen pada tanggal yang sama
        $date = Carbon::parse($validated['time_in'])->format('Y-m-d');
        $existingAttendance = Attendance::where('user_id', $validated['user_id'])
            ->whereDate('time_in', $date)
            ->first();

        if ($existingAttendance) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'User sudah melakukan absensi pada tanggal tersebut.');
        }

        // Upload foto check-in jika ada
        $photoInPath = null;
        if ($request->hasFile('photo_in')) {
            $photoInPath = $request->file('photo_in')->store('attendance/in', 'public');
        }

        // Upload foto check-out jika ada
        $photoOutPath = null;
        if ($request->hasFile('photo_out')) {
            $photoOutPath = $request->file('photo_out')->store('attendance/out', 'public');
        }

        // Simpan data attendance
        Attendance::create([
            'user_id' => $validated['user_id'],
            'time_in' => $validated['time_in'],
            'time_out' => $validated['time_out'] ?? null,
            'photo_in' => $photoInPath,
            'photo_out' => $photoOutPath,
            'check_in_lat' => $validated['check_in_lat'] ?? null,
            'check_in_lng' => $validated['check_in_lng'] ?? null,
            'check_out_lat' => $validated['check_out_lat'] ?? null,
            'check_out_lng' => $validated['check_out_lng'] ?? null,
        ]);

        return redirect()->route('manage-attendanceadmin.index')->with('success', 'Data absensi berhasil ditambahkan');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $attendance = Attendance::with('user')->findOrFail($id);
        
        return response()->json([
            'success' => true,
            'data' => [
                'id' => $attendance->id,
                'user_name' => $attendance->user->name,
                'time_in' => $attendance->time_in ? Carbon::parse($attendance->time_in)->format('Y-m-d\TH:i') : '',
                'time_out' => $attendance->time_out ? Carbon::parse($attendance->time_out)->format('Y-m-d\TH:i') : '',
                'check_in_lat' => $attendance->check_in_lat,
                'check_in_lng' => $attendance->check_in_lng,
                'check_out_lat' => $attendance->check_out_lat,
                'check_out_lng' => $attendance->check_out_lng,
                'photo_in_url' => $attendance->photo_in ? Storage::url($attendance->photo_in) : null,
                'photo_out_url' => $attendance->photo_out ? Storage::url($attendance->photo_out) : null,
                'status_izin_pulcep' => $attendance->status_izin_pulcep, // 🔥 TAMBAH
            ]
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
        public function update(Request $request, string $id)
    {
        $attendance = Attendance::findOrFail($id);
        
        $validated = $request->validate([
            'time_in' => 'required|date',
            'time_out' => 'nullable|date|after:time_in',
             'status_izin_pulcep' => 'nullable|boolean', // 🔥 TAMBAH
            'photo_in' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'photo_out' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'check_in_lat' => 'nullable|numeric|between:-90,90',
            'check_in_lng' => 'nullable|numeric|between:-180,180',
            'check_out_lat' => 'nullable|numeric|between:-90,90',
            'check_out_lng' => 'nullable|numeric|between:-180,180',
        ], [
            'time_in.required' => 'Waktu check-in harus diisi',
            'time_in.date' => 'Format waktu check-in tidak valid',
            'time_out.date' => 'Format waktu check-out tidak valid',
            'time_out.after' => 'Waktu check-out harus setelah check-in',
            'photo_in.image' => 'File foto check-in harus berupa gambar',
            'photo_in.mimes' => 'Foto check-in harus berformat jpeg, png, atau jpg',
            'photo_in.max' => 'Ukuran foto check-in maksimal 2MB',
            'photo_out.image' => 'File foto check-out harus berupa gambar',
            'photo_out.mimes' => 'Foto check-out harus berformat jpeg, png, atau jpg',
            'photo_out.max' => 'Ukuran foto check-out maksimal 2MB',
        ]);

        try {
            $updateData = [
                'time_in' => $validated['time_in'],
                'time_out' => $validated['time_out'] ?? null,
                'status_izin_pulcep' => $request->has('status_izin_pulcep') ? 1 : 0, // 🔥 TAMBAH
                'updated_by_id' => auth()->id(), // 🔥 TAMBAH
                'check_in_lat' => $validated['check_in_lat'] ?? null,
                'check_in_lng' => $validated['check_in_lng'] ?? null,
                'check_out_lat' => $validated['check_out_lat'] ?? null,
                'check_out_lng' => $validated['check_out_lng'] ?? null,
            ];

            // Handle foto check-in
            if ($request->hasFile('photo_in')) {
                // Hapus foto lama jika ada
                if ($attendance->photo_in && Storage::disk('public')->exists($attendance->photo_in)) {
                    Storage::disk('public')->delete($attendance->photo_in);
                }
                
                // Upload foto baru
                $updateData['photo_in'] = $request->file('photo_in')->store('attendance/in', 'public');
            }

            // Handle foto check-out
            if ($request->hasFile('photo_out')) {
                // Hapus foto lama jika ada
                if ($attendance->photo_out && Storage::disk('public')->exists($attendance->photo_out)) {
                    Storage::disk('public')->delete($attendance->photo_out);
                }
                
                // Upload foto baru
                $updateData['photo_out'] = $request->file('photo_out')->store('attendance/out', 'public');
            }

            $attendance->update($updateData);

            return response()->json([
                'success' => true,
                'message' => 'Data absensi berhasil diupdate!'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $attendance = Attendance::findOrFail($id);
            
            // Hapus foto jika ada
            if ($attendance->photo_in && Storage::disk('public')->exists($attendance->photo_in)) {
                Storage::disk('public')->delete($attendance->photo_in);
            }
            
            if ($attendance->photo_out && Storage::disk('public')->exists($attendance->photo_out)) {
                Storage::disk('public')->delete($attendance->photo_out);
            }
            
            $attendance->delete();

            return response()->json([
                'success' => true,
                'message' => 'Data absensi berhasil dihapus!'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }
}
