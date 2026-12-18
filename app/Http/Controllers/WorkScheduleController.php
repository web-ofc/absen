<?php

namespace App\Http\Controllers;

use App\Models\WorkSchedule;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Gate;
class WorkScheduleController extends Controller
{

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-workschedules')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }

    public function index()
    {
        return view('dashboard.dashboard-admin.workschedules.index');
    }

    /**
     * Mendapatkan data untuk Yajra Datatables.
     */
    public function getData()
    {
        $workSchedules = WorkSchedule::query();

        return DataTables::of($workSchedules)
            ->addIndexColumn()
            ->addColumn('is_active', function ($schedule) {
                return $schedule->is_active ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-danger">Tidak Aktif</span>';
            })
            ->addColumn('is_shift', function ($schedule) {
                return $schedule->is_shift ? '<span class="badge bg-info">Ya</span>' : '<span class="badge bg-secondary">Tidak</span>';
            })
            ->addColumn('work_days_label', function ($schedule) {
                return e(WorkSchedule::workDaysLabel($schedule->workDayList()));
            })
            ->addColumn('cross_midnight', function ($schedule) {
                return $schedule->cross_midnight ? '<span class="badge bg-dark">Ya</span>' : '<span class="badge bg-secondary">Tidak</span>';
            })
            ->addColumn('action', function ($schedule) {
                return '<div class="btn-group" role="group">'
                     . '<a href="' . route('manage-workschedules.edit', $schedule->id) . '" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>'
                     . '<button type="button" class="btn btn-sm btn-danger" onclick="deleteSchedule(' . $schedule->id . ', \'' . $schedule->name . '\')"><i class="fas fa-trash"></i></button>'
                     . '</div>';
            })
            ->rawColumns(['is_active', 'is_shift', 'cross_midnight', 'action'])
            ->make(true);
    }

    /**
     * Menampilkan form untuk membuat resource baru.
     */
    public function create()
    {
        return view('dashboard.dashboard-admin.workschedules.create');
    }

    /**
     * Menyimpan resource baru di penyimpanan.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:work_schedules,name',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'is_shift' => 'boolean',
            'work_days' => 'required|array|min:1',
            'work_days.*' => 'integer|between:1,7',
            'cross_midnight' => 'boolean',
            'end_time_next_day' => 'required_if:cross_midnight,true|integer|min:0',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ], ['work_days.required' => 'Pilih minimal satu hari kerja.', 'work_days.min' => 'Pilih minimal satu hari kerja.']);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            WorkSchedule::create([
                'name' => $request->name,
                'start_time' => $request->start_time,
                'end_time' => $request->end_time,
                'is_shift' => $request->boolean('is_shift'),
                'work_days' => WorkSchedule::serializeWorkDays($request->input('work_days')),
                'cross_midnight' => $request->boolean('cross_midnight'),
                'end_time_next_day' => $request->cross_midnight ? ($request->end_time_next_day ?? 0) : 0,
                'description' => $request->description,
                'is_active' => $request->boolean('is_active'),
            ]);

            return response()->json(['success' => true, 'message' => 'Jadwal kerja berhasil ditambahkan!']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan saat menyimpan data.'], 500);
        }
    }

    /**
     * Menampilkan resource yang ditentukan.
     */
    public function show(WorkSchedule $workSchedule)
    {
        // Metode ini tidak digunakan dalam kasus ini, tapi tetap didefinisikan.
    }

    /**
     * Menampilkan form untuk mengedit resource yang ditentukan.
     */
   public function edit(WorkSchedule $manage_workschedule)
{
    $workSchedule = $manage_workschedule;
    return view('dashboard.dashboard-admin.workschedules.edit', compact('workSchedule'));
}

/**
 * Memperbarui resource yang ditentukan di penyimpanan.
 */
public function update(Request $request, WorkSchedule $manage_workschedule)
{
    $workSchedule = $manage_workschedule;
    
    // Clean up data sebelum validasi
    $requestData = $request->all();
    
    // Jika cross_midnight tidak dicentang atau end_time_next_day kosong, set null
    if (!$request->has('cross_midnight') || $request->cross_midnight == '0' || empty($request->end_time_next_day)) {
        $requestData['end_time_next_day'] = null;
    }
    
    $validator = Validator::make($requestData, [
        'name' => [
            'required',
            'string',
            'max:255',
            Rule::unique('work_schedules')->ignore($workSchedule->id),
        ],
        'start_time' => 'required|date_format:H:i',
        'end_time' => 'required|date_format:H:i',
        'is_shift' => 'nullable|in:0,1',
        'work_days' => 'required|array|min:1',
        'work_days.*' => 'integer|between:1,7',
        'cross_midnight' => 'nullable|in:0,1',
        'end_time_next_day' => 'nullable|integer|min:0|required_if:cross_midnight,1',
        'description' => 'nullable|string',
        'is_active' => 'nullable|in:0,1',
    ], ['work_days.required' => 'Pilih minimal satu hari kerja.', 'work_days.min' => 'Pilih minimal satu hari kerja.']);

    if ($validator->fails()) {
        return response()->json([
            'success' => false, 
            'message' => $validator->errors()->first(),
            'errors' => $validator->errors()
        ], 422);
    }

    try {
        // Pastikan format waktu konsisten
        $startTime = date('H:i:s', strtotime($request->start_time));
        $endTime = date('H:i:s', strtotime($request->end_time));
        
        // Convert checkbox values
        $isShift = $request->has('is_shift') && $request->is_shift == '1' ? 1 : 0;
        $crossMidnight = $request->has('cross_midnight') && $request->cross_midnight == '1' ? 1 : 0;
        $isActive = $request->has('is_active') && $request->is_active == '1' ? 1 : 0;
        
        // Handle end_time_next_day
        $endTimeNextDay = 0;
        if ($crossMidnight && !empty($request->end_time_next_day)) {
            $endTimeNextDay = (int) $request->end_time_next_day;
        }
        
        $workSchedule->update([
            'name' => $request->name,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'is_shift' => $isShift,
            'work_days' => WorkSchedule::serializeWorkDays($request->input('work_days')),
            'cross_midnight' => $crossMidnight,
            'end_time_next_day' => $endTimeNextDay,
            'description' => $request->description,
            'is_active' => $isActive,
        ]);

        return response()->json([
            'success' => true, 
            'message' => 'Jadwal kerja berhasil diperbarui!'
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false, 
            'message' => 'Terjadi kesalahan saat memperbarui data: ' . $e->getMessage()
        ], 500);
    }
}

    /**
     * Menghapus resource yang ditentukan dari penyimpanan.
     */
    public function destroy(WorkSchedule $manage_workschedule)
    {
        try {
            $manage_workschedule->delete();
            return response()->json(['success' => true, 'message' => 'Jadwal kerja berhasil dihapus!']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan saat menghapus jadwal kerja.'], 500);
        }
    }
}
