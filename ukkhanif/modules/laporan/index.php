<?php
session_start();
require '../../config/database.php';

if (!isset($_SESSION['id_user'], $_SESSION['role'])) {
    header("Location: ../../login.php");
    exit;
}

if ($_SESSION['role'] === 'peminjam') {
    header("Location: ../../index.php");
    exit;
}

function esc($str)
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function formatTanggalIndo($tanggal)
{
    if (empty($tanggal) || $tanggal === '0000-00-00') {
        return '-';
    }

    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    $ts = strtotime($tanggal);
    if (!$ts) {
        return $tanggal;
    }

    return date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

$tgl_awal  = $_GET['tgl_awal'] ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-d');
$peminjam  = trim($_GET['peminjam'] ?? '');
$alat      = trim($_GET['alat'] ?? '');
$status    = trim($_GET['status'] ?? '');

$where = " WHERE 1=1 ";

if (!empty($tgl_awal) && !empty($tgl_akhir)) {
    $where .= " AND p.tgl_pinjam BETWEEN '$tgl_awal' AND '$tgl_akhir' ";
}

if ($peminjam !== '') {
    $peminjam_safe = mysqli_real_escape_string($conn, $peminjam);
    $where .= " AND u.nama_lengkap LIKE '%$peminjam_safe%' ";
}

if ($alat !== '') {
    $alat_safe = mysqli_real_escape_string($conn, $alat);
    $where .= " AND a.nama_alat LIKE '%$alat_safe%' ";
}

if ($status !== '' && in_array($status, ['pending', 'dipinjam', 'menunggu_konfirmasi', 'kembali', 'ditolak'], true)) {
    $status_safe = mysqli_real_escape_string($conn, $status);
    $where .= " AND p.status = '$status_safe' ";
}

$query = "
    SELECT 
        p.*,
        a.nama_alat,
        a.merk,
        a.harga_per_hari,
        u.nama_lengkap,
        u.username
    FROM peminjaman p
    LEFT JOIN alat a ON p.id_alat = a.id_alat
    LEFT JOIN users u ON p.id_user = u.id_user
    $where
    ORDER BY p.tgl_pinjam DESC, p.id_pinjam DESC
";

$result = mysqli_query($conn, $query);

$dataLaporan = [];
$grand_total = 0;
$total_transaksi = 0;
$total_selesai = 0;
$total_aktif = 0;
$total_ditolak = 0;
$total_denda = 0;

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $row['total_bayar'] = (float)$row['biaya_sewa'] + (float)$row['denda'];
        $grand_total += $row['total_bayar'];
        $total_denda += (float)$row['denda'];
        $total_transaksi++;

        if ($row['status'] === 'kembali') {
            $total_selesai++;
        } elseif (in_array($row['status'], ['pending', 'dipinjam', 'menunggu_konfirmasi'], true)) {
            $total_aktif++;
        } elseif ($row['status'] === 'ditolak') {
            $total_ditolak++;
        }

        $dataLaporan[] = $row;
    }
}

