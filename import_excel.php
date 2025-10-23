<?php
session_start();
require 'includes/db.php';
require 'vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Anda harus login untuk mengimpor data.";
    header("Location: index.php");
    exit;
}

if (isset($_POST['import_excel'])) {
    if (!isset($_FILES['excel_file']) || $_FILES['excel_file']['error'] != 0) {
        $_SESSION['error'] = "Gagal mengunggah file. Silakan coba lagi.";
        header("Location: import_excel.php");
        exit;
    }

    $fileName = $_FILES['excel_file']['tmp_name'];
    $fileExtension = strtolower(pathinfo($_FILES['excel_file']['name'], PATHINFO_EXTENSION));
    $allowedExtensions = ['xlsx', 'xls'];

    if (!in_array($fileExtension, $allowedExtensions)) {
        $_SESSION['error'] = "Format file tidak valid. Harap unggah file .xlsx atau .xls.";
        header("Location: import_excel.php");
        exit;
    }

    try {
        $spreadsheet = IOFactory::load($fileName);
        $sheetData = $spreadsheet->getActiveSheet()->toArray();
        $headers = array_map('trim', $sheetData[0]);

        // Validasi header
        $expectedHeaders = ['Tanggal (YYYY-MM-DD)', 'Deskripsi', 'Jumlah (Rp)', 'Type (income/expense)'];
        if (array_diff($expectedHeaders, $headers)) {
            $_SESSION['error'] = "Header file Excel tidak sesuai. Harap gunakan template yang benar.";
            header("Location: import_excel.php");
            exit;
        }

        $map = [
            'Tanggal (YYYY-MM-DD)' => 'date',
            'Deskripsi'            => 'description',
            'Jumlah (Rp)'          => 'amount',
            'Type (income/expense)' => 'type',
        ];

        $user_id = $_SESSION['user_id'];
        $imported_count = 0;
        $skipped_count = 0;
        $skipped_reasons = [];

        $conn->beginTransaction();
        $stmt = $conn->prepare("INSERT INTO transactions 
            (`date`, description, amount, type, user_id) 
            VALUES (:date, :description, :amount, :type, :user_id)");

        for ($i = 1; $i < count($sheetData); $i++) {
            $row = $sheetData[$i];
            if (empty(array_filter($row))) {
                $skipped_count++;
                $skipped_reasons[] = "Baris " . ($i + 1) . ": Baris kosong";
                continue;
            }

            $data = [
                'date'        => null,
                'description' => null,
                'amount'      => null,
                'type'        => null,
            ];

            foreach ($headers as $index => $header) {
                if (isset($map[$header])) {
                    $col = $map[$header];
                    $val = trim($row[$index] ?? '');

                    if ($col === 'date' && !empty($val)) {
                        if (is_numeric($val)) {
                            try {
                                $val = Date::excelToDateTimeObject($val)->format('Y-m-d H:i:s');
                            } catch (Exception $e) {
                                $val = null;
                            }
                        } else {
                            $date = DateTime::createFromFormat('d/m/Y', $val) ?: DateTime::createFromFormat('Y-m-d', $val);
                            $val = $date ? $date->format('Y-m-d H:i:s') : null;
                        }
                    }
                    if ($col === 'amount' && !empty($val)) {
                        $val = preg_replace('/[^0-9.]/', '', $val);
                        if (!is_numeric($val) || $val <= 0 || substr_count($val, '.') > 1) {
                            $val = null;
                        } else {
                            $val = (float)$val; // Ubah ke float untuk mendukung desimal
                        }
                    }
                    if ($col === 'type' && !empty($val)) {
                        $val = strtolower(trim($val));
                        if (!in_array($val, ['income', 'expense'])) {
                            $val = null;
                        }
                    }

                    $data[$col] = $val;
                }
            }

            if ($data['date'] && $data['amount'] !== null && $data['type'] && $user_id) {
                try {
                    $stmt->execute([
                        ':date'        => $data['date'],
                        ':description' => $data['description'] ?: 'Imported transaction',
                        ':amount'      => $data['amount'],
                        ':type'        => $data['type'],
                        ':user_id'     => $user_id,
                    ]);
                    $imported_count++;
                } catch (PDOException $e) {
                    $skipped_reasons[] = "Baris " . ($i + 1) . ": Gagal menyimpan ke database: " . $e->getMessage();
                    $skipped_count++;
                }
            } else {
                $skipped_reasons[] = "Baris " . ($i + 1) . ": Data tidak lengkap atau tidak valid (Tanggal: {$data['date']}, Jumlah: {$data['amount']}, Tipe: {$data['type']})";
                $skipped_count++;
            }
        }

        $conn->commit();

        if ($imported_count > 0) {
            $_SESSION['success'] = "Berhasil mengimpor {$imported_count} transaksi.";
            if ($skipped_count > 0) {
                $_SESSION['success'] .= "<br>Detail baris yang dilewati:<ul>";
                foreach ($skipped_reasons as $reason) {
                    $_SESSION['success'] .= "<li>$reason</li>";
                }
                $_SESSION['success'] .= "</ul>";
            }
        } else {
            $_SESSION['error'] = "Tidak ada data valid yang ditemukan untuk diimpor.";
            if ($skipped_count > 0) {
                $_SESSION['error'] .= "<br>Detail baris yang dilewati:<ul>";
                foreach ($skipped_reasons as $reason) {
                    $_SESSION['error'] .= "<li>$reason</li>";
                }
                $_SESSION['error'] .= "</ul>";
            }
        }
        header("Location: dashboard.php");
        exit;
    } catch (Exception $e) {
        $conn->rollBack();
        $_SESSION['error'] = "Error saat import: " . $e->getMessage();
        header("Location: import_excel.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Impor Transaksi dari Excel</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <div class="container mx-auto p-6">
        <h1 class="text-2xl font-bold mb-4">Impor Transaksi dari Excel</h1>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="bg-white p-6 rounded shadow">
            <div class="mb-4">
                <label for="excel_file" class="block text-sm font-medium text-gray-700">Pilih File Excel</label>
                <input type="file" name="excel_file" id="excel_file" accept=".xlsx,.xls" class="mt-1 block w-full">
            </div>
            <button type="submit" name="import_excel" class="bg-blue-500 text-white px-4 py-2 rounded">Impor</button>
            <a href="download_template.php" class="ml-4 text-blue-500">Unduh Template</a>
        </form>
    </div>
</body>
</html>