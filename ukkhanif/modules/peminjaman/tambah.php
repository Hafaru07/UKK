<?php
/**
 * Modul Katalog & Tambah Peminjaman - SIPA
 * Update:
 * - Admin bisa membuat data peminjaman manual
 * - Peminjam tetap bisa ajukan pinjam dari katalog
 * - Validasi tanggal & stok diperbaiki
 * - Admin bisa memilih peminjam dan status awal (pending / dipinjam)
 */

session_start();
require '../../config/database.php';

if (!isset($_SESSION['id_user'], $_SESSION['role'])) {
    header("Location: ../../login.php");
    exit;
}

$role    = $_SESSION['role'];
$idLogin = (int) $_SESSION['id_user'];
$isAdmin = ($role === 'admin');
$isPeminjam = ($role === 'peminjam');

if (!$isAdmin && !$isPeminjam) {
    header("Location: ../../index.php");
    exit;
}

$message = '';
$messageType = 'success';

function esc($str)
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function setMessage(&$message, &$messageType, $text, $type = 'success')
{
    $message = $text;
    $messageType = $type;
}

/**
 * ADMIN: tambah data peminjaman manual
 */
if ($isAdmin && isset($_POST['admin_tambah_peminjaman'])) {
    $id_user     = isset($_POST['id_user']) ? (int) $_POST['id_user'] : 0;
    $id_alat     = isset($_POST['id_alat']) ? (int) $_POST['id_alat'] : 0;
    $tgl_pinjam  = trim($_POST['tgl_pinjam'] ?? '');
    $tgl_kembali = trim($_POST['tgl_kembali'] ?? '');
    $status      = trim($_POST['status'] ?? 'dipinjam');

    if ($id_user <= 0 || $id_alat <= 0 || empty($tgl_pinjam) || empty($tgl_kembali)) {
        setMessage($message, $messageType, 'Semua field wajib diisi.', 'danger');
    } elseif (!in_array($status, ['pending', 'dipinjam'], true)) {
        setMessage($message, $messageType, 'Status awal hanya boleh pending atau dipinjam.', 'danger');
    } elseif ($tgl_kembali < $tgl_pinjam) {
        setMessage($message, $messageType, 'Tanggal kembali tidak boleh lebih awal dari tanggal pinjam.', 'danger');
    } else {
        mysqli_begin_transaction($conn);

        try {
            // Pastikan user valid dan role peminjam
            $qUser = mysqli_query($conn, "SELECT id_user, nama_lengkap, role FROM users WHERE id_user = '$id_user' LIMIT 1");
            if (!$qUser || mysqli_num_rows($qUser) === 0) {
                throw new Exception('User peminjam tidak ditemukan.');
            }

            $userData = mysqli_fetch_assoc($qUser);
            if ($userData['role'] !== 'peminjam') {
                throw new Exception('User yang dipilih harus ber-role peminjam.');
            }

            // Lock alat agar stok aman
            $qAlat = mysqli_query($conn, "SELECT id_alat, nama_alat, stok FROM alat WHERE id_alat = '$id_alat' LIMIT 1 FOR UPDATE");
            if (!$qAlat || mysqli_num_rows($qAlat) === 0) {
                throw new Exception('Data alat tidak ditemukan.');
            }

            $alatData = mysqli_fetch_assoc($qAlat);
            if ((int)$alatData['stok'] <= 0) {
                throw new Exception('Stok alat habis, tidak bisa membuat peminjaman.');
            }

            // Kurangi stok karena peminjaman admin langsung tercatat
            $updateStok = mysqli_query($conn, "UPDATE alat SET stok = stok - 1 WHERE id_alat = '$id_alat' AND stok > 0");
            if (!$updateStok || mysqli_affected_rows($conn) <= 0) {
                throw new Exception('Gagal mengurangi stok alat.');
            }

            // Insert peminjaman
            $insert = mysqli_query(
                $conn,
                "INSERT INTO peminjaman (id_user, id_alat, tgl_pinjam, tgl_kembali, biaya_sewa, tgl_pengembalian_aktual, denda, status)
                 VALUES ('$id_user', '$id_alat', '$tgl_pinjam', '$tgl_kembali', 0, NULL, 0, '$status')"
            );

            if (!$insert) {
                throw new Exception('Gagal menyimpan data peminjaman: ' . mysqli_error($conn));
            }

            // Tambah log manual bila tabel log tersedia
            @mysqli_query(
                $conn,
                "INSERT INTO log_aktivitas (id_user, aktivitas)
                 VALUES ('$idLogin', 'Admin membuat data peminjaman untuk user: " . mysqli_real_escape_string($conn, $userData['nama_lengkap']) . " - alat: " . mysqli_real_escape_string($conn, $alatData['nama_alat']) . " - status: $status')"
            );

            mysqli_commit($conn);
            setMessage($message, $messageType, 'Data peminjaman berhasil ditambahkan oleh admin.', 'success');
        } catch (Exception $e) {
            mysqli_rollback($conn);
            setMessage($message, $messageType, $e->getMessage(), 'danger');
        }
    }
}

