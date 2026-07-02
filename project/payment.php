<?php
require_once __DIR__ . '/../includes/auth.php';
loginRequired();

global $conn;

$bookingId = $_GET['booking_id'] ?? 0;
$stmt = $conn->prepare("
    SELECT b.*, r.name as room_name, r.location, r.price, r.image,
           DATEDIFF(b.check_out, b.check_in) as nights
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

$totalHarga = $booking['nights'] * $booking['price'];

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $method = $_POST['method'] ?? '';

    if ($method === 'direct') {
        $stmt = $conn->prepare("UPDATE bookings SET payment_method = 'direct', payment_status = 'pending' WHERE id = ?");
        $stmt->bind_param("i", $bookingId);
        $stmt->execute();
        header('Location: payment_success.php?booking_id=' . $bookingId . '&method=direct');
        exit;
    } else {
        $error = 'Pilih metode pembayaran terlebih dahulu.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - Bobobox</title>
    <link rel="stylesheet" href="../css/style.css">
<style>
.payment-container {
    max-width: 600px;
    margin: 0 auto;
    padding: 20px 20px 100px;
}
.payment-room-card {
    background: white;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 3px 12px rgba(0,0,0,0.08);
    margin-bottom: 20px;
}
.payment-room-card img {
    width: 100%;
    height: 180px;
    object-fit: cover;
}
.payment-room-card .info {
    padding: 16px 20px;
}
.payment-room-card .info h3 {
    font-size: 18px;
    color: #222;
}
.payment-room-card .info p {
    font-size: 13px;
    color: #777;
}
.payment-code-display {
    background: linear-gradient(135deg, #00695c, #00897b);
    color: white;
    border-radius: 14px;
    padding: 20px;
    text-align: center;
    margin-bottom: 20px;
}
.payment-code-display .label {
    font-size: 12px;
    opacity: 0.8;
}
.payment-code-display .code {
    font-size: 28px;
    font-weight: bold;
    letter-spacing: 4px;
    margin: 8px 0;
    font-family: monospace;
}
.payment-code-display .hint {
    font-size: 12px;
    opacity: 0.7;
}
.payment-methods {
    background: white;
    border-radius: 14px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.08);
    overflow: hidden;
}
.payment-methods .section-title {
    padding: 16px 20px;
    font-size: 16px;
    font-weight: bold;
    color: #333;
    border-bottom: 1px solid #eee;
}
.method-option {
    display: flex;
    align-items: center;
    padding: 16px 20px;
    cursor: pointer;
    transition: .2s;
    border-bottom: 1px solid #f5f5f5;
}
.method-option:hover {
    background: #f9fafb;
}
.method-option:last-child {
    border-bottom: none;
}
.method-option input[type="radio"] {
    margin-right: 14px;
    accent-color: #009688;
    width: 18px;
    height: 18px;
    cursor: pointer;
}
.method-option .method-icon {
    font-size: 28px;
    margin-right: 14px;
}
.method-option .method-name {
    font-weight: 600;
    color: #222;
    font-size: 14px;
}
.method-option .method-desc {
    font-size: 12px;
    color: #888;
    margin-top: 2px;
}
.btn-submit {
    width: 100%;
    padding: 14px;
    background: #009688;
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    margin-top: 16px;
    transition: .3s;
}
.btn-submit:hover {
    background: #00695c;
}
.price-summary {
    background: #e0f2f1;
    border-radius: 10px;
    padding: 16px;
    margin: 16px 20px;
    text-align: center;
}
.price-summary .label {
    font-size: 12px;
    color: #888;
}
.price-summary .amount {
    font-size: 24px;
    font-weight: bold;
    color: #00695c;
    margin-top: 4px;
}
.price-summary .detail {
    font-size: 12px;
    color: #777;
    margin-top: 2px;
}
</style>
</head>
<body>
    <div class="header">
        <div>
            <h2>Pembayaran</h2>
            <p>Selesaikan pemesanan kamu</p>
        </div>
        <a href="my_bookings.php" style="color:white;text-decoration:none;font-size:14px;">&larr; Kembali</a>
    </div>

    <div class="payment-container">
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="payment-room-card">
            <?php if ($booking['image']): ?>
                <img src="../<?= htmlspecialchars($booking['image']) ?>" alt="<?= htmlspecialchars($booking['room_name']) ?>">
            <?php else: ?>
                <img src="../images/hotel.jpg" alt="<?= htmlspecialchars($booking['room_name']) ?>">
            <?php endif; ?>
            <div class="info">
                <h3><?= htmlspecialchars($booking['room_name']) ?></h3>
                <p>📍 <?= htmlspecialchars($booking['location']) ?></p>
                <p>📅 <?= date('d M Y', strtotime($booking['check_in'])) ?> → <?= date('d M Y', strtotime($booking['check_out'])) ?> (<?= $booking['nights'] ?> malam)</p>
            </div>
        </div>

        <div class="payment-code-display">
            <div class="label">Kode Booking Kamu</div>
            <div class="code"><?= htmlspecialchars($booking['booking_code']) ?></div>
            <div class="hint">Simpan kode ini untuk check-in nanti</div>
        </div>

        <form method="POST">
            <div class="payment-methods">
                <div class="section-title">Pilih Metode Pembayaran</div>

                <label class="method-option">
                    <input type="radio" name="method" value="direct" required>
                    <span class="method-icon">💵</span>
                    <div>
                        <div class="method-name">Bayar di Tempat</div>
                        <div class="method-desc">Pesan dulu, bayar langsung saat check-in di resepsionis</div>
                    </div>
                </label>

                <div class="price-summary">
                    <div class="label">Total Harga</div>
                    <div class="amount">Rp <?= number_format($totalHarga, 0, ',', '.') ?></div>
                    <div class="detail"><?= $booking['nights'] ?> malam x Rp <?= number_format($booking['price'], 0, ',', '.') ?></div>
                </div>
            </div>

            <button type="submit" class="btn-submit">Lanjutkan Pembayaran</button>
        </form>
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
