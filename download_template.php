<?php
require 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Set header
$sheet->setCellValue('A1', 'Tanggal (YYYY-MM-DD)');
$sheet->setCellValue('B1', 'Deskripsi');
$sheet->setCellValue('C1', 'Jumlah (Rp)');
$sheet->setCellValue('D1', 'Type (income/expense)');

// Set contoh data
$sheet->setCellValue('A2', '2025-09-11'); // Sesuaikan dengan tanggal saat ini
$sheet->setCellValue('B2', 'Gaji bulanan');
$sheet->setCellValue('C2', 5000000);
$sheet->setCellValue('D2', 'income');

// Tambahkan data validation untuk kolom Type
$validation = $sheet->getCell('D2')->getDataValidation();
$validation->setType(\PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST);
$validation->setFormula1('"income,expense"');
$validation->setAllowBlank(false);
$validation->setShowDropDown(true);

// Tambahkan sheet petunjuk
$instructionSheet = $spreadsheet->createSheet();
$instructionSheet->setTitle('Petunjuk');
$instructionSheet->setCellValue('A1', 'Instruksi Pengisian Templat:');
$instructionSheet->setCellValue('A2', '1. Kolom A: Masukkan tanggal dalam format YYYY-MM-DD atau DD/MM/YYYY.');
$instructionSheet->setCellValue('A3', '2. Kolom B: Masukkan deskripsi transaksi (maksimal 255 karakter).');
$instructionSheet->setCellValue('A4', '3. Kolom C: Masukkan jumlah dalam angka positif (contoh: 1500000 atau 1.500.000).');
$instructionSheet->setCellValue('A5', '4. Kolom D: Pilih tipe transaksi: "income" atau "expense".');
$instructionSheet->setCellValue('A6', '5. Jangan ubah nama kolom di baris pertama.');
$instructionSheet->setCellValue('A7', '6. Simpan file sebagai .xlsx atau .xls.');

// Set header untuk download
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="template_import.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
?>