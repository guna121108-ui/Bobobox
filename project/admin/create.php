<?php
require_once __DIR__ . '/../../includes/auth.php';
adminRequired();

global $conn;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price       = (int) str_replace('.', '', $_POST['price'] ?? 0);
    $location    = trim($_POST['location'] ?? '');

    if (empty($name) || empty($price) || empty($location)) {
        $error = 'Nama, harga, dan lokasi wajib diisi!';
    } else {
        $imagePath = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $targetDir = __DIR__ . '/../../uploads/';
            $fileName = time() . '_' . basename($_FILES['image']['name']);
            $targetFile = $targetDir . $fileName;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
                $imagePath = 'uploads/' . $fileName;
            } else {
                $error = 'Gagal upload gambar!';
            }
        }

        if (empty($error)) {
            $stmt = $conn->prepare("INSERT INTO rooms (name, description, price, location, image) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssdss", $name, $description, $price, $location, $imagePath);
            if ($stmt->execute()) {
                header('Location: dashboard.php?msg=Kamar berhasil ditambahkan');
                exit;
            } else {
                $error = 'Gagal menyimpan data!';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Kamar - Bobobox Admin</title>
    <link rel="stylesheet" href="../../css/style.css">
</head>
<body class="admin-body">

<div class="admin-sidebar">
    <div class="brand">
        <h2>Bobobox</h2>
        <span>Admin Panel</span>
    </div>
    <div class="user-info">
        <div class="user-avatar">👤</div>
        <div class="user-detail">
            <div class="name"><?= htmlspecialchars($_SESSION['username']) ?></div>
            <div class="role">Administrator</div>
        </div>
    </div>
    <nav class="admin-nav">
        <a href="dashboard.php">
            <span class="nav-icon">📊</span> Dashboard
        </a>
        <a href="create.php" class="active">
            <span class="nav-icon">➕</span> Tambah Kamar
        </a>
    </nav>
    <div class="admin-footer-side">
        <a href="../logout.php" class="sidebar-logout">🚪 Logout</a>
    </div>
</div>

<div class="admin-main">
    <div class="admin-topbar">
        <div class="page-title">
            <h3>Tambah Kamar Baru</h3>
            <p>Isi data kamar yang ingin ditambahkan</p>
        </div>
    </div>

    <div class="admin-content">
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="admin-form-wrap">
            <div class="form-title">Form Tambah Kamar</div>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Nama Kamar</label>
                    <input type="text" name="name" placeholder="Contoh: Mountain Cabin" required>
                </div>
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="description" placeholder="Deskripsi detail tentang kamar..."></textarea>
                </div>
                <div class="form-group">
                    <label>Harga (Rp)</label>
                    <input type="text" name="price" placeholder="Contoh: 750000 atau 750.000" required>
                </div>
                <div class="form-group">
                    <label>Lokasi</label>
                    <input type="text" name="location" placeholder="Contoh: Bandung" required>
                </div>
                <div class="form-group">
                    <label>Gambar</label>
                    <input type="file" name="image" accept="image/*">
                    <div class="file-hint">Format: JPG, PNG. Maksimal 2MB</div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">💾 Simpan Kamar</button>
                    <a href="dashboard.php" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>