<?php

namespace App\Http\Controllers;

use App\Models\ScheduleOverride;
use App\Models\WorkSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class ScheduleOverrideController extends Controller
{
     public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-scheduleoverrides')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }

   public function index()
    {
        $workSchedules = WorkSchedule::where('is_active', true)->orderBy('name')->get();
        return view('dashboard.dashboard-admin.schedule-override.index', compact('workSchedules'));
    }

    public function getData(Request $request)
    {
        if ($request->ajax()) {
            $data = ScheduleOverride::with('workSchedule')->select('schedule_overrides.*');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('work_schedule_name', function($row) {
                    return $row->workSchedule ? $row->workSchedule->name : '-';
                })
                ->addColumn('start_date_formatted', function($row) {
                    return \Carbon\Carbon::parse($row->start_date)->format('d M Y');
                })
                ->addColumn('end_date_formatted', function($row) {
                    return \Carbon\Carbon::parse($row->end_date)->format('d M Y');
                })
                ->addColumn('override_start_time_formatted', function($row) {
                    return \Carbon\Carbon::parse($row->override_start_time)->format('H:i');
                })
                ->addColumn('override_end_time_formatted', function($row) {
                    return $row->override_end_time
                        ? \Carbon\Carbon::parse($row->override_end_time)->format('H:i')
                        : '-';
                })
                ->addColumn('is_active_badge', function($row) {
                    $now = \Carbon\Carbon::now()->format('Y-m-d');
                    $isActive = $now >= $row->start_date && $now <= $row->end_date;

                    if ($isActive) {
                        return '<span class="badge badge-light-success">Aktif</span>';
                    } elseif ($now < $row->start_date) {
                        return '<span class="badge badge-light-primary">Akan Datang</span>';
                    } else {
                        return '<span class="badge badge-light-secondary">Selesai</span>';
                    }
                })
                ->addColumn('action', function($row) {
                    return '
                        <button type="button" class="btn btn-icon btn-bg-light btn-active-color-primary btn-sm me-1 btn-edit" data-id="'.$row->id.'">
                            <i class="ki-duotone ki-pencil fs-2">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                        </button>
                        <button type="button" class="btn btn-icon btn-bg-light btn-active-color-danger btn-sm btn-delete" data-id="'.$row->id.'">
                            <i class="ki-duotone ki-trash fs-2">
                                <span class="path1"></span>
                                <span class="path2"></span>
                                <span class="path3"></span>
                                <span class="path4"></span>
                                <span class="path5"></span>
                            </i>
                        </button>
                    ';
                })
                ->rawColumns(['is_active_badge', 'action'])
                ->make(true);
        }
    }

    public function store(Request $request)
    {
        // "all" = pasang override yang sama ke setiap jadwal kerja (semua karyawan).
        $forAll = $request->work_schedule_id === 'all';
        $validator = Validator::make($request->all(), [
            'work_schedule_id'    => $forAll ? 'required' : 'required|exists:work_schedules,id',
            'start_date'          => 'required|date',
            'end_date'            => 'required|date|after_or_equal:start_date',
            'override_start_time' => 'required',
            'override_end_time'   => 'nullable',
            'reason'              => 'nullable|string|max:255',
        ], [
            'work_schedule_id.required'    => 'Jadwal kerja wajib dipilih',
            'work_schedule_id.exists'      => 'Jadwal kerja tidak ditemukan',
            'start_date.required'          => 'Tanggal mulai wajib diisi',
            'end_date.required'            => 'Tanggal selesai wajib diisi',
            'end_date.after_or_equal'      => 'Tanggal selesai harus sama atau setelah tanggal mulai',
            'override_start_time.required' => 'Jam masuk pengganti wajib diisi',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        try {
            $scheduleIds = $forAll
                ? WorkSchedule::pluck('id')->all()
                : [(int) $request->work_schedule_id];

            DB::transaction(function () use ($scheduleIds, $request) {
                foreach ($scheduleIds as $scheduleId) {
                    ScheduleOverride::create([
                        'work_schedule_id'    => $scheduleId,
                        'start_date'          => $request->start_date,
                        'end_date'            => $request->end_date,
                        'override_start_time' => $request->override_start_time,
                        'override_end_time'   => $request->override_end_time ?: null,
                        'reason'              => $request->reason,
                    ]);
                }
            });

            $message = $forAll
                ? 'Override berhasil disimpan untuk ' . count($scheduleIds) . ' jadwal kerja'
                : 'Override berhasil disimpan';

            return response()->json(['success' => true, 'message' => $message]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()], 500);
        }
    }

    public function edit($id)
    {
        try {
            $data = ScheduleOverride::with('workSchedule')->findOrFail($id);
            return response()->json(['success' => true, 'data' => $data]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan'], 404);
        }
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'work_schedule_id'    => 'required|exists:work_schedules,id',
            'start_date'          => 'required|date',
            'end_date'            => 'required|date|after_or_equal:start_date',
            'override_start_time' => 'required',
            'override_end_time'   => 'nullable',
            'reason'              => 'nullable|string|max:255',
        ], [
            'work_schedule_id.required'    => 'Jadwal kerja wajib dipilih',
            'work_schedule_id.exists'      => 'Jadwal kerja tidak ditemukan',
            'start_date.required'          => 'Tanggal mulai wajib diisi',
            'end_date.required'            => 'Tanggal selesai wajib diisi',
            'end_date.after_or_equal'      => 'Tanggal selesai harus sama atau setelah tanggal mulai',
            'override_start_time.required' => 'Jam masuk pengganti wajib diisi',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        try {
            $override = ScheduleOverride::findOrFail($id);
            $override->update([
                'work_schedule_id'    => $request->work_schedule_id,
                'start_date'          => $request->start_date,
                'end_date'            => $request->end_date,
                'override_start_time' => $request->override_start_time,
                'override_end_time'   => $request->override_end_time ?: null,
                'reason'              => $request->reason,
            ]);

            return response()->json(['success' => true, 'message' => 'Override berhasil diupdate']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()], 500);
        }
    }

    public function destroy($id)
    {
        try {
            ScheduleOverride::findOrFail($id)->delete();
            return response()->json(['success' => true, 'message' => 'Override berhasil dihapus']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()], 500);
        }
    }
}
