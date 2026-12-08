<?php
// ============================================
// FILE: KesehatanController.php
// ============================================

namespace App\Http\Controllers;

use App\Models\Kesehatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Carbon\Carbon;
use App\Models\Karyawan;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\KesehatanImport;
use App\Exports\KesehatanTemplateExport;

class KesehatanController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-kesehatan')) {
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
        $user = auth()->user();
        $isAdmin = $user->role === 'admin';
        
        // Hanya admin yang butuh dropdown karyawan & pending count
        $karyawans = $isAdmin ? Karyawan::select('id', 'nama_lengkap')
            ->orderBy('nama_lengkap')
            ->get() : [];
        
        $pendingCount = $isAdmin ? Kesehatan::where('status', 0)->count() : 0;
        
        return view('dashboard.dashboard-admin.kesehatan.index', compact('karyawans', 'pendingCount', 'isAdmin'));
    }

    /**
     * Get data for DataTables with Role-Based Filter
     */
        public function getData(Request $request)
    {
        if ($request->ajax()) {
            $user = auth()->user();
            $isAdmin = $user->role === 'admin';
            
            $query = Kesehatan::with(['karyawan' => function($q) {
                $q->select('id', 'nama_lengkap', 'gol_darah', 'jenis_kelamin', 'tempat_tanggal_lahir');
            }])
            ->select(
                'kesehatans.id',  // ✅ Tambah prefix tabel
                'kesehatans.karyawan_id',
                'kesehatans.batch', 
                'kesehatans.periode', 
                'kesehatans.tanggal_periksa',
                'kesehatans.berat_badan', 
                'kesehatans.tensi_darah', 
                'kesehatans.option_guladarah',
                'kesehatans.gula_darah', 
                'kesehatans.asam_urat',
                'kesehatans.kolestrol', 
                'kesehatans.status'
            );

            // ROLE USER: Filter hanya data karyawan sendiri
            if (!$isAdmin) {
                if (!$user->karyawan_id) {
                    return DataTables::of(collect())->make(true);
                }
                $query->where('kesehatans.karyawan_id', $user->karyawan_id);
                // User hanya bisa lihat data released
                $query->where('kesehatans.status', 1);
            }

            // Filter Status (hanya untuk admin)
            if ($request->filled('status') && $isAdmin) {
                $query->where('kesehatans.status', $request->status);
            }

            // Filter Periode
            if ($request->filled('periode')) {
                $periode = $request->periode;
                list($month, $year) = explode('/', $periode);
                $query->whereMonth('kesehatans.periode', $month)
                    ->whereYear('kesehatans.periode', $year);
            }

            // Filter Golongan Darah
            if ($request->filled('gol_darah')) {
                $query->whereHas('karyawan', function($q) use ($request) {
                    $q->where('gol_darah', $request->gol_darah);
                });
            }

            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('checkbox', function($row) use ($isAdmin) {
                    // Checkbox hanya untuk admin & status pending
                    if ($isAdmin && $row->status == 0) {
                        return '<div class="form-check form-check-sm form-check-custom form-check-solid">
                                <input class="form-check-input row-checkbox" type="checkbox" value="'.$row->id.'" />
                            </div>';
                    }
                    return '';
                })
                ->addColumn('nama_karyawan', function($row) {
                    return $row->karyawan ? $row->karyawan->nama_lengkap : '-';
                })
                ->addColumn('gol_darah', function($row) {
                    return $row->karyawan ? $row->karyawan->gol_darah : '-';
                })
                ->addColumn('jenis_kelamin', function($row) {
                    return $row->karyawan ? $row->karyawan->jenis_kelamin : '-';
                })
                ->addColumn('usia', function($row) {
                    if (!$row->karyawan || !$row->karyawan->tempat_tanggal_lahir) {
                        return '-';
                    }

                    $ttl = $row->karyawan->tempat_tanggal_lahir;
                    $parts = explode(', ', $ttl);
                    
                    if (count($parts) < 2) {
                        return '-';
                    }

                    $tanggalLahir = trim($parts[1]);
                    
                    try {
                        $birthDate = Carbon::parse($tanggalLahir);
                        $now = Carbon::now();
                        
                        $years = $now->diffInYears($birthDate);
                        $months = $now->copy()->subYears($years)->diffInMonths($birthDate);
                        $days = $now->copy()->subYears($years)->subMonths($months)->diffInDays($birthDate);
                        
                        return "{$years} tahun {$months} bulan {$days} hari";
                    } catch (\Exception $e) {
                        return '-';
                    }
                })
                ->addColumn('option_guladarah', function($row) {
                    if (!$row->option_guladarah) return '-';
                    
                    $options = [
                        'A' => '<span class="badge badge-light-info">A - Puasa</span>',
                        'B' => '<span class="badge badge-light-warning">B - 2jam Sesudah Makan</span>',
                        'C' => '<span class="badge badge-light-primary">C - Acak</span>'
                    ];
                    
                    return $options[$row->option_guladarah] ?? $row->option_guladarah;
                })
                ->addColumn('tanggal_periksa_formatted', function($row) {
                    return $row->tanggal_periksa ? Carbon::parse($row->tanggal_periksa)->format('d/m/Y') : '-';
                })
                ->addColumn('periode_formatted', function($row) {
                    return $row->periode ? Carbon::parse($row->periode)->format('m/Y') : '-';
                })
                ->addColumn('status_badge', function($row) {
                    if ($row->status == 1) {
                        return '<span class="badge badge-light-success">Released</span>';
                    }
                    return '<span class="badge badge-light-warning">Pending</span>';
                })
                ->addColumn('action', function($row) use ($isAdmin) {
                    // User tidak punya aksi apapun
                    if (!$isAdmin) {
                        return '-';
                    }
                    
                    // Admin bisa edit & delete
                    $btn = '<div class="d-flex gap-2">';
                    $btn .= '<button type="button" class="btn btn-sm btn-icon btn-light-primary btn-edit" 
                                data-id="'.$row->id.'" 
                                data-bs-toggle="modal" 
                                data-bs-target="#modalKesehatan">
                                <i class="ki-outline ki-pencil fs-5"></i>
                            </button>';
                    $btn .= '<button type="button" class="btn btn-sm btn-icon btn-light-danger btn-delete" 
                                data-id="'.$row->id.'">
                                <i class="ki-outline ki-trash fs-5"></i>
                            </button>';
                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['checkbox', 'action', 'jenis_kelamin', 'status_badge', 'option_guladarah'])
                ->make(true);
        }
    }

     /**
     * Release selected data (ADMIN ONLY)
     */
    public function releaseData(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action.'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'ids' => 'required|array',
            'ids.*' => 'exists:kesehatans,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $updated = Kesehatan::whereIn('id', $request->ids)
                ->where('status', 0)
                ->update(['status' => 1]);

            return response()->json([
                'success' => true,
                'message' => "{$updated} data berhasil dirilis",
                'updated_count' => $updated
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }


    /**
     * Download template Excel (ADMIN ONLY)
     */
    public function downloadTemplate()
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Unauthorized action.');
        }
        
        return Excel::download(new KesehatanTemplateExport(), 'template_kesehatan_' . date('Ymd') . '.xlsx');
    }

    /**
     * Import data from Excel (ADMIN ONLY)
     */
    public function import(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action.'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'file' => 'required|mimes:xlsx,xls|max:5120',
        ], [
            'file.required' => 'File Excel harus diupload',
            'file.mimes' => 'File harus berformat Excel (xlsx/xls)',
            'file.max' => 'Ukuran file maksimal 5MB',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            $import = new KesehatanImport();
            Excel::import($import, $request->file('file'));

            DB::commit();

            $importedCount = Kesehatan::where('status', 0)
                ->where('created_at', '>=', now()->subMinutes(1))
                ->count();

            return response()->json([
                'success' => true,
                'message' => "Berhasil import {$importedCount} data kesehatan. Silakan review dan release data.",
                'imported_count' => $importedCount
            ]);

        } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
            DB::rollBack();
            $failures = $e->failures();
            $errors = [];
            
            foreach ($failures as $failure) {
                $errors[] = "Baris {$failure->row()}: " . implode(', ', $failure->errors());
            }

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan validasi',
                'errors' => $errors
            ], 422);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

   
    /**
     * Store a newly created resource (ADMIN ONLY)
     */
    public function store(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action.'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'karyawan_id' => 'required|exists:karyawans,id',
            'batch' => 'nullable|string|max:255',
            'periode' => 'nullable|date',
            'tanggal_periksa' => 'required|date',
            'berat_badan' => 'nullable|numeric|min:0|max:999.99',
            'tensi_darah' => 'nullable|string|max:255',
            'gula_darah' => 'nullable|string|max:255',
            'option_guladarah' => 'nullable|in:A,B,C',
            'asam_urat' => 'nullable|string|max:255',
            'kolestrol' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $kesehatan = Kesehatan::create([
                'karyawan_id' => $request->karyawan_id,
                'batch' => $request->batch,
                'periode' => $request->periode,
                'tanggal_periksa' => $request->tanggal_periksa,
                'berat_badan' => $request->berat_badan,
                'tensi_darah' => $request->tensi_darah,
                'gula_darah' => $request->gula_darah,
                'option_guladarah' => $request->option_guladarah,
                'asam_urat' => $request->asam_urat,
                'kolestrol' => $request->kolestrol,
                'status' => 1, // Manual entry langsung released
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Data kesehatan berhasil ditambahkan',
                'data' => $kesehatan
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show the form for editing the specified resource (ADMIN ONLY)
     */
    public function edit($id)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action.'
            ], 403);
        }

        try {
            $kesehatan = Kesehatan::with('karyawan')->findOrFail($id);
            
            return response()->json([
                'success' => true,
                'data' => $kesehatan
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak ditemukan'
            ], 404);
        }
    }

    /**
     * Update the specified resource (ADMIN ONLY)
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action.'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'karyawan_id' => 'required|exists:karyawans,id',
            'batch' => 'nullable|string|max:255',
            'periode' => 'nullable|date',
            'tanggal_periksa' => 'required|date',
            'berat_badan' => 'nullable|numeric|min:0|max:999.99',
            'option_guladarah' => 'nullable|in:A,B,C',
            'tensi_darah' => 'nullable|string|max:255',
            'gula_darah' => 'nullable|string|max:255',
            'asam_urat' => 'nullable|string|max:255',
            'kolestrol' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $kesehatan = Kesehatan::findOrFail($id);
            
            $kesehatan->update([
                'karyawan_id' => $request->karyawan_id,
                'batch' => $request->batch,
                'periode' => $request->periode,
                'tanggal_periksa' => $request->tanggal_periksa,
                'berat_badan' => $request->berat_badan,
                'tensi_darah' => $request->tensi_darah,
                'gula_darah' => $request->gula_darah,
                'option_guladarah' => $request->option_guladarah,
                'asam_urat' => $request->asam_urat,
                'kolestrol' => $request->kolestrol,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Data kesehatan berhasil diupdate',
                'data' => $kesehatan
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource (ADMIN ONLY)
     */
    public function destroy($id)
    {
        if (auth()->user()->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action.'
            ], 403);
        }

        try {
            $kesehatan = Kesehatan::findOrFail($id);
            $kesehatan->delete();

            return response()->json([
                'success' => true,
                'message' => 'Data kesehatan berhasil dihapus'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }
}