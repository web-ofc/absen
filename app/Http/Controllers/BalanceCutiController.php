<?php

namespace App\Http\Controllers;

use App\Models\BalanceCuti;
use App\Services\PeriodeCutiService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\Karyawan;
use App\Models\PeriodeCuti;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;


class BalanceCutiController extends Controller
{

    public function __construct(
        private readonly PeriodeCutiService $periodeCutiService,
        private readonly \App\Services\CutiMinusToUnpaidService $unpaidService
    )
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-balancecuti')) {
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
        $this->periodeCutiService->ensurePeriodsExist();
        $periodes = PeriodeCuti::orderByRaw("CAST(SUBSTRING_INDEX(periode_tahun, ' - ', 1) AS UNSIGNED) DESC")->get();
        $currentPeriode = $this->periodeCutiService->getActivePeriod();

        return view('dashboard.dashboard-admin.balance-cuti.index', compact('periodes', 'currentPeriode'));
    }

    /**
     * Get data for DataTables
     */
    public function getData(Request $request)
    {
        if ($request->ajax()) {
            $data = BalanceCuti::with(['karyawan', 'periodeCuti'])
                ->select('balance_cutis.*')
                ->orderBy('created_at', 'desc');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('karyawan_nama', function ($row) {
                    return $row->karyawan ? $row->karyawan->nama_lengkap : '-';
                })
                ->addColumn('periode', function ($row) {
                    return $row->periodeCuti ? $row->periodeCuti->periode_tahun : '-';
                })
                ->addColumn('balance_amount', function ($row) {
                    // Format: hilangkan .0 kalau bulat, tapi tetap tampilkan .5
                    $formatted = number_format($row->balance_amount, 1);
                    return rtrim(rtrim($formatted, '0'), '.');
                })
                ->addColumn('created_at_formatted', function ($row) {
                    return $row->created_at ? $row->created_at->format('d M Y H:i') : '-';
                })
                ->addColumn('action', function ($row) {
                    $editBtn = '<button type="button" class="btn btn-sm btn-icon btn-light btn-active-light-primary me-2" 
                                data-id="' . $row->id . '" 
                                onclick="editBalance(' . $row->id . ')" 
                                data-bs-toggle="tooltip" 
                                title="Edit">
                                <i class="ki-duotone ki-pencil fs-3">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                            </button>';

                    $deleteBtn = '<button type="button" class="btn btn-sm btn-icon btn-light btn-active-light-danger" 
                                data-id="' . $row->id . '" 
                                onclick="deleteBalance(' . $row->id . ')" 
                                data-bs-toggle="tooltip" 
                                title="Delete">
                                <i class="ki-duotone ki-trash fs-3">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                    <span class="path3"></span>
                                    <span class="path4"></span>
                                    <span class="path5"></span>
                                </i>
                            </button>';

                    return $editBtn . $deleteBtn;
                })
                ->rawColumns(['action'])
                ->make(true);
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Tidak perlu karena pakai modal
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'karyawan_id' => 'required|exists:karyawans,id',
                'periodecuti_id' => 'required|exists:periode_cutis,id',
                'balance_amount' => 'required|numeric',
                'keterangan' => 'nullable|string|max:255'
            ], [
                'karyawan_id.required' => 'Karyawan harus dipilih',
                'karyawan_id.exists' => 'Karyawan tidak ditemukan',
                'periodecuti_id.required' => 'Periode cuti harus dipilih',
                'periodecuti_id.exists' => 'Periode cuti tidak ditemukan',
                'balance_amount.required' => 'Jumlah balance harus diisi',
                'balance_amount.numeric' => 'Jumlah balance harus berupa angka',
                'keterangan.max' => 'Keterangan maksimal 255 karakter'
            ]);

            if ($warn = $this->overBaseWarning($validated, null, $request->boolean('confirm'))) {
                return response()->json(['success' => false, 'needs_confirm' => true, 'message' => $warn], 409);
            }

            $balanceCuti = BalanceCuti::create($validated);

            return response()->json([
                'success' => true,
                'message' => 'Balance cuti berhasil ditambahkan',
                'data' => $balanceCuti
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $balanceCuti = BalanceCuti::with(['karyawan', 'periodeCuti'])->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $balanceCuti->id,
                    'karyawan_id' => $balanceCuti->karyawan_id,
                    'karyawan_nama' => $balanceCuti->karyawan ? $balanceCuti->karyawan->nama_lengkap . ' (' . $balanceCuti->karyawan->nik . ')' : '-',
                    'periodecuti_id' => $balanceCuti->periodecuti_id,
                    'periode_text' => $balanceCuti->periodeCuti ? $balanceCuti->periodeCuti->periode_tahun : '-',
                    'balance_amount' => $balanceCuti->balance_amount,
                    'keterangan' => $balanceCuti->keterangan
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak ditemukan'
            ], 404);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        // Tidak perlu karena pakai modal
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        try {
            $balanceCuti = BalanceCuti::findOrFail($id);

            $validated = $request->validate([
                'karyawan_id' => 'required|exists:karyawans,id',
                'periodecuti_id' => 'required|exists:periode_cutis,id',
                'balance_amount' => 'required|numeric',
                'keterangan' => 'nullable|string|max:255'
            ], [
                'karyawan_id.required' => 'Karyawan harus dipilih',
                'karyawan_id.exists' => 'Karyawan tidak ditemukan',
                'periodecuti_id.required' => 'Periode cuti harus dipilih',
                'periodecuti_id.exists' => 'Periode cuti tidak ditemukan',
                'balance_amount.required' => 'Jumlah balance harus diisi',
                'balance_amount.numeric' => 'Jumlah balance harus berupa angka',
                'keterangan.max' => 'Keterangan maksimal 255 karakter'
            ]);

            if ($warn = $this->overBaseWarning($validated, $balanceCuti, $request->boolean('confirm'))) {
                return response()->json(['success' => false, 'needs_confirm' => true, 'message' => $warn], 409);
            }

            $balanceCuti->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Balance cuti berhasil diupdate',
                'data' => $balanceCuti
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $balanceCuti = BalanceCuti::findOrFail($id);
            $balanceCuti->delete();

            return response()->json([
                'success' => true,
                'message' => 'Balance cuti berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get list karyawan untuk select2
     */
    public function getKaryawanList(Request $request)
    {
        $search = $request->get('q');
        
        $karyawans = Karyawan::select('id', 'nama_lengkap', 'nik')
            ->where('status_resign', false)
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('nama_lengkap', 'like', "%{$search}%")
                      ->orWhere('nik', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama_lengkap', 'asc')
            ->limit(10)
            ->get();

        $results = $karyawans->map(function ($karyawan) {
            return [
                'id' => $karyawan->id,
                'text' => $karyawan->nama_lengkap . ' (' . $karyawan->nik . ')'
            ];
        });

        return response()->json([
            'results' => $results,
            'pagination' => ['more' => false]
        ]);
    }

    /**
     * Get list periode cuti untuk select2
     */
    public function getPeriodeCutiList(Request $request)
    {
        $search = $request->get('q');
        
        $periodes = PeriodeCuti::select('id', 'periode_tahun')
            ->when($search, function ($query, $search) {
                return $query->where('periode_tahun', 'like', "%{$search}%");
            })
            ->orderBy('periode_tahun', 'desc')
            ->limit(10)
            ->get();

        $results = $periodes->map(function ($periode) {
            return [
                'id' => $periode->id,
                'text' => $periode->periode_tahun
            ];
        });

        return response()->json([
            'results' => $results,
            'pagination' => ['more' => false]
        ]);
    }

    /**
     * Ambil daftar karyawan yang saldo cutinya minus (< 0) pada periode tertentu
     * untuk fitur HR Auto-Balance (satuan maupun massal).
     */
    public function getMinusList(Request $request)
    {
        try {
            $this->periodeCutiService->ensurePeriodsExist();

            $periodeId = $request->get('periode_cuti_id');
            $periode = $periodeId
                ? PeriodeCuti::find($periodeId)
                : $this->periodeCutiService->getActivePeriod();

            if (!$periode) {
                return response()->json([
                    'success' => true,
                    'periode' => null,
                    'count' => 0,
                    'total_hari_adjustment' => 0,
                    'data' => [],
                ]);
            }

            $rows = DB::table('saldo_cutis_view as scv')
                ->join('karyawans as k', 'k.id', '=', 'scv.karyawan_id')
                ->where('scv.periode_cuti_id', $periode->id)
                ->where('scv.sisa_cuti', '<', 0)
                ->orderBy('scv.sisa_cuti', 'asc')
                ->orderBy('k.nama_lengkap', 'asc')
                ->get([
                    'scv.karyawan_id',
                    'k.nik',
                    'k.nama_lengkap',
                    'scv.periode_cuti_id',
                    'scv.periode_tahun',
                    'scv.jatah_berjalan',
                    'scv.additional_cuti',
                    'scv.cuti_terpakai',
                    'scv.balance_cuti',
                    'scv.sisa_cuti',
                    'scv.status_periode',
                ]);

            // Hitung total hari cuti PENDING pada periode yang sama per karyawan
            // agar HR sadar sebelum menyeimbangkan saldo minus
            $karyawanIds = $rows->pluck('karyawan_id')->all();
            $pendingMap = [];
            if (!empty($karyawanIds)) {
                $pendingRows = DB::table('pengajuan_cutis as p')
                    ->join('cutis as c', 'c.id', '=', 'p.cuti_id')
                    ->whereIn('p.karyawan_id', $karyawanIds)
                    ->where('p.periodecuti_id', $periode->id)
                    ->where('p.status', 'pending')
                    ->where('c.status_saldo', 1)
                    ->groupBy('p.karyawan_id')
                    ->selectRaw("
                        p.karyawan_id,
                        SUM(
                            CASE
                                WHEN c.is_half_day = 1 THEN (DATEDIFF(p.end_date, p.start_date) + 1) * 0.5
                                ELSE (DATEDIFF(p.end_date, p.start_date) + 1) * 1.0
                            END
                        ) AS pending_hari
                    ")
                    ->get();

                foreach ($pendingRows as $pr) {
                    $pendingMap[(int) $pr->karyawan_id] = (float) $pr->pending_hari;
                }
            }

            $periodeIdInt = (int) $periode->id;
            $data = $rows->map(function ($row) use ($pendingMap, $periodeIdInt) {
                $sisa = (float) $row->sisa_cuti;
                $kid = (int) $row->karyawan_id;
                $plan = $this->unpaidService->plan($kid, $periodeIdInt, abs($sisa));
                return [
                    'karyawan_id' => $kid,
                    'nik' => $row->nik ?? '-',
                    'nama_lengkap' => $row->nama_lengkap ?? '-',
                    'periode_cuti_id' => (int) $row->periode_cuti_id,
                    'periode_tahun' => $row->periode_tahun,
                    'jatah_berjalan' => (float) $row->jatah_berjalan,
                    'additional_cuti' => (float) ($row->additional_cuti ?? 0),
                    'cuti_terpakai' => (float) $row->cuti_terpakai,
                    'balance_cuti' => (float) $row->balance_cuti,
                    'sisa_cuti' => $sisa,
                    'adjustment_needed' => round(abs($sisa), 2),
                    'unpaid_days' => $plan['converted'],
                    'unpaid_changes' => array_map(fn ($c) => [
                        'kategori' => $c['kategori'],
                        'unpaid_from' => $c['unpaid_from'],
                        'unpaid_to' => $c['unpaid_to'],
                        'split_half_date' => $c['split_half_date'],
                        'days' => $c['unpaid_days'],
                    ], $plan['changes']),
                    'pending_hari' => $pendingMap[$kid] ?? 0.0,
                    'status_periode' => $row->status_periode,
                ];
            })->values();

            $totalAdjustment = round((float) $data->sum('adjustment_needed'), 2);
            $defaultKeterangan = 'Potong gaji cuti minus - ' . Carbon::now('Asia/Jakarta')->translatedFormat('F Y');

            return response()->json([
                'success' => true,
                'periode' => [
                    'id' => $periode->id,
                    'periode_tahun' => $periode->periode_tahun,
                ],
                'count' => $data->count(),
                'total_hari_adjustment' => $totalAdjustment,
                'default_keterangan' => $defaultKeterangan,
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat daftar karyawan minus: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Proses balance cuti minus menjadi 0 secara satuan maupun massal (bulk)
     * setelah HR memproses pemotongan gaji.
     */
    public function bulkBalanceMinus(Request $request)
    {
        try {
            $validated = $request->validate([
                'periode_cuti_id' => 'required|exists:periode_cutis,id',
                'karyawan_ids' => 'nullable|array',
                'karyawan_ids.*' => 'integer|exists:karyawans,id',
                'keterangan' => 'nullable|string|max:255',
            ], [
                'periode_cuti_id.required' => 'Periode cuti harus dipilih.',
                'periode_cuti_id.exists' => 'Periode cuti tidak ditemukan.',
                'keterangan.required' => 'Keterangan penyesuaian harus diisi.',
                'keterangan.max' => 'Keterangan maksimal 255 karakter.',
            ]);

            $periodeId = (int) $validated['periode_cuti_id'];
            $karyawanIds = $validated['karyawan_ids'] ?? null;
            $keterangan = trim((string) ($validated['keterangan'] ?? ''));

            // Saldo minus diselesaikan dengan mengubah cuti yang memotong saldo (paling akhir dulu)
            // menjadi Unpaid Leave secukupnya, bukan menambah Balance HR.
            $minusMap = $this->unpaidService->minusMap($periodeId, is_array($karyawanIds) && $karyawanIds ? $karyawanIds : null);
            $processedCount = 0;
            $totalDaysAdjusted = 0.0;
            $skipped = [];
            foreach ($minusMap as $karyawanId => $minus) {
                $plan = $this->unpaidService->apply((int) $karyawanId, $periodeId, (float) $minus, auth()->id(), true, $keterangan ?: null);
                if ($plan['converted'] > 0) {
                    $processedCount++;
                    $totalDaysAdjusted = round($totalDaysAdjusted + $plan['converted'], 2);
                }
                if ($plan['converted'] < $plan['target']) {
                    $skipped[] = (int) $karyawanId;
                }
            }
            $result = [
                'processed_count' => $processedCount,
                'total_days_adjusted' => $totalDaysAdjusted,
                'not_enough_leave' => $skipped,
            ];

            if ($result['processed_count'] === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada karyawan dengan saldo minus pada pilihan tersebut (kemungkinan sudah diseimbangkan).'
                ], 422);
            }

            $totalFmt = rtrim(rtrim(number_format($result['total_days_adjusted'], 1, '.', ''), '0'), '.');

            return response()->json([
                'success' => true,
                'message' => "Cuti {$result['processed_count']} karyawan diubah jadi Unpaid Leave (total {$totalFmt} hari). Saldo kembali 0 dan karyawan mendapat notifikasi."
                    . ($result['not_enough_leave'] ? ' Sebagian karyawan tidak punya cuti disetujui yang cukup untuk diubah, cek ulang di daftar.' : ''),
                'data' => $result,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses balance cuti: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Peringatan bila Balance HR positif membuat hak cuti (jatah berjalan + additional + balance)
     * melebihi jatah tahunan + additional. Saldo minus sebaiknya lewat "Cuti Minus → Unpaid Leave".
     */
    private function overBaseWarning(array $data, ?BalanceCuti $existing, bool $confirmed): ?string
    {
        $amount = (float) $data['balance_amount'];
        if ($confirmed || $amount <= 0) {
            return null;
        }
        $row = DB::table('saldo_cutis_view')
            ->where('karyawan_id', $data['karyawan_id'])
            ->where('periode_cuti_id', $data['periodecuti_id'])
            ->first();
        if (!$row) {
            return null;
        }
        $otherBalance = (float) $row->balance_cuti;
        if ($existing && (int) $existing->karyawan_id === (int) $data['karyawan_id']
            && (int) $existing->periodecuti_id === (int) $data['periodecuti_id']) {
            $otherBalance -= (float) $existing->balance_amount;
        }
        $additional = (float) ($row->additional_cuti ?? 0);
        $hak = (float) $row->jatah_berjalan + $additional + $otherBalance + $amount;
        $base = (float) $row->jatah_tahunan + $additional;
        if ($hak <= $base + 0.001) {
            return null;
        }
        $fmt = fn ($v) => rtrim(rtrim(number_format($v, 1, ',', ''), '0'), ',');

        return "Dengan balance ini, hak cuti periode {$row->periode_tahun} jadi {$fmt($hak)} hari, melebihi jatah tahunan {$fmt($base)} hari. "
            . 'Untuk saldo minus, gunakan tombol "Cuti Minus → Unpaid Leave". Tetap simpan balance ini?';
    }
}
