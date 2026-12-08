<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Karyawan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KaryawanAlphaController extends Controller
{
    
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-karyawanalpha')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }
    /**
     * Display a listing of the resource.
     */
     public function index(Request $request)
    {

        return view('dashboard.dashboard-admin.karyawan-alpha.index');
    }

 public function getData(Request $request)
{
    $today = Carbon::now()->format('Y-m-d');
    
    // ✅ Ambil SEMUA karyawan dengan info user (work_schedule_id & can_anytime)
    $karyawanData = DB::table('karyawans as k')
        ->leftJoin('users as u', 'k.id', '=', 'u.karyawan_id')
        ->leftJoin('work_schedules as ws', 'u.work_schedule_id', '=', 'ws.id')
        ->where('k.status_resign', false) // 🔥 FILTER RESIGN
        ->select(
            'k.id as karyawan_id',
            'k.nama_lengkap',
            'u.can_anytime',
            'u.work_schedule_id',
            'ws.name as schedule_name',
            'ws.start_time',
            'ws.end_time',
            'ws.is_shift'
        )
        ->get()
        ->keyBy('karyawan_id'); // Key by karyawan_id untuk lookup cepat
    
    // ✅ Pre-load SEMUA data sekaligus untuk efisiensi (hindari N+1 query)
    
    // 1. Karyawan yang hadir
    $hadirIds = DB::table('attendances as a')
        ->join('users as u', 'a.user_id', '=', 'u.id')
        ->whereDate('a.time_in', $today)
        ->pluck('u.karyawan_id')
        ->toArray();
    
    // 2. Karyawan yang cuti
    $cutiIds = DB::table('pengajuan_cutis')
        ->where('status', 'approved')
        ->where('start_date', '<=', $today)
        ->where('end_date', '>=', $today)
        ->pluck('karyawan_id')
        ->toArray();
    
    // 3. Karyawan yang sakit
    $sakitIds = DB::table('pengajuan_sakits')
        ->where('status', 'approved')
        ->where('start_date', '<=', $today)
        ->where('end_date', '>=', $today)
        ->pluck('karyawan_id')
        ->toArray();
    
    // 4. Karyawan yang WFH
    $wfhIds = DB::table('pengajuan_work_from_homes')
        ->where('date', $today)
        ->pluck('karyawan_id')
        ->toArray();
    
    // ✅ Gabungkan semua yang TIDAK alpha
    $notAlphaIds = array_unique(array_merge($hadirIds, $cutiIds, $sakitIds, $wfhIds));
    
    // ✅ Filter: Alpha = semua karyawan - yang tidak alpha
    $alphaData = [];
    foreach ($karyawanData as $karyawan) {
        if (!in_array($karyawan->karyawan_id, $notAlphaIds)) {
            $alphaData[] = [
                'karyawan_id' => $karyawan->karyawan_id,
                'nama_lengkap' => $karyawan->nama_lengkap,
                'tanggal' => $today,
                // 🔥 TAMBAH INFO SCHEDULE
                'can_anytime' => $karyawan->can_anytime,
                'work_schedule_id' => $karyawan->work_schedule_id,
                'schedule_name' => $karyawan->schedule_name,
                'start_time' => $karyawan->start_time,
                'end_time' => $karyawan->end_time,
                'is_shift' => $karyawan->is_shift,
            ];
        }
    }
    
    $collection = collect($alphaData);
    
    // Filter search
    if ($request->has('search') && $request->search['value'] != '') {
        $search = $request->search['value'];
        $collection = $collection->filter(function($item) use ($search) {
            return stripos($item['nama_lengkap'], $search) !== false;
        });
    }
    
    // Sort by name
    $collection = $collection->sortBy('nama_lengkap')->values();
    
    // Pagination
    $page = $request->input('start', 0) / $request->input('length', 10);
    $perPage = $request->input('length', 10);
    $total = $collection->count();
    
    $paginatedData = $collection->slice($page * $perPage, $perPage)->values();
    
    return response()->json([
        'draw' => intval($request->input('draw')),
        'recordsTotal' => $total,
        'recordsFiltered' => $total,
        'data' => $paginatedData->map(function($row) {
            $initial = substr($row['nama_lengkap'], 0, 1);
            $avatar = '<div class="symbol symbol-35px me-3">
                        <div class="symbol-label fs-2 fw-semibold bg-light-danger text-danger">' . $initial . '</div>
                    </div>';
            
            $nama = '<div class="text-gray-900 fw-bold fs-6">' . e($row['nama_lengkap']) . '</div>';
            
            $status_badge = '<span class="badge badge-light-danger fw-bold p-2">Belum Checkin</span>';
            
            // 🔥 TAMBAH KOLOM SCHEDULE INFO (mirip dengan attendance)
            $schedule_info = '';
            if ($row['can_anytime']) {
                $schedule_info = '<span class="badge badge-light-info">
                                    <i class="ki-duotone ki-time fs-6">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    Bebas Waktu
                                  </span>';
            } elseif ($row['work_schedule_id'] && $row['schedule_name']) {
                $badgeClass = $row['is_shift'] ? 'badge-light-warning' : 'badge-light-primary';
                $startTime = $row['start_time'] ? date('H:i', strtotime($row['start_time'])) : '-';
                $endTime = $row['end_time'] ? date('H:i', strtotime($row['end_time'])) : '-';
                
                $schedule_info = '<div>
                                    <span class="badge ' . $badgeClass . ' mb-1">
                                        <i class="ki-duotone ki-calendar fs-6">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                        </i>
                                        ' . e($row['schedule_name']) . '
                                    </span>
                                    <div class="text-muted fs-7 fw-semibold">
                                        <i class="ki-duotone ki-time fs-7 me-1">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                        </i>
                                        ' . $startTime . ' - ' . $endTime . '
                                    </div>
                                  </div>';
            } else {
                $schedule_info = '<span class="badge badge-light-secondary">Tidak Ada Jadwal</span>';
            }
            
            return [
                'avatar' => $avatar,
                'nama_tanggal' => $nama,
                'status_badge' => $status_badge,
                'schedule_info' => $schedule_info, // 🔥 KOLOM BARU
            ];
        })
    ]);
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
