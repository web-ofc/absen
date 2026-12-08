<?php

namespace App\Http\Controllers;

use App\Models\Jabatan;
use App\Models\Karyawan;
use Illuminate\Http\Request;
use App\Models\MutasiJabatan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Validation\Rule; // Tambahkan ini
use Illuminate\Support\Facades\Validator; // Tambahkan ini
use Illuminate\Support\Facades\DB; // Digunakan untuk transaksi database

class MutasiJabatanController extends Controller
{
    
     public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-mutasijabatan')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }
   public function index()
    {
        $karyawans = Karyawan::all();
        $jabatans = Jabatan::all();
        return view('dashboard.dashboard-admin.mutasijabatan.index', compact('karyawans', 'jabatans'));
    }

    public function getData(Request $request)
    {
        $query = MutasiJabatan::with(['karyawan', 'jabatanLama', 'jabatanBaru']);

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('karyawan_name', fn($row) => $row->karyawan->nama_lengkap ?? '-')
            ->addColumn('tgl_mutasi', fn($row) => date('d M Y', strtotime($row->tgl_mutasi)))
            ->addColumn('jenis_badge', function ($row) {
                $badgeClass = match($row->jenis_mutasi) {
                    'Promosi' => 'badge-light-success',
                    'Demosi' => 'badge-light-danger',
                    'Rotasi' => 'badge-light-warning text-dark',
                    default => 'badge-light-primary',
                };
                return '<span class="badge ' . $badgeClass . '">' . $row->jenis_mutasi . '</span>';
            })
            ->addColumn('jabatan_lama_name', fn($row) => $row->jabatanLama->nama_jabatan ?? '-')
            ->addColumn('jabatan_baru_name', fn($row) => $row->jabatanBaru->nama_jabatan ?? '-')
            ->addColumn('action', function ($row) {
                return '
                    <div class="d-flex justify-content-end gap-2">
                        <button class="btn btn-icon btn-light-primary btn-sm editBtn" data-id="' . $row->id . '">
                            <i class="ki-outline ki-pencil fs-3"></i>
                        </button>
                        <button class="btn btn-icon btn-light-danger btn-sm deleteBtn" data-id="' . $row->id . '">
                             <i class="ki-outline ki-trash fs-3"></i>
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
            ->rawColumns(['jenis_badge', 'action'])
            ->make(true);
    }

        public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'karyawan_id'   => 'required|exists:karyawans,id',
            'tgl_mutasi'    => [
                'required',
                'date',
                Rule::unique('mutasi_jabatans')->where(function ($query) use ($request) {
                    return $query->where('karyawan_id', $request->karyawan_id);
                }),
            ],
            'jenis_mutasi'      => 'required|string',
            'jabatan_baru_id'   => 'required|exists:jabatans,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }
        $data = $request->all();
        $data['created_by_id'] = Auth::id();
        MutasiJabatan::create($data);

        return response()->json(['success' => true, 'message' => 'Mutasi jabatan berhasil ditambahkan.']);
    }

    public function edit($id)
    {
        $data = MutasiJabatan::findOrFail($id);
        return response()->json($data);
    }

    public function update(Request $request, $id)
    {
        $mutasi = MutasiJabatan::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'karyawan_id' => 'required|exists:karyawans,id',
            'tgl_mutasi' => [
                'required',
                'date',
                Rule::unique('mutasi_jabatans')
                    ->where(function ($query) use ($request) {
                        return $query->where('karyawan_id', $request->karyawan_id);
                    })
                    ->ignore($id), // ✅ biar record sendiri tidak dianggap duplikat
            ],
            'jenis_mutasi' => 'required|string',
            'jabatan_baru_id' => 'required|exists:jabatans,id',
        ], [
            'karyawan_id.required' => 'Karyawan harus dipilih',
            'tgl_mutasi.required' => 'Tanggal mutasi harus diisi',
            'tgl_mutasi.unique' => 'Karyawan ini sudah memiliki mutasi di tanggal tersebut',
            'jenis_mutasi.required' => 'Jenis mutasi harus diisi',
            'jabatan_baru_id.required' => 'Jabatan baru harus dipilih',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $request->all();
        $data['updated_by_id'] = Auth::id();
        $mutasi->update($data);


        return response()->json([
            'success' => true,
            'message' => 'Data mutasi jabatan berhasil diperbarui.'
        ]);
    }

    public function destroy($id)
    {
        MutasiJabatan::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Data mutasi jabatan berhasil dihapus.']);
    }
}
