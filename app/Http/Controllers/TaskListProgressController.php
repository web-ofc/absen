<?php

namespace App\Http\Controllers;

use App\Models\TaskListProgress;
use App\Models\Karyawan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Gate;
use App\Exports\TaskListProgressExport;
use Maatwebsite\Excel\Facades\Excel;

class TaskListProgressController extends Controller
{
    
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-tasklist')) {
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
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        
        // Ambil data untuk dropdown
        $karyawans = Karyawan::with('user:id,name,karyawan_id')
            ->select('id', 'nama_lengkap', 'nik')
            ->get();
        
        // Cek apakah user punya bawahan
        $hasBawahan = false;
        $pendingCount = 0;
        $approvedCount = 0;
        
        if (!$isAdmin && $user->karyawan) {
            $hasBawahan = Karyawan::where('atasan_id', $user->karyawan_id)->exists();
            
            // Hitung pending dan approved task dari bawahan
            if ($hasBawahan) {
                // COUNT UNTUK: Task dimana user adalah atasan_id ATAU bawahan user di-CC
                $pendingCount = TaskListProgress::where(function($q) use ($user) {
                        $q->where('atasan_id', $user->karyawan_id)
                        ->orWhereHas('ccKaryawan', function($subQ) use ($user) {
                            $subQ->where('atasan_id', $user->karyawan_id);
                        });
                    })
                    ->where('status', 'pending')
                    ->count();
                    
                $approvedCount = TaskListProgress::where(function($q) use ($user) {
                        $q->where('atasan_id', $user->karyawan_id)
                        ->orWhereHas('ccKaryawan', function($subQ) use ($user) {
                            $subQ->where('atasan_id', $user->karyawan_id);
                        });
                    })
                    ->where('status', 'approved')
                    ->count();
            }
        }

        $companies = [
            'CEK.PT', 'EDF.PT', 'GDF.PT', 'GSP.PT', 'IFS.PT',
            'KLI.PT', 'NUSA.PT', 'PLM.PT', 'PSI.PT', 'PTT.PT',
            'RTF.PT', 'TIH.PT', 'TLC.PT', 'GROUP'
        ];
        
        return view('dashboard.dashboard-admin.task-list-progress.index', 
    compact('karyawans', 'isAdmin', 'hasBawahan', 'pendingCount', 'approvedCount', 'companies'));
    }

    /**
 * DataTables data source
 */
