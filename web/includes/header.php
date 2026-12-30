<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$role = $_SESSION['user_role'] ?? null;
$name = $_SESSION['user_name'] ?? 'Guest';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GymDB Management System</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="nav-brand">
        <a href="dashboard.php">GymDB</a>
    </div>
    <div class="nav-links">
        <?php if ($role): ?>
            <a href="dashboard.php">Dashboard</a>

            <?php if (in_array($role, ['GymAdmin', 'Receptionist'])): ?>
                <a href="members.php">Members</a>
            <?php endif; ?>

            <a href="trainers.php">Trainers</a>

            <?php if (in_array($role, ['GymAdmin', 'Receptionist'])): ?>
                <a href="subscriptions.php">Subscriptions</a>
                <a href="payments.php">Payments</a>
            <?php endif; ?>

            <?php if (in_array($role, ['GymAdmin', 'Receptionist', 'MemberRole'])): ?>
                <a href="assign_trainer.php">Assign Trainer</a>
            <?php endif; ?>

            <?php if (in_array($role, ['GymAdmin', 'Receptionist'])): ?>
                <a href="reports.php">Reports</a>
            <?php endif; ?>

            <?php if ($role === 'TrainerRole'): ?>
                <a href="my_members.php">My Members</a>
            <?php endif; ?>

            <?php if ($role === 'MemberRole'): ?>
                <a href="my_profile.php">My Profile</a>
            <?php endif; ?>

            <span class="nav-user"><?= htmlspecialchars($name) ?> (<?= htmlspecialchars($role) ?>)</span>
            <a href="logout.php" class="btn-logout">Logout</a>
        <?php endif; ?>
    </div>
</nav>
<main class="container">
