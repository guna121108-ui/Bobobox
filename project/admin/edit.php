<?php
require_once __DIR__ . '/../../includes/auth.php';
adminRequired();

global $conn;
$id = $_GET['id'] ?? 0;
$stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();

if (!$room) {
    header('Location: dashboard.php?msg=Kamar tidak ditemukan');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price       = (int) str_replace('.', '', $_POST['price'] ?? 0);
    $location    = trim($_POST['location'] ?? '');

    if (empty($name) || empty($price) || empty($location)) {
        $error = 'Nama, harga, dan lokasi wajib diisi!';
    } else {
        $imagePath = $room['image'];
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $targetDir = __DIR__ . '/../../uploads/';
            $fileName = time() . '_' . basename($_FILES['image']['name']);
            $targetFile = $targetDir . $fileName;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
                if ($room['image'] && file_exists(__DIR__ . '/../../' . $room['image'])) {
                    unlink(__DIR__ . '/../../' . $room['image']);
                }
                $imagePath = 'uploads/' . $fileName;
            } else {
                $error = 'Gagal upload gambar!';
            }
        }

        if (empty($error)) {
            $stmt = $conn->prepare("UPDATE rooms SET name=?, description=?, price=?, location=?, image=? WHERE id=?");
            $stmt->bind_param("ssdssi", $name, $description, $price, $location, $imagePath, $id);
            if ($stmt->execute()) {
                header('Location: dashboard.php?msg=Kamar berhasil diupdate');
                exit;
            } else {
                $error = 'Gagal mengupdate data!';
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
    <title>Edit Kamar - Bobobox Admin</title>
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
        <a href="create.php">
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
            <h3>Edit Kamar</h3>
            <p><?= htmlspecialchars($room['name']) ?></p>
        </div>
    </div>

    <div class="admin-content">
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="admin-form-wrap">
            <div class="form-title">Form Edit Kamar</div>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Nama Kamar</label>
                    <input type="text" name="name" value="<?= htmlspecialchars($room['name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="description"><?= htmlspecialchars($room['description']) ?></textarea>
                </div>
                <div class="form-group">
                    <label>Harga (Rp)</label>
                    <input type="text" name="price" value="<?= number_format($room['price'], 0, ',', '.') ?>" required>
                </div>
                <div class="form-group">
                    <label>Lokasi</label>
                    <input type="text" name="location" value="<?= htmlspecialchars($room['location']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Gambar</label>
                    <?php if ($room['image']): ?>
                        <div class="current-image-wrap">
                            <img src="../../<?= htmlspecialchars($room['image']) ?>" alt="Current">
                            <div class="img-label">Gambar saat ini — biarkan kosong jika tidak ingin mengganti</div>
                        </div>
                    <?php endif; ?>
                    <input type="file" name="image" accept="image/*">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">💾 Update Kamar</button>
                    <a href="dashboard.php" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>