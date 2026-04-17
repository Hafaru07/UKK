<?php
session_start();
require '../../config/database.php';

// Validasi Hak Akses (Wajib Petugas/Admin)
if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'petugas') {
    header("Location: ../../index.php");
    exit;
}

$id_pinjam = mysqli_real_escape_string($conn, $_GET['id']);
$aksi      = $_GET['aksi']; 

if ($aksi == 'setuju') {
    // KASUS 1: DISETUJUI
    // Cukup ubah status. Stok sudah berkurang saat user 'booking' (via SP).
    $query = "UPDATE peminjaman SET status = 'dipinjam' WHERE id_pinjam = '$id_pinjam'";
    
} elseif ($aksi == 'tolak') {
    // KASUS 2: DITOLAK
    // Ambil id_alat dulu untuk kembalikan stok
    $cek_alat = mysqli_query($conn, "SELECT id_alat FROM peminjaman WHERE id_pinjam = '$id_pinjam'");
    $d = mysqli_fetch_assoc($cek_alat);
    $id_alat = $d['id_alat'];

    // Gunakan Transaksi agar aman
    mysqli_begin_transaction($conn);
    try {
        // 1. Ubah status jadi ditolak
        mysqli_query($conn, "UPDATE peminjaman SET status = 'ditolak' WHERE id_pinjam = '$id_pinjam'");
        
        // 2. KEMBALIKAN STOK (Refund Stock)
        mysqli_query($conn, "UPDATE alat SET stok = stok + 1 WHERE id_alat = '$id_alat'");
        
        mysqli_commit($conn);
    } catch (Exception $e) {
        mysqli_rollback($conn);
        echo "Gagal: " . $e->getMessage();
        exit;
    }
    // Set query string kosong agar tidak dieksekusi lagi di bawah (karena sudah commit di atas)
    $query = ""; 
}

// Eksekusi query untuk kasus 'setuju'
if (!empty($query)) {
    mysqli_query($conn, $query);
}

// Redirect kembali ke halaman persetujuan
header("Location: riwayat.php");
exit;
?>