/**
 * PEMINJAM: ajukan pinjam via katalog
 */
if ($isPeminjam && isset($_POST['ajukan'])) {
    $id_user     = $idLogin;
    $id_alat     = isset($_POST['id_alat']) ? (int) $_POST['id_alat'] : 0;
    $tgl_pinjam  = trim($_POST['tgl_pinjam'] ?? '');
    $tgl_kembali = trim($_POST['tgl_kembali'] ?? '');

    if ($id_alat <= 0 || empty($tgl_pinjam) || empty($tgl_kembali)) {
        setMessage($message, $messageType, 'Semua field peminjaman wajib diisi.', 'danger');
    } elseif ($tgl_kembali < $tgl_pinjam) {
        setMessage($message, $messageType, 'Tanggal kembali tidak boleh lebih awal dari tanggal pinjam.', 'danger');
    } else {
        $sql = "CALL sp_proses_pinjam('$id_user', '$id_alat', '$tgl_pinjam', '$tgl_kembali')";

        try {
            if (mysqli_query($conn, $sql)) {
                // bersihkan sisa result set CALL
                while (mysqli_more_results($conn) && mysqli_next_result($conn)) {
                    $dummy = mysqli_store_result($conn);
                    if ($dummy instanceof mysqli_result) {
                        mysqli_free_result($dummy);
                    }
                }

                setMessage($message, $messageType, 'Pengajuan berhasil! Silakan tunggu persetujuan admin/petugas.', 'success');
            } else {
                throw new Exception(mysqli_error($conn));
            }
        } catch (Exception $e) {
            setMessage($message, $messageType, 'Gagal: ' . $e->getMessage(), 'danger');
        }
    }
}

/**
 * Data filter katalog
 */
$where_clause = "WHERE stok > 0";

if (isset($_GET['kategori']) && $_GET['kategori'] !== '') {
    $kat_id = (int) $_GET['kategori'];
    $where_clause .= " AND id_kategori = '$kat_id'";
}

$keyword = '';
if (isset($_GET['cari']) && $_GET['cari'] !== '') {
    $keyword = mysqli_real_escape_string($conn, trim($_GET['cari']));
    $where_clause .= " AND (nama_alat LIKE '%$keyword%' OR merk LIKE '%$keyword%')";
}

$queryAlat = "SELECT * FROM alat $where_clause ORDER BY nama_alat ASC";
$resultAlat = mysqli_query($conn, $queryAlat);

$cats = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori ASC");

// Data dropdown admin
$dataPeminjam = [];
$dataAlatAdmin = [];

