<?php
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserRole() {
    return $_SESSION['role'] ?? null;
}

function getGuestId() {
    return $_SESSION['guest_id'] ?? null;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: /kittycafe/modules/auth/login.php");
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if (getUserRole() !== 'admin') {
        header("HTTP/1.0 403 Forbidden");
        die("Доступ запрещён. Требуются права администратора.");
    }
}

function requireStaff() {
    requireLogin();
    $role = getUserRole();
    if ($role !== 'admin' && $role !== 'staff') {
        header("HTTP/1.0 403 Forbidden");
        die("Доступ запрещён.");
    }
}
?>