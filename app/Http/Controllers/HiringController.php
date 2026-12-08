<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CalonKaryawan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\Karyawan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Hash;
use Exception;

class HiringController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-hiring')) {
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
        return view('dashboard.dashboard-admin.hiring.index');
    }

    /**
     * Get data for DataTables serverside
     */
    public function getData(Request $request)
    {
        if ($request->ajax()) {
            $data = CalonKaryawan::select([
                'id',
                'nama_lengkap',
                'email_pribadi',
                'no_ktp',
                'telp_pribadi',
                'jenis_kelamin',
                'status_pernikahan',
                'created_at',
                'file_npwp',
                'file_skck',
                'file_ktp',
                'file_kk',
                'file_ijazah',
                'file_pas_foto'
            ])
            ->orderBy('created_at', 'desc');

            return DataTables::of($data)
                ->addIndexColumn()
                ->editColumn('jenis_kelamin', function ($row) {
                    return $row->jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan';
                })
                ->editColumn('created_at', function ($row) {
                    return $row->created_at->format('d M Y H:i');
                })
                ->addColumn('dokumen', function ($row) {
                    $docs = [
                        'NPWP' => $row->file_npwp,
                        'SKCK' => $row->file_skck,
                        'KTP' => $row->file_ktp,
                        'KK' => $row->file_kk,
                        'Ijazah' => $row->file_ijazah,
                        'Foto' => $row->file_pas_foto
                    ];

                    $html = '<div class="d-flex flex-wrap gap-1">';
                    foreach ($docs as $label => $file) {
                        $badge = $file ? 'success' : 'danger';
                        $icon = $file ? 'check' : 'cross';

                        $html .= '<span class="badge badge-light-' . $badge . ' fs-8">
                                    <i class="ki-duotone ki-' . $icon . ' fs-7">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    ' . $label . '
                                </span>';
                    }
                    $html .= '</div>';

                    return $html;
                })
                ->addColumn('action', function ($row) {
                    $btn = '<div class="btn-group" role="group">';

                    // Button Detail
                    $btn .= '<button type="button" class="btn btn-sm btn-light-info btn-detail" data-id="' . $row->id . '" title="Detail">
                                <i class="ki-duotone ki-eye fs-4">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                    <span class="path3"></span>
                                </i>
                            </button>';

                    // Button Dokumen
                    $btn .= '<button type="button" class="btn btn-sm btn-light-warning btn-dokumen" data-id="' . $row->id . '" title="Lihat Dokumen">
                                <i class="ki-duotone ki-folder fs-4">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                            </button>';

                    // Button Convert to Karyawan
                    $btn .= '<button type="button" class="btn btn-sm btn-light-success btn-convert" data-id="' . $row->id . '" data-nama="' . e($row->nama_lengkap) . '" title="Jadikan Karyawan">
                                <i class="ki-duotone ki-check-circle fs-4">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                            </button>';

                    // Button Delete
                    $btn .= '<button type="button" class="btn btn-sm btn-light-danger btn-delete" data-id="' . $row->id . '" data-nama="' . e($row->nama_lengkap) . '" title="Hapus">
                                <i class="ki-duotone ki-trash fs-4">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                    <span class="path3"></span>
                                    <span class="path4"></span>
                                    <span class="path5"></span>
                                </i>
                            </button>';

                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['action', 'dokumen'])
                ->make(true);
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource (Detail Calon Karyawan).
     */
    public function show(string $id)
    {
        try {
            $calonKaryawan = CalonKaryawan::findOrFail($id);
            return response()->json([
                'success' => true,
                'data' => $calonKaryawan
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak ditemukan'
            ], 404);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update: Convert Calon Karyawan to Karyawan
     *
     * - Akun pemilik data sudah terikat ke karyawan (users.karyawan_id) → UPDATE karyawan tsb
     * - Belum terikat → CREATE karyawan baru, lalu ikat ke akun (users.karyawan_id)
     */
    public function update(Request $request, string $id)
    {
        try {
            DB::beginTransaction();

            $calonKaryawan = CalonKaryawan::lockForUpdate()->findOrFail($id);

            // Akun yang mengisi form calon karyawan ini
            $pemilikAkun = $calonKaryawan->created_by_id
                ? User::find($calonKaryawan->created_by_id)
                : null;

            // Karyawan yang sudah terikat ke akun tsb (kalau ada)
            $karyawanLama = ($pemilikAkun && $pemilikAkun->karyawan_id)
                ? Karyawan::find($pemilikAkun->karyawan_id)
                : null;

            $data = [
                'nama_lengkap' => $calonKaryawan->nama_lengkap,
                'email_pribadi' => $calonKaryawan->email_pribadi,
                'tempat_tanggal_lahir' => $calonKaryawan->tempat_tanggal_lahir,
                'alamat' => $calonKaryawan->alamat,
                'telp_pribadi' => $calonKaryawan->telp_pribadi,
                'alamat_tinggal_ortu' => $calonKaryawan->alamat_tinggal_ortu,
                'agama' => $calonKaryawan->agama,
                'no_ktp' => $calonKaryawan->no_ktp,
                'gol_darah' => $calonKaryawan->gol_darah,
                'kewarganegaraan' => $calonKaryawan->kewarganegaraan,
                'hobby' => $calonKaryawan->hobby,
                'status_pernikahan' => $calonKaryawan->status_pernikahan,
                'nama_bank' => $calonKaryawan->nama_bank,
                'no_rek' => $calonKaryawan->no_rek,
                'file_npwp' => $calonKaryawan->file_npwp,
                'file_skck' => $calonKaryawan->file_skck,
                'file_ktp' => $calonKaryawan->file_ktp,
                'file_kk' => $calonKaryawan->file_kk,
                'file_ijazah' => $calonKaryawan->file_ijazah,
                'file_pas_foto' => $calonKaryawan->file_pas_foto,
                'jenis_kelamin' => $calonKaryawan->jenis_kelamin,
                'no_npwp' => $calonKaryawan->no_npwp,
                'updated_by_id' => Auth::id(),
            ];

            if ($karyawanLama) {
                // ✅ UPDATE karyawan yang sudah ada.
                // Field kosong di form calon TIDAK menimpa data lama (mis. file yang sudah ada).
                $karyawanLama->update(array_filter($data, fn ($value) => $value !== null && $value !== ''));

                $karyawan = $karyawanLama;
                $message = 'Akun ini sudah terikat ke karyawan, data karyawan tersebut berhasil diperbarui';
            } else {
                // ✅ CREATE karyawan baru
                $karyawan = Karyawan::create($data + [
                    'atasan_id' => null,
                    'created_by_id' => Auth::id(),
                ]);

                // Ikat akun ke karyawan baru, supaya pengisian berikutnya meng-update karyawan ini
                if ($pemilikAkun) {
                    $pemilikAkun->forceFill(['karyawan_id' => $karyawan->id])->save();
                }

                $message = 'Berhasil mengkonversi calon karyawan menjadi karyawan';
            }

            // Hapus data dari tabel calon_karyawan (file tidak dihapus karena sudah dipakai karyawan)
            $calonKaryawan->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'karyawan' => $karyawan,
                    'is_update' => (bool) $karyawanLama,
                ]
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengkonversi data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();

            $calonKaryawan = CalonKaryawan::findOrFail($id);

            $files = [
                $calonKaryawan->file_npwp,
                $calonKaryawan->file_skck,
                $calonKaryawan->file_ktp,
                $calonKaryawan->file_kk,
                $calonKaryawan->file_ijazah,
                $calonKaryawan->file_pas_foto,
            ];

            foreach ($files as $file) {
                if ($file && Storage::disk('public')->exists($file)) {
                    Storage::disk('public')->delete($file);
                }
            }

            $calonKaryawan->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Data calon karyawan berhasil dihapus'
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus data: ' . $e->getMessage()
            ], 500);
        }
    }
}
