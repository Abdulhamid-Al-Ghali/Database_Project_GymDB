<?php
session_start();

// Simple role-based login (no real user table - demo/project purposes)
// In production, you would validate against a Users table
$validUsers = [
    'admin'        => ['password' => 'admin123',        'role' => 'GymAdmin',      'name' => 'Administrator', 'id' => 0],
    'receptionist' => ['password' => 'recep123',        'role' => 'Receptionist',  'name' => 'Front Desk',    'id' => 0],
    'trainer1'     => ['password' => 'trainer123',      'role' => 'TrainerRole',   'name' => 'Ahmad',         'id' => 1],
    'trainer2'     => ['password' => 'trainer123',      'role' => 'TrainerRole',   'name' => 'Hassan',        'id' => 2],
    'member1'      => ['password' => 'member123',       'role' => 'MemberRole',    'name' => 'Bassel',        'id' => 1],
    'member2'      => ['password' => 'member123',       'role' => 'MemberRole',    'name' => 'Ali',           'id' => 2],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    if (isset($validUsers[$username]) &&
        $validUsers[$username]['password'] === $password &&
        $validUsers[$username]['role'] === $role)
    {
        $_SESSION['user_role'] = $validUsers[$username]['role'];
        $_SESSION['user_name'] = $validUsers[$username]['name'];
        $_SESSION['user_id']   = $validUsers[$username]['id'];
        $_SESSION['username']  = $username;
        header("Location: dashboard.php");
        exit();
    } else {
        header("Location: ../index.php?error=Invalid username, password, or role");
        exit();
    }
} else {
    header("Location: ../index.php");
    exit();
}
?>
