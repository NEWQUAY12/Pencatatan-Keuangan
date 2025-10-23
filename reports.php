<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require 'includes/db.php';

$user_id = $_SESSION['user_id'];

// Filter
$year = $_GET['year'] ?? date('Y');
$month = $_GET['month'] ?? '';
$type = $_GET['type'] ?? '';

// Query summary
$summary = $conn->prepare("SELECT 
    SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) AS total_income,
    SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) AS total_expense
    FROM transactions WHERE user_id = :user_id");
$summary->execute(['user_id' => $user_id]);
$sum = $summary->fetch(PDO::FETCH_ASSOC);
$total_income = $sum['total_income'] ?? 0;
$total_expense = $sum['total_expense'] ?? 0;
$balance = $total_income - $total_expense;

// Query monthly for bar chart
$monthly = $conn->prepare("SELECT DATE_FORMAT(date, '%m') AS month, 
    SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) AS income, 
    SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) AS expense 
    FROM transactions WHERE user_id = :user_id AND YEAR(date) = :year GROUP BY month");
$monthly->execute(['user_id' => $user_id, 'year' => $year]);
$monthly_data = $monthly->fetchAll(PDO::FETCH_ASSOC);
$months = [];
$incomes = [];
$expenses = [];
foreach ($monthly_data as $row) {
    $months[] = date('F', mktime(0, 0, 0, $row['month'], 10));
    $incomes[] = $row['income'];
    $expenses[] = $row['expense'];
}

// Query pie chart by category
$pie = $conn->prepare("SELECT c.name AS category, SUM(t.amount) AS total, t.type FROM transactions t LEFT JOIN categories c ON t.category_id = c.id WHERE t.user_id = :user_id GROUP BY t.type, t.category_id");
$pie->execute(['user_id' => $user_id]);
$pie_data = $pie->fetchAll(PDO::FETCH_ASSOC);
$pie_income = [];
$pie_expense = [];
foreach ($pie_data as $row) {
    if ($row['type'] === 'income') {
        $pie_income[$row['category'] ?: 'Lainnya'] = $row['total'];
    } else {
        $pie_expense[$row['category'] ?: 'Lainnya'] = $row['total'];
    }
}

