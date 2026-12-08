<?php

namespace App\Http\Controllers;

use App\Models\IzinPulangCepat;
use Illuminate\Http\Request;
use App\Models\Karyawan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
class IzinPulangCepatController extends Controller
{
     /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $karyawans = Karyawan::select('id', 'nama_lengkap', 'nik')->orderBy('nama_lengkap')->get();
        return view('dashboard.dashboard-admin.izin-pulang-cepat.index', compact('karyawans'));
    }

    /**
     * Get data for DataTables (ServerSide)
     */
    public function getData(Request $request)
    {
        $user = Auth::user();
        
        // Query dengan eager loading untuk hindari N+1
        $query = IzinPulangCepat::with([
            'karyawan:id,nama_lengkap,nik',
            'atasan:id,nama_lengkap,nik',
            'createdBy:id,name',
            'updatedBy:id,name',
        ]);

        // Jika user biasa, hanya tampilkan data miliknya
        if ($user->role === 'user') {
            $query->where('karyawan_id', $user->karyawan_id);
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('karyawan_nama', function ($row) {
                return $row->karyawan ? $row->karyawan->nama_lengkap . ' (' . $row->karyawan->nik . ')' : '-';
            })
            ->addColumn('atasan_nama', function ($row) {
                return $row->atasan ? $row->atasan->nama_lengkap . ' (' . $row->atasan->nik . ')' : '-';
            })
            ->addColumn('created', function ($row) {
                return $row->createdBy ? $row->createdBy->name . ' (' . $row->atasan->nik . ')' : '-';
            })
            ->addColumn('updated', function ($row) {
                return $row->updatedBy ? $row->updatedBy->name . ' (' . $row->atasan->nik . ')' : '-';
            })
            ->addColumn('status_badge', function ($row) {
                $badges = [
                    'pending' => '<span class="badge badge-warning">Pending</span>',
                    'approved' => '<span class="badge badge-success">Approved</span>',
                    'reject' => '<span class="badge badge-danger">Rejected</span>',
                ];
                return $badges[$row->status] ?? '-';
            })
            ->addColumn('tanggal', function ($row) {
                return $row->date ? date('d/m/Y', strtotime($row->date)) : '-';
            })
            ->addColumn('approved_date', function ($row) {
                return $row->approved_at ? date('d/m/Y H:i', strtotime($row->approved_at)) : '-';
            })
            ->addColumn('action', function ($row) use ($user) {
                $btn = '';
                
                // Admin bisa semua action
                if ($user->role === 'admin') {
                    $btn .= '<button class="btn btn-icon btn-light-primary btn-sm me-1" onclick="editData(' . $row->id . ')" title="Edit">
                                <i class="ki-outline ki-notepad-edit fs-3"></i>
                            </button>';
                    $btn .= '<button class="btn btn-icon btn-light-danger btn-sm" onclick="deleteData(' . $row->id . ')" title="Delete">
                                <i class="ki-outline ki-trash fs-3"></i>
                            </button>';
                } 
                // User hanya bisa edit/delete jika status masih pending
                else if ($user->role === 'user' && $row->status === 'pending') {
                    $btn .= '<button class="btn btn-icon btn-light-primary btn-sm me-1" onclick="editData(' . $row->id . ')" title="Edit">
                                <i class="ki-outline ki-notepad-edit fs-3"></i>
                            </button>';
                    $btn .= '<button class="btn btn-icon btn-light-danger btn-sm" onclick="deleteData(' . $row->id . ')" title="Delete">
                                <i class="ki-outline ki-trash fs-3"></i>
                            </button>';
                } else {
                    $btn .= '<span class="badge badge-light-secondary">No Action</span>';
                }
                
                return $btn;
            })
            ->rawColumns(['status_badge', 'action', 'created'])
            ->make(true);
    }

    /** ============ Halaman Approval Izin Pulang Cepat untuk Atasan ============ */

    /**
     * Halaman Approval Izin Pulang Cepat untuk Atasan
     */
    public function approvalIzinPulcepIndex()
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
        
        return view('dashboard.dashboard-user.approval-izinpulcep.index');
    }

    /**
     * DataTables Server-Side untuk Approval Izin Pulang Cepat Atasan
     */
    public function getDataApprovalIzinPulcep(Request $request)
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
        $query = IzinPulangCepat::with(['karyawan', 'atasan'])
            ->whereIn('karyawan_id', $bawahanIds);
        
        // Filter berdasarkan status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        
        // Filter berdasarkan tanggal
        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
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
            ->addColumn('tanggal', function ($row) {
                return '<span class="text-gray-800 fw-bold">' . date('d M Y', strtotime($row->date)) . '</span>';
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
            ->rawColumns(['nama_karyawan', 'tanggal', 'status', 'approved_by_name', 'approved_at', 'actions', 'alasan'])
            ->make(true);
    }


    public function getDataApprovalIzinpulcepPending(Request $request)
    {
        $user = Auth::user();
        $karyawan = $user->karyawan;

        if (!$karyawan) {
            return DataTables::of([])->make(true);
        }

        $query = DB::table('izin_pulang_cepats as ipc')
            ->join('karyawans as k', 'ipc.karyawan_id', '=', 'k.id')
            ->leftJoin('karyawans as atasan', 'ipc.atasan_id', '=', 'atasan.id')
            ->where('ipc.atasan_id', $karyawan->id)
            ->where('ipc.status', 'pending')
            ->select(
                'ipc.id',
                'ipc.karyawan_id',
                'ipc.date',
                'ipc.status',
                'ipc.alasan',
                'ipc.approved_at',
                'ipc.created_at',
                'k.nama_lengkap as nama_karyawan',
                'k.nik',
                'atasan.nama_lengkap as approved_by_name'
            )
            ->orderByRaw("
                CASE 
                    WHEN ipc.status = 'pending' THEN 1
                    WHEN ipc.status = 'approved' THEN 2
                    WHEN ipc.status = 'reject' THEN 3
                    ELSE 4
                END
            ")
            ->orderBy('ipc.date', 'desc')
            ->orderBy('ipc.created_at', 'desc');

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('nama_karyawan', function($row) {
                return '<div class="d-flex flex-column">
                            <a href="#" class="text-gray-900 fw-bold fs-6">' . e($row->nama_karyawan) . '</a>
                            <span class="text-muted fw-semibold fs-7">NIK: ' . e($row->nik) . '</span>
                        </div>';
            })
            ->addColumn('tanggal', function($row) {
                $date = \Carbon\Carbon::parse($row->date);
                $dayName = $date->translatedFormat('l'); // Nama hari dalam bahasa Indonesia
                $formattedDate = $date->format('d M Y');
                
                // Badge untuk menandai apakah hari ini
                $badge = '';
                if ($date->isToday()) {
                    $badge = '<span class="badge badge-light-primary badge-sm ms-2">Hari Ini</span>';
                } elseif ($date->isTomorrow()) {
                    $badge = '<span class="badge badge-light-info badge-sm ms-2">Besok</span>';
                } elseif ($date->isPast()) {
                    $badge = '<span class="badge badge-light-danger badge-sm ms-2">Sudah Lewat</span>';
                }
                
                return '<div class="d-flex flex-column">
                            <span class="text-gray-800 fw-bold">' . $formattedDate . $badge . '</span>
                            <span class="text-muted fs-7">' . $dayName . '</span>
                        </div>';
            })
            ->addColumn('status_badge', function ($row) {
                $badges = [
                    'pending' => '<span class="badge badge-light-warning fw-bold">Menunggu Persetujuan</span>',
                    'approved' => '<span class="badge badge-light-success fw-bold">Disetujui</span>',
                    'reject' => '<span class="badge badge-light-danger fw-bold">Ditolak</span>',
                ];
                return $badges[$row->status] ?? '<span class="badge badge-light-secondary">Unknown</span>';
            })
            ->addColumn('alasan', function($row) {
                if ($row->alasan) {
                    $alasan = strlen($row->alasan) > 50 
                        ? substr($row->alasan, 0, 50) . '...' 
                        : $row->alasan;
                    return '<div class="text-gray-700">' . nl2br(htmlspecialchars($alasan)) . '</div>';
                }
                return '<span class="text-muted fst-italic">Tidak ada alasan</span>';
            })
            ->addColumn('approved_info', function($row) {
                if ($row->approved_at && $row->approved_by_name) {
                    $approvedDate = \Carbon\Carbon::parse($row->approved_at)->format('d M Y H:i');
                    return '<div class="d-flex flex-column">
                                <span class="text-gray-800 fw-semibold fs-7">' . e($row->approved_by_name) . '</span>
                                <span class="text-muted fs-8">' . $approvedDate . '</span>
                            </div>';
                }
                return '<span class="text-muted fs-7">-</span>';
            })
            ->addColumn('action', function ($row) {
                if ($row->status === 'pending') {
                    $dateFormatted = \Carbon\Carbon::parse($row->date)->format('d M Y');
                    
                    return '
                        <button class="btn btn-icon btn-light-success btn-sm approveIpcBtn" 
                            data-id="' . $row->id . '"
                            data-karyawan-id="' . $row->karyawan_id . '"
                            data-nama="' . e($row->nama_karyawan) . '"
                            data-nik="' . e($row->nik) . '"
                            data-date="' . $dateFormatted . '"
                            data-alasan="' . htmlspecialchars($row->alasan ?? '') . '"
                            title="Proses Persetujuan">
                            <i class="ki-duotone ki-check-circle fs-2">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                        </button>
                    ';
                }
                
                return '<span class="badge badge-light-secondary">Sudah Diproses</span>';
            })
            ->filter(function ($query) use ($request) {
                if ($request->has('search') && $request->search['value'] != '') {
                    $search = $request->search['value'];
                    $query->where(function($q) use ($search) {
                        $q->where('k.nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('k.nik', 'like', "%{$search}%")
                        ->orWhere('ipc.alasan', 'like', "%{$search}%");
                    });
                }
            })
            ->rawColumns(['nama_karyawan', 'tanggal', 'status_badge', 'alasan', 'approved_info', 'action'])
            ->make(true);
    }

    /** ============ APPROVE/REJECT (ATASAN ONLY) ============ */
    public function approve(Request $request, $id)
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        $izinPulcep = IzinPulangCepat::findOrFail($id);
        
        // Cek akses: Hanya admin atau atasan yang bisa approve
        if (!$isAdmin) {
            $karyawanId = $user->karyawan->id ?? null;
            $isAtasan = false;
            
            if ($karyawanId && $izinPulcep->karyawan) {
                $isAtasan = $izinPulcep->karyawan->atasan_id === $karyawanId;
            }
            
            if (!$isAtasan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk menyetujui pengajuan'
                ], 403);
            }
        }

        // Validasi jika sudah approved/rejected
        if ($izinPulcep->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Pengajuan ini sudah diproses sebelumnya'
            ], 400);
        }

        $request->validate([
            'status' => 'required|in:approved,reject',
        ]);

        $izinPulcep->update([
            'status' => $request->status,
            'atasan_id' => $user->karyawan_id, // Set atasan_id
            'approved_at' => now(),
            'updated_by_id' => Auth::id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => $request->status === 'approved' ? 'Pengajuan berhasil disetujui' : 'Pengajuan berhasil ditolak'
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        // Validation rules berbeda untuk admin dan user
        $rules = [
            'date' => 'required|date',
            'alasan' => 'required|string|max:255',
        ];

        // Admin bisa isi semua field
        if ($user->role === 'admin') {
            $rules['karyawan_id'] = 'required|exists:karyawans,id';
            $rules['status'] = 'required|in:pending,approved,reject';
        }

        $validated = $request->validate($rules);

        try {
            DB::beginTransaction();

            $data = [
                'date' => $validated['date'],
                'alasan' => $validated['alasan'],
                'created_by_id' => $user->id,
            ];

            if ($user->role === 'admin') {
                // Admin pilih karyawan, atasan otomatis dari karyawan
                $karyawan = Karyawan::find($validated['karyawan_id']);
                $data['karyawan_id'] = $validated['karyawan_id'];
                $data['atasan_id'] = $karyawan->atasan_id ?? null;
                $data['status'] = $validated['status'];
                
                // Jika status approved, set approved_at
                if ($validated['status'] === 'approved') {
                    $data['approved_at'] = now();
                }
            } else {
                // User hanya bisa buat pengajuan untuk dirinya sendiri
                $data['karyawan_id'] = $user->karyawan_id;
                $data['status'] = 'pending';
                
                // Ambil atasan dari karyawan
                $karyawan = Karyawan::find($user->karyawan_id);
                $data['atasan_id'] = $karyawan->atasan_id ?? null;
            }

            IzinPulangCepat::create($data);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Data berhasil disimpan'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan data: ' . $e->getMessage()
            ], 500);
        }
    }


    /**
     * Display the specified resource (for edit modal).
     */
    public function show($id)
    {
        try {
            $user = Auth::user();
            $izin = IzinPulangCepat::with(['karyawan', 'atasan'])->findOrFail($id);

           
            return response()->json([
                'success' => true,
                'data' => $izin
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak ditemukan'
            ], 404);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $izin = IzinPulangCepat::findOrFail($id);

        // Check permission
        if ($user->role === 'user') {
            if ($izin->karyawan_id !== $user->karyawan_id || $izin->status !== 'pending') {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk mengubah data ini'
                ], 403);
            }
        }

        // Validation rules
        $rules = [
            'date' => 'required|date',
            'alasan' => 'required|string|max:255',
        ];

        if ($user->role === 'admin') {
            $rules['karyawan_id'] = 'required|exists:karyawans,id';
            $rules['status'] = 'required|in:pending,approved,reject';
        }

        $validated = $request->validate($rules);

        try {
            DB::beginTransaction();

            $data = [
                'date' => $validated['date'],
                'alasan' => $validated['alasan'],
                'updated_by_id' => $user->id,
            ];

            if ($user->role === 'admin') {
                // Admin pilih karyawan, atasan otomatis dari karyawan
                $karyawan = Karyawan::find($validated['karyawan_id']);
                $data['karyawan_id'] = $validated['karyawan_id'];
                $data['atasan_id'] = $karyawan->atasan_id ?? null;
                $data['status'] = $validated['status'];
                
                // Set approved_at jika status approved
                if ($validated['status'] === 'approved' && $izin->status !== 'approved') {
                    $data['approved_at'] = now();
                } elseif ($validated['status'] !== 'approved') {
                    $data['approved_at'] = null;
                }
            }

            $izin->update($data);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Data berhasil diupdate'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengupdate data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $user = Auth::user();
            $izin = IzinPulangCepat::findOrFail($id);

            // Check permission
            if ($user->role === 'user') {
                if ($izin->karyawan_id !== $user->karyawan_id || $izin->status !== 'pending') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Anda tidak memiliki akses untuk menghapus data ini'
                    ], 403);
                }
            }

            $izin->delete();

            return response()->json([
                'success' => true,
                'message' => 'Data berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus data: ' . $e->getMessage()
            ], 500);
        }
    }
}