if ($isAdmin) {
    $qPeminjam = mysqli_query($conn, "SELECT id_user, nama_lengkap, username FROM users WHERE role='peminjam' ORDER BY nama_lengkap ASC");
    if ($qPeminjam) {
        while ($r = mysqli_fetch_assoc($qPeminjam)) {
            $dataPeminjam[] = $r;
        }
    }

    $qAlatAdmin = mysqli_query($conn, "SELECT id_alat, nama_alat, merk, stok FROM alat ORDER BY nama_alat ASC");
    if ($qAlatAdmin) {
        while ($r = mysqli_fetch_assoc($qAlatAdmin)) {
            $dataAlatAdmin[] = $r;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= $isAdmin ? 'Tambah Peminjaman - Admin' : 'Katalog Alat - SIPA' ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --lavender-bg: #f8f7ff;
            --lavender-primary: #8e7dff;
            --lavender-dark: #6c5ce7;
            --lavender-soft: #e9e5ff;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--lavender-bg);
            color: #2d3436;
        }

        .page-header { margin-bottom: 30px; }

        .filter-card,
        .admin-card {
            border: none;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(142, 125, 255, 0.05);
            background: white;
            padding: 20px;
        }

        .form-control, .form-select {
            border-radius: 12px;
            border: 1px solid #eee;
            padding: 12px;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--lavender-primary);
            box-shadow: 0 0 0 4px rgba(142, 125, 255, 0.1);
        }

        .btn-primary {
            background-color: var(--lavender-primary);
            border: none;
            border-radius: 12px;
            padding: 12px 24px;
            font-weight: 600;
        }

        .btn-primary:hover {
            background-color: var(--lavender-dark);
        }

        .card-alat {
            border: none;
            border-radius: 24px;
            background: white;
            transition: transform 0.3s, box-shadow 0.3s;
            height: 100%;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }

        .card-alat:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(142, 125, 255, 0.15);
        }

        .img-wrapper {
            height: 200px;
            overflow: hidden;
            background-color: #f9f9f9;
            position: relative;
        }

        .card-img-top {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s;
        }

        .card-alat:hover .card-img-top {
            transform: scale(1.1);
        }

        .price-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(255, 255, 255, 0.95);
            padding: 6px 14px;
            border-radius: 30px;
            font-weight: 700;
            color: var(--lavender-dark);
            font-size: 13px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }

        .stock-badge {
            font-size: 12px;
            background-color: #e3f9f1;
            color: #28c76f;
            padding: 5px 10px;
            border-radius: 8px;
            font-weight: 600;
        }

        .stock-empty {
            background-color: #ffe8e8;
            color: #dc3545;
        }

        .modal-content {
            border-radius: 24px;
            border: none;
        }

        .modal-header {
            border-bottom: 1px solid #f0f0f0;
            padding: 20px 30px;
        }

        .modal-body {
            padding: 30px;
        }

        .section-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .section-subtitle {
            color: #6c757d;
            font-size: 14px;
        }
    </style>
</head>
<body class="py-5">

