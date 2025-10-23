<?php
// Atur zona waktu default ke Waktu Indonesia Barat (WIB)
date_default_timezone_set('Asia/Jakarta');

session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require 'includes/db.php';
require 'includes/csrf.php';

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// ===== LOGIKA UNTUK MEMPROSES UPDATE DATA =====
if (isset($_POST['edit_transaction'])) {
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $error = "Aksi tidak diizinkan. Token keamanan tidak valid.";
    } else {
        $id = $_POST['id'];
        $type = $_POST['type'];
        $amount = $_POST['amount'];
        $description_from_form = $_POST['description'];
        $category = $_POST['category'];
        $date = $_POST['date'];

        // Rekonstruksi deskripsi berdasarkan kategori yang dipilih
        $final_description = $description_from_form;
        if ($category === 'laundry') {
            $final_description = "[Usaha Laundry] " . $description_from_form;
        } elseif ($category === 'sarana_tech') {
            $final_description = "[Sarana Tech] " . $description_from_form;
        }

        if (empty($id) || empty($type) || empty($amount) || empty($date)) {
            $error = "Semua field wajib diisi.";
        } elseif (!is_numeric($amount) || $amount <= 0) {
            $error = "Jumlah harus berupa angka positif.";
        } else {
            try {
                $stmt = $conn->prepare(
                    "UPDATE transactions SET type = :type, amount = :amount, description = :description, date = :date WHERE id = :id AND user_id = :user_id"
                );
                $stmt->execute([
                    ':type' => $type,
                    ':amount' => $amount,
                    ':description' => $final_description, // Gunakan deskripsi final
                    ':date' => $date,
                    ':id' => $id,
                    ':user_id' => $user_id
                ]);

                $_SESSION['success_message'] = "Transaksi berhasil diperbarui!";
                header("Location: transactions.php");
                exit();

            } catch (PDOException $e) {
                $error = "Gagal memperbarui transaksi: " . $e->getMessage();
            }
        }
    }
}

