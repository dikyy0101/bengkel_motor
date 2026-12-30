<?php
session_start();
if (empty($_SESSION['admin_logged_in']) || empty($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'koneksi.php';

$current_role     = $_SESSION['admin_role'] ?? 'kasir';
$is_admin         = ($current_role === 'admin');
$allowed_statuses = ['Menunggu', 'Dikonfirmasi', 'Dikerjakan', 'Selesai', 'Dibatalkan'];
$allowed_payments = ['Belum Bayar', 'DP', 'Lunas'];
$allowed_methods  = ['', 'Cash', 'Transfer Bank', 'QRIS'];
$error_msg        = '';

if (isset($_GET['hapus'])) {
    if (!$is_admin) {
        http_response_code(403);
        $error_msg = 'Akses ditolak: hanya role admin yang dapat menghapus data booking.';
    } else {
        $id = (int) $_GET['hapus'];
        $stmt = mysqli_prepare($conn, "DELETE FROM booking WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        header("Location: admin.php?pesan=hapus");
        exit;
    }
}

if (isset($_POST['update_booking'])) {
    $id                = (int) $_POST['id'];
    $status            = in_array($_POST['status'], $allowed_statuses, true) ? $_POST['status'] : 'Menunggu';
    $status_pembayaran = in_array($_POST['status_pembayaran'], $allowed_payments, true) ? $_POST['status_pembayaran'] : 'Belum Bayar';
    $metode_raw        = trim($_POST['metode_pembayaran'] ?? '');
    $metode_pembayaran = in_array($metode_raw, $allowed_methods, true) ? ($metode_raw !== '' ? $metode_raw : null) : null;

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE booking SET status = ?, status_pembayaran = ?, metode_pembayaran = ? WHERE id = ?"
    );
    mysqli_stmt_bind_param($stmt, "sssi", $status, $status_pembayaran, $metode_pembayaran, $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $qs = $_POST['redirect_query'] ?? '';
    $sep = $qs !== '' ? '&' : '';
    header("Location: admin.php?pesan=update" . $sep . $qs);
    exit;
}

$summary = [
    'total'        => 0,
    'Menunggu'     => 0,
    'Dikonfirmasi' => 0,
    'Dikerjakan'   => 0,
    'Selesai'      => 0,
    'Dibatalkan'   => 0,
    'Belum Bayar'  => 0,
    'DP'           => 0,
    'Lunas'        => 0,
];

$rekap_sql = "SELECT
    COUNT(*) AS total,
    SUM(status = 'Menunggu') AS menunggu,
    SUM(status = 'Dikonfirmasi') AS dikonfirmasi,
    SUM(status = 'Dikerjakan') AS dikerjakan,
    SUM(status = 'Selesai') AS selesai,
    SUM(status = 'Dibatalkan') AS dibatalkan,
    SUM(status_pembayaran = 'Belum Bayar') AS belum_bayar,
    SUM(status_pembayaran = 'DP') AS dp,
    SUM(status_pembayaran = 'Lunas') AS lunas
FROM booking";
$rekap_res = mysqli_query($conn, $rekap_sql);
if ($rekap_res && ($r = mysqli_fetch_assoc($rekap_res))) {
    $summary['total']        = (int) ($r['total'] ?? 0);
    $summary['Menunggu']     = (int) ($r['menunggu'] ?? 0);
    $summary['Dikonfirmasi'] = (int) ($r['dikonfirmasi'] ?? 0);
    $summary['Dikerjakan']   = (int) ($r['dikerjakan'] ?? 0);
    $summary['Selesai']      = (int) ($r['selesai'] ?? 0);
    $summary['Dibatalkan']   = (int) ($r['dibatalkan'] ?? 0);
    $summary['Belum Bayar']  = (int) ($r['belum_bayar'] ?? 0);
    $summary['DP']           = (int) ($r['dp'] ?? 0);
    $summary['Lunas']        = (int) ($r['lunas'] ?? 0);
}

$filter_tanggal = trim($_GET['tanggal'] ?? '');
$filter_status  = trim($_GET['status'] ?? '');
$filter_bayar   = trim($_GET['status_pembayaran'] ?? '');

$where  = [];
$types  = '';
$params = [];

if ($filter_tanggal !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filter_tanggal)) {
    $where[]  = 'b.tanggal_booking = ?';
    $types   .= 's';
    $params[] = $filter_tanggal;
}

if ($filter_status !== '' && in_array($filter_status, $allowed_statuses, true)) {
    $where[]  = 'b.status = ?';
    $types   .= 's';
    $params[] = $filter_status;
}

if ($filter_bayar !== '' && in_array($filter_bayar, $allowed_payments, true)) {
    $where[]  = 'b.status_pembayaran = ?';
    $types   .= 's';
    $params[] = $filter_bayar;
}

$sql = "SELECT b.*, l.nama_layanan
        FROM booking b
        LEFT JOIN layanan l ON b.layanan_id = l.id";
if (!empty($where)) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY b.tanggal_booking DESC, b.jam_booking ASC";

$stmt_list = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt_list, $types, ...$params);
}
mysqli_stmt_execute($stmt_list);
$result = mysqli_stmt_get_result($stmt_list);