public function getData(Request $request)
{
    $user = Auth::user();
    $isAdmin = $user->role === 'admin';
    
    // Query dengan eager loading untuk optimasi
    $query = TaskListProgress::query()
        ->with([
            'karyawan:id,nama_lengkap,nik',
            'ccKaryawan:id,nama_lengkap,nik',
            'atasan:id,nama_lengkap,nik'
        ])
        ->select('task_list_progress.*');
    
    // Filter data berdasarkan role
    if (!$isAdmin && $user->karyawan) {
        // User biasa: lihat task miliknya ATAU task yang dia di-CC
        $query->where(function($q) use ($user) {
            $q->where('karyawan_id', $user->karyawan_id)
              ->orWhere('cc_karyawan_id', $user->karyawan_id);
        });
    }
    // Admin: lihat semua task (no filter)
    
    // CUSTOM ORDERING: Pending dulu, baru Approved
    // Lalu sort by date_pengajuan DESC (terbaru dulu)
    $query->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
          ->orderBy('date_pengajuan', 'desc');
    
    return DataTables::of($query)
        ->addIndexColumn()
        ->addColumn('karyawan_name', function($row) {
            return $row->karyawan ? $row->karyawan->nama_lengkap . ' (' . $row->karyawan->nik . ')' : '-';
        })
        ->addColumn('cc_karyawan_name', function($row) {
            return $row->ccKaryawan ? $row->ccKaryawan->nama_lengkap . ' (' . $row->ccKaryawan->nik . ')' : '-';
        })
        ->addColumn('atasan_name', function($row) {
            return $row->atasan ? $row->atasan->nama_lengkap . ' (' . $row->atasan->nik . ')' : '-';
        })
        ->addColumn('status_badge', function($row) {
            $badge = $row->status === 'approved' 
                ? '<span class="badge bg-success">Approved</span>' 
                : '<span class="badge bg-warning">Pending</span>';
            return $badge;
        })
        ->addColumn('action', function($row) use ($isAdmin, $user) {

            $isOwner = $row->karyawan_id == $user->karyawan_id;
            $isCC    = $row->cc_karyawan_id == $user->karyawan_id;

            // Mulai wrapper flex
            $buttons = '<div class="d-flex align-items-center gap-1">';

            // Edit button
            if ($isAdmin || ($isOwner && $row->status === 'pending')) {
                $buttons .= '
                    <a href="'.route('manage-tasklist.edit', $row->id).'" 
                    class="btn btn-sm btn-warning d-flex align-items-center justify-content-center">
                        <i class="bi bi-pencil"></i>
                    </a>
                ';
            }

            // Delete button
            // Delete button - PAKAI DATA-ID
            if ($isAdmin || ($isOwner && $row->status === 'pending')) {
                $buttons .= '
                    <button type="button" 
                            class="btn btn-sm btn-danger d-flex align-items-center justify-content-center delete-btn"
                            data-id="'.$row->id.'">
                        <i class="bi bi-trash"></i>
                    </button>
                ';
            }

            // CC only
            if (!$isOwner && $isCC && !$isAdmin) {
                $buttons .= '<span class="badge bg-secondary">CC Only</span>';
            }

            // Kalau kosong
            if ($buttons === '<div class="d-flex align-items-center gap-1">') {
                $buttons .= '<span class="text-muted">View Only</span>';
            }

            // Tutup wrapper flex
            $buttons .= '</div>';

            return $buttons;
        })

        ->editColumn('date_pengajuan', function($row) {
            if (!$row->date_pengajuan) return '-';
            return $row->date_pengajuan instanceof \Carbon\Carbon 
                ? $row->date_pengajuan->format('d/m/Y')
                : date('d/m/Y', strtotime($row->date_pengajuan));
        })
        ->editColumn('approved_at', function($row) {
            if (!$row->approved_at) return '-';
            return $row->approved_at instanceof \Carbon\Carbon 
                ? $row->approved_at->format('d/m/Y H:i')
                : date('d/m/Y H:i', strtotime($row->approved_at));
        })
        ->addColumn('company', function($row) {
            return $row->company ?? '-';
        })
        ->rawColumns(['status_badge', 'action'])
        ->make(true);
}

    /**
     * DataTables untuk pending approval (khusus atasan)
     */

   public function getPendingApprovalData(Request $request)
{
    $user = Auth::user();
    $statusFilter = $request->get('status', 'pending');
    
    $query = TaskListProgress::query()
        ->with([
            'karyawan:id,nama_lengkap,nik',
            'ccKaryawan:id,nama_lengkap,nik'
        ])
        // UBAH INI - Tambah kondisi untuk cc_karyawan yang bawahannya
        ->where(function($q) use ($user) {
            // Task dimana user adalah atasan
            $q->where('task_list_progress.atasan_id', $user->karyawan_id)
              // ATAU task dimana bawahan user di-CC
              ->orWhereHas('ccKaryawan', function($subQ) use ($user) {
                  $subQ->where('karyawans.atasan_id', $user->karyawan_id);
              });
        });
    
    if ($statusFilter !== 'all') {
        $query->where('status', $statusFilter);
    }
    
    $query->select('task_list_progress.*');
    
    return DataTables::of($query)
        ->addIndexColumn()
        ->addColumn('karyawan_name', function($row) {
            return $row->karyawan ? $row->karyawan->nama_lengkap . ' (' . $row->karyawan->nik . ')' : '-';
        })
        ->addColumn('cc_karyawan_name', function($row) {
            return $row->ccKaryawan ? $row->ccKaryawan->nama_lengkap . ' (' . $row->ccKaryawan->nik . ')' : '-';
        })
        ->addColumn('status_badge', function($row) {
            return $row->status === 'approved' 
                ? '<span class="badge bg-success">Approved</span>'
                : '<span class="badge bg-warning">Pending Approval</span>';
        })
        ->addColumn('action', function($row) use ($user) {

            $buttons = '<div class="d-flex align-items-center gap-2">';

            if ($row->status === 'pending') {
                
                // CEK: Apakah user adalah atasan langsung atau atasan dari CC
                $isDirectAtasan = $row->atasan_id == $user->karyawan_id;
                $isAtasanOfCC = $row->ccKaryawan && $row->ccKaryawan->atasan_id == $user->karyawan_id;

                // Approve & Forward hanya untuk atasan langsung
                if ($isDirectAtasan) {
                    // Approve
                    $buttons .= '
                        <button type="button" 
                                class="btn btn-light btn-sm btn-active-light-success approve-btn"
                                data-id="'.$row->id.'">
                            <i class="ki-outline ki-check fs-2"></i> Approved
                        </button>
                    ';

                    // Forward (jika punya atasan)
                    if ($user->karyawan && $user->karyawan->atasan_id) {
                        $buttons .= '
                            <button type="button" 
                                    class="btn btn-light btn-sm btn-active-light-primary forward-btn"
                                    data-id="'.$row->id.'">
                                <i class="ki-outline ki-arrow-up fs-2"></i> Forward
                            </button>
                        ';
                    }
                }
                
                // Jika cuma atasan dari CC (view only)
                if (!$isDirectAtasan && $isAtasanOfCC) {
                    $buttons .= '<span class="badge bg-info">CC Supervisor (View Only)</span>';
                }
            }

            $buttons .= '</div>';

            if ($row->status !== 'pending') {
                return '<span class="text-muted">-</span>';
            }

            return $buttons;
        })

        ->editColumn('date_pengajuan', function($row) {
            if (!$row->date_pengajuan) return '-';
            return $row->date_pengajuan instanceof \Carbon\Carbon 
                ? $row->date_pengajuan->format('d/m/Y')
                : date('d/m/Y', strtotime($row->date_pengajuan));
        })
        ->editColumn('approved_at', function($row) {
            if (!$row->approved_at) return '-';
            return $row->approved_at instanceof \Carbon\Carbon 
                ? $row->approved_at->format('d/m/Y H:i')
                : date('d/m/Y H:i', strtotime($row->approved_at));
        })
        ->addColumn('company', function($row) {
            return $row->company ?? '-';
        })
        ->rawColumns(['status_badge', 'action'])
        ->make(true);
}

    // Tambahin di TaskListProgressController.php

    /**
     * Forward task ke atasan (copy task yang sudah approved)
     */
   /**
 * Forward task ke atasan (copy task yang masih pending)
 */
