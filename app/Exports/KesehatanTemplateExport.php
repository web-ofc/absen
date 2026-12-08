<?php

namespace App\Exports;

use App\Models\Karyawan;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class KesehatanTemplateExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new KaryawanListSheet(),
            new KesehatanTemplateSheet(),
        ];
    }
}

// Sheet 1: Daftar Karyawan
class KaryawanListSheet implements 
    \Maatwebsite\Excel\Concerns\FromCollection,
    \Maatwebsite\Excel\Concerns\WithTitle,
    \Maatwebsite\Excel\Concerns\WithHeadings,
    \Maatwebsite\Excel\Concerns\WithStyles,
    \Maatwebsite\Excel\Concerns\WithColumnWidths
{
    public function collection()
    {
        return Karyawan::orderBy('nama_lengkap')
            ->get()
            ->map(function($karyawan, $index) {
                return [
                    'no' => $index + 1,
                    'nama_lengkap' => $karyawan->nama_lengkap,
                    'gol_darah' => $karyawan->gol_darah,
                    'jenis_kelamin' => $karyawan->jenis_kelamin ? ($karyawan->jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan') : null,
                ];
            });
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama Lengkap',
            'Golongan Darah',
            'Jenis Kelamin',
        ];
    }

    public function title(): string
    {
        return 'Daftar Karyawan';
    }

    public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 12],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4']
                ],
                'font' => ['color' => ['rgb' => 'FFFFFF'], 'bold' => true],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                ],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 8,
            'B' => 30,
            'C' => 15,
            'D' => 15,
        ];
    }
}

