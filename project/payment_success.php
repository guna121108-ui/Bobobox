<?php
require_once __DIR__ . '/../includes/auth.php';
loginRequired();

global $conn;

$bookingId = $_GET['booking_id'] ?? 0;
$method = $_GET['method'] ?? '';

$stmt = $conn->prepare("
    SELECT b.*, r.name as room_name, r.location, r.price
    FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    WHERE b.id = ? AND b.user_id = ?
");
$stmt->bind_param("ii", $bookingId, $_SESSION['user_id']);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking) {
    header('Location: home.php');
    exit;
}

$nights = ceil((strtotime($booking['check_out']) - strtotime($booking['check_in'])) / 86400);
$total = $nights * $booking['price'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Berhasil - Bobobox</title>
    <link rel="stylesheet" href="../css/style.css">
<style>
.success-container {
    max-width: 500px;
    margin: 40px auto;
    padding: 0 20px;
    text-align: center;
}
.success-icon {
    font-size: 72px;
    margin-bottom: 16px;
}
.success-container h2 {
    color: #00695c;
    margin-bottom: 8px;
}
.success-container .sub {
    color: #888;
    margin-bottom: 24px;
}
.booking-code-box {
    background: linear-gradient(135deg, #00695c, #00897b);
    color: white;
    border-radius: 16px;
    padding: 24px;
    margin-bottom: 24px;
}
.booking-code-box .label {
    font-size: 12px;
    opacity: 0.8;
}
.booking-code-box .code {
    font-size: 32px;
    font-weight: bold;
    letter-spacing: 5px;
    font-family: monospace;
    margin: 10px 0;
}
.booking-code-box .hint {
    font-size: 12px;
    opacity: 0.7;
}
.success-detail {
    background: white;
    border-radius: 14px;
    padding: 20px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.08);
    margin-bottom: 24px;
    text-align: left;
}
.success-detail .row {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #f5f5f5;
    font-size: 14px;
}
.success-detail .row:last-child {
    border-bottom: none;
}
.success-detail .row .label {
    color: #888;
}
.success-detail .row .value {
    color: #333;
    font-weight: 500;
}
.success-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
</style>
</head>
<body>
    <div class="header">
        <div>
            <h2>Booking Berhasil 🎉</h2>
        </div>
    </div>

    <div class="success-container">
        <div class="success-icon">✅</div>
        <h2>Pemesanan Sukses!</h2>
        <p class="sub">
            <?php if ($method === 'direct'): ?>
                Kamu memilih bayar di tempat. Simpan kode booking dan tunjukkan saat check-in.
            <?php else: ?>
                Pembayaran sedang diproses. Kamu akan diarahkan setelah pembayaran selesai.
            <?php endif; ?>
        </p>

        <div class="booking-code-box">
            <div class="label">Kode Booking</div>
            <div class="code"><?= htmlspecialchars($booking['booking_code']) ?></div>
            <div class="hint">Tunjukkan kode ini ke resepsionis saat check-in</div>
        </div>

        <div class="success-detail">
            <div class="row">
                <span class="label">Kamar</span>
                <span class="value"><?= htmlspecialchars($booking['room_name']) ?></span>
            </div>
            <div class="row">
                <span class="label">Lokasi</span>
                <span class="value"><?= htmlspecialchars($booking['location']) ?></span>
            </div>
            <div class="row">
                <span class="label">Check-in</span>
                <span class="value"><?= date('d M Y', strtotime($booking['check_in'])) ?></span>
            </div>
            <div class="row">
                <span class="label">Check-out</span>
                <span class="value"><?= date('d M Y', strtotime($booking['check_out'])) ?></span>
            </div>
            <div class="row">
                <span class="label">Total</span>
                <span class="value">Rp <?= number_format($total, 0, ',', '.') ?></span>
            </div>
            <div class="row">
                <span class="label">Metode</span>
                <span class="value"><?= $method === 'direct' ? 'Bayar di Tempat' : 'Midtrans' ?></span>
            </div>
        </div>

        <div class="success-actions">
            <a href="my_bookings.php" class="btn btn-primary" style="justify-content:center;">Lihat Booking Saya</a>
            <a href="home.php" class="btn btn-secondary" style="justify-content:center;">Kembali ke Home</a>
        </div>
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
