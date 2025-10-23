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
$current_month = date('m');
$current_year = date('Y');

try {
    // Current month data
    $stmt_income = $conn->prepare("SELECT SUM(amount) AS total FROM transactions WHERE user_id = :user_id AND MONTH(date) = :month AND YEAR(date) = :year AND type = 'income'");
    $stmt_income->execute(['user_id' => $user_id, 'month' => $current_month, 'year' => $current_year]);
    $total_income = $stmt_income->fetchColumn() ?? 0;

    $stmt_expense = $conn->prepare("SELECT SUM(amount) AS total FROM transactions WHERE user_id = :user_id AND MONTH(date) = :month AND YEAR(date) = :year AND type = 'expense'");
    $stmt_expense->execute(['user_id' => $user_id, 'month' => $current_month, 'year' => $current_year]);
    $total_expense = $stmt_expense->fetchColumn() ?? 0;

    // Recent transactions
    $stmt_recent = $conn->prepare("SELECT * FROM transactions WHERE user_id = :user_id ORDER BY date DESC, id DESC LIMIT 5");
    $stmt_recent->execute(['user_id' => $user_id]);
    $recent_transactions = $stmt_recent->fetchAll(PDO::FETCH_ASSOC);

    // Monthly data for current year
    $stmt_monthly = $conn->prepare("SELECT MONTH(date) AS month, SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) AS total_income, SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) AS total_expense FROM transactions WHERE user_id = :user_id AND YEAR(date) = :year GROUP BY MONTH(date) ORDER BY month ASC");
    $stmt_monthly->execute(['user_id' => $user_id, 'year' => $current_year]);
    $monthly_data = $stmt_monthly->fetchAll(PDO::FETCH_ASSOC);

    // Statistics
    $stmt_stats = $conn->prepare("SELECT 
        COUNT(*) as total_transactions,
        COUNT(CASE WHEN type = 'income' THEN 1 END) as income_count,
        COUNT(CASE WHEN type = 'expense' THEN 1 END) as expense_count,
        COALESCE(MAX(amount), 0) as highest_amount,
        COALESCE(AVG(amount), 0) as avg_amount
        FROM transactions WHERE user_id = :user_id");
    $stmt_stats->execute(['user_id' => $user_id]);
    $stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);

    $stats = array_map(function($value) { return $value ?? 0; }, $stats);

} catch (PDOException $e) {
    error_log("Error in dashboard query: " . $e->getMessage());
    die("Terjadi kesalahan, silakan coba lagi.");
}

$net_balance = $total_income - $total_expense;

// Prepare chart data - Monthly Trend
$monthlyLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'];
$monthlyIncome = array_fill(0, 12, 0);
$monthlyExpenses = array_fill(0, 12, 0);
foreach ($monthly_data as $data) {
    $month = $data['month'] - 1;
    if ($month >= 0 && $month < 12) {
        $monthlyIncome[$month] = (float)$data['total_income'];
        $monthlyExpenses[$month] = (float)$data['total_expense'];
    }
}


