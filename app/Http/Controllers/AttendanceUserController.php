<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Geozone;
use App\Models\Attendance;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use App\Services\FaceRecognitionService;

class AttendanceUserController extends Controller
{

     public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('report-attendance-user')) {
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
        // Data sama persis dengan Riwayat di app (status telat dari jadwal, cuti, sakit, WFH, lupa pulang).
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month')) ? $request->query('month') : now('Asia/Jakarta')->format('Y-m');
        $filter = in_array($request->query('filter'), ['semua', 'hadir', 'terlambat', 'cuti_sakit', 'wfh'], true) ? $request->query('filter') : 'semua';

        $apiRequest = Request::create('/', 'GET', ['month' => $month, 'filter' => $filter, 'with_wfh' => 1]);
        $apiRequest->setUserResolver(fn () => Auth::user());
        $payload = app(\App\Http\Controllers\Api\V1\AttendanceApiController::class)->history($apiRequest)->getData(true);
        $history = $payload['data'] ?? ['month' => $month, 'summary' => [], 'items' => []];

        $current = Carbon::createFromFormat('Y-m', $history['month'], 'Asia/Jakarta')->startOfMonth();
        $nowMonth = now('Asia/Jakarta')->startOfMonth();

        return view('pages.attendace-user-report.index', [
            'history' => $history,
            'filter' => $filter,
            'monthLabel' => $current->locale('id')->translatedFormat('F Y'),
            'prevMonth' => $current->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $current->lt($nowMonth) ? $current->copy()->addMonth()->format('Y-m') : null,
        ]);
    }

    /**
     * Get data for DataTables
     */
    public function getData(Request $request)
    {
        $user = Auth::user();
        
         $attendances = Attendance::with('user')
            ->where('user_id', $user->id)
            ->select(['id', 'user_id', 'time_in', 'time_out', 'photo_in', 'photo_out', 'check_in_lat', 'check_in_lng', 'check_out_lat', 'check_out_lng', 'created_at','note_late']);

        // ✅ TAMBAHKAN: Filter berdasarkan bulan
        if ($request->filled('month')) {
            $attendances->whereMonth('created_at', $request->month);
        }

        // ✅ TAMBAHKAN: Filter berdasarkan status
        if ($request->filled('status')) {
            if ($request->status === 'completed') {
                $attendances->whereNotNull('time_out');
            } elseif ($request->status === 'incomplete') {
                $attendances->whereNull('time_out');
            }
        }

        $attendances->orderBy('created_at', 'desc');

        return DataTables::of($attendances)
            ->addIndexColumn()
            ->addColumn('user_name', function ($attendance) {
                return $attendance->user->name ?? '-';
            })
            ->addColumn('date', function ($attendance) {
                return $attendance->time_in ? Carbon::parse($attendance->time_in)->format('d/m/Y') : 
                       ($attendance->created_at ? Carbon::parse($attendance->created_at)->format('d/m/Y') : '-');
            })
            ->addColumn('day', function ($attendance) {
                $date = $attendance->time_in ? Carbon::parse($attendance->time_in) : 
                        ($attendance->created_at ? Carbon::parse($attendance->created_at) : null);
                return $date ? $date->locale('id')->isoFormat('dddd') : '-';
            })
            ->addColumn('time_in_formatted', function ($attendance) {
                return $attendance->time_in ? Carbon::parse($attendance->time_in)->format('H:i:s') : '-';
            })
            ->addColumn('time_out_formatted', function ($attendance) {
                return $attendance->time_out ? Carbon::parse($attendance->time_out)->format('H:i:s') : '<span class="badge badge-warning">Belum Checkout</span>';
            })
            ->addColumn('duration', function ($attendance) {
                if ($attendance->time_in && $attendance->time_out) {
                    $timeIn = Carbon::parse($attendance->time_in);
                    $timeOut = Carbon::parse($attendance->time_out);
                    $duration = $timeIn->diff($timeOut);

                    // Tampilkan hari, jam, dan menit
                    $days = $duration->d;
                    $hours = $duration->h;
                    $minutes = $duration->i;

                    $result = '';
                    if ($days > 0) {
                        $result .= $days . ' hari ';
                    }
                    if ($hours > 0) {
                        $result .= $hours . ' jam ';
                    }
                    if ($minutes > 0) {
                        $result .= $minutes . ' menit';
                    }

                    return trim($result);
                }

                return '<span class="badge badge-secondary">-</span>';
            })

            ->addColumn('status', function ($attendance) {
                if ($attendance->time_out) {
                    return '<span class="badge badge-success">Selesai</span>';
                } else {
                    return '<span class="badge badge-warning">Check-in Saja</span>';
                }
            })
            ->addColumn('location', function ($attendance) {
                $location = '';
                if ($attendance->check_in_lat && $attendance->check_in_lng) {
                    $location = '<small class="text-muted">Masuk: ' . number_format($attendance->check_in_lat, 6) . ', ' . number_format($attendance->check_in_lng, 6) . '</small>';
                }
                if ($attendance->check_out_lat && $attendance->check_out_lng) {
                    $location .= '<br><small class="text-muted">Keluar: ' . number_format($attendance->check_out_lat, 6) . ', ' . number_format($attendance->check_out_lng, 6) . '</small>';
                }
                return $location ?: '-';
            })
            ->addColumn('photo_in', function ($attendance) {
                if ($attendance->photo_in) {
                    return '<div class="symbol symbol-50px symbol-circle cursor-pointer" data-bs-toggle="modal" data-bs-target="#photoModal" onclick="showPhoto(\'' . Storage::url($attendance->photo_in) . '\', \'Foto Check-in\')">
                        <img src="' . Storage::url($attendance->photo_in) . '" alt="Photo In" class="symbol-label" style="object-fit: cover;" />
                    </div>';
                }
                return '<div class="symbol symbol-50px symbol-circle">
                    <div class="symbol-label bg-light-secondary">
                        <i class="ki-duotone ki-picture fs-3 text-secondary">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                    </div>
                </div>';
            })
            ->addColumn('photo_out', function ($attendance) {
                if ($attendance->photo_out) {
                    return '<div class="symbol symbol-50px symbol-circle cursor-pointer" data-bs-toggle="modal" data-bs-target="#photoModal" onclick="showPhoto(\'' . Storage::url($attendance->photo_out) . '\', \'Foto Check-out\')">
                        <img src="' . Storage::url($attendance->photo_out) . '" alt="Photo Out" class="symbol-label" style="object-fit: cover;" />
                    </div>';
                }
                return '<div class="symbol symbol-50px symbol-circle">
                    <div class="symbol-label bg-light-secondary">
                        <i class="ki-duotone ki-picture fs-3 text-secondary">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                    </div>
                </div>';
            })
            ->addColumn('note_late', function ($attendance) {
                return $attendance->note_late ?? '-';
            })
            ->addColumn('action', function ($attendance) {
                $actions = '<div class="d-flex align-items-center gap-2">';
                
                // View detail button
                $actions .= '<button class="btn btn-icon btn-sm btn-light-primary" data-bs-toggle="tooltip" title="Lihat Detail" onclick="viewDetail(' . $attendance->id . ')">
                    <i class="ki-duotone ki-eye fs-5">
                        <span class="path1"></span>
                        <span class="path2"></span>
                        <span class="path3"></span>
                    </i>
                </button>';
                
                $actions .= '</div>';
                
                return $actions;
            })
            ->rawColumns(['time_out_formatted', 'duration', 'status', 'photo_in', 'photo_out', 'action', 'location'])
            ->make(true);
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
        $attendance = Attendance::with('user')->findOrFail($id);
        
        // Pastikan user hanya bisa melihat attendance mereka sendiri
        if ($attendance->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }
        
        return response()->json([
            'success' => true,
            'data' => [
                'id' => $attendance->id,
                'user_name' => $attendance->user->name,
                'date' => $attendance->time_in ? Carbon::parse($attendance->time_in)->format('d F Y') : 
                         Carbon::parse($attendance->created_at)->format('d F Y'),
                'day' => $attendance->time_in ? Carbon::parse($attendance->time_in)->locale('id')->isoFormat('dddd') : 
                        Carbon::parse($attendance->created_at)->locale('id')->isoFormat('dddd'),
                'time_in' => $attendance->time_in ? Carbon::parse($attendance->time_in)->format('H:i:s') : null,
                'time_out' => $attendance->time_out ? Carbon::parse($attendance->time_out)->format('H:i:s') : null,
                'duration' => $attendance->time_in && $attendance->time_out ? 
                             Carbon::parse($attendance->time_in)->diff(Carbon::parse($attendance->time_out))->format('%h jam %i menit') : null,
                'check_in_location' => $attendance->check_in_lat && $attendance->check_in_lng ? 
                                      ['lat' => $attendance->check_in_lat, 'lng' => $attendance->check_in_lng] : null,
                'check_out_location' => $attendance->check_out_lat && $attendance->check_out_lng ? 
                                       ['lat' => $attendance->check_out_lat, 'lng' => $attendance->check_out_lng] : null,
                'photo_in_url' => $attendance->photo_in ? Storage::url($attendance->photo_in) : null,
                'photo_out_url' => $attendance->photo_out ? Storage::url($attendance->photo_out) : null,
            ]
        ]);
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
