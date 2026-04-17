<?php
/**
 * Modul Edit User - SIPA
 * Menangani pembaruan data pengguna dan hak akses
 */

session_start();
require '../../config/database.php';

// 1. Proteksi: Hanya Admin yang boleh mengakses modul ini
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../index.php");
    exit;
}

// 2. Ambil data user berdasarkan ID
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = mysqli_real_escape_string($conn, $_GET['id']);
$query = mysqli_query($conn, "SELECT * FROM users WHERE id_user = '$id'");
$data = mysqli_fetch_assoc($query);

// Jika ID tidak ditemukan di database
if (!$data) {
    echo "<script>alert('Data tidak ditemukan!'); window.location='index.php';</script>";
    exit;
}

// 3. Proses Update Data
if (isset($_POST['update'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $role = $_POST['role'];
    
    // Logika Password: Jika diisi maka update (hash), jika kosong biarkan yang lama
    if (!empty($_POST['password'])) {
        $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $sql = "UPDATE users SET nama_lengkap='$nama', password='$pass', role='$role' WHERE id_user='$id'";
    } else {
        $sql = "UPDATE users SET nama_lengkap='$nama', role='$role' WHERE id_user='$id'";
    }

    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('Data pengguna berhasil diperbarui!'); window.location='index.php';</script>";
    } else {
        $error = "Gagal memperbarui data: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - SIPA</title>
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
            background-color: var(--lavender-bg); 
            font-family: 'Inter', sans-serif; 
            color: #2d3436;
        }
        .card { 
            border: none; 
            border-radius: 24px; 
            box-shadow: 0 10px 40px rgba(142, 125, 255, 0.08); 
        }
        .form-control, .form-select { 
            border-radius: 12px; 
            padding: 12px; 
            border: 1px solid #eee; 
            background-color: #fcfcff; 
            font-size: 14px;
        }
        .form-control:focus, .form-select:focus { 
            border-color: var(--lavender-primary); 
            box-shadow: 0 0 0 4px rgba(142, 125, 255, 0.1); 
            background-color: #fff;
        }
        .btn-primary { 
            background-color: var(--lavender-primary); 
            border: none; 
            border-radius: 12px; 
            padding: 12px; 
            font-weight: 600;
            transition: 0.3s;
        }
        .btn-primary:hover { 
            background-color: #6c5ce7; 
            transform: translateY(-2px);
        }
        .btn-light {
            border-radius: 12px;
            padding: 12px;
            font-weight: 500;
            background-color: #fff;
            border: 1px solid #eee;
        }
        .label-custom {
            font-size: 13px;
            font-weight: 600;
            color: #636e72;
            margin-bottom: 8px;
            display: block;
        }
        .info-text {
            font-size: 12px;
            color: #b2bec3;
            margin-top: 5px;
        }
    </style>
</head>
<body class="py-5">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card p-4 p-md-5 animate__animated animate__fadeInUp">
                <div class="mb-4">
                    <h4 class="fw-bold mb-1">Edit Pengguna</h4>
                    <p class="text-muted small">Perbarui informasi akun dan hak akses</p>
                </div>

                <?php if(isset($error)): ?>
                    <div class="alert alert-danger border-0 small mb-4" style="border-radius: 12px;">
                        <?= $error ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="label-custom">Username</label>
                        <input type="text" class="form-control text-muted" value="<?= htmlspecialchars($data['username']) ?>" readonly style="background-color: #f1f2f6;">
                        <p class="info-text"><i class="fas fa-info-circle me-1"></i> Username tidak dapat diubah demi keamanan sistem.</p>
                    </div>

                    <div class="mb-3">
                        <label class="label-custom">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($data['nama_lengkap']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="label-custom">Role / Peran</label>
                        <select name="role" class="form-select" required>
                            <option value="peminjam" <?= ($data['role'] == 'peminjam') ? 'selected' : '' ?>>Peminjam</option>
                            <option value="petugas" <?= ($data['role'] == 'petugas') ? 'selected' : '' ?>>Petugas</option>
                            <option value="admin" <?= ($data['role'] == 'admin') ? 'selected' : '' ?>>Administrator</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="label-custom">Password Baru</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••">
                        <p class="info-text"><i class="fas fa-exclamation-circle me-1"></i> Biarkan kosong jika tidak ingin mengubah password.</p>
                    </div>

                    <div class="d-flex gap-2 pt-2">
                        <a href="index.php" class="btn btn-light flex-grow-1">Batal</a>
                        <button type="submit" name="update" class="btn btn-primary flex-grow-1">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
            
            <div class="text-center mt-4">
                <p class="small text-muted">&copy; 2024 SIPA Lavender Edition</p>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>