<?php
session_start();
// Atur zona waktu default ke Waktu Indonesia Barat (WIB)
date_default_timezone_set('Asia/Jakarta');

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require 'includes/db.php';

$user_id = $_SESSION['user_id'];
$items_per_page = 15;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $items_per_page;

// Ambil filter
$type_filter = $_GET['type'] ?? null;
$month_filter = $_GET['month'] ?? null;
$year_filter = $_GET['year'] ?? null;
$category_filter = $_GET['category'] ?? null; // Filter kategori baru

// Validasi tipe
if ($type_filter && !in_array($type_filter, ['income', 'expense'])) {
    die("Filter tipe tidak valid.");
}

// ===== QUERY DATA TRANSAKSI =====
$where = "WHERE user_id = :user_id";
$params = ['user_id' => $user_id];

if ($type_filter) {
    $where .= " AND type = :type";
    $params['type'] = $type_filter;
}
if ($month_filter && $year_filter) {
    $where .= " AND MONTH(date) = :month AND YEAR(date) = :year";
    $params['month'] = $month_filter;
    $params['year'] = $year_filter;
}

// Tambahkan logika filter kategori
if ($category_filter) {
    if ($category_filter === 'laundry') {
        $where .= " AND description LIKE :category";
        $params['category'] = '%[Usaha Laundry]%';
    } elseif ($category_filter === 'sarana_tech') {
        $where .= " AND description LIKE :category";
        $params['category'] = '%[Sarana Tech]%';
    } elseif ($category_filter === 'pribadi') {
        $where .= " AND description NOT LIKE '%[Usaha Laundry]%' AND description NOT LIKE '%[Sarana Tech]%'";
    }
}


$query = "SELECT * FROM transactions $where ORDER BY date DESC, id DESC LIMIT $items_per_page OFFSET $offset";

try {
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error in transactions query: " . $e->getMessage());
    die("Terjadi kesalahan saat mengambil data transaksi.");
}

// ===== QUERY TOTAL ROWS UNTUK PAGINATION DAN STATS =====
$total_query = "SELECT COUNT(*) FROM transactions $where";

try {
    $total_stmt = $conn->prepare($total_query);
    $total_stmt->execute($params);
    $total_rows = $total_stmt->fetchColumn();
    $totalPages = ceil($total_rows / $items_per_page);
} catch (PDOException $e) {
    error_log("Error in total query: " . $e->getMessage());
    die("Terjadi kesalahan saat menghitung total transaksi.");
}

// ===== TOTAL PER BULAN =====
try {
    $monthly_query = "
    SELECT 
        DATE_FORMAT(date, '%Y-%m') AS month, 
        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) AS total_income,
        SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) AS total_expense,
        (SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) - SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END)) AS total_amount
    FROM transactions 
    WHERE user_id = :user_id 
    GROUP BY month 
    ORDER BY month DESC";

    
    $monthly_stmt = $conn->prepare($monthly_query);
    $monthly_stmt->execute(['user_id' => $user_id]);
    $monthlyTotals = $monthly_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error in monthly total query: " . $e->getMessage());
    die("Terjadi kesalahan saat menghitung total per bulan.");
}

