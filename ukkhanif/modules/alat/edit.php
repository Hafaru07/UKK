<?php
session_start();
require '../../config/database.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../index.php");
    exit;
}

$id = mysqli_real_escape_string($conn, $_GET['id']);
$query = mysqli_query($conn, "SELECT * FROM alat WHERE id_alat = '$id'");
$data  = mysqli_fetch_assoc($query);

if (!$data) { header("Location: index.php"); exit; }

if (isset($_POST['update'])) {
    $nama   = mysqli_real_escape_string($conn, $_POST['nama_alat']);
    $kat    = $_POST['id_kategori'];
    $merk   = mysqli_real_escape_string($conn, $_POST['merk']);
    $stok   = $_POST['stok'];
    $harga  = $_POST['harga'];
    $foto_lama = $_POST['foto_lama'];

    // Cek apakah user upload foto baru?
    if ($_FILES['foto']['error'] === 4) {
        $foto_baru = $foto_lama; // Tidak upload, pakai lama
    } else {
        // Proses Upload Baru
        $foto_name = $_FILES['foto']['name'];
        $foto_tmp  = $_FILES['foto']['tmp_name'];
        $foto_ext  = strtolower(pathinfo($foto_name, PATHINFO_EXTENSION));
        $allowed   = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($foto_ext, $allowed)) {
            $foto_baru = time() . '_' . rand(100,999) . '.' . $foto_ext;
            move_uploaded_file($foto_tmp, "../../assets/img/alat/" . $foto_baru);

            // Hapus file lama fisik
            if (file_exists("../../assets/img/alat/" . $foto_lama)) {
                unlink("../../assets/img/alat/" . $foto_lama);
            }
        } else {
            echo "<script>alert('Format file salah!');</script>";
            exit;
        }
    }

    $sql = "UPDATE alat SET 
            id_kategori='$kat', nama_alat='$nama', merk='$merk', 
            stok='$stok', harga_per_hari='$harga', foto='$foto_baru' 
            WHERE id_alat='$id'";

    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('Data Berhasil Diupdate!'); window.location='index.php';</script>";
    }
}

$q_kat = mysqli_query($conn, "SELECT * FROM kategori");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Alat - SIPA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f7ff; font-family: 'Inter', sans-serif; }
        .card { border: none; border-radius: 24px; box-shadow: 0 10px 40px rgba(142, 125, 255, 0.08); }
        .form-control, .form-select { border-radius: 12px; padding: 12px; border: 1px solid #eee; }
        .btn-primary { background-color: #8e7dff; border: none; border-radius: 12px; padding: 12px; font-weight: 600; }
        .btn-primary:hover { background-color: #6c5ce7; }
        .label-custom { font-size: 13px; font-weight: 600; color: #636e72; margin-bottom: 8px; }
        .img-preview { width: 80px; height: 80px; object-fit: cover; border-radius: 12px; border: 1px solid #eee; }
    </style>
</head>
<body class="py-5">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card p-4 p-md-5">
                <h5 class="fw-bold mb-4">Edit Data Alat</h5>

                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="foto_lama" value="<?= $data['foto'] ?>">
                    
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="label-custom">Nama Alat</label>
                            <input type="text" name="nama_alat" class="form-control" value="<?= htmlspecialchars($data['nama_alat']) ?>" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="label-custom">Kategori</label>
                            <select name="id_kategori" class="form-select" required>
                                <?php while($k = mysqli_fetch_assoc($q_kat)): ?>
                                    <option value="<?= $k['id_kategori'] ?>" <?= ($k['id_kategori'] == $data['id_kategori']) ? 'selected' : '' ?>>
                                        <?= $k['nama_kategori'] ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="label-custom">Merk</label>
                            <input type="text" name="merk" class="form-control" value="<?= htmlspecialchars($data['merk']) ?>" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="label-custom">Stok</label>
                            <input type="number" name="stok" class="form-control" value="<?= $data['stok'] ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="label-custom">Harga Sewa</label>
                            <div class="input-group">
                                <span class="input-group-text border-0 bg-light">Rp</span>
                                <input type="number" name="harga" class="form-control" value="<?= $data['harga_per_hari'] ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="label-custom">Foto Saat Ini</label>
                        <div class="d-flex align-items-center gap-3">
                            <img src="../../assets/img/alat/<?= $data['foto'] ?>" class="img-preview">
                            <div class="flex-grow-1">
                                <input type="file" name="foto" class="form-control" accept=".jpg,.png">
                                <div class="form-text small mt-1">Biarkan kosong jika tidak mengubah foto.</div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <a href="index.php" class="btn btn-light flex-grow-1 border">Batal</a>
                        <button type="submit" name="update" class="btn btn-primary flex-grow-1">Update Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

</body>
</html>