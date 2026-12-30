<?php
require_once '../includes/auth.php';
requireLogin();
$role = getUserRole();
$name = getUserName();
require_once '../includes/header.php';
?>

<div class="card">
    <h2>Welcome, <?= htmlspecialchars($name) ?></h2>
    <p>You are logged in as <strong><?= htmlspecialchars($role) ?></strong></p>
</div>

<div class="dashboard-grid">
    <?php if (in_array($role, ['GymAdmin', 'Receptionist'])): ?>
        <a href="members.php" class="dashboard-card">
            <div class="card-icon">👥</div>
            <h3>Members</h3>
            <p>View, add, and manage members</p>
        </a>
    <?php endif; ?>

    <a href="trainers.php" class="dashboard-card">
        <div class="card-icon">🏋️</div>
        <h3>Trainers</h3>
        <p>Search and browse trainers</p>
    </a>

    <?php if (in_array($role, ['GymAdmin', 'Receptionist'])): ?>
        <a href="subscriptions.php" class="dashboard-card">
            <div class="card-icon">📋</div>
            <h3>Subscriptions</h3>
            <p>Create and renew subscriptions</p>
        </a>

        <a href="payments.php" class="dashboard-card">
            <div class="card-icon">💳</div>
            <h3>Payments</h3>
            <p>Record and view payments</p>
        </a>
    <?php endif; ?>

    <?php if (in_array($role, ['GymAdmin', 'Receptionist', 'MemberRole'])): ?>
        <a href="assign_trainer.php" class="dashboard-card">
            <div class="card-icon">🤝</div>
            <h3>Assign Trainer</h3>
            <p>Pick or change your trainer</p>
        </a>
    <?php endif; ?>

    <?php if (in_array($role, ['GymAdmin', 'Receptionist'])): ?>
        <a href="reports.php" class="dashboard-card">
            <div class="card-icon">📊</div>
            <h3>Reports</h3>
            <p>Monthly revenue reports</p>
        </a>
    <?php endif; ?>

    <?php if ($role === 'TrainerRole'): ?>
        <a href="my_members.php" class="dashboard-card">
            <div class="card-icon">📋</div>
            <h3>My Members</h3>
            <p>View your assigned members</p>
        </a>
    <?php endif; ?>

    <?php if ($role === 'MemberRole'): ?>
        <a href="my_profile.php" class="dashboard-card">
            <div class="card-icon">👤</div>
            <h3>My Profile</h3>
            <p>View your subscriptions and payments</p>
        </a>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
