<?php
session_start();
require_once 'koneksi.php';

if (empty($_SESSION['admin_logged_in']) || empty($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$current_role = $_SESSION['admin_role'] ?? '';
if ($current_role !== 'admin') {
    http_response_code(403);
    echo "<!DOCTYPE html><html lang='id'><head><meta charset='UTF-8'><title>Akses Ditolak</title></head>"
       . "<body style='background:#0e0f11;color:#f5f5f7;font-family:sans-serif;padding:40px;'>"
       . "<h2>403 - Akses Ditolak</h2><p>Halaman ini hanya dapat diakses oleh role <strong>admin</strong>.</p>"
       . "<p><a href='admin.php' style='color:#ff5722;'>Kembali ke Admin Panel</a></p></body></html>";
    exit;
}

$current_admin_id = (int) $_SESSION['admin_id'];
$allowed_roles    = ['admin', 'kasir'];
$error            = '';
$success          = '';

if (isset($_GET['hapus'])) {
    $target_id = (int) $_GET['hapus'];
    if ($target_id === $current_admin_id) {
        $error = 'Anda tidak dapat menghapus akun admin yang sedang digunakan.';
    } else {
        $del = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
        mysqli_stmt_bind_param($del, "i", $target_id);
        if (mysqli_stmt_execute($del)) {
            $success = 'Akun pengguna berhasil dihapus.';
        } else {
            $error = 'Gagal menghapus akun pengguna.';
        }
        mysqli_stmt_close($del);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_user'])) {
    $username     = trim($_POST['username'] ?? '');
    $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
    $role         = $_POST['role'] ?? 'kasir';
    $password     = (string) ($_POST['password'] ?? '');

    if ($username === '' || $nama_lengkap === '' || $password === '') {
        $error = 'Username, nama lengkap, dan password wajib diisi.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
        $error = 'Username hanya boleh berisi huruf, angka, atau underscore (3-50 karakter).';
    } elseif (!in_array($role, $allowed_roles, true)) {
        $error = 'Role tidak valid.';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } else {
        $cek = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($cek, "s", $username);
        mysqli_stmt_execute($cek);
        $cek_res = mysqli_stmt_get_result($cek);
        $exists  = mysqli_fetch_assoc($cek_res);
        mysqli_stmt_close($cek);

        if ($exists) {
            $error = 'Username sudah digunakan.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins  = mysqli_prepare(
                $conn,
                "INSERT INTO users (username, password_hash, nama_lengkap, role) VALUES (?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($ins, "ssss", $username, $hash, $nama_lengkap, $role);

            if (mysqli_stmt_execute($ins)) {
                $success = "Akun <strong>" . htmlspecialchars($username) . "</strong> (" . htmlspecialchars($role) . ") berhasil ditambahkan.";
            } else {
                $error = 'Gagal menyimpan akun baru ke database.';
            }
            mysqli_stmt_close($ins);
        }
    }
}

$users_query = mysqli_query(
    $conn,
    "SELECT id, username, nama_lengkap, role, created_at FROM users ORDER BY id ASC"
);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User - Garasi Pro</title>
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
        .container { max-width: 1120px; margin: 0 auto; }
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 12px; }
        h1 { font-size: 1.5rem; }
        h1 span { color: var(--accent); }
        .nav-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 6px; text-decoration: none; font-size: 0.88rem; font-weight: 600; cursor: pointer; border: none; color: #fff; }
        .btn-back { background: #2e323c; }
        .btn-primary { background: linear-gradient(135deg, #e63946, #ff5722); padding: 11px 18px; width: 100%; justify-content: center; }
        .btn-del { background: #dc2626; padding: 6px 10px; font-size: 0.8rem; }
        .grid { display: grid; grid-template-columns: 1fr 1.4fr; gap: 24px; align-items: start; }
        .card { background: var(--bg-card); border: 1px solid var(--border); border-radius: 12px; padding: 24px; }
        .card h2 { font-size: 1.1rem; margin-bottom: 16px; }
        .form-group { margin-bottom: 14px; }
        label { display: block; font-size: 0.84rem; color: var(--muted); margin-bottom: 6px; font-weight: 600; }
        input, select {
            width: 100%; padding: 10px 12px; background: var(--bg-dark);
            border: 1px solid var(--border); border-radius: 8px; color: #fff; font-size: 0.92rem;
        }
        input:focus, select:focus { outline: none; border-color: var(--accent); }
        .error { background: rgba(220, 38, 38, 0.16); border: 1px solid #dc2626; color: #fca5a5; padding: 10px 14px; border-radius: 8px; margin-bottom: 18px; font-size: 0.9rem; }
        .success { background: rgba(37, 211, 102, 0.15); border: 1px solid #25d366; color: #86efac; padding: 10px 14px; border-radius: 8px; margin-bottom: 18px; font-size: 0.9rem; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 520px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid var(--border); font-size: 0.88rem; }
        th { color: var(--muted); font-size: 0.78rem; text-transform: uppercase; background: #20232a; }
        .badge { padding: 3px 9px; border-radius: 14px; font-size: 0.76rem; font-weight: 600; }
        .role-admin { background: #7c2d12; color: #fdba74; }
        .role-kasir { background: #1e3a8a; color: #93c5fd; }
        @media (max-width: 860px) { .grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<div class="container">
    <header>
        <h1>Kelola <span>User</span> — Garasi Pro</h1>
        <div class="nav-actions">
            <a href="admin.php" class="btn btn-back"><i class="fa-solid fa-arrow-left"></i> Admin Panel</a>
            <a href="ganti_password.php" class="btn btn-back"><i class="fa-solid fa-key"></i> Ganti Password</a>
            <a href="logout.php" class="btn btn-del"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </header>

    <?php if ($error !== ''): ?>
        <div class="error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="success"><i class="fa-solid fa-circle-check"></i> <?= $success; ?></div>
    <?php endif; ?>

    <div class="grid">
        <div class="card">
            <h2><i class="fa-solid fa-user-plus"></i> Tambah Akun Baru</h2>
            <form method="POST">
                <div class="form-group">
                    <label for="nama_lengkap">Nama Lengkap *</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" placeholder="Contoh: Rina Kasir" required>
                </div>
                <div class="form-group">
                    <label for="username">Username *</label>
                    <input type="text" id="username" name="username" pattern="[a-zA-Z0-9_]{3,50}" placeholder="Contoh: kasir_pagi" required>
                </div>
                <div class="form-group">
                    <label for="role">Role *</label>
                    <select id="role" name="role" required>
                        <option value="kasir">Kasir</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="password">Password Awal (min. 8 karakter) *</label>
                    <input type="password" id="password" name="password" minlength="8" required>
                </div>
                <button type="submit" name="tambah_user" class="btn btn-primary">
                    <i class="fa-solid fa-plus"></i> Simpan Akun
                </button>
            </form>
        </div>

        <div class="card">
            <h2><i class="fa-solid fa-users"></i> Daftar Akun Terdaftar</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Nama Lengkap</th>
                            <th>Role</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($u = mysqli_fetch_assoc($users_query)): ?>
                            <tr>
                                <td><?= (int) $u['id']; ?></td>
                                <td><strong><?= htmlspecialchars($u['username']); ?></strong></td>
                                <td><?= htmlspecialchars($u['nama_lengkap']); ?></td>
                                <td>
                                    <span class="badge role-<?= htmlspecialchars($u['role']); ?>">
                                        <?= htmlspecialchars(ucfirst($u['role'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ((int) $u['id'] !== $current_admin_id): ?>
                                        <a href="kelola_user.php?hapus=<?= (int) $u['id']; ?>"
                                           class="btn btn-del"
                                           onclick="return confirm('Hapus akun <?= htmlspecialchars(addslashes($u['username'])); ?>?');">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
                                    <?php else: ?>
                                        <span style="color:var(--muted);font-size:0.8rem;">Akun aktif</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>