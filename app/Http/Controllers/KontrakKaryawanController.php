<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\JenisKontrak;
use Illuminate\Http\Request;
use App\Models\KontrakKaryawan;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Validator;
use App\Http\Requests\StoreGeozoneRequest;
use App\Http\Requests\UpdateGeozoneRequest;

class KontrakKaryawanController extends Controller
{

    

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-kontrak')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }
      public function index()
    {
        return view('dashboard.dashboard-admin.kontrak-karyawan.index');
    }

    public function getData()
    {
        $latestKontrak = KontrakKaryawan::select('karyawan_id', DB::raw('MAX(start_date_kontrak) as max_date'))
            ->groupBy('karyawan_id');

        $data = KontrakKaryawan::with(['karyawan', 'jenisKontrak', 'createdBy', 'updatedBy'])
            ->leftJoinSub($latestKontrak, 'latest', function ($join) {
                $join->on('kontrak_karyawans.karyawan_id', '=', 'latest.karyawan_id');
            })
            ->select('kontrak_karyawans.*', 
                    DB::raw('CASE WHEN kontrak_karyawans.start_date_kontrak = latest.max_date THEN 1 ELSE 0 END as is_latest'))
            ->orderBy('kontrak_karyawans.karyawan_id')
            ->orderBy('kontrak_karyawans.start_date_kontrak', 'desc');

        return DataTables::of($data)
            ->addIndexColumn()
            ->addColumn('karyawan_nama', function ($row) {
                return $row->karyawan->nama_lengkap ?? '-';
            })
            ->addColumn('karyawan_nik', function ($row) {
                return $row->karyawan->nik ?? '-';
            })
            ->addColumn('jenis_kontrak_nama', function ($row) {
                return $row->jenisKontrak->nama_kontrak ?? '-';
            })
            ->addColumn('periode_kontrak', function ($row) {
                if ($row->start_date_kontrak && $row->end_date_kontrak) {
                    return date('d M Y', strtotime($row->start_date_kontrak)) . ' - ' . date('d M Y', strtotime($row->end_date_kontrak));
                }
                return $row->start_date_kontrak ? date('d M Y', strtotime($row->start_date_kontrak)) . ' - ∞' : '-';
            })
            ->addColumn('status_kontrak', function ($row) {
                if ($row->is_latest == 0) {
                    return '<span class="badge badge-secondary">Nonaktif</span>';
                }
                
                if (!$row->end_date_kontrak) return '<span class="badge badge-success">Aktif</span>';
                return now()->lte($row->end_date_kontrak)
                    ? '<span class="badge badge-success">Aktif</span>'
                    : '<span class="badge badge-danger">Berakhir</span>';
            })
            ->addColumn('file_kontrak', function ($row) {
                if ($row->file_kontrak) {
                    return '<a href="' . asset('storage/' . $row->file_kontrak) . '" target="_blank" class="btn btn-sm btn-light-info">
                                <i class="ki-duotone ki-file fs-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                Lihat
                            </a>';
                }
                return '-';
            })
            ->addColumn('action', function ($row) {
                $editBtn = '<button type="button" class="btn btn-icon btn-bg-light btn-active-color-primary btn-sm me-1 btn-edit" data-id="'.$row->id.'">
                                <i class="ki-duotone ki-pencil fs-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                            </button>';
                
                $deleteBtn = '<button type="button" class="btn btn-icon btn-bg-light btn-active-color-danger btn-sm btn-delete" data-id="'.$row->id.'">
                                <i class="ki-duotone ki-trash fs-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                    <span class="path3"></span>
                                    <span class="path4"></span>
                                    <span class="path5"></span>
                                </i>
                            </button>';
                
                return $editBtn . $deleteBtn;
            })
            ->addColumn('created_by', function($row){
                return $row->createdBy ? $row->createdBy->name : '-';
            })
            ->addColumn('updated_by', function($row){
                return $row->updatedBy ? $row->updatedBy->name : '-';
            })
            ->rawColumns(['status_kontrak', 'file_kontrak', 'action'])
            ->make(true);
    }

    public function getKaryawan(Request $request)
    {
        $search = $request->get('q');
        
        $karyawan = Karyawan::select('id', 'nama_lengkap', 'nik')
            ->when($search, function ($query) use ($search) {
                $query->where('nama_lengkap', 'like', "%{$search}%")
                      ->orWhere('nik', 'like', "%{$search}%");
            })
            ->limit(10)
            ->get();

        return response()->json([
            'results' => $karyawan->map(function ($item) {
                return [
                    'id' => $item->id,
                    'text' => $item->nama_lengkap . ' (' . $item->nik . ')'
                ];
            })
        ]);
    }