// ===== LOGIKA UNTUK MENGAMBIL DATA TRANSAKSI YANG AKAN DIEDIT =====
$transaction = null;
$clean_description = '';
$category_value = 'pribadi'; // Default

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM transactions WHERE id = :id AND user_id = :user_id LIMIT 1");
    $stmt->execute(['id' => $id, 'user_id' => $user_id]);
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($transaction) {
        // Logika untuk memisahkan kategori dari deskripsi
        $full_description = $transaction['description'];
        $clean_description = $full_description;

        if (strpos($full_description, '[Usaha Laundry]') !== false) {
            $category_value = 'laundry';
            $clean_description = trim(str_replace('[Usaha Laundry]', '', $full_description));
        } elseif (strpos($full_description, '[Sarana Tech]') !== false) {
            $category_value = 'sarana_tech';
            $clean_description = trim(str_replace('[Sarana Tech]', '', $full_description));
        }
    } else {
         $error = "Transaksi tidak ditemukan atau Anda tidak memiliki akses.";
    }
} else {
    $error = "ID Transaksi tidak diberikan.";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <title>Edit Transaksi - Sarana Tech</title>
    <style>
        /* CSS Tambahan untuk Efek Animasi yang Diperbarui */
        @keyframes slideUpFadeIn {
            0% {
                opacity: 0;
                transform: translateY(30px) scale(0.95);
            }
            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes subtleBounce {
            0%, 100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(-4px);
            }
        }

        .animate-slide-up {
            animation: slideUpFadeIn 0.8s cubic-bezier(0.4, 0, 0.2, 1) forwards;
        }

        .smooth-transition {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .hover\:bounce:hover {
            animation: subtleBounce 0.4s ease-in-out;
        }

        /* Efek hover tambahan untuk elemen interaktif */
        .interactive-element {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .interactive-element:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="flex bg-slate-100">

    <?php include 'includes/sidebar.php'; ?>

    <div class="flex-1 h-screen overflow-y-auto">
        <div class="p-8">
            <div class="flex justify-between items-center mb-8 animate-slide-up">
                <div>
                    <h1 class="text-3xl font-bold text-slate-800">Edit Transaksi</h1>
                    <p class="text-slate-500">Ubah informasi lengkap transaksi keuangan</p>
                </div>
                <div class="bg-white p-2 px-4 rounded-lg shadow-sm flex items-center interactive-element">
                    <span class="text-slate-500 mr-2">ID Transaksi</span>
                    <span class="font-bold text-indigo-600 text-lg">#<?= htmlspecialchars($transaction['id'] ?? 'N/A') ?></span>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-lg mb-6 animate-slide-up">
                    <p><?= htmlspecialchars($error) ?></p>
                </div>
            <?php endif; ?>
            
            <?php if ($transaction): ?>
            <form method="POST" class="animate-slide-up"> 
                <?= getCSRFTokenField() ?>
                <input type="hidden" name="id" value="<?= htmlspecialchars($transaction['id']) ?>">

                <div class="space-y-6">
                    <div class="bg-white p-6 rounded-xl shadow-md smooth-transition interactive-element">
                        <div class="grid md:grid-cols-2 gap-6 items-center">
                            <div class="flex items-start gap-4">
                                <div class="w-12 h-12 rounded-lg bg-green-100 text-green-600 flex items-center justify-center text-xl">
                                    <i class="fa-solid fa-money-bill-wave"></i>
                                </div>
                                <div class="flex-1">
                                    <label class="block text-sm font-medium text-slate-600 mb-2">Jenis Transaksi</label>
                                    <select name="type" class="w-full p-3 rounded-lg border border-slate-300 bg-slate-50 smooth-transition focus:ring-2 focus:ring-emerald-300 focus:border-emerald-500">
                                        <option value="income" <?= ($transaction['type'] == 'income') ? 'selected' : '' ?>>Pemasukan</option>
                                        <option value="expense" <?= ($transaction['type'] == 'expense') ? 'selected' : '' ?>>Pengeluaran</option>
                                    </select>
                                </div>
                            </div>
                            <div class="flex items-start gap-4">
                                <div class="w-12 h-12 rounded-lg bg-yellow-100 text-yellow-600 flex items-center justify-center text-xl">
                                    <i class="fa-solid fa-coins"></i>
                                </div>
                                <div class="flex-1">
                                    <label class="block text-sm font-medium text-slate-600 mb-2">Jumlah</label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-500">Rp</span>
                                        <input type="number" name="amount" id="amount" value="<?= htmlspecialchars($transaction['amount']) ?>" class="w-full p-3 pl-10 rounded-lg border border-slate-300 bg-slate-50 smooth-transition focus:ring-2 focus:ring-emerald-300 focus:border-emerald-500" placeholder="65900000" required>
                                    </div>
                                    <div class="mt-2 text-sm text-slate-600">
                                        <span id="amount-in-words"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-xl shadow-md flex items-start gap-4 smooth-transition interactive-element">
                        <div class="w-12 h-12 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center text-xl">
                           <i class="fa-solid fa-briefcase"></i>
                        </div>
                        <div class="flex-1">
                            <label for="category" class="block text-lg font-semibold text-slate-800 mb-2">Sumber Dana</label>
                             <select name="category" id="category" class="w-full p-3 rounded-lg border border-slate-300 bg-slate-50 smooth-transition focus:ring-2 focus:ring-emerald-300 focus:border-emerald-500">
                                <option value="pribadi" <?= ($category_value == 'pribadi') ? 'selected' : '' ?>>Pribadi</option>
                                <option value="laundry" <?= ($category_value == 'laundry') ? 'selected' : '' ?>>Usaha Laundry</option>
                                <option value="sarana_tech" <?= ($category_value == 'sarana_tech') ? 'selected' : '' ?>>Sarana Tech</option>
                            </select>
                        </div>
                    </div>


                    <div class="grid md:grid-cols-2 gap-6">
                        <div class="bg-white p-6 rounded-xl shadow-md flex items-start gap-4 smooth-transition interactive-element">
                            <div class="w-12 h-12 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center text-xl">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </div>
                            <div class="flex-1">
                                <label class="block text-lg font-semibold text-slate-800 mb-2">Deskripsi</label>
                                <input type="text" name="description" value="<?= htmlspecialchars($clean_description) ?>" class="w-full p-3 rounded-lg border border-slate-300 bg-slate-50 smooth-transition focus:ring-2 focus:ring-emerald-300 focus:border-emerald-500" placeholder="e.g., Pendapatan sebulan" required>
                            </div>
                        </div>

                        <div class="bg-white p-6 rounded-xl shadow-md flex items-start gap-4 smooth-transition interactive-element">
                            <div class="w-12 h-12 rounded-lg bg-purple-100 text-purple-600 flex items-center justify-center text-xl">
                                <i class="fa-solid fa-calendar-days"></i>
                            </div>
                            <div class="flex-1">
                                <label class="block text-lg font-semibold text-slate-800 mb-2">Tanggal Transaksi</label>
                                <input type="datetime-local" name="date" value="<?= htmlspecialchars(date('Y-m-d\TH:i', strtotime($transaction['date']))) ?>" class="w-full p-3 rounded-lg border border-slate-300 bg-slate-50 smooth-transition focus:ring-2 focus:ring-emerald-300 focus:border-emerald-500" required>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-4 pt-4">
                         <a href="transactions.php" class="bg-slate-200 hover:bg-slate-300 text-slate-800 font-bold py-3 px-6 rounded-lg smooth-transition hover:bounce">
                            Batal
                        </a>
                        <button type="submit" name="edit_transaction" class="bg-emerald-500 hover:bg-emerald-600 text-white font-bold py-3 px-6 rounded-lg smooth-transition hover:bounce flex items-center gap-2">
                            <i class="fa-solid fa-save"></i>
                            Simpan Perubahan
                        </button>
                    </div>
                </div>
            </form>
            <?php else: ?>
                <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-800 p-6 rounded-lg animate-slide-up">
                    <h4 class="font-bold">Data Tidak Ditemukan</h4>
                    <p>Tidak dapat memuat data transaksi. Pastikan ID transaksi benar atau kembali ke <a href="transactions.php" class="font-bold underline">daftar transaksi</a>.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    // Fungsi untuk mengonversi angka ke teks terbilang
    function numberToWords(number) {
        const units = ["", "Satu", "Dua", "Tiga", "Empat", "Lima", "Enam", "Tujuh", "Delapan", "Sembilan"];
        const teens = ["", "Sebelas", "Dua Belas", "Tiga Belas", "Empat Belas", "Lima Belas", "Enam Belas", "Tujuh Belas", "Delapan Belas", "Sembilan Belas"];
        const tens = ["", "Sepuluh", "Dua Puluh", "Tiga Puluh", "Empat Puluh", "Lima Puluh", "Enam Puluh", "Tujuh Puluh", "Delapan Puluh", "Sembilan Puluh"];
        const thousands = ["", "Ribu", "Juta", "Miliar", "Triliun"];

        if (number == 0) return "Nol";

        let words = [];
        let thousandIndex = 0;

        while (number > 0) {
            let chunk = number % 1000;
            if (chunk > 0) {
                let chunkWords = [];
                let hundreds = Math.floor(chunk / 100);
                chunk = chunk % 100;
                let tensDigit = Math.floor(chunk / 10);
                let unitDigit = chunk % 10;

                if (hundreds > 0) {
                    chunkWords.push(units[hundreds] + " Ratus");
                }

                if (chunk > 10 && chunk < 20) {
                    chunkWords.push(teens[chunk - 10]);
                } else {
                    if (tensDigit > 0) {
                        chunkWords.push(tens[tensDigit]);
                    }
                    if (unitDigit > 0) {
                        chunkWords.push(units[unitDigit]);
                    }
                }

                if (chunkWords.length > 0) {
                    words.push(chunkWords.join(" ") + (thousandIndex > 0 ? " " + thousands[thousandIndex] : ""));
                }
            }
            number = Math.floor(number / 1000);
            thousandIndex++;
        }

        return words.reverse().join(" ") + " Rupiah";
    }

    // Update teks terbilang saat halaman dimuat dan saat input berubah
    document.addEventListener('DOMContentLoaded', function() {
        const amountInput = document.getElementById('amount');
        const amountInWords = document.getElementById('amount-in-words');
        
        function updateAmountInWords() {
            const amount = amountInput.value;
            if (amount && !isNaN(amount) && amount >= 0) {
                amountInWords.textContent = "Terbilang: " + numberToWords(amount);
            } else {
                amountInWords.textContent = "Terbilang: Nol Rupiah";
            }
        }

        // Update saat halaman dimuat
        updateAmountInWords();

        // Update saat input berubah
        amountInput.addEventListener('input', updateAmountInWords);
    });
    </script>

</body>
</html>