// Query detail table
$where = "WHERE t.user_id = :user_id";
$params = ['user_id' => $user_id];
if ($type && in_array($type, ['income', 'expense'])) {
    $where .= " AND t.type = :type";
    $params['type'] = $type;
}
if ($month) {
    $where .= " AND MONTH(t.date) = :month";
    $params['month'] = $month;
}
if ($year) {
    $where .= " AND YEAR(t.date) = :year";
    $params['year'] = $year;
}
$details = $conn->prepare("SELECT t.*, c.name AS category FROM transactions t LEFT JOIN categories c ON t.category_id = c.id $where ORDER BY t.date DESC");
$details->execute($params);
$transactions = $details->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <title>Laporan Keuangan</title>
</head>
<body class="bg-gradient-to-br from-slate-50 via-green-50 to-emerald-50 min-h-screen">
    <div class="flex flex-col lg:flex-row h-full lg:h-screen">
        <!-- Sidebar -->
        <div class="lg:w-1/4 w-full">
            <?php include 'includes/sidebar.php'; ?>
        </div>
        <!-- Main Content -->
        <main class="flex-1 overflow-y-auto bg-gradient-to-br from-slate-50 via-green-50 to-emerald-50 pt-16 lg:pt-0">
            <!-- Header -->
            <header class="bg-white/80 backdrop-blur-sm shadow-sm p-6 border-b border-slate-200">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold bg-gradient-to-r from-green-800 to-emerald-600 bg-clip-text text-transparent">
                            Laporan Keuangan
                        </h1>
                        <p class="text-slate-600 mt-1">
                            Analisis pemasukan, pengeluaran, dan insight keuangan Anda
                        </p>
                    </div>
                    
                    <div class="flex items-center space-x-4">
                        <div class="text-right">
                            <p class="text-sm text-slate-600">Total Transaksi</p>
                            <p class="text-lg font-bold text-slate-800"><?= count($transactions) ?> item</p>
                        </div>
                        <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-emerald-500 rounded-full flex items-center justify-center">
                            <i class="fas fa-chart-line text-white"></i>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <div class="p-6">
                <div class="max-w-7xl mx-auto space-y-6">
            <!-- Summary Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 animate-fadeInUp">
                <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-6 shadow-lg border-l-8 border-green-500 flex items-center space-x-4">
                    <div class="w-12 h-12 bg-gradient-to-r from-green-400 to-emerald-400 rounded-xl flex items-center justify-center"><i class="fas fa-arrow-down text-white text-xl"></i></div>
                    <div><div class="text-slate-500 text-sm">Pemasukan</div><div class="text-2xl font-bold text-green-700">Rp<?= number_format($total_income,0,',','.') ?></div></div>
                </div>
                <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-6 shadow-lg border-l-8 border-red-400 flex items-center space-x-4">
                    <div class="w-12 h-12 bg-gradient-to-r from-red-400 to-pink-400 rounded-xl flex items-center justify-center"><i class="fas fa-arrow-up text-white text-xl"></i></div>
                    <div><div class="text-slate-500 text-sm">Pengeluaran</div><div class="text-2xl font-bold text-red-700">Rp<?= number_format($total_expense,0,',','.') ?></div></div>
                </div>
                <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-6 shadow-lg border-l-8 border-emerald-400 flex items-center space-x-4">
                    <div class="w-12 h-12 bg-gradient-to-r from-emerald-400 to-green-500 rounded-xl flex items-center justify-center"><i class="fas fa-wallet text-white text-xl"></i></div>
                    <div><div class="text-slate-500 text-sm">Saldo Bersih</div><div class="text-2xl font-bold text-emerald-700">Rp<?= number_format($balance,0,',','.') ?></div></div>
                </div>
            </div>
            <!-- Filter -->
                    <form method="get" class="flex flex-wrap gap-4 animate-fadeInUp items-end">
                <div>
                    <label class="block text-slate-600 mb-1">Tahun</label>
                    <input type="number" name="year" value="<?= htmlspecialchars($year) ?>" class="rounded-xl border-slate-300 focus:border-emerald-500 focus:ring-emerald-100 px-4 py-2 w-28">
                </div>
                <div>
                    <label class="block text-slate-600 mb-1">Bulan</label>
                    <select name="month" class="rounded-xl border-slate-300 focus:border-emerald-500 focus:ring-emerald-100 px-4 py-2 w-32">
                        <option value="">Semua</option>
                        <?php for($m=1;$m<=12;$m++): $val = str_pad($m,2,'0',STR_PAD_LEFT); ?>
                            <option value="<?= $val ?>" <?= $month==$val?'selected':'' ?>><?= date('F', mktime(0,0,0,$m,10)) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-slate-600 mb-1">Jenis</label>
                    <select name="type" class="rounded-xl border-slate-300 focus:border-emerald-500 focus:ring-emerald-100 px-4 py-2 w-32">
                        <option value="">Semua</option>
                        <option value="income" <?= $type=='income'?'selected':'' ?>>Pemasukan</option>
                        <option value="expense" <?= $type=='expense'?'selected':'' ?>>Pengeluaran</option>
                    </select>
                </div>
                <button type="submit" class="bg-gradient-to-r from-green-500 to-emerald-500 text-white px-6 py-2 rounded-xl shadow hover:scale-105 transition-all flex items-center"><i class="fas fa-filter mr-2"></i> Filter</button>
            </form>
            <!-- Grafik -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 animate-fadeInUp">
                <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-6 shadow-lg">
                    <h3 class="font-semibold text-slate-700 mb-4 flex items-center"><i class="fas fa-chart-bar mr-2 text-green-500"></i> Pemasukan vs Pengeluaran per Bulan</h3>
                    <canvas id="barChart"></canvas>
                </div>
                <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-6 shadow-lg">
                    <h3 class="font-semibold text-slate-700 mb-4 flex items-center"><i class="fas fa-chart-pie mr-2 text-emerald-500"></i> Komposisi Kategori</h3>
                    <div class="flex flex-row flex-wrap gap-6 justify-center items-center">
                        <div class="flex flex-col items-center">
                            <canvas id="pieIncome" width="150" height="150"></canvas>
                            <span class="mt-2 text-xs text-green-700 font-semibold">Pemasukan</span>
                        </div>
                        <div class="flex flex-col items-center">
                            <canvas id="pieExpense" width="150" height="150"></canvas>
                            <span class="mt-2 text-xs text-red-700 font-semibold">Pengeluaran</span>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Tabel Detail -->
                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-6 shadow-lg animate-fadeInUp overflow-x-auto">
                <h3 class="font-semibold text-slate-700 mb-4 flex items-center"><i class="fas fa-table mr-2 text-green-500"></i> Detail Transaksi</h3>
                <table class="min-w-full text-sm text-slate-700">
                    <thead class="bg-gradient-to-r from-green-100 to-emerald-100 sticky top-0">
                        <tr>
                            <th class="py-2 px-4 text-center">No</th>
                            <th class="py-2 px-4 text-left">Tanggal</th>
                            <th class="py-2 px-4 text-left">Deskripsi</th>
                            <th class="py-2 px-4 text-right">Jumlah</th>
                            <th class="py-2 px-4 text-center">Jenis</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach($transactions as $index => $tr): ?>
                        <tr class="hover:bg-green-50 transition-all">
                            <td class="py-2 px-4 text-center font-medium"><?= $index + 1 ?></td>
                            <td class="py-2 px-4"><?= date('d M Y', strtotime($tr['date'])) ?></td>
                            <td class="py-2 px-4"><?= htmlspecialchars($tr['description']) ?></td>
                            <td class="py-2 px-4 text-right <?= $tr['type']=='income'?'text-green-600':'text-red-600' ?>">Rp<?= number_format($tr['amount'],0,',','.') ?></td>
                            <td class="py-2 px-4 text-center">
                                <span class="inline-block px-2 py-1 rounded-full text-xs font-semibold
                                    <?= $tr['type']=='income'?'bg-green-100 text-green-700':'bg-red-100 text-red-700' ?>">
                                    <?= $tr['type']=='income'?'Pemasukan':'Pengeluaran' ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <!-- Tips & Insight -->
                    <div class="bg-gradient-to-r from-green-50 to-emerald-50 rounded-2xl p-6 shadow animate-fadeInUp">
                <h3 class="font-semibold text-slate-700 mb-2 flex items-center"><i class="fas fa-lightbulb mr-2 text-yellow-400"></i> Tips Keuangan</h3>
                <ul class="list-disc pl-6 text-slate-600 space-y-1">
                    <li>Selalu catat transaksi secara rutin untuk memantau arus kas.</li>
                    <li>Analisis pengeluaran terbesar Anda dan cari peluang penghematan.</li>
                    <li>Gunakan fitur filter dan grafik untuk memahami pola keuangan Anda.</li>
                    <li>Jaga keseimbangan antara pemasukan dan pengeluaran setiap bulan.</li>
                </ul>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/js/all.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    // Bar Chart
    const barCtx = document.getElementById('barChart').getContext('2d');
    new Chart(barCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($months) ?>,
            datasets: [
                {
                    label: 'Pemasukan',
                    data: <?= json_encode($incomes) ?>,
                    backgroundColor: 'rgba(16,185,129,0.7)', // emerald
                    borderColor: 'rgba(16,185,129,1)',
                    borderWidth: 1
                },
                {
                    label: 'Pengeluaran',
                    data: <?= json_encode($expenses) ?>,
                    backgroundColor: 'rgba(239,68,68,0.7)', // merah
                    borderColor: 'rgba(239,68,68,1)',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: { y: { beginAtZero: true } }
        }
    });
    // Pie Chart Income
    const pieIncomeCtx = document.getElementById('pieIncome').getContext('2d');
    new Chart(pieIncomeCtx, {
        type: 'pie',
        data: {
            labels: <?= json_encode(array_keys($pie_income)) ?>,
            datasets: [{
                data: <?= json_encode(array_values($pie_income)) ?>,
                backgroundColor: [
                    '#10b981','#34d399','#6ee7b7','#a7f3d0','#d1fae5',
                    '#86efac','#4ade80','#22c55e','#16a34a','#166534'
                ]
            }]
        },
        options: { 
            plugins: { legend: { position: 'bottom' } },
            responsive: false,
            maintainAspectRatio: false,
        }
    });
    // Pie Chart Expense
    const pieExpenseCtx = document.getElementById('pieExpense').getContext('2d');
    new Chart(pieExpenseCtx, {
        type: 'pie',
        data: {
            labels: <?= json_encode(array_keys($pie_expense)) ?>,
            datasets: [{
                data: <?= json_encode(array_values($pie_expense)) ?>,
                backgroundColor: [
                    '#ef4444','#f87171','#fca5a5','#f87171','#fecaca',
                    '#f87171','#fb7185','#dc2626','#b91c1c','#7f1d1d'
                ]
            }]
        },
        options: { 
            plugins: { legend: { position: 'bottom' } },
            responsive: false,
            maintainAspectRatio: false,
        }
    });
    </script>
    <style>
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .animate-fadeInUp { animation: fadeInUp 0.7s cubic-bezier(.4,0,.2,1); }
    </style>
</body>
</html>
