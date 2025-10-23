<?php
session_start();
require 'includes/db.php';
require 'includes/csrf.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF token
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $error = "Token keamanan tidak valid!";
    } else {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        $errors = [];

        // Validasi username
        if (empty($username) || strlen($username) < 3) {
            $errors[] = "Username minimal 3 karakter!";
        }

        if (strlen($username) > 50) {
            $errors[] = "Username maksimal 50 karakter!";
        }

        // Validasi email
        if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Format email tidak valid!";
        }

        // Validasi phone
        if (!empty($phone)) {
            // Remove non-numeric characters
            $phone_clean = preg_replace('/[^0-9]/', '', $phone);
            if (strlen($phone_clean) < 10 || strlen($phone_clean) > 15) {
                $errors[] = "Nomor telepon harus 10-15 digit!";
            }
            $phone = $phone_clean; // Use cleaned phone number
        }

        // Validasi password
        if (empty($password) || strlen($password) < 6) {
            $errors[] = "Password minimal 6 karakter!";
        }

        if ($password !== $confirm_password) {
            $errors[] = "Konfirmasi password tidak cocok!";
        }

        if (empty($errors)) {
            try {
                // Check if username, email, or phone already exists
                $stmt = $conn->prepare("SELECT username, email, phone FROM users WHERE username = :username OR email = :email OR phone = :phone");
                $stmt->execute(['username' => $username, 'email' => $email, 'phone' => $phone]);
                $existing = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                foreach ($existing as $user) {
                    if ($user['username'] === $username) {
                        $errors[] = "Username sudah terdaftar!";
                    }
                    if ($user['email'] === $email && !empty($email)) {
                        $errors[] = "Email sudah terdaftar!";
                    }
                    if ($user['phone'] === $phone && !empty($phone)) {
                        $errors[] = "Nomor telepon sudah terdaftar!";
                    }
                }

                if (empty($errors)) {
                    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $conn->prepare("INSERT INTO users (username, email, phone, password) VALUES (:username, :email, :phone, :password)");
                    $stmt->execute([
                        'username' => $username, 
                        'email' => $email ?: null, 
                        'phone' => $phone ?: null, 
                        'password' => $hashed_password
                    ]);
                    
                    $_SESSION['success_message'] = "Registrasi berhasil! Silakan login.";
                    header("Location: index.php");
                    exit();
                }
            } catch (PDOException $e) {
                $error = "Terjadi kesalahan saat registrasi!";
            }
        }
        
        if (!empty($errors)) {
            $error = implode("<br>", $errors);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Tailwind CSS CDN - Development use only -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <title>Register - Sarana Tech</title>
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
<body class="min-h-screen bg-gradient-to-br from-blue-50 via-indigo-50 to-purple-50 flex items-center justify-center p-4">
    <!-- Background Pattern -->
    <div class="absolute inset-0 overflow-hidden">
        <div class="absolute -top-40 -right-40 w-80 h-80 bg-gradient-to-br from-blue-400/20 to-purple-400/20 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-40 -left-40 w-80 h-80 bg-gradient-to-tr from-indigo-400/20 to-pink-400/20 rounded-full blur-3xl"></div>
    </div>

    <div class="relative z-10 w-full max-w-md">
        <!-- Header -->
        <div class="text-center mb-8 animate-fadeInUp">
            <div class="w-20 h-20 bg-gradient-to-br from-green-500 to-emerald-600 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg">
                <i class="fas fa-user-plus text-3xl text-white"></i>
            </div>
            <h1 class="text-3xl font-bold text-gray-800 mb-2">Daftar Akun</h1>
            <p class="text-gray-600">Buat akun baru untuk mengelola keuangan Anda</p>
        </div>

        <!-- Form Card -->
        <div class="glass-effect rounded-3xl shadow-2xl p-8 animate-fadeInUp">
            <?php if (isset($error)): ?>
                <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-xl">
                    <div class="flex items-center">
                        <i class="fas fa-exclamation-circle text-red-500 mr-3"></i>
                        <p class="text-red-700 text-sm"><?= $error ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-6">
                <?= getCSRFTokenField() ?>
                
                <!-- Username -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-user mr-2 text-green-500"></i>Username
                    </label>
                    <input type="text" name="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" 
                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-green-500 focus:ring-4 focus:ring-green-100 bg-white/80 backdrop-blur-sm" 
                           placeholder="Masukkan username" required>
                </div>

                <!-- Email -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-envelope mr-2 text-green-500"></i>Email
                    </label>
                    <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" 
                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-green-500 focus:ring-4 focus:ring-green-100 bg-white/80 backdrop-blur-sm" 
                           placeholder="faridmoreeno@email.com">
                </div>

                <!-- Phone -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-phone mr-2 text-green-500"></i>Nomor Telepon
                    </label>
                    <input type="tel" name="phone" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" 
                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-green-500 focus:ring-4 focus:ring-green-100 bg-white/80 backdrop-blur-sm" 
                           placeholder="082162624903">
                </div>

                <!-- Password -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-lock mr-2 text-green-500"></i>Password
                    </label>
                    <input type="password" name="password" 
                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-green-500 focus:ring-4 focus:ring-green-100 bg-white/80 backdrop-blur-sm" 
                           placeholder="Minimal 6 karakter" required>
                </div>

                <!-- Confirm Password -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-lock mr-2 text-green-500"></i>Konfirmasi Password
                    </label>
                    <input type="password" name="confirm_password" 
                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:border-green-500 focus:ring-4 focus:ring-green-100 bg-white/80 backdrop-blur-sm" 
                           placeholder="Ulangi password" required>
                </div>

                <!-- Submit Button -->
                <button type="submit" 
                        class="w-full bg-gradient-to-r from-green-500 to-emerald-600 text-white py-3 px-6 rounded-xl font-semibold shadow-lg hover:shadow-xl transform hover:scale-105 transition-all duration-300 focus:outline-none focus:ring-4 focus:ring-green-200">
                    <i class="fas fa-user-plus mr-2"></i>Daftar Sekarang
                </button>
            </form>

            <!-- Tips Section -->
            <div class="mt-6 p-4 bg-green-50 rounded-xl border border-green-200">
                <div class="flex items-start">
                    <i class="fas fa-lightbulb text-green-500 mt-1 mr-3"></i>
                    <div class="text-sm text-green-700">
                        <p class="font-semibold mb-1">Tips Keamanan:</p>
                        <ul class="space-y-1 text-xs">
                            <li>• Gunakan password yang kuat (huruf besar, kecil, angka)</li>
                            <li>• Email dan nomor telepon bersifat opsional</li>
                            <li>• Data Anda akan dilindungi dengan aman</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Login Link -->
            <div class="mt-6 text-center">
                <p class="text-gray-600 text-sm">
                    Sudah punya akun? 
                    <a href="index.php" class="text-green-600 hover:text-green-700 font-semibold hover:underline transition-colors">
                        Login di sini
                    </a>
                </p>
            </div>
        </div>
    </div>

    <script>
        // Phone number formatting
        document.querySelector('input[name="phone"]').addEventListener('input', function(e) {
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
</body>
</html>
