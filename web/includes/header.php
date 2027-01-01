<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$role = $_SESSION['user_role'] ?? null;
$name = $_SESSION['user_name'] ?? 'Guest';

// Determine active page for nav highlighting
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iron Pulse Gym</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css?v=2">
</head>
<body>
<nav class="navbar">
    <div class="nav-brand">
        <a href="dashboard.php">Iron<span>Pulse</span></a>
    </div>
    <div class="nav-links">
        <?php if ($role): ?>
            <a href="dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>

            <?php if (in_array($role, ['GymAdmin', 'Receptionist'])): ?>
                <a href="members.php" class="<?= $currentPage === 'members.php' ? 'active' : '' ?>">Members</a>
            <?php endif; ?>

            <a href="trainers.php" class="<?= $currentPage === 'trainers.php' ? 'active' : '' ?>">Trainers</a>

            <?php if (in_array($role, ['GymAdmin', 'Receptionist'])): ?>
                <a href="subscriptions.php" class="<?= $currentPage === 'subscriptions.php' ? 'active' : '' ?>">Subscriptions</a>
                <a href="payments.php" class="<?= $currentPage === 'payments.php' ? 'active' : '' ?>">Payments</a>
            <?php endif; ?>

            <?php if (in_array($role, ['GymAdmin', 'Receptionist', 'MemberRole'])): ?>
                <a href="assign_trainer.php" class="<?= $currentPage === 'assign_trainer.php' ? 'active' : '' ?>">Assign Trainer</a>
            <?php endif; ?>

            <?php if (in_array($role, ['GymAdmin', 'Receptionist'])): ?>
                <a href="reports.php" class="<?= $currentPage === 'reports.php' ? 'active' : '' ?>">Reports</a>
            <?php endif; ?>

            <?php if ($role === 'TrainerRole'): ?>
                <a href="my_members.php" class="<?= $currentPage === 'my_members.php' ? 'active' : '' ?>">My Members</a>
            <?php endif; ?>

            <?php if ($role === 'MemberRole'): ?>
                <a href="my_profile.php" class="<?= $currentPage === 'my_profile.php' ? 'active' : '' ?>">My Profile</a>
            <?php endif; ?>

            <a href="about.php" class="<?= $currentPage === 'about.php' ? 'active' : '' ?>">About</a>

            <span class="nav-user"><?= htmlspecialchars($name) ?></span>
            <a href="logout.php" class="btn-logout">Logout</a>
        <?php endif; ?>
    </div>
</nav>
<main class="container">
