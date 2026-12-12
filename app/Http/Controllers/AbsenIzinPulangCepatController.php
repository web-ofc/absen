<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\AbsensiCutiSetengahHari;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class AbsenIzinPulangCepatController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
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
        return view('pages.recognition.absensi-izin-pulang-cepat', compact('lastAbsensi'));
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
                'kategori_absen'  => 'izin pulang cepat', // ✅ Langsung mark as done karena hanya check-in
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
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
