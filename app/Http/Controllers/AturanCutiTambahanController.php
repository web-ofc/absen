<?php

namespace App\Http\Controllers;

use App\Models\AturanCutiTambahan;
use App\Services\PeriodeCutiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AturanCutiTambahanController extends Controller
{
    public function index(PeriodeCutiService $periodeService)
    {
        $periodeService->ensurePeriodsExist();

        $periodes = collect([$periodeService->getRolloverPeriod(), $periodeService->getActivePeriod()])
            ->filter()
            ->unique('id')
            ->map(fn ($periode) => [
                'periode' => $periode,
                'tahun_terbuka' => $periodeService->extractStartYear($periode) + 1,
                'jumlah_karyawan' => DB::table('saldo_cutis_view')
                    ->where('periode_cuti_id', $periode->id)
                    ->where('bonus_masa_kerja', '>', 0)
                    ->count(),
            ])
            ->values();

        return view('dashboard.dashboard-admin.aturan-cuti-tambahan.index', [
            'aturans' => AturanCutiTambahan::orderByRaw('berlaku_mulai_tahun IS NOT NULL, berlaku_mulai_tahun')
                ->orderBy('min_tahun')
                ->get(),
            'ringkasan' => $periodes,
        ]);
    }

    public function store(Request $request)
    {
        AturanCutiTambahan::create($this->validated($request));

        return back()->with('success', 'Aturan cuti additional berhasil ditambahkan.');
    }

    public function update(Request $request, AturanCutiTambahan $aturan)
    {
        $aturan->update($this->validated($request));

        return back()->with('success', 'Aturan cuti additional berhasil diperbarui.');
    }

    public function destroy(AturanCutiTambahan $aturan)
    {
        $aturan->delete();

        return back()->with('success', 'Aturan cuti additional berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'min_tahun' => 'required|integer|min:1|max:50',
            'jumlah_hari' => 'required|numeric|min:0.5|max:30|multiple_of:0.5',
            'berlaku_mulai_tahun' => 'nullable|integer|min:2020|max:2100',
            'keterangan' => 'nullable|string|max:255',
        ], [], [
            'min_tahun' => 'minimal masa kerja',
            'jumlah_hari' => 'jumlah hari',
            'berlaku_mulai_tahun' => 'berlaku mulai periode',
        ]);
    }
}
