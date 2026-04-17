<?php
session_start();
require '../../config/database.php';

if (!isset($_SESSION['id_user'], $_SESSION['role'])) {
    header("Location: ../../login.php");
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    header("Location: ../../index.php");
    exit;
}

$idLogin = (int) $_SESSION['id_user'];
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

function formatTanggalJam($datetime)
{
    if (empty($datetime)) {
        return '-';
    }

    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }

    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'
    ];

    $hari = date('d', $ts);
    $bln  = $bulan[(int) date('n', $ts)];
    $thn  = date('Y', $ts);
    $jam  = date('H:i:s', $ts);

    return $hari . ' ' . $bln . ' ' . $thn . ' • ' . $jam;
}

/**
 * =========================
 * CREATE LOG
 * =========================
 */
if (isset($_POST['tambah_log'])) {
    $id_user_log = isset($_POST['id_user']) && $_POST['id_user'] !== '' ? (int) $_POST['id_user'] : 'NULL';
    $aktivitas   = trim($_POST['aktivitas'] ?? '');
    $waktu       = trim($_POST['waktu'] ?? '');

    if ($aktivitas === '') {
        setMessage($message, $messageType, 'Aktivitas wajib diisi.', 'danger');
    } else {
        if ($waktu === '') {
            $waktu = date('Y-m-d H:i:s');
        }

        $aktivitasEsc = mysqli_real_escape_string($conn, $aktivitas);

        $sql = "INSERT INTO log_aktivitas (id_user, aktivitas, waktu) VALUES (" .
            ($id_user_log === 'NULL' ? "NULL" : "'" . (int)$id_user_log . "'") .
            ", '$aktivitasEsc', '$waktu')";

        if (mysqli_query($conn, $sql)) {
            @mysqli_query(
                $conn,
                "INSERT INTO log_aktivitas (id_user, aktivitas) VALUES ('$idLogin', 'Admin menambahkan log aktivitas manual')"
            );
            setMessage($message, $messageType, 'Log aktivitas berhasil ditambahkan.', 'success');
        } else {
            setMessage($message, $messageType, 'Gagal menambahkan log aktivitas: ' . mysqli_error($conn), 'danger');
        }
    }
}

/**
 * =========================
 * UPDATE LOG
 * =========================
 */
if (isset($_POST['update_log'])) {
    $id_log      = (int) ($_POST['id_log'] ?? 0);
    $id_user_log = isset($_POST['id_user']) && $_POST['id_user'] !== '' ? (int) $_POST['id_user'] : 'NULL';
    $aktivitas   = trim($_POST['aktivitas'] ?? '');
    $waktu       = trim($_POST['waktu'] ?? '');

    if ($id_log <= 0) {
        setMessage($message, $messageType, 'ID log tidak valid.', 'danger');
    } elseif ($aktivitas === '' || $waktu === '') {
        setMessage($message, $messageType, 'Aktivitas dan waktu wajib diisi.', 'danger');
    } else {
        $aktivitasEsc = mysqli_real_escape_string($conn, $aktivitas);

        $sql = "UPDATE log_aktivitas 
                SET id_user = " . ($id_user_log === 'NULL' ? "NULL" : "'" . (int)$id_user_log . "'") . ",
                    aktivitas = '$aktivitasEsc',
                    waktu = '$waktu'
                WHERE id_log = '$id_log'";

        if (mysqli_query($conn, $sql)) {
            @mysqli_query(
                $conn,
                "INSERT INTO log_aktivitas (id_user, aktivitas) VALUES ('$idLogin', 'Admin mengedit log aktivitas #$id_log')"
            );
            setMessage($message, $messageType, 'Log aktivitas berhasil diperbarui.', 'success');
        } else {
            setMessage($message, $messageType, 'Gagal memperbarui log aktivitas: ' . mysqli_error($conn), 'danger');
        }
    }
}

/**
 * =========================
 * DELETE LOG
 * =========================
 */
if (isset($_GET['hapus'])) {
    $id_log = (int) $_GET['hapus'];

    if ($id_log > 0) {
        if (mysqli_query($conn, "DELETE FROM log_aktivitas WHERE id_log = '$id_log'")) {
            @mysqli_query(
                $conn,
                "INSERT INTO log_aktivitas (id_user, aktivitas) VALUES ('$idLogin', 'Admin menghapus log aktivitas #$id_log')"
            );
            setMessage($message, $messageType, 'Log aktivitas berhasil dihapus.', 'warning');
        } else {
            setMessage($message, $messageType, 'Gagal menghapus log aktivitas.', 'danger');
        }
    }
}

