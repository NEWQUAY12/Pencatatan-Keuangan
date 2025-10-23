<?php
// Check if user is admin
if (!isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit();
}

require '../includes/db.php';

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT username FROM users WHERE id = :user_id");
$stmt->execute(['user_id' => $user_id]);
$current_user = $stmt->fetch();

if ($current_user['username'] !== 'codetech.id') {
    header("Location: ../dashboard.php");
    exit();
}
?>

<!-- Admin Navigation -->
<div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg border border-white/20 p-4 mb-6">
    <nav class="flex flex-wrap gap-2">
        <a href="index.php" class="px-4 py-2 rounded-lg bg-blue-100 text-blue-700 font-medium hover:bg-blue-200 transition-colors">
            <i class="fas fa-tachometer-alt mr-2"></i>Dashboard
        </a>
        <a href="users.php" class="px-4 py-2 rounded-lg bg-slate-100 text-slate-700 font-medium hover:bg-slate-200 transition-colors">
            <i class="fas fa-users mr-2"></i>Manajemen Users
        </a>
        <a href="transactions.php" class="px-4 py-2 rounded-lg bg-slate-100 text-slate-700 font-medium hover:bg-slate-200 transition-colors">
            <i class="fas fa-exchange-alt mr-2"></i>Manajemen Transaksi
        </a>
        <a href="user_statistics.php" class="px-4 py-2 rounded-lg bg-slate-100 text-slate-700 font-medium hover:bg-slate-200 transition-colors">
            <i class="fas fa-chart-bar mr-2"></i>Statistik User
        </a>
        <a href="../dashboard.php" class="px-4 py-2 rounded-lg bg-green-100 text-green-700 font-medium hover:bg-green-200 transition-colors">
            <i class="fas fa-arrow-left mr-2"></i>Kembali ke Dashboard
        </a>
        <a href="../logout.php" class="px-4 py-2 rounded-lg bg-red-100 text-red-700 font-medium hover:bg-red-200 transition-colors">
            <i class="fas fa-sign-out-alt mr-2"></i>Logout
        </a>
    </nav>
</div> 