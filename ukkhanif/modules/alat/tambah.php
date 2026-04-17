<?php
session_start();
require '../../config/database.php';

// 1. Cek Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../index.php");
    exit;
}

// 2. Logika Simpan
if (isset($_POST['simpan'])) {
    $nama   = mysqli_real_escape_string($conn, $_POST['nama_alat']);
    $kat    = $_POST['id_kategori'];
    $merk   = mysqli_real_escape_string($conn, $_POST['merk']);
    $stok   = $_POST['stok'];
    $harga  = $_POST['harga'];

    // Upload Foto
    $foto_name = $_FILES['foto']['name'];
    $foto_tmp  = $_FILES['foto']['tmp_name'];
    $foto_ext  = strtolower(pathinfo($foto_name, PATHINFO_EXTENSION));
    $allowed   = ['jpg', 'jpeg', 'png', 'webp'];

    if (in_array($foto_ext, $allowed)) {
        // Rename agar unik: time_namafile.jpg
        $new_name = time() . '_' . rand(100, 999) . '.' . $foto_ext;
        $dest     = "../../assets/img/alat/" . $new_name;

        if (move_uploaded_file($foto_tmp, $dest)) {
            $sql = "INSERT INTO alat (id_kategori, nama_alat, merk, stok, harga_per_hari, foto) 
                    VALUES ('$kat', '$nama', '$merk', '$stok', '$harga', '$new_name')";
            
            if (mysqli_query($conn, $sql)) {
                echo "<script>alert('Alat berhasil ditambahkan!'); window.location='index.php';</script>";
            } else {
                $error = "DB Error: " . mysqli_error($conn);
            }
        } else {
            $error = "Gagal mengupload gambar ke folder.";
        }
    } else {
        $error = "Format file tidak valid! Gunakan JPG/PNG.";
    }
}

// Ambil Kategori untuk Dropdown
$q_kat = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Alat - SIPA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f7ff; font-family: 'Inter', sans-serif; }
        .card { border: none; border-radius: 24px; box-shadow: 0 10px 40px rgba(142, 125, 255, 0.08); }
        .form-control, .form-select { border-radius: 12px; padding: 12px; border: 1px solid #eee; background-color: #fcfcff; }
        .form-control:focus { border-color: #8e7dff; box-shadow: 0 0 0 4px rgba(142, 125, 255, 0.1); }
        .btn-primary { background-color: #8e7dff; border: none; border-radius: 12px; padding: 12px; font-weight: 600; }
        .btn-primary:hover { background-color: #6c5ce7; }
        .label-custom { font-size: 13px; font-weight: 600; color: #636e72; margin-bottom: 8px; }
    </style>
</head>
<body class="py-5">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card p-4 p-md-5">
                <h5 class="fw-bold mb-4">Tambah Alat Baru</h5>

                <?php if(isset($error)): ?>
                    <div class="alert alert-danger small py-2"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="label-custom">Nama Alat</label>
                            <input type="text" name="nama_alat" class="form-control" required placeholder="Contoh: Kamera Canon 600D">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="label-custom">Kategori</label>
                            <select name="id_kategori" class="form-select" required>
                                <option value="">- Pilih -</option>
                                <?php while($k = mysqli_fetch_assoc($q_kat)): ?>
                                    <option value="<?= $k['id_kategori'] ?>"><?= $k['nama_kategori'] ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="label-custom">Merk / Brand</label>
                            <input type="text" name="merk" class="form-control" required placeholder="Contoh: Canon">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="label-custom">Stok Awal</label>
                            <input type="number" name="stok" class="form-control" min="1" value="1" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="label-custom text-success">Harga Sewa (per Hari)</label>
                            <div class="input-group">
                                <span class="input-group-text border-0 bg-light">Rp</span>
                                <input type="number" name="harga" class="form-control" min="0" required placeholder="0">
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="label-custom">Foto Alat</label>
                        <input type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png,.webp" required>
                        <div class="form-text small text-muted">Maksimal 2MB (JPG/PNG).</div>
                    </div>

                    <div class="d-flex gap-2">
                        <a href="index.php" class="btn btn-light flex-grow-1 border">Batal</a>
                        <button type="submit" name="simpan" class="btn btn-primary flex-grow-1">Simpan Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

</body>
</html>