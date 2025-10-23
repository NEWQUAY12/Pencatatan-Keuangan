<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

require '../includes/db.php';

$user_id = $_SESSION['user_id'];

// Check if user is admin
$stmt = $conn->prepare("SELECT username FROM users WHERE id = :user_id");
$stmt->execute(['user_id' => $user_id]);
$current_user = $stmt->fetch();

if ($current_user['username'] !== 'codetech.id') {
    header("Location: ../dashboard.php");
    exit();
}

// Filter parameters
$selected_month = $_GET['month'] ?? date('m');
$selected_year = $_GET['year'] ?? date('Y');

// Get all users with their statistics for selected month
$stmt = $conn->prepare("
    SELECT 
        u.id,
        u.username,
        u.email,
        u.created_at,
        COALESCE(SUM(CASE WHEN t.type = 'income' THEN t.amount ELSE 0 END), 0) as total_income,
        COALESCE(SUM(CASE WHEN t.type = 'expense' THEN t.amount ELSE 0 END), 0) as total_expense,
        COALESCE(COUNT(t.id), 0) as total_transactions
    FROM users u
    LEFT JOIN transactions t ON u.id = t.user_id 
        AND MONTH(t.date) = :month 
        AND YEAR(t.date) = :year
    GROUP BY u.id, u.username, u.email, u.created_at
    ORDER BY total_income DESC, total_expense DESC
");

$stmt->execute(['month' => $selected_month, 'year' => $selected_year]);
$users_stats = $stmt->fetchAll();

// Calculate totals
$total_income_all = 0;
$total_expense_all = 0;
$total_transactions_all = 0;

foreach ($users_stats as $user) {
    $total_income_all += $user['total_income'];
    $total_expense_all += $user['total_expense'];
    $total_transactions_all += $user['total_transactions'];
}

$total_balance_all = $total_income_all - $total_expense_all;

// Get month name
$month_name = date('F', mktime(0, 0, 0, $selected_month, 10));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Tailwind CSS CDN - Development use only -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <title>Statistik User - Admin Dashboard</title>
    <style>
        .glass-effect {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .animate-fadeInUp {
            animation: fadeInUp 0.6s ease-out;
        }
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-50 min-h-screen">
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <div class="lg:w-1/4 w-full h-screen overflow-y-auto sticky top-0 z-20">
            <?php include '../includes/sidebar.php'; ?>
        </div>
        
        <!-- Main Content -->
        <main class="flex-1 overflow-y-auto p-0 md:p-8">
            <!-- Header -->
            <div class="max-w-7xl mx-auto">
                <div class="mb-8 animate-fadeInUp">
                    <h1 class="text-4xl font-bold text-slate-800 mb-2 flex items-center">
                        <i class="fas fa-chart-bar mr-4 text-blue-500"></i>Statistik User
                    </h1>
                    <p class="text-slate-600">Analisis performa keuangan user per bulan</p>
                </div>

                <!-- Admin Navigation -->
                <?php include 'nav.php'; ?>

                <!-- Filter Section -->
                <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg border border-white/20 p-6 mb-8 animate-fadeInUp">
                    <h2 class="text-xl font-bold text-slate-800 mb-4 flex items-center">
                        <i class="fas fa-filter mr-3 text-indigo-500"></i>Filter Bulan
                    </h2>
                    
                    <form method="GET" class="flex flex-wrap gap-4 items-end">
                        <div>
                            <label class="block text-slate-600 mb-2 font-medium">Bulan</label>
                            <select name="month" class="rounded-xl border-slate-300 focus:border-blue-500 focus:ring-blue-100 px-4 py-2 w-40 bg-white">
                                <?php for($m=1; $m<=12; $m++): 
                                    $val = str_pad($m, 2, '0', STR_PAD_LEFT);
                                    $monthName = date('F', mktime(0,0,0,$m,10));
                                ?>
                                    <option value="<?= $val ?>" <?= $selected_month==$val?'selected':'' ?>><?= $monthName ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-slate-600 mb-2 font-medium">Tahun</label>
                            <select name="year" class="rounded-xl border-slate-300 focus:border-blue-500 focus:ring-blue-100 px-4 py-2 w-32 bg-white">
                                <?php for($y=date('Y'); $y>=date('Y')-5; $y--): ?>
                                    <option value="<?= $y ?>" <?= $selected_year==$y?'selected':'' ?>><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        
                        <button type="submit" class="bg-gradient-to-r from-blue-500 to-indigo-500 text-white px-6 py-2 rounded-xl shadow hover:scale-105 transition-all flex items-center">
                            <i class="fas fa-search mr-2"></i> Filter
                        </button>
                        
                        <a href="user_statistics.php" class="bg-slate-500 text-white px-6 py-2 rounded-xl shadow hover:scale-105 transition-all flex items-center">
                            <i class="fas fa-refresh mr-2"></i> Reset
                        </a>
                    </form>
                </div>

                <!-- Summary Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8 animate-fadeInUp">
                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-6 shadow-lg border-l-8 border-blue-400">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-blue-600 text-2xl font-bold"><?= count($users_stats) ?></div>
                                <div class="text-slate-500 text-sm">Total Users</div>
                                <div class="text-blue-400 text-xs"><?= $month_name ?> <?= $selected_year ?></div>
                            </div>
                            <i class="fas fa-users text-3xl text-blue-500"></i>
                        </div>
                    </div>
                    
                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-6 shadow-lg border-l-8 border-green-400">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-green-600 text-2xl font-bold"><?= $total_transactions_all ?></div>
                                <div class="text-slate-500 text-sm">Total Transaksi</div>
                                <div class="text-green-400 text-xs"><?= $month_name ?> <?= $selected_year ?></div>
                            </div>
                            <i class="fas fa-exchange-alt text-3xl text-green-500"></i>
                        </div>
                    </div>
                    
                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-6 shadow-lg border-l-8 border-indigo-400">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-indigo-600 text-2xl font-bold">Rp<?= number_format($total_income_all,0,',','.') ?></div>
                                <div class="text-slate-500 text-sm">Total Pemasukan</div>
                                <div class="text-indigo-400 text-xs"><?= $month_name ?> <?= $selected_year ?></div>
                            </div>
                            <i class="fas fa-arrow-up text-3xl text-indigo-500"></i>
                        </div>
                    </div>
                    
                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-6 shadow-lg border-l-8 border-purple-400">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-purple-600 text-2xl font-bold">Rp<?= number_format($total_balance_all,0,',','.') ?></div>
                                <div class="text-slate-500 text-sm">Saldo Bersih</div>
                                <div class="text-purple-400 text-xs"><?= $month_name ?> <?= $selected_year ?></div>
                            </div>
                            <i class="fas fa-wallet text-3xl text-purple-500"></i>
                        </div>
                    </div>
                </div>

                <!-- Users Statistics Table -->
                <div class="bg-white/80 backdrop-blur-sm rounded-3xl shadow-2xl border border-white/20 p-8 mb-8 animate-fadeInUp">
                    <h2 class="text-2xl font-bold text-slate-800 mb-6 flex items-center">
                        <i class="fas fa-chart-line mr-3 text-green-500"></i>Statistik User - <?= $month_name ?> <?= $selected_year ?>
                    </h2>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-slate-700 uppercase bg-slate-50 rounded-lg">
                                <tr>
                                    <th class="px-6 py-3">No</th>
                                    <th class="px-6 py-3">Username</th>
                                    <th class="px-6 py-3">Email</th>
                                    <th class="px-6 py-3">Pemasukan</th>
                                    <th class="px-6 py-3">Pengeluaran</th>
                                    <th class="px-6 py-3">Saldo</th>
                                    <th class="px-6 py-3">Jumlah Transaksi</th>
                                    <th class="px-6 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                <?php foreach ($users_stats as $index => $user): ?>
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-6 py-4 font-medium"><?= $index + 1 ?></td>
                                    <td class="px-6 py-4">
                                        <span class="font-semibold"><?= htmlspecialchars($user['username']) ?></span>
                                        <?php if ($user['username'] === 'codetech.id'): ?>
                                            <span class="ml-2 bg-red-100 text-red-700 text-xs px-2 py-1 rounded-full">Admin</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4"><?= htmlspecialchars($user['email'] ?? '-') ?></td>
                                    <td class="px-6 py-4">
                                        <span class="font-semibold text-green-600">
                                            Rp<?= number_format($user['total_income'],0,',','.') ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="font-semibold text-red-600">
                                            Rp<?= number_format($user['total_expense'],0,',','.') ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php 
                                        $balance = $user['total_income'] - $user['total_expense'];
                                        $balance_class = $balance >= 0 ? 'text-green-600' : 'text-red-600';
                                        ?>
                                        <span class="font-semibold <?= $balance_class ?>">
                                            Rp<?= number_format(abs($balance),0,',','.') ?>
                                        </span>
                                        <div class="text-xs <?= $balance_class ?>">
                                            <?= $balance >= 0 ? 'Positif' : 'Negatif' ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="font-semibold text-slate-700">
                                            <?= $user['total_transactions'] ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($user['total_transactions'] > 0): ?>
                                            <span class="bg-green-100 text-green-700 text-xs px-2 py-1 rounded-full">Aktif</span>
                                        <?php else: ?>
                                            <span class="bg-slate-100 text-slate-700 text-xs px-2 py-1 rounded-full">Tidak Aktif</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Summary by Type -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8 animate-fadeInUp">
                    <!-- Top Income Users -->
                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg border border-white/20 p-6">
                        <h3 class="text-lg font-bold text-slate-800 mb-4 flex items-center">
                            <i class="fas fa-trophy mr-2 text-yellow-500"></i>Top 5 Pemasukan
                        </h3>
                        <div class="space-y-3">
                            <?php 
                            $top_income = array_filter($users_stats, function($u) { return $u['total_income'] > 0; });
                            usort($top_income, function($a, $b) { return $b['total_income'] - $a['total_income']; });
                            $top_5_income = array_slice($top_income, 0, 5);
                            ?>
                            <?php foreach ($top_5_income as $index => $user): ?>
                            <div class="flex items-center justify-between p-3 bg-green-50 rounded-lg">
                                <div class="flex items-center">
                                    <span class="w-6 h-6 bg-green-500 text-white text-xs rounded-full flex items-center justify-center mr-3">
                                        <?= $index + 1 ?>
                                    </span>
                                    <span class="font-semibold text-slate-700"><?= htmlspecialchars($user['username']) ?></span>
                                </div>
                                <span class="font-bold text-green-600">
                                    Rp<?= number_format($user['total_income'],0,',','.') ?>
                                </span>
                            </div>
                            <?php endforeach; ?>
                            <?php if (empty($top_5_income)): ?>
                            <div class="text-center text-slate-500 py-4">
                                Tidak ada data pemasukan
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Top Expense Users -->
                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg border border-white/20 p-6">
                        <h3 class="text-lg font-bold text-slate-800 mb-4 flex items-center">
                            <i class="fas fa-chart-line mr-2 text-red-500"></i>Top 5 Pengeluaran
                        </h3>
                        <div class="space-y-3">
                            <?php 
                            $top_expense = array_filter($users_stats, function($u) { return $u['total_expense'] > 0; });
                            usort($top_expense, function($a, $b) { return $b['total_expense'] - $a['total_expense']; });
                            $top_5_expense = array_slice($top_expense, 0, 5);
                            ?>
                            <?php foreach ($top_5_expense as $index => $user): ?>
                            <div class="flex items-center justify-between p-3 bg-red-50 rounded-lg">
                                <div class="flex items-center">
                                    <span class="w-6 h-6 bg-red-500 text-white text-xs rounded-full flex items-center justify-center mr-3">
                                        <?= $index + 1 ?>
                                    </span>
                                    <span class="font-semibold text-slate-700"><?= htmlspecialchars($user['username']) ?></span>
                                </div>
                                <span class="font-bold text-red-600">
                                    Rp<?= number_format($user['total_expense'],0,',','.') ?>
                                </span>
                            </div>
                            <?php endforeach; ?>
                            <?php if (empty($top_5_expense)): ?>
                            <div class="text-center text-slate-500 py-4">
                                Tidak ada data pengeluaran
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Insights -->
                <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-2xl p-6 shadow mb-8 animate-fadeInUp">
                    <h3 class="font-semibold text-slate-700 mb-4 flex items-center">
                        <i class="fas fa-lightbulb mr-2 text-yellow-400"></i>Insight <?= $month_name ?> <?= $selected_year ?>
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h4 class="font-medium text-slate-700 mb-2">Statistik Umum:</h4>
                            <ul class="list-disc pl-6 text-slate-600 space-y-1 text-sm">
                                <li>Total <?= count($users_stats) ?> user terdaftar</li>
                                <li><?= count(array_filter($users_stats, function($u) { return $u['total_transactions'] > 0; })) ?> user aktif melakukan transaksi</li>
                                <li>Rata-rata pemasukan per user: Rp<?= number_format($total_income_all / max(count($users_stats), 1),0,',','.') ?></li>
                                <li>Rata-rata pengeluaran per user: Rp<?= number_format($total_expense_all / max(count($users_stats), 1),0,',','.') ?></li>
                            </ul>
                        </div>
                        <div>
                            <h4 class="font-medium text-slate-700 mb-2">Performa:</h4>
                            <ul class="list-disc pl-6 text-slate-600 space-y-1 text-sm">
                                <li>User dengan pemasukan tertinggi: <?= !empty($top_5_income) ? htmlspecialchars($top_5_income[0]['username']) : 'Tidak ada data' ?></li>
                                <li>User dengan pengeluaran tertinggi: <?= !empty($top_5_expense) ? htmlspecialchars($top_5_expense[0]['username']) : 'Tidak ada data' ?></li>
                                <li>Total transaksi: <?= $total_transactions_all ?> transaksi</li>
                                <li>Saldo sistem: Rp<?= number_format($total_balance_all,0,',','.') ?> (<?= $total_balance_all >= 0 ? 'Positif' : 'Negatif' ?>)</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <style>
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .animate-fadeInUp { animation: fadeInUp 0.7s cubic-bezier(.4,0,.2,1); }
    </style>
</body>
</html> 