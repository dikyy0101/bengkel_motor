<?php
session_start();
require_once 'koneksi.php';

if (!empty($_SESSION['admin_logged_in'])) {
    header("Location: admin.php");
    exit;
}

$error = '';
$pesan_info = '';

if (isset($_GET['pesan']) && $_GET['pesan'] === 'logout') {
    $pesan_info = 'Anda telah keluar dari sesi admin.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id, username, password_hash, nama_lengkap, role FROM users WHERE username = ? LIMIT 1"
        );
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = (int) $user['id'];
            $_SESSION['admin_username'] = $user['username'];
            $_SESSION['admin_nama'] = $user['nama_lengkap'];
            $_SESSION['admin_role'] = $user['role'];

            header("Location: admin.php");
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Garasi Pro</title>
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
        .login-card {
            width: 100%;
            max-width: 400px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 32px;
        }
        h1 { font-size: 1.5rem; margin-bottom: 6px; text-align: center; }
        h1 span { color: var(--accent); }
        .subtitle { color: var(--muted); font-size: 0.9rem; text-align: center; margin-bottom: 24px; }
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
        .info {
            background: rgba(37, 211, 102, 0.14);
            border: 1px solid #25d366;
            color: #86efac;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 0.88rem;
            margin-bottom: 16px;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 18px;
            color: var(--muted);
            text-decoration: none;
            font-size: 0.88rem;
        }
        .back-link:hover { color: #fff; }
    </style>
</head>
<body>
    <div class="login-card">
        <h1>Admin <span>GARASIPRO</span></h1>
        <p class="subtitle">Masuk menggunakan akun database bengkel</p>

        <?php if ($pesan_info !== ''): ?>
            <div class="info"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($pesan_info); ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn"><i class="fa-solid fa-right-to-bracket"></i> Masuk</button>
        </form>

        <a href="index.html" class="back-link"><i class="fa-solid fa-arrow-left"></i> Kembali ke Beranda</a>
    </div>
</body>
</html>