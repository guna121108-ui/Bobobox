<?php
require_once __DIR__ . '/../../includes/auth.php';
adminRequired();

global $conn;

// Confirm / Cancel / Selesai
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $action = $_GET['action'];
    if ($action === 'confirmed') {
        $stmt = $conn->prepare("UPDATE bookings SET status = 'confirmed', payment_status = 'paid', paid_at = NOW() WHERE id = ?");
    } elseif (in_array($action, ['cancelled', 'completed'])) {
        $stmt = $conn->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $action, $id);
    }
    if (isset($stmt)) {
        if ($action === 'confirmed') {
            $stmt->bind_param("i", $id);
        }
        $stmt->execute();
    }
    header('Location: bookings.php?msg=Booking berhasil diupdate');
    exit;
}

$search = $_GET['search'] ?? '';
if ($search) {
    $searchEscaped = $conn->real_escape_string($search);
    $result = $conn->query("SELECT b.*, u.username, r.name as room_name, r.location, r.price, r.image 
                             FROM bookings b 
                             JOIN users u ON b.user_id = u.id 
                             JOIN rooms r ON b.room_id = r.id 
                             WHERE b.booking_code LIKE '%$searchEscaped%' OR u.username LIKE '%$searchEscaped%' OR r.name LIKE '%$searchEscaped%'
                             ORDER BY b.created_at DESC");
} else {
    $result = $conn->query("SELECT b.*, u.username, r.name as room_name, r.location, r.price, r.image 
                             FROM bookings b 
                             JOIN users u ON b.user_id = u.id 
                             JOIN rooms r ON b.room_id = r.id 
                             ORDER BY b.created_at DESC");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Booking - Bobobox Admin</title>
    <link rel="stylesheet" href="../../css/style.css">
</head>
<body class="admin-body">

<div class="admin-sidebar">
    <div class="brand">
        <h2>🏠 Bobobox</h2>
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
        <a href="bookings.php" class="active">
            <span class="nav-icon">📋</span> Booking
        </a>
    </nav>
    <div class="admin-footer-side">
        <a href="../logout.php" class="sidebar-logout">🚪 Logout</a>
    </div>
</div>

<div class="admin-main">
    <div class="admin-topbar">
        <div class="page-title">
            <h3>Data Booking</h3>
            <p>Semua pemesanan kamar dari user</p>
        </div>
    </div>

    <div class="admin-content">
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
        <?php endif; ?>

        <form method="GET" style="margin-bottom:16px;display:flex;gap:8px;">
            <input type="text" name="search" placeholder="Cari kode booking, username, atau kamar..." value="<?= htmlspecialchars($search) ?>"
                   style="flex:1;padding:10px 14px;border:1.5px solid #e0e0e0;border-radius:8px;font-size:14px;">
            <button type="submit" class="btn btn-primary">🔍 Cari</button>
            <?php if ($search): ?>
                <a href="bookings.php" class="btn btn-secondary">Reset</a>
            <?php endif; ?>
        </form>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>User</th>
                        <th>Kamar</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Total</th>
                        <th>Pembayaran</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($b = $result->fetch_assoc()): 
                            $days = ceil((strtotime($b['check_out']) - strtotime($b['check_in'])) / 86400);
                            $total = $days * $b['price'];
                            $statusClass = '';
                            if ($b['status'] === 'pending') $statusClass = 'status-pending';
                            elseif ($b['status'] === 'confirmed') $statusClass = 'status-confirmed';
                            elseif ($b['status'] === 'completed') $statusClass = 'status-completed';
                            else $statusClass = 'status-cancelled';

                            $paymentInfo = '-';
                            if ($b['payment_method'] === 'midtrans') {
                                $paymentInfo = '<span style="color:#00695c;font-size:12px;">💳 Midtrans</span>';
                            } elseif ($b['payment_method'] === 'direct') {
                                $paymentInfo = '<span style="color:#e65100;font-size:12px;">💵 Bayar di Tempat</span>';
                            }
                        ?>
                            <tr>
                                <td><strong style="font-family:monospace;font-size:13px;"><?= htmlspecialchars($b['booking_code'] ?? '-') ?></strong></td>
                                <td><?= htmlspecialchars($b['username']) ?></td>
                                <td><?= htmlspecialchars($b['room_name']) ?></td>
                                <td><?= date('d M Y', strtotime($b['check_in'])) ?></td>
                                <td><?= date('d M Y', strtotime($b['check_out'])) ?></td>
                                <td>Rp <?= number_format($total, 0, ',', '.') ?> (<?= $days ?> malam)</td>
                                <td><?= $paymentInfo ?></td>
                                <td><span class="status-badge <?= $statusClass ?>"><?= ucfirst($b['status']) ?></span></td>
                                <td class="action-cell">
                                    <?php if ($b['status'] === 'pending'): ?>
                                        <?php if ($b['payment_method'] === 'direct'): ?>
                                            <a href="bookings.php?action=confirmed&id=<?= $b['id'] ?>" class="btn btn-sm btn-edit" onclick="return confirm('Konfirmasi booking ini?')">✅ Confirm</a>
                                        <?php else: ?>
                                            <span style="color:#999;font-size:12px;">Menunggu pembayaran</span>
                                        <?php endif; ?>
                                        <a href="bookings.php?action=cancelled&id=<?= $b['id'] ?>" class="btn btn-sm btn-delete" onclick="return confirm('Yakin cancel booking ini?')">Cancel</a>
                                    <?php elseif ($b['status'] === 'confirmed'): ?>
                                        <a href="bookings.php?action=completed&id=<?= $b['id'] ?>" class="btn btn-sm" style="background:#00695c;color:white;" onclick="return confirm('Tandai selesai?')">✅ Selesai</a>
                                        <a href="bookings.php?action=cancelled&id=<?= $b['id'] ?>" class="btn btn-sm btn-delete" onclick="return confirm('Yakin cancel booking ini?')">Cancel</a>
                                    <?php else: ?>
                                        <span style="color:#999;font-size:13px;">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="empty-row">
                                <span class="empty-icon">📋</span>
                                <div class="empty-text"><?= $search ? 'Booking tidak ditemukan' : 'Belum ada booking' ?></div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>
<?php $conn->close(); ?>