<div class="container">

    <div class="d-flex justify-content-between align-items-center page-header">
        <div>
            <h3 class="fw-bold mb-1">
                <?= $isAdmin ? 'Kelola Tambah Peminjaman' : 'Katalog Alat' ?>
            </h3>
            <p class="text-muted small mb-0">
                <?= $isAdmin ? 'Admin dapat membuat data peminjaman secara manual untuk peminjam.' : 'Temukan alat praktikum yang kamu butuhkan.' ?>
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="riwayat.php" class="btn btn-outline-primary rounded-pill px-4">
                <i class="fas fa-clock-rotate-left me-2"></i> Riwayat
            </a>
            <a href="../../index.php" class="btn btn-outline-secondary rounded-pill px-4 border-0 bg-white shadow-sm">
                <i class="fas fa-arrow-left me-2"></i> Dashboard
            </a>
        </div>
    </div>

    <?php if (!empty($message)) : ?>
        <div class="alert alert-<?= esc($messageType) ?> border-0 shadow-sm rounded-4 mb-4">
            <?= esc($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($isAdmin) : ?>
        <div class="admin-card mb-5">
            <div class="mb-4">
                <div class="section-title">Form Tambah Peminjaman oleh Admin</div>
                <div class="section-subtitle">Data ini langsung masuk ke tabel peminjaman dan stok alat akan otomatis berkurang 1.</div>
            </div>

            <form method="POST" class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Pilih Peminjam</label>
                    <select name="id_user" class="form-select" required>
                        <option value="">-- Pilih Peminjam --</option>
                        <?php foreach ($dataPeminjam as $u) : ?>
                            <option value="<?= (int)$u['id_user'] ?>" <?= (isset($_POST['id_user']) && (int)$_POST['id_user'] === (int)$u['id_user']) ? 'selected' : '' ?>>
                                <?= esc($u['nama_lengkap']) ?> (<?= esc($u['username']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Pilih Alat</label>
                    <select name="id_alat" class="form-select" required>
                        <option value="">-- Pilih Alat --</option>
                        <?php foreach ($dataAlatAdmin as $a) : ?>
                            <option value="<?= (int)$a['id_alat'] ?>" <?= (isset($_POST['id_alat']) && (int)$_POST['id_alat'] === (int)$a['id_alat']) ? 'selected' : '' ?>>
                                <?= esc($a['nama_alat']) ?> - <?= esc($a['merk']) ?> (Stok: <?= (int)$a['stok'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Tanggal Pinjam</label>
                    <input type="date" name="tgl_pinjam" class="form-control" value="<?= esc($_POST['tgl_pinjam'] ?? date('Y-m-d')) ?>" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Tanggal Kembali</label>
                    <input type="date" name="tgl_kembali" class="form-control" value="<?= esc($_POST['tgl_kembali'] ?? '') ?>" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label fw-semibold">Status Awal</label>
                    <select name="status" class="form-select" required>
                        <option value="dipinjam" <?= (($_POST['status'] ?? 'dipinjam') === 'dipinjam') ? 'selected' : '' ?>>dipinjam</option>
                        <option value="pending" <?= (($_POST['status'] ?? '') === 'pending') ? 'selected' : '' ?>>pending</option>
                    </select>
                </div>

                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" name="admin_tambah_peminjaman" class="btn btn-primary w-100">
                        <i class="fas fa-plus-circle me-2"></i> Simpan Peminjaman
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <div class="filter-card mb-5">
        <div class="mb-3">
            <div class="section-title"><?= $isAdmin ? 'Data Alat' : 'Filter Katalog Alat' ?></div>
            <div class="section-subtitle"><?= $isAdmin ? 'Admin tetap bisa melihat daftar alat yang tersedia.' : 'Cari alat berdasarkan kategori, nama, atau merk.' ?></div>
        </div>

        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <select name="kategori" class="form-select text-muted">
                    <option value="">Semua Kategori</option>
                    <?php while ($c = mysqli_fetch_assoc($cats)) : ?>
                        <option value="<?= (int)$c['id_kategori'] ?>" <?= (isset($_GET['kategori']) && (int)$_GET['kategori'] === (int)$c['id_kategori']) ? 'selected' : '' ?>>
                            <?= esc($c['nama_kategori']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="col-md-7">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 ps-3 text-muted"><i class="fas fa-search"></i></span>
                    <input
                        type="text"
                        name="cari"
                        class="form-control border-start-0 ps-2"
                        placeholder="Cari nama alat atau merk..."
                        value="<?= esc($_GET['cari'] ?? '') ?>"
                    >
                </div>
            </div>

            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">Cari</button>
            </div>
        </form>
    </div>

    <div class="row g-4">
        <?php if ($resultAlat && mysqli_num_rows($resultAlat) > 0) : ?>
            <?php while ($row = mysqli_fetch_assoc($resultAlat)) : ?>
                <div class="col-md-3 col-sm-6">
                    <div class="card card-alat h-100">
                        <div class="img-wrapper">
                            <?php if (!empty($row['foto']) && file_exists("../../assets/img/alat/" . $row['foto'])) : ?>
                                <img src="../../assets/img/alat/<?= esc($row['foto']) ?>" class="card-img-top" alt="Foto">
                            <?php else : ?>
                                <div class="d-flex align-items-center justify-content-center h-100 bg-light text-muted">
                                    <i class="fas fa-image fa-3x opacity-25"></i>
                                </div>
                            <?php endif; ?>

                            <div class="price-badge">
                                Rp <?= number_format((float)$row['harga_per_hari'], 0, ',', '.') ?>
                            </div>
                        </div>

                        <div class="card-body d-flex flex-column p-4">
                            <div class="mb-2">
                                <span class="stock-badge <?= ((int)$row['stok'] <= 0) ? 'stock-empty' : '' ?>">
                                    Stok: <?= (int)$row['stok'] ?>
                                </span>
                                <small class="text-muted ms-2"><?= esc($row['merk']) ?></small>
                            </div>

                            <h5 class="card-title fw-bold mb-3 text-truncate"><?= esc($row['nama_alat']) ?></h5>

                            <div class="mt-auto">
                                <?php if ($isPeminjam) : ?>
                                    <button
                                        type="button"
                                        class="btn btn-primary w-100 rounded-pill"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalPinjam<?= (int)$row['id_alat'] ?>"
                                    >
                                        Ajukan Pinjam
                                    </button>
                                <?php else : ?>
                                    <button
                                        type="button"
                                        class="btn btn-outline-primary w-100 rounded-pill"
                                        onclick="isiFormAdmin('<?= (int)$row['id_alat'] ?>')"
                                    >
                                        Pilih ke Form Admin
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($isPeminjam) : ?>
                    <div class="modal fade" id="modalPinjam<?= (int)$row['id_alat'] ?>" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title fw-bold">Form Peminjaman</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>

                                <form method="POST">
                                    <div class="modal-body">
                                        <div class="d-flex align-items-center mb-4 p-3 bg-light rounded-4">
                                            <div class="me-3">
                                                <?php if (!empty($row['foto']) && file_exists("../../assets/img/alat/" . $row['foto'])) : ?>
                                                    <img src="../../assets/img/alat/<?= esc($row['foto']) ?>" width="60" height="60" class="rounded-3 object-fit-cover" alt="Foto alat">
                                                <?php else : ?>
                                                    <div class="bg-secondary rounded-3 d-flex align-items-center justify-content-center" style="width:60px; height:60px;">
                                                        <i class="fas fa-box text-white"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                            <div>
                                                <h6 class="fw-bold mb-0"><?= esc($row['nama_alat']) ?></h6>
                                                <small class="text-muted">Biaya: Rp <?= number_format((float)$row['harga_per_hari'], 0, ',', '.') ?> / hari</small>
                                            </div>
                                        </div>

                                        <input type="hidden" name="id_alat" value="<?= (int)$row['id_alat'] ?>">

                                        <div class="mb-3">
                                            <label class="form-label small fw-bold text-muted">Tanggal Mulai</label>
                                            <input type="date" name="tgl_pinjam" class="form-control" value="<?= date('Y-m-d') ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label small fw-bold text-muted">Rencana Kembali</label>
                                            <input type="date" name="tgl_kembali" class="form-control" required>
                                        </div>

                                        <div class="alert alert-info small border-0 bg-opacity-10 bg-primary text-primary">
                                            <i class="fas fa-info-circle me-1"></i>
                                            Pastikan tanggal pengembalian sesuai rencana untuk menghindari denda.
                                        </div>
                                    </div>

                                    <div class="modal-footer border-0 pt-0 px-4 pb-4">
                                        <button type="button" class="btn btn-light flex-grow-1 rounded-pill" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" name="ajukan" class="btn btn-primary flex-grow-1 rounded-pill">Kirim Pengajuan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endwhile; ?>
        <?php else : ?>
            <div class="col-12 text-center py-5">
                <div class="mb-3 opacity-25">
                    <i class="fas fa-box-open fa-4x"></i>
                </div>
                <h4 class="fw-bold text-muted">Alat tidak ditemukan.</h4>
                <p class="text-muted">Coba kata kunci lain atau reset filter.</p>
                <a href="tambah.php" class="btn btn-light rounded-pill px-4 border mt-2">Reset Filter</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<?php if ($isAdmin) : ?>
<script>
function isiFormAdmin(idAlat) {
    const selectAlat = document.querySelector('select[name="id_alat"]');
    if (selectAlat) {
        selectAlat.value = idAlat;
        selectAlat.focus();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}
</script>
<?php endif; ?>
</body>
</html>