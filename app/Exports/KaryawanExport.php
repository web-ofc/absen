<?php

namespace App\Exports;

use App\Models\Karyawan;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
class KaryawanExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    protected $filters;

    public function __construct($filters)
    {
        $this->filters = $filters;
    }

    public function collection()
    {
        $now = Carbon::now('Asia/Jakarta');
        
        $query = Karyawan::query()
            ->select('karyawans.*')
            // Filter Company
            ->when(!empty($this->filters['company_filter']), function($q) {
                $companyId = $this->filters['company_filter'];
                $q->whereExists(function($query) use ($companyId) {
                    $query->select(DB::raw(1))
                          ->from('v_karyawan_jabatan_and_perusahaan_new as v')
                          ->whereRaw('v.id = karyawans.id')
                          ->where('v.company_id_terbaru', $companyId);
                });
            })
            // Filter Jabatan
            ->when(!empty($this->filters['jabatan_filter']), function($q) {
                $jabatanId = $this->filters['jabatan_filter'];
                $q->whereExists(function($query) use ($jabatanId) {
                    $query->select(DB::raw(1))
                          ->from('v_karyawan_jabatan_and_perusahaan_new as v')
                          ->whereRaw('v.id = karyawans.id')
                          ->where('v.jabatan_id_terbaru', $jabatanId);
                });
            })
            // Filter Jenis Kontrak
            ->when(!empty($this->filters['kontrak_filter']), function($q) {
                $jenisKontrakId = $this->filters['kontrak_filter'];
                $q->whereExists(function($query) use ($jenisKontrakId) {
                    $query->select(DB::raw(1))
                          ->from('v_kontrak_karyawan_terakhir as v')
                          ->whereRaw('v.karyawan_id = karyawans.id')
                          ->where('v.jenis_kontrak_id', $jenisKontrakId);
                });
            })
            // Filter Status Kontrak
            ->when(!empty($this->filters['status_kontrak_filter']), function($q) use ($now) {
                $status = $this->filters['status_kontrak_filter'];
                
                if ($status == 'akan_expired') {
                    $q->whereExists(function($query) use ($now) {
                        $query->select(DB::raw(1))
                              ->from('v_kontrak_karyawan_terakhir as v')
                              ->whereRaw('v.karyawan_id = karyawans.id')
                              ->whereNotNull('v.end_date_kontrak')
                              ->whereRaw('DATEDIFF(v.end_date_kontrak, ?) BETWEEN 0 AND 30', [$now->toDateString()]);
                    });
                } elseif ($status == 'expired') {
                    $q->whereExists(function($query) use ($now) {
                        $query->select(DB::raw(1))
                              ->from('v_kontrak_karyawan_terakhir as v')
                              ->whereRaw('v.karyawan_id = karyawans.id')
                              ->whereNotNull('v.end_date_kontrak')
                              ->where('v.end_date_kontrak', '<', $now->toDateString());
                    });
                } elseif ($status == 'aktif') {
                    $q->whereExists(function($query) use ($now) {
                        $query->select(DB::raw(1))
                              ->from('v_kontrak_karyawan_terakhir as v')
                              ->whereRaw('v.karyawan_id = karyawans.id')
                              ->where(function($q) use ($now) {
                                  $q->whereNull('v.end_date_kontrak')
                                    ->orWhere('v.end_date_kontrak', '>=', $now->toDateString());
                              });
                    });
                } elseif ($status == 'permanen') {
                    $q->whereExists(function($query) {
                        $query->select(DB::raw(1))
                              ->from('v_kontrak_karyawan_terakhir as v')
                              ->join('jenis_kontraks as jk', 'v.jenis_kontrak_id', '=', 'jk.id')
                              ->whereRaw('v.karyawan_id = karyawans.id')
                              ->whereNull('v.end_date_kontrak')
                              ->where(function($q) {
                                  $q->whereRaw('LOWER(jk.nama_kontrak) LIKE ?', ['%tetap%'])
                                    ->orWhereRaw('LOWER(jk.nama_kontrak) LIKE ?', ['%permanen%'])
                                    ->orWhereRaw('LOWER(jk.nama_kontrak) LIKE ?', ['%permanent%']);
                              });
                    });
                }
            })
            // Filter Status Pernikahan
            ->when(!empty($this->filters['status_pernikahan_filter']), function($q) {
                $q->where('status_pernikahan', $this->filters['status_pernikahan_filter']);
            })
            // Filter Sisa Cuti
            ->when(!empty($this->filters['cuti_filter']), function($q) {
                $cutiStatus = $this->filters['cuti_filter'];
                
                if ($cutiStatus == 'habis') {
                    $q->whereHas('saldoCutiTerbaru', function($query) {
                        $query->where('sisa_cuti', '<=', 0);
                    });
                } elseif ($cutiStatus == 'sedikit') {
                    $q->whereHas('saldoCutiTerbaru', function($query) {
                        $query->whereBetween('sisa_cuti', [1, 5]);
                    });
                } elseif ($cutiStatus == 'banyak') {
                    $q->whereHas('saldoCutiTerbaru', function($query) {
                        $query->where('sisa_cuti', '>', 5);
                    });
                }
            });
        
        // Gunakan cursor untuk memory efficient
        return $query->cursor();
    }

    public function headings(): array
    {
        return [
            'NIK',
            'Nama Lengkap',
            'Join Date',
            'Start Date Cuti',
            'Email',
            'Telepon',
            'Status Pernikahan',
            'Perusahaan',
            'Jabatan',
            'Jenis Kontrak',
            'Status Kontrak',
            'Tanggal Mulai Kontrak',
            'Tanggal Berakhir Kontrak',
            'Sisa Cuti',
            'Periode Cuti',
            'Dibuat Oleh',
            'Terakhir Diupdate'
        ];
    }

    public function map($karyawan): array
    {
        $now = Carbon::now('Asia/Jakarta');
        
        // Get Posisi & Company
        $mutasi = DB::table('v_karyawan_jabatan_and_perusahaan_new')
            ->where('id', $karyawan->id)
            ->first();
        
        // Get Kontrak
        $kontrak = DB::table('v_kontrak_karyawan_terakhir as vk')
            ->leftJoin('jenis_kontraks as jk', 'vk.jenis_kontrak_id', '=', 'jk.id')
            ->where('vk.karyawan_id', $karyawan->id)
            ->select('vk.*', 'jk.nama_kontrak as jenis_kontrak')
            ->first();
        
        // Status Kontrak
        $statusKontrak = '-';
        if ($kontrak) {
            if (!$kontrak->end_date_kontrak) {
                $statusKontrak = 'Permanen';
            } else {
                $endDate = Carbon::parse($kontrak->end_date_kontrak);
                $daysLeft = $now->diffInDays($endDate, false);
                
                if ($daysLeft < 0) {
                    $statusKontrak = 'Expired';
                } elseif ($daysLeft <= 30) {
                    $statusKontrak = 'Akan Expired (' . $daysLeft . ' hari)';
                } else {
                    $statusKontrak = 'Aktif';
                }
            }
        }
        
        // Get Saldo Cuti
        $saldoCuti = $karyawan->saldoCutiTerbaru;
        $sisaCuti = '-';
        $periodeCuti = '-';
        
        if ($saldoCuti) {
            $periode = DB::table('periode_cutis')
                ->where('id', $saldoCuti->periode_cuti_id)
                ->first();
                
            if ($periode) {
                $sisaCuti = $saldoCuti->sisa_cuti . ' hari';
                $periodeCuti = $periode->periode_tahun;
            }
        }
        
        // Get Created/Updated By
        $createdBy = $karyawan->createdBy ? $karyawan->createdBy->name : '-';
        $updatedBy = $karyawan->updatedBy ? $karyawan->updatedBy->name : '-';
        
        return [
            $karyawan->nik,
            $karyawan->nama_lengkap,
            $karyawan->join_date,
            $karyawan->start_date_cuti ?? '-',
            $karyawan->email_pribadi ?? '-',
            $karyawan->telp_pribadi ?? '-',
            $karyawan->status_pernikahan,
            $mutasi->company_name_terbaru ?? '-',
            $mutasi->nama_jabatan_terbaru ?? '-',
            $kontrak->jenis_kontrak ?? '-',
            $statusKontrak,
            $kontrak->start_date_kontrak ?? '-',
            $kontrak->end_date_kontrak ?? '-',
            $sisaCuti,
            $periodeCuti,
            $createdBy,
            $updatedBy
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}