<?php
require_once __DIR__ . '/../includes/auth.php';
loginRequired();

global $conn;

function generateBookingCode($conn) {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $code = 'BOBI-';
        for ($i = 0; $i < 6; $i++) {
            $code .= $chars[random_int(0, strlen($chars) - 1)];
        }
        $check = $conn->query("SELECT id FROM bookings WHERE booking_code = '$code'");
    } while ($check->num_rows > 0);
    return $code;
}

$roomId = $_GET['id'] ?? 0;
$stmt = $conn->prepare("SELECT * FROM rooms WHERE id = ?");
$stmt->bind_param("i", $roomId);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();

if (!$room) {
    header('Location: home.php');
    exit;
}

$checkStmt = $conn->prepare("SELECT COUNT(*) as cnt FROM bookings WHERE room_id = ? AND status IN ('pending','confirmed')");
$checkStmt->bind_param("i", $roomId);
$checkStmt->execute();
$isBooked = $checkStmt->get_result()->fetch_assoc()['cnt'] > 0;

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $checkIn  = $_POST['check_in'] ?? '';
    $checkOut = $_POST['check_out'] ?? '';

    if (empty($checkIn) || empty($checkOut)) {
        $error = 'Harap pilih check-in dan check-out!';
    } elseif ($checkOut <= $checkIn) {
        $error = 'Check-out harus setelah check-in!';
    } else {
        $stmt = $conn->prepare("INSERT INTO bookings (user_id, room_id, check_in, check_out, status) VALUES (?, ?, ?, ?, 'pending')");
        $stmt->bind_param("iiss", $_SESSION['user_id'], $roomId, $checkIn, $checkOut);
        if ($stmt->execute()) {
            $bookingId = $conn->insert_id;
            $code = generateBookingCode($conn);
            $conn->query("UPDATE bookings SET booking_code = '$code' WHERE id = $bookingId");
            header("Location: payment.php?booking_id=$bookingId");
            exit;
        } else {
            $error = 'Gagal melakukan booking!';
        }
    }
}

$diff = strtotime($room['check_out'] ?? '') - strtotime($room['check_in'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking - Bobobox</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="header">
        <div>
            <h2>Booking Kamar</h2>
            <p><?= htmlspecialchars($room['name']) ?></p>
        </div>
        <a href="home.php" style="color:white;text-decoration:none;font-size:24px;">&times;</a>
    </div>

    <div class="booking-container">
        <div class="booking-room-preview">
            <?php if ($room['image']): ?>
                <img src="../<?= htmlspecialchars($room['image']) ?>" alt="<?= htmlspecialchars($room['name']) ?>">
            <?php else: ?>
                <img src="../images/hotel.jpg" alt="<?= htmlspecialchars($room['name']) ?>">
            <?php endif; ?>
            <div class="booking-room-info">
                <h3><?= htmlspecialchars($room['name']) ?></h3>
                <p>📍 <?= htmlspecialchars($room['location']) ?></p>
                <p class="booking-price">Rp <?= number_format($room['price'], 0, ',', '.') ?> / malam</p>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($isBooked): ?>
            <div class="alert alert-error">Kamar ini sudah dibooking oleh pengguna lain dan tidak tersedia saat ini.</div>
            <a href="home.php" class="btn btn-secondary" style="width:100%;justify-content:center;">← Kembali ke Home</a>
        <?php else: ?>
        <form method="POST" class="booking-form">
            <div class="form-row">
                <div class="form-group">
                    <label>Check-in</label>
                    <input type="date" name="check_in" id="check_in" required onchange="hitungTotal()">
                </div>
                <div class="form-group">
                    <label>Check-out</label>
                    <input type="date" name="check_out" id="check_out" required onchange="hitungTotal()">
                </div>
            </div>

            <div class="booking-total" id="booking_total">
                <div class="total-label">Total Harga</div>
                <div class="total-price" id="total_price">Rp 0</div>
                <div class="total-detail" id="total_detail">Pilih tanggal terlebih dahulu</div>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:14px;">Pesan Sekarang</button>
            <a href="home.php" class="btn btn-secondary" style="width:100%;justify-content:center;margin-top:8px;">Batal</a>
        </form>
        <?php endif; ?>
    </div>

<script>
const hargaPerMalam = <?= $room['price'] ?>;

function hitungTotal() {
    const checkIn = document.getElementById('check_in').value;
    const checkOut = document.getElementById('check_out').value;
    const totalEl = document.getElementById('total_price');
    const detailEl = document.getElementById('total_detail');

    if (checkIn && checkOut) {
        const t1 = new Date(checkIn);
        const t2 = new Date(checkOut);
        const diffTime = t2 - t1;
        const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

        if (diffDays > 0) {
            const total = diffDays * hargaPerMalam;
            totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
            detailEl.textContent = diffDays + ' malam x Rp ' + hargaPerMalam.toLocaleString('id-ID');
            return;
        }
    }
    totalEl.textContent = 'Rp 0';
    detailEl.textContent = 'Pilih tanggal terlebih dahulu';
}
</script>

    <nav class="bottom-nav">
        <a href="home.php" class="nav-item">
            🏠<p>Home</p>
        </a>
        <a href="booking.php?id=<?= $roomId ?>" class="nav-item active">
            📅<p>Booking</p>
        </a>
        <a href="logout.php" class="nav-item">
            👤<p>Logout</p>
        </a>
    </nav>
</body>
</html>
<?php $conn->close(); ?>