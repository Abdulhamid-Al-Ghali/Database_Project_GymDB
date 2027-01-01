<?php
session_start();
require_once '../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit();
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$role     = $_POST['role'] ?? '';

if (empty($username) || empty($password) || empty($role)) {
    header("Location: ../index.php?error=All fields are required");
    exit();
}

$conn = getConnection();
if (!$conn) {
    header("Location: ../index.php?error=Database connection failed");
    exit();
}

// Look up the user in the Users table
$sql = "SELECT UserID, Username, PasswordHash, FullName, Role, LinkedID FROM Users WHERE Username = ? AND Role = ?";
$params = [$username, $role];
$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt === false) {
    header("Location: ../index.php?error=Login query failed");
    exit();
}

$user = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

if (!$user) {
    header("Location: ../index.php?error=Invalid username, password, or role");
    exit();
}

// Check password (plain text comparison for demo — use password_verify() in production)
if ($user['PasswordHash'] !== $password) {
    header("Location: ../index.php?error=Invalid username, password, or role");
    exit();
}

// Set session variables
$_SESSION['user_role'] = $user['Role'];
$_SESSION['user_name'] = $user['FullName'];
$_SESSION['user_id']   = $user['LinkedID'] ?? 0;
$_SESSION['username']  = $user['Username'];

header("Location: dashboard.php");
exit();
?>
