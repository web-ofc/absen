<?php

namespace App\Http\Controllers;

use App\Models\AbsensiCutiSetengahHari;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

use Yajra\DataTables\Facades\DataTables;

class AbsensiCutiSetengahHariController extends Controller
{
   /**
     * Display a listing with DataTables
     */
        public function index(Request $request)
    {
        if ($request->ajax()) {
            $done = $request->get('done', 0);
            $kategori = $request->get('kategori', 'all'); // Filter kategori
            
            $data = AbsensiCutiSetengahHari::with(['user', 'updatedBy'])
                ->where('done', $done);
            
            // Filter berdasarkan kategori
            if ($kategori !== 'all') {
                $data->where('kategori_absen', $kategori);
            }
            
            $data = $data->latest('time');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('user_name', function($row) {
                    return $row->user->name ?? '-';
                })
                ->addColumn('formatted_time', function($row) {
                    return $row->time ? \Carbon\Carbon::parse($row->time)->format('d/m/Y H:i') : '-';
                })
                ->addColumn('kategori_badge', function($row) {
                    if ($row->kategori_absen == 'cuti setengah hari') {
                        return '<span class="badge badge-light-warning">Cuti Setengah Hari</span>';
                    } elseif ($row->kategori_absen == 'izin pulang cepat') {
                        return '<span class="badge badge-light-info">Izin Pulang Cepat</span>';
                    }
                    return '<span class="badge badge-light-secondary">-</span>';
                })
                ->addColumn('status_badge', function($row) {
                    // Toggle switch instead of badge
                    $checked = $row->done ? 'checked' : '';
                    return '
                        <div class="form-check form-switch form-check-custom form-check-solid">
                            <input class="form-check-input toggle-done" 
                                type="checkbox" 
                                data-id="'.$row->id.'" 
                                '.$checked.'
                                style="cursor: pointer;" />
                        </div>
                    ';
                })
                ->addColumn('photo_preview', function($row) {
                    if ($row->photo) {
                        return '<a href="'.asset('storage/'.$row->photo).'" target="_blank">
                                    <img src="'.asset('storage/'.$row->photo).'" width="50" class="rounded"/>
                                </a>';
                    }
                    return '-';
                })
                ->addColumn('location', function($row) {
                    if ($row->check_lat && $row->check_lng) {
                        return '<a href="https://www.google.com/maps?q='.$row->check_lat.','.$row->check_lng.'" target="_blank" class="btn btn-sm btn-light-primary">
                                    <i class="ki-outline ki-geolocation fs-4"></i> Lihat Map
                                </a>';
                    }
                    return '-';
                })
                ->addColumn('updated_info', function($row) {
                    $info = '';
                    if ($row->updatedBy) {
                        $info .= '<div class="text-gray-800 fw-bold">'.$row->updatedBy->name.'</div>';
                    }
                    if ($row->updated_at) {
                        $info .= '<div class="text-muted fs-7">'.\Carbon\Carbon::parse($row->updated_at)->format('d/m/Y H:i').'</div>';
                    }
                    return $info ?: '-';
                })
                ->addColumn('action', function($row) {
                    return '
                        <button class="btn btn-sm btn-light-primary btn-edit" data-id="'.$row->id.'">
                            <i class="ki-outline ki-pencil fs-4"></i> Edit
                        </button>
                        <button class="btn btn-sm btn-light-danger btn-delete" data-id="'.$row->id.'">
                            <i class="ki-outline ki-trash fs-4"></i>
                        </button>
                    ';
                })
                ->rawColumns(['kategori_badge', 'status_badge', 'photo_preview', 'location', 'updated_info', 'action'])
                ->make(true);
        }

        // Count by status and kategori
        $totalDone = AbsensiCutiSetengahHari::where('done', 1)->count();
        $totalBelumDone = AbsensiCutiSetengahHari::where('done', 0)->count();
        
        // Count Cuti Setengah Hari
        $cutiSetengahHariDone = AbsensiCutiSetengahHari::where('done', 1)
            ->where('kategori_absen', 'cuti setengah hari')->count();
        $cutiSetengahHariPending = AbsensiCutiSetengahHari::where('done', 0)
            ->where('kategori_absen', 'cuti setengah hari')->count();
        
        // Count Izin Pulang Cepat
        $izinPulangCepatDone = AbsensiCutiSetengahHari::where('done', 1)
            ->where('kategori_absen', 'izin pulang cepat')->count();
        $izinPulangCepatPending = AbsensiCutiSetengahHari::where('done', 0)
            ->where('kategori_absen', 'izin pulang cepat')->count();

        return view('dashboard.dashboard-admin.manage-report-cuti-setengah-hari.index', compact(
            'totalDone', 
            'totalBelumDone',
            'cutiSetengahHariDone',
            'cutiSetengahHariPending',
            'izinPulangCepatDone',
            'izinPulangCepatPending'
        ));
    }

