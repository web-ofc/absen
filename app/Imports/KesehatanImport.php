<?php

namespace App\Imports;

use App\Models\Kesehatan;
use App\Models\Karyawan;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\WithStartRow;
use Carbon\Carbon;

class KesehatanImport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            1 => new KesehatanDataImport(), // Sheet 2 (index 1) adalah template data
        ];
    }
}

class KesehatanDataImport implements ToModel, WithHeadingRow, WithValidation, SkipsOnError, WithStartRow
{
    use SkipsErrors;

    public function startRow(): int
    {
        return 2; // Mulai dari row 2 (setelah heading row 1)
    }

    public function model(array $row)
    {
        // Skip baris contoh (yang berisi "(Pilih dari dropdown)")
        if (isset($row['nama_karyawan']) && strpos($row['nama_karyawan'], '(Pilih dari dropdown)') !== false) {
            return null;
        }

        // Skip baris warning (yang berisi "Hapus baris")
        if (isset($row['nama_karyawan']) && strpos($row['nama_karyawan'], 'Hapus baris') !== false) {
            return null;
        }

        // Skip baris kosong
        if (empty($row['nama_karyawan'])) {
            return null;
        }

        // Cari karyawan berdasarkan nama lengkap
        $karyawan = Karyawan::where('nama_lengkap', $row['nama_karyawan'])->first();
        
        if (!$karyawan) {
            return null;
        }

          // Parse periode jika ada
        $periode = null;
        if (isset($row['periode_mmyyyy']) && $row['periode_mmyyyy'] !== null && $row['periode_mmyyyy'] !== '') {
            try {
                // Cek apakah numeric (Excel serial date)
                if (is_numeric($row['periode_mmyyyy'])) {
                    // Convert Excel serial date to DateTime
                    $periodeDate = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($row['periode_mmyyyy']);
                    $periode = Carbon::instance($periodeDate)->startOfMonth();
                } else {
                    // Parse string format
                    $periodeStr = trim($row['periode_mmyyyy']);
                    
                    // Cek format MM/YYYY atau M/YYYY
                    if (strpos($periodeStr, '/') !== false) {
                        $periodeParts = explode('/', $periodeStr);
                        if (count($periodeParts) == 2) {
                            $month = str_pad($periodeParts[0], 2, '0', STR_PAD_LEFT);
                            $year = $periodeParts[1];
                            $periode = Carbon::createFromFormat('Y-m-d', "$year-$month-01");
                        }
                    } else {
                        // Coba parse format lain (Dec-25, December 2025, etc)
                        $periode = Carbon::parse($periodeStr)->startOfMonth();
                    }
                }
            } catch (\Exception $e) {
                $periode = null;
            }
        }

        // Parse tanggal periksa
        $tanggalPeriksa = null;
        if (isset($row['tanggal_periksa_ddmmyyyy']) && $row['tanggal_periksa_ddmmyyyy'] !== null && $row['tanggal_periksa_ddmmyyyy'] !== '') {
            try {
                if (is_numeric($row['tanggal_periksa_ddmmyyyy'])) {
                    // Excel date serial number
                    $tanggalPeriksa = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($row['tanggal_periksa_ddmmyyyy']);
                } else {
                    // Parse string tanggal
                    $dateStr = trim($row['tanggal_periksa_ddmmyyyy']);
                    
                    if (strpos($dateStr, '/') !== false) {
                        $parts = explode('/', $dateStr);
                        if (count($parts) == 3) {
                            $tanggalPeriksa = Carbon::createFromFormat('d/m/Y', $dateStr);
                        }
                    } else {
                        $tanggalPeriksa = Carbon::parse($dateStr);
                    }
                }
            } catch (\Exception $e) {
                $tanggalPeriksa = null;
            }
        }

        // Karena heading "Gula Darah" di-merge (G1:H1), Laravel Excel akan baca sebagai:
        // - Kolom G: 'gula_darah' (untuk option A/B/C)
        // - Kolom H: 'gula_darah_2' atau bisa juga key numerik
        // Kita cek semua kemungkinan key
        $optionGulaDarah = $row['gula_darah'] ?? null;
        $nilaiGulaDarah = $row['gula_darah_2'] ?? $row[7] ?? null; // Coba key 'gula_darah_2' atau index 7

        return new Kesehatan([
            'karyawan_id' => $karyawan->id,
            'batch' => $row['batch'] ?? null,
            'periode' => $periode,
            'tanggal_periksa' => $tanggalPeriksa,
            'berat_badan' => $row['berat_badan_kg'] ?? null,
            'tensi_darah' => $row['tensi_darah'] ?? null,
            'option_guladarah' => $optionGulaDarah,
            'gula_darah' => $nilaiGulaDarah,
            'asam_urat' => $row['asam_urat'] ?? null,
            'kolestrol' => $row['kolestrol'] ?? null,
            'status' => 0,
        ]);
    }

    public function rules(): array
    {
        return [
            'nama_karyawan' => 'nullable',
            'tanggal_periksa_ddmmyyyy' => 'nullable',
        ];
    }

    public function customValidationMessages()
    {
        return [
            'nama_karyawan.nullable' => 'Nama karyawan tidak boleh kosong',
            'tanggal_periksa_ddmmyyyy.nullable' => 'Tanggal periksa tidak boleh kosong',
        ];
    }

    public function headingRow(): int
    {
        return 1; // Heading ada di row 1
    }
}