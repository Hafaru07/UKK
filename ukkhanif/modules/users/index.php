<?php
session_start();
require '../../config/database.php';

// Proteksi: Hanya Admin yang boleh masuk
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../index.php");
    exit;
}

$query = mysqli_query($conn, "SELECT * FROM users ORDER BY role ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola User - SIPA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --lavender-bg: #f8f7ff;
            --lavender-primary: #8e7dff;
            --lavender-soft: #e9e5ff;
        }
        body { background-color: var(--lavender-bg); font-family: 'Inter', sans-serif; }
        .card { border: none; border-radius: 20px; box-shadow: 0 4px 20px rgba(142, 125, 255, 0.05); }
        .btn-primary { background-color: var(--lavender-primary); border: none; border-radius: 10px; }
        .btn-primary:hover { background-color: #6c5ce7; }
        .table thead { background-color: var(--lavender-soft); color: var(--lavender-primary); }
        .badge-admin { background-color: #6c5ce7; }
        .badge-petugas { background-color: #00d2d3; }
        .badge-peminjam { background-color: #b2bec3; }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-0">Manajemen Pengguna</h4>
            <p class="text-muted small">Kelola hak akses dan data akun sistem</p>
        </div>
        <div class="d-flex gap-2">
            <a href="../../index.php" class="btn btn-outline-secondary rounded-pill px-4">Dashboard</a>
            <a href="tambah.php" class="btn btn-primary rounded-pill px-4"><i class="fas fa-plus me-2"></i>Tambah User</a>
        </div>
    </div>

    <div class="card p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th class="px-4 py-3">Nama Lengkap</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = mysqli_fetch_assoc($query)): ?>
                    <tr>
                        <td class="px-4 fw-medium text-dark"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                        <td><span class="text-muted"><?= htmlspecialchars($row['username']) ?></span></td>
                        <td>
                            <?php 
                            $role_class = match($row['role']) {
                                'admin' => 'badge-admin',
                                'petugas' => 'badge-petugas',
                                'peminjam' => 'badge-peminjam',
                                default => 'bg-secondary'
                            };
                            ?>
                            <span class="badge <?= $role_class ?> rounded-pill px-3 py-2 text-uppercase" style="font-size: 10px;">
                                <?= $row['role'] ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <a href="edit.php?id=<?= $row['id_user'] ?>" class="btn btn-sm btn-light text-primary mx-1" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="hapus.php?id=<?= $row['id_user'] ?>" 
                               class="btn btn-sm btn-light text-danger mx-1" 
                               onclick="return confirm('Hapus user ini?')" title="Hapus">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>