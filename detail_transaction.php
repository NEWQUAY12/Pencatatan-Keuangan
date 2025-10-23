<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Pastikan ID diterima dan valid
if (isset($_GET['id'])) {
    $transaction_id = $_GET['id'];
    require 'includes/db.php';

    // Ambil detail transaksi berdasarkan ID dan user_id untuk keamanan
    // Hapus LEFT JOIN yang tidak lagi relevan
    $stmt = $conn->prepare("SELECT * FROM transactions WHERE id = :id AND user_id = :user_id");
    $stmt->execute(['id' => $transaction_id, 'user_id' => $_SESSION['user_id']]);
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);

    // Proses deskripsi untuk mendapatkan kategori dan deskripsi bersih
    if ($transaction) {
        $full_description = $transaction['description'];
        $category_display = 'Pribadi'; // Kategori default
        $clean_description = $full_description; // Deskripsi default

        if (strpos($full_description, '[Usaha Laundry]') !== false) {
            $category_display = 'Usaha Laundry';
            $clean_description = trim(str_replace('[Usaha Laundry]', '', $full_description));
        } elseif (strpos($full_description, '[Sarana Tech]') !== false) {
            $category_display = 'Sarana Tech';
            $clean_description = trim(str_replace('[Sarana Tech]', '', $full_description));
        }
    } else {
        die("Transaksi tidak ditemukan!");
    }
} else {
    die("ID transaksi tidak diberikan!");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <title>Detail Transaksi - Finance Manager</title>
</head>
<body class="bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-50 min-h-screen">
    <div class="flex flex-col lg:flex-row h-full lg:h-screen">
        <div class="lg:w-1/4 w-full">
            <?php include 'includes/sidebar.php'; ?>
        </div>

        <main class="flex-1 overflow-y-auto bg-gradient-to-br from-slate-50 via-blue-50 to-indigo-50 pt-16 lg:pt-0">
            <header class="bg-white/80 backdrop-blur-sm shadow-sm p-6 border-b border-slate-200">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold bg-gradient-to-r from-slate-800 to-slate-600 bg-clip-text text-transparent">
                            Detail Transaksi
                        </h1>
                        <p class="text-slate-600 mt-1">
                            Informasi lengkap transaksi keuangan
                        </p>
                    </div>
                    
                    <div class="flex items-center space-x-4">
                        <div class="text-right">
                            <p class="text-sm text-slate-600">ID Transaksi</p>
                            <p class="text-lg font-bold text-slate-800">#<?= $transaction['id'] ?></p>
                        </div>
                        <div class="w-12 h-12 bg-gradient-to-r from-indigo-500 to-purple-500 rounded-full flex items-center justify-center">
                            <i class="fas fa-receipt text-white"></i>
                        </div>
                    </div>
                </div>
            </header>

            <div class="p-6">
                <div class="max-w-4xl mx-auto">
                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg border border-white/20 p-6 mb-6">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-4">
                                <div class="w-16 h-16 bg-gradient-to-r <?= $transaction['type'] == 'income' ? 'from-green-500 to-emerald-500' : 'from-red-500 to-pink-500' ?> rounded-2xl flex items-center justify-center">
                                    <i class="fas <?= $transaction['type'] == 'income' ? 'fa-arrow-up' : 'fa-arrow-down' ?> text-white text-2xl"></i>
                                </div>
                                <div>
                                    <h2 class="text-2xl font-bold text-slate-800">
                                        <?= $transaction['type'] == 'income' ? 'Pemasukan' : 'Pengeluaran' ?>
                                    </h2>
                                    <p class="text-slate-600">
                                        <?= date('d F Y', strtotime($transaction['date'])) ?>
                                    </p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="text-3xl font-bold <?= $transaction['type'] == 'income' ? 'text-green-600' : 'text-red-600' ?>">
                                    <?= $transaction['type'] == 'income' ? '+' : '-' ?>Rp <?= number_format($transaction['amount'], 0, ',', '.') ?>
                                </p>
                                <p class="text-sm text-slate-500">
                                    <?= $transaction['type'] == 'income' ? 'Diterima' : 'Dikeluarkan' ?>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                        <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg border border-white/20 p-6">
                            <div class="flex items-center mb-4">
                                <div class="w-10 h-10 bg-blue-100 rounded-xl flex items-center justify-center mr-3">
                                    <i class="fas fa-file-alt text-blue-600"></i>
                                </div>
                                <h3 class="text-lg font-semibold text-slate-800">Deskripsi</h3>
                            </div>
                            <p class="text-slate-700 text-lg leading-relaxed">
                                <?= htmlspecialchars($clean_description) ?>
                            </p>
                        </div>

                        <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg border border-white/20 p-6">
                            <div class="flex items-center mb-4">
                                <div class="w-10 h-10 bg-purple-100 rounded-xl flex items-center justify-center mr-3">
                                    <i class="fas fa-calendar-alt text-purple-600"></i>
                                </div>
                                <h3 class="text-lg font-semibold text-slate-800">Tanggal Transaksi</h3>
                            </div>
                            <div class="space-y-2">
                                <p class="text-2xl font-bold text-slate-800">
                                    <?= date('d', strtotime($transaction['date'])) ?>
                                </p>
                                <p class="text-slate-600">
                                    <?= date('F Y', strtotime($transaction['date'])) ?>
                                </p>
                                <p class="text-sm text-slate-500">
                                    <?= date('l', strtotime($transaction['date'])) ?>
                                </p>
                            </div>
                        </div>

                        <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg border border-white/20 p-6">
                            <div class="flex items-center mb-4">
                                <div class="w-10 h-10 bg-green-100 rounded-xl flex items-center justify-center mr-3">
                                    <i class="fas fa-money-bill-wave text-green-600"></i>
                                </div>
                                <h3 class="text-lg font-semibold text-slate-800">Jumlah</h3>
                            </div>
                            <div class="space-y-2">
                                <p class="text-3xl font-bold <?= $transaction['type'] == 'income' ? 'text-green-600' : 'text-red-600' ?>">
                                    Rp <?= number_format($transaction['amount'], 0, ',', '.') ?>
                                </p>
                                <p class="text-sm text-slate-500">
                                    <?= $transaction['type'] == 'income' ? 'Pemasukan' : 'Pengeluaran' ?>
                                </p>
                            </div>
                        </div>

                        <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg border border-white/20 p-6">
                            <div class="flex items-center mb-4">
                                <div class="w-10 h-10 bg-orange-100 rounded-xl flex items-center justify-center mr-3">
                                    <i class="fas fa-tags text-orange-600"></i>
                                </div>
                                <h3 class="text-lg font-semibold text-slate-800">Kategori</h3>
                            </div>
                            <div class="space-y-2">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-orange-100 text-orange-800">
                                    <i class="fas fa-tag mr-2"></i>
                                    <?= htmlspecialchars($category_display) ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white/80 backdrop-blur-sm rounded-2xl shadow-lg border border-white/20 p-6 mb-6">
                        <div class="flex items-center mb-6">
                            <div class="w-10 h-10 bg-indigo-100 rounded-xl flex items-center justify-center mr-3">
                                <i class="fas fa-clock text-indigo-600"></i>
                            </div>
                            <h3 class="text-lg font-semibold text-slate-800">Timeline Transaksi</h3>
                        </div>
                        
                        <div class="relative">
                            <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gradient-to-b from-indigo-500 to-purple-500"></div>
                            
                            <div class="space-y-6">
                                <div class="flex items-center">
                                    <div class="w-8 h-8 bg-indigo-500 rounded-full flex items-center justify-center mr-4 relative z-10">
                                        <i class="fas fa-plus text-white text-xs"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="font-semibold text-slate-800">Transaksi Dibuat</p>
                                        <p class="text-sm text-slate-600"><?= date('d F Y H:i', strtotime($transaction['date'])) ?></p>
                                    </div>
                                </div>
                                
                                <div class="flex items-center">
                                    <div class="w-8 h-8 bg-green-500 rounded-full flex items-center justify-center mr-4 relative z-10">
                                        <i class="fas fa-check text-white text-xs"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="font-semibold text-slate-800">Transaksi Selesai</p>
                                        <p class="text-sm text-slate-600"><?= date('d F Y H:i', strtotime($transaction['date'])) ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-4">
                        <a href="transactions.php" 
                           class="flex-1 px-6 py-4 bg-gradient-to-r from-slate-500 to-slate-600 hover:from-slate-600 hover:to-slate-700 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 flex items-center justify-center">
                            <i class="fas fa-arrow-left mr-3"></i>
                            <span class="text-lg font-semibold">Kembali ke Daftar</span>
                        </a>
                        
                        <a href="edit_transaction.php?id=<?= $transaction['id'] ?>" 
                           class="flex-1 px-6 py-4 bg-gradient-to-r from-yellow-500 to-orange-500 hover:from-yellow-600 hover:to-orange-600 text-white rounded-xl shadow-lg hover:shadow-xl transition-all duration-300 flex items-center justify-center">
                            <i class="fas fa-edit mr-3"></i>
                            <span class="text-lg font-semibold">Edit Transaksi</span>
                        </a>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Add animations
        document.addEventListener('DOMContentLoaded', function() {
            // Animate cards on load
            const cards = document.querySelectorAll('.bg-white\\/80');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.6s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>

    <style>
        /* Custom animations */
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

        .animate-fadeInUp {
            animation: fadeInUp 0.6s ease-out;
        }

        /* Smooth transitions */
        * {
            transition: all 0.2s ease-in-out;
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.1);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(0, 0, 0, 0.3);
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(0, 0, 0, 0.5);
        }

        /* Button hover effects */
        .btn-hover {
            transition: all 0.3s ease;
        }

        .btn-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }
    </style>
</body>
</html>