/**
 * =========================
 * FILTER & DATA
 * =========================
 */
$where = " WHERE 1=1 ";

if (!empty($_GET['q'])) {
    $q = mysqli_real_escape_string($conn, trim($_GET['q']));
    $where .= " AND (
        l.aktivitas LIKE '%$q%' OR
        u.username LIKE '%$q%' OR
        u.nama_lengkap LIKE '%$q%'
    ) ";
}

if (isset($_GET['user']) && $_GET['user'] !== '') {
    $filterUser = (int) $_GET['user'];
    $where .= " AND l.id_user = '$filterUser' ";
}

$queryLogs = "
    SELECT 
        l.*,
        u.username,
        u.nama_lengkap,
        u.role
    FROM log_aktivitas l
    LEFT JOIN users u ON l.id_user = u.id_user
    $where
    ORDER BY l.waktu DESC, l.id_log DESC
    LIMIT 300
";
$resultLogs = mysqli_query($conn, $queryLogs);

$queryUsers = mysqli_query($conn, "SELECT id_user, username, nama_lengkap, role FROM users ORDER BY nama_lengkap ASC");

$totalLog        = 0;
$totalHariIni    = 0;
$totalAdminLog   = 0;
$totalSystemLog  = 0;

$qTotal = mysqli_query($conn, "SELECT COUNT(*) AS total FROM log_aktivitas");
if ($qTotal && $r = mysqli_fetch_assoc($qTotal)) {
    $totalLog = (int) $r['total'];
}

$qHariIni = mysqli_query($conn, "SELECT COUNT(*) AS total FROM log_aktivitas WHERE DATE(waktu) = CURDATE()");
if ($qHariIni && $r = mysqli_fetch_assoc($qHariIni)) {
    $totalHariIni = (int) $r['total'];
}

$qAdminLog = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM log_aktivitas l
    LEFT JOIN users u ON l.id_user = u.id_user
    WHERE u.role = 'admin'
");
if ($qAdminLog && $r = mysqli_fetch_assoc($qAdminLog)) {
    $totalAdminLog = (int) $r['total'];
}

$qSystemLog = mysqli_query($conn, "SELECT COUNT(*) AS total FROM log_aktivitas WHERE id_user IS NULL");
if ($qSystemLog && $r = mysqli_fetch_assoc($qSystemLog)) {
    $totalSystemLog = (int) $r['total'];
}

