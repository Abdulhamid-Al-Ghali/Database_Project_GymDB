<?php
session_start();
require_once '../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit();
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($username) || empty($password)) {
    header("Location: ../index.php?error=Username and password are required");
    exit();
}

$conn = getConnection();
if (!$conn) {
    header("Location: ../index.php?error=Database connection failed");
    exit();
}

// Look up the user in the Users table — role comes from DB, not from a form
$sql = "SELECT UserID, Username, PasswordHash, FullName, Role, LinkedID FROM Users WHERE Username = ?";
$params = [$username];
$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt === false) {
    header("Location: ../index.php?error=Login query failed");
    exit();
}

$user = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

if (!$user) {
    header("Location: ../index.php?error=Invalid username or password");
    exit();
}

// Check password (plain text comparison for demo — use password_verify() in production)
if ($user['PasswordHash'] !== $password) {
    header("Location: ../index.php?error=Invalid username or password");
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
