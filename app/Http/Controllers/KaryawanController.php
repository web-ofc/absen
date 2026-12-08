<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\User;
use App\Models\Company;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\JenisKontrak;
use Illuminate\Http\Request;
use App\Exports\KaryawanExport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\KontrakKaryawanTerakhir;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Validation\Rule; // Tambahkan ini
use Illuminate\Support\Facades\Validator; // Tambahkan ini

class KaryawanController extends Controller
{
      public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-karyawan')) {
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
        // Pastikan view ini ada
        return view('dashboard.dashboard-admin.karyawan.index');
    }


    /**
     * Ambil data karyawan untuk DataTables.
     */
   public function getData(Request $request)
{
    
    $now = Carbon::now('Asia/Jakarta');
    
    $karyawans = Karyawan::with([
        'user:id,name',
        'saldoCutiTerbaru'
    ])
    ->select('karyawans.*')
    // Filter Company
    ->when($request->filled('company_filter'), function($q) use ($request) {
        $companyId = $request->company_filter;
        $q->whereExists(function($query) use ($companyId) {
            $query->select(DB::raw(1))
                  ->from('v_karyawan_jabatan_and_perusahaan_new as v')
                  ->whereRaw('v.id = karyawans.id')
                  ->where('v.company_id_terbaru', $companyId);
        });
    })
    // Filter Jabatan
    ->when($request->filled('jabatan_filter'), function($q) use ($request) {
        $jabatanId = $request->jabatan_filter;
        $q->whereExists(function($query) use ($jabatanId) {
            $query->select(DB::raw(1))
                  ->from('v_karyawan_jabatan_and_perusahaan_new as v')
                  ->whereRaw('v.id = karyawans.id')
                  ->where('v.jabatan_id_terbaru', $jabatanId);
        });
    })
     
    // ✅ Filter Jenis Kontrak - PERBAIKAN
    ->when($request->filled('kontrak_filter'), function($q) use ($request) {
        $jenisKontrakId = $request->kontrak_filter;
        $q->whereExists(function($query) use ($jenisKontrakId) {
            $query->select(DB::raw(1))
                  ->from('v_kontrak_karyawan_terakhir as v')
                  ->whereRaw('v.karyawan_id = karyawans.id') // ✅ Gunakan karyawan_id
                  ->where('v.jenis_kontrak_id', $jenisKontrakId);
        });
    })
    // ✅ Filter Status Kontrak - PERBAIKAN LENGKAP
    ->when($request->filled('status_kontrak_filter'), function($q) use ($request, $now) {
        $status = $request->status_kontrak_filter;
        
        if ($status == 'akan_expired') {
            $q->whereExists(function($query) use ($now) {
                $query->select(DB::raw(1))
                      ->from('v_kontrak_karyawan_terakhir as v')
                      ->whereRaw('v.karyawan_id = karyawans.id') // ✅ Perbaikan
                      ->whereNotNull('v.end_date_kontrak')
                      ->whereRaw('DATEDIFF(v.end_date_kontrak, ?) BETWEEN 0 AND 30', [$now->toDateString()]);
            });
        } elseif ($status == 'expired') {
            $q->whereExists(function($query) use ($now) {
                $query->select(DB::raw(1))
                      ->from('v_kontrak_karyawan_terakhir as v')
                      ->whereRaw('v.karyawan_id = karyawans.id') // ✅ Perbaikan
                      ->whereNotNull('v.end_date_kontrak')
                      ->where('v.end_date_kontrak', '<', $now->toDateString());
            });
        } elseif ($status == 'aktif') {
            $q->whereExists(function($query) use ($now) {
                $query->select(DB::raw(1))
                      ->from('v_kontrak_karyawan_terakhir as v')
                      ->whereRaw('v.karyawan_id = karyawans.id') // ✅ Perbaikan
                      ->where(function($q) use ($now) {
                          $q->whereNull('v.end_date_kontrak')
                            ->orWhere('v.end_date_kontrak', '>=', $now->toDateString());
                      });
            });
        } elseif ($status == 'permanen') {
            // ✅ PERBAIKAN: JOIN dengan jenis_kontraks
            $q->whereExists(function($query) {
                $query->select(DB::raw(1))
                      ->from('v_kontrak_karyawan_terakhir as v')
                      ->join('jenis_kontraks as jk', 'v.jenis_kontrak_id', '=', 'jk.id')
                      ->whereRaw('v.karyawan_id = karyawans.id') // ✅ Perbaikan
                      ->whereNull('v.end_date_kontrak')
                      ->where(function($q) {
                          $q->whereRaw('LOWER(jk.nama_kontrak) LIKE ?', ['%tetap%'])
                            ->orWhereRaw('LOWER(jk.nama_kontrak) LIKE ?', ['%permanen%'])
                            ->orWhereRaw('LOWER(jk.nama_kontrak) LIKE ?', ['%permanent%']);
                      });
            });
        }
    })
    // Filter Status Pernikahan
    ->when($request->filled('status_pernikahan_filter'), function($q) use ($request) {
        $q->where('status_pernikahan', $request->status_pernikahan_filter);
    })
    ->when($request->filled('status_resign_filter'), function($q) use ($request) {
        $status = $request->status_resign_filter;
        if ($status === 'aktif') {
            $q->where('status_resign', false);
        } elseif ($status === 'resign') {
            $q->where('status_resign', true);
        }
    })
    // Filter Sisa Cuti
    ->when($request->filled('cuti_filter'), function($q) use ($request) {
        $cutiStatus = $request->cuti_filter;
        
        if ($cutiStatus == 'habis') {
            $q->whereHas('saldoCutiTerbaru', function($query) {
                $query->where('sisa_cuti', '<=', 0);
            });
        } elseif ($cutiStatus == 'sedikit') {
            $q->whereHas('saldoCutiTerbaru', function($query) {
                $query->whereBetween('sisa_cuti', [1, 5]);
            });
        } elseif ($cutiStatus == 'banyak') {
            $q->whereHas('saldoCutiTerbaru', function($query) {
                $query->where('sisa_cuti', '>', 5);
            });
        }
    });

    return DataTables::of($karyawans)
        ->addIndexColumn()
        
        // Kolom Sisa Cuti
        ->addColumn('sisa_cuti', function($row) use ($now) {
            $saldoCuti = $row->saldoCutiTerbaru;

            if (!$saldoCuti) {
                return '<span class="badge badge-light-secondary">Belum Ada</span>';
            }

            // Cache hasil query
            static $periodeCache = [];
            
            if (!isset($periodeCache[$saldoCuti->periode_cuti_id])) {
                $periodeCache[$saldoCuti->periode_cuti_id] = DB::table('periode_cutis')
                    ->where('id', $saldoCuti->periode_cuti_id)
                    ->first();
            }
            
            $periodeDetail = $periodeCache[$saldoCuti->periode_cuti_id];

            if ($periodeDetail) {
                $expiredStart = Carbon::parse($periodeDetail->expired_cuti_start);
                $expiredEnd = Carbon::parse($periodeDetail->expired_cuti_end);

                if ($now->between($expiredStart, $expiredEnd)) {
                    $sisaCuti = $saldoCuti->sisa_cuti ?? 0;
                    $badgeClass = $sisaCuti > 5 ? 'success' : ($sisaCuti > 0 ? 'warning' : 'danger');

                    return '<div class="text-center">
                        <span class="badge badge-light-'.$badgeClass.' fw-bold">'.$sisaCuti.' hari</span>
                        <br><small class="text-muted">'.$periodeDetail->periode_tahun.'</small>
                    </div>';
                }
            }

            return '<span class="badge badge-light-secondary">Expired</span>';
        })
        
        // Kolom Kontrak Terakhir - FIXED VERSION
        ->addColumn('kontrak', function($row) use ($now) {
            static $kontrakCache = [];
            
            if (!isset($kontrakCache[$row->id])) {
                // JOIN dengan tabel jenis_kontraks untuk mendapatkan nama kontrak
                $kontrakCache[$row->id] = DB::table('v_kontrak_karyawan_terakhir as vk')
                    ->leftJoin('jenis_kontraks as jk', 'vk.jenis_kontrak_id', '=', 'jk.id')
                    ->where('vk.karyawan_id', $row->id)
                    ->select(
                        'vk.*',
                        'jk.nama_kontrak as jenis_kontrak',
                        'jk.kode_kontrak'
                    )
                    ->first();
            }
            
            $kontrak = $kontrakCache[$row->id];

            if (!$kontrak) {
                return '<span class="badge badge-light-secondary">Belum Ada</span>';
            }

            $html = '<div class="text-start">';
            
            // Badge Jenis Kontrak
            $isPermanent = stripos($kontrak->jenis_kontrak, 'tetap') !== false || 
                        stripos($kontrak->jenis_kontrak, 'permanent') !== false;
            $badgeClass = $isPermanent ? 'badge-light-success' : 'badge-light-primary';
            
            $html .= '<span class="badge '.$badgeClass.' mb-1">'.$kontrak->jenis_kontrak.'</span><br>';
            
            // Status Kontrak
            if (!$kontrak->end_date_kontrak) {
                // Kontrak Permanen
                $html .= '<span class="badge badge-light-success">
                    <i class="ki-duotone ki-shield-tick fs-6 me-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Permanen
                </span>';
            } else {
                // Kontrak dengan tanggal berakhir
                $endDate = Carbon::parse($kontrak->end_date_kontrak);
                $daysLeft = $now->diffInDays($endDate, false);
                
                if ($daysLeft < 0) {
                    // Expired
                    $html .= '<span class="badge badge-light-danger">
                        <i class="ki-duotone ki-cross-circle fs-6 me-1">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                        Expired
                    </span>';
                } else if ($daysLeft >= 0 && $daysLeft <= 30) {
                    // Warning - akan berakhir dalam 30 hari
                    $html .= '<span class="badge badge-light-warning">
                        <i class="ki-duotone ki-information-5 fs-6 me-1">
                            <span class="path1"></span>
                            <span class="path2"></span>
                            <span class="path3"></span>
                        </i>
                        '.$daysLeft.' hari lagi
                    </span>';
                } else {
                    // Masih aktif
                    $html .= '<span class="badge badge-light-success mb-1">Aktif</span><br>';
                    $html .= '<small class="text-muted">s/d '.$endDate->format('d M Y').'</small>';
                }
            }
            
            $html .= '</div>';
            return $html;
        })

        // Kolom Company dan Jabatan Terakhir
        ->addColumn('posisi', function($row) {
            static $mutasiCache = [];
            
            if (!isset($mutasiCache[$row->id])) {
                $mutasiCache[$row->id] = DB::table('v_karyawan_jabatan_and_perusahaan_new')
                    ->where('id', $row->id)
                    ->orderBy('created_at', 'desc')
                    ->first();
            }
            
            $mutasi = $mutasiCache[$row->id];

            if (!$mutasi) {
                return '<span class="text-muted">-</span>';
            }

            $html = '<div class="text-start">';
            $html .= '<div class="fw-bold text-gray-800">'.$mutasi->nama_jabatan_terbaru.'</div>';
            $html .= '<div class="text-muted fs-7">'.$mutasi->company_name_terbaru.'</div>';
            $html .= '</div>';
            
            return $html;
        })

         // ✅ TAMBAHAN: Kolom Status Resign
        ->addColumn('status_resign', function($row) {
            if ($row->status_resign) {
                return '<span class="badge badge-light-danger">
                    <i class="ki-duotone ki-cross-circle fs-6 me-1">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    Resign
                </span>';
            }
            return '<span class="badge badge-light-success">
                <i class="ki-duotone ki-check-circle fs-6 me-1">
                    <span class="path1"></span>
                    <span class="path2"></span>
                </i>
                Aktif
            </span>';
        })

        ->addColumn('action', function($row){
            $actionBtn = '<div class="d-flex justify-content-end flex-shrink-0">';
            
            // Toggle Resign Button
            $resignClass = $row->status_resign ? 'btn-light-success' : 'btn-light-danger';
            $resignIcon = $row->status_resign ? 'check-circle' : 'cross-circle';
            $resignTitle = $row->status_resign ? 'Batalkan Resign' : 'Resign Karyawan';
            
            $actionBtn .= '<button type="button" class="btn btn-icon '.$resignClass.' btn-sm me-1 toggle-resign-btn" 
                data-id="'.$row->id.'" 
                data-status="'.$row->status_resign.'"
                title="'.$resignTitle.'">
                <i class="ki-duotone ki-'.$resignIcon.' fs-2">
                    <span class="path1"></span>
                    <span class="path2"></span>
                </i>
            </button>';
            
            $actionBtn .= '<a href="'.route('manage-karyawan.show', $row->id).'" class="btn btn-icon btn-bg-light btn-active-color-primary btn-sm me-1" title="Detail">
                <i class="ki-duotone ki-eye fs-2">
                    <span class="path1"></span>
                    <span class="path2"></span>
                    <span class="path3"></span>
                </i>
            </a>';
            
            $actionBtn .= '<button type="button" class="btn btn-icon btn-bg-light btn-active-color-danger btn-sm delete-btn" data-id="'.$row->id.'" title="Hapus">
                <i class="ki-duotone ki-trash fs-2">
                    <span class="path1"></span>
                    <span class="path2"></span>
                    <span class="path3"></span>
                    <span class="path4"></span>
                    <span class="path5"></span>
                </i>
            </button>';
            
            $actionBtn .= '</div>';
            
            return $actionBtn;
        })
        
        ->addColumn('created_by', function($row){
            return $row->createdBy ? $row->createdBy->name : '-';
        })
        ->addColumn('updated_by', function($row){
            return $row->updatedBy ? $row->updatedBy->name : '-';
        })


        ->rawColumns(['action', 'sisa_cuti', 'kontrak', 'posisi', 'status_resign']) 
        ->make(true);
}

   public function toggleResign($id)
{
    try {
        DB::beginTransaction();
        
        $karyawan = Karyawan::findOrFail($id);
        
        // Toggle status resign
        $newStatus = !$karyawan->status_resign;
        $karyawan->status_resign = $newStatus;
        $karyawan->save();
        
        // ✅ PERBAIKAN: Cek apakah ada user yang terkait dengan karyawan ini
        $user = User::where('karyawan_id', $karyawan->id)->first();
        
        if ($user) {
            // jika resign = true, maka is_active = false (0)
            // jika resign = false, maka is_active = true (1)
            $user->is_active = !$newStatus;
            $user->save();
        }
        
        DB::commit();
        
        return response()->json([
            'success' => true,
            'message' => $newStatus ? 'Karyawan berhasil diresign' : 'Status resign berhasil dibatalkan',
            'status_resign' => $newStatus,
            'user_updated' => $user ? true : false // ✅ Tambah info apakah user ada
        ]);
        
    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json([
            'success' => false,
            'message' => 'Gagal mengubah status: ' . $e->getMessage()
        ], 500);
    }
}

    // Method untuk ambil data dropdown filter
    public function getFilterOptions()
    {
        return response()->json([
            'companies' => Company::select('id', 'company_name')
                ->orderBy('company_name')
                ->get(),
            
            'jabatans' => Jabatan::select('id', 'nama_jabatan')
                ->orderBy('nama_jabatan')
                ->get(),
            
            // ✅ TAMBAHKAN: Ambil jenis kontrak dari database
            'jenis_kontraks' => JenisKontrak::select('id', 'kode_kontrak', 'nama_kontrak')
                ->orderBy('nama_kontrak')
                ->get()
        ]);
    }

    public function export(Request $request)
    {
        // Set PHP limits
        set_time_limit(300); // 5 menit
        ini_set('memory_limit', '1024M');
        
        $fileName = 'data-karyawan-' . date('Y-m-d-His') . '.xlsx';
        
        return Excel::download(new KaryawanExport($request->all()), $fileName);
    }
    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $atasans = Karyawan::orderBy('nama_lengkap', 'asc')->get();


        return view('dashboard.dashboard-admin.karyawan.create', compact('atasans'));
    }


    /**
     * Store a newly created resource in storage.
     */
   public function store(Request $request)
{
    $validator = Validator::make($request->all(), [
        'join_date' => 'required|date',
        'start_date_cuti' => 'nullable|date',
        'nama_lengkap' => 'required|string|max:150',
        'email_pribadi' => 'nullable|email|max:100|unique:karyawans,email_pribadi',
        'tempat_lahir' => 'nullable|string|max:100',
        'tanggal_lahir' => 'nullable|date',
        'alamat' => 'nullable|string',
        'telp_pribadi' => 'nullable|string|max:20',
        'alamat_tinggal_ortu' => 'nullable|string',
        'agama' => 'nullable|in:Islam,Kristen,Katolik,Hindu,Buddha,Konghucu,Lainnya',
        'no_ktp' => 'required|string|size:16|unique:karyawans,no_ktp',
        'gol_darah' => 'nullable|in:A,B,AB,O,A+,A-,B+,B-,AB+,AB-,O+,O-',
        'kewarganegaraan' => 'nullable|string|max:50',
        'hobby' => 'nullable|string|max:100',
        'jenis_kelamin' => 'required|in:L,P',
        'no_npwp' => 'nullable|string',
        'status_pernikahan' => 'required|in:belum menikah,menikah,janda/duda',
        'nama_bank' => 'nullable|string|max:255',
        'no_rek' => 'nullable|string|max:50',
        'atasan_id' => 'nullable|exists:karyawans,id',
        
        // File uploads
        'file_npwp' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        'file_skck' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        'file_ktp' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        'file_kk' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        'file_ijazah' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        'file_pas_foto' => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
    ]);

    if ($validator->fails()) {
        return redirect()->back()
            ->withErrors($validator)
            ->withInput();
    }

    $data = $request->except(['file_npwp', 'file_skck', 'file_ktp', 'file_kk', 'file_ijazah', 'file_pas_foto', 'tempat_lahir', 'tanggal_lahir']);
    $data['created_by_id'] = Auth::id();

    // Gabungkan tempat_lahir dan tanggal_lahir dengan format YYYY-MM-DD
    if ($request->filled('tempat_lahir') && $request->filled('tanggal_lahir')) {
        // Format tetap YYYY-MM-DD agar mudah di-parse kembali saat edit
        $tanggal = \Carbon\Carbon::parse($request->tanggal_lahir)->format('Y-m-d');
        $data['tempat_tanggal_lahir'] = $request->tempat_lahir . ', ' . $tanggal;
    } elseif ($request->filled('tempat_lahir')) {
        $data['tempat_tanggal_lahir'] = $request->tempat_lahir;
    } elseif ($request->filled('tanggal_lahir')) {
        $tanggal = \Carbon\Carbon::parse($request->tanggal_lahir)->format('Y-m-d');
        $data['tempat_tanggal_lahir'] = $tanggal;
    }

    // Handle file uploads
    $fileFields = ['file_npwp', 'file_skck', 'file_ktp', 'file_kk', 'file_ijazah', 'file_pas_foto'];
    foreach ($fileFields as $field) {
        if ($request->hasFile($field)) {
            $data[$field] = $request->file($field)->store('karyawan_documents', 'public');
        }
    }

    $karyawan = Karyawan::create($data);

    return redirect()->route('manage-karyawan.show', $karyawan->id)
        ->with('success', 'Data karyawan berhasil ditambahkan.');
}
    /**
     * Display the specified resource.
     */
  public function show($id)
{
    $karyawan = Karyawan::with([
        'dataKeluarga',
        'emergencyInformation',
        'susunanKeluarga',
        'riwayatPendidikan',
        'pengalamanKerja',
        'atasan'
    ])->findOrFail($id);

    $karyawans = Karyawan::all();


    // 🔥 KONTRAK TERAKHIR (AKTIF) - dengan JOIN ke jenis_kontraks
    $kontrak = DB::table('v_kontrak_karyawan_terakhir as vk')
        ->leftJoin('jenis_kontraks as jk', 'vk.jenis_kontrak_id', '=', 'jk.id')
        ->select(
            'vk.*',
            'jk.nama_kontrak as jenis_kontrak',
            'jk.kode_kontrak'
        )
        ->where('vk.karyawan_id', $karyawan->id)
        ->first();
        
    
    // 🔥 HISTORY KONTRAK - dengan JOIN ke jenis_kontraks
    $historyKontrak = DB::table('kontrak_karyawans as kk')
        ->leftJoin('jenis_kontraks as jk', 'kk.jenis_kontrak_id', '=', 'jk.id')
        ->where('kk.karyawan_id', $karyawan->id)
        ->orderBy('kk.start_date_kontrak', 'desc')
        ->select(
            'kk.*',
            'jk.nama_kontrak as jenis_kontrak',
            'jk.kode_kontrak'
        )
        ->get()
        ->map(function($item) {
            // Hitung status kontrak
            if (!$item->end_date_kontrak) {
                $item->status_kontrak = 'Aktif'; // Kontrak permanent
            } else {
                $endDate = \Carbon\Carbon::parse($item->end_date_kontrak);
                $now = \Carbon\Carbon::now();
                $item->status_kontrak = ($endDate->isFuture() || $endDate->isToday()) ? 'Aktif' : 'Expired';
            }
            return $item;
        })
        ->filter(function($item) use ($kontrak) {
            // Exclude kontrak yang sedang aktif (sudah ditampilkan di atas)
            return !$kontrak || $item->id != $kontrak->id;
        });
    
    // 🔥 Jabatan & Perusahaan
    $jabatanPerusahaan = DB::table('v_karyawan_jabatan_and_perusahaan_new')
        ->where('id', $karyawan->id)
        ->first();
    
    // 🔥 History Mutasi Jabatan
    $historyMutasiJabatan = DB::table('mutasi_jabatans as mj')
        ->leftJoin('jabatans as jl', 'mj.jabatan_lama_id', '=', 'jl.id')
        ->leftJoin('jabatans as jb', 'mj.jabatan_baru_id', '=', 'jb.id')
        ->where('mj.karyawan_id', $karyawan->id)
        ->orderBy('mj.tgl_mutasi', 'desc')
        ->select(
            'mj.*',
            'jl.nama_jabatan as nama_jabatan_lama',
            'jl.kode_jabatan as kode_jabatan_lama',
            'jb.nama_jabatan as nama_jabatan_baru',
            'jb.kode_jabatan as kode_jabatan_baru'
        )
        ->get();
    
    // 🔥 History Mutasi Perusahaan
    $historyMutasiPerusahaan = DB::table('mutasi_perusahaans as mp')
        ->leftJoin('companies as cl', 'mp.company_lama_id', '=', 'cl.id')
        ->leftJoin('companies as cb', 'mp.company_baru_id', '=', 'cb.id')
        ->where('mp.karyawan_id', $karyawan->id)
        ->orderBy('mp.tgl_mutasi', 'desc')
        ->select(
            'mp.*',
            'cl.company_name as company_name_lama',
            'cl.code as code_lama',
            'cl.logo as logo_lama',
            'cb.company_name as company_name_baru',
            'cb.code as code_baru',
            'cb.logo as logo_baru'
        )
        ->get();

    $jabatans = \App\Models\Jabatan::all();
    $companies = \App\Models\Company::all();
    $jenisKontraks = \App\Models\JenisKontrak::orderBy('nama_kontrak', 'asc')->get();


    return view('dashboard.dashboard-admin.karyawan.show', compact(
        'karyawan', 
        'karyawans',
        'kontrak',
        'historyKontrak',
        'jabatanPerusahaan',
        'historyMutasiJabatan',
        'historyMutasiPerusahaan',
        'jabatans',
        'companies',
        'jenisKontraks',
    ));
}

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
       
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
{
    $karyawan = Karyawan::findOrFail($id);

    $validator = Validator::make($request->all(), [
        'join_date' => 'required|date',
        'start_date_cuti' => 'nullable|date',
        'nama_lengkap' => 'required|string|max:150',
        'email_pribadi' => ['nullable', 'email', 'max:100', Rule::unique('karyawans')->ignore($karyawan->id)],
        'tempat_lahir' => 'nullable|string|max:100',  // ✅ Tambah validasi
        'tanggal_lahir' => 'nullable|date',           // ✅ Tambah validasi
        'jenis_kelamin' => 'required|in:L,P', 
        'alamat' => 'nullable|string',
        'telp_pribadi' => 'nullable|string|max:20',
        'alamat_tinggal_ortu' => 'nullable|string',
        'agama' => 'nullable|in:Islam,Kristen,Katolik,Hindu,Buddha,Konghucu,Lainnya',
        'no_ktp' => ['required', 'string', 'size:16', Rule::unique('karyawans')->ignore($karyawan->id)],
        'gol_darah' => 'nullable|in:A,B,AB,O,A+,A-,B+,B-,AB+,AB-,O+,O-',
        'kewarganegaraan' => 'nullable|string|max:50',
        'hobby' => 'nullable|string|max:100',
        'status_pernikahan' => 'required|in:belum menikah,menikah,janda/duda',
        'nama_bank' => 'nullable|string|max:255',
        'no_rek' => 'nullable|string|max:50',
        'no_npwp' => 'nullable|string|max:255',
        'atasan_id' => 'nullable|exists:karyawans,id',
        
        // File uploads
        'file_npwp' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        'file_skck' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        'file_ktp' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        'file_kk' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        'file_ijazah' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        'file_pas_foto' => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
    ]);

    if ($validator->fails()) {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }
        return redirect()->back()->withErrors($validator)->withInput();
    }

    // ✅ TAMBAHKAN LOGIC INI (sama seperti store)
    $data = $request->except(['file_npwp', 'file_skck', 'file_ktp', 'file_kk', 'file_ijazah', 'file_pas_foto', 'tempat_lahir', 'tanggal_lahir']);
    $data['updated_by_id'] = Auth::id(); 

    // Gabungkan tempat_lahir dan tanggal_lahir dengan format Y-m-d
    if ($request->filled('tempat_lahir') && $request->filled('tanggal_lahir')) {
        $tanggal = \Carbon\Carbon::parse($request->tanggal_lahir)->format('Y-m-d');
        $data['tempat_tanggal_lahir'] = $request->tempat_lahir . ', ' . $tanggal;
    } elseif ($request->filled('tempat_lahir')) {
        $data['tempat_tanggal_lahir'] = $request->tempat_lahir;
    } elseif ($request->filled('tanggal_lahir')) {
        $tanggal = \Carbon\Carbon::parse($request->tanggal_lahir)->format('Y-m-d');
        $data['tempat_tanggal_lahir'] = $tanggal;
    }
    // ✅ END LOGIC

    $fileFields = ['file_npwp', 'file_skck', 'file_ktp', 'file_kk', 'file_ijazah', 'file_pas_foto'];

    foreach ($fileFields as $field) {
        if ($request->hasFile($field)) {
            if ($karyawan->$field) {
                Storage::disk('public')->delete($karyawan->$field);
            }
            $data[$field] = $request->file($field)->store('karyawan_documents', 'public');
        }
    }

    $karyawan->update($data);

    if ($request->ajax() || $request->wantsJson()) {
        return response()->json([
            'success' => true,
            'message' => 'Data berhasil diperbarui'
        ]);
    }

    return redirect()->route('manage-karyawan.show', $id)
        ->with('success', 'Data berhasil diperbarui');
}

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $karyawan = Karyawan::findOrFail($id);

        // Delete all uploaded files
        $fileFields = ['file_npwp', 'file_skck', 'file_ktp', 'file_kk', 'file_ijazah', 'file_pas_foto'];
        foreach ($fileFields as $field) {
            if ($karyawan->$field) {
                Storage::disk('public')->delete($karyawan->$field);
            }
        }

        $karyawan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data karyawan berhasil dihapus.'
        ]);
    }
}
