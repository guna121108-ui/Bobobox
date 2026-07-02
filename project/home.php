<?php
require_once __DIR__ . '/../includes/auth.php';
loginRequired();

global $conn;

$bookedRooms = [];
$bq = $conn->query("SELECT DISTINCT room_id FROM bookings WHERE status IN ('pending','confirmed')");
while ($b = $bq->fetch_assoc()) {
    $bookedRooms[$b['room_id']] = true;
}

$result = $conn->query("SELECT * FROM rooms ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - Bobobox</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="header">
        <div>
            <h2>Hi, <?= htmlspecialchars($_SESSION['username']) ?></h2>
            <p>Where will you go today?</p>
        </div>
        <div class="icon-group">
            <div class="icon">♡</div>
            <div class="icon">⌕</div>
        </div>
    </div>

    <div class="point-card">
        <div>
            <h3>Points</h3>
            <p>0</p>
        </div>
        <div>
            <h3>Voucher</h3>
            <p>0 Available</p>
        </div>
    </div>

    <div class="menu">
        <div class="menu-item">
            <div class="circle">🏨</div>
            <span>Hotel</span>
        </div>
        <div class="menu-item">
            <div class="circle">🏡</div>
            <span>Cabin</span>
        </div>
        <div class="menu-item">
            <div class="circle">🏢</div>
            <span>Living</span>
        </div>
        <div class="menu-item">
            <div class="circle">💳</div>
            <span>Payment</span>
        </div>
        <div class="menu-item">
            <div class="circle">🎮</div>
            <span>Play</span>
        </div>
    </div>

    <div class="banner">
        <img src="../images/banner.jpg" alt="Banner">
    </div>

    <section>
        <h2>Popular Destinations</h2>
        <div class="cards">
            <?php if ($result->num_rows > 0): ?>
                <?php while ($room = $result->fetch_assoc()): 
                    $isBooked = isset($bookedRooms[$room['id']]);
                ?>
                    <div class="card">
                        <?php if ($room['image']): ?>
                            <img src="../<?= htmlspecialchars($room['image']) ?>" alt="<?= htmlspecialchars($room['name']) ?>">
                        <?php else: ?>
                            <img src="../images/hotel.jpg" alt="<?= htmlspecialchars($room['name']) ?>">
                        <?php endif; ?>
                        <h3><?= htmlspecialchars($room['name']) ?></h3>
                        <p><?= htmlspecialchars($room['location']) ?> — Rp <?= number_format($room['price'], 0, ',', '.') ?></p>
                        <p class="card-desc"><?= htmlspecialchars($room['description']) ?></p>
                        <?php if ($isBooked): ?>
                            <span class="btn-book disabled">Tidak Tersedia</span>
                        <?php else: ?>
                            <a href="booking.php?id=<?= $room['id'] ?>" class="btn-book">Pesan Sekarang</a>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="card">
                    <img src="../images/cabin.jpg" alt="Mountain Cabin">
                    <h3>Mountain Cabin</h3>
                    <p>Bandung</p>
                </div>
                <div class="card">
                    <img src="../images/hotel.jpg" alt="Beach Hotel">
                    <h3>Beach Hotel</h3>
                    <p>Bali</p>
                </div>
                <div class="card">
                    <img src="../images/cabin.jpg" alt="Forest Cabin">
                    <h3>Forest Cabin</h3>
                    <p>Purwokerto</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <nav class="bottom-nav">
        <a href="home.php" class="nav-item active">
            🏠<p>Home</p>
        </a>
        <a href="my_bookings.php" class="nav-item">
            📅<p>Booking</p>
        </a>
        <a href="logout.php" class="nav-item">
            👤<p>Logout</p>
        </a>
    </nav>
</body>
</html>
<?php $conn->close(); ?>