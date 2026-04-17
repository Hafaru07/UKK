<?php
session_start();
require '../../config/database.php';

if (!isset($_SESSION['id_user'], $_SESSION['role'])) {
    header("Location: ../../login.php");
    exit;
}

$idLogin = (int) $_SESSION['id_user'];
$role    = $_SESSION['role'];

$isAdmin    = ($role === 'admin');
$isPetugas  = ($role === 'petugas');
$isPeminjam = ($role === 'peminjam');

if (!$isAdmin && !$isPetugas && !$isPeminjam) {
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

function tanggalIndo($tanggal)
{
    if (empty($tanggal) || $tanggal === '0000-00-00') {
        return '-';
    }

    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    $pecah = explode('-', $tanggal);
    if (count($pecah) !== 3) {
        return $tanggal;
    }

    return (int)$pecah[2] . ' ' . $bulan[(int)$pecah[1]] . ' ' . $pecah[0];
}

function logAktivitas($conn, $id_user, $aktivitas)
{
    $aktivitas = mysqli_real_escape_string($conn, $aktivitas);
    @mysqli_query($conn, "INSERT INTO log_aktivitas (id_user, aktivitas) VALUES ('$id_user', '$aktivitas')");
}

function getPeminjamanById($conn, $id_pinjam)
{
    $id_pinjam = (int) $id_pinjam;
    $q = mysqli_query($conn, "
        SELECT p.*, u.nama_lengkap, u.username, a.nama_alat, a.merk, a.harga_per_hari
        FROM peminjaman p
        LEFT JOIN users u ON p.id_user = u.id_user
        LEFT JOIN alat a ON p.id_alat = a.id_alat
        WHERE p.id_pinjam = '$id_pinjam'
        LIMIT 1
    ");
    return ($q && mysqli_num_rows($q) > 0) ? mysqli_fetch_assoc($q) : null;
}

/**
 * =========================
 * AKSI ADMIN / PETUGAS
 * =========================
 */
if (($isAdmin || $isPetugas) && isset($_GET['aksi'], $_GET['id'])) {
    $aksi = trim($_GET['aksi']);
    $id_pinjam = (int) $_GET['id'];

    if (in_array($aksi, ['setujui', 'tolak', 'konfirmasi_kembali'], true)) {
        mysqli_begin_transaction($conn);

        try {
            $data = getPeminjamanById($conn, $id_pinjam);
            if (!$data) {
                throw new Exception('Data peminjaman tidak ditemukan.');
            }

            if ($aksi === 'setujui') {
                if ($data['status'] !== 'pending') {
                    throw new Exception('Hanya peminjaman pending yang bisa disetujui.');
                }

                $update = mysqli_query($conn, "UPDATE peminjaman SET status='dipinjam' WHERE id_pinjam='$id_pinjam'");
                if (!$update) {
                    throw new Exception('Gagal menyetujui peminjaman.');
                }

                logAktivitas($conn, $idLogin, "Menyetujui peminjaman #{$id_pinjam} untuk {$data['nama_lengkap']} - {$data['nama_alat']}");
                mysqli_commit($conn);
                setMessage($message, $messageType, 'Peminjaman berhasil disetujui.', 'success');
            }

            if ($aksi === 'tolak') {
                if ($data['status'] !== 'pending') {
                    throw new Exception('Hanya peminjaman pending yang bisa ditolak.');
                }

                $id_alat = (int) $data['id_alat'];

                $upStok = mysqli_query($conn, "UPDATE alat SET stok = stok + 1 WHERE id_alat = '$id_alat'");
                if (!$upStok) {
                    throw new Exception('Gagal mengembalikan stok alat.');
                }

                $update = mysqli_query($conn, "UPDATE peminjaman SET status='ditolak' WHERE id_pinjam='$id_pinjam'");
                if (!$update) {
                    throw new Exception('Gagal menolak peminjaman.');
                }

                logAktivitas($conn, $idLogin, "Menolak peminjaman #{$id_pinjam} untuk {$data['nama_lengkap']} - {$data['nama_alat']}");
                mysqli_commit($conn);
                setMessage($message, $messageType, 'Peminjaman berhasil ditolak.', 'warning');
            }

            if ($aksi === 'konfirmasi_kembali') {
                if ($data['status'] !== 'menunggu_konfirmasi') {
                    throw new Exception('Hanya pengembalian yang menunggu konfirmasi yang bisa diproses.');
                }

                $id_alat     = (int) $data['id_alat'];
                $tgl_kembali = $data['tgl_kembali'];
                $today       = date('Y-m-d');

                $selisihHari = 1;
                $tgl1 = strtotime($data['tgl_pinjam']);
                $tgl2 = strtotime($today);

                if ($tgl1 !== false && $tgl2 !== false) {
                    $raw = ceil(($tgl2 - $tgl1) / 86400);
                    $selisihHari = max(1, (int)$raw);
                }

                $hargaPerHari = (float) $data['harga_per_hari'];
                $biayaSewa    = $selisihHari * $hargaPerHari;

                $qDenda = mysqli_query($conn, "SELECT fn_hitung_denda('$tgl_kembali', '$today') AS total_denda");
                $denda = 0;
                if ($qDenda && mysqli_num_rows($qDenda) > 0) {
                    $d = mysqli_fetch_assoc($qDenda);
                    $denda = (float) ($d['total_denda'] ?? 0);
                }

                $updatePinjam = mysqli_query($conn, "
                    UPDATE peminjaman 
                    SET status='kembali',
                        tgl_pengembalian_aktual='$today',
                        biaya_sewa='$biayaSewa',
                        denda='$denda'
                    WHERE id_pinjam='$id_pinjam'
                ");
                if (!$updatePinjam) {
                    throw new Exception('Gagal memperbarui status pengembalian.');
                }

                $upStok = mysqli_query($conn, "UPDATE alat SET stok = stok + 1 WHERE id_alat = '$id_alat'");
                if (!$upStok) {
                    throw new Exception('Gagal mengembalikan stok alat.');
                }

                logAktivitas($conn, $idLogin, "Mengonfirmasi pengembalian peminjaman #{$id_pinjam} untuk {$data['nama_lengkap']} - {$data['nama_alat']}");
                mysqli_commit($conn);
                setMessage($message, $messageType, 'Pengembalian berhasil dikonfirmasi.', 'success');
            }
        } catch (Exception $e) {
            mysqli_rollback($conn);
            setMessage($message, $messageType, $e->getMessage(), 'danger');
        }
    }
}

/**
 * =========================
 * AKSI PEMINJAM:
 * AJUKAN PENGEMBALIAN
 * =========================
 */
if ($isPeminjam && isset($_GET['aksi'], $_GET['id']) && $_GET['aksi'] === 'ajukan_kembali') {
    $id_pinjam = (int) $_GET['id'];

    mysqli_begin_transaction($conn);

    try {
        $data = getPeminjamanById($conn, $id_pinjam);
        if (!$data) {
            throw new Exception('Data peminjaman tidak ditemukan.');
        }

        if ((int)$data['id_user'] !== $idLogin) {
            throw new Exception('Anda tidak memiliki akses ke data ini.');
        }

        if ($data['status'] !== 'dipinjam') {
            throw new Exception('Hanya peminjaman dengan status dipinjam yang bisa diajukan pengembaliannya.');
        }

        $update = mysqli_query($conn, "
            UPDATE peminjaman
            SET status='menunggu_konfirmasi'
            WHERE id_pinjam='$id_pinjam'
        ");

        if (!$update) {
            throw new Exception('Gagal mengajukan pengembalian.');
        }

        logAktivitas($conn, $idLogin, "Mengajukan pengembalian untuk peminjaman #{$id_pinjam} - {$data['nama_alat']}");
        mysqli_commit($conn);
        setMessage($message, $messageType, 'Pengembalian berhasil diajukan. Silakan tunggu konfirmasi admin/petugas.', 'info');
    } catch (Exception $e) {
        mysqli_rollback($conn);
        setMessage($message, $messageType, $e->getMessage(), 'danger');
    }
}

/**
 * =========================
 * AKSI: EDIT PEMINJAMAN (ADMIN)
 * =========================
 */
if ($isAdmin && isset($_POST['update_peminjaman'])) {
    $id_pinjam    = (int) ($_POST['id_pinjam'] ?? 0);
    $id_user_baru = (int) ($_POST['id_user'] ?? 0);
    $id_alat_baru = (int) ($_POST['id_alat'] ?? 0);
    $tgl_pinjam   = trim($_POST['tgl_pinjam'] ?? '');
    $tgl_kembali  = trim($_POST['tgl_kembali'] ?? '');
    $status_baru  = trim($_POST['status'] ?? '');
    $tgl_aktual   = trim($_POST['tgl_pengembalian_aktual'] ?? '');
    $biaya_sewa   = (float) ($_POST['biaya_sewa'] ?? 0);
    $denda        = (float) ($_POST['denda'] ?? 0);

    if ($id_pinjam <= 0 || $id_user_baru <= 0 || $id_alat_baru <= 0 || empty($tgl_pinjam) || empty($tgl_kembali)) {
        setMessage($message, $messageType, 'Data edit belum lengkap.', 'danger');
    } elseif (!in_array($status_baru, ['pending', 'dipinjam', 'menunggu_konfirmasi', 'kembali', 'ditolak'], true)) {
        setMessage($message, $messageType, 'Status tidak valid.', 'danger');
    } elseif ($tgl_kembali < $tgl_pinjam) {
        setMessage($message, $messageType, 'Tanggal kembali tidak boleh lebih awal dari tanggal pinjam.', 'danger');
    } else {
        mysqli_begin_transaction($conn);

        try {
            $lama = getPeminjamanById($conn, $id_pinjam);
            if (!$lama) {
                throw new Exception('Data peminjaman lama tidak ditemukan.');
            }

            $id_alat_lama = (int) $lama['id_alat'];
            $status_lama  = $lama['status'];

            $qUser = mysqli_query($conn, "SELECT id_user, role, nama_lengkap FROM users WHERE id_user='$id_user_baru' LIMIT 1");
            if (!$qUser || mysqli_num_rows($qUser) === 0) {
                throw new Exception('User peminjam tidak ditemukan.');
            }
            $u = mysqli_fetch_assoc($qUser);
            if ($u['role'] !== 'peminjam') {
                throw new Exception('User yang dipilih harus role peminjam.');
            }

            $statusPakaiStok = ['pending', 'dipinjam', 'menunggu_konfirmasi'];

            if (in_array($status_lama, $statusPakaiStok, true)) {
                $restoreOld = mysqli_query($conn, "UPDATE alat SET stok = stok + 1 WHERE id_alat='$id_alat_lama'");
                if (!$restoreOld) {
                    throw new Exception('Gagal mengembalikan stok lama.');
                }
            }

            if (in_array($status_baru, $statusPakaiStok, true)) {
                $cekStokBaru = mysqli_query($conn, "SELECT stok, nama_alat FROM alat WHERE id_alat='$id_alat_baru' LIMIT 1 FOR UPDATE");
                if (!$cekStokBaru || mysqli_num_rows($cekStokBaru) === 0) {
                    throw new Exception('Alat baru tidak ditemukan.');
                }
                $alatBaru = mysqli_fetch_assoc($cekStokBaru);

                if ((int)$alatBaru['stok'] <= 0) {
                    throw new Exception('Stok alat tujuan tidak cukup untuk status ' . $status_baru . '.');
                }

                $takeNew = mysqli_query($conn, "UPDATE alat SET stok = stok - 1 WHERE id_alat='$id_alat_baru' AND stok > 0");
                if (!$takeNew || mysqli_affected_rows($conn) <= 0) {
                    throw new Exception('Gagal mengurangi stok alat baru.');
                }
            }

            if ($status_baru !== 'kembali') {
                $tgl_aktual = '';
                $biaya_sewa = 0;
                $denda = 0;
            } else {
                if (empty($tgl_aktual)) {
                    $tgl_aktual = date('Y-m-d');
                }
            }

            $tglAktualSql = empty($tgl_aktual) ? "NULL" : "'" . mysqli_real_escape_string($conn, $tgl_aktual) . "'";

            $update = mysqli_query($conn, "
                UPDATE peminjaman
                SET id_user='$id_user_baru',
                    id_alat='$id_alat_baru',
                    tgl_pinjam='$tgl_pinjam',
                    tgl_kembali='$tgl_kembali',
                    tgl_pengembalian_aktual=$tglAktualSql,
                    biaya_sewa='$biaya_sewa',
                    denda='$denda',
                    status='$status_baru'
                WHERE id_pinjam='$id_pinjam'
            ");

            if (!$update) {
                throw new Exception('Gagal mengupdate data peminjaman: ' . mysqli_error($conn));
            }

            logAktivitas($conn, $idLogin, "Mengedit peminjaman #{$id_pinjam}");
            mysqli_commit($conn);
            setMessage($message, $messageType, 'Data peminjaman berhasil diperbarui.', 'success');
        } catch (Exception $e) {
            mysqli_rollback($conn);
            setMessage($message, $messageType, $e->getMessage(), 'danger');
        }
    }
}

/**
 * =========================
 * AKSI: HAPUS PEMINJAMAN
 * =========================
 */
if ($isAdmin && isset($_GET['hapus'])) {
    $id_pinjam = (int) $_GET['hapus'];

    mysqli_begin_transaction($conn);

    try {
        $data = getPeminjamanById($conn, $id_pinjam);
        if (!$data) {
            throw new Exception('Data peminjaman tidak ditemukan.');
        }

        if (in_array($data['status'], ['pending', 'dipinjam', 'menunggu_konfirmasi'], true)) {
            $id_alat = (int) $data['id_alat'];
            $restore = mysqli_query($conn, "UPDATE alat SET stok = stok + 1 WHERE id_alat='$id_alat'");
            if (!$restore) {
                throw new Exception('Gagal mengembalikan stok sebelum hapus.');
            }
        }

        $delete = mysqli_query($conn, "DELETE FROM peminjaman WHERE id_pinjam='$id_pinjam'");
        if (!$delete) {
            throw new Exception('Gagal menghapus data peminjaman.');
        }

        logAktivitas($conn, $idLogin, "Menghapus peminjaman #{$id_pinjam}");
        mysqli_commit($conn);
        setMessage($message, $messageType, 'Data peminjaman berhasil dihapus.', 'warning');
    } catch (Exception $e) {
        mysqli_rollback($conn);
        setMessage($message, $messageType, $e->getMessage(), 'danger');
    }
}

/**
 * =========================
 * FILTER DATA
 * =========================
 */
$where = " WHERE 1=1 ";

if ($isPeminjam) {
    $where .= " AND p.id_user = '$idLogin' ";
}

if (!empty($_GET['q'])) {
    $q = mysqli_real_escape_string($conn, trim($_GET['q']));
    $where .= " AND (
        u.nama_lengkap LIKE '%$q%' OR
        u.username LIKE '%$q%' OR
        a.nama_alat LIKE '%$q%' OR
        a.merk LIKE '%$q%' OR
        p.status LIKE '%$q%'
    ) ";
}

if (!empty($_GET['status'])) {
    $status = mysqli_real_escape_string($conn, trim($_GET['status']));
    $where .= " AND p.status = '$status' ";
}

if (!empty($_GET['dari'])) {
    $dari = mysqli_real_escape_string($conn, trim($_GET['dari']));
    $where .= " AND p.tgl_pinjam >= '$dari' ";
}

if (!empty($_GET['sampai'])) {
    $sampai = mysqli_real_escape_string($conn, trim($_GET['sampai']));
    $where .= " AND p.tgl_pinjam <= '$sampai' ";
}

$query = "
    SELECT 
        p.*,
        u.nama_lengkap,
        u.username,
        a.nama_alat,
        a.merk,
        a.harga_per_hari
    FROM peminjaman p
    LEFT JOIN users u ON p.id_user = u.id_user
    LEFT JOIN alat a ON p.id_alat = a.id_alat
    $where
    ORDER BY p.id_pinjam DESC
";
$result = mysqli_query($conn, $query);

/**
 * DATA UNTUK MODAL EDIT ADMIN
 */
$dataPeminjam = [];
$dataAlat = [];

if ($isAdmin) {
    $qU = mysqli_query($conn, "SELECT id_user, nama_lengkap, username FROM users WHERE role='peminjam' ORDER BY nama_lengkap ASC");
    if ($qU) {
        while ($r = mysqli_fetch_assoc($qU)) {
            $dataPeminjam[] = $r;
        }
    }

    $qA = mysqli_query($conn, "SELECT id_alat, nama_alat, merk, stok FROM alat ORDER BY nama_alat ASC");
    if ($qA) {
        while ($r = mysqli_fetch_assoc($qA)) {
            $dataAlat[] = $r;
        }
    }
}

$statusList = ['pending', 'dipinjam', 'menunggu_konfirmasi', 'kembali', 'ditolak'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Peminjaman - SIPA</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{
            --primary:#8e7dff;
            --primary-dark:#6c5ce7;
            --soft:#f6f4ff;
            --text:#2d3436;
        }
        body{
            font-family:'Inter',sans-serif;
            background:linear-gradient(180deg,#f8f7ff 0%,#f4f7fb 100%);
            color:var(--text);
        }
        .page-head{
            background:#fff;
            border:none;
            border-radius:24px;
            box-shadow:0 10px 25px rgba(108,92,231,.08);
        }
        .card-box{
            background:#fff;
            border:none;
            border-radius:24px;
            box-shadow:0 10px 25px rgba(108,92,231,.06);
        }
        .form-control,.form-select{
            border-radius:14px;
            padding:12px 14px;
            border:1px solid #e9ecef;
        }
        .form-control:focus,.form-select:focus{
            border-color:var(--primary);
            box-shadow:0 0 0 4px rgba(142,125,255,.12);
        }
        .btn-primary{
            background:var(--primary);
            border:none;
            border-radius:14px;
            font-weight:600;
            padding:12px 18px;
        }
        .btn-primary:hover{ background:var(--primary-dark); }
        .table thead th{
            border-bottom:none;
            font-size:13px;
            text-transform:uppercase;
            letter-spacing:.04em;
            color:#6c757d;
            background:#faf9ff;
        }
        .table tbody td{
            vertical-align:middle;
            border-color:#f1f3f5;
        }
        .badge-status{
            padding:8px 12px;
            border-radius:999px;
            font-weight:700;
            font-size:12px;
            text-transform:capitalize;
            display:inline-block;
        }
        .pending{ background:#fff4db; color:#b7791f; }
        .dipinjam{ background:#dff5ff; color:#0c6ea8; }
        .menunggu_konfirmasi{ background:#ede7ff; color:#6c5ce7; }
        .kembali{ background:#e3f9ee; color:#218c5b; }
        .ditolak{ background:#ffe3e3; color:#c92a2a; }
        .mini{
            font-size:12px;
            color:#6c757d;
        }
        .action-btn{
            border-radius:12px;
            padding:8px 12px;
            font-size:13px;
            font-weight:600;
        }
        .modal-content{
            border:none;
            border-radius:24px;
        }
        .modal-header, .modal-footer{
            border-color:#f1f3f5;
        }
    </style>
</head>
<body class="py-4">
<div class="container">

    <div class="page-head p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h3 class="fw-bold mb-1">
                    <?= $isPeminjam ? 'Riwayat Peminjaman Saya' : 'Kelola Peminjaman' ?>
                </h3>
                <div class="text-muted">
                    <?= $isAdmin ? 'Admin bisa mengelola penuh transaksi peminjaman.' : ($isPetugas ? 'Petugas bisa memproses transaksi peminjaman.' : 'Lihat status dan riwayat peminjaman alat kamu.') ?>
                </div>
            </div>
            <div class="d-flex gap-2">
                <?php if ($isAdmin || $isPeminjam): ?>
                    <a href="tambah.php" class="btn btn-primary">
                        <i class="fas fa-plus-circle me-2"></i>
                        <?= $isAdmin ? 'Tambah Peminjaman' : 'Ajukan Peminjaman' ?>
                    </a>
                <?php endif; ?>
                <a href="../../index.php" class="btn btn-light border rounded-4 px-4">
                    <i class="fas fa-arrow-left me-2"></i>Dashboard
                </a>
            </div>
        </div>
    </div>

    <?php if (!empty($message)) : ?>
        <div class="alert alert-<?= esc($messageType) ?> border-0 shadow-sm rounded-4 mb-4">
            <?= esc($message) ?>
        </div>
    <?php endif; ?>

    <div class="card-box p-4 mb-4">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Cari</label>
                <input type="text" name="q" class="form-control" placeholder="Nama peminjam, alat, merk, status..." value="<?= esc($_GET['q'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua</option>
                    <?php foreach ($statusList as $s): ?>
                        <option value="<?= $s ?>" <?= (($_GET['status'] ?? '') === $s) ? 'selected' : '' ?>>
                            <?= ucfirst(str_replace('_', ' ', $s)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Dari</label>
                <input type="date" name="dari" class="form-control" value="<?= esc($_GET['dari'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Sampai</label>
                <input type="date" name="sampai" class="form-control" value="<?= esc($_GET['sampai'] ?? '') ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary w-100">Filter</button>
            </div>
        </form>
    </div>

    <div class="card-box p-3 p-md-4">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <?php if (!$isPeminjam): ?>
                            <th>Peminjam</th>
                        <?php endif; ?>
                        <th>Alat</th>
                        <th>Tgl Pinjam</th>
                        <th>Tgl Kembali</th>
                        <th>Aktual Kembali</th>
                        <th>Biaya</th>
                        <th>Denda</th>
                        <th>Status</th>
                        <th width="320">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && mysqli_num_rows($result) > 0): ?>
                        <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?= $no++ ?></td>

                                <?php if (!$isPeminjam): ?>
                                    <td>
                                        <div class="fw-semibold"><?= esc($row['nama_lengkap']) ?></div>
                                        <div class="mini">@<?= esc($row['username']) ?></div>
                                    </td>
                                <?php endif; ?>

                                <td>
                                    <div class="fw-semibold"><?= esc($row['nama_alat']) ?></div>
                                    <div class="mini"><?= esc($row['merk']) ?></div>
                                </td>

                                <td><?= esc(tanggalIndo($row['tgl_pinjam'])) ?></td>
                                <td><?= esc(tanggalIndo($row['tgl_kembali'])) ?></td>
                                <td><?= !empty($row['tgl_pengembalian_aktual']) ? esc(tanggalIndo($row['tgl_pengembalian_aktual'])) : '-' ?></td>
                                <td>Rp <?= number_format((float)$row['biaya_sewa'], 0, ',', '.') ?></td>
                                <td>Rp <?= number_format((float)$row['denda'], 0, ',', '.') ?></td>
                                <td>
                                    <span class="badge-status <?= esc($row['status']) ?>">
                                        <?= esc(str_replace('_', ' ', $row['status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php if (($isAdmin || $isPetugas) && $row['status'] === 'pending'): ?>
                                            <a href="?aksi=setujui&id=<?= (int)$row['id_pinjam'] ?>" class="btn btn-success action-btn" onclick="return confirm('Setujui peminjaman ini?')">
                                                <i class="fas fa-check me-1"></i>Setujui
                                            </a>
                                            <a href="?aksi=tolak&id=<?= (int)$row['id_pinjam'] ?>" class="btn btn-warning action-btn" onclick="return confirm('Tolak peminjaman ini?')">
                                                <i class="fas fa-xmark me-1"></i>Tolak
                                            </a>
                                        <?php endif; ?>

                                        <?php if (($isAdmin || $isPetugas) && $row['status'] === 'menunggu_konfirmasi'): ?>
                                            <a href="?aksi=konfirmasi_kembali&id=<?= (int)$row['id_pinjam'] ?>" class="btn btn-info action-btn text-white" onclick="return confirm('Konfirmasi pengembalian barang ini?')">
                                                <i class="fas fa-circle-check me-1"></i>Konfirmasi Kembali
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($isPeminjam && $row['status'] === 'dipinjam'): ?>
                                            <a href="?aksi=ajukan_kembali&id=<?= (int)$row['id_pinjam'] ?>" class="btn btn-secondary action-btn" onclick="return confirm('Ajukan pengembalian alat ini?')">
                                                <i class="fas fa-paper-plane me-1"></i>Ajukan Kembali
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($isAdmin): ?>
                                            <button
                                                type="button"
                                                class="btn btn-primary action-btn"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editModal<?= (int)$row['id_pinjam'] ?>">
                                                <i class="fas fa-pen-to-square me-1"></i>Edit
                                            </button>

                                            <a href="?hapus=<?= (int)$row['id_pinjam'] ?>"
                                               class="btn btn-danger action-btn"
                                               onclick="return confirm('Hapus data ini? stok akan disesuaikan otomatis.')">
                                                <i class="fas fa-trash me-1"></i>Hapus
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>

                            <?php if ($isAdmin): ?>
                            <div class="modal fade" id="editModal<?= (int)$row['id_pinjam'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg modal-dialog-centered">
                                    <div class="modal-content">
                                        <form method="POST">
                                            <div class="modal-header px-4 py-3">
                                                <h5 class="modal-title fw-bold">Edit Peminjaman #<?= (int)$row['id_pinjam'] ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>

                                            <div class="modal-body p-4">
                                                <input type="hidden" name="id_pinjam" value="<?= (int)$row['id_pinjam'] ?>">

                                                <div class="row g-3">
                                                    <div class="col-md-6">
                                                        <label class="form-label fw-semibold">Peminjam</label>
                                                        <select name="id_user" class="form-select" required>
                                                            <option value="">-- Pilih Peminjam --</option>
                                                            <?php foreach ($dataPeminjam as $u): ?>
                                                                <option value="<?= (int)$u['id_user'] ?>" <?= ((int)$u['id_user'] === (int)$row['id_user']) ? 'selected' : '' ?>>
                                                                    <?= esc($u['nama_lengkap']) ?> (<?= esc($u['username']) ?>)
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <label class="form-label fw-semibold">Alat</label>
                                                        <select name="id_alat" class="form-select" required>
                                                            <option value="">-- Pilih Alat --</option>
                                                            <?php foreach ($dataAlat as $a): ?>
                                                                <option value="<?= (int)$a['id_alat'] ?>" <?= ((int)$a['id_alat'] === (int)$row['id_alat']) ? 'selected' : '' ?>>
                                                                    <?= esc($a['nama_alat']) ?> - <?= esc($a['merk']) ?> (Stok: <?= (int)$a['stok'] ?>)
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>

                                                    <div class="col-md-4">
                                                        <label class="form-label fw-semibold">Tanggal Pinjam</label>
                                                        <input type="date" name="tgl_pinjam" class="form-control" value="<?= esc($row['tgl_pinjam']) ?>" required>
                                                    </div>

                                                    <div class="col-md-4">
                                                        <label class="form-label fw-semibold">Tanggal Kembali</label>
                                                        <input type="date" name="tgl_kembali" class="form-control" value="<?= esc($row['tgl_kembali']) ?>" required>
                                                    </div>

                                                    <div class="col-md-4">
                                                        <label class="form-label fw-semibold">Status</label>
                                                        <select name="status" class="form-select" required>
                                                            <?php foreach ($statusList as $s): ?>
                                                                <option value="<?= $s ?>" <?= ($row['status'] === $s) ? 'selected' : '' ?>>
                                                                    <?= ucfirst(str_replace('_', ' ', $s)) ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>

                                                    <div class="col-md-4">
                                                        <label class="form-label fw-semibold">Tanggal Pengembalian Aktual</label>
                                                        <input type="date" name="tgl_pengembalian_aktual" class="form-control" value="<?= esc($row['tgl_pengembalian_aktual']) ?>">
                                                    </div>

                                                    <div class="col-md-4">
                                                        <label class="form-label fw-semibold">Biaya Sewa</label>
                                                        <input type="number" name="biaya_sewa" min="0" class="form-control" value="<?= esc($row['biaya_sewa']) ?>">
                                                    </div>

                                                    <div class="col-md-4">
                                                        <label class="form-label fw-semibold">Denda</label>
                                                        <input type="number" name="denda" min="0" class="form-control" value="<?= esc($row['denda']) ?>">
                                                    </div>
                                                </div>

                                                <div class="alert alert-light border rounded-4 mt-4 mb-0">
                                                    <strong>Catatan logic:</strong><br>
                                                    Status <b>pending</b>, <b>dipinjam</b>, dan <b>menunggu konfirmasi</b> masih memakai stok.<br>
                                                    Status <b>kembali</b> dan <b>ditolak</b> tidak memakai stok.
                                                </div>
                                            </div>

                                            <div class="modal-footer px-4 py-3">
                                                <button type="button" class="btn btn-light border rounded-4 px-4" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" name="update_peminjaman" class="btn btn-primary px-4">
                                                    <i class="fas fa-save me-2"></i>Simpan Perubahan
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="<?= $isPeminjam ? 9 : 10 ?>" class="text-center py-5 text-muted">
                                <i class="fas fa-box-open fa-3x mb-3 opacity-25"></i><br>
                                Data peminjaman tidak ditemukan.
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