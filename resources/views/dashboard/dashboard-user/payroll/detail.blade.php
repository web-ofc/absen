{{-- resources/views/dashboard/dashboard-user/payroll/detail.blade.php --}}

@extends('layouts.master')

@section('title', 'Detail Slip Gaji')

@section('content')
<div class="container-xxl">
    <div class="row">
        <div class="col-12">
            
            {{-- Toolbar --}}
            <div class="d-flex justify-content-between align-items-center mb-5">
                <a href="{{ route('payroll.my-payroll') }}" class="btn btn-light">
                    <i class="bi bi-arrow-left"></i> Kembali
                </a>
                <div>
                    <a href="{{ route('payroll.download', ['source' => $payroll['source_table'], 'id' => $payroll['id']]) }}"
                    class="btn btn-primary" target="_blank">
                        <i class="bi bi-download"></i> Download PDF
                    </a>

                </div>
            </div>

            {{-- Slip Gaji Card --}}
            <div class="card shadow-sm">
                <div class="card-body p-8">
                    
                    {{-- Header --}}
                    <div class="row align-items-center mb-6 pb-4 border-bottom">
                        <div class="col-md-3">
                            @if(!empty($payroll['company']['logo']))
                                <img src="{{ asset('storage/' . $payroll['company']['logo']) }}" 
                                     style="max-height: 50px; max-width: 100px;" 
                                     alt="Company Logo">
                            @else
                                <div style="border: 1px solid #ccc; padding: 15px 10px; text-align: center; font-size: 10pt; color: #999;">
                                    Company Logo
                                </div>
                            @endif
                        </div>
                        <div class="col-md-6 text-center">
                            <h3 class="fw-bold mb-0">{{ strtoupper($payroll['company']['company_name'] ?? '-') }}</h3>
                        </div>
                        <div class="col-md-3 text-end">
                            <span class="badge badge-danger fs-6 px-4 py-2">SLIP GAJI</span>
                        </div>
                    </div>

                    {{-- Employee Information --}}
                    <div class="row mb-6">
                        <div class="col-md-6">
                            <table class="table table-borderless table-sm">
                                <tr>
                                    <td class="fw-bold text-gray-700" style="width: 120px;">NIK</td>
                                    <td>: {{ $karyawan->nik ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-gray-700">Nama</td>
                                    <td>: {{ strtoupper($payroll['karyawan']['nama_lengkap'] ?? '') }}</td>
                                </tr>
                               <tr>
                                    <td class="fw-bold text-gray-700">Position</td>
                                    <td>: {{ $jabatanPerusahaan->nama_jabatan_terbaru ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-gray-700">Join Date</td>
                                    <td>: {{ $karyawan->join_date ?? '-' }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless table-sm">
                                <tr>
                                    <td class="fw-bold text-gray-700" style="width: 120px;">Area</td>
                                    <td>: {{ $payroll['karyawan']['area'] ?? 'HO' }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-gray-700">Dept</td>
                                    <td>: {{ $payroll['karyawan']['department'] ?? 'OFFICE' }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-gray-700">Month</td>
                                    <td>: {{ strtoupper(\Carbon\Carbon::createFromFormat('Y-m-d', $payroll['periode'] . '-01')->format('F Y')) }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold text-gray-700">PTKP</td>
                                    <td>: {{ $ptkp ? $ptkp->status : '-' }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    {{-- Separator --}}
                    <hr class="my-6">

                    {{-- Income & Deduction Columns --}}
                    <div class="row">
                        {{-- INCOME COLUMN --}}
                        <div class="col-md-6">
                            <h5 class="fw-bold border-bottom border-dark pb-2 mb-4">INCOME</h5>
                            
                            <table class="table table-sm table-borderless mb-4">
                                <tr>
                                    <td>Gaji Pokok</td>
                                    <td class="text-end" style="width: 30px;">Rp</td>
                                    <td class="text-end" style="width: 120px;">{{ number_format($payroll['gaji_pokok'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td>Monthly KPI Bonus</td>
                                    <td class="text-end">Rp</td>
                                    <td class="text-end">{{ number_format($payroll['monthly_kpi'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td>Overtime</td>
                                    <td class="text-end">Rp</td>
                                    <td class="text-end">{{ number_format($payroll['overtime'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td>Tunjangan</td>
                                    <td class="text-end">Rp</td>
                                    <td class="text-end">{{ number_format($payroll['tunjangan'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td>Medical Reimbursement</td>
                                    <td class="text-end">Rp</td>
                                    <td class="text-end">{{ number_format($payroll['medical_reimbursement'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                            </table>

                            <table class="table table-sm table-borderless mb-4">
                                <tr>
                                    <td>BPJS Tenaga Kerja ( Perusahaan )</td>
                                    <td class="text-end" style="width: 30px;">Rp</td>
                                    <td class="text-end" style="width: 120px;">{{ number_format($payroll['bpjs_tenaga_kerja_perusahaan_income'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td>BPJS Tenaga Kerja ( Pegawai )</td>
                                    <td class="text-end">Rp</td>
                                    <td class="text-end">{{ number_format($payroll['bpjs_tenaga_kerja_pegawai_income'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td>BPJS Kesehatan ( Perusahaan )</td>
                                    <td class="text-end">Rp</td>
                                    <td class="text-end">{{ number_format($payroll['bpjs_kesehatan_perusahaan_income'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td>BPJS Kesehatan ( Pegawai )</td>
                                    <td class="text-end">Rp</td>
                                    <td class="text-end">{{ number_format($payroll['bpjs_kesehatan_pegawai_income'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                            </table>

                            <h6 class="fw-bold mt-4 mb-3">Monthly Insentif</h6>
                            <table class="table table-sm table-borderless mb-4">
                                <tr>
                                    <td class="ps-4">* Insentif Berjamaah</td>
                                    <td class="text-end" style="width: 30px;">Rp</td>
                                    <td class="text-end" style="width: 120px;">{{ number_format($payroll['insentif_sholat'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td class="ps-4">* Monthly Bonus</td>
                                    <td class="text-end">Rp</td>
                                    <td class="text-end">{{ $payroll['monthly_bonus'] > 0 ? number_format($payroll['monthly_bonus'], 0, ',', '.') : '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="ps-4">* Rapel</td>
                                    <td class="text-end">Rp</td>
                                    <td class="text-end">{{ $payroll['rapel'] > 0 ? number_format($payroll['rapel'], 0, ',', '.') : '-' }}</td>
                                </tr>
                            </table>

                            <h6 class="fw-bold mt-4 mb-3">Monthly Allowance</h6>
                            <table class="table table-sm table-borderless mb-4">
                                <tr>
                                    <td class="ps-4">* Tunjangan Pulsa</td>
                                    <td class="text-end" style="width: 30px;">Rp</td>
                                    <td class="text-end" style="width: 120px;">{{ number_format($payroll['tunjangan_pulsa'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td class="ps-4">* Tunjangan Kehadiran</td>
                                    <td class="text-end">Rp</td>
                                    <td class="text-end">{{ number_format($payroll['tunjangan_kehadiran'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td class="ps-4">* Tunjangan Transport</td>
                                    <td class="text-end">Rp</td>
                                    <td class="text-end">{{ number_format($payroll['tunjangan_transport'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td class="ps-4">* Tunjangan Lainnya</td>
                                    <td class="text-end">Rp</td>
                                    <td class="text-end">{{ number_format($payroll['tunjangan_lainnya'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                            </table>

                            <h6 class="fw-bold mt-4 mb-3">Yearly Benefit</h6>
                            <table class="table table-sm table-borderless mb-4">
                                <tr>
                                    <td class="ps-4">* Yearly Bonus</td>
                                    <td class="text-end" style="width: 30px;">Rp</td>
                                    <td class="text-end" style="width: 120px;">{{ $payroll['yearly_bonus'] > 0 ? number_format($payroll['yearly_bonus'], 0, ',', '.') : '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="ps-4">* THR</td>
                                    <td class="text-end">Rp</td>
                                    <td class="text-end">{{ $payroll['thr'] > 0 ? number_format($payroll['thr'], 0, ',', '.') : '-' }}</td>
                                </tr>
                                <tr>
                                    <td class="ps-4">* Other</td>
                                    <td class="text-end">Rp</td>
                                    <td class="text-end">{{ $payroll['other'] > 0 ? number_format($payroll['other'], 0, ',', '.') : '-' }}</td>
                                </tr>
                            </table>
                        </div>

                        {{-- DEDUCTION COLUMN --}}
                        <div class="col-md-6">
                            <h5 class="fw-bold border-bottom border-dark pb-2 mb-4">DEDUCTION</h5>
                            
                            <table class="table table-sm table-borderless mb-4">
                                <tr>
                                    <td>Pinjaman Corporate</td>
                                    <td class="text-end" style="width: 30px;">Rp</td>
                                    <td class="text-end" style="width: 120px;">
                                        ({{ $payroll['ca_corporate'] != 0 
                                            ? number_format(abs($payroll['ca_corporate']), 0, ',', '.') 
                                            : '0' }})
                                    </td>
                                </tr>
                                <tr>
                                    <td>Pinjaman Personal</td>
                                    <td class="text-end">Rp</td>
                                    <td class="text-end" style="width: 120px;">
                                        ({{ $payroll['ca_personal'] != 0 
                                            ? number_format(abs($payroll['ca_personal']), 0, ',', '.') 
                                            : '0' }})
                                    </td>
                                </tr>
                                <tr>
                                    <td>Potongan / Absen / Over Cuti</td>
                                    <td class="text-end">Rp</td>
                                    <td class="text-end" style="width: 120px;">
                                        ({{ $payroll['ca_kehadiran'] != 0 
                                            ? number_format(abs($payroll['ca_kehadiran']), 0, ',', '.') 
                                            : '0' }})
                                    </td>
                                </tr>
                                <tr>
                                    <td>PPh 21</td>
                                    <td class="text-end">Rp</td>
                                    <td class="text-end">({{ number_format($payroll['pph_21_deduction'] ?? 0, 0, ',', '.') }})</td>
                                </tr>
                                <tr>
                                    <td>&nbsp;</td>
                                    <td class="text-end">&nbsp; </td>
                                    <td class="text-end">&nbsp; </td>
                                </tr>
                            </table>

                            <table class="table table-sm table-borderless mb-4">
                                <tr>
                                    <td>BPJS Tenaga Kerja ( Perusahaan )</td>
                                    <td class="text-end" style="width: 30px;">Rp</td>
                                    <td class="text-end" style="width: 120px;">({{ number_format(abs($payroll['bpjs_tenaga_kerja_perusahaan_deduction'] ?? 0), 0, ',', '.') }})</td>
                                </tr>
                                <tr>
                                    <td>BPJS Tenaga Kerja ( Pegawai )</td>
                                    <td class="text-end">Rp</td>
                                    <td class="text-end">({{ number_format(abs($payroll['bpjs_tenaga_kerja_pegawai_deduction'] ?? 0), 0, ',', '.') }})</td>
                                </tr>
                                <tr>
                                    <td>BPJS Kesehatan ( Perusahaan )</td>
                                    <td class="text-end">Rp</td>
                                    <td class="text-end">({{ number_format(abs($payroll['bpjs_kesehatan_perusahaan_deduction'] ?? 0), 0, ',', '.') }})</td>
                                </tr>
                                <tr>
                                    <td>BPJS Kesehatan ( Pegawai )</td>
                                    <td class="text-end">Rp</td>
                                    <td class="text-end">({{ number_format(abs($payroll['bpjs_kesehatan_pegawai_deduction'] ?? 0), 0, ',', '.') }})</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    {{-- Total Penerimaan & Total Potongan (Sejajar) --}}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="border-top border-bottom border-dark border-2 py-2 mt-4">
                                <table class="table table-sm table-borderless mb-0">
                                    <tr>
                                        <td class="fw-bold">TOTAL PENERIMAAN</td>
                                        <td class="text-end fw-bold" style="width: 30px;">Rp</td>
                                        <td class="text-end fw-bold" style="width: 120px;">{{ number_format($payroll['total_penerimaan'] ?? 0, 0, ',', '.') }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="border-top border-bottom border-dark border-2 py-2 mt-4">
                                <table class="table table-sm table-borderless mb-0">
                                    <tr>
                                        <td class="fw-bold">TOTAL POTONGAN</td>
                                        <td class="text-end fw-bold" style="width: 30px;">Rp</td>
                                        <td class="text-end fw-bold" style="width: 120px;">({{ number_format(abs($payroll['total_potongan'] ?? 0), 0, ',', '.') }})</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- Take Home Pay --}}
                    <div class="row mt-6">
                        <div class="col-md-6">
                            <div class="bg-warning p-4 rounded">
                                <table class="table table-sm table-borderless mb-0">
                                    <tr>
                                        <td class="fw-bold">TAKE HOME PAY</td>
                                        <td class="text-end fw-bold" style="width: 30px;">Rp</td>
                                        <td class="text-end fw-bold" style="width: 120px;">{{ number_format($payroll['gaji_bersih'] ?? 0, 0, ',', '.') }}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                    </div>

                    {{-- Bank Transfer & Attendance Info --}}
                    <div class="row mt-6">
                        <div class="col-md-6">
                            <h6 class="fw-bold mb-3">Ditransfer ke:</h6>
                            <table class="table table-sm table-borderless">
                                <tr>
                                    <td style="width: 100px;">Nama</td>
                                    <td>: {{ strtoupper($karyawan->nama_lengkap ?? '-') }}</td>
                                </tr>
                                <tr>
                                    <td>No. NPWP</td>
                                    <td>: {{ $karyawan->no_npwp ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td>Bank</td>
                                    <td>: {{ strtoupper($karyawan->nama_bank ?? '-') }}</td>
                                </tr>
                                <tr>
                                    <td>Account</td>
                                    <td>: {{ $karyawan->no_rek ?? '-' }}</td>
                                </tr>
                            </table>
                             <table style="margin-top: 15px; border: 1px solid #000000; border-collapse: collapse; width: 100%;">
                                <tr>
                                    <td style="padding: 8px; font-size: 8pt; border: 1px solid #000000;">
                                    Medical reimbursement serta insentif berjamaah telah dilakukan pembayaran secara terpisah dan tidak termasuk dalam komponen transfer gaji.
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="fw-bold mb-3">Keterangan : {{ strtoupper(\Carbon\Carbon::createFromFormat('Y-m-d', $payroll['periode'] . '-01')->format('F Y')) }}</h6>
                            <table class="table table-bordered table-sm text-center">
                                 <tr>
                                    <td style="width: 25px;">1.</td>
                                    <td style="text-align: left;">HDR</td>
                                    <td style="width: 30px;">{{ $attendance['hadir'] }}</td>
                                    <td style="width: 40px;">Hari</td>
                                </tr>
                                <tr>
                                    <td>2.</td>
                                    <td style="text-align: left;">SKT</td>
                                    <td>{{ $attendance['sakit'] }}</td>
                                    <td>Hari</td>
                                </tr>
                                <tr>
                                    <td>3.</td>
                                    <td style="text-align: left;">CTI</td>
                                    <td>{{ $attendance['total_cuti'] }}</td>
                                    <td>Hari</td>
                                </tr>
                                <tr>
                                    <td>4.</td>
                                    <td style="text-align: left;">UNP</td>
                                    <td>{{ $attendance['unpaid_leave'] }}</td>
                                    <td>Hari</td>
                                </tr>
                                <tr>
                                    <td>5.</td>
                                    <td style="text-align: left;">LTE</td>
                                    <td>{{ $attendance['late'] }}</td>
                                    <td>Hari</td>
                                </tr>
                                <tr>
                                    <td>6.</td>
                                    <td style="text-align: left;">IPC</td>
                                    <td>{{ $attendance['izin_pulcep'] }}</td>
                                    <td>Hari</td>
                                </tr>
                                <tr>
                                    <td>7.</td>
                                    <td style="text-align: left;">LPA</td>
                                    <td>{{ $attendance['lupa_checkout'] }}</td>
                                    <td>Hari</td>
                                </tr>
                                <tr>
                                    <td>8.</td>
                                    <td style="text-align: left;">ALP</td>
                                    <td>{{ $attendance['alpha'] }}</td>
                                    <td>Hari</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    {{-- Signature & Keterangan --}}
                    <div class="row mt-6">
                        <div class="col-md-6">
                            <div class="text-center">
                                <h6 class="fw-bold">{{ strtoupper($payroll['company']['company_name'] ?? '-') }}</h6>
                                <div class="my-4">
                                    @if(!empty($payroll['company']['ttd']))
                                        <img src="{{ public_path('storage/' . $payroll['company']['ttd'] ?? '-') }}" style="width: 100px;">
                                    @else
                                        <div style="border: 1px solid #ccc; padding: 15px 10px; text-align: center; font-size: 8pt; color: #999;">
                                            TTD
                                        </div>
                                    @endif
                                </div>
                                <h6 class="fw-bold text-decoration-underline">{{ strtoupper($payroll['company']['nama_ttd'] ?? '-') }}</h6>
                                <p class="text-muted small">( {{ strtoupper($payroll['company']['jabatan_ttd'] ?? '-') }} )</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="border p-4 rounded">
                                <h6 class="fw-bold text-center mb-3">KETERANGAN</h6>
                                <div class="row small">
                                    <div class="col-6">
                                        HDR : Hadir<br>
                                        SKT : Sakit<br>
                                        CTI : Cuti
                                    </div>
                                    <div class="col-6">
                                        UNP : Unpaid Leave<br>
                                        LTE : Late<br>
                                        IPC : Izin Pulang Cepat<br>
                                        LPA : Lupa Checkout <br>
                                        ALP : Alpha <!-- ✅ TAMBAH INI -->
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Footer --}}
                    <div class="text-center mt-6 pt-4 border-top">
                        <p class="fw-bold text-muted mb-0">PAYROLL SLIP</p>
                    </div>

                </div>
            </div>
            
        </div>
    </div>
</div>
@endsection