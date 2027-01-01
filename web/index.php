<?php
session_start();
if (isset($_SESSION['user_role'])) {
    header("Location: pages/dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iron Pulse Gym — Login</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="brand">Iron<span>Pulse</span></div>
        <p class="tagline">Gym Management System</p>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error"><?= htmlspecialchars($_GET['error']) ?></div>
        <?php endif; ?>
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success"><?= htmlspecialchars($_GET['msg']) ?></div>
        <?php endif; ?>

        <form action="pages/login_handler.php" method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required placeholder="Enter your username">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Enter your password">
            </div>
            <div class="form-group">
                <label>Login as</label>
                <select name="role" required>
                    <option value="">Select your role</option>
                    <option value="GymAdmin">Admin</option>
                    <option value="Receptionist">Receptionist</option>
                    <option value="TrainerRole">Trainer</option>
                    <option value="MemberRole">Member</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Log in</button>
        </form>

        <div class="auth-toggle">
            Don't have an account? <a href="pages/signup.php">Sign up</a>
        </div>
    </div>
</div>
</body>
</html>