    public function getJenisKontrak(Request $request)
    {
        $search = $request->get('q');
        
        $jenisKontrak = JenisKontrak::select('id', 'kode_kontrak', 'nama_kontrak')
            ->when($search, function ($query) use ($search) {
                $query->where('nama_kontrak', 'like', "%{$search}%")
                      ->orWhere('kode_kontrak', 'like', "%{$search}%");
            })
            ->limit(10)
            ->get();

        return response()->json([
            'results' => $jenisKontrak->map(function ($item) {
                return [
                    'id' => $item->id,
                    'text' => $item->nama_kontrak . ' (' . $item->kode_kontrak . ')'
                ];
            })
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'karyawan_id' => 'required|exists:karyawans,id',
            'start_date_kontrak' => 'required|date',
            'end_date_kontrak' => 'nullable|date|after_or_equal:start_date_kontrak',
            'jenis_kontrak_id' => 'required|exists:jenis_kontraks,id',
            'no_kontrak' => 'required|string|max:255|unique:kontrak_karyawans,no_kontrak',
            'file_kontrak' => 'nullable|file|mimes:pdf,doc,docx|max:2048',
        ], [
            'karyawan_id.required' => 'Karyawan harus dipilih',
            'karyawan_id.exists' => 'Karyawan tidak ditemukan',
            'start_date_kontrak.required' => 'Tanggal mulai kontrak harus diisi',
            'end_date_kontrak.after_or_equal' => 'Tanggal akhir harus setelah atau sama dengan tanggal mulai',
            'jenis_kontrak_id.required' => 'Jenis kontrak harus dipilih',
            'jenis_kontrak_id.exists' => 'Jenis kontrak tidak ditemukan',
            'no_kontrak.required' => 'Nomor kontrak harus diisi',
            'no_kontrak.unique' => 'Nomor kontrak sudah digunakan',
            'file_kontrak.mimes' => 'File harus berformat PDF, DOC, atau DOCX',
            'file_kontrak.max' => 'Ukuran file maksimal 2MB',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $data = $request->except('file_kontrak');
            $data['created_by_id'] = Auth::id();

            if ($request->hasFile('file_kontrak')) {
                $file = $request->file('file_kontrak');
                $fileName = time() . '_' . $file->getClientOriginalName();
                $filePath = $file->storeAs('kontrak_karyawan', $fileName, 'public');
                $data['file_kontrak'] = $filePath;
            }

            KontrakKaryawan::create($data);

            return response()->json([
                'success' => true,
                'message' => 'Kontrak karyawan berhasil ditambahkan'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        try {
            $kontrak = KontrakKaryawan::with(['karyawan', 'jenisKontrak'])->findOrFail($id);
            
            return response()->json([
                'success' => true,
                'data' => $kontrak
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak ditemukan'
            ], 404);
        }
    }

    public function update(Request $request, $id)
    {
        $kontrak = KontrakKaryawan::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'karyawan_id' => 'required|exists:karyawans,id',
            'start_date_kontrak' => 'required|date',
            'end_date_kontrak' => 'nullable|date|after_or_equal:start_date_kontrak',
            'jenis_kontrak_id' => 'required|exists:jenis_kontraks,id',
            'no_kontrak' => [
                'required',
                'string',
                'max:255',
                Rule::unique('kontrak_karyawans', 'no_kontrak')->ignore($id),
            ],
            'file_kontrak' => 'nullable|file|mimes:pdf,doc,docx|max:2048',
        ], [
            'karyawan_id.required' => 'Karyawan harus dipilih',
            'karyawan_id.exists' => 'Karyawan tidak ditemukan',
            'start_date_kontrak.required' => 'Tanggal mulai kontrak harus diisi',
            'end_date_kontrak.after_or_equal' => 'Tanggal akhir harus setelah atau sama dengan tanggal mulai',
            'jenis_kontrak_id.required' => 'Jenis kontrak harus dipilih',
            'jenis_kontrak_id.exists' => 'Jenis kontrak tidak ditemukan',
            'no_kontrak.required' => 'Nomor kontrak harus diisi',
            'no_kontrak.unique' => 'Nomor kontrak sudah digunakan',
            'file_kontrak.mimes' => 'File harus berformat PDF, DOC, atau DOCX',
            'file_kontrak.max' => 'Ukuran file maksimal 2MB',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $data = $request->except('file_kontrak');
            $data['updated_by_id'] = Auth::id();

            if ($request->hasFile('file_kontrak')) {
                if ($kontrak->file_kontrak && Storage::disk('public')->exists($kontrak->file_kontrak)) {
                    Storage::disk('public')->delete($kontrak->file_kontrak);
                }

                $file = $request->file('file_kontrak');
                $fileName = time() . '_' . $file->getClientOriginalName();
                $filePath = $file->storeAs('kontrak_karyawan', $fileName, 'public');
                $data['file_kontrak'] = $filePath;
            }

            $kontrak->update($data);

            return response()->json([
                'success' => true,
                'message' => 'Kontrak karyawan berhasil diupdate',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $kontrak = KontrakKaryawan::findOrFail($id);

            if ($kontrak->file_kontrak && Storage::disk('public')->exists($kontrak->file_kontrak)) {
                Storage::disk('public')->delete($kontrak->file_kontrak);
            }

            $kontrak->delete();

            return response()->json([
                'success' => true,
                'message' => 'Kontrak karyawan berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }
   
}
