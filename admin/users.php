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
    
    if (isset($_POST['update_user'])) {
        $update_user_id = $_POST['user_id'];
        $new_username = trim($_POST['username']);
        $new_email = trim($_POST['email']);
        $new_phone = trim($_POST['phone']);
        
        $errors = [];
        
        // Validasi username
        if (empty($new_username) || strlen($new_username) < 3) {
            $errors[] = "Username minimal 3 karakter!";
        }
        
        if (strlen($new_username) > 50) {
            $errors[] = "Username maksimal 50 karakter!";
        }
        
        // Validasi email
        if (!empty($new_email) && !filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Format email tidak valid!";
        }
        
        // Validasi phone
        if (!empty($new_phone)) {
            $phone_clean = preg_replace('/[^0-9]/', '', $new_phone);
            if (strlen($phone_clean) < 10 || strlen($phone_clean) > 15) {
                $errors[] = "Nomor telepon harus 10-15 digit!";
            }
            $new_phone = $phone_clean;
        }
        
        if (empty($errors)) {
            try {
                // Check if username, email, or phone already exists (excluding current user)
                $stmt = $conn->prepare("SELECT username, email, phone FROM users WHERE (username = :username OR email = :email OR phone = :phone) AND id != :user_id");
                $stmt->execute(['username' => $new_username, 'email' => $new_email, 'phone' => $new_phone, 'user_id' => $update_user_id]);
                $existing = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($existing as $existing_user) {
                    if ($existing_user['username'] === $new_username) {
                        $errors[] = "Username sudah digunakan!";
                    }
                    if ($existing_user['email'] === $new_email && !empty($new_email)) {
                        $errors[] = "Email sudah digunakan!";
                    }
                    if ($existing_user['phone'] === $new_phone && !empty($new_phone)) {
                        $errors[] = "Nomor telepon sudah digunakan!";
                    }
                }
                
                if (empty($errors)) {
                    $stmt_update = $conn->prepare("UPDATE users SET username = :username, email = :email, phone = :phone WHERE id = :user_id");
                    $stmt_update->execute([
                        'username' => $new_username,
                        'email' => $new_email ?: null,
                        'phone' => $new_phone ?: null,
                        'user_id' => $update_user_id
                    ]);
                    
                    $success = "User berhasil diperbarui!";
                }
            } catch (PDOException $e) {
                $error = "Terjadi kesalahan saat memperbarui user!";
            }
        }
        
        if (!empty($errors)) {
            $error = implode("<br>", $errors);
        }
    }
}

// Get all users with transaction count
$stmt = $conn->prepare("SELECT u.*, 
                       (SELECT COUNT(*) FROM transactions WHERE user_id = u.id) as transaction_count,
                       (SELECT SUM(amount) FROM transactions WHERE user_id = u.id AND type = 'income') as total_income,
                       (SELECT SUM(amount) FROM transactions WHERE user_id = u.id AND type = 'expense') as total_expense
                       FROM users u ORDER BY u.created_at DESC");
$stmt->execute();
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Tailwind CSS CDN - Development use only -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <title>Manajemen Users - Admin</title>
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
                        <i class="fas fa-users mr-4 text-blue-500"></i>Manajemen Users
                    </h1>
                    <p class="text-slate-600">Kelola semua user dalam sistem</p>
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

                <!-- Users Table -->
                <div class="bg-white/80 backdrop-blur-sm rounded-3xl shadow-2xl border border-white/20 p-8 mb-8 animate-fadeInUp">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-slate-700 uppercase bg-slate-50 rounded-lg">
                                <tr>
                                    <th class="px-6 py-3">ID</th>
                                    <th class="px-6 py-3">Username</th>
                                    <th class="px-6 py-3">Email</th>
                                    <th class="px-6 py-3">Phone</th>
                                    <th class="px-6 py-3">Transaksi</th>
                                    <th class="px-6 py-3">Saldo</th>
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
                                    <td class="px-6 py-4">
                                        <span class="bg-blue-100 text-blue-700 text-xs px-2 py-1 rounded-full">
                                            <?= $user['transaction_count'] ?> transaksi
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php 
                                        $balance = ($user['total_income'] ?? 0) - ($user['total_expense'] ?? 0);
                                        $balance_class = $balance >= 0 ? 'text-green-600' : 'text-red-600';
                                        ?>
                                        <span class="font-semibold <?= $balance_class ?>">
                                            Rp<?= number_format($balance,0,',','.') ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4"><?= date('d/m/Y H:i', strtotime($user['created_at'])) ?></td>
                                    <td class="px-6 py-4">
                                        <div class="flex space-x-2">
                                            <button onclick="editUser(<?= $user['id'] ?>)" 
                                                    class="text-blue-600 hover:text-blue-800 font-medium">
                                                <i class="fas fa-edit mr-1"></i>Edit
                                            </button>
                                            <?php if ($user['username'] !== 'admin'): ?>
                                            <form method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus user ini?')">
                                                <button type="submit" name="delete_user" value="<?= $user['id'] ?>" 
                                                        class="text-red-600 hover:text-red-800 font-medium">
                                                    <i class="fas fa-trash mr-1"></i>Hapus
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Edit User Modal -->
    <div id="editUserModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm hidden">
        <div class="bg-white/90 rounded-2xl shadow-2xl p-8 w-full max-w-md relative animate-fadeInUp">
            <button onclick="closeEditModal()" class="absolute top-4 right-4 text-slate-400 hover:text-red-500 text-2xl font-bold">&times;</button>
            <h2 class="text-2xl font-bold text-slate-800 mb-6 flex items-center">
                <i class="fas fa-user-edit mr-3 text-blue-500"></i> Edit User
            </h2>
            
            <form method="POST" action="">
                <input type="hidden" name="user_id" id="edit_user_id">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Username</label>
                    <input type="text" name="username" id="edit_username" 
                           class="w-full p-3 border-2 border-slate-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all duration-300 bg-white/50 backdrop-blur-sm" required>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                    <input type="email" name="email" id="edit_email" 
                           class="w-full p-3 border-2 border-slate-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all duration-300 bg-white/50 backdrop-blur-sm" placeholder="contoh@email.com (opsional)">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Telepon</label>
                    <input type="tel" name="phone" id="edit_phone" 
                           class="w-full p-3 border-2 border-slate-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all duration-300 bg-white/50 backdrop-blur-sm" placeholder="081234567890 (opsional)">
                </div>
                <div class="flex justify-end gap-2 mt-6">
                    <button type="button" onclick="closeEditModal()" class="px-6 py-2 rounded-xl bg-slate-200 text-slate-700 font-semibold hover:bg-slate-300 transition-all">Batal</button>
                    <button type="submit" name="update_user" class="px-6 py-2 rounded-xl bg-gradient-to-r from-blue-500 to-indigo-500 text-white font-semibold shadow hover:scale-105 transition-all">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editUser(userId) {
            // Get user data and populate modal
            const user = <?= json_encode($users) ?>.find(u => u.id == userId);
            if (user) {
                document.getElementById('edit_user_id').value = user.id;
                document.getElementById('edit_username').value = user.username;
                document.getElementById('edit_email').value = user.email || '';
                document.getElementById('edit_phone').value = user.phone || '';
                document.getElementById('editUserModal').classList.remove('hidden');
            }
        }

        function closeEditModal() {
            document.getElementById('editUserModal').classList.add('hidden');
        }

        // Phone number formatting
        document.getElementById('edit_phone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 0) {
                if (value.startsWith('0')) {
                    value = value.substring(1);
                }
                if (value.length > 15) {
                    value = value.substring(0, 15);
                }
            }
            e.target.value = value;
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