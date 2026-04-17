<?php
require 'config/database.php';

if (isset($_POST['register'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $user = mysqli_real_escape_string($conn, $_POST['username']);
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = 'peminjam';

    $cek = mysqli_query($conn, "SELECT * FROM users WHERE username = '$user'");
    if (mysqli_num_rows($cek) > 0) {
        $error = "Username sudah terdaftar.";
    } else {
        $sql = "INSERT INTO users (username, password, nama_lengkap, role) VALUES ('$user', '$pass', '$nama', '$role')";
        if (mysqli_query($conn, $sql)) {
            echo "<script>alert('Akun berhasil dibuat!'); window.location='login.php';</script>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIPA - Register</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --lavender-soft: #f4f2ff; --lavender-primary: #8e7dff; --lavender-dark: #6c5ce7; }
        body { background-color: var(--lavender-soft); font-family: 'Inter', sans-serif; color: #2d3436; }
        .auth-container { min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .auth-card { background: #ffffff; border: none; border-radius: 24px; box-shadow: 0 10px 40px rgba(142, 125, 255, 0.1); width: 100%; max-width: 420px; padding: 40px; }
        .form-control { border-radius: 12px; padding: 12px 15px; border: 1px solid #e0e0e0; background-color: #f9f9f9; }
        .form-control:focus { box-shadow: 0 0 0 4px rgba(142, 125, 255, 0.15); border-color: var(--lavender-primary); background-color: #fff; }
        .btn-auth { background-color: var(--lavender-primary); color: white; border: none; border-radius: 12px; padding: 12px; font-weight: 600; transition: 0.3s; }
        .btn-auth:hover { background-color: var(--lavender-dark); color: white; transform: translateY(-2px); }
        .alert { border-radius: 12px; border: none; font-size: 14px; background-color: #ffeef0; color: #d63031; }
    </style>
</head>
<body>

<div class="auth-container p-3">
    <div class="auth-card">
        <div class="text-center mb-4">
            <h4 class="fw-bold mb-1">Daftar Akun</h4>
            <p class="text-muted small">Mulai pengalaman meminjam alat praktikum</p>
        </div>

        <?php if(isset($error)): ?>
            <div class="alert p-3 mb-3"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label small fw-semibold">Nama Lengkap</label>
                <input type="text" name="nama" class="form-control" placeholder="Nama asli sesuai identitas" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Username</label>
                <input type="text" name="username" class="form-control" placeholder="Buat username unik" required autocomplete="off">
            </div>
            <div class="mb-4">
                <label class="form-label small fw-semibold">Password</label>
                <input type="password" name="password" class="form-control" placeholder="Min. 8 karakter" required>
            </div>
            <button type="submit" name="register" class="btn btn-auth w-100 mb-3">Buat Akun</button>
            <div class="text-center">
                <p class="small text-muted mb-0">Sudah punya akun? <a href="login.php" class="text-decoration-none fw-bold" style="color: var(--lavender-primary);">Masuk</a></p>
            </div>
        </form>
    </div>
</div>

</body>
</html>