<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\PeriodeCuti;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Yajra\DataTables\Facades\DataTables;


class PeriodeCutiController extends Controller
{
    

     public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-periodecutis')) {
                abort(403, 'Unauthorized action.');
            }
            return $next($request);
        });
    }
    public function index()
    {
        return view('dashboard.dashboard-admin.periode-cuti.index');
    }

    /**
     * Generate periode tahun berikutnya berdasarkan record terakhir
     */
    private function generateNextPeriode()
    {
        $lastPeriode = PeriodeCuti::orderBy('id', 'desc')->first();
        
        if (!$lastPeriode) {
            // Jika belum ada data, mulai dari tahun sekarang
            $currentYear = Carbon::now()->year;
            return $currentYear . ' - ' . ($currentYear + 1);
        }

        // Parse periode terakhir
        $periodeParts = explode(' - ', $lastPeriode->periode_tahun);
        
        if (count($periodeParts) == 2) {
            $lastEndYear = (int) trim($periodeParts[1]);
            $nextStartYear = $lastEndYear;
            $nextEndYear = $lastEndYear + 1;
            
            return $nextStartYear . ' - ' . $nextEndYear;
        }
        
        // Fallback jika format tidak sesuai
        $currentYear = Carbon::now()->year;
        return $currentYear . ' - ' . ($currentYear + 1);
    }

    /**
     * Generate tanggal expired otomatis berdasarkan periode terakhir
     */
    private function generateNextExpiredDates()
    {
        $lastPeriode = PeriodeCuti::orderBy('id', 'desc')->first();
        
        if (!$lastPeriode) {
            // Jika belum ada data, mulai dari tahun sekarang
            $currentYear = Carbon::now()->year;
            return [
                'start' => Carbon::create($currentYear, 1, 1)->format('Y-m-d'),
                'end' => Carbon::create($currentYear, 12, 31)->format('Y-m-d')
            ];
        }

        // Ambil tanggal dari periode terakhir dan tambahkan 1 tahun
        $lastStart = Carbon::parse($lastPeriode->expired_cuti_start);
        $lastEnd = Carbon::parse($lastPeriode->expired_cuti_end);
        
        return [
            'start' => $lastStart->addYear()->format('Y-m-d'),
            'end' => $lastEnd->addYear()->format('Y-m-d')
        ];
    }

    /**
     * Get next periode data for form initialization
     */
    public function getNextPeriode()
    {
        try {
            $nextPeriode = $this->generateNextPeriode();
            $nextDates = $this->generateNextExpiredDates();
            
            return response()->json([
                'success' => true,
                'data' => [
                    'periode_tahun' => $nextPeriode,
                    'expired_cuti_start' => $nextDates['start'],
                    'expired_cuti_end' => $nextDates['end']
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Error getting next periode: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data periode berikutnya'
            ], 500);
        }
    }

    public function getData(Request $request)
    {
        try {
            if ($request->ajax()) {
                $data = PeriodeCuti::query()
                    ->orderBy('id', 'desc')
                    ->select('periode_cutis.*');

                return DataTables::of($data)
                    ->addIndexColumn()
                    ->addColumn('periode_tahun_badge', function($row) {
                        return '<span class="badge badge-lg badge-light-primary fw-bold">'.$row->periode_tahun.'</span>';
                    })
                    ->addColumn('expired_range', function($row) {
                        $start = $row->expired_cuti_start ? Carbon::parse($row->expired_cuti_start)->format('d M Y') : '-';
                        $end = $row->expired_cuti_end ? Carbon::parse($row->expired_cuti_end)->format('d M Y') : '-';
                        
                        return '
                            <div class="d-flex flex-column">
                                <span class="text-gray-800 fw-semibold">'.$start.'</span>
                                <span class="text-muted fs-7">s/d</span>
                                <span class="text-gray-800 fw-semibold">'.$end.'</span>
                            </div>
                        ';
                    })
                    ->addColumn('status', function($row) {
                        $now = Carbon::now();
                        $start = Carbon::parse($row->expired_cuti_start);
                        $end = Carbon::parse($row->expired_cuti_end);
                        
                        if ($now->lt($start)) {
                            return '<span class="badge badge-light-info">Belum Aktif</span>';
                        } elseif ($now->between($start, $end)) {
                            return '<span class="badge badge-light-success">Aktif</span>';
                        } else {
                            return '<span class="badge badge-light-danger">Kadaluarsa</span>';
                        }
                    })
                    ->addColumn('action', function ($row) {
                        return '
                            <div class="d-flex justify-content-end gap-2">
                                <button class="btn btn-sm btn-icon btn-light-warning editBtn" data-id="'.$row->id.'" title="Edit">
                                    <i class="ki-duotone ki-pencil fs-2">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </button>
                                <button class="btn btn-sm btn-icon btn-light-danger deleteBtn" data-id="'.$row->id.'" title="Hapus">
                                    <i class="ki-duotone ki-trash fs-2">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                        <span class="path3"></span>
                                        <span class="path4"></span>
                                        <span class="path5"></span>
                                    </i>
                                </button>
                            </div>
                        ';
                    })
                    ->rawColumns(['periode_tahun_badge', 'expired_range', 'status', 'action'])
                    ->make(true);
            }

            return abort(404);
            
        } catch (\Exception $e) {
            Log::error('DataTables Error: ' . $e->getMessage());
            return response()->json([
                'error' => 'Terjadi kesalahan saat memuat data',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            // Validasi format periode tahun harus YYYY - YYYY
            $validated = $request->validate([
                'periode_tahun' => [
                    'required',
                    'string',
                    'regex:/^\d{4}\s*-\s*\d{4}$/',
                    'unique:periode_cutis,periode_tahun'
                ],
                'expired_cuti_start' => 'required|date',
                'expired_cuti_end' => 'required|date|after_or_equal:expired_cuti_start',
            ], [
                'periode_tahun.required' => 'Periode tahun harus diisi',
                'periode_tahun.regex' => 'Format periode harus YYYY - YYYY (contoh: 2024 - 2025)',
                'periode_tahun.unique' => 'Periode tahun sudah ada',
                'expired_cuti_start.required' => 'Tanggal mulai harus diisi',
                'expired_cuti_start.date' => 'Format tanggal mulai tidak valid',
                'expired_cuti_end.required' => 'Tanggal selesai harus diisi',
                'expired_cuti_end.date' => 'Format tanggal selesai tidak valid',
                'expired_cuti_end.after_or_equal' => 'Tanggal selesai harus setelah atau sama dengan tanggal mulai',
            ]);

            // Validasi urutan periode
            $lastPeriode = PeriodeCuti::orderBy('id', 'desc')->first();
            if ($lastPeriode) {
                $expectedPeriode = $this->generateNextPeriode();
                $inputPeriode = trim($validated['periode_tahun']);
                
                if ($inputPeriode !== $expectedPeriode) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Periode tahun harus berurutan',
                        'errors' => [
                            'periode_tahun' => ["Periode berikutnya harus: {$expectedPeriode}"]
                        ]
                    ], 422);
                }
            }

            DB::beginTransaction();
            
            PeriodeCuti::create($validated);
            
            DB::commit();

            return response()->json([
                'success' => true, 
                'message' => 'Periode cuti berhasil ditambahkan'
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating periode cuti: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage()
            ], 500);
        }
    }

    public function edit($id)
    {
        try {
            $data = PeriodeCuti::findOrFail($id);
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
            $periodeCuti = PeriodeCuti::findOrFail($id);

            $validated = $request->validate([
                'periode_tahun' => [
                    'required',
                    'string',
                    'regex:/^\d{4}\s*-\s*\d{4}$/',
                    'unique:periode_cutis,periode_tahun,'.$id
                ],
                'expired_cuti_start' => 'required|date',
                'expired_cuti_end' => 'required|date|after_or_equal:expired_cuti_start',
            ], [
                'periode_tahun.required' => 'Periode tahun harus diisi',
                'periode_tahun.regex' => 'Format periode harus YYYY - YYYY (contoh: 2024 - 2025)',
                'periode_tahun.unique' => 'Periode tahun sudah ada',
                'expired_cuti_start.required' => 'Tanggal mulai harus diisi',
                'expired_cuti_start.date' => 'Format tanggal mulai tidak valid',
                'expired_cuti_end.required' => 'Tanggal selesai harus diisi',
                'expired_cuti_end.date' => 'Format tanggal selesai tidak valid',
                'expired_cuti_end.after_or_equal' => 'Tanggal selesai harus setelah atau sama dengan tanggal mulai',
            ]);

            DB::beginTransaction();
            
            $periodeCuti->update($validated);
            
            DB::commit();

            return response()->json([
                'success' => true, 
                'message' => 'Periode cuti berhasil diperbarui'
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating periode cuti: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui data: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            DB::beginTransaction();
            
            $periodeCuti = PeriodeCuti::findOrFail($id);
            
            // Cek apakah ini record terakhir
            $lastPeriode = PeriodeCuti::orderBy('id', 'desc')->first();
            if ($periodeCuti->id !== $lastPeriode->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya periode terakhir yang dapat dihapus untuk menjaga urutan data'
                ], 422);
            }
            
            $periodeCuti->delete();
            
            DB::commit();

            return response()->json([
                'success' => true, 
                'message' => 'Periode cuti berhasil dihapus'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting periode cuti: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghapus data'
            ], 500);
        }
    }
}
