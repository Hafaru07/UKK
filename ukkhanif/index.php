<?php
session_start();
require 'config/database.php';

if (!isset($_SESSION['id_user'], $_SESSION['role'], $_SESSION['nama'])) {
    header("Location: login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];
$role    = $_SESSION['role'];
$nama    = $_SESSION['nama'];

$isAdmin    = ($role === 'admin');
$isPetugas  = ($role === 'petugas');
$isPeminjam = ($role === 'peminjam');

function esc($str)
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function getSingleTotal($conn, $sql, $alias = 'total')
{
    $q = mysqli_query($conn, $sql);
    if ($q && $row = mysqli_fetch_assoc($q)) {
        return (int) ($row[$alias] ?? 0);
    }
    return 0;
}

$deadline_item = null;

// ===============================
// DASHBOARD ADMIN / PETUGAS
// ===============================
if ($isAdmin || $isPetugas) {
    $count_alat        = getSingleTotal($conn, "SELECT COUNT(*) AS total FROM alat");
    $count_users       = $isAdmin ? getSingleTotal($conn, "SELECT COUNT(*) AS total FROM users") : 0;
    $count_pending     = getSingleTotal($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE status='pending'");
    $count_dipinjam    = getSingleTotal($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE status='dipinjam'");
    $count_kembali     = getSingleTotal($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE status='kembali'");
    $count_ditolak     = getSingleTotal($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE status='ditolak'");
    $count_transaksi   = getSingleTotal($conn, "SELECT COUNT(*) AS total FROM peminjaman");

    // Alat yang stoknya menipis
    $stok_menipis = mysqli_query($conn, "
        SELECT nama_alat, merk, stok
        FROM alat
        WHERE stok <= 3
        ORDER BY stok ASC, nama_alat ASC
        LIMIT 5
    ");

    // Aktivitas terbaru hanya untuk admin
    $recent_logs = null;
    if ($isAdmin) {
        $recent_logs = mysqli_query($conn, "
            SELECT l.*, u.username, u.nama_lengkap
            FROM log_aktivitas l
            LEFT JOIN users u ON l.id_user = u.id_user
            ORDER BY l.waktu DESC
            LIMIT 8
        ");
    }
}

// ===============================
// DASHBOARD PEMINJAM
// ===============================
if ($isPeminjam) {
    $my_pending = getSingleTotal($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE id_user='$id_user' AND status='pending'");
    $my_active  = getSingleTotal($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE id_user='$id_user' AND status='dipinjam'");
    $my_history = getSingleTotal($conn, "SELECT COUNT(*) AS total FROM peminjaman WHERE id_user='$id_user' AND status='kembali'");

    $q_deadline = mysqli_query($conn, "
        SELECT p.*, a.nama_alat, a.merk, DATEDIFF(p.tgl_kembali, CURDATE()) AS sisa_hari
        FROM peminjaman p
        LEFT JOIN alat a ON p.id_alat = a.id_alat
        WHERE p.id_user='$id_user' AND p.status='dipinjam'
        ORDER BY p.tgl_kembali ASC
        LIMIT 1
    ");
    if ($q_deadline && mysqli_num_rows($q_deadline) > 0) {
        $deadline_item = mysqli_fetch_assoc($q_deadline);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SIPA</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root{
            --bg:#f8f7ff;
            --primary:#8e7dff;
            --primary-dark:#6c5ce7;
            --soft:#e9e5ff;
            --text:#2d3436;
            --muted:#6c757d;
        }

        body{
            font-family:'Inter',sans-serif;
            background:var(--bg);
            color:var(--text);
        }

        .sidebar{
            width:260px;
            min-height:100vh;
            background:#fff;
            border-right:1px solid rgba(142,125,255,.12);
            position:fixed;
            top:0;
            left:0;
            z-index:1000;
        }

        .sidebar-brand{
            padding:28px 24px 20px;
            font-size:22px;
            font-weight:800;
            color:var(--primary);
        }

        .nav-link{
            color:#636e72;
            font-weight:600;
            padding:12px 24px;
            border-radius:0 999px 999px 0;
            margin-right:14px;
        }

        .nav-link:hover,
        .nav-link.active{
            background:var(--soft);
            color:var(--primary);
        }

        .content{
            margin-left:260px;
            padding:32px;
        }

        .welcome-banner{
            background:linear-gradient(135deg, var(--primary), var(--primary-dark));
            color:#fff;
            border-radius:26px;
            padding:28px;
            box-shadow:0 12px 30px rgba(108,92,231,.18);
        }

        .stat-card,
        .panel-card{
            background:#fff;
            border:none;
            border-radius:22px;
            box-shadow:0 6px 20px rgba(142,125,255,.06);
        }

        .stat-card{
            padding:22px;
            height:100%;
            transition:.25s ease;
        }

        .stat-card:hover{
            transform:translateY(-4px);
        }

        .icon-box{
            width:52px;
            height:52px;
            border-radius:14px;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:20px;
            margin-bottom:16px;
        }

        .small-label{
            color:var(--muted);
            font-size:13px;
            font-weight:600;
            margin-bottom:4px;
        }

        .big-number{
            font-size:30px;
            font-weight:800;
            margin-bottom:0;
        }

        .panel-card{
            padding:24px;
        }

        .section-title{
            font-size:18px;
            font-weight:800;
            margin-bottom:4px;
        }

        .section-subtitle{
            font-size:13px;
            color:var(--muted);
        }

        .table-clean thead th{
            border-bottom:none;
            background:#faf9ff;
            color:#6c757d;
            font-size:12px;
            text-transform:uppercase;
            letter-spacing:.05em;
        }

        .table-clean td,
        .table-clean th{
            vertical-align:middle;
            border-color:#f1f3f5;
        }

        .badge-soft{
            border-radius:999px;
            font-size:12px;
            font-weight:700;
            padding:8px 12px;
        }

        .badge-pending{ background:#fff4db; color:#b7791f; }
        .badge-dipinjam{ background:#dff5ff; color:#0c6ea8; }
        .badge-kembali{ background:#e3f9ee; color:#218c5b; }
        .badge-ditolak{ background:#ffe3e3; color:#c92a2a; }

        .list-item{
            border:1px solid #f1f3f5;
            border-radius:16px;
            padding:14px 16px;
            background:#fff;
        }

        .deadline-box{
            background:#fff0f0;
            border-left:5px solid #ff7675;
            border-radius:14px;
            padding:18px;
        }

        .quick-link{
            text-decoration:none;
            color:inherit;
        }

        .quick-link .panel-card{
            transition:.25s ease;
        }

        .quick-link:hover .panel-card{
            transform:translateY(-3px);
        }

        @media (max-width: 992px){
            .sidebar{
                display:none;
            }
            .content{
                margin-left:0;
                padding:20px;
            }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand">
        <i class="fas fa-toolbox me-2"></i>SIPA.
    </div>

    <nav class="nav flex-column">
        <a class="nav-link active" href="index.php"><i class="fas fa-th-large me-3"></i>Dashboard</a>

        <?php if ($isAdmin): ?>
            <a class="nav-link" href="modules/users/index.php"><i class="fas fa-users me-3"></i>Users</a>
            <a class="nav-link" href="modules/alat/index.php"><i class="fas fa-box me-3"></i>Alat</a>
            <a class="nav-link" href="modules/kategori/index.php"><i class="fas fa-tags me-3"></i>Kategori</a>
        <?php endif; ?>

        <?php if ($isAdmin || $isPetugas): ?>
            <a class="nav-link" href="modules/peminjaman/riwayat.php"><i class="fas fa-clipboard-list me-3"></i>Transaksi</a>
            <a class="nav-link" href="modules/laporan/index.php"><i class="fas fa-file-pdf me-3"></i>Laporan</a>
        <?php endif; ?>

        <?php if ($isAdmin): ?>
            <a class="nav-link" href="modules/log/index.php"><i class="fas fa-clock-rotate-left me-3"></i>Log Aktivitas</a>
        <?php endif; ?>

        <?php if ($isPeminjam): ?>
            <a class="nav-link" href="modules/peminjaman/tambah.php"><i class="fas fa-search me-3"></i>Cari Alat</a>
            <a class="nav-link" href="modules/peminjaman/riwayat.php"><i class="fas fa-history me-3"></i>Riwayat</a>
        <?php endif; ?>

        <div class="mt-5 px-3">
            <a href="logout.php" class="btn btn-outline-danger w-100 rounded-pill border-0" onclick="return confirm('Keluar dari aplikasi?')">Logout</a>
        </div>
    </nav>
</div>

<div class="content">

    <div class="welcome-banner mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h2 class="fw-bold mb-1">Halo, <?= esc(explode(' ', trim($nama))[0]) ?>! 👋</h2>
            <p class="mb-0 opacity-75">
                <?php if ($isAdmin): ?>
                    Pantau transaksi, stok alat, dan aktivitas sistem dari dashboard admin.
                <?php elseif ($isPetugas): ?>
                    Pantau transaksi peminjaman dan bantu proses operasional harian.
                <?php else: ?>
                    Cek status peminjamanmu hari ini.
                <?php endif; ?>
            </p>
        </div>
        <div class="bg-white text-primary rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width:58px;height:58px;">
            <i class="fas fa-user"></i>
        </div>
    </div>

    <?php if ($isAdmin || $isPetugas): ?>
        <div class="row g-4 mb-4">
            <div class="col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="icon-box" style="background:#f0eeff;color:#8e7dff;">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="small-label">Total Alat</div>
                    <h3 class="big-number"><?= $count_alat ?></h3>
                </div>
            </div>

            <div class="col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="icon-box" style="background:#fff4db;color:#ff9f43;">
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                    <div class="small-label">Pending</div>
                    <h3 class="big-number"><?= $count_pending ?></h3>
                </div>
            </div>

            <div class="col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="icon-box" style="background:#dff5ff;color:#0c6ea8;">
                        <i class="fas fa-hand-holding"></i>
                    </div>
                    <div class="small-label">Dipinjam</div>
                    <h3 class="big-number"><?= $count_dipinjam ?></h3>
                </div>
            </div>

            <div class="col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="icon-box" style="background:#e3f9ee;color:#28c76f;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="small-label">Selesai</div>
                    <h3 class="big-number"><?= $count_kembali ?></h3>
                </div>
            </div>

            <div class="col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="icon-box" style="background:#ffe3e3;color:#ea5455;">
                        <i class="fas fa-ban"></i>
                    </div>
                    <div class="small-label">Ditolak</div>
                    <h3 class="big-number"><?= $count_ditolak ?></h3>
                </div>
            </div>

            <div class="col-md-4 col-xl-2">
                <div class="stat-card">
                    <div class="icon-box" style="background:#f3f4f6;color:#495057;">
                        <i class="fas fa-folder-open"></i>
                    </div>
                    <div class="small-label">Total Transaksi</div>
                    <h3 class="big-number"><?= $count_transaksi ?></h3>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <?php if ($isAdmin): ?>
                <div class="col-lg-4">
                    <div class="panel-card h-100">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <div class="section-title">Ringkasan Admin</div>
                                <div class="section-subtitle">Akses khusus admin</div>
                            </div>
                            <div class="text-primary fs-4">
                                <i class="fas fa-user-shield"></i>
                            </div>
                        </div>

                        <div class="list-item mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold">Total User</div>
                                    <small class="text-muted">Semua akun dalam sistem</small>
                                </div>
                                <span class="fs-4 fw-bold"><?= $count_users ?></span>
                            </div>
                        </div>

                        <a href="modules/log/index.php" class="quick-link">
                            <div class="list-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-semibold">Buka Log Aktivitas</div>
                                        <small class="text-muted">Lihat catatan aktivitas sistem</small>
                                    </div>
                                    <i class="fas fa-arrow-right text-primary"></i>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <div class="<?= $isAdmin ? 'col-lg-8' : 'col-lg-12' ?>">
                <div class="panel-card h-100">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <div class="section-title">Stok Menipis</div>
                            <div class="section-subtitle">Alat dengan stok 3 atau kurang</div>
                        </div>
                        <div class="text-warning fs-4">
                            <i class="fas fa-triangle-exclamation"></i>
                        </div>
                    </div>

                    <?php if ($stok_menipis && mysqli_num_rows($stok_menipis) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-clean align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Nama Alat</th>
                                        <th>Merk</th>
                                        <th>Stok</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($s = mysqli_fetch_assoc($stok_menipis)): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= esc($s['nama_alat']) ?></td>
                                            <td><?= esc($s['merk']) ?></td>
                                            <td>
                                                <span class="badge-soft <?= ((int)$s['stok'] <= 1) ? 'badge-ditolak' : 'badge-pending' ?>">
                                                    <?= (int)$s['stok'] ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-muted">Belum ada alat dengan stok menipis.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($isAdmin): ?>
            <div class="panel-card mb-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <div class="section-title">Log Aktivitas Terbaru</div>
                        <div class="section-subtitle">Hanya terlihat oleh admin</div>
                    </div>
                    <a href="modules/log/index.php" class="btn btn-sm btn-primary rounded-pill px-3">
                        Lihat Semua Log
                    </a>
                </div>

                <?php if ($recent_logs && mysqli_num_rows($recent_logs) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-clean align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>User</th>
                                    <th>Aktivitas</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($log = mysqli_fetch_assoc($recent_logs)): ?>
                                    <tr>
                                        <td class="text-nowrap"><?= esc($log['waktu']) ?></td>
                                        <td>
                                            <div class="fw-semibold">
                                                <?= esc($log['nama_lengkap'] ?: ($log['username'] ?: 'System')) ?>
                                            </div>
                                            <small class="text-muted">
                                                <?= !empty($log['username']) ? '@' . esc($log['username']) : 'system' ?>
                                            </small>
                                        </td>
                                        <td><?= esc($log['aktivitas']) ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-muted">Belum ada data log aktivitas.</div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    <?php endif; ?>

    <?php if ($isPeminjam): ?>

        <?php if ($deadline_item): ?>
            <div class="deadline-box mb-4">
                <div class="d-flex align-items-start">
                    <div class="me-3 text-danger fs-3">
                        <i class="fas fa-exclamation-circle"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold text-danger mb-1">Peringatan Pengembalian</h6>
                        <p class="mb-0 small text-muted">
                            Kamu meminjam <strong><?= esc($deadline_item['nama_alat']) ?></strong>.
                            Batas waktu:
                            <strong><?= date('d M Y', strtotime($deadline_item['tgl_kembali'])) ?></strong>.
                            <br>
                            <?php
                            if ((int)$deadline_item['sisa_hari'] < 0) {
                                echo "<span class='badge bg-danger mt-2'>Terlambat " . abs((int)$deadline_item['sisa_hari']) . " hari. Segera kembalikan.</span>";
                            } elseif ((int)$deadline_item['sisa_hari'] === 0) {
                                echo "<span class='badge bg-warning text-dark mt-2'>Hari ini batas terakhir.</span>";
                            } else {
                                echo "<span class='text-primary fw-bold'>Sisa waktu: " . (int)$deadline_item['sisa_hari'] . " hari lagi.</span>";
                            }
                            ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="stat-card border-start border-4 border-warning">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted small mb-1">Menunggu Persetujuan</p>
                            <h3 class="fw-bold mb-0"><?= $my_pending ?></h3>
                        </div>
                        <i class="fas fa-clock text-warning fs-3 opacity-25"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card border-start border-4 border-primary">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted small mb-1">Sedang Dipinjam</p>
                            <h3 class="fw-bold mb-0"><?= $my_active ?></h3>
                        </div>
                        <i class="fas fa-dolly text-primary fs-3 opacity-25"></i>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card border-start border-4 border-success">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <p class="text-muted small mb-1">Riwayat Selesai</p>
                            <h3 class="fw-bold mb-0"><?= $my_history ?></h3>
                        </div>
                        <i class="fas fa-check-circle text-success fs-3 opacity-25"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel-card text-center">
            <img src="https://cdn-icons-png.flaticon.com/512/2921/2921226.png" width="80" class="mb-3 opacity-75" alt="icon">
            <h5 class="fw-bold">Butuh Alat Praktikum?</h5>
            <p class="text-muted small">Cari alat yang tersedia dan ajukan peminjaman sekarang.</p>
            <a href="modules/peminjaman/tambah.php" class="btn btn-primary px-5 rounded-pill shadow-sm">
                Buka Katalog Alat
            </a>
        </div>

    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>