// ===== LOGIKA BARU UNTUK GRAFIK KATEGORI =====
function get_category_distribution($conn, $user_id, $month, $year, $type) {
    $stmt = $conn->prepare("SELECT description, amount FROM transactions WHERE user_id = :user_id AND type = :type AND MONTH(date) = :month AND YEAR(date) = :year");
    $stmt->execute(['user_id' => $user_id, 'type' => $type, 'month' => $month, 'year' => $year]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $category_totals = [
        'Pribadi' => 0,
        'Usaha Laundry' => 0,
        'Sarana Tech' => 0,
    ];

    foreach ($results as $row) {
        $description = $row['description'];
        $amount = (float)$row['amount'];

        if (strpos($description, '[Usaha Laundry]') !== false) {
            $category_totals['Usaha Laundry'] += $amount;
        } elseif (strpos($description, '[Sarana Tech]') !== false) {
            $category_totals['Sarana Tech'] += $amount;
        } else {
            $category_totals['Pribadi'] += $amount;
        }
    }

    // Hapus kategori yang totalnya nol
    $filtered_totals = array_filter($category_totals, function($total) {
        return $total > 0;
    });

    return [
        'labels' => array_keys($filtered_totals),
        'data' => array_values($filtered_totals)
    ];
}

$expense_category_chart_data = get_category_distribution($conn, $user_id, $current_month, $current_year, 'expense');
$income_category_chart_data = get_category_distribution($conn, $user_id, $current_month, $current_year, 'income');


// Calculate percentages for stats vs previous month
$income_percentage = 0;
$expenses_percentage = 0;
$net_income_percentage = 0;
$prev_month = $current_month == 1 ? 12 : $current_month - 1;
$prev_year = $current_month == 1 ? $current_year - 1 : $current_year;
$stmt_prev_income = $conn->prepare("SELECT SUM(amount) AS total FROM transactions WHERE user_id = :user_id AND MONTH(date) = :month AND YEAR(date) = :year AND type = 'income'");
$stmt_prev_income->execute(['user_id' => $user_id, 'month' => $prev_month, 'year' => $prev_year]);
$prev_income = $stmt_prev_income->fetchColumn() ?? 0;
$stmt_prev_expense = $conn->prepare("SELECT SUM(amount) AS total FROM transactions WHERE user_id = :user_id AND MONTH(date) = :month AND YEAR(date) = :year AND type = 'expense'");
$stmt_prev_expense->execute(['user_id' => $user_id, 'month' => $prev_month, 'year' => $prev_year]);
$prev_expense = $stmt_prev_expense->fetchColumn() ?? 0;
$prev_net = $prev_income - $prev_expense;
if ($prev_income > 0) { $income_percentage = (($total_income - $prev_income) / $prev_income) * 100; } elseif ($total_income > 0) { $income_percentage = 100; }
if ($prev_expense > 0) { $expenses_percentage = (($total_expense - $prev_expense) / $prev_expense) * 100; } elseif ($total_expense > 0) { $expenses_percentage = 100; }
if ($prev_net != 0) { $net_income_percentage = (($net_balance - $prev_net) / abs($prev_net)) * 100; } elseif ($net_balance != 0) { $net_income_percentage = 100; }

// Get transactions count for current month
$stmt_monthly_count = $conn->prepare("SELECT COUNT(*) as count FROM transactions WHERE user_id = :user_id AND MONTH(date) = :month AND YEAR(date) = :year");
$stmt_monthly_count->execute(['user_id' => $user_id, 'month' => $current_month, 'year' => $current_year]);
$transactions_this_month = $stmt_monthly_count->fetchColumn() ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <title>Dashboard - Sarana Tech</title>
</head>
<body class="bg-gradient-to-br from-emerald-50 to-green-100 min-h-screen">
    <div class="flex flex-col lg:flex-row h-full lg:h-screen">
        <div class="hidden lg:block lg:w-1/4">
            <?php include 'includes/sidebar.php'; ?>
        </div>

        <main class="flex-1 overflow-y-auto bg-emerald-50/50">
            <header class="bg-white/80 backdrop-blur-sm shadow-sm p-6 border-b border-green-200">
                <div class="flex justify-between items-center">
                    <div>
                        <h1 class="text-3xl font-bold bg-gradient-to-r from-emerald-800 to-green-900 bg-clip-text text-transparent">
                            Dashboard
                        </h1>
                        <p class="text-slate-600 mt-1">
                            Selamat datang kembali, <span class="font-semibold text-emerald-800"><?= htmlspecialchars($_SESSION['username'] ?? 'User'); ?></span>! 
                            <span class="text-sm"><?= date('l, d F Y') ?></span>
                        </p>
                    </div>
                    
                    <div class="flex items-center space-x-4">
                        <div class="text-right">
                            <p class="text-sm text-slate-600">Bulan Ini</p>
                            <p class="text-lg font-bold text-slate-800"><?= date('F Y') ?></p>
                        </div>
                        <div class="w-12 h-12 bg-gradient-to-r from-emerald-500 to-green-600 rounded-full flex items-center justify-center">
                            <i class="fas fa-chart-line text-white"></i>
                        </div>
                    </div>
                </div>
            </header>

            <div class="p-6 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div class="bg-white rounded-2xl shadow-sm border border-green-200 p-6 hover:shadow-lg hover:border-green-300 transition-all duration-300">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-slate-600 text-sm font-medium">Total Pemasukan</p>
                                <p class="text-2xl font-bold text-slate-800 mt-1">Rp <?= number_format($total_income, 0, ',', '.'); ?></p>
                                <p class="text-green-600 text-sm mt-1 flex items-center">
                                    <i class="fas fa-arrow-up mr-1"></i>
                                    <?= $income_percentage >= 0 ? '+' : '' ?><?= number_format($income_percentage, 1); ?>% dari bulan lalu
                                </p>
                            </div>
                            <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-emerald-500 rounded-xl flex items-center justify-center">
                                <i class="fas fa-wallet text-white text-xl"></i>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-2xl shadow-sm border border-green-200 p-6 hover:shadow-lg hover:border-green-300 transition-all duration-300">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-slate-600 text-sm font-medium">Total Pengeluaran</p>
                                <p class="text-2xl font-bold text-slate-800 mt-1">Rp <?= number_format($total_expense, 0, ',', '.'); ?></p>
                                <p class="text-red-600 text-sm mt-1 flex items-center">
                                    <i class="fas fa-arrow-down mr-1"></i>
                                    +<?= number_format($expenses_percentage, 1); ?>% dari bulan lalu
                                </p>
                            </div>
                            <div class="w-12 h-12 bg-gradient-to-r from-red-500 to-pink-500 rounded-xl flex items-center justify-center">
                                <i class="fas fa-receipt text-white text-xl"></i>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-2xl shadow-sm border border-green-200 p-6 hover:shadow-lg hover:border-green-300 transition-all duration-300">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-slate-600 text-sm font-medium">Pendapatan Bersih</p>
                                <p class="text-2xl font-bold text-slate-800 mt-1">Rp <?= number_format($net_balance, 0, ',', '.'); ?></p>
                                <p class="<?= $net_balance >= 0 ? 'text-green-600' : 'text-red-600'; ?> text-sm mt-1 flex items-center">
                                    <i class="fas <?= $net_balance >= 0 ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down'; ?> mr-1"></i>
                                    <?= $net_income_percentage >= 0 ? '+' : ''; ?><?= number_format($net_income_percentage, 1); ?>% dari bulan lalu
                                </p>
                            </div>
                            <div class="w-12 h-12 bg-gradient-to-r from-emerald-500 to-green-600 rounded-xl flex items-center justify-center">
                                <i class="fas fa-balance-scale text-white text-xl"></i>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-2xl shadow-sm border border-green-200 p-6 hover:shadow-lg hover:border-green-300 transition-all duration-300">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-slate-600 text-sm font-medium">Total Transaksi</p>
                                <p class="text-2xl font-bold text-slate-800 mt-1"><?= number_format($stats['total_transactions'] ?? 0); ?></p>
                                <p class="text-slate-600 text-sm mt-1 flex items-center">
                                    <i class="fas fa-chart-pie mr-1"></i>
                                    <?= $transactions_this_month; ?> bulan ini
                                </p>
                            </div>
                            <div class="w-12 h-12 bg-gradient-to-r from-teal-500 to-cyan-500 rounded-xl flex items-center justify-center">
                                <i class="fas fa-exchange-alt text-white text-xl"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
                    <div class="lg:col-span-3 bg-white rounded-2xl shadow-sm border border-green-200 p-6">
                        <div class="flex items-center justify-between mb-6">
                            <h3 class="text-lg font-semibold text-slate-800">Tren Bulanan</h3>
                            <div class="flex items-center space-x-2">
                                <div class="w-3 h-3 bg-emerald-500 rounded-full"></div>
                                <span class="text-sm text-slate-600">Pemasukan</span>
                                <div class="w-3 h-3 bg-red-500 rounded-full ml-4"></div>
                                <span class="text-sm text-slate-600">Pengeluaran</span>
                            </div>
                        </div>
                        <div class="relative" style="height: 300px; overflow: hidden;">
                            <canvas id="monthlyTrendChart" style="max-height: 300px;"></canvas>
                        </div>
                    </div>

                    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-green-200 p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold text-slate-800">Distribusi Kategori</h3>
                            <div class="bg-slate-100 p-1 rounded-lg flex text-sm">
                                <button id="btnExpense" class="px-3 py-1 rounded-md font-semibold text-white bg-emerald-600 transition-colors">Pengeluaran</button>
                                <button id="btnIncome" class="px-3 py-1 rounded-md font-semibold text-slate-500 transition-colors">Pemasukan</button>
                            </div>
                        </div>
                        <div class="relative" style="height: 300px; overflow: hidden;">
                            <canvas id="categoryDistributionChart" style="max-height: 300px;"></canvas>
                            <div id="noDataMessage" class="absolute inset-0 flex items-center justify-center text-slate-500 hidden">
                                <p>Belum ada data</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-green-200 p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-lg font-semibold text-slate-800">Transaksi Terbaru</h3>
                        <a href="transactions.php" class="text-emerald-600 hover:text-emerald-700 text-sm font-medium">Lihat Semua</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-green-200">
                                    <th class="text-left py-3 px-4 text-sm font-medium text-slate-600">No</th>
                                    <th class="text-left py-3 px-4 text-sm font-medium text-slate-600">Tanggal</th>
                                    <th class="text-left py-3 px-4 text-sm font-medium text-slate-600">Deskripsi</th>
                                    <th class="text-left py-3 px-4 text-sm font-medium text-slate-600">Jenis</th>
                                    <th class="text-right py-3 px-4 text-sm font-medium text-slate-600">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recent_transactions)): foreach ($recent_transactions as $index => $transaction): ?>
                                    <tr class="border-b border-green-100 hover:bg-green-50/50 transition-colors duration-200">
                                        <td class="py-3 px-4"><?= $index + 1 ?></td>
                                        <td class="py-3 px-4 text-sm text-slate-600"><?= date('d M, H:i', strtotime($transaction['date'])); ?></td>
                                        <td class="py-3 px-4"><span class="font-medium text-slate-800"><?= htmlspecialchars($transaction['description']); ?></span></td>
                                        <td class="py-3 px-4">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $transaction['type'] === 'income' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                                <?= ucfirst($transaction['type']); ?>
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-right">
                                            <span class="font-semibold <?= $transaction['type'] === 'income' ? 'text-green-600' : 'text-red-600'; ?>">
                                                <?= $transaction['type'] === 'income' ? '+' : '-'; ?>Rp <?= number_format($transaction['amount'], 0, ',', '.'); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; else: ?>
                                    <tr>
                                        <td colspan="5" class="py-6 px-4 text-center text-slate-500">
                                            Belum ada transaksi yang tercatat.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- Monthly Trend Chart ---
        new Chart(document.getElementById('monthlyTrendChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: <?= json_encode($monthlyLabels); ?>,
                datasets: [{
                    label: 'Pemasukan', data: <?= json_encode($monthlyIncome); ?>, borderColor: '#10b981', backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    borderWidth: 3, fill: true, tension: 0.4, pointBackgroundColor: '#10b981', pointBorderColor: '#ffffff', pointBorderWidth: 2, pointRadius: 6, pointHoverRadius: 8
                }, {
                    label: 'Pengeluaran', data: <?= json_encode($monthlyExpenses); ?>, borderColor: '#ef4444', backgroundColor: 'rgba(239, 68, 68, 0.1)',
                    borderWidth: 3, fill: true, tension: 0.4, pointBackgroundColor: '#ef4444', pointBorderColor: '#ffffff', pointBorderWidth: 2, pointRadius: 6, pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, grid: { color: 'rgba(0, 0, 0, 0.05)' }, ticks: { callback: (value) => 'Rp ' + value.toLocaleString('id-ID') } }, x: { grid: { display: false } } },
                interaction: { intersect: false, mode: 'index' }
            }
        });

        // --- Category Distribution Chart Logic ---
        const expenseLabels = <?= json_encode($expense_category_chart_data['labels']); ?>;
        const expenseData = <?= json_encode($expense_category_chart_data['data']); ?>;
        const incomeLabels = <?= json_encode($income_category_chart_data['labels']); ?>;
        const incomeData = <?= json_encode($income_category_chart_data['data']); ?>;

        const expenseColors = ['#ef4444', '#f97316', '#f59e0b', '#eab308', '#f87171', '#fb923c', '#fbbf24', '#facc15'];
        const incomeColors = ['#22c55e', '#10b981', '#14b8a6', '#06b6d4', '#6ee7b7', '#34d399', '#2dd4bf', '#0891b2'];

        const btnExpense = document.getElementById('btnExpense');
        const btnIncome = document.getElementById('btnIncome');
        const canvas = document.getElementById('categoryDistributionChart');
        const noDataMessage = document.getElementById('noDataMessage');
        const ctx = canvas.getContext('2d');

        let categoryChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: expenseLabels,
                datasets: [{
                    data: expenseData,
                    backgroundColor: expenseColors,
                    borderWidth: 0,
                    hoverOffset: 8
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { padding: 20, usePointStyle: true, pointStyle: 'circle' } } },
                cutout: '60%'
            }
        });
        
        function updateChartVisibility(hasData) {
             if (hasData) {
                canvas.style.display = 'block';
                noDataMessage.style.display = 'none';
            } else {
                canvas.style.display = 'none';
                noDataMessage.style.display = 'flex';
            }
        }

        function updateChart(type) {
            let labels, data, colors;

            if (type === 'expense') {
                labels = expenseLabels;
                data = expenseData;
                colors = expenseColors;
                btnExpense.classList.add('bg-emerald-600', 'text-white');
                btnExpense.classList.remove('text-slate-500');
                btnIncome.classList.remove('bg-emerald-600', 'text-white');
                btnIncome.classList.add('text-slate-500');
            } else {
                labels = incomeLabels;
                data = incomeData;
                colors = incomeColors;
                btnIncome.classList.add('bg-emerald-600', 'text-white');
                btnIncome.classList.remove('text-slate-500');
                btnExpense.classList.remove('bg-emerald-600', 'text-white');
                btnExpense.classList.add('text-slate-500');
            }
            
            updateChartVisibility(data.length > 0);

            categoryChart.data.labels = labels;
            categoryChart.data.datasets[0].data = data;
            categoryChart.data.datasets[0].backgroundColor = colors;

            if (data.length === 0) {
                 categoryChart.data.labels = ['Belum ada data'];
                 categoryChart.data.datasets[0].data = [1];
                 categoryChart.data.datasets[0].backgroundColor = ['#e2e8f0'];
            }

            categoryChart.update();
        }

        btnExpense.addEventListener('click', () => updateChart('expense'));
        btnIncome.addEventListener('click', () => updateChart('income'));

        // Initial state
        updateChart('expense');
    });
    </script>
</body>
</html>