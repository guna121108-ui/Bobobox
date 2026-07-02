<?php
require_once __DIR__ . '/../includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . (isAdmin() ? 'admin/dashboard.php' : 'home.php'));
    exit;
}

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $no_hp   = trim($_POST['no_hp'] ?? '');

    if (empty($username) || empty($password) || empty($no_hp)) {
        $error = 'Semua field harus diisi!';
    } elseif (strlen($password) < 4) {
        $error = 'Password minimal 4 karakter!';
    } else {
        if (register($username, $password, $no_hp)) {
            $success = 'Pendaftaran berhasil! Silahkan login.';
        } else {
            $error = 'Username sudah digunakan!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Bobobox</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body class="login-body">
    <div class="login-box">
        <h1>Daftar</h1>
        <p>Buat akun baru</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password (min 4 karakter)" required>
            <input type="text" name="no_hp" placeholder="No. Handphone" required>
            <button type="submit">DAFTAR</button>
        </form>

        <p class="login-link">Sudah punya akun? <a href="login.php">Login</a></p>
    </div>
</body>
</html>