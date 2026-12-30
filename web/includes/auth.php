<?php
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_role']);
}

function getUserRole() {
    return $_SESSION['user_role'] ?? null;
}

function getUserName() {
    return $_SESSION['user_name'] ?? 'Guest';
}

function getUserID() {
    return $_SESSION['user_id'] ?? null;
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../index.php?error=Please login first");
        exit();
    }
}

function requireRole($allowedRoles) {
    requireLogin();
    if (!in_array(getUserRole(), (array)$allowedRoles)) {
        header("Location: dashboard.php?error=Access denied");
        exit();
    }
}

function logout() {
    session_destroy();
    header("Location: ../index.php?msg=Logged out successfully");
    exit();
}
?>