        public function toggleDone(Request $request, $id)
    {
        try {
            $absensi = AbsensiCutiSetengahHari::findOrFail($id);
            $absensi->done = $request->done;
            $absensi->updated_by_id = auth()->id();
            $absensi->save();

            return response()->json([
                'success' => true,
                'message' => 'Status berhasil diupdate',
                'data' => [
                    'done' => $absensi->done,
                    'status_badge' => $absensi->done 
                        ? '<span class="badge badge-light-success">Selesai</span>' 
                        : '<span class="badge badge-light-warning">Belum Selesai</span>',
                    'totalDone' => AbsensiCutiSetengahHari::where('done', 1)->count(),
                    'totalBelumDone' => AbsensiCutiSetengahHari::where('done', 0)->count()
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal update status: ' . $e->getMessage()
            ], 500);
        }
    }



    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Ambil data user yang sedang login
        $user = Auth::user();
        
        // Ambil data absensi terakhir untuk user tersebut
        $lastAbsensi = AbsensiCutiSetengahHari::where('user_id', $user->id)
                                    ->latest()
                                    ->first();

        // Kirim data absensi terakhir ke view
        return view('pages.recognition.absensi-cuti-setengah-hari', compact('lastAbsensi'));
    }

    /**
     * Hitung jarak antara 2 koordinat (Haversine formula)
     */
    private function distance($lat1, $lon1, $lat2, $lon2)
    {
        $earthRadius = 6371000; // meter
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat/2) * sin($dLat/2) +
            cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
            sin($dLon/2) * sin($dLon/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        return $earthRadius * $c;
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $authenticatedUser = $request->user(); // User yang sedang login
        $serverTime = Carbon::now('Asia/Jakarta');
        $today = $serverTime->toDateString();
        $image = $request->photo;
        $userLat = $request->latitude ?? null;
        $userLon = $request->longitude ?? null;
        
        // 🔥 CRITICAL VALIDATION: Validasi nama dengan user yang login
        $detectedUserName = $request->name;

        Log::info('Absensi Cuti Setengah Hari submission debug', [
            'authenticated_user' => $authenticatedUser->name,
            'detected_name_from_client' => $detectedUserName,
            'confidence' => $request->confidence ?? 'not_provided',
            'timestamp' => $serverTime
        ]);
        
        if ($detectedUserName !== $authenticatedUser->name) {
            Log::warning('Security Alert: User attempting to use different face', [
                'authenticated_user_id' => $authenticatedUser->id,
                'authenticated_user_name' => $authenticatedUser->name,
                'detected_face_name' => $detectedUserName,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'timestamp' => $serverTime
            ]);
            
            return response()->json([
                'message' => 'Security Error: Face detected does not match your account. Please use your own face.',
                'error_code' => 'FACE_MISMATCH'
            ], 403);
        }

        // 🔥 Double check: Validasi user berdasarkan nama yang terdeteksi
        $targetUser = User::where('name', $detectedUserName)->first();
        
        if (!$targetUser) {
            return response()->json([
                'message' => 'User not found in system',
                'error_code' => 'USER_NOT_FOUND'
            ], 400);
        }

        // 🔥 Triple check: Pastikan target user sama dengan authenticated user
        if ($targetUser->id !== $authenticatedUser->id) {
            Log::critical('Critical Security Alert: ID mismatch detected', [
                'authenticated_user_id' => $authenticatedUser->id,
                'target_user_id' => $targetUser->id,
                'detected_name' => $detectedUserName,
                'ip_address' => $request->ip(),
                'timestamp' => $serverTime
            ]);
            
            return response()->json([
                'message' => 'Critical security error. This incident has been logged.',
                'error_code' => 'CRITICAL_MISMATCH'
            ], 403);
        }

        // 🔥 Validasi apakah user memiliki face descriptor
        if (!$authenticatedUser->face_descriptor) {
            return response()->json([
                'message' => 'Your face is not registered. Please contact administrator to register your face first.',
                'error_code' => 'FACE_NOT_REGISTERED'
            ], 400);
        }

        // === Validasi lokasi (jika GPS dikirim) ===
        if ($userLat && $userLon) {
            $canAttend = false;

            // ✅ Cek apakah user bisa absen dimana saja
            if ($authenticatedUser->can_attend_anywhere) {
                $canAttend = true;
                Log::info('User can attend anywhere', [
                    'user_id' => $authenticatedUser->id,
                    'user_name' => $authenticatedUser->name
                ]);
            } else {
                // ✅ Ambil geozones yang di-assign ke user ini
                $geozones = $authenticatedUser->geozones()->where('is_active', true)->get();

                if ($geozones->isEmpty()) {
                    return response()->json([
                        'message' => 'No authorized zones found for your account. Please contact administrator.',
                        'error_code' => 'NO_GEOZONES'
                    ], 400);
                }

                // ✅ Cek apakah user di dalam salah satu geozone
                foreach ($geozones as $zone) {
                    $distance = $this->distance($userLat, $userLon, $zone->latitude, $zone->longitude);
                    
                    Log::info('Geozone distance check', [
                        'user_id' => $authenticatedUser->id,
                        'geozone_name' => $zone->name,
                        'distance' => round($distance, 2),
                        'radius' => $zone->radius,
                        'accuracy' => $request->input('accuracy'),
                        'is_inside' => \App\Support\Geofence::inside((float) $userLat, (float) $userLon, $zone, $request->input('accuracy'))
                    ]);
                    
                    if (\App\Support\Geofence::inside((float) $userLat, (float) $userLon, $zone, $request->input('accuracy'))) {
                        $canAttend = true;
                        break;
                    }
                }
            }

            if (!$canAttend) {
                return response()->json([
                    'message' => 'Anda berada di luar area absen yang diizinkan.',
                    'error_code' => 'OUTSIDE_GEOZONE'
                ], 422);
            }
        }

        // ✅ Cek apakah sudah ada absensi cuti setengah hari hari ini
        $absensiToday = AbsensiCutiSetengahHari::where('user_id', $authenticatedUser->id)
            ->whereDate('time', $today)
            ->first();

        if ($absensiToday) {
            return response()->json([
                'message' => 'Anda sudah melakukan absensi cuti setengah hari hari ini.',
                'error_code' => 'ALREADY_CHECKED_IN'
            ], 422);
        }

        // Helper untuk decode base64
        $decodeBase64 = function ($image) {
            $image = preg_replace('/^data:image\/\w+;base64,/', '', $image);
            $image = str_replace(' ', '+', $image);
            return base64_decode($image);
        };

        // ======== SIMPAN ABSENSI CUTI SETENGAH HARI ========
        try {
            \DB::beginTransaction();
            
            $imageName = 'absensi-cuti-setengah-hari/' . uniqid() . '.jpg';
            Storage::disk('public')->put($imageName, $decodeBase64($image));

            $absensi = AbsensiCutiSetengahHari::create([
                'user_id'       => $authenticatedUser->id,
                'time'          => $serverTime,
                'photo'         => $imageName,
                'check_lat'     => $userLat,
                'check_lng'     => $userLon,
                'done'          => false, // ✅ Langsung mark as done karena hanya check-in
                'kategori_absen'  => 'cuti setengah hari', // ✅ Langsung mark as done karena hanya check-in
            ]);

            // 🔥 Force refresh to verify data saved
            $absensi->refresh();
            
            // 🔥 Double check: Verify time is really saved
            if (!$absensi->time) {
                throw new \Exception('Absensi verification failed - time is null');
            }

            \DB::commit();
            
            // 🔥 Log successful absensi
            Log::info('Successful absensi cuti setengah hari', [
                'user_id' => $authenticatedUser->id,
                'user_name' => $authenticatedUser->name,
                'absensi_id' => $absensi->id,
                'time' => $serverTime->format('Y-m-d H:i:s'),
                'location' => $userLat && $userLon ? "$userLat,$userLon" : 'No GPS'
            ]);

            return response()->json([
                'message' => 'Berhasil absensi cuti setengah hari!', 
                'absensi' => $absensi,
                'user' => $authenticatedUser->name,
                'time' => $serverTime->format('H:i:s'),
                'verified' => true
            ]);

        } catch (\Exception $e) {
            \DB::rollBack();
            
            Log::error('Absensi cuti setengah hari failed', [
                'user_id' => $authenticatedUser->id,
                'error' => $e->getMessage(),
                'timestamp' => $serverTime
            ]);
            
            return response()->json([
                'message' => 'Failed to save attendance. Please try again. Error: ' . $e->getMessage(),
                'error_code' => 'SAVE_FAILED'
            ], 500);
        }
    }

