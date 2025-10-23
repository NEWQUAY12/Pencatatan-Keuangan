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

// Impor library PhpSpreadsheet dari folder vendor
require 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

$user_id = $_SESSION['user_id'];
$error = null;
$success = null;
$import_message = null;

// PROSES FORM IMPORT EXCEL
if (isset($_POST["submit_import"])) {
    // Validasi CSRF token untuk form impor
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $import_message = "Token keamanan tidak valid!";
        $import_message_type = 'error';
    } elseif (isset($_FILES["excel_file"]) && $_FILES["excel_file"]["error"] == 0) {
        $fileName = $_FILES["excel_file"]["name"];
        $fileTmpName = $_FILES["excel_file"]["tmp_name"];
        $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
        $allowedExtensions = ['xlsx', 'xls'];

        if (in_array(strtolower($fileExtension), $allowedExtensions)) {
            try {
                $spreadsheet = IOFactory::load($fileTmpName);
                $sheet = $spreadsheet->getActiveSheet();
                $highestRow = $sheet->getHighestRow();
                $imported_count = 0;
                $skipped_count = 0;

                // Siapkan statement PDO di luar loop
                $stmt = $conn->prepare("INSERT INTO transactions (user_id, type, amount, description, date) VALUES (:user_id, :type, :amount, :description, :date)");

                // Mulai dari baris ke-2 untuk melewati header
                for ($row = 2; $row <= $highestRow; $row++) {
                    // Ambil nilai dari setiap sel
                    $date_value = $sheet->getCell('A' . $row)->getValue();
                    $description = $sheet->getCell('B' . $row)->getValue();
                    $amount = $sheet->getCell('C' . $row)->getValue();
                    $type = strtolower(trim($sheet->getCell('D' . $row)->getValue()));

                    // Lewati baris jika data penting kosong
                    if (empty($date_value) || empty($amount) || empty($type)) {
                        $skipped_count++;
                        continue;
                    }

                    // Konversi tanggal
                    try {
                        if (is_numeric($date_value)) {
                            // Jika nilai adalah serial number Excel
                            $date = Date::excelToDateTimeObject($date_value)->format('Y-m-d H:i:s');
                        } else {
                            // Jika nilai adalah string tanggal
                            $date = date('Y-m-d H:i:s', strtotime($date_value));
                        }
                    } catch (Exception $e) {
                        // Jika konversi gagal, coba parse sebagai string
                        $date = date('Y-m-d H:i:s', strtotime($date_value));
                        if (!$date) {
                            $skipped_count++;
                            continue;
                        }
                    }

                    // Bersihkan nilai amount dari format currency jika ada
                    $amount = preg_replace('/[^0-9.]/', '', $amount);

                    // Validasi data
                    if (is_numeric($amount) && $amount > 0 && in_array($type, ['income', 'expense'])) {
                        try {
                            $stmt->execute([
                                'user_id' => $user_id,
                                'type' => $type,
                                'amount' => $amount,
                                'description' => $description ?: 'Imported transaction',
                                'date' => $date
                            ]);
                            $imported_count++;
                        } catch (PDOException $e) {
                            $skipped_count++;
                        }
                    } else {
                        $skipped_count++;
                    }
                }

                if ($imported_count > 0) {
                    $import_message = "Berhasil! Sebanyak {$imported_count} transaksi telah diimpor.";
                    if ($skipped_count > 0) {
                        $import_message .= " ({$skipped_count} baris dilewati karena data tidak valid)";
                    }
                    $import_message_type = 'success';
                } else {
                    $import_message = "Tidak ada data valid yang ditemukan dalam file untuk diimpor.";
                    if ($skipped_count > 0) {
                        $import_message .= " ({$skipped_count} baris dilewati)";
                    }
                    $import_message_type = 'warning';
                }

            } catch (Exception $e) {
                $import_message = "Terjadi kesalahan saat memproses file: " . $e->getMessage();
                $import_message_type = 'error';
            }
        } else {
            $import_message = "Format file tidak valid. Harap unggah file .xlsx atau .xls.";
            $import_message_type = 'error';
        }
    } else {
        $import_message = "Gagal mengunggah file. Silakan coba lagi.";
        $import_message_type = 'error';
    }
}

