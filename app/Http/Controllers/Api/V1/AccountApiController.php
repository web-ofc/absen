<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PayrollController;
use App\Models\Karyawan;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use App\Models\UserDevice;
use App\Services\PayrollApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Services\UserContextCacheService;

class AccountApiController extends Controller
{
    public function __construct(private readonly PayrollApiService $payrollApi)
    {
    }

    /**
     * GET /api/v1/mobile/profile
     */
    public function profile(Request $request)
    {
        $user = $request->user();
        $karyawan = $user->karyawan_id
            ? DB::table('karyawans')->where('id', $user->karyawan_id)->first([
                'id', 'nik', 'nama_lengkap', 'email_pribadi', 'telp_pribadi', 'join_date', 'start_date_cuti', 'atasan_id',
            ])
            : null;

        $atasanNama = ($karyawan && $karyawan->atasan_id)
            ? DB::table('karyawans')->where('id', $karyawan->atasan_id)->value('nama_lengkap')
            : null;

        $kontrak = $user->karyawan_id
            ? DB::table('v_kontrak_karyawan_terakhir as vk')
                ->leftJoin('jenis_kontraks as jk', 'vk.jenis_kontrak_id', '=', 'jk.id')
                ->where('vk.karyawan_id', $user->karyawan_id)
                ->select('vk.*', 'jk.nama_kontrak', 'jk.kode_kontrak')
                ->first()
            : null;

        $statusKontrak = null;
        if ($kontrak) {
            if (!empty($kontrak->status_kontrak)) {
                $statusKontrak = $kontrak->status_kontrak;
            } elseif (empty($kontrak->end_date_kontrak)) {
                $statusKontrak = 'Aktif';
            } else {
                $endDate = \Carbon\Carbon::parse($kontrak->end_date_kontrak, 'Asia/Jakarta');
                $statusKontrak = ($endDate->isFuture() || $endDate->isToday()) ? 'Aktif' : 'Expired';
            }
        }

        $jabatanPerusahaan = $user->karyawan_id
            ? DB::table('v_karyawan_jabatan_and_perusahaan_new')
                ->where('id', $user->karyawan_id)
                ->first()
            : null;

        $workSchedule = $user->work_schedule_id
            ? DB::table('work_schedules')->where('id', $user->work_schedule_id)->first(['id', 'name', 'start_time', 'end_time'])
            : null;

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'initials' => $user->initials,
                    'photo_url' => $user->photo_url,
                    'has_photo' => (bool) $user->photo,
                    'can_anytime' => (bool) $user->can_anytime,
                    'can_attend_anywhere' => (bool) $user->can_attend_anywhere,
                    ...app(\App\Services\FaceMobileService::class)->status($user),
                    'active_devices_count' => UserDevice::where('user_id', $user->id)->count(),
                ],
                'karyawan' => $karyawan ? [
                    'id' => $karyawan->id,
                    'nik' => $karyawan->nik,
                    'nama_lengkap' => $karyawan->nama_lengkap,
                    'email_pribadi' => $karyawan->email_pribadi,
                    'telp_pribadi' => $karyawan->telp_pribadi,
                    'join_date' => $karyawan->join_date,
                    'start_date_cuti' => $karyawan->start_date_cuti,
                    'atasan_nama' => $atasanNama,
                    'jabatan' => $jabatanPerusahaan->nama_jabatan_terbaru ?? ($jabatanPerusahaan->nama_jabatan ?? null),
                    'perusahaan' => $jabatanPerusahaan->company_name_terbaru ?? ($jabatanPerusahaan->company_name ?? null),
                ] : null,
                'kontrak' => $kontrak ? [
                    'kode' => $kontrak->kode_kontrak ?? null,
                    'nama' => $kontrak->nama_kontrak ?? null,
                    'no_kontrak' => $kontrak->no_kontrak ?? null,
                    'start_date' => $kontrak->start_date_kontrak ?? null,
                    'end_date' => $kontrak->end_date_kontrak ?? null,
                    'status' => $statusKontrak,
                ] : null,
                'work_schedule' => $workSchedule ? [
                    'name' => $workSchedule->name,
                    'start_time' => $workSchedule->start_time ? substr($workSchedule->start_time, 0, 5) : null,
                    'end_time' => $workSchedule->end_time ? substr($workSchedule->end_time, 0, 5) : null,
                ] : null,
            ],
        ]);
    }

    /**
     * PUT /api/v1/mobile/profile/password
     */
    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        if (!Hash::check($validated['current_password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi saat ini tidak sesuai.',
            ], 422);
        }

        $user->password = Hash::make($validated['password']);
        $user->save();

        // Revoke token perangkat lain (pertahankan sesi perangkat yang sedang dipakai)
        $currentTokenId = $user->currentAccessToken()?->id;
        if ($currentTokenId) {
            $user->tokens()->where('id', '!=', $currentTokenId)->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diperbarui.',
        ]);
    }

    /**
     * POST /api/v1/mobile/profile/photo (multipart, field `photo`)
     * Ganti foto profil sendiri; disimpan sama seperti ganti foto di web.
     */
    public function updatePhoto(Request $request)
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ], [
            'photo.required' => 'Pilih foto dulu.',
            'photo.image' => 'File harus berupa gambar.',
            'photo.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        $user = $request->user();
        $old = $user->photo;
        $user->photo = $request->file('photo')->store('profiles', 'public');
        $user->save();

        if ($old && $old !== $user->photo && Storage::disk('public')->exists($old)) {
            Storage::disk('public')->delete($old);
        }
        UserContextCacheService::forgetForUser($user->id);

        return response()->json([
            'success' => true,
            'message' => 'Foto profil berhasil diperbarui.',
            'data' => ['photo_url' => $user->photo_url, 'has_photo' => true],
        ]);
    }

    /**
     * GET /api/v1/mobile/payrolls?per_page=24
     * Strict ownership: selalu scoped ke karyawan_id user yang login.
     */
    public function payrolls(Request $request)
    {
        $user = $request->user();
        if (!$user->karyawan_id) {
            return response()->json(['success' => true, 'message' => 'OK', 'data' => []]);
        }

        $perPage = min(max((int) $request->query('per_page', 24), 1), 100);
        $result = $this->payrollApi->getPayrollsByKaryawan($user->karyawan_id, $perPage, true);

        return response()->json([
            'success' => (bool) ($result['success'] ?? false),
            'message' => $result['message'] ?? (($result['success'] ?? false) ? 'OK' : 'Gagal memuat data slip gaji.'),
            'data' => $result['data'] ?? [],
        ], ($result['success'] ?? false) ? 200 : 502);
    }

    /**
     * GET /api/v1/mobile/payrolls/{id}
     * Data mentah slip + `slip`: isi terstruktur yang urutan & labelnya sama dengan slip PDF web.
     */
    public function payrollDetail(Request $request, $id)
    {
        [$payroll, $error] = $this->ownedPayroll($request, $id);
        if ($error) {
            return $error;
        }

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $payroll + ['slip' => $this->slipStructure($request->user()->karyawan_id, $payroll)],
        ]);
    }

    /**
     * GET /api/v1/mobile/payrolls/{id}/pdf
     * PDF slip gaji memakai template yang sama dengan web (dashboard-user.payroll.slip-pdf).
     */
    public function payrollPdf(Request $request, $id)
    {
        [$payroll, $error] = $this->ownedPayroll($request, $id);
        if ($error) {
            return $error;
        }

        $karyawanId = $request->user()->karyawan_id;
        $helper = app(PayrollController::class);

        $pdf = Pdf::loadView('dashboard.dashboard-user.payroll.slip-pdf', [
            'payroll' => $payroll,
            'karyawan' => Karyawan::find($karyawanId),
            'jabatanPerusahaan' => DB::table('v_karyawan_jabatan_and_perusahaan_new')->where('id', $karyawanId)->first(),
            'attendance' => $helper->calculateAttendanceForPeriode($karyawanId, $payroll['periode']),
            'ptkp' => $helper->getPtkpForPeriode($karyawanId, $payroll['periode']),
        ])->setPaper('a4', 'portrait');

        $filename = 'slip-gaji-' . ($payroll['periode'] ?? 'periode') . '-' . ($payroll['karyawan']['nik'] ?? 'karyawan') . '.pdf';

        return $pdf->download($filename);
    }

    /** @return array{0: ?array, 1: ?\Illuminate\Http\JsonResponse} */
    private function ownedPayroll(Request $request, $id): array
    {
        $user = $request->user();
        if (!$user->karyawan_id) {
            return [null, response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403)];
        }

        $result = $this->payrollApi->getPayroll($id, false);
        if (!($result['success'] ?? false) || !is_array($result['data'] ?? null)) {
            return [null, response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Slip gaji tidak ditemukan.',
            ], 404)];
        }

        $ownerKaryawanId = data_get($result, 'data.karyawan_id');
        if ($ownerKaryawanId && (int) $ownerKaryawanId !== (int) $user->karyawan_id) {
            return [null, response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403)];
        }

        return [$result['data'], null];
    }

    /** Isi slip dalam bentuk kelompok baris, mengikuti slip PDF web. */
    private function slipStructure(int $karyawanId, array $p): array
    {
        $n = fn (string $k) => (float) ($p[$k] ?? 0);
        $row = fn (string $label, string $k, bool $neg = false) => [
            'label' => $label,
            'amount' => $neg ? -abs($n($k)) : $n($k),
        ];

        $periode = (string) ($p['periode'] ?? '');
        try {
            $month = Carbon::createFromFormat('Y-m-d', $periode . '-01')->locale('id')->translatedFormat('F Y');
        } catch (\Throwable) {
            $month = $periode;
        }

        $karyawan = Karyawan::find($karyawanId);
        $jp = DB::table('v_karyawan_jabatan_and_perusahaan_new')->where('id', $karyawanId)->first();
        $helper = app(PayrollController::class);
        $ptkp = $periode ? $helper->getPtkpForPeriode($karyawanId, $periode) : null;
        $att = $periode ? $helper->calculateAttendanceForPeriode($karyawanId, $periode) : [];

        return [
            'periode' => $periode,
            'month_label' => $month,
            'company' => $p['company']['company_name'] ?? null,
            'employee' => array_filter([
                'NIK' => $p['karyawan']['nik'] ?? null,
                'Nama' => $p['karyawan']['nama_lengkap'] ?? ($karyawan->nama_lengkap ?? null),
                'Jabatan' => $jp->nama_jabatan_terbaru ?? null,
                'Tanggal masuk' => $karyawan?->join_date ? Carbon::parse($karyawan->join_date)->locale('id')->translatedFormat('j F Y') : null,
                'Area' => $p['karyawan']['area'] ?? null,
                'Departemen' => $p['karyawan']['department'] ?? null,
                'PTKP' => $ptkp->status ?? null,
                'Bank' => $karyawan->nama_bank ?? null,
                'No. rekening' => $karyawan->no_rek ?? null,
                'NPWP' => $karyawan->no_npwp ?? null,
            ], fn ($v) => $v !== null && $v !== ''),
            'income' => [
                ['title' => 'Penerimaan', 'rows' => [
                    $row('Gaji Pokok', 'gaji_pokok'),
                    $row('Monthly KPI Bonus', 'monthly_kpi'),
                    $row('Overtime', 'overtime'),
                    $row('Tunjangan', 'tunjangan'),
                    $row('Medical Reimbursement', 'medical_reimbursement'),
                    $row('BPJS Tenaga Kerja (Perusahaan)', 'bpjs_tenaga_kerja_perusahaan_income'),
                    $row('BPJS Tenaga Kerja (Pegawai)', 'bpjs_tenaga_kerja_pegawai_income'),
                    $row('BPJS Kesehatan (Perusahaan)', 'bpjs_kesehatan_perusahaan_income'),
                    $row('BPJS Kesehatan (Pegawai)', 'bpjs_kesehatan_pegawai_income'),
                ]],
                ['title' => 'Monthly Insentif', 'rows' => [
                    $row('Insentif Berjamaah', 'insentif_sholat'),
                    $row('Monthly Bonus', 'monthly_bonus'),
                    $row('Rapel', 'rapel'),
                ]],
                ['title' => 'Monthly Allowance', 'rows' => [
                    $row('Tunjangan Pulsa', 'tunjangan_pulsa'),
                    $row('Tunjangan Kehadiran', 'tunjangan_kehadiran'),
                    $row('Tunjangan Transport', 'tunjangan_transport'),
                    $row('Tunjangan Lainnya', 'tunjangan_lainnya'),
                ]],
                ['title' => 'Yearly Benefit', 'rows' => [
                    $row('Yearly Bonus', 'yearly_bonus'),
                    $row('THR', 'thr'),
                    $row('Other', 'other'),
                ]],
            ],
            'deduction' => [
                ['title' => 'Potongan', 'rows' => [
                    $row('Pinjaman Corporate', 'ca_corporate', true),
                    $row('Pinjaman Personal', 'ca_personal', true),
                    $row('Potongan / Absen / Over Cuti', 'ca_kehadiran', true),
                    $row('PPh 21', 'pph_21_deduction', true),
                ]],
                ['title' => 'BPJS', 'rows' => [
                    $row('BPJS Tenaga Kerja (Perusahaan)', 'bpjs_tenaga_kerja_perusahaan_deduction', true),
                    $row('BPJS Tenaga Kerja (Pegawai)', 'bpjs_tenaga_kerja_pegawai_deduction', true),
                    $row('BPJS Kesehatan (Perusahaan)', 'bpjs_kesehatan_perusahaan_deduction', true),
                    $row('BPJS Kesehatan (Pegawai)', 'bpjs_kesehatan_pegawai_deduction', true),
                ]],
            ],
            'totals' => [
                'total_penerimaan' => $n('total_penerimaan'),
                'total_potongan' => -abs($n('total_potongan')),
                'gaji_bersih' => $n('gaji_bersih'),
            ],
            'attendance' => is_array($att) ? array_map('floatval', array_intersect_key($att, array_flip([
                'hadir', 'late', 'sakit', 'total_cuti', 'izin_pulcep', 'lupa_checkout', 'unpaid_leave', 'alpha',
            ]))) : [],
        ];
    }
}
