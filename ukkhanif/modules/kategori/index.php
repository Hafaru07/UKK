<?php
/**
 * Modul Manajemen Kategori - SIPA
 * Digunakan oleh Admin untuk mengelola kategori alat
 */

session_start();
require '../../config/database.php';

// 1. Proteksi Hak Akses: Hanya Admin yang boleh mengakses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../index.php");
    exit;
}

// 2. Ambil data kategori
$query = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori Alat - SIPA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --lavender-bg: #f8f7ff;
            --lavender-primary: #8e7dff;
            --lavender-soft: #e9e5ff;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--lavender-bg);
            color: #2d3436;
        }

        .card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(142, 125, 255, 0.05);
        }

        .btn-primary {
            background-color: var(--lavender-primary);
            border: none;
            border-radius: 12px;
            padding: 10px 20px;
            font-weight: 600;
            transition: 0.3s;
        }

        .btn-primary:hover {
            background-color: #6c5ce7;
            transform: translateY(-2px);
        }

        .table thead {
            background-color: var(--lavender-soft);
            color: var(--lavender-primary);
        }

        .table-hover tbody tr:hover {
            background-color: #fcfbff;
        }

        .action-btn {
            width: 35px;
            height: 35px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
            text-decoration: none;
            border: 1px solid #eee;
            background: #fff;
        }

        .action-btn:hover {
            transform: scale(1.1);
        }

        .btn-edit { color: var(--lavender-primary); }
        .btn-delete { color: #ff7675; }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0">Kategori Alat</h4>
            <p class="text-muted small mb-0">Kelola pengelompokan aset alat praktikum</p>
        </div>
        <div class="d-flex gap-2">
            <a href="../../index.php" class="btn btn-outline-secondary rounded-pill px-4 border-0">
                <i class="fas fa-arrow-left me-1"></i> Dashboard
            </a>
            <a href="tambah.php" class="btn btn-primary rounded-pill shadow-sm">
                <i class="fas fa-plus me-2"></i> Tambah Kategori
            </a>
        </div>
    </div>

    <div class="card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th class="px-4 py-3" width="10%">No</th>
                        <th>Nama Kategori</th>
                        <th class="text-center" width="20%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    if (mysqli_num_rows($query) > 0) :
                        while($row = mysqli_fetch_assoc($query)) : 
                    ?>
                    <tr>
                        <td class="px-4 text-muted"><?= $no++ ?></td>
                        <td class="fw-semibold text-dark"><?= htmlspecialchars($row['nama_kategori']) ?></td>
                        <td class="text-center">
                            <a href="edit.php?id=<?= $row['id_kategori'] ?>" class="action-btn btn-edit me-2" title="Edit">
                                <i class="fas fa-pen-to-square"></i>
                            </a>
                            <a href="hapus.php?id=<?= $row['id_kategori'] ?>" 
                               class="action-btn btn-delete" 
                               onclick="return confirm('Menghapus kategori mungkin berdampak pada data alat yang terkait. Lanjutkan?')"
                               title="Hapus">
                                <i class="fas fa-trash-can"></i>
                            </a>
                        </td>
                    </tr>
                    <?php 
                        endwhile; 
                    else : 
                    ?>
                    <tr>
                        <td colspan="3" class="text-center py-5 text-muted small">
                            <i class="fas fa-folder-open fa-3x mb-3 opacity-25"></i><br>
                            Belum ada kategori yang ditambahkan.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>