$active_query_params = array_filter([
    'tanggal'           => $filter_tanggal,
    'status'            => $filter_status,
    'status_pembayaran' => $filter_bayar,
], fn($v) => $v !== '');
$redirect_query = http_build_query($active_query_params);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Daftar Booking Garasi Pro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --bg-dark: #0e0f11;
            --bg-card: #181a1f;
            --accent: #ff5722;
            --text: #f5f5f7;
            --muted: #a1a6b3;
            --border: #2e323c;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', sans-serif; }
        body { background: var(--bg-dark); color: var(--text); padding: 30px 20px; }
        .container { max-width: 1280px; margin: 0 auto; }
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 12px; }
        h1 { font-size: 1.55rem; }
        h1 span { color: var(--accent); }
        .role-pill { font-size: 0.78rem; padding: 3px 10px; border-radius: 12px; background: #262a33; color: #fdba74; margin-left: 8px; vertical-align: middle; text-transform: uppercase; }
        .nav-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 6px; text-decoration: none; font-size: 0.88rem; font-weight: 600; cursor: pointer; border: none; color: #fff; }
        .btn-back { background: #2e323c; }
        .btn-filter { background: var(--accent); }
        .btn-save { background: #2563eb; padding: 6px 10px; font-size: 0.8rem; }
        .btn-del { background: #dc2626; padding: 6px 10px; font-size: 0.8rem; }
        .alert { background: rgba(37, 211, 102, 0.15); border: 1px solid #25d366; color: #86efac; padding: 10px 16px; border-radius: 8px; margin-bottom: 20px; }
        .alert-error { background: rgba(220, 38, 38, 0.16); border: 1px solid #dc2626; color: #fca5a5; padding: 10px 16px; border-radius: 8px; margin-bottom: 20px; }
        .summary-section { margin-bottom: 22px; display: flex; flex-direction: column; gap: 12px; }
        .summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; }
        .stat-card { background: var(--bg-card); border: 1px solid var(--border); border-radius: 10px; padding: 14px 16px; }
        .stat-label { font-size: 0.78rem; color: var(--muted); text-transform: uppercase; letter-spacing: 0.04em; margin-bottom: 6px; }
        .stat-value { font-size: 1.55rem; font-weight: 700; color: var(--text); }
        .stat-accent { border-left: 4px solid var(--accent); }
        .stat-wait { border-left: 4px solid #a1a1aa; }
        .stat-confirm { border-left: 4px solid #60a5fa; }
        .stat-work { border-left: 4px solid #fbbf24; }
        .stat-done { border-left: 4px solid #4ade80; }
        .stat-cancel { border-left: 4px solid #f87171; }
        .stat-unpaid { border-left: 4px solid #ef4444; }
        .stat-dp { border-left: 4px solid #f59e0b; }
        .stat-paid { border-left: 4px solid #22c55e; }
        .filter-bar {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 16px;
            margin-bottom: 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: flex-end;
        }
        .filter-group { display: flex; flex-direction: column; gap: 6px; min-width: 180px; flex: 1; }
        .filter-group label { font-size: 0.78rem; color: var(--muted); text-transform: uppercase; font-weight: 600; }
        .filter-group input, .filter-group select {
            background: var(--bg-dark);
            color: #fff;
            border: 1px solid var(--border);
            padding: 8px 10px;
            border-radius: 6px;
            font-size: 0.88rem;
        }
        .filter-actions { display: flex; gap: 8px; }
        .table-wrap { overflow-x: auto; background: var(--bg-card); border-radius: 10px; border: 1px solid var(--border); }
        table { width: 100%; border-collapse: collapse; min-width: 1020px; }
        th, td { padding: 14px; text-align: left; border-bottom: 1px solid var(--border); font-size: 0.88rem; vertical-align: top; }
        th { background: #20232a; color: var(--muted); text-transform: uppercase; font-size: 0.78rem; }
        tr:hover { background: rgba(255, 255, 255, 0.02); }
        select { background: var(--bg-dark); color: #fff; border: 1px solid var(--border); padding: 6px 8px; border-radius: 6px; font-size: 0.82rem; }
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 0.76rem; font-weight: 600; display: inline-block; margin-bottom: 4px; }
        .status-Menunggu { background: #3f3f46; color: #e4e4e7; }
        .status-Dikonfirmasi { background: #1e3a8a; color: #93c5fd; }
        .status-Dikerjakan { background: #78350f; color: #fcd34d; }
        .status-Selesai { background: #14532d; color: #86efac; }
        .status-Dibatalkan { background: #7f1d1d; color: #fca5a5; }
        .bayar-Belum\ Bayar { background: #451a1a; color: #fca5a5; }
        .bayar-DP { background: #422006; color: #fde047; }
        .bayar-Lunas { background: #052e16; color: #86efac; }
        .form-stack { display: flex; flex-direction: column; gap: 6px; margin-bottom: 6px; }
        .form-row { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; }
        .wa-link { color: #25d366; text-decoration: none; font-weight: 600; }
        .meta-note { color: var(--muted); font-size: 0.8rem; }
    </style>
</head>
<body>

<div class="container">
    <header>
        <h1>
            Admin Panel <span>GARASIPRO</span>
            <span class="role-pill"><?= htmlspecialchars($current_role); ?></span>
        </h1>
        <div class="nav-actions">
            <a href="index.html" class="btn btn-back"><i class="fa-solid fa-arrow-left"></i> Website</a>
            <?php if ($is_admin): ?>
                <a href="kelola_user.php" class="btn btn-back"><i class="fa-solid fa-users"></i> Kelola User</a>
            <?php endif; ?>
            <a href="ganti_password.php" class="btn btn-back"><i class="fa-solid fa-key"></i> Ganti Password</a>
            <a href="logout.php" class="btn btn-del"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </header>

    <?php if ($error_msg !== ''): ?>
        <div class="alert-error"><i class="fa-solid fa-shield-halved"></i> <?= htmlspecialchars($error_msg); ?></div>
    <?php endif; ?>

    <?php if (isset($_GET['pesan'])): ?>
        <div class="alert">
            <?php
                if ($_GET['pesan'] === 'hapus') echo "Data booking berhasil dihapus.";
                if ($_GET['pesan'] === 'update') echo "Status servis dan pembayaran berhasil diperbarui.";
            ?>
        </div>
    <?php endif; ?>

    <section class="summary-section" aria-label="Ringkasan Booking">
        <div class="summary-grid">
            <div class="stat-card stat-accent">
                <div class="stat-label">Total Booking</div>
                <div class="stat-value"><?= $summary['total']; ?></div>
            </div>
            <div class="stat-card stat-wait">
                <div class="stat-label">Menunggu</div>
                <div class="stat-value"><?= $summary['Menunggu']; ?></div>
            </div>
            <div class="stat-card stat-confirm">
                <div class="stat-label">Dikonfirmasi</div>
                <div class="stat-value"><?= $summary['Dikonfirmasi']; ?></div>
            </div>
            <div class="stat-card stat-work">
                <div class="stat-label">Dikerjakan</div>
                <div class="stat-value"><?= $summary['Dikerjakan']; ?></div>
            </div>
            <div class="stat-card stat-done">
                <div class="stat-label">Selesai</div>
                <div class="stat-value"><?= $summary['Selesai']; ?></div>
            </div>
            <div class="stat-card stat-cancel">
                <div class="stat-label">Dibatalkan</div>
                <div class="stat-value"><?= $summary['Dibatalkan']; ?></div>
            </div>
        </div>

        <div class="summary-grid">
            <div class="stat-card stat-unpaid">
                <div class="stat-label">Bayar: Belum Bayar</div>
                <div class="stat-value"><?= $summary['Belum Bayar']; ?></div>
            </div>
            <div class="stat-card stat-dp">
                <div class="stat-label">Bayar: DP</div>
                <div class="stat-value"><?= $summary['DP']; ?></div>
            </div>
            <div class="stat-card stat-paid">
                <div class="stat-label">Bayar: Lunas</div>
                <div class="stat-value"><?= $summary['Lunas']; ?></div>
            </div>
        </div>
    </section>

    <form method="GET" action="admin.php" class="filter-bar">
        <div class="filter-group">
            <label for="filter_tanggal">Tanggal Booking</label>
            <input type="date" id="filter_tanggal" name="tanggal" value="<?= htmlspecialchars($filter_tanggal); ?>">
        </div>
        <div class="filter-group">
            <label for="filter_status">Status Servis</label>
            <select id="filter_status" name="status">
                <option value="">Semua Status</option>
                <?php foreach ($allowed_statuses as $st): ?>
                    <option value="<?= $st; ?>" <?= $filter_status === $st ? 'selected' : ''; ?>>
                        <?= $st; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-group">
            <label for="filter_bayar">Status Pembayaran</label>
            <select id="filter_bayar" name="status_pembayaran">
                <option value="">Semua Pembayaran</option>
                <?php foreach ($allowed_payments as $pay): ?>
                    <option value="<?= $pay; ?>" <?= $filter_bayar === $pay ? 'selected' : ''; ?>>
                        <?= $pay; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn btn-filter"><i class="fa-solid fa-filter"></i> Terapkan</button>
            <a href="admin.php" class="btn btn-back"><i class="fa-solid fa-rotate-left"></i> Reset</a>
        </div>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Jadwal</th>
                    <th>Pelanggan & WA</th>
                    <th>Motor & Plat</th>
                    <th>Layanan & Keluhan</th>
                    <th>Status & Bayar</th>
                    <th>Update & Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($result) > 0): ?>
                    <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                        <?php
                            $st_bayar = $row['status_pembayaran'] ?? 'Belum Bayar';
                            $metode   = $row['metode_pembayaran'] ?? '';
                        ?>
                        <tr>
                            <td><?= $no++; ?></td>
                            <td>
                                <strong><?= htmlspecialchars(date('d/m/Y', strtotime($row['tanggal_booking']))); ?></strong><br>
                                <span class="meta-note"><?= htmlspecialchars(substr($row['jam_booking'], 0, 5)); ?> WIB</span>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($row['nama_pemilik']); ?></strong><br>
                                <a class="wa-link" href="https://wa.me/<?= htmlspecialchars(preg_replace('/^0/', '62', $row['no_wa'])); ?>" target="_blank">
                                    <i class="fa-brands fa-whatsapp"></i> <?= htmlspecialchars($row['no_wa']); ?>
                                </a>
                            </td>
                            <td>
                                <?= htmlspecialchars($row['merk_tipe_motor']); ?><br>
                                <strong style="color:var(--accent)"><?= htmlspecialchars($row['plat_nomor']); ?></strong>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($row['nama_layanan'] ?? 'Layanan Umum'); ?></strong><br>
                                <span class="meta-note"><?= htmlspecialchars($row['keluhan'] ?: '-'); ?></span>
                            </td>
                            <td>
                                <span class="badge status-<?= htmlspecialchars($row['status']); ?>">
                                    <?= htmlspecialchars($row['status']); ?>
                                </span><br>
                                <span class="badge bayar-<?= htmlspecialchars($st_bayar); ?>">
                                    Bayar: <?= htmlspecialchars($st_bayar); ?>
                                </span>
                                <?php if ($metode !== ''): ?>
                                    <div class="meta-note">Via: <?= htmlspecialchars($metode); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" class="form-stack">
                                    <input type="hidden" name="id" value="<?= (int) $row['id']; ?>">
                                    <input type="hidden" name="redirect_query" value="<?= htmlspecialchars($redirect_query); ?>">
                                    <div class="form-row">
                                        <select name="status" title="Status Servis">
                                            <?php foreach ($allowed_statuses as $st): ?>
                                                <option value="<?= $st; ?>" <?= $row['status'] === $st ? 'selected' : ''; ?>>
                                                    <?= $st; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <select name="status_pembayaran" title="Status Pembayaran">
                                            <?php foreach ($allowed_payments as $pay): ?>
                                                <option value="<?= $pay; ?>" <?= $st_bayar === $pay ? 'selected' : ''; ?>>
                                                    <?= $pay; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-row">
                                        <select name="metode_pembayaran" title="Metode Pembayaran">
                                            <option value="" <?= $metode === '' ? 'selected' : ''; ?>>- Metode -</option>
                                            <?php foreach (['Cash', 'Transfer Bank', 'QRIS'] as $m): ?>
                                                <option value="<?= $m; ?>" <?= $metode === $m ? 'selected' : ''; ?>>
                                                    <?= $m; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" name="update_booking" class="btn btn-save" title="Simpan Perubahan">
                                            <i class="fa-solid fa-check"></i> Simpan
                                        </button>
                                        <?php if ($is_admin): ?>
                                            <a href="admin.php?hapus=<?= (int) $row['id']; ?>"
                                               class="btn btn-del"
                                               title="Hapus Data"
                                               onclick="return confirm('Yakin ingin menghapus data booking ini?');">
                                                <i class="fa-solid fa-trash"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align:center; padding: 30px; color: var(--muted);">
                            Tidak ada data booking yang cocok dengan filter.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>