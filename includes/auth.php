<?php
session_start();
require_once __DIR__ . '/config.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function loginRequired() {
    if (!isLoggedIn()) {
        header('Location: /bobobox/project/login.php');
        exit;
    }
}

function adminRequired() {
    loginRequired();
    if (!isAdmin()) {
        header('Location: /bobobox/project/home.php');
        exit;
    }
}

function login($username, $password) {
    global $conn;
    $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role'] = $row['role'];
            return true;
        }
    }
    return false;
}

function register($username, $password, $no_hp) {
    global $conn;
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (username, password, no_hp, role) VALUES (?, ?, ?, 'user')");
    $stmt->bind_param("sss", $username, $hashed, $no_hp);
    return $stmt->execute();
}

function logout() {
    session_destroy();
    header('Location: /bobobox/project/login.php');
    exit;
}
?>