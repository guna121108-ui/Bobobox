<?php
require_once __DIR__ . '/../../includes/auth.php';
adminRequired();

global $conn;

$totalRooms = $conn->query("SELECT COUNT(*) as c FROM rooms")->fetch_assoc()['c'];
$totalPrice = $conn->query("SELECT COALESCE(SUM(price),0) as c FROM rooms")->fetch_assoc()['c'];
$totalLoc   = $conn->query("SELECT COUNT(DISTINCT location) as c FROM rooms")->fetch_assoc()['c'];
$pendingCheckin = $conn->query("SELECT COUNT(*) as c FROM bookings WHERE status = 'pending' AND payment_method = 'direct'")->fetch_assoc()['c'];

$result = $conn->query("SELECT * FROM rooms ORDER BY created_at DESC");

$hour = date('H');
$greeting = $hour < 10 ? 'Selamat Pagi' : ($hour < 15 ? 'Selamat Siang' : ($hour < 18 ? 'Selamat Sore' : 'Selamat Malam'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Bobobox Admin</title>
    <link rel="stylesheet" href="../../css/style.css">
<style>
/* ─── Dashboard Specific ─── */
.dash-welcome{
background:linear-gradient(135deg,#00695c,#00897b);
color:white;
border-radius:14px;
padding:24px 28px;
margin-bottom:24px;
display:flex;
justify-content:space-between;
align-items:center;
box-shadow:0 4px 20px rgba(0,105,92,0.25);
}
.dash-welcome h2{
font-size:20px;
font-weight:bold;
}
.dash-welcome p{
font-size:14px;
opacity:0.85;
margin-top:4px;
}
.dash-welcome .dash-date{
text-align:right;
font-size:13px;
opacity:0.75;
}

.section-header{
display:flex;
justify-content:space-between;
align-items:center;
margin-bottom:16px;
}
.section-header h3{
font-size:16px;
color:#333;
position:relative;
padding-left:14px;
}
.section-header h3::before{
content:'';
position:absolute;
left:0;
top:2px;
bottom:2px;
width:4px;
background:#009688;
border-radius:4px;
}

.location-badge{
display:inline-block;
background:#e8f5e9;
color:#2e7d32;
padding:4px 12px;
border-radius:20px;
font-size:12px;
font-weight:500;
}
.price-tag{
font-weight:600;
color:#00695c;
}

.admin-table tbody tr{
transition:all .25s ease;
}
.admin-table tbody tr:hover{
background:#f0fdfa;
transform:scale(1.002);
box-shadow:0 2px 8px rgba(0,150,136,0.06);
}
.admin-table tbody td:first-child{
border-radius:8px 0 0 8px;
}
.admin-table tbody td:last-child{
border-radius:0 8px 8px 0;
}

.stat-card{
position:relative;
overflow:hidden;
}
.stat-card::after{
content:'';
position:absolute;
top:-20px;
right:-20px;
width:60px;
height:60px;
border-radius:50%;
opacity:0.08;
}
.stat-card.green-card::after{
background:#00695c;
}
.stat-card.blue-card::after{
background:#1565c0;
}
.stat-card.orange-card::after{
background:#e65100;
}
.stat-card.purple-card::after{
background:#6a1b9a;
}
.stat-card .stat-icon{
position:relative;
z-index:1;
}

.empty-row-inline{
display:flex;
flex-direction:column;
align-items:center;
padding:50px 20px;
color:#aaa;
}
.empty-row-inline .empty-icon-lg{
font-size:56px;
margin-bottom:12px;
opacity:0.5;
}
.empty-row-inline .empty-text{
font-size:16px;
margin-bottom:4px;
}
.empty-row-inline .empty-sub{
font-size:13px;
color:#ccc;
margin-bottom:16px;
}

@keyframes fadeUp{
from{opacity:0;transform:translateY(12px);}
to{opacity:1;transform:translateY(0);}
}
.stat-card{
animation:fadeUp .4s ease forwards;
}
.stat-card:nth-child(2){animation-delay:.1s;}
.stat-card:nth-child(3){animation-delay:.2s;}
.stat-card:nth-child(4){animation-delay:.3s;}

.action-cell .btn{
transition:all .25s ease;
}
.action-cell .btn:hover{
transform:translateY(-1px);
box-shadow:0 3px 10px rgba(0,0,0,0.12);
}

@media(max-width:768px){
.dash-welcome{
flex-direction:column;
text-align:center;
gap:8px;
}
.dash-welcome .dash-date{
text-align:center;
}
}
</style>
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
        <a href="dashboard.php" class="active">
            <span class="nav-icon">📊</span> Dashboard
        </a>
        <a href="create.php">
            <span class="nav-icon">➕</span> Tambah Kamar
        </a>
        <a href="bookings.php">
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
            <h3>Dashboard</h3>
            <p>Overview data kamar Bobobox</p>
        </div>
    </div>

    <div class="admin-content">

        <div class="dash-welcome">
            <div>
                <h2><?= $greeting ?>, <?= htmlspecialchars($_SESSION['username']) ?>! 👋</h2>
                <p>Kelola semua data kamar Bobobox dengan mudah</p>
            </div>
            <div class="dash-date">
                <?= date('l, d F Y') ?>
            </div>
        </div>

        <div class="stat-cards">
            <div class="stat-card green-card">
                <div class="stat-icon green">🏨</div>
                <div class="stat-info">
                    <div class="stat-value"><?= $totalRooms ?></div>
                    <div class="stat-label">Total Kamar</div>
                </div>
            </div>
            <div class="stat-card blue-card">
                <div class="stat-icon blue">📍</div>
                <div class="stat-info">
                    <div class="stat-value"><?= $totalLoc ?></div>
                    <div class="stat-label">Lokasi</div>
                </div>
            </div>
            <div class="stat-card orange-card">
                <div class="stat-icon orange">💰</div>
                <div class="stat-info">
                    <div class="stat-value">Rp <?= number_format($totalPrice, 0, ',', '.') ?></div>
                    <div class="stat-label">Total Harga</div>
                </div>
            </div>
            <div class="stat-card purple-card">
                <div class="stat-icon purple">⭐</div>
                <div class="stat-info">
                    <div class="stat-value"><?= $totalRooms > 0 ? number_format($totalPrice / $totalRooms, 0, ',', '.') : '0' ?></div>
                    <div class="stat-label">Rata-rata Harga</div>
                </div>
            </div>
            <div class="stat-card" style="border-left:4px solid #e65100;">
                <div class="stat-icon orange">👤</div>
                <div class="stat-info">
                    <div class="stat-value"><?= $pendingCheckin ?></div>
                    <div class="stat-label">Pending Check-in</div>
                </div>
            </div>
        </div>

        <div class="section-header">
            <h3>Daftar Kamar</h3>
            <a href="create.php" class="btn btn-primary">+ Tambah Kamar</a>
        </div>

        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
        <?php endif; ?>

        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width:80px;">Gambar</th>
                        <th>Nama Kamar</th>
                        <th style="width:140px;">Lokasi</th>
                        <th style="width:140px;">Harga</th>
                        <th style="width:160px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($room = $result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php if ($room['image']): ?>
                                        <img src="../../<?= htmlspecialchars($room['image']) ?>" class="table-img">
                                    <?php else: ?>
                                        <span class="no-img">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong style="color:#222;font-size:15px;"><?= htmlspecialchars($room['name']) ?></strong>
                                    <?php if ($room['description']): ?>
                                        <div style="font-size:12px;color:#999;margin-top:2px;max-width:250px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                            <?= htmlspecialchars($room['description']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><span class="location-badge">📍 <?= htmlspecialchars($room['location']) ?></span></td>
                                <td class="price-tag">Rp <?= number_format($room['price'], 0, ',', '.') ?></td>
                                <td class="action-cell">
                                    <a href="edit.php?id=<?= $room['id'] ?>" class="btn btn-sm btn-edit">✏️ Edit</a>
                                    <a href="delete.php?id=<?= $room['id'] ?>" class="btn btn-sm btn-delete" onclick="return confirm('Yakin ingin menghapus <?= htmlspecialchars($room['name']) ?>?')">🗑️ Hapus</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-row-inline">
                                    <span class="empty-icon-lg">🏠</span>
                                    <div class="empty-text">Belum ada kamar tersedia</div>
                                    <div class="empty-sub">Mulai dengan menambahkan kamar pertama</div>
                                    <a href="create.php" class="btn btn-primary">+ Tambah Kamar Sekarang</a>
                                </div>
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