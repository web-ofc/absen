<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Karyawan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\MutasiPerusahaan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Yajra\DataTables\Facades\DataTables;

class MutasiPerusahaanController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-mutasiperusahaan')) {
                abort(403, 'Unauthorized action.');
            }
            return $next($request);
        });
    }

    public function index()
    {
        $karyawans = Karyawan::all();
        $companies = Company::all();

        return view('dashboard.dashboard-admin.mutasi-perusahaan.index', compact('karyawans', 'companies'));
    }

    public function getData(Request $request)
    {
        if ($request->ajax()) {
            $data = MutasiPerusahaan::with(['karyawan', 'companyLama', 'companyBaru'])
                ->orderBy('tgl_mutasi', 'desc')
                ->get();

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('karyawan_name', function($row) {
                    return $row->karyawan->nama_lengkap ?? '-';
                })
               ->addColumn('company_lama_name', function($row) {
                    return $row->companyLama->company_name ?? '<span class="text-muted">-</span>';
                })
                ->addColumn('company_baru_name', function($row) {
                    return $row->companyBaru->company_name ?? '-';
                })

                ->addColumn('tgl_mutasi_formatted', function($row) {
                    return \Carbon\Carbon::parse($row->tgl_mutasi)->format('d/m/Y');
                })
                ->addColumn('jenis_badge', function($row) {
                    $badges = [
                        'Mutasi Internal' => 'badge-light-info',
                        'Mutasi Eksternal' => 'badge-light-primary',
                        'Rotasi' => 'badge-light-success'
                    ];
                    $class = $badges[$row->jenis_mutasi] ?? 'badge-light-secondary';
                    return '<span class="badge '.$class.'">'.$row->jenis_mutasi.'</span>';
                })
                ->addColumn('action', function ($row) {
                    return '
                        <div class="d-flex justify-content-end gap-2">
                            <button class="btn btn-sm btn-icon btn-light-warning editBtn" data-id="'.$row->id.'" title="Edit">
                                <i class="ki-outline ki-pencil fs-2"></i>
                            </button>
                            <button class="btn btn-sm btn-icon btn-light-danger deleteBtn" data-id="'.$row->id.'" title="Hapus">
                                <i class="ki-outline ki-trash fs-2"></i>
                            </button>
                        </div>
                    ';
                })
                ->addColumn('created_by', function($row){
                return $row->createdBy ? $row->createdBy->name : '-';
                })
                ->addColumn('updated_by', function($row){
                    return $row->updatedBy ? $row->updatedBy->name : '-';
                })
                ->rawColumns(['company_lama_name', 'jenis_badge', 'action'])
                ->make(true);
        }

        return abort(404);
    }

       public function create()
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        // Tidak dipakai, tapi dibutuhkan agar resource route tidak error
        return response()->json(['message' => 'Not implemented'], 200);
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'karyawan_id' => 'required|exists:karyawans,id',
                'tgl_mutasi' => [
                    'required',
                    'date',
                    Rule::unique('mutasi_perusahaans')->where(function ($query) use ($request) {
                        return $query->where('karyawan_id', $request->karyawan_id);
                    }),
                ],
                'jenis_mutasi' => 'required|in:Mutasi Internal,Mutasi Eksternal,Rotasi',
                'company_lama_id' => 'nullable|exists:companies,id',
                'company_baru_id' => 'required|exists:companies,id|different:company_lama_id',
            ], [
                'karyawan_id.required' => 'Karyawan harus dipilih',
                'tgl_mutasi.required' => 'Tanggal mutasi harus diisi',
                'tgl_mutasi.unique' => 'Karyawan ini sudah memiliki mutasi di tanggal tersebut',
                'jenis_mutasi.required' => 'Jenis mutasi harus dipilih',
                'company_baru_id.required' => 'Perusahaan baru harus dipilih',
                'company_baru_id.different' => 'Perusahaan baru harus berbeda dengan perusahaan lama',
            ]);

            DB::beginTransaction();

            $data = $validated;
            $data['created_by_id'] = Auth::id();

            MutasiPerusahaan::create($data);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Data mutasi berhasil ditambahkan',
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating mutasi: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function edit($id)
    {
        try {
            $data = MutasiPerusahaan::findOrFail($id);
            return response()->json($data);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak ditemukan'
            ], 404);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $mutasi = MutasiPerusahaan::findOrFail($id);

            $validated = $request->validate([
                'karyawan_id' => 'required|exists:karyawans,id',
                'tgl_mutasi' => [
                    'required',
                    'date',
                    Rule::unique('mutasi_perusahaans')
                        ->where(function ($query) use ($request) {
                            return $query->where('karyawan_id', $request->karyawan_id);
                        })
                        ->ignore($id), // ✅ Abaikan record yang sedang diupdate
                ],
                'jenis_mutasi' => 'required|in:Mutasi Internal,Mutasi Eksternal,Rotasi',
                'company_lama_id' => 'nullable|exists:companies,id',
                'company_baru_id' => 'required|exists:companies,id|different:company_lama_id',
            ], [
                'karyawan_id.required' => 'Karyawan harus dipilih',
                'tgl_mutasi.required' => 'Tanggal mutasi harus diisi',
                'tgl_mutasi.unique' => 'Karyawan ini sudah memiliki mutasi di tanggal tersebut',
                'jenis_mutasi.required' => 'Jenis mutasi harus dipilih',
                'company_baru_id.required' => 'Perusahaan baru harus dipilih',
                'company_baru_id.different' => 'Perusahaan baru harus berbeda dengan perusahaan lama',
            ]);

            DB::beginTransaction();

            $data = $validated;
            $data['updated_by_id'] = Auth::id();
            $mutasi->update($data);


            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Data mutasi berhasil diperbarui'
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating mutasi: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui data: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            DB::beginTransaction();
            
            $mutasi = MutasiPerusahaan::findOrFail($id);
            $mutasi->delete();
            
            DB::commit();

            return response()->json([
                'success' => true, 
                'message' => 'Data mutasi berhasil dihapus'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting mutasi: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghapus data'
            ], 500);
        }
    }
}