// Jika form (manual) di-submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['type'])) {
    // Validasi CSRF token
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $error = "Token keamanan tidak valid!";
    } else {
        $type = trim($_POST['type'] ?? '');
        $amount = trim($_POST['amount'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $date = trim($_POST['date'] ?? '');
        $category = trim($_POST['category'] ?? 'pribadi');

        // Siapkan deskripsi akhir berdasarkan kategori
        $final_description = $description;
        if ($category === 'laundry') {
            $final_description = "[Usaha Laundry] " . $description;
        } elseif ($category === 'sarana_tech') {
            $final_description = "[Sarana Tech] " . $description;
        }

        // Validasi input
        $errors = [];
        
        if (empty($type) || !in_array($type, ['income', 'expense'])) {
            $errors[] = "Jenis transaksi harus dipilih!";
        }
        
        if (empty($amount) || !is_numeric($amount) || $amount <= 0) {
            $errors[] = "Jumlah harus berupa angka positif!";
        }
        
        if (empty($date) || !strtotime($date)) {
            $errors[] = "Tanggal dan waktu tidak valid!";
        }
        
        // Validasi panjang deskripsi
        if (strlen($final_description) > 255) {
            $errors[] = "Deskripsi terlalu panjang (maksimal 255 karakter)!";
        }

        if (empty($errors)) {
            try {
                $stmt = $conn->prepare("INSERT INTO transactions (user_id, type, amount, description, date) VALUES (:user_id, :type, :amount, :description, :date)");
                $stmt->execute([
                    'user_id' => $user_id,
                    'type' => $type,
                    'amount' => $amount,
                    'description' => $final_description,
                    'date' => $date
                ]);

                $_SESSION['success_message'] = "Transaksi berhasil ditambahkan!";
                header("Location: transactions.php");
                exit();
            } catch (PDOException $e) {
                $error = "Terjadi kesalahan saat menyimpan data!";
            }
        } else {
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
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <title>Tambah Transaksi - Finance Manager</title>
</head>
<body class="bg-gradient-to-br from-emerald-50 to-green-100 min-h-screen">
    <div class="flex flex-col lg:flex-row h-full lg:h-screen">
        <div class="hidden lg:block lg:w-1/4">
            <?php include 'includes/sidebar.php'; ?>
        </div>

        <main class="flex-1 overflow-y-auto bg-emerald-50/50">
            <header class="bg-white/80 backdrop-blur-sm p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-bold bg-gradient-to-r from-emerald-800 to-green-900 bg-clip-text text-transparent">
                            Tambah Transaksi
                        </h1>
                        <p class="text-slate-600 mt-1">
                            Catat pemasukan atau pengeluaran baru Anda dengan mudah
                        </p>
                    </div>
                    
                    <div class="flex items-center space-x-4">
                        <div class="text-right">
                            <p class="text-sm text-slate-600">Hari Ini</p>
                            <p class="text-lg font-bold text-slate-800"><?= date('d F Y') ?></p>
                        </div>
                        <div class="w-12 h-12 bg-gradient-to-r from-emerald-500 to-green-600 rounded-full flex items-center justify-center">
                            <i class="fas fa-plus text-white"></i>
                        </div>
                    </div>
                </div>
            </header>

            <div class="p-6">
                <div class="max-w-4xl mx-auto">
                    <?php if (isset($error)): ?>
                        <div class="mb-6 bg-gradient-to-r from-red-50 to-red-100 border border-red-200 text-red-700 p-4 rounded-2xl shadow-lg animate-bounce">
                            <div class="flex items-center">
                                <div class="w-8 h-8 bg-red-500 rounded-full flex items-center justify-center mr-3">
                                    <i class="fas fa-exclamation-triangle text-white text-sm"></i>
                                </div>
                                <div>
                                    <p class="font-semibold">Oops! Ada kesalahan</p>
                                    <p class="text-sm"><?= $error ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="bg-white/80 backdrop-blur-sm rounded-3xl overflow-hidden">
                        <div class="p-8">
                            <form method="POST" class="space-y-6" id="transactionForm">
                                <?= getCSRFTokenField() ?>
                                
                                <div class="space-y-4">
                                    <label class="block text-lg font-semibold text-slate-700 mb-4">Jenis Transaksi</label>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div class="relative">
                                            <input type="radio" name="type" value="income" id="income" class="hidden" checked>
                                            <label for="income" class="block cursor-pointer">
                                                <div class="bg-gradient-to-r from-green-50 to-emerald-50 border-2 border-green-200 rounded-2xl p-6 hover:border-green-300 hover:shadow-lg transition-all duration-300 type-option">
                                                    <div class="flex items-center space-x-4">
                                                        <div class="w-12 h-12 bg-gradient-to-r from-green-500 to-emerald-500 rounded-xl flex items-center justify-center">
                                                            <i class="fas fa-arrow-up text-white text-lg"></i>
                                                        </div>
                                                        <div>
                                                            <h3 class="text-lg font-bold text-green-800">Pemasukan</h3>
                                                            <p class="text-green-600 text-sm">Uang masuk ke rekening</p>
                                                        </div>
                                                    </div>
                                                    <div class="mt-4 w-6 h-6 border-2 border-green-300 rounded-full flex items-center justify-center type-indicator">
                                                        <div class="w-3 h-3 bg-green-500 rounded-full opacity-0 transition-opacity duration-300"></div>
                                                    </div>
                                                </div>
                                            </label>
                                        </div>
                                        
                                        <div class="relative">
                                            <input type="radio" name="type" value="expense" id="expense" class="hidden">
                                            <label for="expense" class="block cursor-pointer">
                                                <div class="bg-gradient-to-r from-red-50 to-pink-50 border-2 border-red-200 rounded-2xl p-6 hover:border-red-300 hover:shadow-lg transition-all duration-300 type-option">
                                                    <div class="flex items-center space-x-4">
                                                        <div class="w-12 h-12 bg-gradient-to-r from-red-500 to-pink-500 rounded-xl flex items-center justify-center">
                                                            <i class="fas fa-arrow-down text-white text-lg"></i>
                                                        </div>
                                                        <div>
                                                            <h3 class="text-lg font-bold text-red-800">Pengeluaran</h3>
                                                            <p class="text-red-600 text-sm">Uang keluar dari rekening</p>
                                                        </div>
                                                    </div>
                                                    <div class="mt-4 w-6 h-6 border-2 border-red-300 rounded-full flex items-center justify-center type-indicator">
                                                        <div class="w-3 h-3 bg-red-500 rounded-full opacity-0 transition-opacity duration-300"></div>
                                                    </div>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <div class="space-y-4">
                                    <label for="category" class="block text-lg font-semibold text-slate-700">Sumber Dana</label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                            <i class="fas fa-briefcase text-slate-400"></i>
                                        </div>
                                        <select name="category" id="category" class="w-full pl-12 pr-10 py-4 text-lg border-2 border-slate-200 rounded-2xl focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100 transition-all duration-300 bg-white/50 backdrop-blur-sm appearance-none">
                                            <option value="pribadi">Pribadi</option>
                                            <option value="laundry">Usaha Laundry</option>
                                            <option value="sarana_tech">Sarana Tech</option>
                                        </select>
                                        <div class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                                            <i class="fas fa-chevron-down text-slate-400"></i>
                                        </div>
                                    </div>
                                </div>

                                <div class="space-y-4">
                                    <label class="block text-lg font-semibold text-slate-700">Jumlah (Rp)</label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                            <span class="text-slate-500 text-lg font-bold">Rp</span>
                                        </div>
                                        <input type="number" name="amount" id="amount" class="w-full pl-12 pr-4 py-4 text-lg border-2 border-slate-200 rounded-2xl focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100 transition-all duration-300 bg-white/50 backdrop-blur-sm" placeholder="0" required>
                                        <div class="absolute inset-y-0 right-0 pr-4 flex items-center">
                                            <div class="text-slate-400 text-sm" id="amountDisplay"></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="space-y-4">
                                    <label class="block text-lg font-semibold text-slate-700">Deskripsi</label>
                                    <div class="relative">
                                        <textarea name="description" id="description" class="w-full p-4 text-lg border-2 border-slate-200 rounded-2xl focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100 transition-all duration-300 bg-white/50 backdrop-blur-sm resize-none" rows="4" placeholder="Jelaskan transaksi ini..." maxlength="255"></textarea>
                                        <div class="absolute bottom-2 right-2 text-xs text-slate-400">
                                            <span id="charCount">0</span>/255
                                        </div>
                                    </div>
                                </div>

                                <div class="space-y-4">
                                    <label class="block text-lg font-semibold text-slate-700">Tanggal & Waktu</label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                            <i class="fas fa-calendar text-slate-400"></i>
                                        </div>
                                        <input type="datetime-local" name="date" value="<?= date('Y-m-d\TH:i') ?>" class="w-full pl-12 pr-4 py-4 text-lg border-2 border-slate-200 rounded-2xl focus:border-emerald-500 focus:ring-4 focus:ring-emerald-100 transition-all duration-300 bg-white/50 backdrop-blur-sm" required>
                                    </div>
                                </div>

                                <div class="pt-6">
                                    <button type="submit" class="w-full bg-gradient-to-r from-emerald-600 to-green-700 hover:from-emerald-700 hover:to-green-800 text-white font-bold py-4 px-6 rounded-2xl shadow-lg hover:shadow-xl transform hover:scale-105 transition-all duration-300 focus:ring-4 focus:ring-emerald-100 focus:outline-none" id="submitBtn">
                                        <div class="flex items-center justify-center space-x-3">
                                            <i class="fas fa-plus text-lg"></i>
                                            <span class="text-lg">Tambah Transaksi</span>
                                        </div>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <div class="mt-12 bg-white/80 backdrop-blur-sm rounded-3xl overflow-hidden">
                        <div class="p-8">
                            <h2 class="text-2xl font-bold bg-gradient-to-r from-emerald-800 to-green-900 bg-clip-text text-transparent mb-2">Impor dari Excel</h2>
                            <p class="text-slate-600 mb-6">Unggah file Excel untuk menambahkan banyak transaksi sekaligus.</p>
                            
                            <?php if (isset($import_message)): ?>
                                <?php
                                $bgColor = 'bg-blue-100 border-blue-200';
                                $textColor = 'text-blue-700';
                                $icon = 'fa-info-circle';
                                if ($import_message_type === 'success') {
                                    $bgColor = 'bg-green-100 border-green-200';
                                    $textColor = 'text-green-700';
                                    $icon = 'fa-check-circle';
                                } elseif ($import_message_type === 'error') {
                                    $bgColor = 'bg-red-100 border-red-200';
                                    $textColor = 'text-red-700';
                                    $icon = 'fa-exclamation-triangle';
                                } elseif ($import_message_type === 'warning') {
                                    $bgColor = 'bg-yellow-100 border-yellow-200';
                                    $textColor = 'text-yellow-700';
                                    $icon = 'fa-exclamation-circle';
                                }
                                ?>
                                <div class="mb-6 <?= $bgColor ?> border <?= $textColor ?> p-4 rounded-xl shadow">
                                    <div class="flex items-center">
                                        <i class="fas <?= $icon ?> mr-3"></i>
                                        <p><?= $import_message ?></p>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <form method="POST" enctype="multipart/form-data" id="importForm">
                                <?= getCSRFTokenField() ?>
                                <div class="mb-6">
                                    <label for="file-input" class="cursor-pointer block border-2 border-dashed border-slate-300 rounded-2xl p-8 text-center hover:border-emerald-500 transition-colors">
                                        <i class="fas fa-file-excel text-4xl text-emerald-500 mb-3"></i>
                                        <p class="font-semibold text-slate-700">Pilih File Excel</p>
                                        <p class="text-sm text-slate-500" id="file-name-display">Belum ada file dipilih</p>
                                        <input type="file" name="excel_file" id="file-input" class="hidden" accept=".xlsx, .xls" required>
                                    </label>
                                </div>
                                
                                <div class="bg-yellow-50 border border-yellow-200 rounded-xl p-4 mb-6">
                                    <h4 class="font-semibold text-yellow-800 mb-2">
                                        <i class="fas fa-info-circle mr-2"></i>Format File Excel:
                                    </h4>
                                    <ul class="text-sm text-yellow-700 space-y-1 ml-6">
                                        <li>• Kolom A: Tanggal (format: YYYY-MM-DD atau DD/MM/YYYY)</li>
                                        <li>• Kolom B: Deskripsi transaksi</li>
                                        <li>• Kolom C: Jumlah (angka positif)</li>
                                        <li>• Kolom D: Tipe (income atau expense)</li>
                                        <li>• Baris pertama harus berisi header</li>
                                    </ul>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <button type="submit" name="submit_import" id="importBtn" class="w-full bg-gradient-to-r from-emerald-600 to-green-700 hover:from-emerald-700 hover:to-green-800 text-white font-bold py-3 px-6 rounded-xl shadow-lg hover:shadow-xl transform hover:scale-105 transition-all duration-300">
                                        <div class="flex items-center justify-center space-x-2">
                                            <i class="fas fa-upload"></i>
                                            <span>Mulai Impor</span>
                                        </div>
                                    </button>
                                    <a href="download_template.php" download class="w-full text-center bg-slate-200 hover:bg-slate-300 text-slate-800 font-bold py-3 px-6 rounded-xl transition-all duration-300">
                                        <div class="flex items-center justify-center space-x-2">
                                            <i class="fas fa-download"></i>
                                            <span>Unduh Template</span>
                                        </div>
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <div class="mt-8 bg-white/60 backdrop-blur-sm rounded-2xl p-6">
                        <h3 class="text-lg font-semibold text-slate-800 mb-4 flex items-center">
                            <i class="fas fa-lightbulb text-yellow-500 mr-2"></i>
                            Tips Transaksi
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm text-slate-600">
                            <div class="flex items-start space-x-2">
                                <div class="w-2 h-2 bg-emerald-500 rounded-full mt-2 flex-shrink-0"></div>
                                <p>Gunakan deskripsi yang jelas untuk memudahkan pencarian</p>
                            </div>
                            <div class="flex items-start space-x-2">
                                <div class="w-2 h-2 bg-green-500 rounded-full mt-2 flex-shrink-0"></div>
                                <p>Catat transaksi segera setelah terjadi untuk akurasi</p>
                            </div>
                            <div class="flex items-start space-x-2">
                                <div class="w-2 h-2 bg-teal-500 rounded-full mt-2 flex-shrink-0"></div>
                                <p>Periksa kembali data sebelum menyimpan</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Type selection handling
            const typeInputs = document.querySelectorAll('input[name="type"]');
            const typeOptions = document.querySelectorAll('.type-option');
            const typeIndicators = document.querySelectorAll('.type-indicator');

            function updateTypeSelection() {
                typeOptions.forEach((option, index) => {
                    if (typeInputs[index].checked) {
                        option.style.transform = 'scale(1.02)';
                        option.style.borderColor = typeInputs[index].value === 'income' ? '#22c55e' : '#ef4444';
                        typeIndicators[index].querySelector('div').style.opacity = '1';
                    } else {
                        option.style.transform = 'scale(1)';
                        option.style.borderColor = option.classList.contains('border-green-200') ? '#bbf7d0' : '#fecaca';
                        typeIndicators[index].querySelector('div').style.opacity = '0';
                    }
                });
            }
            updateTypeSelection();
            typeInputs.forEach(input => input.addEventListener('change', updateTypeSelection));

            // Amount display formatting
            const amountInput = document.getElementById('amount');
            const amountDisplay = document.getElementById('amountDisplay');
            amountInput.addEventListener('input', function() {
                amountDisplay.textContent = this.value ? new Intl.NumberFormat('id-ID').format(this.value) : '';
            });

            // Character counter
            const descriptionInput = document.getElementById('description');
            const charCount = document.getElementById('charCount');
            descriptionInput.addEventListener('input', function() {
                const count = this.value.length;
                charCount.textContent = count;
                charCount.classList.toggle('text-red-500', count > 200);
            });

            // Form submission animation
            const form = document.getElementById('transactionForm');
            const submitBtn = document.getElementById('submitBtn');
            form.addEventListener('submit', function() {
                submitBtn.innerHTML = `<div class="flex items-center justify-center space-x-3"><div class="animate-spin rounded-full h-5 w-5 border-b-2 border-white"></div><span class="text-lg">Menyimpan...</span></div>`;
                submitBtn.disabled = true;
            });

            // Input focus effects
            const inputs = document.querySelectorAll('input, textarea, select');
            inputs.forEach(input => {
                input.addEventListener('focus', function() { this.parentElement.style.transform = 'scale(1.02)'; });
                input.addEventListener('blur', function() { this.parentElement.style.transform = 'scale(1)'; });
            });

            // File input handling
            const fileInput = document.getElementById('file-input');
            const fileNameDisplay = document.getElementById('file-name-display');
            const importForm = document.getElementById('importForm');
            const importBtn = document.getElementById('importBtn');

            fileInput.addEventListener('change', function() {
                fileNameDisplay.textContent = this.files.length > 0 ? this.files[0].name : 'Belum ada file dipilih';
            });

            importForm.addEventListener('submit', function() {
                importBtn.innerHTML = `<div class="flex items-center justify-center space-x-2"><div class="animate-spin rounded-full h-5 w-5 border-b-2 border-white"></div><span>Mengimpor...</span></div>`;
                importBtn.disabled = true;
            });
        });
    </script>
</body>
</html>
