<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Geozone;
use App\Models\Karyawan;
use App\Models\WorkSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class UserController extends Controller
{

     public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-users')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }

   
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Cukup kembalikan view, karena data akan dimuat oleh Yajra via AJAX.
        return view('dashboard.dashboard-admin.users.index');
    }

    public function getData()
{
    $users = User::with('workSchedule')->get();

    return DataTables::of($users)
        ->addIndexColumn()
        ->addColumn('photo', function ($user) {
            if ($user->photo) {
                return '<img src="' . asset('storage/' . $user->photo) . '" class="rounded-circle" style="width: 50px; height: 50px; object-fit: cover;">';
            }
            return '<div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;"><i class="fas fa-user text-white"></i></div>';
        })
        ->addColumn('status', function ($user) {
            if ($user->is_active) {
                return '<span class="badge bg-success text-white">Aktif</span>';
            }
            return '<span class="badge bg-danger text-white">Tidak Aktif</span>';
        })
        ->addColumn('can_attend_anywhere', function ($user) {
            if ($user->can_attend_anywhere) {
                return '<i class="fas fa-check-circle text-success"></i>'; // Ikon centang
            }
            return '<i class="fas fa-times-circle text-danger"></i>'; // Ikon silang
        })
        // Tambahkan kolom untuk 'can_anytime'
        ->addColumn('can_anytime', function ($user) {
            if ($user->can_anytime) {
                return '<i class="fas fa-check-circle text-success"></i>'; // Ikon centang
            }
            return '<i class="fas fa-times-circle text-danger"></i>'; // Ikon silang
        })
        ->addColumn('work_schedule_info', function ($user) {
            if ($user->can_anytime) {
                return '<span class="badge bg-info text-white"><i class="fas fa-clock"></i> Bebas Waktu</span>';
            } elseif ($user->workSchedule) {
                $schedule = $user->workSchedule;
                $startTime = date('H:i', strtotime($schedule->start_time));
                $endTime = date('H:i', strtotime($schedule->end_time));
                
                $badgeClass = $schedule->is_shift ? 'bg-warning text-white' : 'bg-primary text-white';
                $icon = $schedule->is_shift ? 'fas fa-moon' : 'fas fa-sun';
                $crossMidnight = $schedule->cross_midnight ? ' <small>(+' . $schedule->end_time_next_day . ' hari)</small>' : '';
                
                return '<span class="badge ' . $badgeClass . '">
                            <i class="' . $icon . '"></i> ' . $schedule->name . 
                        '</span><br>
                        <small class="text-muted">' . $startTime . ' - ' . $endTime . $crossMidnight . '</small>';
            } else {
                return '<span class="badge bg-danger text-white"><i class="fas fa-exclamation-triangle"></i> Tidak Ada Jadwal</span>';
            }
        })
        ->addColumn('geozones_info', function ($user) {
            if ($user->can_attend_anywhere) {
                return '<span class="badge bg-success text-white"><i class="fas fa-globe"></i> Semua Lokasi</span>';
            } else {
                $geozones = $user->geozones;
                if ($geozones->count() > 0) {
                    $geozoneNames = $geozones->pluck('name')->take(2)->join(', ');
                    $moreCount = $geozones->count() > 2 ? ' +' . ($geozones->count() - 2) . ' lainnya' : '';
                    return '<span class="badge bg-secondary text-white"><i class="fas fa-map-marker-alt"></i> ' . $geozoneNames . $moreCount . '</span>';
                } else {
                    return '<span class="badge bg-danger text-white"><i class="fas fa-exclamation-triangle"></i> Tidak Ada Geozone</span>';
                }
            }
        })
        ->addColumn('karyawan_info', function ($user) {
            if ($user->karyawan) {
                return '<div>
                            <strong>' . e($user->karyawan->nama_lengkap) . '</strong><br>
                            <small class="text-muted">NIK: ' . e($user->karyawan->nik) . '</small>
                        </div>';
            }
            return '<span class="badge bg-secondary text-white">Belum Terhubung</span>';
        })
        ->addColumn('daily_work_hours', function ($user) {
            if ($user->daily_work_hours) {
                return '<span class="badge bg-info text-white"><i class="fas fa-clock"></i> ' . $user->daily_work_hours . ' Jam/Hari</span>';
            }
            return '<span class="badge bg-secondary text-white">Tidak Diset</span>';
        })
        ->addColumn('action', function ($user) {
            return '<div class="btn-group" role="group">'
                 . '<a href="' . route('manage-user.edit', $user->id) . '" class="btn btn-sm btn-warning me-2"><i class="fas fa-edit"></i></a>'
                 . '<button type="button" class="btn btn-sm btn-danger" onclick="deleteUser(' . $user->id . ', \'' . $user->name . '\')"><i class="fas fa-trash"></i></button>'
                 . '</div>';
        })
        ->rawColumns(['photo', 'status', 'can_attend_anywhere', 'can_anytime', 'work_schedule_info', 'geozones_info', 'action', 'karyawan_info', 'daily_work_hours'])
        ->make(true);
}
        public function create()
    {
        $geozones = Geozone::where('is_active', true)->get();
        $workSchedules = WorkSchedule::where('is_active', true)->get();
        $karyawans = Karyawan::orderBy('nama_lengkap', 'asc')->get(); // ✅ tambahan

        return view('dashboard.dashboard-admin.users.create', compact('geozones', 'workSchedules', 'karyawans'));
    }



      public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:users,name',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'face_descriptor' => 'nullable|string', // ✅ Ubah jadi nullable
            'photo' => 'nullable|string', // ✅ Ubah jadi nullable
            'geozones' => 'array|nullable',
            'can_attend_anywhere' => 'boolean',
            'can_anytime' => 'boolean',
            'work_schedule_id' => 'nullable|exists:work_schedules,id',
            'karyawan_id' => 'nullable|exists:karyawans,id', // ✅ tambahan
            'role' => 'required|in:admin,user,calon_karyawan',
            'daily_work_hours' => 'required',
        ]);

        // VALIDASI: Jika can_attend_anywhere = false, wajib pilih minimal 1 geozone
        if (!$request->boolean('can_attend_anywhere')) {
            if (empty($request->geozones) || count($request->geozones) == 0) {
                return response()->json([
                    'success' => false, 
                    'message' => 'Minimal harus memilih 1 geozone jika tidak bisa absen di mana saja'
                ], 422);
            }
        }

        // VALIDASI: Jika can_anytime = false, wajib pilih work schedule
        $workScheduleId = null;
        if (!$request->boolean('can_anytime')) {
            $workScheduleId = $request->work_schedule_id;
            if (!$workScheduleId) {
                return response()->json([
                    'success' => false, 
                    'message' => 'Work schedule harus dipilih jika tidak bisa absen kapan saja'
                ], 422);
            }
        }

        $userWorkDays = $this->userWorkDaysInput($request);
        if ($userWorkDays === false) {
            return response()->json(['success' => false, 'message' => 'Pilih minimal satu hari kerja, atau pilih "Ikut jadwal kerja".'], 422);
        }

        // Simpan foto
        $photoData = $request->photo;
        $photoName = 'user_' . time() . '_' . $request->name . '.jpg';
        if (strpos($photoData, 'data:image') === 0) {
            $photoData = substr($photoData, strpos($photoData, ',') + 1);
        }
        Storage::disk('public')->put('photos/' . $photoName, base64_decode($photoData));

        try {
            $user = User::create([
                'name' => $request->name,
                'password' => Hash::make($request->password),
                'email' => $request->email,
                'face_descriptor' => $request->face_descriptor,
                'photo' => 'photos/' . $photoName,
                'can_attend_anywhere' => $request->boolean('can_attend_anywhere'),
                'can_anytime' => $request->boolean('can_anytime'),
                'work_schedule_id' => $workScheduleId,
                'work_days' => $userWorkDays,
                 'karyawan_id' => $request->karyawan_id, // ✅ tambahan
                'role' => $request->role,
                'daily_work_hours' => $request->daily_work_hours,
            ]);

            // Sync geozones hanya jika can_attend_anywhere = false
            if (!$request->boolean('can_attend_anywhere') && $request->filled('geozones')) {
                $user->geozones()->sync($request->geozones);
            }
            // Jika can_attend_anywhere = true, tidak perlu sync geozone apapun
            // karena user bisa absen di mana saja

            return response()->json([
                'success' => true, 
                'message' => 'User berhasil didaftarkan!'
            ]);
        } catch (\Exception $e) {
            // Hapus foto jika terjadi error
            Storage::disk('public')->delete('photos/' . $photoName);
            
            return response()->json([
                'success' => false, 
                'message' => 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        
    }

    // ... di dalam UserController.php

    public function edit(User $manage_user)
    {
        $user = $manage_user;
        $geozones = Geozone::where('is_active', true)->get();
        $workSchedules = WorkSchedule::where('is_active', true)->get();
        $karyawans = Karyawan::orderBy('nama_lengkap', 'asc')->get(); // ✅ tambahan
        
        // Ambil ID geozone yang terkait dengan user
        $userGeozoneIds = $user->geozones->pluck('id')->toArray();

        return view('dashboard.dashboard-admin.users.edit', compact('user', 'geozones', 'workSchedules', 'userGeozoneIds','karyawans'));
    }

   public function update(Request $request, User $manage_user)
{
    $user = $manage_user;

    $request->validate([
        'name' => 'required|string|max:255|unique:users,name,' . $user->id,
        'email' => 'required|email|unique:users,email,' . $user->id,
        'password' => 'nullable|string|min:6',
        'face_descriptor' => 'nullable|string',
        'photo' => 'nullable|string',
        'geozones' => 'array|nullable',
        'can_attend_anywhere' => 'boolean',
        'can_anytime' => 'boolean',
        'work_schedule_id' => 'nullable|exists:work_schedules,id',
        'karyawan_id' => 'nullable|exists:karyawans,id',
        'role' => 'required|in:admin,user,calon_karyawan',
        'daily_work_hours' => 'required',
    ]);
    
    // VALIDASI: Jika can_attend_anywhere = false, wajib pilih minimal 1 geozone
    if (!$request->boolean('can_attend_anywhere')) {
        if (empty($request->geozones) || count($request->geozones) == 0) {
            return response()->json([
                'success' => false, 
                'message' => 'Minimal harus memilih 1 geozone jika tidak bisa absen di mana saja'
            ], 422);
        }
    }
    
    // VALIDASI: Jika can_anytime = false, wajib pilih work schedule
    $workScheduleId = null;
    if (!$request->boolean('can_anytime')) {
        $workScheduleId = $request->work_schedule_id;
        if (!$workScheduleId) {
            return response()->json([
                'success' => false, 
                'message' => 'Work schedule harus dipilih jika tidak bisa absen kapan saja'
            ], 422);
        }
    }

    $userWorkDays = $this->userWorkDaysInput($request);
    if ($userWorkDays === false) {
        return response()->json(['success' => false, 'message' => 'Pilih minimal satu hari kerja, atau pilih "Ikut jadwal kerja".'], 422);
    }

    try {
        // Update data user
        $user->name = $request->name;
        $user->email = $request->email;
        $user->can_attend_anywhere = $request->boolean('can_attend_anywhere');
        $user->can_anytime = $request->boolean('can_anytime');
        $user->work_schedule_id = $workScheduleId;
        if ($request->has('work_days_mode')) {
            $user->work_days = $userWorkDays;
        }
        $user->karyawan_id = $request->karyawan_id; // ✅ Tambahan baru
        $user->role = $request->role;
        $user->daily_work_hours = $request->daily_work_hours;
        
        // Update password jika diisi
        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        // Update foto dan face descriptor jika diisi
        if ($request->filled('photo')) {
            // Hapus foto lama jika ada
            if ($user->photo) {
                Storage::disk('public')->delete($user->photo);
            }
            $photoData = $request->photo;
            $photoName = 'user_' . time() . '_' . $request->name . '.jpg';
            if (strpos($photoData, 'data:image') === 0) {
                $photoData = substr($photoData, strpos($photoData, ',') + 1);
            }
            Storage::disk('public')->put('photos/' . $photoName, base64_decode($photoData));
            $user->photo = 'photos/' . $photoName;
        }
        
        // Update face descriptor jika diisi
        if ($request->filled('face_descriptor')) {
            $user->face_descriptor = $request->face_descriptor;
        }

        $user->save();

        // Handle geozone relationships
        if ($request->boolean('can_attend_anywhere')) {
            // Jika bisa absen di mana saja, hapus semua relasi geozone
            $user->geozones()->detach();
        } else {
            // Jika tidak bisa absen di mana saja, sync dengan geozone yang dipilih
            if ($request->filled('geozones')) {
                $user->geozones()->sync($request->geozones);
            }
        }

        return response()->json([
            'success' => true, 
            'message' => 'User berhasil diperbarui!'
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false, 
            'message' => 'Terjadi kesalahan saat memperbarui data: ' . $e->getMessage()
        ], 500);
    }
}
    public function destroy($id)
    {
        $user = User::findOrFail($id);
        
        // Hapus foto jika ada
        if ($user->photo) {
            Storage::disk('public')->delete($user->photo);
        }
        
        $user->delete();

        return response()->json(['success' => true, 'message' => 'User berhasil dihapus!']);
    }

    /**
     * Hari kerja khusus dari form user: null = ikut jadwal kerja, false = mode khusus tanpa hari dipilih.
     */
    private function userWorkDaysInput(Request $request): string|null|false
    {
        if ($request->input('work_days_mode') !== 'khusus') {
            return null;
        }

        return \App\Models\WorkSchedule::serializeWorkDays($request->input('work_days', [])) ?? false;
    }
}
