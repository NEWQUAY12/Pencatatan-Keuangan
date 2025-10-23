<?php
session_start();
require 'includes/db.php';
date_default_timezone_set('Asia/Jakarta');

if (!isset($_SESSION['user_id'])) {
    die("Akses ditolak. Silakan login terlebih dahulu.");
}

$user_id = $_SESSION['user_id'];
$month = $_GET['month'] ?? null;
$year = $_GET['year'] ?? null;
$type_filter = $_GET['type'] ?? null;
$category_filter = $_GET['category'] ?? null;

if (!$month || !$year || !is_numeric($month) || !is_numeric($year)) {
    die("Parameter bulan dan tahun tidak valid.");
}

// Mengambil nama bulan dalam Bahasa Indonesia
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
$report_title .= "Bulan " . $monthName . ' ' . $year;


// Buat nama file dinamis
$fileName = $report_title . ".xls";

// Set header untuk memberitahu browser bahwa ini adalah file Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$fileName\"");

// 1. Ambil semua transaksi dengan filter yang sudah diterapkan
try {
    $stmt = $conn->prepare("SELECT * FROM transactions " . $where_clause . " ORDER BY date ASC");
    $stmt->execute($params);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Gagal mengambil data transaksi.");
}

// 2. Hitung total pendapatan dan pengeluaran untuk data yang difilter
$total_income = 0;
$total_expense = 0;
foreach ($transactions as $t) {
    if ($t['type'] === 'income') {
        $total_income += $t['amount'];
    } else {
        $total_expense += $t['amount'];
    }
}
$net_balance = $total_income - $total_expense;

// Mulai membuat konten Excel (dalam format tabel HTML)
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan</title>
    <style>
        /* Gaya dasar untuk memastikan keterbacaan di Excel */
        body { font-family: Arial, sans-serif; }
        h1, h3 { text-align: center; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #000; padding: 8px; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
    </style>
</head>
<body>
    <h1><?= htmlspecialchars($report_title) ?></h1>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Deskripsi</th>
                <th>Kategori</th>
                <th>Jenis</th>
                <th class="text-right">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($transactions)): ?>
                <?php 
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
                        <td class="text-center"><?= $no++ ?></td>
                        <td><?= htmlspecialchars(date('d-m-Y H:i', strtotime($row['date']))) ?></td>
                        <td><?= htmlspecialchars($clean_description) ?></td>
                        <td><?= htmlspecialchars($category_display) ?></td>
                        <td><?= $row['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran' ?></td>
                        <td class="text-right"><?= number_format($row['amount'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="text-center">Tidak ada transaksi yang cocok dengan filter yang dipilih.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <br><br>

    <h3>Ringkasan Bulan <?= $monthName . ' ' . $year ?></h3>
    <table>
        <thead>
            <tr>
                <?php if (!$type_filter || $type_filter === 'income'): ?>
                    <th class="text-right">Total Pemasukan</th>
                <?php endif; ?>
                <?php if (!$type_filter || $type_filter === 'expense'): ?>
                    <th class="text-right">Total Pengeluaran</th>
                <?php endif; ?>
                <?php if (!$type_filter): // Hanya tampilkan sisa jika kedua jenis ditampilkan ?>
                    <th class="text-right">Total Sisa</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <tr>
                <?php if (!$type_filter || $type_filter === 'income'): ?>
                    <td class="text-right font-bold"><?= number_format($total_income, 0, ',', '.') ?></td>
                <?php endif; ?>
                <?php if (!$type_filter || $type_filter === 'expense'): ?>
                    <td class="text-right font-bold"><?= number_format($total_expense, 0, ',', '.') ?></td>
                <?php endif; ?>
                <?php if (!$type_filter): ?>
                    <td class="text-right font-bold"><?= number_format($net_balance, 0, ',', '.') ?></td>
                <?php endif; ?>
            </tr>
        </tbody>
    </table>
</body>
</html>
<?php
exit();
?>