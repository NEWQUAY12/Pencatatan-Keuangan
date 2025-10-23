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
    if (isset($_POST['delete_user'])) {
        $delete_user_id = $_POST['delete_user'];
        if ($delete_user_id != $user_id) { // Prevent admin from deleting themselves
            $stmt = $conn->prepare("DELETE FROM users WHERE id = :user_id");
            $stmt->execute(['user_id' => $delete_user_id]);
            $success = "User berhasil dihapus!";
        } else {
            $error = "Tidak dapat menghapus akun admin!";
        }
    }
    
    if (isset($_POST['delete_transaction'])) {
        $delete_transaction_id = $_POST['delete_transaction'];
        $stmt = $conn->prepare("DELETE FROM transactions WHERE id = :transaction_id");
        $stmt->execute(['transaction_id' => $delete_transaction_id]);
        $success = "Transaksi berhasil dihapus!";
    }
}

// Get statistics
$stmt = $conn->prepare("SELECT COUNT(*) as total_users FROM users");
$stmt->execute();
$total_users = $stmt->fetchColumn();

$stmt = $conn->prepare("SELECT COUNT(*) as total_transactions FROM transactions");
$stmt->execute();
$total_transactions = $stmt->fetchColumn();

$stmt = $conn->prepare("SELECT 
    SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income,
    SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expense
    FROM transactions");
$stmt->execute();
$stats = $stmt->fetch();
$total_income = $stats['total_income'] ?? 0;
$total_expense = $stats['total_expense'] ?? 0;
$total_balance = $total_income - $total_expense;

// Get all users
$stmt = $conn->prepare("SELECT id, username, email, phone, created_at FROM users ORDER BY created_at DESC");
$stmt->execute();
$users = $stmt->fetchAll();

// Get recent transactions
$stmt = $conn->prepare("SELECT t.*, u.username FROM transactions t 
                       LEFT JOIN users u ON t.user_id = u.id 
                       ORDER BY t.created_at DESC LIMIT 10");
$stmt->execute();
$recent_transactions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Tailwind CSS CDN - Development use only -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <title>Admin Dashboard - Finance Manager</title>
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
                        <i class="fas fa-shield-alt mr-4 text-red-500"></i>Admin Dashboard
                    </h1>
                    <p class="text-slate-600">Kelola sistem Finance Manager</p>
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
                
                <?php if (isset($error)) : ?>
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl animate-fadeInUp">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-circle text-red-500 mr-3"></i>
                            <p class="text-red-700"><?= $error ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8 animate-fadeInUp">
                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-6 shadow-lg border-l-8 border-blue-400">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-blue-600 text-2xl font-bold"><?= $total_users ?></div>
                                <div class="text-slate-500 text-sm">Total Users</div>
                            </div>
                            <i class="fas fa-users text-3xl text-blue-500"></i>
                        </div>
                    </div>
                    
                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-6 shadow-lg border-l-8 border-green-400">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-green-600 text-2xl font-bold"><?= $total_transactions ?></div>
                                <div class="text-slate-500 text-sm">Total Transaksi</div>
                            </div>
                            <i class="fas fa-exchange-alt text-3xl text-green-500"></i>
                        </div>
                    </div>
                    
                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-6 shadow-lg border-l-8 border-indigo-400">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-indigo-600 text-2xl font-bold">Rp<?= number_format($total_income,0,',','.') ?></div>
                                <div class="text-slate-500 text-sm">Total Pemasukan</div>
                            </div>
                            <i class="fas fa-arrow-up text-3xl text-indigo-500"></i>
                        </div>
                    </div>
                    
                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl p-6 shadow-lg border-l-8 border-purple-400">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="text-purple-600 text-2xl font-bold">Rp<?= number_format($total_balance,0,',','.') ?></div>
                                <div class="text-slate-500 text-sm">Saldo Bersih</div>
                            </div>
                            <i class="fas fa-wallet text-3xl text-purple-500"></i>
                        </div>
                    </div>
                </div>

                <!-- Users Management -->
                <div class="bg-white/80 backdrop-blur-sm rounded-3xl shadow-2xl border border-white/20 p-8 mb-8 animate-fadeInUp">
                    <h2 class="text-2xl font-bold text-slate-800 mb-6 flex items-center">
                        <i class="fas fa-users mr-3 text-blue-500"></i>Manajemen Users
                    </h2>
                    
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-slate-700 uppercase bg-slate-50 rounded-lg">
                                <tr>
                                    <th class="px-6 py-3">ID</th>
                                    <th class="px-6 py-3">Username</th>
                                    <th class="px-6 py-3">Email</th>
                                    <th class="px-6 py-3">Phone</th>
                                    <th class="px-6 py-3">Tanggal Daftar</th>
                                    <th class="px-6 py-3">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                <?php foreach ($users as $user): ?>
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-6 py-4 font-medium">#<?= $user['id'] ?></td>
                                    <td class="px-6 py-4">
                                        <span class="font-semibold"><?= htmlspecialchars($user['username']) ?></span>
                                        <?php if ($user['username'] === 'admin'): ?>
                                            <span class="ml-2 bg-red-100 text-red-700 text-xs px-2 py-1 rounded-full">Admin</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4"><?= htmlspecialchars($user['email'] ?? '-') ?></td>
                                    <td class="px-6 py-4"><?= htmlspecialchars($user['phone'] ?? '-') ?></td>
                                    <td class="px-6 py-4"><?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></td>
                                    <td class="px-6 py-4">
                                        <?php if ($user['username'] !== 'admin'): ?>
                                        <form method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus user ini?')">
                                            <button type="submit" name="delete_user" value="<?= $user['id'] ?>" 
                                                    class="text-red-600 hover:text-red-800 font-medium">
                                                <i class="fas fa-trash mr-1"></i>Hapus
                                            </button>
                                        </form>
                                        <?php else: ?>
                                        <span class="text-slate-400">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Recent Transactions -->
                <div class="bg-white/80 backdrop-blur-sm rounded-3xl shadow-2xl border border-white/20 p-8 mb-8 animate-fadeInUp">
                    <h2 class="text-2xl font-bold text-slate-800 mb-6 flex items-center">
                        <i class="fas fa-exchange-alt mr-3 text-green-500"></i>Transaksi Terbaru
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
                                    <th class="px-6 py-3">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                <?php foreach ($recent_transactions as $transaction): ?>
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-6 py-4 font-medium">#<?= $transaction['id'] ?></td>
                                    <td class="px-6 py-4 font-semibold"><?= htmlspecialchars($transaction['username']) ?></td>
                                    <td class="px-6 py-4">
                                        <?php if ($transaction['type'] === 'income'): ?>
                                            <span class="bg-green-100 text-green-700 text-xs px-2 py-1 rounded-full">Pemasukan</span>
                                        <?php else: ?>
                                            <span class="bg-red-100 text-red-700 text-xs px-2 py-1 rounded-full">Pengeluaran</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 font-semibold">
                                        Rp<?= number_format($transaction['amount'],0,',','.') ?>
                                    </td>
                                    <td class="px-6 py-4"><?= htmlspecialchars($transaction['description']) ?></td>
                                    <td class="px-6 py-4"><?= date('d/m/Y', strtotime($transaction['date'])) ?></td>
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
                </div>

                <!-- Admin Tips -->
                <div class="bg-gradient-to-r from-red-50 to-orange-50 rounded-2xl p-6 shadow mb-8 animate-fadeInUp">
                    <h3 class="font-semibold text-slate-700 mb-2 flex items-center">
                        <i class="fas fa-exclamation-triangle mr-2 text-orange-400"></i>Tips Admin
                    </h3>
                    <ul class="list-disc pl-6 text-slate-600 space-y-1">
                        <li>Hati-hati saat menghapus user atau transaksi - aksi ini tidak dapat dibatalkan.</li>
                        <li>Admin tidak dapat menghapus akun admin sendiri untuk keamanan sistem.</li>
                        <li>Monitor aktivitas user secara berkala untuk mendeteksi aktivitas mencurigakan.</li>
                        <li>Backup database secara rutin untuk mencegah kehilangan data.</li>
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