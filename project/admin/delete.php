<?php
require_once __DIR__ . '/../../includes/auth.php';
adminRequired();

global $conn;
$id = $_GET['id'] ?? 0;

$stmt = $conn->prepare("SELECT image FROM rooms WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();

if ($room) {
    if ($room['image'] && file_exists(__DIR__ . '/../../' . $room['image'])) {
        unlink(__DIR__ . '/../../' . $room['image']);
    }
    $stmt = $conn->prepare("DELETE FROM rooms WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

header('Location: dashboard.php?msg=Kamar berhasil dihapus');
exit;
?>