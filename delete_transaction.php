<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

if (isset($_GET['id'])) {
    $transaction_id = $_GET['id'];
    $user_id = $_SESSION['user_id'];
    require 'includes/db.php';

    // Hapus transaksi berdasarkan ID dan user_id untuk keamanan
    $stmt = $conn->prepare("DELETE FROM transactions WHERE id = :id AND user_id = :user_id");
    $stmt->execute(['id' => $transaction_id, 'user_id' => $user_id]);

    header("Location: transactions.php"); // Redirect ke halaman daftar transaksi
    exit();
} else {
    die("ID transaksi tidak diberikan!");
}
