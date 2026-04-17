<?php
session_start();
require '../../config/database.php';

// Cek Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../index.php");
    exit;
}

if (isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);

    // 1. Ambil Nama Foto Dulu
    $query = mysqli_query($conn, "SELECT foto FROM alat WHERE id_alat = '$id'");
    $data  = mysqli_fetch_assoc($query);
    $foto  = $data['foto'];

    // 2. Hapus Data Database
    // Pakai Try-Catch untuk menangani Foreign Key Constraint (Jika alat sedang dipinjam)
    try {
        $delete = mysqli_query($conn, "DELETE FROM alat WHERE id_alat = '$id'");

        if ($delete) {
            // 3. Jika Sukses DB, Hapus File Fisik
            if (!empty($foto) && file_exists("../../assets/img/alat/" . $foto)) {
                unlink("../../assets/img/alat/" . $foto);
            }
            header("Location: index.php?msg=deleted");
        } else {
            throw new Exception("Gagal menghapus data.");
        }
    } catch (Exception $e) {
        // Biasanya error karena alat masih ada di tabel peminjaman
        echo "<script>
            alert('GAGAL HAPUS! Alat ini sedang dipinjam atau ada di riwayat transaksi. Hapus dulu data peminjamannya.'); 
            window.location='index.php';
        </script>";
    }
} else {
    header("Location: index.php");
}
?>