$namaPetugas = $_SESSION['nama'] ?? 'Administrator';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Peminjaman - SIPA</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root{
            --bg:#f8f7ff;
            --primary:#8e7dff;
            --primary-dark:#6c5ce7;
            --soft:#eee9ff;
            --text:#2d3436;
            --muted:#6c757d;
            --border:#ececf3;
        }

        body{
            font-family:'Inter',sans-serif;
            background:linear-gradient(180deg,#f8f7ff 0%,#f4f7fb 100%);
            color:var(--text);
        }

        .page-header{
            background:linear-gradient(135deg,var(--primary),var(--primary-dark));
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

        .filter-card{
            padding:24px;
        }

        .summary-card{
            padding:22px;
            height:100%;
        }

        .summary-icon{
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
            color:var(--muted);
            font-size:13px;
            font-weight:600;
            margin-bottom:4px;
        }

        .big-number{
            font-size:28px;
            font-weight:800;
            margin:0;
        }

        .form-control, .form-select{
            border-radius:14px;
            border:1px solid #e9ecef;
            padding:12px 14px;
        }

        .form-control:focus, .form-select:focus{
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

        .btn-soft{
            background:#fff;
            border:1px solid #ececf3;
            border-radius:14px;
            font-weight:600;
            padding:12px 18px;
        }

        .report-card{
            padding:24px;
        }

        .table-report thead th{
            background:#faf9ff;
            color:#6c757d;
            font-size:12px;
            text-transform:uppercase;
            letter-spacing:.05em;
            border-bottom:none;
            white-space:nowrap;
        }

        .table-report td,
        .table-report th{
            vertical-align:middle;
            border-color:#f1f3f5;
        }

        .badge-status{
            display:inline-block;
            padding:7px 12px;
            border-radius:999px;
            font-size:12px;
            font-weight:700;
            text-transform:capitalize;
        }

        .pending{ background:#fff4db; color:#b7791f; }
        .dipinjam{ background:#dff5ff; color:#0c6ea8; }
        .menunggu_konfirmasi{ background:#ede7ff; color:#6c5ce7; }
        .kembali{ background:#e3f9ee; color:#218c5b; }
        .ditolak{ background:#ffe3e3; color:#c92a2a; }

        .report-meta{
            display:grid;
            grid-template-columns:repeat(2,minmax(0,1fr));
            gap:12px;
        }

        .meta-box{
            border:1px solid var(--border);
            border-radius:14px;
            padding:14px 16px;
            background:#fcfcff;
        }

        .print-area{
            display:none;
        }

        @media print{
            @page{
                size:A4 portrait;
                margin:12mm;
            }

            body{
                background:#fff !important;
                font-family: Arial, sans-serif;
                color:#000 !important;
                font-size:12px;
            }

            .no-print{
                display:none !important;
            }

            .print-area{
                display:block;
            }

            .screen-only{
                display:none !important;
            }

            .report-print-wrapper{
                display:block;
            }

            .report-print-header{
                text-align:center;
                border-bottom:3px solid #000;
                padding-bottom:10px;
                margin-bottom:14px;
            }

            .report-print-header h2,
            .report-print-header h4,
            .report-print-header p{
                margin:0;
                color:#000 !important;
            }

            .report-print-header h2{
                font-size:18px;
                font-weight:700;
                text-transform:uppercase;
                margin-bottom:4px;
            }

            .report-print-header h4{
                font-size:16px;
                font-weight:700;
                margin-bottom:2px;
            }

            .report-print-header p{
                font-size:12px;
                line-height:1.4;
            }

            .report-print-title{
                text-align:center;
                margin-bottom:12px;
            }

            .report-print-title h3{
                font-size:15px;
                margin:0 0 4px 0;
                text-transform:uppercase;
            }

            .report-print-title p{
                margin:0;
                font-size:12px;
            }

            .print-summary{
                width:100%;
                border-collapse:collapse;
                margin-bottom:12px;
            }

            .print-summary td{
                border:1px solid #000;
                padding:6px 8px;
                font-size:11px;
            }

            .print-table{
                width:100%;
                border-collapse:collapse;
                table-layout:fixed;
            }

            .print-table th,
            .print-table td{
                border:1px solid #000;
                padding:6px 5px;
                font-size:10px;
                vertical-align:top;
                word-wrap:break-word;
            }

            .print-table th{
                background:#efefef !important;
                color:#000 !important;
                text-align:center;
                font-weight:700;
            }

            .text-end{
                text-align:right !important;
            }

            .text-center{
                text-align:center !important;
            }

            .tfoot-strong{
                font-weight:700;
                background:#efefef;
            }

            .print-signature{
                width:100%;
                margin-top:32px;
            }

            .print-signature .right-box{
                width:260px;
                margin-left:auto;
                text-align:center;
                font-size:12px;
            }

            .print-signature .ttd-space{
                height:70px;
            }
        }
    </style>
</head>
<body class="py-4">

<div class="container">

    <div class="page-header mb-4 no-print">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h2 class="fw-bold mb-1">Laporan Peminjaman</h2>
                <p class="mb-0 opacity-75">Tampilan laporan yang lebih rapi untuk monitoring dan cetak resmi.</p>
            </div>
            <div class="d-flex gap-2">
                <button type="button" onclick="window.print()" class="btn btn-light text-primary fw-semibold rounded-pill px-4">
                    <i class="fas fa-print me-2"></i>Cetak Laporan
                </button>
                <a href="../../index.php" class="btn btn-outline-light rounded-pill px-4">
                    <i class="fas fa-arrow-left me-2"></i>Dashboard
                </a>
            </div>
        </div>
    </div>

    <div class="card-soft filter-card mb-4 no-print">
        <div class="mb-3">
            <h5 class="fw-bold mb-1">Filter Laporan</h5>
            <p class="text-muted small mb-0">Atur periode dan kata kunci sebelum dicetak.</p>
        </div>

        <form method="GET" class="row g-3">
            <div class="col-md-2">
                <label class="form-label fw-semibold">Tanggal Awal</label>
                <input type="date" name="tgl_awal" class="form-control" value="<?= esc($tgl_awal) ?>" required>
            </div>

            <div class="col-md-2">
                <label class="form-label fw-semibold">Tanggal Akhir</label>
                <input type="date" name="tgl_akhir" class="form-control" value="<?= esc($tgl_akhir) ?>" required>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">Nama Peminjam</label>
                <input type="text" name="peminjam" class="form-control" placeholder="Semua peminjam" value="<?= esc($peminjam) ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label fw-semibold">Nama Alat</label>
                <input type="text" name="alat" class="form-control" placeholder="Semua alat" value="<?= esc($alat) ?>">
            </div>

            <div class="col-md-2">
                <label class="form-label fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua Status</option>
                    <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="dipinjam" <?= $status === 'dipinjam' ? 'selected' : '' ?>>Dipinjam</option>
                    <option value="menunggu_konfirmasi" <?= $status === 'menunggu_konfirmasi' ? 'selected' : '' ?>>Menunggu Konfirmasi</option>
                    <option value="kembali" <?= $status === 'kembali' ? 'selected' : '' ?>>Dikembalikan</option>
                    <option value="ditolak" <?= $status === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                </select>
            </div>

            <div class="col-12 d-flex gap-2 mt-2">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter me-2"></i>Terapkan Filter
                </button>
                <a href="index.php" class="btn btn-soft">
                    Reset
                </a>
                <button type="button" onclick="window.print()" class="btn btn-dark rounded-4 px-4">
                    <i class="fas fa-print me-2"></i>Cetak
                </button>
            </div>
        </form>
    </div>

    <div class="row g-4 mb-4 no-print">
        <div class="col-md-3">
            <div class="card-soft summary-card">
                <div class="summary-icon" style="background:#f0eeff;color:#8e7dff;">
                    <i class="fas fa-folder-open"></i>
                </div>
                <div class="small-label">Total Transaksi</div>
                <h3 class="big-number"><?= $total_transaksi ?></h3>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card-soft summary-card">
                <div class="summary-icon" style="background:#e3f9ee;color:#28c76f;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="small-label">Selesai</div>
                <h3 class="big-number"><?= $total_selesai ?></h3>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card-soft summary-card">
                <div class="summary-icon" style="background:#fff4db;color:#ff9f43;">
                    <i class="fas fa-hourglass-half"></i>
                </div>
                <div class="small-label">Masih Berjalan</div>
                <h3 class="big-number"><?= $total_aktif ?></h3>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card-soft summary-card">
                <div class="summary-icon" style="background:#ffe9ef;color:#ea5455;">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="small-label">Total Pendapatan</div>
                <h3 class="big-number" style="font-size:22px;">Rp <?= number_format($grand_total, 0, ',', '.') ?></h3>
            </div>
        </div>
    </div>

    <div class="card-soft report-card screen-only">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
            <div>
                <h5 class="fw-bold mb-1">Preview Laporan</h5>
                <p class="text-muted small mb-0">Data berikut akan digunakan saat dicetak.</p>
            </div>
            <div class="report-meta">
                <div class="meta-box">
                    <div class="small-label">Periode</div>
                    <div class="fw-semibold"><?= formatTanggalIndo($tgl_awal) ?> s/d <?= formatTanggalIndo($tgl_akhir) ?></div>
                </div>
                <div class="meta-box">
                    <div class="small-label">Dicetak Oleh</div>
                    <div class="fw-semibold"><?= esc($namaPetugas) ?></div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-report align-middle mb-0">
                <thead>
                    <tr>
                        <th width="60">No</th>
                        <th>Peminjam</th>
                        <th>Alat</th>
                        <th>Tgl Pinjam</th>
                        <th>Target Kembali</th>
                        <th>Aktual Kembali</th>
                        <th>Status</th>
                        <th class="text-end">Biaya</th>
                        <th class="text-end">Denda</th>
                        <th class="text-end">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($dataLaporan)) : ?>
                        <?php $no = 1; foreach ($dataLaporan as $row) : ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td>
                                    <div class="fw-semibold"><?= esc($row['nama_lengkap']) ?></div>
                                    <small class="text-muted">@<?= esc($row['username']) ?></small>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= esc($row['nama_alat']) ?></div>
                                    <small class="text-muted"><?= esc($row['merk']) ?></small>
                                </td>
                                <td><?= esc(formatTanggalIndo($row['tgl_pinjam'])) ?></td>
                                <td><?= esc(formatTanggalIndo($row['tgl_kembali'])) ?></td>
                                <td><?= esc(formatTanggalIndo($row['tgl_pengembalian_aktual'])) ?></td>
                                <td>
                                    <span class="badge-status <?= esc($row['status']) ?>">
                                        <?= esc(str_replace('_', ' ', $row['status'])) ?>
                                    </span>
                                </td>
                                <td class="text-end">Rp <?= number_format((float)$row['biaya_sewa'], 0, ',', '.') ?></td>
                                <td class="text-end">Rp <?= number_format((float)$row['denda'], 0, ',', '.') ?></td>
                                <td class="text-end fw-bold">Rp <?= number_format((float)$row['total_bayar'], 0, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">
                                Tidak ada data transaksi pada filter yang dipilih.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td colspan="9" class="text-end">Grand Total</td>
                        <td class="text-end">Rp <?= number_format($grand_total, 0, ',', '.') ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="print-area">
        <div class="report-print-wrapper">
            <div class="report-print-header">
                <h2>Laporan Peminjaman Alat</h2>
                <h4>SMK SYAFA'ATUL UMMAH</h4>
                <p>Dokumen laporan transaksi peminjaman alat</p>
            </div>

            <div class="report-print-title">
                <h3>Laporan Transaksi Peminjaman</h3>
                <p>Periode: <?= formatTanggalIndo($tgl_awal) ?> s/d <?= formatTanggalIndo($tgl_akhir) ?></p>
            </div>

            <table class="print-summary">
                <tr>
                    <td width="25%"><strong>Total Transaksi</strong></td>
                    <td width="25%"><?= $total_transaksi ?></td>
                    <td width="25%"><strong>Total Selesai</strong></td>
                    <td width="25%"><?= $total_selesai ?></td>
                </tr>
                <tr>
                    <td><strong>Masih Berjalan</strong></td>
                    <td><?= $total_aktif ?></td>
                    <td><strong>Total Ditolak</strong></td>
                    <td><?= $total_ditolak ?></td>
                </tr>
                <tr>
                    <td><strong>Total Denda</strong></td>
                    <td>Rp <?= number_format($total_denda, 0, ',', '.') ?></td>
                    <td><strong>Total Pendapatan</strong></td>
                    <td>Rp <?= number_format($grand_total, 0, ',', '.') ?></td>
                </tr>
            </table>

            <table class="print-table">
                <thead>
                    <tr>
                        <th style="width:4%;">No</th>
                        <th style="width:15%;">Peminjam</th>
                        <th style="width:15%;">Alat</th>
                        <th style="width:10%;">Tgl Pinjam</th>
                        <th style="width:10%;">Target Kembali</th>
                        <th style="width:10%;">Aktual Kembali</th>
                        <th style="width:12%;">Status</th>
                        <th style="width:8%;">Biaya</th>
                        <th style="width:8%;">Denda</th>
                        <th style="width:8%;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($dataLaporan)) : ?>
                        <?php $no = 1; foreach ($dataLaporan as $row) : ?>
                            <tr>
                                <td class="text-center"><?= $no++ ?></td>
                                <td>
                                    <?= esc($row['nama_lengkap']) ?><br>
                                    <small>@<?= esc($row['username']) ?></small>
                                </td>
                                <td>
                                    <?= esc($row['nama_alat']) ?><br>
                                    <small><?= esc($row['merk']) ?></small>
                                </td>
                                <td class="text-center"><?= esc(date('d/m/Y', strtotime($row['tgl_pinjam']))) ?></td>
                                <td class="text-center"><?= esc(date('d/m/Y', strtotime($row['tgl_kembali']))) ?></td>
                                <td class="text-center">
                                    <?= !empty($row['tgl_pengembalian_aktual']) ? esc(date('d/m/Y', strtotime($row['tgl_pengembalian_aktual']))) : '-' ?>
                                </td>
                                <td class="text-center"><?= esc(ucwords(str_replace('_', ' ', $row['status']))) ?></td>
                                <td class="text-end"><?= number_format((float)$row['biaya_sewa'], 0, ',', '.') ?></td>
                                <td class="text-end"><?= number_format((float)$row['denda'], 0, ',', '.') ?></td>
                                <td class="text-end"><?= number_format((float)$row['total_bayar'], 0, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="10" class="text-center">Tidak ada data transaksi pada periode ini.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="tfoot-strong">
                        <td colspan="9" class="text-end">Grand Total</td>
                        <td class="text-end"><?= number_format($grand_total, 0, ',', '.') ?></td>
                    </tr>
                </tfoot>
            </table>

            <div class="print-signature">
                <div class="right-box">
                    <p>Ketanggungan, <?= formatTanggalIndo(date('Y-m-d')) ?></p>
                    <p>Mengetahui,<br>Petugas / Admin</p>
                    <div class="ttd-space"></div>
                    <p><strong><u><?= esc($namaPetugas) ?></u></strong></p>
                    <p>SIPA - Sistem Informasi Peminjaman Alat</p>
                </div>
            </div>
        </div>
    </div>

</div>
</body>
</html>