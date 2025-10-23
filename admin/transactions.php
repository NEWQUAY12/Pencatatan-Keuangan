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

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_transaction'])) {
        $delete_transaction_id = $_POST['delete_transaction'];
        $stmt = $conn->prepare("DELETE FROM transactions WHERE id = :transaction_id");
        $stmt->execute(['transaction_id' => $delete_transaction_id]);
        $success = "Transaksi berhasil dihapus!";
    }
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Get total transactions count
$stmt = $conn->prepare("SELECT COUNT(*) FROM transactions");
$stmt->execute();
$total_transactions = $stmt->fetchColumn();
$total_pages = ceil($total_transactions / $limit);

// Get transactions with user info
$stmt = $conn->prepare("SELECT t.*, u.username FROM transactions t 
                       LEFT JOIN users u ON t.user_id = u.id 
                       ORDER BY t.created_at DESC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$transactions = $stmt->fetchAll();

// Get statistics
$stmt = $conn->prepare("SELECT 
    COUNT(*) as total_transactions,
    SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income,
    SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expense,
    AVG(amount) as avg_amount
    FROM transactions");
$stmt->execute();
$stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Tailwind CSS CDN - Development use only -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <title>Manajemen Transaksi - Admin</title>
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
                        <i class="fas fa-exchange-alt mr-4 text-green-500"></i>Manajemen Transaksi
                    </h1>
                    <p class="text-slate-600">Kelola semua transaksi dalam sistem</p>
                </div>

                <!-- Admin Navigation -->
                <?php include 'nav.php'; ?>

                <!-- Success/Error Messages -->
                <?php if (isset($success)) : ?>
                    <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-xl animate-fadeInUp">
                        <div class="flex items-center">
                            <i class="fas fa-check-circle text-green-500 mr-3"></i>
                            <p class="text-green-700"><?= $success ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8 animate-fadeInUp">
                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-6 shadow-lg border-l-8 border-blue-400">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-blue-600 text-2xl font-bold"><?= number_format($stats['total_transactions']) ?></div>
                                <div class="text-slate-500 text-sm">Total Transaksi</div>
                            </div>
                            <i class="fas fa-exchange-alt text-3xl text-blue-500"></i>
                        </div>
                    </div>
                    
                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-6 shadow-lg border-l-8 border-green-400">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-green-600 text-2xl font-bold">Rp<?= number_format($stats['total_income'],0,',','.') ?></div>
                                <div class="text-slate-500 text-sm">Total Pemasukan</div>
                            </div>
                            <i class="fas fa-arrow-up text-3xl text-green-500"></i>
                        </div>
                    </div>
                    
                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-6 shadow-lg border-l-8 border-red-400">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-red-600 text-2xl font-bold">Rp<?= number_format($stats['total_expense'],0,',','.') ?></div>
                                <div class="text-slate-500 text-sm">Total Pengeluaran</div>
                            </div>
                            <i class="fas fa-arrow-down text-3xl text-red-500"></i>
                        </div>
                    </div>
                    
                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-6 shadow-lg border-l-8 border-purple-400">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-purple-600 text-2xl font-bold">Rp<?= number_format($stats['avg_amount'],0,',','.') ?></div>
                                <div class="text-slate-500 text-sm">Rata-rata Transaksi</div>
                            </div>
                            <i class="fas fa-chart-line text-3xl text-purple-500"></i>
                        </div>
                    </div>
                </div>

                <!-- Transactions Table -->
                <div class="bg-white/80 backdrop-blur-sm rounded-3xl shadow-2xl border border-white/20 p-8 mb-8 animate-fadeInUp">
                    <h2 class="text-2xl font-bold text-slate-800 mb-6 flex items-center">
                        <i class="fas fa-list mr-3 text-indigo-500"></i>Daftar Transaksi
                    </h2>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-slate-700 uppercase bg-slate-50 rounded-lg">
                                <tr>
                                    <th class="px-6 py-3">ID</th>
                                    <th class="px-6 py-3">User</th>
                                    <th class="px-6 py-3">Tipe</th>
                                    <th class="px-6 py-3">Jumlah</th>
                                    <th class="px-6 py-3">Deskripsi</th>
                                    <th class="px-6 py-3">Tanggal</th>
                                    <th class="px-6 py-3">Dibuat</th>
                                    <th class="px-6 py-3">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                <?php foreach ($transactions as $transaction): ?>
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-6 py-4 font-medium">#<?= $transaction['id'] ?></td>
                                    <td class="px-6 py-4">
                                        <span class="font-semibold"><?= htmlspecialchars($transaction['username']) ?></span>
                                        <?php if ($transaction['username'] === 'admin'): ?>
                                            <span class="ml-2 bg-red-100 text-red-700 text-xs px-2 py-1 rounded-full">Admin</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($transaction['type'] === 'income'): ?>
                                            <span class="bg-green-100 text-green-700 text-xs px-2 py-1 rounded-full">Pemasukan</span>
                                        <?php else: ?>
                                            <span class="bg-red-100 text-red-700 text-xs px-2 py-1 rounded-full">Pengeluaran</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 font-semibold">
                                        <span class="<?= $transaction['type'] === 'income' ? 'text-green-600' : 'text-red-600' ?>">
                                            Rp<?= number_format($transaction['amount'],0,',','.') ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="max-w-xs truncate" title="<?= htmlspecialchars($transaction['description']) ?>">
                                            <?= htmlspecialchars($transaction['description']) ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4"><?= date('d/m/Y', strtotime($transaction['date'])) ?></td>
                                    <td class="px-6 py-4 text-xs text-slate-500">
                                        <?= date('d/m/Y H:i', strtotime($transaction['created_at'])) ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <form method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus transaksi ini?')">
                                            <button type="submit" name="delete_transaction" value="<?= $transaction['id'] ?>" 
                                                    class="text-red-600 hover:text-red-800 font-medium">
                                                <i class="fas fa-trash mr-1"></i>Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                    <div class="mt-8 flex justify-center">
                        <div class="flex space-x-2">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?= $page - 1 ?>" class="px-4 py-2 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 transition-colors">
                                    <i class="fas fa-chevron-left mr-1"></i>Sebelumnya
                                </a>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                <a href="?page=<?= $i ?>" 
                                   class="px-4 py-2 rounded-lg transition-colors <?= $i === $page ? 'bg-blue-500 text-white' : 'bg-white border border-slate-300 hover:bg-slate-50' ?>">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <a href="?page=<?= $page + 1 ?>" class="px-4 py-2 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 transition-colors">
                                    Selanjutnya<i class="fas fa-chevron-right ml-1"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Admin Tips -->
                <div class="bg-gradient-to-r from-orange-50 to-red-50 rounded-2xl p-6 shadow mb-8 animate-fadeInUp">
                    <h3 class="font-semibold text-slate-700 mb-2 flex items-center">
                        <i class="fas fa-exclamation-triangle mr-2 text-orange-400"></i>Tips Manajemen Transaksi
                    </h3>
                    <ul class="list-disc pl-6 text-slate-600 space-y-1">
                        <li>Hati-hati saat menghapus transaksi - aksi ini tidak dapat dibatalkan dan akan mempengaruhi laporan user.</li>
                        <li>Monitor transaksi dengan nilai besar untuk mendeteksi aktivitas mencurigakan.</li>
                        <li>Gunakan pagination untuk melihat semua transaksi dengan efisien.</li>
                        <li>Backup database sebelum melakukan operasi bulk delete.</li>
                    </ul>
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