// Sheet 2: Template Input Data Kesehatan
class KesehatanTemplateSheet implements 
    \Maatwebsite\Excel\Concerns\FromArray,
    \Maatwebsite\Excel\Concerns\WithTitle,
    \Maatwebsite\Excel\Concerns\WithStyles,
    \Maatwebsite\Excel\Concerns\WithColumnWidths,
    \Maatwebsite\Excel\Concerns\WithEvents
{
    public function array(): array
    {
        return [
            // Row 1-5: Headers & sub-headers (akan di-set manual di styles)
            ['', '', '', '', '', '', '', '', '', ''],
            ['', '', '', '', '', '', '', '', '', ''],
            ['', '', '', '', '', '', '', '', '', ''],
            ['', '', '', '', '', '', '', '', '', ''],
            ['', '', '', '', '', '', '', '', '', ''],
            // Row 6: Contoh data
            ['(Pilih dari dropdown)', 'Batch 1', '11/2024', '18/11/2024', '65.5', '120/80', 'A', '95', '5.5', '180'],
            // Row 7: Warning
            ['Hapus baris contoh ini sebelum import!', '', '', '', '', '', '', '', '', ''],
        ];
    }

    public function title(): string
    {
        return 'Template Data Kesehatan';
    }

    public function styles(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet)
    {
        // ==================== MERGE CELLS ====================
        // Merge A1:A5 untuk "Nama Karyawan"
        $sheet->mergeCells('A1:A5');
        $sheet->setCellValue('A1', 'Nama Karyawan');
        
        // Merge B1:B5 untuk "Batch"
        $sheet->mergeCells('B1:B5');
        $sheet->setCellValue('B1', 'Batch');
        
        // Merge C1:C5 untuk "Periode (MM/YYYY)"
        $sheet->mergeCells('C1:C5');
        $sheet->setCellValue('C1', 'Periode (MM/YYYY)');
        
        // Merge D1:D5 untuk "Tanggal Periksa (DD/MM/YYYY)"
        $sheet->mergeCells('D1:D5');
        $sheet->setCellValue('D1', 'Tanggal Periksa (DD/MM/YYYY)');
        
        // Merge E1:E5 untuk "Berat Badan (kg)"
        $sheet->mergeCells('E1:E5');
        $sheet->setCellValue('E1', 'Berat Badan (kg)');
        
        // Merge G1:H1 untuk "Gula Darah"
        $sheet->mergeCells('G1:H1');
        $sheet->setCellValue('G1', 'Gula Darah');
        
        // Merge J2:J5 untuk himbauan Kolestrol
        $sheet->mergeCells('J2:J5');

        // ==================== HEADER ROW 1 ====================
        $sheet->setCellValue('F1', 'Tensi Darah');
        $sheet->setCellValue('I1', 'Asam Urat');
        $sheet->setCellValue('J1', 'Kolestrol');

        // ==================== SUB-HEADERS F (Tensi Darah) ====================
        $sheet->setCellValue('F2', 'Normal : ≤ 120/80 mmHg');
        $sheet->setCellValue('F3', 'Pra Hiper : 120 - 129/80 mmHg');
        $sheet->setCellValue('F4', 'Hiper 1 : 130-139/80-90 mmHg');
        $sheet->setCellValue('F5', 'Hiper 2 : 140/90 mmHg / lebih tinggi');

        // ==================== SUB-HEADERS G (Option Gula Darah) ====================
        // Merge G:H untuk himbauan option
        $sheet->mergeCells('G2:H2');
        $sheet->setCellValue('G2', 'A. Puasa : 70-110 mg/dl');
        
        // Option B di-merge kebawah (G3:H4)
        $sheet->mergeCells('G3:H4');
        $sheet->setCellValue('G3', 'B. 2jam Sesudah Makan' . "\n" . '110/150 mg/dl');
        
        $sheet->mergeCells('G5:H5');
        $sheet->setCellValue('G5', 'C. Acak : 70-125 mg/dl');

        // ==================== SUB-HEADERS I (Asam Urat) ====================
        $sheet->mergeCells('I2:I3');
        $sheet->setCellValue('I2', 'L : ≤ 7mg/dl');
        
        $sheet->mergeCells('I4:I5');
        $sheet->setCellValue('I4', 'P : ≤ 5mg/dl');

        // ==================== SUB-HEADERS J (Kolestrol) ====================
        $sheet->setCellValue('J2', '≤ 200 mg/dl');

        // ==================== STYLING HEADER AREA (A1:J5) ====================
        // Style untuk kolom A-E yang di-merge (header utama)
        $sheet->getStyle('A1:E5')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '000000']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FFFFFF']
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ]);

        // Style untuk F1, G1:H1, I1, J1 (header row 1)
        $sheet->getStyle('F1:J1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '000000']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FFFFFF']
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ],
        ]);

        // Style untuk sub-headers F2:J5 (himbauan)
        $sheet->getStyle('F2:J5')->applyFromArray([
            'font' => ['size' => 9, 'color' => ['rgb' => '000000']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FFFFFF']
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);

        // ==================== STYLING EXAMPLE ROW (Row 6) ====================
        $sheet->getStyle('A6:J6')->applyFromArray([
            'font' => ['italic' => true, 'color' => ['rgb' => '000000'], 'size' => 9],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FFFFFF']
            ],
        ]);

        // ==================== STYLING WARNING ROW (Row 7) ====================
        $sheet->mergeCells('A7:J7');
        $sheet->getStyle('A7')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FF0000'], 'size' => 10],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
            ],
        ]);

        // ==================== BORDERS ====================
        // Border untuk seluruh header area A1:J5
        $sheet->getStyle('A1:J5')->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        // Border untuk example row
        $sheet->getStyle('A6:J6')->getBorders()->getAllBorders()
            ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

        return [];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 25,
            'B' => 15,
            'C' => 20,
            'D' => 25,
            'E' => 18,
            'F' => 25,
            'G' => 22,
            'H' => 18,
            'I' => 18,
            'J' => 18,
        ];
    }

    public function registerEvents(): array
    {
        return [
            \Maatwebsite\Excel\Events\AfterSheet::class => function(\Maatwebsite\Excel\Events\AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                
                // Get all karyawan names
                $karyawans = Karyawan::orderBy('nama_lengkap')->pluck('nama_lengkap')->toArray();
                
                // Dropdown untuk Nama Karyawan (A8:A1000)
                // Mulai dari row 8 karena row 1-5 header, row 6 contoh, row 7 warning
                $validationNama = $sheet->getCell('A8')->getDataValidation();
                $validationNama->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
                $validationNama->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
                $validationNama->setAllowBlank(false);
                $validationNama->setShowInputMessage(true);
                $validationNama->setShowErrorMessage(true);
                $validationNama->setShowDropDown(true);
                $validationNama->setErrorTitle('Input error');
                $validationNama->setError('Pilih nama karyawan dari dropdown');
                $validationNama->setPromptTitle('Pilih Karyawan');
                $validationNama->setPrompt('Pilih nama karyawan dari daftar');
                $validationNama->setFormula1('"' . implode(',', $karyawans) . '"');
                
                // Apply validation nama karyawan
                for ($i = 8; $i <= 1000; $i++) {
                    $sheet->getCell('A' . $i)->setDataValidation(clone $validationNama);
                }

                // Dropdown untuk Option Gula Darah (G8:G1000)
                $validationGulaDarah = $sheet->getCell('G8')->getDataValidation();
                $validationGulaDarah->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
                $validationGulaDarah->setErrorStyle(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::STYLE_INFORMATION);
                $validationGulaDarah->setAllowBlank(true);
                $validationGulaDarah->setShowInputMessage(true);
                $validationGulaDarah->setShowErrorMessage(true);
                $validationGulaDarah->setShowDropDown(true);
                $validationGulaDarah->setErrorTitle('Input error');
                $validationGulaDarah->setError('Pilih option A, B, atau C');
                $validationGulaDarah->setPromptTitle('Option Gula Darah');
                $validationGulaDarah->setPrompt('A = Puasa, B = 2jam Sesudah Makan, C = Acak');
                $validationGulaDarah->setFormula1('"A,B,C"');
                
                // Apply validation option gula darah
                for ($i = 8; $i <= 1000; $i++) {
                    $sheet->getCell('G' . $i)->setDataValidation(clone $validationGulaDarah);
                }
            },
        ];
    }
}