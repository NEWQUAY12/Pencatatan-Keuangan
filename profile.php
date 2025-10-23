<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require 'includes/db.php';

// Ambil ID pengguna dari sesi
$user_id = $_SESSION['user_id'];

// Ambil data pengguna berdasarkan user_id
$stmt_user = $conn->prepare("SELECT * FROM users WHERE id = :user_id");
$stmt_user->execute(['user_id' => $user_id]);
$user = $stmt_user->fetch(PDO::FETCH_ASSOC);

// Ambil statistik transaksi
$stmt_stats = $conn->prepare("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as total_income,
    SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as total_expense
    FROM transactions WHERE user_id = :user_id");
$stmt_stats->execute(['user_id' => $user_id]);
$stats = $stmt_stats->fetch(PDO::FETCH_ASSOC);
$total_trans = $stats['total'] ?? 0;
$total_income = $stats['total_income'] ?? 0;
$total_expense = $stats['total_expense'] ?? 0;
$balance = $total_income - $total_expense;

// Statistik bulan ini
$month = date('m');
$year = date('Y');
$stmt_month = $conn->prepare("SELECT 
    SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as income,
    SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expense
    FROM transactions WHERE user_id = :user_id AND MONTH(date) = :month AND YEAR(date) = :year");
$stmt_month->execute(['user_id' => $user_id, 'month' => $month, 'year' => $year]);
$month_stats = $stmt_month->fetch(PDO::FETCH_ASSOC);
$month_income = $month_stats['income'] ?? 0;
$month_expense = $month_stats['expense'] ?? 0;

// Menangani perubahan password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Validasi password baru dan konfirmasi
    if ($new_password !== $confirm_password) {
        $error = "Password baru dan konfirmasi password tidak cocok.";
    } elseif (password_verify($current_password, $user['password'])) {
        // Update password jika valid
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt_update = $conn->prepare("UPDATE users SET password = :password WHERE id = :user_id");
        $stmt_update->execute(['password' => $hashed_password, 'user_id' => $user_id]);
        $success = "Password berhasil diperbarui.";
    } else {
        $error = "Password saat ini salah.";
    }
}

// Menangani update profile
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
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
            $stmt->execute(['username' => $new_username, 'email' => $new_email, 'phone' => $new_phone, 'user_id' => $user_id]);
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
                    'user_id' => $user_id
                ]);
                
                // Update session username
                $_SESSION['username'] = $new_username;
                
                $success = "Profil berhasil diperbarui!";
                
                // Refresh user data
                $stmt = $conn->prepare("SELECT * FROM users WHERE id = :user_id");
                $stmt->execute(['user_id' => $user_id]);
                $user = $stmt->fetch();
            }
        } catch (PDOException $e) {
            $error = "Terjadi kesalahan saat memperbarui profil!";
        }
    }
    
    if (!empty($errors)) {
        $error = implode("<br>", $errors);
    }
}

