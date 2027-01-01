<?php
require_once '../includes/auth.php';
requireLogin();
$role = getUserRole();
$name = getUserName();
require_once '../includes/config.php';

$conn = getConnection();

// Fetch quick stats for admin/receptionist
$totalMembers = $totalTrainers = $totalRevenue = null;
if ($conn && in_array($role, ['GymAdmin', 'Receptionist'])) {
    $res = sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM Members");
    if ($res) { $row = sqlsrv_fetch_array($res); $totalMembers = $row['cnt']; }

    $res = sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM Trainers");
    if ($res) { $row = sqlsrv_fetch_array($res); $totalTrainers = $row['cnt']; }

    $res = sqlsrv_query($conn, "SELECT ISNULL(SUM(Amount),0) AS total FROM Payments WHERE MONTH(PaymentDate)=MONTH(GETDATE()) AND YEAR(PaymentDate)=YEAR(GETDATE())");
    if ($res) { $row = sqlsrv_fetch_array($res); $totalRevenue = $row['total']; }
}

require_once '../includes/header.php';
?>

<div class="welcome-banner">
    <h1>Welcome back, <?= htmlspecialchars($name) ?></h1>
    <p>Iron Pulse Gym Management System</p>
    <span class="role-badge"><?= htmlspecialchars($role) ?></span>
</div>

<?php if (in_array($role, ['GymAdmin', 'Receptionist'])): ?>
<div class="stats-row">
    <div class="stat-card">
        <div class="stat-value"><?= $totalMembers ?? '—' ?></div>
        <div class="stat-label">Total Members</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= $totalTrainers ?? '—' ?></div>
        <div class="stat-label">Trainers</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">$<?= $totalRevenue !== null ? number_format($totalRevenue, 2) : '—' ?></div>
        <div class="stat-label">Revenue This Month</div>
    </div>
</div>
<?php endif; ?>

<?php if ($role === 'GymAdmin'): ?>
<div class="card">
    <h2>Admin Panel</h2>
    <p>Use the navigation above to manage members, trainers, subscriptions, payments, and view reports.</p>
</div>
<?php elseif ($role === 'Receptionist'): ?>
<div class="card">
    <h2>Reception Desk</h2>
    <p>Register new members, manage subscriptions, record payments, and assign trainers from the navigation.</p>
</div>
<?php elseif ($role === 'TrainerRole'): ?>
<div class="card">
    <h2>Trainer Dashboard</h2>
    <p>View your assigned members and their details from <a href="my_members.php">My Members</a>.</p>
</div>
<?php elseif ($role === 'MemberRole'): ?>
<div class="card">
    <h2>Member Dashboard</h2>
    <p>Check your subscription status, payment history, and assigned trainer from <a href="my_profile.php">My Profile</a>.</p>
</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