    /**
     * Get authenticated user profile dengan geozones
     */
    public function profile()
    {
        $user = Auth::user();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'can_attend_anywhere' => $user->can_attend_anywhere,
            'geozones' => $user->can_attend_anywhere
                ? \App\Models\Geozone::where('is_active', true)->get()
                : $user->geozones()->where('is_active', true)->get(),
        ]);
    }

    

    /**
     * Display the specified resource for editing
     */
    public function show(AbsensiCutiSetengahHari $absensicutisetengahhari)
    {
        return response()->json($absensicutisetengahhari);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(AbsensiCutiSetengahHari $absensiCutiSetengahHari)
    {
        //
    }

   
        public function update(Request $request, AbsensiCutiSetengahHari $absensicutisetengahhari)
    {
        $request->validate([
            'time' => 'required|date',
            'check_lat' => 'nullable|numeric',
            'check_lng' => 'nullable|numeric',
            'done' => 'required|boolean',
        ]);

        try {
            $absensicutisetengahhari->update([
                'time' => $request->time,
                'check_lat' => $request->check_lat,
                'check_lng' => $request->check_lng,
                'done' => $request->done,
                'updated_by_id' => Auth::id(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Data berhasil diupdate!'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal update data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AbsensiCutiSetengahHari $absensicutisetengahhari)
    {
        try {
            // Hapus foto jika ada
            if ($absensicutisetengahhari->photo) {
                Storage::disk('public')->delete($absensicutisetengahhari->photo);
            }

            $absensicutisetengahhari->delete();

            return response()->json([
                'success' => true,
                'message' => 'Data berhasil dihapus!'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal hapus data: ' . $e->getMessage()
            ], 500);
        }
    }
}
