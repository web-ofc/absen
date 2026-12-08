<?php

namespace App\Http\Controllers;

use App\Models\OutsideZone;
use App\Http\Requests\StoreOutsideZoneRequest;
use App\Http\Requests\UpdateOutsideZoneRequest;
use App\Models\Karyawan;
use Illuminate\Http\Request;
use App\Models\PengajuanSakit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Validation\Rule; // Tambahkan ini
use Illuminate\Support\Facades\Validator; // Tambahkan ini

class OutsideZoneController extends Controller
{
    
       public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-outsidezones')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }
   public function index()
{
    $isAdmin = Auth::user()->role === 'admin';
    
    return view('dashboard.dashboard-admin.outsidezones.index', compact('isAdmin'));
}

/** ============ DATATABLES SERVER-SIDE ============ */
public function getData(Request $request)
{
    $user = Auth::user();
    $isAdmin = $user->role === 'admin';
    
    $query = OutsideZone::with(['karyawan', 'atasan']);

    // Filter berdasarkan role
    if (!$isAdmin) {
        $karyawan = $user->karyawan;
        
        if ($karyawan) {
            // User biasa hanya bisa lihat milik sendiri
            $query->where('karyawan_id', $karyawan->id);
        }
    }

    // Filter berdasarkan karyawan (admin only)
    if ($request->filled('karyawan_id')) {
        $query->where('karyawan_id', $request->karyawan_id);
    }

    // Filter berdasarkan status
    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

    // Filter berdasarkan range tanggal
    if ($request->filled('start_date')) {
        $query->whereDate('start_date', '>=', $request->start_date);
    }

    if ($request->filled('end_date')) {
        $query->whereDate('end_date', '<=', $request->end_date);
    }

    // Search
    if ($request->filled('search_value')) {
        $search = $request->search_value;
        $query->where(function($q) use ($search) {
            $q->whereHas('karyawan', function($kq) use ($search) {
                $kq->where('nama_lengkap', 'like', "%{$search}%")
                   ->orWhere('nik', 'like', "%{$search}%");
            })
            ->orWhere('alasan', 'like', "%{$search}%");
        });
    }

     // === Tambahkan ini untuk urutan ===
    $query->orderByRaw("
        CASE 
            WHEN status = 'pending' THEN 1
            WHEN status = 'approved' THEN 2
            WHEN status = 'rejected' THEN 3
            ELSE 4
        END
    ")->orderBy('created_at', 'desc');


    return DataTables::of($query)
        ->addIndexColumn()
        ->addColumn('nama_karyawan', function ($row) {
            return $row->karyawan ? $row->karyawan->nama_lengkap : '-';
        })
        ->addColumn('periode', function ($row) {
            return date('d M Y', strtotime($row->start_date)) . ' - ' . date('d M Y', strtotime($row->end_date));
        })
        ->addColumn('durasi', function ($row) {
            $start = \Carbon\Carbon::parse($row->start_date);
            $end = \Carbon\Carbon::parse($row->end_date);
            $days = $start->diffInDays($end) + 1;
            return '<span class="badge badge-light-info fw-bold">' . $days . ' hari</span>';
        })
        ->addColumn('status', function ($row) {
            $badges = [
                'pending' => '<span class="badge badge-warning">Pending</span>',
                'approved' => '<span class="badge badge-success">Approved</span>',
                'reject' => '<span class="badge badge-danger">Rejected</span>',
            ];
            return $badges[$row->status] ?? '-';
        })
        ->addColumn('approved_by_name', function ($row) {
            return $row->atasan ? $row->atasan->nama_lengkap : '-';
        })
        ->addColumn('alasan', function ($row) {
            return $row->alasan ? '<div class="text-gray-700">' . nl2br(htmlspecialchars($row->alasan)) . '</div>' : '<span class="text-muted fst-italic">-</span>';
        })
        ->addColumn('actions', function ($row) {
            $user = Auth::user();
            $isAdmin = $user->role === 'admin';
            $authKaryawanId = $user->karyawan->id ?? null;
            $isOwner = $row->karyawan_id === $authKaryawanId;

            $btn = '<div class="btn-group" role="group">';

            // Tombol Detail (semua bisa lihat)
            $btn .= '<button type="button" class="btn btn-sm btn-light-primary btn-show" data-id="' . $row->id . '" title="Detail">
                        <i class="ki-duotone ki-eye fs-3">
                            <span class="path1"></span>
                            <span class="path2"></span>
                            <span class="path3"></span>
                        </i>
                    </button>';

            // Tombol Approve/Reject: HANYA Admin, jika status pending
            if ($isAdmin && $row->status === 'pending') {
                $btn .= '<button type="button" class="btn btn-sm btn-light-success btn-approve" data-id="' . $row->id . '" title="Approve/Reject">
                            <i class="ki-duotone ki-check-circle fs-3">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                        </button>';
            }

            // ✅ TOMBOL EDIT
            // Admin → selalu bisa edit (semua status)
            // User → hanya bisa edit jika pending DAN owner
            if ($isAdmin) {
                // Admin bisa edit kapan pun (pending/approved/reject)
                $btn .= '<button type="button" class="btn btn-sm btn-light-warning btn-edit" data-id="' . $row->id . '" title="Edit">
                            <i class="ki-duotone ki-pencil fs-3">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                        </button>';
            } elseif ($row->status === 'pending' && $isOwner) {
                // User biasa hanya bisa edit milik sendiri yang pending
                $btn .= '<button type="button" class="btn btn-sm btn-light-warning btn-edit" data-id="' . $row->id . '" title="Edit">
                            <i class="ki-duotone ki-pencil fs-3">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                        </button>';
            }

            // ✅ TOMBOL DELETE
            // Admin → selalu bisa delete (semua status)
            // User → hanya bisa delete jika pending DAN owner
            if ($isAdmin) {
                // Admin bisa delete kapan pun (pending/approved/reject)
                $btn .= '<button type="button" class="btn btn-sm btn-light-danger btn-delete" data-id="' . $row->id . '" title="Delete">
                            <i class="ki-duotone ki-trash fs-3">
                                <span class="path1"></span>
                                <span class="path2"></span>
                                <span class="path3"></span>
                                <span class="path4"></span>
                                <span class="path5"></span>
                            </i>
                        </button>';
            } elseif ($row->status === 'pending' && $isOwner) {
                // User biasa hanya bisa delete milik sendiri yang pending
                $btn .= '<button type="button" class="btn btn-sm btn-light-danger btn-delete" data-id="' . $row->id . '" title="Delete">
                            <i class="ki-duotone ki-trash fs-3">
                                <span class="path1"></span>
                                <span class="path2"></span>
                                <span class="path3"></span>
                                <span class="path4"></span>
                                <span class="path5"></span>
                            </i>
                        </button>';
            }

            $btn .= '</div>';
            return $btn;
        })
        ->addColumn('created_by', function($row){
            return $row->createdBy ? $row->createdBy->name : '-';
        })
        ->addColumn('updated_by', function($row){
            return $row->updatedBy ? $row->updatedBy->name : '-';
        })
        ->rawColumns(['status', 'approved_by_name', 'actions', 'durasi', 'alasan'])
        ->make(true);
}

    /** ============ STORE (CREATE) ============ */
    public function store(Request $request)
    {
        $isAdmin = Auth::user()->role === 'admin';

        $rules = [
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
            'alasan'     => 'required|string|max:500',
        ];

        if ($isAdmin) {
            $rules['karyawan_id'] = 'required|exists:karyawans,id';
            $rules['status'] = 'nullable|in:pending,approved,reject';
        }

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $data = $request->only(['start_date', 'end_date', 'alasan', 'status']);

            if ($isAdmin) {
                // Admin bisa pilih karyawan
                $karyawan = Karyawan::find($request->karyawan_id);
                if ($karyawan) {
                    $data['karyawan_id'] = $karyawan->id;
                    $data['atasan_id'] = $karyawan->atasan_id;
                }
                $data['status'] = $request->status ?? 'pending';
                
                if (in_array($request->status, ['approved', 'reject'])) {
                    $data['approved_at'] = now();
                }
            } else {
                // User biasa (bawahan) - selalu pending
                $user = Auth::user()->load('karyawan');
                $data['karyawan_id'] = $user->karyawan->id ?? null;
                $data['atasan_id'] = $user->karyawan->atasan_id ?? null;
                $data['status'] = 'pending';
            }

            $data['created_by_id'] = Auth::id();
            OutsideZone::create($data);

            return response()->json([
                'success' => true,
                'message' => 'Pengajuan outside zone berhasil ditambahkan'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /** ============ SHOW (DETAIL) ============ */
    public function show($id)
    {
        $outsideZone = OutsideZone::with(['karyawan', 'atasan'])->findOrFail($id);
        
        // Cek akses
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        $karyawanId = $user->karyawan->id ?? null;
        
        if (!$isAdmin) {
            $isOwner = $outsideZone->karyawan_id === $karyawanId;
            
            // Cek apakah user adalah atasan
            $isAtasan = false;
            if ($karyawanId && $outsideZone->karyawan) {
                $isAtasan = $outsideZone->karyawan->atasan_id === $karyawanId;
            }
            
            if (!$isOwner && !$isAtasan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses'
                ], 403);
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $outsideZone->id,
                'karyawan' => $outsideZone->karyawan,
                'atasan' => $outsideZone->atasan,
                'start_date' => $outsideZone->start_date,
                'end_date' => $outsideZone->end_date,
                'status' => $outsideZone->status,
                'alasan' => $outsideZone->alasan,
                'approved_at' => $outsideZone->approved_at,
            ]
        ]);
    }

    /** ============ EDIT (AMBIL DATA UNTUK MODAL) ============ */
    public function edit($id)
    {
        $outsideZone = OutsideZone::with(['karyawan', 'atasan'])->findOrFail($id);

        // Hanya owner (bukan atasan) dan admin yang bisa edit
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        $karyawanId = $user->karyawan->id ?? null;
        
        if (!$isAdmin) {
            $isOwner = $outsideZone->karyawan_id === $karyawanId;
            
            // Cek apakah user adalah atasan (atasan tidak bisa edit)
            $isAtasan = false;
            if ($karyawanId && $outsideZone->karyawan) {
                $isAtasan = $outsideZone->karyawan->atasan_id === $karyawanId;
            }
            
            if (!$isOwner || $isAtasan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk mengedit'
                ], 403);
            }
            
            if ($outsideZone->status !== 'pending') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya pengajuan dengan status pending yang bisa diedit'
                ], 403);
            }
        }

        return response()->json([
            'success' => true,
            'data' => $outsideZone
        ]);
    }

    /** ============ UPDATE ============ */
    public function update(Request $request, $id)
    {
        $isAdmin = Auth::user()->role === 'admin';
        $outsideZone = OutsideZone::findOrFail($id);

        // Cek akses: Hanya owner (bukan atasan) atau admin
        if (!$isAdmin) {
            $karyawanId = Auth::user()->karyawan->id ?? null;
            $isOwner = $outsideZone->karyawan_id === $karyawanId;
            
            // Cek apakah user adalah atasan (atasan tidak bisa edit)
            $isAtasan = false;
            if ($karyawanId && $outsideZone->karyawan) {
                $isAtasan = $outsideZone->karyawan->atasan_id === $karyawanId;
            }
            
            if (!$isOwner || $isAtasan || $outsideZone->status !== 'pending') {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk mengubah data ini'
                ], 403);
            }
        }

        $rules = [
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
            'alasan'     => 'required|string|max:500',
        ];

        if ($isAdmin) {
            $rules['karyawan_id'] = 'required|exists:karyawans,id';
            $rules['status'] = 'nullable|in:pending,approved,reject';
        }

        $validator = Validator::make($request->all(), $rules, [
            'start_date.required' => 'Tanggal mulai harus diisi',
            'end_date.required' => 'Tanggal selesai harus diisi',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai',
            'alasan.required' => 'Alasan harus diisi',
            'alasan.max' => 'Alasan maksimal 500 karakter',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $data = $request->only(['start_date', 'end_date', 'alasan']);

            if ($isAdmin) {
                // Admin bisa ganti karyawan & status
                $karyawan = Karyawan::find($request->karyawan_id);
                if ($karyawan) {
                    $data['karyawan_id'] = $karyawan->id;
                    $data['atasan_id'] = $karyawan->atasan_id;
                }

                $data['status'] = $request->status ?? $outsideZone->status;
                
                if (
                    in_array($request->status, ['approved', 'reject']) &&
                    $outsideZone->status === 'pending'
                ) {
                    $data['approved_at'] = now();
                }
            } else {
                // User biasa: tidak bisa ubah status, atasan_id otomatis
                $user = Auth::user()->load('karyawan');
                $data['karyawan_id'] = $user->karyawan->id ?? $outsideZone->karyawan_id;
                $data['atasan_id'] = $user->karyawan->atasan_id ?? $outsideZone->atasan_id;
                $data['status'] = 'pending';
            }

            $data['updated_by_id'] = Auth::id();
            $outsideZone->update($data);

            return response()->json([
                'success' => true,
                'message' => 'Pengajuan outside zone berhasil diperbarui'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }


    /** ============ Halaman Approval Outside Zone untuk Atasan ============ */

    /**
 * Halaman Approval Outside Zone untuk Atasan
 */
    public function approvalOutsidezonesIndex()
    {
        $user = Auth::user();
        
        // Pastikan user punya karyawan_id
        if (!$user->karyawan_id) {
            abort(403, 'Unauthorized - You are not registered as an employee');
        }
        
        $karyawan = Karyawan::find($user->karyawan_id);
        
        // Cek apakah user adalah atasan (punya bawahan)
        if (!$karyawan || $karyawan->bawahan()->count() === 0) {
            abort(403, 'Unauthorized - You are not authorized as a supervisor');
        }
        
        return view('dashboard.dashboard-user.approval-outsidezone.index');
    }

    /**
     * DataTables Server-Side untuk Approval Outside Zone Atasan
     */
    public function getDataApprovalOutsidezones(Request $request)
    {
        $user = Auth::user();
        
        if (!$user->karyawan_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        
        $karyawan = Karyawan::find($user->karyawan_id);
        
        if (!$karyawan) {
            return response()->json(['error' => 'Employee not found'], 404);
        }
        
        // Ambil ID bawahan
        $bawahanIds = $karyawan->bawahan()->pluck('id')->toArray();
        
        if (count($bawahanIds) === 0) {
            return response()->json(['error' => 'No subordinates found'], 403);
        }
        
        // Query hanya untuk pengajuan bawahan
        $query = OutsideZone::with(['karyawan', 'atasan'])
            ->whereIn('karyawan_id', $bawahanIds);
        
        // Filter berdasarkan status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        
        // Filter berdasarkan range tanggal
        if ($request->filled('start_date')) {
            $query->whereDate('start_date', '>=', $request->start_date);
        }
        
        if ($request->filled('end_date')) {
            $query->whereDate('end_date', '<=', $request->end_date);
        }
        
        // Search
        if ($request->filled('search_value')) {
            $search = $request->search_value;
            $query->where(function($q) use ($search) {
                $q->whereHas('karyawan', function($kq) use ($search) {
                    $kq->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
                })
                ->orWhere('alasan', 'like', "%{$search}%");
            });
        }
        
        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('nama_karyawan', function ($row) {
                $avatar = $row->karyawan && $row->karyawan->foto 
                    ? asset('storage/' . $row->karyawan->foto) 
                    : asset('assets/media/avatars/blank.png');
                
                return '<div class="d-flex align-items-center">
                            <div class="symbol symbol-circle symbol-50px overflow-hidden me-3">
                                <div class="symbol-label">
                                    <img src="' . $avatar . '" alt="' . ($row->karyawan ? $row->karyawan->nama_lengkap : '') . '" class="w-100">
                                </div>
                            </div>
                            <div class="d-flex flex-column">
                                <span class="text-gray-800 fw-bold mb-1">' . ($row->karyawan ? $row->karyawan->nama_lengkap : '-') . '</span>
                                <span class="text-muted fw-semibold text-muted d-block fs-7">' . ($row->karyawan ? $row->karyawan->nik : '-') . '</span>
                            </div>
                        </div>';
            })
            ->addColumn('periode', function ($row) {
                return '<div class="d-flex flex-column">
                            <span class="text-gray-800 fw-bold">' . date('d M Y', strtotime($row->start_date)) . '</span>
                            <span class="text-muted fw-semibold fs-7">s/d</span>
                            <span class="text-gray-800 fw-bold">' . date('d M Y', strtotime($row->end_date)) . '</span>
                        </div>';
            })
            ->addColumn('durasi', function ($row) {
                $start = \Carbon\Carbon::parse($row->start_date);
                $end = \Carbon\Carbon::parse($row->end_date);
                $days = $start->diffInDays($end) + 1;
                return '<span class="badge badge-light-info fw-bold fs-7">' . $days . ' Hari</span>';
            })
            ->addColumn('status', function ($row) {
                $badges = [
                    'pending' => '<span class="badge badge-light-warning fw-bold">Pending</span>',
                    'approved' => '<span class="badge badge-light-success fw-bold">Approved</span>',
                    'reject' => '<span class="badge badge-light-danger fw-bold">Rejected</span>',
                ];
                return $badges[$row->status] ?? '-';
            })
            ->addColumn('approved_by_name', function ($row) {
                if ($row->status === 'pending') {
                    return '<span class="text-muted fst-italic">-</span>';
                }
                return $row->atasan ? '<span class="text-gray-800">' . $row->atasan->nama_lengkap . '</span>' : '-';
            })
            ->addColumn('approved_at', function ($row) {
                if ($row->approved_at) {
                    return '<span class="text-gray-800">' . date('d M Y H:i', strtotime($row->approved_at)) . '</span>';
                }
                return '<span class="text-muted fst-italic">-</span>';
            })
            ->addColumn('alasan', function ($row) {
                if (!$row->alasan) {
                    return '<span class="text-muted fst-italic">No reason provided</span>';
                }
                
                $alasan = htmlspecialchars($row->alasan);
                $shortAlasan = strlen($alasan) > 50 ? substr($alasan, 0, 50) . '...' : $alasan;
                
                return '<div class="text-gray-700">' . nl2br($shortAlasan) . '</div>';
            })
            ->addColumn('actions', function ($row) {
                $btn = '<div class="btn-group" role="group">';
                
                // Tombol Detail (semua bisa lihat)
                $btn .= '<button type="button" class="btn btn-sm btn-light-primary btn-show" data-id="' . $row->id . '" title="Detail">
                            <i class="ki-duotone ki-eye fs-3">
                                <span class="path1"></span>
                                <span class="path2"></span>
                                <span class="path3"></span>
                            </i>
                        </button>';
                
                // Tombol Approve/Reject hanya untuk status pending
                if ($row->status === 'pending') {
                    $btn .= '<button type="button" class="btn btn-sm btn-light-success btn-approve" data-id="' . $row->id . '" title="Approve/Reject">
                                <i class="ki-duotone ki-check-circle fs-3">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                            </button>';
                }
                
                $btn .= '</div>';
                return $btn;
            })
            ->addColumn('created_at', function($row){
                return date('d M Y H:i', strtotime($row->created_at));
            })
            ->rawColumns(['nama_karyawan', 'periode', 'status', 'approved_by_name', 'approved_at', 'actions', 'durasi', 'alasan'])
            ->make(true);
    }
    public function getDataApprovalOutsidezonesPending(Request $request)
    {
        $user = Auth::user();
        
        if (!$user->karyawan_id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        
        $karyawan = Karyawan::find($user->karyawan_id);
        
        if (!$karyawan) {
            return response()->json(['error' => 'Employee not found'], 404);
        }
        
        // Ambil ID bawahan
        $bawahanIds = $karyawan->bawahan()->pluck('id')->toArray();
        
        if (count($bawahanIds) === 0) {
            return response()->json(['error' => 'No subordinates found'], 403);
        }
        
        // Query hanya untuk pengajuan bawahan
        $query = OutsideZone::with(['karyawan', 'atasan'])
            ->where('status', 'pending')
            ->whereIn('karyawan_id', $bawahanIds);
        
       
        
        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('nama_karyawan', function ($row) {
                $avatar = $row->karyawan && $row->karyawan->foto 
                    ? asset('storage/' . $row->karyawan->foto) 
                    : asset('assets/media/avatars/blank.png');
                
                return '<div class="d-flex align-items-center">
                            <div class="symbol symbol-circle symbol-50px overflow-hidden me-3">
                                <div class="symbol-label">
                                    <img src="' . $avatar . '" alt="' . ($row->karyawan ? $row->karyawan->nama_lengkap : '') . '" class="w-100">
                                </div>
                            </div>
                            <div class="d-flex flex-column">
                                <span class="text-gray-800 fw-bold mb-1">' . ($row->karyawan ? $row->karyawan->nama_lengkap : '-') . '</span>
                                <span class="text-muted fw-semibold text-muted d-block fs-7">' . ($row->karyawan ? $row->karyawan->nik : '-') . '</span>
                            </div>
                        </div>';
            })
            ->addColumn('periode', function ($row) {
                return '<div class="d-flex flex-column">
                            <span class="text-gray-800 fw-bold">' . date('d M Y', strtotime($row->start_date)) . '</span>
                            <span class="text-muted fw-semibold fs-7">s/d</span>
                            <span class="text-gray-800 fw-bold">' . date('d M Y', strtotime($row->end_date)) . '</span>
                        </div>';
            })
            ->addColumn('durasi', function ($row) {
                $start = \Carbon\Carbon::parse($row->start_date);
                $end = \Carbon\Carbon::parse($row->end_date);
                $days = $start->diffInDays($end) + 1;
                return '<span class="badge badge-light-info fw-bold fs-7">' . $days . ' Hari</span>';
            })
            ->addColumn('status', function ($row) {
                $badges = [
                    'pending' => '<span class="badge badge-light-warning fw-bold">Pending</span>',
                    'approved' => '<span class="badge badge-light-success fw-bold">Approved</span>',
                    'reject' => '<span class="badge badge-light-danger fw-bold">Rejected</span>',
                ];
                return $badges[$row->status] ?? '-';
            })
            ->addColumn('approved_by_name', function ($row) {
                if ($row->status === 'pending') {
                    return '<span class="text-muted fst-italic">-</span>';
                }
                return $row->atasan ? '<span class="text-gray-800">' . $row->atasan->nama_lengkap . '</span>' : '-';
            })
            ->addColumn('approved_at', function ($row) {
                if ($row->approved_at) {
                    return '<span class="text-gray-800">' . date('d M Y H:i', strtotime($row->approved_at)) . '</span>';
                }
                return '<span class="text-muted fst-italic">-</span>';
            })
            ->addColumn('alasan', function ($row) {
                if (!$row->alasan) {
                    return '<span class="text-muted fst-italic">No reason provided</span>';
                }
                
                $alasan = htmlspecialchars($row->alasan);
                $shortAlasan = strlen($alasan) > 50 ? substr($alasan, 0, 50) . '...' : $alasan;
                
                return '<div class="text-gray-700">' . nl2br($shortAlasan) . '</div>';
            })
            ->addColumn('actions', function ($row) {
                $btn = '<div class="btn-group" role="group">';
                
                // Tombol Approve/Reject hanya untuk status pending
                if ($row->status === 'pending') {
                    $btn .= '<button type="button" class="btn btn-sm btn-light-success btn-approve" data-id="' . $row->id . '" title="Approve/Reject">
                                <i class="ki-duotone ki-check-circle fs-3">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                            </button>';
                }
                
                $btn .= '</div>';
                return $btn;
            })
            ->addColumn('created_at', function($row){
                return date('d M Y H:i', strtotime($row->created_at));
            })
            ->rawColumns(['nama_karyawan', 'periode', 'status', 'approved_by_name', 'approved_at', 'actions', 'durasi', 'alasan'])
            ->make(true);
    }
    /** ============ APPROVE/REJECT (ADMIN & ATASAN ONLY) ============ */
    public function approve(Request $request, $id)
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        $outsideZone = OutsideZone::findOrFail($id);
        
        // Cek akses: Hanya admin atau atasan yang bisa approve
        if (!$isAdmin) {
            $karyawanId = $user->karyawan->id ?? null;
            $isAtasan = false;
            
            if ($karyawanId && $outsideZone->karyawan) {
                $isAtasan = $outsideZone->karyawan->atasan_id === $karyawanId;
            }
            
            if (!$isAtasan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk menyetujui pengajuan'
                ], 403);
            }
        }

        // Validasi jika sudah approved/rejected
        if ($outsideZone->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Pengajuan ini sudah diproses sebelumnya'
            ], 400);
        }

        $request->validate([
            'status' => 'required|in:approved,reject',
        ]);

        $outsideZone->update([
            'status' => $request->status,
            'approved_at' => now(),
            'updated_by_id' => Auth::id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => $request->status === 'approved' ? 'Pengajuan berhasil disetujui' : 'Pengajuan berhasil ditolak'
        ]);
    }

    /** ============ DESTROY ============ */
    public function destroy($id)
    {
        $outsideZone = OutsideZone::findOrFail($id);
        
        // Cek akses: Hanya owner (bukan atasan) dan admin yang bisa delete
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        
        if (!$isAdmin) {
            $karyawanId = $user->karyawan->id ?? null;
            $isOwner = $outsideZone->karyawan_id === $karyawanId;
            
            // Cek apakah user adalah atasan (atasan tidak bisa delete)
            $isAtasan = false;
            if ($karyawanId && $outsideZone->karyawan) {
                $isAtasan = $outsideZone->karyawan->atasan_id === $karyawanId;
            }
            
            if (!$isOwner || $isAtasan || $outsideZone->status !== 'pending') {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk menghapus data ini'
                ], 403);
            }
        }
        
        try {
            $outsideZone->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Data berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }
}
