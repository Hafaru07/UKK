<?php
session_start();
require '../../config/database.php';

// Proteksi Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../index.php");
    exit;
}

if (isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    
    // Gunakan TRY-CATCH atau cek manual karena kategori mungkin sedang digunakan di tabel alat
    // Jika ada alat yang menggunakan kategori ini, database akan menolak penghapusan (Constraint)
    try {
        $sql = "DELETE FROM kategori WHERE id_kategori = '$id'";
        if (mysqli_query($conn, $sql)) {
            header("Location: index.php?status=deleted");
        } else {
            echo "<script>alert('Gagal menghapus! Kategori ini mungkin masih memiliki data alat di dalamnya.'); window.location='index.php';</script>";
        }
    } catch (Exception $e) {
        echo "<script>alert('Gagal: Kategori masih digunakan oleh data alat.'); window.location='index.php';</script>";
    }
} else {
    header("Location: index.php");
}
?>