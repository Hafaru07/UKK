<?php
session_start();
require '../../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

if (isset($_POST['simpan'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $user = mysqli_real_escape_string($conn, $_POST['username']);
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    $sql = "INSERT INTO users (username, password, nama_lengkap, role) VALUES ('$user', '$pass', '$nama', '$role')";
    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('User berhasil ditambahkan!'); window.location='index.php';</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah User - SIPA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f7ff; font-family: 'Inter', sans-serif; }
        .card { border: none; border-radius: 24px; box-shadow: 0 10px 40px rgba(142, 125, 255, 0.08); }
        .form-control, .form-select { border-radius: 12px; padding: 12px; border: 1px solid #eee; background-color: #fcfcff; }
        .form-control:focus { border-color: #8e7dff; box-shadow: 0 0 0 4px rgba(142, 125, 255, 0.1); }
        .btn-primary { background-color: #8e7dff; border: none; border-radius: 12px; padding: 12px; font-weight: 600; }
    </style>
</head>
<body class="py-5">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card p-4">
                <h5 class="fw-bold mb-4">Tambah Pengguna Baru</h5>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" placeholder="Nama asli" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Username</label>
                        <input type="text" name="username" class="form-control" placeholder="admin123" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label small fw-bold">Role / Peran</label>
                        <select name="role" class="form-select" required>
                            <option value="peminjam">Peminjam</option>
                            <option value="petugas">Petugas</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="index.php" class="btn btn-light flex-grow-1 border">Batal</a>
                        <button type="submit" name="simpan" class="btn btn-primary flex-grow-1">Simpan User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

</body>
</html>