// ===== TOTAL PER TAHUN =====
try {
    $yearly_query = "
    SELECT 
        YEAR(date) AS year, 
        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) AS total_income,
        SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) AS total_expense,
        (SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) - SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END)) AS total_amount
    FROM transactions 
    WHERE user_id = :user_id 
    GROUP BY year 
    ORDER BY year DESC";

    $yearly_stmt = $conn->prepare($yearly_query);
    $yearly_stmt->execute(['user_id' => $user_id]);
    $yearlyTotals = $yearly_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error in yearly total query: " . $e->getMessage());
    die("Terjadi kesalahan saat menghitung total per tahun.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <title>Daftar Transaksi - Finance Manager</title>
</head>
<body class="bg-gradient-to-br from-emerald-50 to-green-100 min-h-screen">
    <div class="flex flex-col lg:flex-row h-full lg:h-screen">
        <div class="hidden lg:block lg:w-1/4">
            <?php include 'includes/sidebar.php'; ?>
        </div>

        <main class="flex-1 overflow-y-auto bg-emerald-50/50">
            <header class="bg-white/80 backdrop-blur-sm shadow-sm p-6 border-b border-green-200">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold bg-gradient-to-r from-emerald-800 to-green-900 bg-clip-text text-transparent">
                            Daftar Transaksi
                        </h1>
                        <p class="text-slate-600 mt-1">
                            Kelola dan pantau semua transaksi keuangan Anda
                        </p>
                    </div>
                    
                    <div class="flex items-center space-x-4">
                        <div class="text-right">
                            <p class="text-sm text-slate-600">Total Transaksi</p>
                            <p class="text-lg font-bold text-slate-800"><?= $total_rows ?> item</p>
                        </div>
                        <div class="w-12 h-12 bg-gradient-to-r from-emerald-500 to-green-600 rounded-full flex items-center justify-center">
                            <i class="fas fa-list text-white"></i>
                        </div>
                    </div>
                </div>
            </header>

            <div class="p-6">
                <div class="max-w-7xl mx-auto space-y-6">
                    <?php if (isset($_SESSION['success_message'])): ?>
                        <div class="bg-gradient-to-r from-green-50 to-emerald-50 border border-green-200 text-green-700 p-4 rounded-2xl shadow-lg animate-bounce">
                            <div class="flex items-center">
                                <div class="w-8 h-8 bg-green-500 rounded-full flex items-center justify-center mr-3">
                                    <i class="fas fa-check text-white text-sm"></i>
                                </div>
                                <div>
                                    <p class="font-semibold">Berhasil!</p>
                                    <p class="text-sm"><?= $_SESSION['success_message'] ?></p>
                                </div>
                            </div>
                        </div>
                        <?php unset($_SESSION['success_message']); ?>
                    <?php endif; ?>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                        <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg border border-white/20 p-6 hover:shadow-xl transition-all duration-300">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-slate-600 text-sm font-medium">Total Transaksi</p>
                                    <p class="text-2xl font-bold text-slate-800 mt-1"><?= $total_rows ?></p>
                                    <p class="text-slate-500 text-xs mt-1">Sesuai filter</p>
                                </div>
                                <div class="w-12 h-12 bg-gradient-to-r from-emerald-500 to-green-600 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-receipt text-white"></i>
                                </div>
                            </div>
                        </div>

                        <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg border border-white/20 p-6 hover:shadow-xl transition-all duration-300">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-slate-600 text-sm font-medium">Pemasukan</p>
                                    <?php
                                    $income_count_query = "SELECT COUNT(*) FROM transactions $where AND type = 'income'";
                                    $income_count_stmt = $conn->prepare($income_count_query);
                                    $income_count_stmt->execute($params);
                                    $income_count = $income_count_stmt->fetchColumn();
                                    ?>
                                    <p class="text-2xl font-bold text-green-600 mt-1"><?= $income_count ?></p>
                                    <p class="text-green-500 text-xs mt-1">Transaksi</p>
                                </div>
                                <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-emerald-500 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-arrow-up text-white"></i>
                                </div>
                            </div>
                        </div>

                        <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg border border-white/20 p-6 hover:shadow-xl transition-all duration-300">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-slate-600 text-sm font-medium">Pengeluaran</p>
                                    <?php
                                    $expense_count_query = "SELECT COUNT(*) FROM transactions $where AND type = 'expense'";
                                    $expense_count_stmt = $conn->prepare($expense_count_query);
                                    $expense_count_stmt->execute($params);
                                    $expense_count = $expense_count_stmt->fetchColumn();
                                    ?>
                                    <p class="text-2xl font-bold text-red-600 mt-1"><?= $expense_count ?></p>
                                    <p class="text-red-500 text-xs mt-1">Transaksi</p>
                                </div>
                                <div class="w-12 h-12 bg-gradient-to-r from-red-500 to-pink-500 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-arrow-down text-white"></i>
                                </div>
                            </div>
                        </div>

                        <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg border border-white/20 p-6 hover:shadow-xl transition-all duration-300">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-slate-600 text-sm font-medium">Saldo Bulan Ini</p>
                                    <?php 
                                    $current_month = date('m');
                                    $current_year = date('Y');
                                    $net_query = "SELECT 
                                        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) - SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) AS net_amount
                                        FROM transactions WHERE user_id = :user_id AND MONTH(date) = :month AND YEAR(date) = :year";
                                    $net_stmt = $conn->prepare($net_query);
                                    $net_stmt->execute(['user_id' => $user_id, 'month' => $current_month, 'year' => $current_year]);
                                    $netAmount = $net_stmt->fetchColumn() ?? 0;
                                    ?>
                                    <p class="text-2xl font-bold <?= $netAmount >= 0 ? 'text-green-600' : 'text-red-600' ?> mt-1">
                                        Rp <?= number_format($netAmount, 0, ',', '.') ?>
                                    </p>
                                    <p class="<?= $netAmount >= 0 ? 'text-green-500' : 'text-red-500' ?> text-xs mt-1">
                                        <?= date('F Y') ?>
                                    </p>
                                </div>
                                <div class="w-12 h-12 bg-gradient-to-r from-teal-500 to-cyan-500 rounded-xl flex items-center justify-center">
                                    <i class="fas fa-wallet text-white"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg border border-white/20 p-6">
                        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
                            <div>
                                <h2 class="text-xl font-bold text-slate-800 mb-2">Filter & Aksi</h2>
                                <p class="text-slate-600 text-sm">Saring transaksi atau cetak laporan</p>
                            </div>
                            
                            <div class="flex flex-wrap gap-3">
                                <div class="flex bg-slate-100 rounded-xl p-1">
                                    <a href="transactions.php" class="px-4 py-2 rounded-lg transition-all duration-300 <?= !$type_filter ? 'bg-white shadow-md text-slate-800' : 'text-slate-600 hover:text-slate-800' ?>">
                                        <i class="fas fa-list mr-2"></i>Semua
                                    </a>
                                    <a href="?type=income" class="px-4 py-2 rounded-lg transition-all duration-300 <?= $type_filter == 'income' ? 'bg-green-500 text-white shadow-md' : 'text-slate-600 hover:text-slate-800' ?>">
                                        <i class="fas fa-arrow-up mr-2"></i>Pemasukan
                                    </a>
                                    <a href="?type=expense" class="px-4 py-2 rounded-lg transition-all duration-300 <?= $type_filter == 'expense' ? 'bg-red-500 text-white shadow-md' : 'text-slate-600 hover:text-slate-800' ?>">
                                        <i class="fas fa-arrow-down mr-2"></i>Pengeluaran
                                    </a>
                                </div>

                                <div class="flex gap-2">
                                    <select id="categoryFilter" class="px-4 py-2 border-2 border-slate-200 rounded-xl focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100 transition-all duration-300 bg-white/50 backdrop-blur-sm">
                                        <option value="">Semua Kategori</option>
                                        <option value="pribadi" <?= ($category_filter == 'pribadi') ? 'selected' : '' ?>>Pribadi</option>
                                        <option value="laundry" <?= ($category_filter == 'laundry') ? 'selected' : '' ?>>Usaha Laundry</option>
                                        <option value="sarana_tech" <?= ($category_filter == 'sarana_tech') ? 'selected' : '' ?>>Sarana Tech</option>
                                    </select>

                                    <select id="monthFilter" class="px-4 py-2 border-2 border-slate-200 rounded-xl focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100 transition-all duration-300 bg-white/50 backdrop-blur-sm">
                                        <option value="">Semua Bulan</option>
                                        <?php
                                        for ($m = 1; $m <= 12; $m++) {
                                            $monthValue = str_pad($m, 2, '0', STR_PAD_LEFT);
                                            $selected = ($month_filter == $monthValue) ? 'selected' : '';
                                            $monthName = date('F', mktime(0, 0, 0, $m, 1));
                                            echo "<option value='$monthValue' $selected>$monthName</option>";
                                        }
                                        ?>
                                    </select>

                                    <select id="yearFilter" class="px-4 py-2 border-2 border-slate-200 rounded-xl focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100 transition-all duration-300 bg-white/50 backdrop-blur-sm">
                                        <option value="">Semua Tahun</option>
                                        <?php
                                        $currentYear = date('Y');
                                        for ($year = $currentYear; $year >= $currentYear - 5; $year--) {
                                            $selected = ($year_filter == $year) ? 'selected' : '';
                                            echo "<option value='$year' $selected>$year</option>";
                                        }
                                        ?>
                                    </select>
                                </div>

                                <div class="flex gap-2">
                                    <button onclick="filterTransactions()" class="px-6 py-2 bg-gradient-to-r from-emerald-500 to-green-600 hover:from-emerald-600 hover:to-green-700 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 flex items-center">
                                        <i class="fas fa-filter mr-2"></i>Filter
                                    </button>
                                    
                                    <button onclick="printTransactions()" class="px-6 py-2 bg-gradient-to-r from-blue-500 to-indigo-500 hover:from-blue-600 hover:to-indigo-600 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 flex items-center">
                                        <i class="fas fa-print mr-2"></i>Cetak
                                    </button>
                                    
                                    <button onclick="exportToExcel()" class="px-6 py-2 bg-gradient-to-r from-green-500 to-emerald-600 hover:from-green-600 hover:to-emerald-700 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 flex items-center">
                                        <i class="fas fa-file-excel mr-2"></i>Excel
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg border border-white/20 overflow-hidden">
                        <div class="p-6 border-b border-green-200">
                            <h2 class="text-xl font-bold text-slate-800">Daftar Transaksi</h2>
                            <p class="text-slate-600 text-sm mt-1">Menampilkan <?= count($transactions) ?> dari <?= $total_rows ?> transaksi</p>
                        </div>

                        <div class="overflow-x-auto">
                            <table id="transactionsTable" class="w-full text-sm">
                                <thead class="bg-slate-100 text-slate-600 uppercase">
                                    <tr>
                                        <th class="px-4 py-3 text-left">No</th>
                                        <th class="px-4 py-3 text-left">Tanggal</th>
                                        <th class="px-4 py-3 text-left">Deskripsi</th>
                                        <th class="px-4 py-3 text-left">Kategori</th>
                                        <th class="px-4 py-3 text-left">Jenis</th>
                                        <th class="px-4 py-3 text-right">Jumlah</th>
                                        <th class="px-4 py-3 text-center print:hidden">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php 
                                $no = $offset + 1;
                                if (count($transactions) > 0): 
                                    foreach ($transactions as $transaction): 
                                        // Logika untuk memisahkan kategori dari deskripsi
                                        $description = $transaction['description'];
                                        $category_display = 'Pribadi';
                                        $category_class = 'bg-gray-100 text-gray-800';

                                        if (strpos($description, '[Usaha Laundry]') !== false) {
                                            $category_display = 'Usaha Laundry';
                                            $category_class = 'bg-blue-100 text-blue-800';
                                            $description = trim(str_replace('[Usaha Laundry]', '', $description));
                                        } elseif (strpos($description, '[Sarana Tech]') !== false) {
                                            $category_display = 'Sarana Tech';
                                            $category_class = 'bg-purple-100 text-purple-800';
                                            $description = trim(str_replace('[Sarana Tech]', '', $description));
                                        }
                                ?>
                                    <tr class="border-b border-slate-100">
                                        <td class="px-4 py-3"><?= $no++ ?></td>
                                        <td class="px-4 py-3 text-slate-600"><?= date('d M Y, H:i', strtotime($transaction['date'])) ?></td>
                                        <td class="px-4 py-3 text-slate-800 font-medium"><?= htmlspecialchars($description) ?></td>
                                        <td class="px-4 py-3">
                                             <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $category_class ?>">
                                                <?= $category_display ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $transaction['type'] == 'income' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                                <?= ucfirst($transaction['type']) ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right font-semibold <?= $transaction['type'] == 'income' ? 'text-green-600' : 'text-red-600' ?>">
                                            Rp<?= number_format($transaction['amount'], 0, ',', '.') ?>
                                        </td>
                                        <td class="px-4 py-3 flex space-x-4 justify-center print:hidden">
                                            <a href="detail_transaction.php?id=<?= $transaction['id'] ?>" class="text-emerald-600 hover:text-emerald-700"><i class="fas fa-eye"></i></a>
                                            <a href="edit_transaction.php?id=<?= $transaction['id'] ?>" class="text-amber-500 hover:text-amber-600"><i class="fas fa-edit"></i></a>
                                            <a href="delete_transaction.php?id=<?= $transaction['id'] ?>" class="text-red-500 hover:text-red-600" onclick="return confirm('Apakah Anda yakin ingin menghapus data ini?');"><i class="fas fa-trash"></i></a>
                                        </td>
                                    </tr>
                                <?php 
                                    endforeach; 
                                else: 
                                ?>
                                    <tr>
                                        <td colspan="7" class="px-4 py-6 text-center text-slate-500">Tidak ada transaksi yang cocok dengan filter yang dipilih.</td>
                                    </tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="px-6 py-4 border-t border-green-200">
                            <div class="flex items-center justify-between">
                                <div class="text-sm text-slate-600">
                                    Halaman <?= $page ?> dari <?= $totalPages ?>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <?php if ($totalPages > 1): ?>
                                        <?php if ($page > 1): ?>
                                            <a href="?page=<?= $page - 1 ?>&type=<?= urlencode($type_filter) ?>&category=<?= urlencode($category_filter) ?>&month=<?= urlencode($month_filter) ?>&year=<?= urlencode($year_filter) ?>" class="px-4 py-2 bg-white border border-slate-200 rounded-lg text-slate-600 hover:bg-slate-50 transition-all duration-300 flex items-center">
                                                <i class="fas fa-chevron-left mr-2"></i>Sebelumnya
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($page < $totalPages): ?>
                                            <a href="?page=<?= $page + 1 ?>&type=<?= urlencode($type_filter) ?>&category=<?= urlencode($category_filter) ?>&month=<?= urlencode($month_filter) ?>&year=<?= urlencode($year_filter) ?>" class="px-4 py-2 bg-white border border-slate-200 rounded-lg text-slate-600 hover:bg-slate-50 transition-all duration-300 flex items-center">
                                                Selanjutnya<i class="fas fa-chevron-right ml-2"></i>
                                            </a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="totalPerBulan" class="mt-6 p-6 bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg border border-white/20">
                        <h3 class="text-xl font-bold mb-4 text-slate-800">Ringkasan per Bulan</h3>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="bg-slate-100 text-slate-600 uppercase">
                                    <tr>
                                        <th class="px-4 py-3 text-left">Bulan</th>
                                        <th class="px-4 py-3 text-right">Pemasukan</th>
                                        <th class="px-4 py-3 text-right">Pengeluaran</th>
                                        <th class="px-4 py-3 text-right">Saldo Akhir</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($monthlyTotals as $monthData): ?>
                                        <tr class="border-b border-slate-100">
                                            <td class="px-4 py-3 text-slate-800 font-medium"><?= date("F Y", strtotime($monthData['month'] . "-01")) ?></td>
                                            <td class="px-4 py-3 text-right font-semibold text-green-600">Rp<?= number_format($monthData['total_income'], 0, ',', '.') ?></td>
                                            <td class="px-4 py-3 text-right font-semibold text-red-600">Rp<?= number_format($monthData['total_expense'], 0, ',', '.') ?></td>
                                            <td class="px-4 py-3 text-right font-bold <?= $monthData['total_amount'] >= 0 ? 'text-slate-800' : 'text-red-600' ?>">Rp<?= number_format($monthData['total_amount'], 0, ',', '.') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div id="totalPerTahun" class="mt-6 p-6 bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg border border-white/20">
                        <h3 class="text-xl font-bold mb-4 text-slate-800">Ringkasan per Tahun</h3>
                        <div class="overflow-x-auto">
                             <table class="w-full text-sm">
                                <thead class="bg-slate-100 text-slate-600 uppercase">
                                    <tr>
                                        <th class="px-4 py-3 text-left">Tahun</th>
                                        <th class="px-4 py-3 text-right">Pemasukan</th>
                                        <th class="px-4 py-3 text-right">Pengeluaran</th>
                                        <th class="px-4 py-3 text-right">Saldo Akhir</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($yearlyTotals as $yearData): ?>
                                        <tr class="border-b border-slate-100">
                                            <td class="px-4 py-3 text-slate-800 font-medium"><?= htmlspecialchars($yearData['year']) ?></td>
                                            <td class="px-4 py-3 text-right font-semibold text-green-600">Rp<?= number_format($yearData['total_income'], 0, ',', '.') ?></td>
                                            <td class="px-4 py-3 text-right font-semibold text-red-600">Rp<?= number_format($yearData['total_expense'], 0, ',', '.') ?></td>
                                            <td class="px-4 py-3 text-right font-bold <?= $yearData['total_amount'] >= 0 ? 'text-slate-800' : 'text-red-600' ?>">Rp<?= number_format($yearData['total_amount'], 0, ',', '.') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        function filterTransactions() {
            const month = document.getElementById('monthFilter').value;
            const year = document.getElementById('yearFilter').value;
            const category = document.getElementById('categoryFilter').value;
            const urlParams = new URLSearchParams(window.location.search);
            const type = urlParams.get('type');
            
            let url = 'transactions.php?';
            if (type) url += 'type=' + encodeURIComponent(type) + '&';
            if (category) url += 'category=' + encodeURIComponent(category) + '&';
            if (month) url += 'month=' + encodeURIComponent(month) + '&';
            if (year) url += 'year=' + encodeURIComponent(year) + '&';
            
            window.location.href = url.replace(/&$/, '');
        }

        function printTransactions() {
            const month = document.getElementById("monthFilter").value;
            const year = document.getElementById("yearFilter").value;
            const category = document.getElementById('categoryFilter').value;
            const urlParams = new URLSearchParams(window.location.search);
            const type = urlParams.get('type');

            if (!month || !year) {
                alert('Pilih bulan dan tahun terlebih dahulu untuk mencetak laporan.');
                return;
            }

            // Membangun URL dengan semua filter yang ada
            let url = `cetak.php?month=${month}&year=${year}`;
            if (type) {
                url += `&type=${encodeURIComponent(type)}`;
            }
            if (category) {
                url += `&category=${encodeURIComponent(category)}`;
            }
            window.open(url, '_blank');
        }

        function exportToExcel() {
            const month = document.getElementById("monthFilter").value;
            const year = document.getElementById("yearFilter").value;
            const category = document.getElementById('categoryFilter').value;
            const urlParams = new URLSearchParams(window.location.search);
            const type = urlParams.get('type');

            if (!month || !year) {
                alert('Pilih bulan dan tahun terlebih dahulu untuk mengekspor ke Excel.');
                return;
            }
            
            // Membangun URL dengan semua filter yang ada
            let url = `export_excel.php?month=${month}&year=${year}`;
            if (type) {
                url += `&type=${encodeURIComponent(type)}`;
            }
            if (category) {
                url += `&category=${encodeURIComponent(category)}`;
            }
            window.open(url, '_blank');
        }
    </script>

    <style>
        tbody tr:hover {
            background-color: rgba(16, 185, 129, 0.05);
        }
    </style>
</body>
</html>