public function forward(Request $request, $id)
{
    $user = Auth::user();
    
    if (!$user->karyawan) {
        return response()->json(['success' => false, 'message' => 'Anda belum terdaftar sebagai karyawan!'], 403);
    }
    
    $task = TaskListProgress::findOrFail($id);
    
    // Cek apakah task masih pending (bukan approved)
    if ($task->status !== 'pending') {
        return response()->json(['success' => false, 'message' => 'Hanya task pending yang bisa di-forward!'], 400);
    }
    
    // Cek apakah user adalah atasan dari task ini
    if ($task->atasan_id != $user->karyawan_id) {
        return response()->json(['success' => false, 'message' => 'Anda bukan atasan dari task ini!'], 403);
    }
    
    // Cek apakah user punya atasan (untuk di-forward)
    if (!$user->karyawan->atasan_id) {
        return response()->json(['success' => false, 'message' => 'Anda tidak memiliki atasan untuk menerima forward task ini!'], 400);
    }
    
    // Cek apakah task ini sudah pernah di-forward
    $existingForward = TaskListProgress::where('reference_id', $task->id)
        ->where('status', 'pending')
        ->exists();
    
    if ($existingForward) {
        return response()->json(['success' => false, 'message' => 'Task ini sudah di-forward sebelumnya!'], 400);
    }
    
    DB::beginTransaction();
    try {
        // Copy task dengan reference_id ke task bawahan
        $newTask = TaskListProgress::create([
            'karyawan_id' => $user->karyawan_id, // User yang forward jadi karyawan
            'atasan_id' => $user->karyawan->atasan_id, // Atasan dari user yang forward
            'date_pengajuan' => now()->toDateString(), // Tanggal hari ini
            'task_list_pending' => $task->task_list_pending . ' (Forwarded from: ' . $task->karyawan->nama_lengkap . ')',
            'status' => 'pending', // Reset ke pending
             'company' => $task->company, // TAMBAHIN INI - COPY COMPANY DARI TASK ASLI
            'approved_at' => null,
            'reference_id' => $task->id // SIMPAN ID TASK BAWAHAN
        ]);
        
        DB::commit();
        
        return response()->json([
            'success' => true, 
            'message' => 'Task berhasil di-forward ke atasan Anda!'
        ]);
        
    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'success' => false, 
            'message' => 'Terjadi kesalahan: ' . $e->getMessage()
        ], 500);
    }
}

 /**
 * Export My Tasks ke Excel
 */
