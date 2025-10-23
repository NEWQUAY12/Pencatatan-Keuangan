<?php
session_start();
require 'includes/db.php';
// Atur zona waktu default ke Waktu Indonesia Barat (WIB)
date_default_timezone_set('Asia/Jakarta');

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$month = $_GET['month'] ?? null;
$year = $_GET['year'] ?? null;
$type_filter = $_GET['type'] ?? null;
$category_filter = $_GET['category'] ?? null;


if (!$month || !$year) {
    die("Bulan dan tahun harus dipilih untuk mencetak laporan.");
}

$monthNames = [
    "Januari", "Februari", "Maret", "April", "Mei", "Juni",
    "Juli", "Agustus", "September", "Oktober", "November", "Desember"
];
$monthName = $monthNames[(int)$month - 1];

// === MEMBANGUN QUERY SECARA DINAMIS BERDASARKAN FILTER ===
$where_clause = "WHERE user_id = :user_id AND MONTH(date) = :month AND YEAR(date) = :year";
$params = [
    'user_id' => $user_id,
    'month' => $month,
    'year' => $year
];

// Menambahkan filter jenis (income/expense)
if ($type_filter && in_array($type_filter, ['income', 'expense'])) {
    $where_clause .= " AND type = :type";
    $params['type'] = $type_filter;
}

// Menambahkan filter kategori
if ($category_filter) {
    if ($category_filter === 'laundry') {
        $where_clause .= " AND description LIKE :category";
        $params['category'] = '%[Usaha Laundry]%';
    } elseif ($category_filter === 'sarana_tech') {
        $where_clause .= " AND description LIKE :category";
        $params['category'] = '%[Sarana Tech]%';
    } elseif ($category_filter === 'pribadi') {
        $where_clause .= " AND description NOT LIKE '%[Usaha Laundry]%' AND description NOT LIKE '%[Sarana Tech]%'";
    }
}

// Ambil transaksi dengan filter yang sudah diterapkan
$stmt = $conn->prepare("SELECT * FROM transactions " . $where_clause . " ORDER BY date ASC");
$stmt->execute($params);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);


// Hitung total berdasarkan data yang sudah difilter
$total_income = 0;
$total_expense = 0;
foreach ($transactions as $t) {
    if ($t['type'] === 'income') {
        $total_income += $t['amount'];
    } else {
        $total_expense += $t['amount'];
    }
}
$total_all = $total_income - $total_expense;


// Membuat judul laporan yang dinamis
$report_title = "Laporan ";
if ($type_filter === 'income') {
    $report_title .= "Pemasukan ";
} elseif ($type_filter === 'expense') {
    $report_title .= "Pengeluaran ";
} else {
    $report_title .= "Pendapatan & Pengeluaran ";
}

if ($category_filter) {
    if ($category_filter === 'laundry') $report_title .= "Usaha Laundry ";
    elseif ($category_filter === 'sarana_tech') $report_title .= "Sarana Tech ";
    elseif ($category_filter === 'pribadi') $report_title .= "Pribadi ";
}
$report_title .= "Pada Bulan " . $monthName . ' ' . $year;

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan - <?= $monthName . ' ' . $year ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background: #fff;
            color: #333;
        }
        h1, h3 {
            text-align: center;
            margin-bottom: 10px;
        }
        h1 {
            font-size: 1.5em;
        }
        h3 {
            font-size: 1.2em;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 0.9em;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 8px 12px;
            text-align: left;
        }
        th {
            background-color: #f4f4f4;
            text-align: center;
        }
        td.number, th.number {
            text-align: right;
        }
        .text-blue-600 { color: #2563eb; }
        .text-red-600 { color: #dc2626; }
        .bg-gray-100 { background-color: #f3f4f6; }
        .bg-gray-200 { background-color: #e5e7eb; }
        .rounded-lg { border-radius: 8px; }
        .shadow-md { box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .p-4 { padding: 1rem; }
        .mt-6 { margin-top: 1.5rem; }
        .footer {
            text-align: center;
            margin-top: 40px;
        }
        .no-print {
            display: block;
            margin-bottom: 10px;
        }
        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body onload="window.print()">
    <h1><?= htmlspecialchars($report_title) ?></h1>

    <table id="transactionsTable">
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Deskripsi</th>
                <th>Kategori</th>
                <th>Jenis</th>
                <th class="number">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            if ($transactions): 
                $no = 1;
                foreach ($transactions as $row): 
                    // Logika untuk memisahkan kategori dari deskripsi
                    $full_description = $row['description'];
                    $category_display = 'Pribadi';
                    $clean_description = $full_description;

                    if (strpos($full_description, '[Usaha Laundry]') !== false) {
                        $category_display = 'Usaha Laundry';
                        $clean_description = trim(str_replace('[Usaha Laundry]', '', $full_description));
                    } elseif (strpos($full_description, '[Sarana Tech]') !== false) {
                        $category_display = 'Sarana Tech';
                        $clean_description = trim(str_replace('[Sarana Tech]', '', $full_description));
                    }
            ?>
                <tr>
                    <td style="text-align: center;"><?= $no++ ?></td>
                    <td><?= htmlspecialchars(date('d-m-Y H:i', strtotime($row['date']))) ?></td>
                    <td><?= htmlspecialchars($clean_description) ?></td>
                    <td><?= htmlspecialchars($category_display) ?></td>
                    <td class="<?= $row['type'] === 'income' ? 'text-blue-600' : 'text-red-600' ?>">
                        <?= $row['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran' ?>
                    </td>
                    <td class="number">Rp<?= number_format($row['amount'], 0, ',', '.') ?></td>
                </tr>
            <?php 
                endforeach; 
            else: 
            ?>
                <tr><td colspan="6" style="text-align: center;">Tidak ada transaksi yang cocok dengan filter yang dipilih.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="mt-6 p-4 bg-gray-100 rounded-lg shadow-md">
        <h3>Ringkasan Bulan <?= $monthName . ' ' . $year ?></h3>
        <table>
            <thead class="bg-gray-200">
                <tr>
                    <?php if (!$type_filter || $type_filter === 'income'): ?>
                        <th class="number">Total Pemasukan</th>
                    <?php endif; ?>
                    <?php if (!$type_filter || $type_filter === 'expense'): ?>
                        <th class="number">Total Pengeluaran</th>
                    <?php endif; ?>
                    <?php if (!$type_filter): // Hanya tampilkan sisa jika kedua jenis ditampilkan ?>
                        <th class="number">Total Sisa</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <?php if (!$type_filter || $type_filter === 'income'): ?>
                        <td class="number">Rp<?= number_format($total_income, 0, ',', '.') ?></td>
                    <?php endif; ?>
                     <?php if (!$type_filter || $type_filter === 'expense'): ?>
                        <td class="number">Rp<?= number_format($total_expense, 0, ',', '.') ?></td>
                    <?php endif; ?>
                    <?php if (!$type_filter): ?>
                        <td class="number">Rp<?= number_format($total_all, 0, ',', '.') ?></td>
                    <?php endif; ?>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="footer">
        <p class="no-print">
            <button onclick="window.close()">Tutup Halaman</button>
        </p>
        <p>&copy; <?= date('Y') ?> Laporan Keuangan Sarana Tech</p>
    </div>
</body>
</html>