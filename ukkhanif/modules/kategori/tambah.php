<?php
session_start();
require '../../config/database.php';

// Proteksi: Hanya Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../index.php");
    exit;
}

if (isset($_POST['simpan'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_kategori']);
    
    $sql = "INSERT INTO kategori (nama_kategori) VALUES ('$nama')";
    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('Kategori berhasil ditambahkan!'); window.location='index.php';</script>";
    } else {
        $error = "Gagal menyimpan: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Kategori - SIPA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f7ff; font-family: 'Inter', sans-serif; }
        .card { border: none; border-radius: 24px; box-shadow: 0 10px 40px rgba(142, 125, 255, 0.08); }
        .form-control { border-radius: 12px; padding: 12px; border: 1px solid #eee; background-color: #fcfcff; }
        .form-control:focus { border-color: #8e7dff; box-shadow: 0 0 0 4px rgba(142, 125, 255, 0.1); }
        .btn-primary { background-color: #8e7dff; border: none; border-radius: 12px; padding: 12px; font-weight: 600; }
        .btn-primary:hover { background-color: #6c5ce7; }
    </style>
</head>
<body class="d-flex align-items-center vh-100">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card p-4">
                <h5 class="fw-bold mb-4 text-center">Tambah Kategori</h5>
                
                <?php if(isset($error)): ?>
                    <div class="alert alert-danger small py-2"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-muted">Nama Kategori</label>
                        <input type="text" name="nama_kategori" class="form-control" placeholder="Contoh: Kamera / Alat Ukur" required>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="index.php" class="btn btn-light flex-grow-1 border-0">Batal</a>
                        <button type="submit" name="simpan" class="btn btn-primary flex-grow-1">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

</body>
</html>