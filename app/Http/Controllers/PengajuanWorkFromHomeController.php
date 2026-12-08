<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Karyawan;
use Illuminate\Http\Request;
use App\Models\PengajuanSakit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use App\Models\PengajuanWorkFromHome;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Validator;

class PengajuanWorkFromHomeController extends Controller
{
    
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-pengajuanwfh')) {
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
        $karyawans = Karyawan::orderBy('nama_lengkap')->get();

        return view('dashboard.dashboard-admin.pengajuanwfh.index', compact('user', 'karyawans'));
    }

    public function getData()
    {
        $user = Auth::user();

        $query = PengajuanWorkFromHome::with(['karyawan', 'atasan']);

        // Jika role user = 'user', hanya tampilkan miliknya
        if ($user->role === 'user') {
            $query->where('karyawan_id', $user->karyawan_id);
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('karyawan', function($row) {
                return $row->karyawan->nama_lengkap ?? '-';
            })
            ->addColumn('atasan', function($row) {
                return $row->atasan->nama_lengkap ?? '-';
            })
            ->addColumn('date_formatted', function($row) {
                return \Carbon\Carbon::parse($row->date)->format('d/m/Y');
            })
            ->addColumn('upload_link', function($row) {
                if ($row->upload) {
                    return '<a href="'.Storage::url($row->upload).'" target="_blank" class="btn btn-sm btn-light-info">
                                <i class="ki-duotone ki-eye fs-2"></i> Lihat
                            </a>';
                }
                return '<span class="text-muted fst-italic">Tidak ada</span>';
            })
            ->addColumn('action', function ($row) use ($user) {
                // ✅ Hanya admin yang bisa edit & hapus
                if ($user->role === 'admin') {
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
                }
                
                // ❌ User biasa tidak ada tombol action
                return '<span class="text-muted fst-italic">-</span>';
            })
            ->addColumn('created_by', function($row){
            return $row->createdBy ? $row->createdBy->name : '-';
            })
            ->addColumn('updated_by', function($row){
                return $row->updatedBy ? $row->updatedBy->name : '-';
            })
            ->rawColumns(['upload_link', 'action'])
            ->make(true);
    }
    /**
     * Show the form for creating a new WFH request.
     */
    public function createwfh()
    {
        // Ambil data karyawan login
        $user = Auth::user();
        $karyawan = $user->karyawan;
        
        // Ambil atasan dari karyawan
        $atasan = $karyawan ? $karyawan->atasan : null;
        
        return view('dashboard.dashboard-admin.pengajuanwfh.create', compact('karyawan', 'atasan'));
    }

    /**
     * Store a newly created WFH request in storage.
     */
    public function storewfh(Request $request)
{
    // Validasi input - hanya alasan dan upload
    $validator = Validator::make($request->all(), [
        'alasan' => 'required|string|min:10|max:500',
        'upload' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
    ], [
        'alasan.required' => 'Alasan WFH wajib diisi',
        'alasan.min' => 'Alasan minimal 10 karakter',
        'alasan.max' => 'Alasan maksimal 500 karakter',
        'upload.required' => 'Dokumen pendukung wajib diupload',
        'upload.mimes' => 'Format file harus PDF, JPG, JPEG, atau PNG',
        'upload.max' => 'Ukuran file maksimal 2MB',
    ]);

    if ($validator->fails()) {
        return redirect()->back()
            ->withErrors($validator)
            ->withInput();
    }

    try {
        // Ambil data user yang login
        $user = Auth::user();
        $karyawan = $user->karyawan;

        // Cek apakah user memiliki karyawan_id
        if (!$karyawan) {
            return redirect()->back()
                ->with('error', 'Data karyawan tidak ditemukan. Hubungi admin.')
                ->withInput();
        }

        // Ambil atasan_id dari karyawan
        $atasanId = $karyawan->atasan_id;

        // Cek apakah karyawan punya atasan
        if (!$atasanId) {
            return redirect()->back()
                ->with('error', 'Anda belum memiliki atasan. Hubungi admin untuk pengaturan.')
                ->withInput();
        }

        // Tanggal WFH otomatis hari ini
        $tanggalWfh = now()->format('Y-m-d');

        // Cek apakah sudah ada pengajuan WFH di tanggal yang sama
        $existingWfh = PengajuanWorkFromHome::where('karyawan_id', $karyawan->id)
            ->whereDate('date', $tanggalWfh)
            ->first();

        if ($existingWfh) {
            return redirect()->back()
                ->with('error', 'Anda sudah mengajukan WFH untuk hari ini.')
                ->withInput();
        }

        // Siapkan data untuk disimpan - semua otomatis dari sistem
        $data = [
            'karyawan_id' => $karyawan->id,
            'date' => $tanggalWfh,
            'alasan' => $request->alasan,
            'atasan_id' => $atasanId,
            'created_by_id' => Auth::id(), // ✅ ini yang benar
        ];

        // Handle file upload jika ada
        if ($request->hasFile('upload')) {
            $file = $request->file('upload');
            $fileName = 'wfh_' . $karyawan->id . '_' . time() . '.' . $file->getClientOriginalExtension();
            $filePath = $file->storeAs('wfh_documents', $fileName, 'public');
            $data['upload'] = $filePath;
        }

        // Simpan data
        $pengajuanWfh = PengajuanWorkFromHome::create($data);

        // ✅ Redirect ke halaman manage pengajuan WFH
        return redirect()->route('manage-pengajuanwfh.index')
            ->with('success', 'Pengajuan Work From Home untuk hari ini berhasil diajukan!');

    } catch (\Exception $e) {
        // Hapus file yang sudah terupload jika ada error
        if (isset($data['upload']) && Storage::disk('public')->exists($data['upload'])) {
            Storage::disk('public')->delete($data['upload']);
        }

        return redirect()->back()
            ->with('error', 'Terjadi kesalahan: ' . $e->getMessage())
            ->withInput();
    }
}
        public function reportWFHatasanIndex(Request $request) // 🔥 Tambah Request
    {
        $user = Auth::user();
        $karyawans = Karyawan::orderBy('nama_lengkap')->get();
        
        // 🔥 TAMBAH INI - Ambil parameter dari URL
        $karyawanId = $request->input('karyawan_id');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        return view('dashboard.dashboard-user.approval-wfh-atasan.index', compact(
            'user', 
            'karyawans',
            'karyawanId',    // 🔥 BARU
            'startDate',      // 🔥 BARU
            'endDate'         // 🔥 BARU
        ));
    }

        public function getDatareportWFHatasan(Request $request) // 🔥 Tambah Request
    {
        $user = Auth::user();
        
        \Log::info('User Karyawan ID: ' . $user->karyawan_id);
        
        $query = PengajuanWorkFromHome::with(['karyawan', 'atasan']);

        // Jika user adalah atasan, tampilkan WFH dari bawahan saja
        if ($user->karyawan && $user->karyawan->is_atasan) {
            $bawahanIds = Karyawan::where('atasan_id', $user->karyawan_id)
                                ->pluck('id')
                                ->toArray();
            
            \Log::info('Bawahan IDs: ', $bawahanIds);
            
            $query->whereIn('karyawan_id', $bawahanIds);
        }
        
        // 🔥 TAMBAH INI - Filter berdasarkan karyawan_id spesifik
        if ($request->filled('karyawan_id')) {
            $query->where('karyawan_id', $request->karyawan_id);
        }
        
        // 🔥 TAMBAH INI - Filter berdasarkan atasan_id
        if ($request->filled('atasan_id')) {
            $query->where('atasan_id', $request->atasan_id);
        }
        
        // 🔥 TAMBAH INI - Filter berdasarkan date range
        if ($request->filled('start_date')) {
            $query->whereDate('date', '>=', $request->start_date);
        }
        
        if ($request->filled('end_date')) {
            $query->whereDate('date', '<=', $request->end_date);
        }
        
        // 🔥 TAMBAH INI - Filter search (dari form filter)
        if ($request->filled('search_value')) {
            $search = $request->search_value;
            $query->where(function($q) use ($search) {
                $q->whereHas('karyawan', function($subQuery) use ($search) {
                    $subQuery->where('nama_lengkap', 'like', "%{$search}%");
                })
                ->orWhere('alasan', 'like', "%{$search}%");
            });
        }
        
        // 🔥 TAMBAH INI - Filter dokumen
        if ($request->filled('has_upload')) {
            if ($request->has_upload == '1') {
                $query->whereNotNull('upload');
            } else {
                $query->whereNull('upload');
            }
        }

        $total = $query->count();
        \Log::info('Total WFH bawahan: ' . $total);

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('karyawan', function($row) {
                return $row->karyawan->nama_lengkap ?? '-';
            })
            ->addColumn('atasan', function($row) {
                return $row->atasan->nama_lengkap ?? '-';
            })
            ->addColumn('date_formatted', function($row) {
                return \Carbon\Carbon::parse($row->date)->format('d/m/Y');
            })
            ->addColumn('upload_link', function($row) {
                if ($row->upload) {
                    return '<a href="'.Storage::url($row->upload).'" target="_blank" class="btn btn-sm btn-light-info">
                                <i class="ki-duotone ki-eye fs-2"></i> Lihat
                            </a>';
                }
                return '<span class="text-muted fst-italic">Tidak ada</span>';
            })
            ->rawColumns(['upload_link'])
            ->make(true);
    }

    public function store(Request $request)
    {
        try {
            $user = Auth::user();

            // Validasi berbeda untuk admin dan user
            $rules = [
                'date' => 'required|date',
                'alasan' => 'required|string|max:1000',
                'upload' => 'required|file|mimes:pdf,jpg,jpeg,png|max:2048',
            ];

            if ($user->role === 'admin') {
                $rules['karyawan_id'] = 'required|exists:karyawans,id';
            }

            $validated = $request->validate($rules, [
                'karyawan_id.required' => 'Karyawan harus dipilih',
                'date.required' => 'Tanggal WFH harus diisi',
                'alasan.required' => 'Alasan harus diisi',
                'upload.mimes' => 'File harus berformat PDF, JPG, JPEG, atau PNG',
                'upload.max' => 'Ukuran file maksimal 2MB',
            ]);

            DB::beginTransaction();

            // Tentukan karyawan_id
            $karyawanId = $user->role === 'admin'
                ? $validated['karyawan_id']
                : $user->karyawan_id;

            // VALIDASI: Cek apakah ada log di tanggal yang sama
            $existingLog = DB::table('v_daily_attendance_log')
                ->where('karyawan_id', $karyawanId)
                ->where('tanggal', $validated['date'])
                ->first();

            if ($existingLog) {
                $tipeNames = [
                    'attendance' => 'Absen',
                    'cuti' => 'Cuti',
                    'sakit' => 'Sakit',
                    'wfh' => 'WFH'
                ];
                
                $tipeLog = $tipeNames[$existingLog->tipe_log] ?? $existingLog->tipe_log;
                $tanggal = Carbon::parse($validated['date'])->format('d/m/Y');

                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => "Tidak dapat mengajukan WFH. Karyawan sudah memiliki log {$tipeLog} pada tanggal {$tanggal}"
                ], 400);
            }

            // Ambil atasan dari karyawan
            $karyawan = Karyawan::findOrFail($karyawanId);
            $atasanId = $karyawan->atasan_id;

            // Upload file jika ada
            $uploadPath = null;
            if ($request->hasFile('upload')) {
                $uploadPath = $request->file('upload')->store('uploads/wfh', 'public');
            }

            PengajuanWorkFromHome::create([
                'karyawan_id' => $karyawanId,
                'atasan_id' => $atasanId,
                'date' => $validated['date'],
                'alasan' => $validated['alasan'],
                'upload' => $uploadPath,
                'created_by_id' => Auth::id(), // ✅ ini yang benar
            ]);

            DB::commit();

            return response()->json([
                'success' => true, 
                'message' => 'Pengajuan WFH berhasil disimpan'
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating WFH: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan data'
            ], 500);
        }
    }

    public function edit($id)
    {
        try {
            $user = Auth::user();
            $data = PengajuanWorkFromHome::findOrFail($id);

            // Cek permission
            if ($user->role !== 'admin' && $data->karyawan_id !== $user->karyawan_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses'
                ], 403);
            }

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
        $user = Auth::user();
        $pengajuan = PengajuanWorkFromHome::findOrFail($id);

        // Cek permission
        if ($user->role !== 'admin' && $pengajuan->karyawan_id !== $user->karyawan_id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses'
            ], 403);
        }

        // Validasi berbeda untuk admin dan user
        $rules = [
            'date' => 'required|date',
            'alasan' => 'required|string|max:1000',
            'upload' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ];

        if ($user->role === 'admin') {
            $rules['karyawan_id'] = 'required|exists:karyawans,id';
        }

        $validated = $request->validate($rules, [
            'karyawan_id.required' => 'Karyawan harus dipilih',
            'date.required' => 'Tanggal WFH harus diisi',
            'alasan.required' => 'Alasan harus diisi',
            'upload.mimes' => 'File harus berformat PDF, JPG, JPEG, atau PNG',
            'upload.max' => 'Ukuran file maksimal 2MB',
        ]);

        DB::beginTransaction();

        // Tentukan karyawan_id (admin bisa ubah, user tidak bisa)
        $karyawanId = $user->role === 'admin' && isset($validated['karyawan_id'])
            ? $validated['karyawan_id']
            : $pengajuan->karyawan_id;

        // VALIDASI: Cek apakah ada log di tanggal yang sama (exclude WFH yang sedang diupdate)
        $existingLog = DB::table('v_daily_attendance_log')
            ->where('karyawan_id', $karyawanId)
            ->where('tanggal', $validated['date'])
            ->where(function($query) use ($pengajuan) {
                // Exclude WFH yang sedang diupdate
                $query->where('tipe_log', '!=', 'wfh')
                      ->orWhere(function($q) use ($pengajuan) {
                          $q->where('tipe_log', 'wfh')
                            ->where('reference_id', '!=', $pengajuan->id);
                      });
            })
            ->first();

        if ($existingLog) {
            $tipeNames = [
                'attendance' => 'Absen',
                'cuti' => 'Cuti',
                'sakit' => 'Sakit',
                'wfh' => 'WFH'
            ];
            
            $tipeLog = $tipeNames[$existingLog->tipe_log] ?? $existingLog->tipe_log;
            $tanggal = Carbon::parse($validated['date'])->format('d/m/Y');

            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => "Tidak dapat mengubah tanggal WFH. Karyawan sudah memiliki log {$tipeLog} pada tanggal {$tanggal}"
            ], 400);
        }

        // Update atasan jika karyawan berubah
        $karyawan = Karyawan::findOrFail($karyawanId);
        $atasanId = $karyawan->atasan_id;

        // Upload file baru jika ada
        $uploadPath = $pengajuan->upload;
        if ($request->hasFile('upload')) {
            // Hapus file lama jika ada
            if ($pengajuan->upload && Storage::disk('public')->exists($pengajuan->upload)) {
                Storage::disk('public')->delete($pengajuan->upload);
            }
            $uploadPath = $request->file('upload')->store('uploads/wfh', 'public');
        }

        $pengajuan->update([
            'karyawan_id' => $karyawanId,
            'atasan_id' => $atasanId,
            'date' => $validated['date'],
            'alasan' => $validated['alasan'],
            'upload' => $uploadPath,
            'updated_by_id' => Auth::id(), // ✅ ini yang benar
        ]);

        DB::commit();

        return response()->json([
            'success' => true, 
            'message' => 'Pengajuan WFH berhasil diperbarui'
        ]);

    } catch (\Illuminate\Validation\ValidationException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Validasi gagal',
            'errors' => $e->errors()
        ], 422);
    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Error updating WFH: ' . $e->getMessage());
        
        return response()->json([
            'success' => false,
            'message' => 'Terjadi kesalahan saat memperbarui data'
        ], 500);
    }
}

    public function destroy($id)
    {
        try {
            $user = Auth::user();
            $pengajuan = PengajuanWorkFromHome::findOrFail($id);

            // Cek permission
            if ($user->role !== 'admin' && $pengajuan->karyawan_id !== $user->karyawan_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses'
                ], 403);
            }

            DB::beginTransaction();

            // Hapus file jika ada
            if ($pengajuan->upload && Storage::disk('public')->exists($pengajuan->upload)) {
                Storage::disk('public')->delete($pengajuan->upload);
            }

            $pengajuan->delete();

            DB::commit();

            return response()->json([
                'success' => true, 
                'message' => 'Pengajuan WFH berhasil dihapus'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting WFH: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghapus data'
            ], 500);
        }
    }
}