// Logout dan menghapus session
if (isset($_POST['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Tailwind CSS CDN - Development use only -->
    <script src="https://cdn.tailwindcss.com"></script>
    <title>Profil Saya</title>
</head>
<body class="bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-50 min-h-screen">
    <div class="flex flex-col lg:flex-row min-h-screen">
        <!-- Sidebar -->
        <div class="lg:w-1/4 w-full lg:h-screen overflow-y-auto lg:sticky lg:top-0 z-20">
            <?php include 'includes/sidebar.php'; ?>
        </div>
        <!-- Main Content -->
        <main class="flex-1 overflow-y-auto p-4 md:p-8 pt-20 lg:pt-8">
            <!-- Header Profil Glassmorphism -->
            <div class="relative max-w-4xl mx-auto flex flex-col items-center py-6 md:py-12 px-4 mb-8 md:mb-12 animate-fadeInUp">
                <!-- Subtle Pattern -->
                <div class="absolute inset-0 z-0 pointer-events-none">
                    <svg width="100%" height="100%" class="opacity-10">
                        <defs>
                            <pattern id="dots" x="0" y="0" width="20" height="20" patternUnits="userSpaceOnUse">
                                <circle cx="1" cy="1" r="1" fill="#888" />
                            </pattern>
                        </defs>
                        <rect width="100%" height="100%" fill="url(#dots)" />
                    </svg>
                </div>
                <div class="relative z-10 w-full flex flex-col items-center">
                    <div class="w-24 h-24 md:w-32 md:h-32 bg-gradient-to-br from-white/80 via-slate-200 to-white/60 rounded-full flex items-center justify-center shadow-2xl border-4 border-white/60 mb-4 ring-4 ring-indigo-100 animate-fadeInUp">
                        <span class="text-4xl md:text-6xl font-bold text-slate-700 drop-shadow-lg select-none">
                            <?= strtoupper(substr($user['username'], 0, 1)) ?>
                        </span>
                    </div>
                    <div class="bg-white/70 backdrop-blur-lg rounded-2xl shadow-xl px-4 md:px-8 py-4 md:py-6 flex flex-col items-center border border-white/30 w-full max-w-sm">
                        <h1 class="text-2xl md:text-3xl font-bold text-slate-800 mb-1 animate-fadeInUp text-center"><?= htmlspecialchars($user['username']) ?></h1>
                        <p class="text-indigo-500 text-sm md:text-base mb-2 font-semibold animate-fadeInUp">User Aktif</p>
                        <span class="inline-block bg-indigo-100 text-indigo-700 text-xs px-3 md:px-4 py-1 rounded-full font-semibold tracking-wide mb-2 animate-fadeInUp">ID: <?= $user['id'] ?></span>
                        <p class="text-slate-600 text-xs md:text-sm animate-fadeInUp text-center">Email: <?= htmlspecialchars($user['email'] ?? '-') ?></p>
                    </div>
                </div>
            </div>
            <!-- Statistik Mini Cards -->
            <div class="max-w-4xl mx-auto grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-6 -mt-10 md:-mt-20 mb-8 md:mb-12 animate-fadeInUp">
                <div class="bg-white/80 backdrop-blur-sm rounded-xl md:rounded-2xl p-3 md:p-6 shadow-lg border-l-4 md:border-l-8 border-blue-400 flex flex-col items-center">
                    <div class="text-blue-600 text-lg md:text-2xl font-bold mb-1"><?= $total_trans ?></div>
                    <div class="text-slate-500 text-xs text-center">Total Transaksi</div>
                </div>
                <div class="bg-white/80 backdrop-blur-sm rounded-xl md:rounded-2xl p-3 md:p-6 shadow-lg border-l-4 md:border-l-8 border-green-400 flex flex-col items-center">
                    <div class="text-green-600 text-lg md:text-2xl font-bold mb-1">Rp<?= number_format($total_income,0,',','.') ?></div>
                    <div class="text-slate-500 text-xs text-center">Total Pemasukan</div>
                </div>
                <div class="bg-white/80 backdrop-blur-sm rounded-xl md:rounded-2xl p-3 md:p-6 shadow-lg border-l-4 md:border-l-8 border-red-400 flex flex-col items-center">
                    <div class="text-red-600 text-lg md:text-2xl font-bold mb-1">Rp<?= number_format($total_expense,0,',','.') ?></div>
                    <div class="text-slate-500 text-xs text-center">Total Pengeluaran</div>
                </div>
                <div class="bg-white/80 backdrop-blur-sm rounded-xl md:rounded-2xl p-3 md:p-6 shadow-lg border-l-4 md:border-l-8 border-indigo-400 flex flex-col items-center">
                    <div class="text-indigo-600 text-lg md:text-2xl font-bold mb-1">Rp<?= number_format($balance,0,',','.') ?></div>
                    <div class="text-slate-500 text-xs text-center">Saldo Bersih</div>
                </div>
            </div>
            <!-- Info User Card -->
            <div class="max-w-4xl mx-auto bg-white/80 backdrop-blur-sm rounded-2xl md:rounded-3xl shadow-2xl border border-white/20 p-4 md:p-8 mb-8 md:mb-10 animate-fadeInUp">
                <h2 class="text-xl md:text-2xl font-bold text-slate-800 mb-4 md:mb-6 flex items-center"><i class="fas fa-id-card mr-2 md:mr-3 text-blue-500"></i> Info Akun</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                    <div>
                        <div class="mb-3">
                            <div class="text-xs text-slate-500 mb-1">Username</div>
                            <div class="text-base md:text-lg font-semibold text-slate-800"><?= htmlspecialchars($user['username']) ?></div>
                        </div>
                        <div class="mb-3">
                            <div class="text-xs text-slate-500 mb-1">Email</div>
                            <div class="text-base md:text-lg font-semibold text-slate-800 break-words"><?= htmlspecialchars($user['email'] ?? '-') ?></div>
                        </div>
                        <div class="mb-3">
                            <div class="text-xs text-slate-500 mb-1">Nomor Telepon</div>
                            <div class="text-base md:text-lg font-semibold text-slate-800"><?= htmlspecialchars($user['phone'] ?? '-') ?></div>
                        </div>
                    </div>
                    <div>
                        <div class="mb-3">
                            <div class="text-xs text-slate-500 mb-1">ID User</div>
                            <div class="text-base md:text-lg font-semibold text-slate-800">#<?= $user['id'] ?></div>
                        </div>
                        <div class="mb-3">
                            <div class="text-xs text-slate-500 mb-1">Status</div>
                            <div class="inline-block bg-blue-100 text-blue-700 px-3 py-1 rounded-full text-xs font-semibold">Aktif</div>
                        </div>
                    </div>
                </div>
                <div class="mt-6 md:mt-8 flex justify-end">
                    <button id="editProfileBtn" type="button" class="bg-gradient-to-r from-blue-500 to-indigo-500 text-white px-4 md:px-6 py-2 rounded-xl shadow hover:scale-105 transition-all font-semibold focus:outline-none text-sm md:text-base">Edit Profil</button>
                </div>
            </div>
            <!-- Statistik Bulan Ini -->
            <div class="max-w-4xl mx-auto grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6 mb-8 md:mb-10 animate-fadeInUp">
                <div class="bg-white/80 backdrop-blur-sm rounded-xl md:rounded-2xl p-4 md:p-6 shadow-lg border-l-4 md:border-l-8 border-green-400 flex flex-col items-center">
                    <div class="text-green-600 text-lg md:text-xl font-bold mb-1">Rp<?= number_format($month_income,0,',','.') ?></div>
                    <div class="text-slate-500 text-xs text-center">Pemasukan Bulan Ini</div>
                </div>
                <div class="bg-white/80 backdrop-blur-sm rounded-xl md:rounded-2xl p-4 md:p-6 shadow-lg border-l-4 md:border-l-8 border-red-400 flex flex-col items-center">
                    <div class="text-red-600 text-lg md:text-xl font-bold mb-1">Rp<?= number_format($month_expense,0,',','.') ?></div>
                    <div class="text-slate-500 text-xs text-center">Pengeluaran Bulan Ini</div>
                </div>
            </div>
            <!-- Ganti Password -->
            <div class="max-w-4xl mx-auto bg-white/80 backdrop-blur-sm rounded-2xl md:rounded-3xl shadow-2xl border border-white/20 p-4 md:p-8 mb-8 md:mb-10 animate-fadeInUp">
                <h2 class="text-xl md:text-2xl font-bold text-slate-800 mb-4 md:mb-6 flex items-center"><i class="fas fa-key mr-2 md:mr-3 text-indigo-500"></i> Ganti Password</h2>
                <?php if (isset($success)) : ?>
                    <div class="mb-4 text-green-600 font-semibold bg-green-50 border border-green-200 rounded-lg p-3 animate-fadeInUp text-sm md:text-base"><?= $success ?></div>
                <?php endif; ?>
                <?php if (isset($error)) : ?>
                    <div class="mb-4 text-red-600 font-semibold bg-red-50 border border-red-200 rounded-lg p-3 animate-fadeInUp text-sm md:text-base"><?= $error ?></div>
                <?php endif; ?>
                <form action="" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Password Saat Ini</label>
                        <input type="password" name="current_password" class="w-full p-3 border-2 border-slate-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all duration-300 bg-white/50 backdrop-blur-sm" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Password Baru</label>
                        <input type="password" name="new_password" class="w-full p-3 border-2 border-slate-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all duration-300 bg-white/50 backdrop-blur-sm" required>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Konfirmasi Password Baru</label>
                        <input type="password" name="confirm_password" class="w-full p-3 border-2 border-slate-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all duration-300 bg-white/50 backdrop-blur-sm" required>
                    </div>
                    <div class="md:col-span-2 flex items-end">
                        <button type="submit" name="change_password" class="w-full bg-gradient-to-r from-blue-500 to-indigo-500 hover:from-blue-600 hover:to-indigo-600 text-white font-bold py-3 px-6 rounded-xl shadow-lg hover:shadow-xl transform hover:scale-105 transition-all duration-300 focus:ring-4 focus:ring-blue-100 focus:outline-none">Ganti Password</button>
                    </div>
                </form>
                <form action="" method="POST" class="mt-6 md:mt-8 flex justify-end">
                    <button type="submit" name="logout" class="bg-gradient-to-r from-red-500 to-pink-500 text-white px-4 md:px-6 py-2 rounded-xl shadow hover:scale-105 transition-all font-semibold text-sm md:text-base">Logout</button>
                </form>
            </div>
            <!-- Tips & Insight -->
            <div class="max-w-4xl mx-auto bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl md:rounded-2xl p-4 md:p-6 shadow mb-8 animate-fadeInUp">
                <h3 class="font-semibold text-slate-700 mb-2 flex items-center text-sm md:text-base"><i class="fas fa-lightbulb mr-2 text-yellow-400"></i> Tips Akun</h3>
                <ul class="list-disc pl-4 md:pl-6 text-slate-600 space-y-1 text-sm md:text-base">
                    <li>Gunakan password yang kuat dan berbeda dari akun lain.</li>
                    <li>Jangan bagikan data login Anda ke siapapun.</li>
                    <li>Perbarui data profil Anda secara berkala untuk keamanan dan kemudahan.</li>
                    <li>Keluar dari akun setelah selesai menggunakan aplikasi di perangkat umum.</li>
                </ul>
            </div>
        </main>
    </div>
    <!-- Modal Edit Profil -->
    <div id="editProfileModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 backdrop-blur-sm hidden p-4">
        <div class="bg-white/90 rounded-xl md:rounded-2xl shadow-2xl p-4 md:p-8 w-full max-w-md relative animate-fadeInUp max-h-[90vh] overflow-y-auto">
            <button id="closeEditProfile" class="absolute top-2 md:top-4 right-2 md:right-4 text-slate-400 hover:text-red-500 text-xl md:text-2xl font-bold">&times;</button>
            <h2 class="text-xl md:text-2xl font-bold text-slate-800 mb-4 md:mb-6 flex items-center"><i class="fas fa-user-edit mr-2 md:mr-3 text-indigo-500"></i> Edit Profil</h2>
            
            <?php if (isset($success)) : ?>
                <div class="mb-4 text-green-600 font-semibold bg-green-50 border border-green-200 rounded-lg p-3 text-sm md:text-base"><?= $success ?></div>
            <?php endif; ?>
            <?php if (isset($error)) : ?>
                <div class="mb-4 text-red-600 font-semibold bg-red-50 border border-red-200 rounded-lg p-3 text-sm md:text-base"><?= $error ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Username</label>
                    <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" class="w-full p-3 border-2 border-slate-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all duration-300 bg-white/50 backdrop-blur-sm" required>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" class="w-full p-3 border-2 border-slate-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all duration-300 bg-white/50 backdrop-blur-sm" placeholder="contoh@email.com (opsional)">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Telepon</label>
                    <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" class="w-full p-3 border-2 border-slate-200 rounded-xl focus:border-blue-500 focus:ring-4 focus:ring-blue-100 transition-all duration-300 bg-white/50 backdrop-blur-sm" placeholder="081234567890 (opsional)">
                </div>
                <div class="flex flex-col sm:flex-row justify-end gap-2 mt-6">
                    <button type="button" id="cancelEditProfile" class="px-4 md:px-6 py-2 rounded-xl bg-slate-200 text-slate-700 font-semibold hover:bg-slate-300 transition-all text-sm md:text-base">Batal</button>
                    <button type="submit" name="update_profile" class="px-4 md:px-6 py-2 rounded-xl bg-gradient-to-r from-blue-500 to-indigo-500 text-white font-semibold shadow hover:scale-105 transition-all text-sm md:text-base">Simpan</button>
                </div>
            </form>
        </div>
    </div>
    <script>
    // Modal Edit Profil
    const editBtn = document.getElementById('editProfileBtn');
    const modal = document.getElementById('editProfileModal');
    const closeBtn = document.getElementById('closeEditProfile');
    const cancelBtn = document.getElementById('cancelEditProfile');
    
    if (editBtn) {
        editBtn.addEventListener('click', () => { modal.classList.remove('hidden'); });
    }
    if (closeBtn) {
        closeBtn.addEventListener('click', () => { modal.classList.add('hidden'); });
    }
    if (cancelBtn) {
        cancelBtn.addEventListener('click', () => { modal.classList.add('hidden'); });
    }
    
    // Close modal when clicking outside
    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.add('hidden');
            }
        });
    }
    
    // Phone number formatting
    const phoneInput = document.querySelector('input[name="phone"]');
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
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
    }
    
    // Responsive adjustments
    function adjustForMobile() {
        const isMobile = window.innerWidth < 768;
        const mainContent = document.querySelector('main');
        
        if (isMobile && mainContent) {
            mainContent.style.paddingTop = '80px';
        }
    }
    
    // Run on load and resize
    window.addEventListener('load', adjustForMobile);
    window.addEventListener('resize', adjustForMobile);
    </script>
    <style>
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .animate-fadeInUp { animation: fadeInUp 0.7s cubic-bezier(.4,0,.2,1); }
    
    /* Responsive improvements */
    @media (max-width: 640px) {
        .text-4xl { font-size: 1.5rem; }
        .text-2xl { font-size: 1.25rem; }
        .text-xl { font-size: 1.125rem; }
        .p-4 { padding: 0.75rem; }
        .px-4 { padding-left: 0.75rem; padding-right: 0.75rem; }
        .py-4 { padding-top: 0.75rem; padding-bottom: 0.75rem; }
        .gap-3 { gap: 0.5rem; }
        .mb-8 { margin-bottom: 1.5rem; }
        .rounded-xl { border-radius: 0.5rem; }
    }
    
    /* Ensure proper spacing on mobile */
    @media (max-width: 768px) {
        main {
            padding-left: 1rem !important;
            padding-right: 1rem !important;
        }
        
        .max-w-4xl {
            max-width: 100%;
        }
        
        /* Improve card readability on mobile */
        .bg-white\/80 {
            background-color: rgba(255, 255, 255, 0.9);
        }
        
        /* Better touch targets */
        button {
            min-height: 44px;
        }
        
        input, textarea, select {
            min-height: 44px;
        }
    }
    
    /* Prevent horizontal scroll on mobile */
    body {
        overflow-x: hidden;
    }
    
    /* Improve modal on mobile */
    @media (max-width: 640px) {
        #editProfileModal .bg-white\/90 {
            margin: 1rem;
            max-height: calc(100vh - 2rem);
        }
    }
    </style>
</body>
</html>