public function exportMyTasks(Request $request)
{
    ini_set('max_execution_time', 300);
    ini_set('memory_limit', '1024M');
    
    $request->validate([
        'start_date' => 'required|date',
        'end_date' => 'required|date|after_or_equal:start_date',
    ]);
    
    $startDate = $request->start_date;
    $endDate = $request->end_date;
    
    \Log::info('Export My Tasks', [
        'start_date' => $startDate,
        'end_date' => $endDate,
        'user_id' => auth()->id()
    ]);
    
    $fileName = 'My_Tasks_' . date('d-m-Y', strtotime($startDate)) . '_to_' . date('d-m-Y', strtotime($endDate)) . '.xlsx';
    
    return Excel::download(
        new TaskListProgressExport($startDate, $endDate, 'my_tasks'), 
        $fileName
    );
}

/**
 * Export Pending Approval ke Excel
 */
public function exportPendingApproval(Request $request)
{
    ini_set('max_execution_time', 300);
    ini_set('memory_limit', '1024M');
    
    $request->validate([
        'start_date' => 'required|date',
        'end_date' => 'required|date|after_or_equal:start_date',
    ]);
    
    $startDate = $request->start_date;
    $endDate = $request->end_date;
    
    \Log::info('Export Pending Approval', [
        'start_date' => $startDate,
        'end_date' => $endDate,
        'user_id' => auth()->id()
    ]);
    
    $fileName = 'Pending_Approval_' . date('d-m-Y', strtotime($startDate)) . '_to_' . date('d-m-Y', strtotime($endDate)) . '.xlsx';
    
    return Excel::download(
        new TaskListProgressExport($startDate, $endDate, 'pending_approval'), 
        $fileName
    );
}
    /**
     * Show the form for creating a new resource.
     * Return data karyawan untuk dropdown di modal
     */
    public function create()
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';

        $companies = [
            'CEK.PT', 'EDF.PT', 'GDF.PT', 'GSP.PT', 'IFS.PT',
            'KLI.PT', 'NUSA.PT', 'PLM.PT', 'PSI.PT', 'PTT.PT',
            'RTF.PT', 'TIH.PT', 'TLC.PT', 'GROUP'
        ];
        
        // Ambil data karyawan untuk dropdown
        $karyawans = Karyawan::with('user:id,name,karyawan_id')
            ->select('id', 'nama_lengkap', 'nik')
            ->orderBy('nama_lengkap')
            ->get();
        
        return response()->json([
            'success' => true,
            'karyawans' => $karyawans,
            'companies' => $companies, // TAMBAHIN INI
            'isAdmin' => $isAdmin
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        
        // Validation rules berbeda untuk admin dan user
        $rules = [
            'date_pengajuan' => 'required|date',
            'task_list_pending' => 'required|string|max:255',
            'cc_karyawan_id' => 'nullable|exists:karyawans,id',
            'company' => 'nullable|string|max:50',
        ];
        
        if ($isAdmin) {
            $rules['karyawan_id'] = 'required|exists:karyawans,id';
            $rules['status'] = 'nullable|in:pending,approved';
        }
        
        $validated = $request->validate($rules);
        
        DB::beginTransaction();
        try {
            // Auto-fill atasan_id dari karyawan_id (berlaku untuk admin & user)
            if ($isAdmin) {
                // Admin: ambil atasan_id dari karyawan yang dipilih
                $karyawan = Karyawan::find($validated['karyawan_id']);
                $validated['atasan_id'] = $karyawan ? $karyawan->atasan_id : null;
                $validated['status'] = $request->status ?? 'pending';
            } else {
                // User biasa: auto-fill dari data karyawan user
                if (!$user->karyawan) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Anda belum terdaftar sebagai karyawan!'
                    ], 403);
                }
                
                $validated['karyawan_id'] = $user->karyawan_id;
                $validated['atasan_id'] = $user->karyawan->atasan_id;
                $validated['status'] = 'pending';
            }
            
            // Validasi: atasan_id tidak boleh sama dengan karyawan_id
            if (isset($validated['atasan_id']) && $validated['atasan_id'] == $validated['karyawan_id']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Atasan tidak boleh sama dengan karyawan!'
                ], 422);
            }
            
            // Set approved_at jika status approved
            if (isset($validated['status']) && $validated['status'] === 'approved') {
                $validated['approved_at'] = now();
            }
            
            TaskListProgress::create($validated);
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Task list berhasil ditambahkan!'
            ]);
                
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
    }

    /**
     * Show the form for editing the specified resource.
     */
     /**
     * Show the form for editing the specified resource.
     */
   public function edit($id)
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        
        // FIXED: Tambahkan findOrFail untuk mengambil data berdasarkan ID
        $manage_tasklist = TaskListProgress::findOrFail($id);
        
        // Cek akses edit
        if (!$isAdmin) {
            if (!$user->karyawan || $manage_tasklist->karyawan_id != $user->karyawan_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk edit task ini.'
                ], 403);
            }
            
            if ($manage_tasklist->status === 'approved') {
                return response()->json([
                    'success' => false,
                    'message' => 'Task yang sudah approved tidak bisa diedit!'
                ], 403);
            }
        }
        
        return response()->json([
            'success' => true,
            'data' => [
                'id' => $manage_tasklist->id,
                'karyawan_id' => $manage_tasklist->karyawan_id,
                'cc_karyawan_id' => $manage_tasklist->cc_karyawan_id,
                'atasan_id' => $manage_tasklist->atasan_id,
                'company' => $manage_tasklist->company, // TAMBAHIN INI
                'date_pengajuan' => $manage_tasklist->date_pengajuan instanceof \Carbon\Carbon 
                    ? $manage_tasklist->date_pengajuan->format('Y-m-d')
                    : date('Y-m-d', strtotime($manage_tasklist->date_pengajuan)),
                'task_list_pending' => $manage_tasklist->task_list_pending,
                'status' => $manage_tasklist->status,
            ]
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
     /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        
        // FIXED: Tambahkan findOrFail untuk mengambil data berdasarkan ID
        $manage_tasklist = TaskListProgress::findOrFail($id);
        
        // Cek akses update
        if (!$isAdmin && $manage_tasklist->karyawan_id != $user->karyawan_id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk update task ini.'
            ], 403);
        }
        
        if (!$isAdmin && $manage_tasklist->status === 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Task yang sudah approved tidak bisa diubah!'
            ], 403);
        }
        
        // Validation rules
        $rules = [
            'date_pengajuan' => 'required|date',
            'task_list_pending' => 'required|string|max:255',
            'cc_karyawan_id' => 'nullable|exists:karyawans,id',
            'company' => 'nullable|string|max:50',
        ];
        
        if ($isAdmin) {
            $rules['karyawan_id'] = 'required|exists:karyawans,id';
            $rules['status'] = 'nullable|in:pending,approved';
        }
        
        $validated = $request->validate($rules);
        
        DB::beginTransaction();
        try {
            // Jika user biasa, tidak bisa ubah karyawan_id dan atasan_id
            if (!$isAdmin) {
                unset($validated['karyawan_id']);
                unset($validated['atasan_id']);
                unset($validated['status']);
            } else {
                // Admin: auto-fill atasan_id dari karyawan yang dipilih
                if (isset($validated['karyawan_id'])) {
                    $karyawan = Karyawan::find($validated['karyawan_id']);
                    $validated['atasan_id'] = $karyawan ? $karyawan->atasan_id : null;
                }
                
                $validated['status'] = $request->status ?? $manage_tasklist->status;
            }
            
            // Validasi: atasan_id tidak boleh sama dengan karyawan_id
            if (isset($validated['atasan_id']) && isset($validated['karyawan_id'])) {
                if ($validated['atasan_id'] == $validated['karyawan_id']) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Atasan tidak boleh sama dengan karyawan!'
                    ], 422);
                }
            }
            
            // Set approved_at jika status berubah jadi approved
            if (isset($validated['status']) && $validated['status'] === 'approved' && $manage_tasklist->status !== 'approved') {
                $validated['approved_at'] = now();
            }
            
            $manage_tasklist->update($validated);
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Task list berhasil diupdate!'
            ]);
                
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        
        // FIXED: Tambahkan findOrFail untuk mengambil data berdasarkan ID
        $manage_tasklist = TaskListProgress::findOrFail($id);
        
        // Cek akses delete
        if (!$isAdmin) {
            if (!$user->karyawan || $manage_tasklist->karyawan_id != $user->karyawan_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk hapus task ini.'
                ], 403);
            }
            
            if ($manage_tasklist->status === 'approved') {
                return response()->json([
                    'success' => false,
                    'message' => 'Task yang sudah approved tidak bisa dihapus!'
                ], 403);
            }
        }
        
        DB::beginTransaction();
        try {
            $manage_tasklist->delete();
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Task list berhasil dihapus!'
            ]);
                
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Approve task (untuk atasan)
     */
    /**
 * Approve task (untuk atasan)
 */
