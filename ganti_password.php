<?php
session_start();
require_once 'koneksi.php';

if (empty($_SESSION['admin_logged_in']) || empty($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$admin_id   = (int) $_SESSION['admin_id'];
$admin_nama = $_SESSION['admin_username'] ?? 'admin';
$error      = '';
$success    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password_lama       = (string) ($_POST['password_lama'] ?? '');
    $password_baru       = (string) ($_POST['password_baru'] ?? '');
    $konfirmasi_password = (string) ($_POST['konfirmasi_password'] ?? '');

    if ($password_lama === '' || $password_baru === '' || $konfirmasi_password === '') {
        $error = 'Semua kolom password wajib diisi.';
    } elseif (strlen($password_baru) < 8) {
        $error = 'Password baru minimal 8 karakter.';
    } elseif ($password_baru !== $konfirmasi_password) {
        $error = 'Konfirmasi password baru tidak cocok.';
    } else {
        $stmt = mysqli_prepare($conn, "SELECT password_hash FROM users WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "i", $admin_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user   = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$user || !password_verify($password_lama, $user['password_hash'])) {
            $error = 'Password lama tidak sesuai.';
        } elseif (password_verify($password_baru, $user['password_hash'])) {
            $error = 'Password baru harus berbeda dari password lama.';
        } else {
            $new_hash = password_hash($password_baru, PASSWORD_DEFAULT);

            $update = mysqli_prepare($conn, "UPDATE users SET password_hash = ? WHERE id = ?");
            mysqli_stmt_bind_param($update, "si", $new_hash, $admin_id);

            if (mysqli_stmt_execute($update)) {
                session_regenerate_id(true);
                $success = 'Password berhasil diperbarui.';
            } else {
                $error = 'Gagal memperbarui password di database.';
            }
            mysqli_stmt_close($update);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ganti Password Admin - Garasi Pro</title>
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
        body {
            background: var(--bg-dark);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .card {
            width: 100%;
            max-width: 440px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 32px;
        }
        h1 { font-size: 1.45rem; margin-bottom: 6px; }
        h1 span { color: var(--accent); }
        .subtitle { color: var(--muted); font-size: 0.88rem; margin-bottom: 22px; }
        .form-group { margin-bottom: 16px; }
        label { display: block; font-size: 0.85rem; color: var(--muted); margin-bottom: 6px; font-weight: 600; }
        input {
            width: 100%;
            padding: 11px 12px;
            background: var(--bg-dark);
            border: 1px solid var(--border);
            border-radius: 8px;
            color: #fff;
            font-size: 0.95rem;
        }
        input:focus { outline: none; border-color: var(--accent); }
        .btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #e63946, #ff5722);
            border: none;
            border-radius: 8px;
            color: #fff;
            font-weight: 700;
            font-size: 0.95rem;
            cursor: pointer;
            margin-top: 6px;
        }
        .error {
            background: rgba(220, 38, 38, 0.16);
            border: 1px solid #dc2626;
            color: #fca5a5;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 0.88rem;
            margin-bottom: 16px;
        }
        .success {
            background: rgba(37, 211, 102, 0.15);
            border: 1px solid #25d366;
            color: #86efac;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 0.88rem;
            margin-bottom: 16px;
        }
        .actions {
            display: flex;
            justify-content: space-between;
            margin-top: 18px;
            font-size: 0.88rem;
        }
        .actions a { color: var(--muted); text-decoration: none; }
        .actions a:hover { color: #fff; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Ganti <span>Password</span></h1>
        <p class="subtitle">Akun aktif: <strong><?= htmlspecialchars($admin_nama); ?></strong></p>

        <?php if ($error !== ''): ?>
            <div class="error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="success"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="password_lama">Password Lama</label>
                <input type="password" id="password_lama" name="password_lama" required autofocus>
            </div>
            <div class="form-group">
                <label for="password_baru">Password Baru (min. 8 karakter)</label>
                <input type="password" id="password_baru" name="password_baru" minlength="8" required>
            </div>
            <div class="form-group">
                <label for="konfirmasi_password">Konfirmasi Password Baru</label>
                <input type="password" id="konfirmasi_password" name="konfirmasi_password" minlength="8" required>
            </div>
            <button type="submit" class="btn"><i class="fa-solid fa-key"></i> Simpan Password Baru</button>
        </form>

        <div class="actions">
            <a href="admin.php"><i class="fa-solid fa-arrow-left"></i> Kembali ke Admin</a>
            <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </div>
    </div>
</body>
</html>