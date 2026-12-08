<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\User;
use App\Models\Geozone;
use App\Models\Attendance;
use App\Models\WorkSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use App\Models\KontrakKaryawanTerakhir;
use Illuminate\Support\Facades\Storage;

class UserProfileController extends Controller
{

    

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('profile-user')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }
    public function profile()
    {
        $user = Auth::user();
        
        $user->load([
            'workSchedule', 
            'geozones', 
            'karyawan',
        ]);

        if ($user->karyawan) {
            $user->karyawan->load([
                'dataKeluarga',
                'susunanKeluarga',
                'riwayatPendidikan',
                'pengalamanKerja',
                'emergencyInformation',
            ]);
            
            $karyawan = $user->karyawan;
            
            // Kontrak Terakhir (Aktif) dengan JOIN ke jenis_kontraks
            $kontrak = DB::table('v_kontrak_karyawan_terakhir as vk')
                ->leftJoin('jenis_kontraks as jk', 'vk.jenis_kontrak_id', '=', 'jk.id')
                ->select(
                    'vk.*',
                    'jk.nama_kontrak as jenis_kontrak',
                    'jk.kode_kontrak'
                )
                ->where('vk.karyawan_id', $karyawan->id)
                ->first();
            
            // History Kontrak dengan JOIN ke jenis_kontraks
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
                        $item->status_kontrak = $endDate->isFuture() || $endDate->isToday() ? 'Aktif' : 'Expired';
                    }
                    return $item;
                });
            
            // Jabatan & Perusahaan
            $jabatanPerusahaan = DB::table('v_karyawan_jabatan_and_perusahaan_new')
                ->where('id', $karyawan->id)
                ->first();
            
            // History Mutasi Jabatan (dengan JOIN ke tabel jabatans)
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
            
            // History Mutasi Perusahaan (dengan JOIN ke tabel companies)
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
                
        } else {
            $karyawan = null;
            $kontrak = null;
            $historyKontrak = collect();
            $jabatanPerusahaan = null;
            $historyMutasiJabatan = collect();
            $historyMutasiPerusahaan = collect();
        }
        
        return view('dashboard.dashboard-user.user-profile.index', compact(
            'user', 
            'karyawan', 
            'kontrak', 
            'historyKontrak',
            'jabatanPerusahaan',
            'historyMutasiJabatan',
            'historyMutasiPerusahaan'
        ));
    }
    public function update(Request $request)
    {
        $user = Auth::user();
        
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'current_password' => 'nullable|required_with:new_password|current_password',
            'new_password' => 'nullable|min:6|confirmed'
        ]);
        
        // Update basic info
        $user->name = $request->name;
        $user->email = $request->email;
        
        // Handle photo upload
        if ($request->hasFile('photo')) {
            // Delete old photo if exists
            if ($user->photo && Storage::exists('public/' . $user->photo)) {
                Storage::delete('public/' . $user->photo);
            }
            
            $photoPath = $request->file('photo')->store('profiles', 'public');
            $user->photo = $photoPath;
        }
        
        // Update password if provided
        if ($request->filled('new_password')) {
            $user->password = Hash::make($request->new_password);
        }
        
        $user->save();
        
        return redirect()->back()->with('success', 'Profile berhasil diperbarui!');
    }
    
    private function getLateAttendances($attendances, $workSchedule)
    {
        if (!$workSchedule) return 0;
        
        return $attendances->filter(function ($attendance) use ($workSchedule) {
            if (!$attendance->time_in) return false;
            
            $checkInTime = Carbon::parse($attendance->time_in)->format('H:i:s');
            return $checkInTime > $workSchedule->start_time;
        })->count();
    }
    
    private function getEarlyOutAttendances($attendances, $workSchedule)
    {
        if (!$workSchedule) return 0;
        
        return $attendances->filter(function ($attendance) use ($workSchedule) {
            if (!$attendance->time_out) return false;
            
            $checkOutTime = Carbon::parse($attendance->time_out)->format('H:i:s');
            return $checkOutTime < $workSchedule->end_time;
        })->count();
    }
}
