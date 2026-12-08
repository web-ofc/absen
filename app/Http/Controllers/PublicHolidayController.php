<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Company;

use Illuminate\Http\Request;
use App\Models\PublicHoliday;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Validation\Rule; // Tambahkan ini
use Illuminate\Support\Facades\Validator; // Tambahkan ini

class PublicHolidayController extends Controller
{
    
     public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-public-holiday')) {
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
        return view('dashboard.dashboard-admin.public-holiday.index');
    }

    /**
     * Get data for FullCalendar
     */
      public function getData(Request $request)
    {
        $holidays = PublicHoliday::where('is_active', true)
            ->orderBy('date', 'asc')
            ->get();

        // Array warna Metronic
        $colors = [
            ['bg' => '#F1416C', 'border' => '#F1416C', 'text' => '#ffffff'], // Danger/Red
            ['bg' => '#009EF7', 'border' => '#009EF7', 'text' => '#ffffff'], // Primary/Blue
            ['bg' => '#50CD89', 'border' => '#50CD89', 'text' => '#ffffff'], // Success/Green
            ['bg' => '#FFC700', 'border' => '#FFC700', 'text' => '#ffffff'], // Warning/Yellow
            ['bg' => '#7239EA', 'border' => '#7239EA', 'text' => '#ffffff'], // Purple
            ['bg' => '#FF6384', 'border' => '#FF6384', 'text' => '#ffffff'], // Pink/Coral
            ['bg' => '#00A3FF', 'border' => '#00A3FF', 'text' => '#ffffff'], // Info/Light Blue
            ['bg' => '#181C32', 'border' => '#181C32', 'text' => '#ffffff'], // Dark
            ['bg' => '#36A2EB', 'border' => '#36A2EB', 'text' => '#ffffff'], // Sky Blue
            ['bg' => '#FF9F40', 'border' => '#FF9F40', 'text' => '#ffffff'], // Orange
        ];

        $events = $holidays->map(function ($holiday, $index) use ($colors) {
            // Ambil warna berdasarkan index, jika lebih dari array colors maka loop kembali
            $colorIndex = $index % count($colors);
            $color = $colors[$colorIndex];

            return [
                'id' => (string) $holiday->id,
                'title' => $holiday->holiday_name,
                'start' => $holiday->date,
                'allDay' => true,
                'backgroundColor' => $color['bg'],
                'borderColor' => $color['border'],
                'textColor' => $color['text'],
                'description' => $holiday->holiday_name,
            ];
        });

        return response()->json($events);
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
        $validator = Validator::make($request->all(), [
            'date' => 'required|date|unique:public_holidays,date',
            'holiday_name' => 'required|string|max:150',
            'is_active' => 'nullable|boolean',
        ], [
            'date.required' => 'Tanggal harus diisi',
            'date.date' => 'Format tanggal tidak valid',
            'date.unique' => 'Tanggal sudah terdaftar sebagai hari libur',
            'holiday_name.required' => 'Nama hari libur harus diisi',
            'holiday_name.max' => 'Nama hari libur maksimal 150 karakter',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $publicHoliday = PublicHoliday::create([
                'date' => $request->date,
                'holiday_name' => $request->holiday_name,
                'is_active' => $request->has('is_active') ? $request->is_active : true,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Data hari libur berhasil ditambahkan',
                'data' => $publicHoliday
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menambahkan data hari libur',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $publicHoliday = PublicHoliday::findOrFail($id);
            
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $publicHoliday->id,
                    'holiday_name' => $publicHoliday->holiday_name,
                    'date' => $publicHoliday->date,
                    'date_formatted' => Carbon::parse($publicHoliday->date)->format('d F Y'),
                    'is_active' => $publicHoliday->is_active,
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak ditemukan',
            ], 404);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'date' => [
                'required',
                'date',
                Rule::unique('public_holidays', 'date')->ignore($id)
            ],
            'holiday_name' => 'required|string|max:150',
            'is_active' => 'nullable|boolean',
        ], [
            'date.required' => 'Tanggal harus diisi',
            'date.date' => 'Format tanggal tidak valid',
            'date.unique' => 'Tanggal sudah terdaftar sebagai hari libur',
            'holiday_name.required' => 'Nama hari libur harus diisi',
            'holiday_name.max' => 'Nama hari libur maksimal 150 karakter',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $publicHoliday = PublicHoliday::findOrFail($id);
            
            $publicHoliday->update([
                'date' => $request->date,
                'holiday_name' => $request->holiday_name,
                'is_active' => $request->has('is_active') ? $request->is_active : $publicHoliday->is_active,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Data hari libur berhasil diupdate',
                'data' => $publicHoliday
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengupdate data hari libur',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $publicHoliday = PublicHoliday::findOrFail($id);
            $publicHoliday->delete();

            return response()->json([
                'success' => true,
                'message' => 'Data hari libur berhasil dihapus'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus data hari libur',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
