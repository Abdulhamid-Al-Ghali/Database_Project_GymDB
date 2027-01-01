<?php
session_start();
require_once '../includes/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: signup.php");
    exit();
}

$fullname = trim($_POST['fullname'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$role     = $_POST['role'] ?? '';

if (empty($fullname) || empty($username) || empty($password) || empty($role)) {
    header("Location: signup.php?error=All fields are required");
    exit();
}

$validRoles = ['GymAdmin', 'Receptionist', 'TrainerRole', 'MemberRole'];
if (!in_array($role, $validRoles)) {
    header("Location: signup.php?error=Invalid role selected");
    exit();
}

$conn = getConnection();
if (!$conn) {
    header("Location: signup.php?error=Database connection failed");
    exit();
}

// Check if username already exists
$checkSql = "SELECT UserID FROM Users WHERE Username = ?";
$checkStmt = sqlsrv_query($conn, $checkSql, [$username]);
if ($checkStmt && sqlsrv_fetch_array($checkStmt)) {
    header("Location: signup.php?error=Username already taken");
    exit();
}

// Use the stored procedure to register the user
$sql = "EXEC dbo.sp_RegisterUser @Username=?, @PasswordHash=?, @FullName=?, @Role=?";
$params = [$username, $password, $fullname, $role];
$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt === false) {
    $errors = sqlsrv_errors();
    $msg = $errors[0]['message'] ?? 'Registration failed';
    header("Location: signup.php?error=" . urlencode($msg));
    exit();
}

header("Location: ../index.php?msg=Account created. You can now log in.");
exit();
?>
