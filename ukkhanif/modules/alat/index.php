<?php
/**
 * Modul Index Alat - SIPA
 * Menampilkan daftar alat, stok, harga, dan gambar
 */

session_start();
require '../../config/database.php';

// 1. Proteksi Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../index.php");
    exit;
}

// 2. Query Data (JOIN dengan Kategori agar muncul nama kategorinya)
$query = "SELECT alat.*, kategori.nama_kategori 
          FROM alat 
          LEFT JOIN kategori ON alat.id_kategori = kategori.id_kategori 
          ORDER BY alat.id_alat DESC";

$result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Alat - SIPA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --lavender-bg: #f8f7ff;
            --lavender-primary: #8e7dff;
            --lavender-soft: #e9e5ff;
            --text-dark: #2d3436;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--lavender-bg);
            color: var(--text-dark);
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

        /* Styling Tabel */
        .table thead {
            background-color: var(--lavender-soft);
            color: var(--lavender-primary);
        }
        
        .table-hover tbody tr:hover {
            background-color: #fcfbff;
        }

        /* Styling Gambar Thumbnail */
        .img-thumb {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid #eee;
        }

        /* Action Buttons */
        .action-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
            text-decoration: none;
            background: #fff;
            border: 1px solid #eee;
        }
        .action-btn:hover { transform: scale(1.1); }
        .btn-edit { color: var(--lavender-primary); }
        .btn-delete { color: #ff7675; }

        .badge-category {
            background-color: var(--lavender-soft);
            color: var(--lavender-primary);
            font-weight: 500;
            border-radius: 8px;
            padding: 5px 10px;
        }
    </style>
</head>
<body>

<div class="container py-5">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0">Data Alat</h4>
            <p class="text-muted small mb-0">Manajemen inventaris dan aset sekolah</p>
        </div>
        <div class="d-flex gap-2">
            <a href="../../index.php" class="btn btn-outline-secondary rounded-pill px-4 border-0">
                <i class="fas fa-arrow-left me-1"></i> Dashboard
            </a>
            <a href="tambah.php" class="btn btn-primary rounded-pill shadow-sm">
                <i class="fas fa-plus me-2"></i> Tambah Alat
            </a>
        </div>
    </div>

    <div class="card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th class="px-3 py-3" width="5%">No</th>
                        <th width="10%">Foto</th>
                        <th>Nama Alat</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Harga Sewa</th>
                        <th class="text-center" width="15%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    if (mysqli_num_rows($result) > 0) :
                        while($row = mysqli_fetch_assoc($result)) : 
                    ?>
                    <tr>
                        <td class="px-3 text-muted"><?= $no++ ?></td>
                        <td>
                            <?php if (!empty($row['foto']) && file_exists("../../assets/img/alat/" . $row['foto'])): ?>
                                <img src="../../assets/img/alat/<?= $row['foto'] ?>" class="img-thumb" alt="Alat">
                            <?php else: ?>
                                <div class="img-thumb d-flex align-items-center justify-content-center bg-light text-muted">
                                    <i class="fas fa-image"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="fw-bold text-dark"><?= htmlspecialchars($row['nama_alat']) ?></div>
                            <small class="text-muted"><?= htmlspecialchars($row['merk']) ?></small>
                        </td>
                        <td>
                            <span class="badge-category small">
                                <?= $row['nama_kategori'] ?? 'Uncategorized' ?>
                            </span>
                        </td>
                        <td>
                            <?php if($row['stok'] > 0): ?>
                                <span class="badge bg-success bg-opacity-10 text-success rounded-pill px-3">
                                    <?= $row['stok'] ?> Unit
                                </span>
                            <?php else: ?>
                                <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill px-3">
                                    Habis
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="fw-semibold text-dark">
                            Rp <?= number_format($row['harga_per_hari'], 0, ',', '.') ?>
                            <span class="text-muted small fw-normal">/hari</span>
                        </td>
                        <td class="text-center">
                            <a href="edit.php?id=<?= $row['id_alat'] ?>" class="action-btn btn-edit me-1" title="Edit Data">
                                <i class="fas fa-pen-to-square"></i>
                            </a>
                            <a href="hapus.php?id=<?= $row['id_alat'] ?>" 
                               class="action-btn btn-delete" 
                               onclick="return confirm('Apakah anda yakin ingin menghapus alat ini? Data peminjaman terkait mungkin akan hilang.')"
                               title="Hapus Data">
                                <i class="fas fa-trash-can"></i>
                            </a>
                        </td>
                    </tr>
                    <?php 
                        endwhile; 
                    else : 
                    ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="fas fa-box-open fa-3x mb-3 opacity-25"></i><br>
                            Belum ada data alat yang ditambahkan.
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