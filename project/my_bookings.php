<?php
require_once __DIR__ . '/../includes/auth.php';
loginRequired();

global $conn;

if (isset($_GET['action']) && $_GET['action'] === 'cancel' && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $stmt = $conn->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND user_id = ? AND status = 'pending'");
    $stmt->bind_param("ii", $id, $_SESSION['user_id']);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        header('Location: my_bookings.php?msg=Booking berhasil dibatalkan');
    } else {
        header('Location: my_bookings.php?msg=Gagal membatalkan booking');
    }
    exit;
}

$userId = $_SESSION['user_id'];
$result = $conn->query("SELECT b.*, r.name as room_name, r.location, r.price, r.image 
                         FROM bookings b 
                         JOIN rooms r ON b.room_id = r.id 
                         WHERE b.user_id = $userId 
                         ORDER BY b.created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Bobobox</title>
    <link rel="stylesheet" href="../css/style.css">
<style>
.booking-code-badge {
    display: inline-block;
    background: #004d40;
    color: white;
    font-family: monospace;
    font-size: 12px;
    font-weight: bold;
    letter-spacing: 1px;
    padding: 3px 10px;
    border-radius: 6px;
    margin-left: 8px;
}
.pay-now-btn {
    display: block;
    margin-top: 10px;
    padding: 8px;
    background: #ff8f00;
    color: white;
    text-align: center;
    text-decoration: none;
    border-radius: 6px;
    font-size: 12px;
    font-weight: bold;
    transition: .3s;
}
.pay-now-btn:hover {
    background: #ff6f00;
}
.payment-label {
    font-size: 11px;
    color: #888;
    display: block;
    margin-top: 4px;
}
.payment-label.midtrans {
    color: #00695c;
}
.payment-label.direct {
    color: #e65100;
}
.cancel-btn {
    display: block;
    margin-top: 6px;
    padding: 6px;
    background: #c62828;
    color: white;
    text-align: center;
    text-decoration: none;
    border-radius: 6px;
    font-size: 11px;
    font-weight: bold;
    transition: .3s;
}
.cancel-btn:hover {
    background: #b71c1c;
}
</style>
</head>
<body>
    <div class="header">
        <div>
            <h2>My Bookings</h2>
            <p>Riwayat pemesanan kamu</p>
        </div>
        <a href="home.php" style="color:white;text-decoration:none;font-size:14px;">&larr; Kembali</a>
    </div>

    <div class="booking-list-container">
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
        <?php endif; ?>

        <?php if ($result->num_rows > 0): ?>
            <?php while ($b = $result->fetch_assoc()): 
                $days = ceil((strtotime($b['check_out']) - strtotime($b['check_in'])) / 86400);
                $total = $days * $b['price'];
                $statusClass = '';
                $statusLabel = '';
                if ($b['status'] === 'pending') { $statusClass = 'status-pending'; $statusLabel = 'Pending'; }
                elseif ($b['status'] === 'confirmed') { $statusClass = 'status-confirmed'; $statusLabel = 'Confirmed'; }
                elseif ($b['status'] === 'completed') { $statusClass = 'status-completed'; $statusLabel = 'Selesai'; }
                else { $statusClass = 'status-cancelled'; $statusLabel = 'Cancelled'; }
                
                $paymentLabel = '';
                $paymentClass = '';
                if ($b['payment_method'] === 'midtrans') {
                    $paymentLabel = '💳 Bayar Online';
                    $paymentClass = 'midtrans';
                } elseif ($b['payment_method'] === 'direct') {
                    $paymentLabel = '💵 Bayar di Tempat';
                    $paymentClass = 'direct';
                }
            ?>
                <div class="booking-card">
                    <div class="booking-card-img">
                        <?php if ($b['image']): ?>
                            <img src="../<?= htmlspecialchars($b['image']) ?>" alt="<?= htmlspecialchars($b['room_name']) ?>">
                        <?php else: ?>
                            <img src="../images/hotel.jpg" alt="<?= htmlspecialchars($b['room_name']) ?>">
                        <?php endif; ?>
                    </div>
                    <div class="booking-card-body">
                        <div class="booking-card-header">
                            <h3><?= htmlspecialchars($b['room_name']) ?>
                                <span class="booking-code-badge"><?= htmlspecialchars($b['booking_code'] ?? '') ?></span>
                            </h3>
                            <span class="status-badge <?= $statusClass ?>"><?= $statusLabel ?></span>
                        </div>
                        <p class="booking-card-loc">📍 <?= htmlspecialchars($b['location']) ?></p>
                        <div class="booking-card-dates">
                            <span>📅 <?= date('d M Y', strtotime($b['check_in'])) ?></span>
                            <span>→</span>
                            <span>📅 <?= date('d M Y', strtotime($b['check_out'])) ?></span>
                        </div>
                        <?php if ($paymentLabel): ?>
                            <span class="payment-label <?= $paymentClass ?>"><?= $paymentLabel ?></span>
                        <?php endif; ?>
                        <?php if ($b['status'] === 'pending' && !$b['payment_method']): ?>
                            <a href="payment.php?booking_id=<?= $b['id'] ?>" class="pay-now-btn">Bayar Sekarang</a>
                        <?php endif; ?>
                        <?php if ($b['status'] === 'pending'): ?>
                            <a href="my_bookings.php?action=cancel&id=<?= $b['id'] ?>" class="cancel-btn" onclick="return confirm('Yakin ingin membatalkan booking ini?')">Batalkan</a>
                        <?php endif; ?>
                        <div class="booking-card-footer">
                            <span><?= $days ?> malam</span>
                            <span class="booking-card-total">Rp <?= number_format($total, 0, ',', '.') ?></span>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="booking-empty">
                <div class="empty-icon-lg">📋</div>
                <div class="empty-text">Belum ada booking</div>
                <p class="empty-sub">Pilih kamar dan pesan sekarang!</p>
                <a href="home.php" class="btn btn-primary">Lihat Kamar</a>
            </div>
        <?php endif; ?>
    </div>

    <nav class="bottom-nav">
        <a href="home.php" class="nav-item">
            🏠<p>Home</p>
        </a>
        <a href="my_bookings.php" class="nav-item active">
            📅<p>Booking</p>
        </a>
        <a href="logout.php" class="nav-item">
            👤<p>Logout</p>
        </a>
    </nav>
</body>
</html>
<?php $conn->close(); ?>