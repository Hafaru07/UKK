<?php
session_start();
require '../../config/database.php';

// Proteksi: Hanya Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo "<script>alert('Akses Ditolak!'); window.location='riwayat.php';</script>";
    exit;
}

if (isset($_GET['id'])) {
    $id_pinjam = mysqli_real_escape_string($conn, $_GET['id']);

    // 1. Cek Data Peminjaman Sebelum Dihapus
    $cek = mysqli_query($conn, "SELECT status, id_alat FROM peminjaman WHERE id_pinjam = '$id_pinjam'");
    $data = mysqli_fetch_assoc($cek);

    if ($data) {
        // 2. Safety Check: Jika status masih 'dipinjam' atau 'pending' (stok tertahan)
        // Maka kita kembalikan stoknya ke tabel alat sebelum menghapus riwayat
        if ($data['status'] == 'dipinjam' || $data['status'] == 'pending') {
            $id_alat = $data['id_alat'];
            mysqli_query($conn, "UPDATE alat SET stok = stok + 1 WHERE id_alat = '$id_alat'");
        }

        // 3. Hapus Data
        $delete = mysqli_query($conn, "DELETE FROM peminjaman WHERE id_pinjam = '$id_pinjam'");
        
        if ($delete) {
            echo "<script>alert('Riwayat berhasil dihapus!'); window.location='riwayat.php';</script>";
        } else {
            echo "<script>alert('Gagal menghapus database.'); window.location='riwayat.php';</script>";
        }
    } else {
        header("Location: riwayat.php");
    }
}
?>