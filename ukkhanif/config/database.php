<?php
// config/database.php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_peminjaman_alat";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    // Debugging: Mengidentifikasi kesalahan koneksi (Elemen 1.25)
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Fungsi bantu untuk mempermudah Commit/Rollback dalam script PHP
function begin_transaction($conn) { mysqli_begin_transaction($conn); }
function commit_transaction($conn) { mysqli_commit($conn); }
function rollback_transaction($conn) { mysqli_rollback($conn); }
?>