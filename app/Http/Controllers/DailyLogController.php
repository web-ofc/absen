<?php

namespace App\Http\Controllers;

use App\Models\DailyLog;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
class DailyLogController extends Controller
{
    
     public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-dailylog')) {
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
        // Karyawan: tampilan daftar bergaya app (seperti Riwayat), hanya log miliknya sendiri.
        if ($request->user()->role === 'user') {
            return $this->karyawanIndex($request);
        }

        return view('dashboard.dashboard-admin.dailylog.index');
    }

    private function karyawanIndex(Request $request)
    {
        $tz = 'Asia/Jakarta';
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month')) ? $request->query('month') : Carbon::now($tz)->format('Y-m');
        $filter = in_array($request->query('filter'), ['semua', 'hadir', 'cuti', 'sakit', 'lainnya'], true) ? $request->query('filter') : 'semua';
        $current = Carbon::createFromFormat('Y-m', $month, $tz)->startOfMonth();

        $logs = DailyLog::query()
            ->where('karyawan_id', $request->user()->karyawan_id)
            ->whereBetween('tanggal', [$current->toDateString(), $current->copy()->endOfMonth()->toDateString()])
            ->orderByDesc('tanggal')
            ->get(['tanggal', 'tipe_log', 'status_kehadiran', 'keterangan']);

        $kind = function ($l) {
            $st = strtolower((string) $l->status_kehadiran);
            return match (true) {
                $l->tipe_log === 'attendance' && str_contains($st, 'hadir') => 'hadir',
                $l->tipe_log === 'cuti' || str_contains($st, 'cuti') => 'cuti',
                str_contains($st, 'sakit') => 'sakit',
                default => 'lainnya',
            };
        };
        $counts = ['hadir' => 0, 'cuti' => 0, 'sakit' => 0, 'lainnya' => 0];
        $items = [];
        foreach ($logs as $l) {
            $k = $kind($l);
            $counts[$k]++;
            if ($filter !== 'semua' && $filter !== $k) {
                continue;
            }
            preg_match('/check\s*in:\s*(\d{1,2}:\d{2})/i', (string) $l->keterangan, $in);
            preg_match('/check\s*out:\s*(\d{1,2}:\d{2})/i', (string) $l->keterangan, $out);
            $items[] = [
                'date' => Carbon::parse($l->tanggal)->toDateString(),
                'kind' => $k,
                'status' => (string) $l->status_kehadiran,
                'time_in' => $in[1] ?? null,
                'time_out' => $out[1] ?? null,
                'note' => ($in || $out) ? null : $l->keterangan,
            ];
        }

        $nowMonth = Carbon::now($tz)->startOfMonth();

        return view('dashboard.dashboard-user.dailylog.index', [
            'items' => $items,
            'counts' => $counts,
            'filter' => $filter,
            'month' => $current->format('Y-m'),
            'monthLabel' => $current->locale('id')->translatedFormat('F Y'),
            'prevMonth' => $current->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $current->lt($nowMonth) ? $current->copy()->addMonth()->format('Y-m') : null,
        ]);
    }

        public function getData(Request $request)
{
    $query = DailyLog::with(['karyawan']);

    // Karyawan hanya boleh melihat log miliknya sendiri (karyawan_id dari URL diabaikan).
    if ($request->user()->role === 'user') {
        $query->where('karyawan_id', $request->user()->karyawan_id);
    } elseif ($request->has('karyawan_id') && $request->karyawan_id != '') {
        $query->where('karyawan_id', $request->karyawan_id);
    }

    // Filter by date range
    if ($request->has('start_date') && $request->start_date != '') {
        $query->where('tanggal', '>=', $request->start_date);
    }

    if ($request->has('end_date') && $request->end_date != '') {
        $query->where('tanggal', '<=', $request->end_date);
    }

    // Filter by status kehadiran
    if ($request->has('status_kehadiran') && $request->status_kehadiran != '') {
        $query->where('status_kehadiran', $request->status_kehadiran);
    }

    // Filter by tipe_log
    if ($request->has('tipe_log') && $request->tipe_log != '') {
        $query->where('tipe_log', $request->tipe_log);
    }

    return DataTables::of($query)
        ->addIndexColumn()
        ->addColumn('nama_karyawan', function ($row) {
            return $row->karyawan->nama_lengkap ?? '-';
        })
        ->addColumn('nik_display', function ($row) {
            return $row->karyawan->nik ?? '-';
        })
        ->addColumn('nama_lengkap', function ($row) {
            return $row->karyawan->nama_lengkap ?? '-';
        })
        ->addColumn('tanggal_formatted', function ($row) {
            return Carbon::parse($row->tanggal)->format('d M Y');
        })
        ->addColumn('tipe_log_badge', function ($row) {
            $colors = [
                'attendance' => 'primary',
                'cuti' => 'info',
                'Cuti - Cuti Tahunan' => 'info',
            ];
            $color = $colors[$row->tipe_log] ?? 'secondary';
            return '<span class="badge badge-light-' . $color . '">' . $row->tipe_log . '</span>';
        })
        ->addColumn('status_badge', function ($row) {
            $colors = [
                'Hadir' => 'success',
                'Cuti - Cuti Tahunan' => 'info',
            ];
            $color = $colors[$row->status_kehadiran] ?? 'secondary';
            return '<span class="badge badge-light-' . $color . '">' . $row->status_kehadiran . '</span>';
        })
        ->addColumn('keterangan_display', function ($row) {
            if (!$row->keterangan) {
                return '-';
            }
            
            $keterangan = $row->keterangan;
            
            if (strpos($keterangan, 'Check in:') !== false) {
                return '<span class="text-success"><i class="ki-duotone ki-entrance-right fs-5 me-1"><span class="path1"></span><span class="path2"></span></i>' . $keterangan . '</span>';
            } elseif (strpos($keterangan, 'Check Out:') !== false || strpos($keterangan, 'Check out:') !== false) {
                return '<span class="text-danger"><i class="ki-duotone ki-entrance-left fs-5 me-1"><span class="path1"></span><span class="path2"></span></i>' . $keterangan . '</span>';
            }
            
            return $keterangan;
        })
        ->addColumn('reference_display', function ($row) {
            return $row->reference_id ?? '-';
        })
        ->editColumn('created_at', function ($row) {
            return Carbon::parse($row->created_at)->format('d M Y H:i');
        })
        ->rawColumns(['tipe_log_badge', 'status_badge', 'keterangan_display'])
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
    public function show(DailyLog $dailyLog)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(DailyLog $dailyLog)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, DailyLog $dailyLog)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(DailyLog $dailyLog)
    {
        //
    }
}