$usersForModal = [];
$qUsersModal = mysqli_query($conn, "SELECT id_user, username, nama_lengkap, role FROM users ORDER BY nama_lengkap ASC");
if ($qUsersModal) {
    while ($u = mysqli_fetch_assoc($qUsersModal)) {
        $usersForModal[] = $u;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Aktivitas - SIPA</title>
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
            background:linear-gradient(180deg,#f8f7ff 0%,#f4f7fb 100%);
            color:var(--text);
        }

        .page-header{
            background:linear-gradient(135deg, var(--primary), var(--primary-dark));
            color:#fff;
            border-radius:26px;
            padding:28px;
            box-shadow:0 14px 30px rgba(108,92,231,.18);
        }

        .card-soft{
            background:#fff;
            border:none;
            border-radius:22px;
            box-shadow:0 8px 24px rgba(142,125,255,.06);
        }

        .stat-card{
            padding:22px;
            height:100%;
        }

        .icon-circle{
            width:52px;
            height:52px;
            border-radius:16px;
            display:flex;
            align-items:center;
            justify-content:center;
            font-size:20px;
            margin-bottom:15px;
        }

        .small-label{
            font-size:13px;
            color:var(--muted);
            font-weight:600;
            margin-bottom:4px;
        }

        .big-number{
            font-size:28px;
            font-weight:800;
            margin:0;
        }

        .form-control,
        .form-select{
            border-radius:14px;
            border:1px solid #e9ecef;
            padding:12px 14px;
        }

        .form-control:focus,
        .form-select:focus{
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

        .btn-primary:hover{
            background:var(--primary-dark);
        }

        .btn-light-custom{
            background:#fff;
            border:1px solid #eee;
            border-radius:14px;
            font-weight:600;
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

        .user-badge{
            display:inline-flex;
            align-items:center;
            gap:8px;
            background:#f7f4ff;
            color:var(--primary-dark);
            padding:7px 12px;
            border-radius:999px;
            font-size:12px;
            font-weight:700;
        }

        .role-badge{
            display:inline-block;
            padding:5px 10px;
            border-radius:999px;
            font-size:11px;
            font-weight:700;
        }

        .role-admin{ background:#e9e5ff; color:#6c5ce7; }
        .role-petugas{ background:#dff5ff; color:#0c6ea8; }
        .role-peminjam{ background:#e3f9ee; color:#218c5b; }
        .role-system{ background:#f1f3f5; color:#495057; }

        .activity-box{
            background:#fcfcff;
            border:1px solid #f0f0fa;
            border-radius:14px;
            padding:10px 14px;
        }

        .action-btn{
            border-radius:12px;
            font-size:13px;
            font-weight:600;
            padding:8px 12px;
        }

        .modal-content{
            border:none;
            border-radius:24px;
        }

        .modal-header,
        .modal-footer{
            border-color:#f1f3f5;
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
    </style>
</head>
<body class="py-4">
<div class="container">

    <div class="page-header mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h2 class="fw-bold mb-1">Log Aktivitas Sistem</h2>
                <p class="mb-0 opacity-75">
                    Halaman khusus admin untuk memantau, menambah, mengubah, dan menghapus catatan aktivitas sistem.
                </p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-light text-primary fw-semibold rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#modalTambahLog">
                    <i class="fas fa-plus-circle me-2"></i>Tambah Log
                </button>
                <a href="../../index.php" class="btn btn-outline-light rounded-pill px-4">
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

    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card-soft stat-card">
                <div class="icon-circle" style="background:#f0eeff;color:#8e7dff;">
                    <i class="fas fa-clock-rotate-left"></i>
                </div>
                <div class="small-label">Total Log</div>
                <h3 class="big-number"><?= $totalLog ?></h3>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card-soft stat-card">
                <div class="icon-circle" style="background:#fff4db;color:#ff9f43;">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="small-label">Log Hari Ini</div>
                <h3 class="big-number"><?= $totalHariIni ?></h3>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card-soft stat-card">
                <div class="icon-circle" style="background:#e9e5ff;color:#6c5ce7;">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="small-label">Log Admin</div>
                <h3 class="big-number"><?= $totalAdminLog ?></h3>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card-soft stat-card">
                <div class="icon-circle" style="background:#f1f3f5;color:#495057;">
                    <i class="fas fa-microchip"></i>
                </div>
                <div class="small-label">Log Sistem</div>
                <h3 class="big-number"><?= $totalSystemLog ?></h3>
            </div>
        </div>
    </div>

    <div class="card-soft p-4 mb-4">
        <div class="mb-3">
            <div class="section-title">Filter Data Log</div>
            <div class="section-subtitle">Cari berdasarkan aktivitas atau nama user.</div>
        </div>

        <form method="GET" class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Pencarian</label>
                <input type="text" name="q" class="form-control" placeholder="Cari aktivitas, username, atau nama user..." value="<?= esc($_GET['q'] ?? '') ?>">
            </div>

            <div class="col-md-4">
                <label class="form-label fw-semibold">Filter User</label>
                <select name="user" class="form-select">
                    <option value="">Semua User</option>
                    <?php if ($queryUsers): ?>
                        <?php while ($u = mysqli_fetch_assoc($queryUsers)): ?>
                            <option value="<?= (int)$u['id_user'] ?>" <?= (isset($_GET['user']) && (int)$_GET['user'] === (int)$u['id_user']) ? 'selected' : '' ?>>
                                <?= esc($u['nama_lengkap']) ?> (<?= esc($u['username']) ?> - <?= esc($u['role']) ?>)
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div class="col-md-2 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary w-100">Filter</button>
            </div>
        </form>
    </div>

    <div class="card-soft p-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <div class="section-title">Daftar Log Aktivitas</div>
                <div class="section-subtitle">Menampilkan maksimal 300 data terbaru.</div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-clean align-middle mb-0">
                <thead>
                    <tr>
                        <th width="70">#</th>
                        <th>Waktu</th>
                        <th>User</th>
                        <th>Role</th>
                        <th>Aktivitas</th>
                        <th width="180">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($resultLogs && mysqli_num_rows($resultLogs) > 0): ?>
                        <?php $no = 1; while ($row = mysqli_fetch_assoc($resultLogs)): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td>
                                    <div class="fw-semibold"><?= esc(formatTanggalJam($row['waktu'])) ?></div>
                                    <small class="text-muted"><?= esc($row['waktu']) ?></small>
                                </td>
                                <td>
                                    <?php if (!empty($row['id_user'])): ?>
                                        <div class="user-badge">
                                            <i class="fas fa-user"></i>
                                            <?= esc($row['nama_lengkap'] ?: $row['username']) ?>
                                        </div>
                                        <div class="small text-muted mt-1">@<?= esc($row['username']) ?></div>
                                    <?php else: ?>
                                        <div class="user-badge" style="background:#f1f3f5;color:#495057;">
                                            <i class="fas fa-microchip"></i>
                                            System
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $roleClass = 'role-system';
                                    $roleText = 'system';

                                    if ($row['role'] === 'admin') {
                                        $roleClass = 'role-admin';
                                        $roleText = 'admin';
                                    } elseif ($row['role'] === 'petugas') {
                                        $roleClass = 'role-petugas';
                                        $roleText = 'petugas';
                                    } elseif ($row['role'] === 'peminjam') {
                                        $roleClass = 'role-peminjam';
                                        $roleText = 'peminjam';
                                    }
                                    ?>
                                    <span class="role-badge <?= $roleClass ?>"><?= esc($roleText) ?></span>
                                </td>
                                <td>
                                    <div class="activity-box">
                                        <?= esc($row['aktivitas']) ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-2">
                                        <button
                                            type="button"
                                            class="btn btn-primary action-btn"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEdit<?= (int)$row['id_log'] ?>">
                                            <i class="fas fa-pen-to-square me-1"></i>Edit
                                        </button>

                                        <a href="?hapus=<?= (int)$row['id_log'] ?>"
                                           class="btn btn-danger action-btn"
                                           onclick="return confirm('Yakin ingin menghapus log ini?')">
                                            <i class="fas fa-trash me-1"></i>Hapus
                                        </a>
                                    </div>
                                </td>
                            </tr>

                            <div class="modal fade" id="modalEdit<?= (int)$row['id_log'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg modal-dialog-centered">
                                    <div class="modal-content">
                                        <form method="POST">
                                            <div class="modal-header px-4 py-3">
                                                <h5 class="modal-title fw-bold">Edit Log Aktivitas #<?= (int)$row['id_log'] ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>

                                            <div class="modal-body p-4">
                                                <input type="hidden" name="id_log" value="<?= (int)$row['id_log'] ?>">

                                                <div class="row g-3">
                                                    <div class="col-md-6">
                                                        <label class="form-label fw-semibold">User</label>
                                                        <select name="id_user" class="form-select">
                                                            <option value="">System / Tanpa User</option>
                                                            <?php foreach ($usersForModal as $u): ?>
                                                                <option value="<?= (int)$u['id_user'] ?>" <?= ((int)$row['id_user'] === (int)$u['id_user']) ? 'selected' : '' ?>>
                                                                    <?= esc($u['nama_lengkap']) ?> (<?= esc($u['username']) ?> - <?= esc($u['role']) ?>)
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>

                                                    <div class="col-md-6">
                                                        <label class="form-label fw-semibold">Waktu</label>
                                                        <input
                                                            type="datetime-local"
                                                            name="waktu"
                                                            class="form-control"
                                                            value="<?= !empty($row['waktu']) ? date('Y-m-d\TH:i', strtotime($row['waktu'])) : '' ?>"
                                                            required>
                                                    </div>

                                                    <div class="col-12">
                                                        <label class="form-label fw-semibold">Aktivitas</label>
                                                        <textarea name="aktivitas" rows="4" class="form-control" required><?= esc($row['aktivitas']) ?></textarea>
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="modal-footer px-4 py-3">
                                                <button type="button" class="btn btn-light-custom px-4" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" name="update_log" class="btn btn-primary px-4">
                                                    <i class="fas fa-save me-2"></i>Simpan Perubahan
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="fas fa-clock-rotate-left fa-3x mb-3 opacity-25"></i><br>
                                Belum ada data log aktivitas.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTambahLog" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header px-4 py-3">
                    <h5 class="modal-title fw-bold">Tambah Log Aktivitas</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">User</label>
                            <select name="id_user" class="form-select">
                                <option value="">System / Tanpa User</option>
                                <?php foreach ($usersForModal as $u): ?>
                                    <option value="<?= (int)$u['id_user'] ?>">
                                        <?= esc($u['nama_lengkap']) ?> (<?= esc($u['username']) ?> - <?= esc($u['role']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Waktu</label>
                            <input
                                type="datetime-local"
                                name="waktu"
                                class="form-control"
                                value="<?= date('Y-m-d\TH:i') ?>">
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">Aktivitas</label>
                            <textarea name="aktivitas" rows="4" class="form-control" placeholder="Contoh: Admin memverifikasi data peminjaman..." required></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer px-4 py-3">
                    <button type="button" class="btn btn-light-custom px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah_log" class="btn btn-primary px-4">
                        <i class="fas fa-plus-circle me-2"></i>Simpan Log
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>