public function approve(Request $request, $id)
{
    $user = Auth::user();
    
    if (!$user->karyawan) {
        return response()->json(['success' => false, 'message' => 'Anda belum terdaftar sebagai karyawan!'], 403);
    }
    
    $task = TaskListProgress::findOrFail($id);
    
    // Cek apakah user adalah atasan dari task ini
    if ($task->atasan_id != $user->karyawan_id) {
        return response()->json(['success' => false, 'message' => 'Anda bukan atasan dari task ini!'], 403);
    }
    
    if ($task->status === 'approved') {
        return response()->json(['success' => false, 'message' => 'Task sudah di-approve sebelumnya!'], 400);
    }
    
    DB::beginTransaction();
    try {
        // Approve task ini
        $task->update([
            'status' => 'approved',
            'approved_at' => now()
        ]);
        
        // CASCADE APPROVE: Jika task ini punya reference_id, approve juga task referensi-nya
        if ($task->reference_id) {
            $referenceTask = TaskListProgress::find($task->reference_id);
            
            if ($referenceTask && $referenceTask->status === 'pending') {
                $referenceTask->update([
                    'status' => 'approved',
                    'approved_at' => now()
                ]);
            }
        }
        
        DB::commit();
        
        return response()->json([
            'success' => true, 
            'message' => 'Task berhasil di-approve!' . ($task->reference_id ? ' (Task bawahan juga ter-approve otomatis)' : '')
        ]);
        
    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'success' => false, 
            'message' => 'Terjadi kesalahan: ' . $e->getMessage()
        ], 500);
    }
}
}