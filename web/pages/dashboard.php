<?php
require_once '../includes/auth.php';
requireLogin();
$role = getUserRole();
$name = getUserName();
require_once '../includes/config.php';

$conn = getConnection();

// Fetch stats depending on role
$totalMembers = $totalTrainers = $totalRevenue = $activeSubs = null;
$memberInfo = $trainerInfo = null;
$myTrainers = $myMemberCount = null;

if ($conn && in_array($role, ['GymAdmin', 'Receptionist'])) {
    $res = sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM Members");
    if ($res) { $row = sqlsrv_fetch_array($res); $totalMembers = $row['cnt']; }

    $res = sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM Trainers");
    if ($res) { $row = sqlsrv_fetch_array($res); $totalTrainers = $row['cnt']; }

    $res = sqlsrv_query($conn, "SELECT ISNULL(SUM(Amount),0) AS total FROM Payments WHERE MONTH(PaymentDate)=MONTH(GETDATE()) AND YEAR(PaymentDate)=YEAR(GETDATE())");
    if ($res) { $row = sqlsrv_fetch_array($res); $totalRevenue = $row['total']; }

    $res = sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM Subscriptions WHERE dbo.fn_IsSubscriptionActive(SubscriptionID) = 1");
    if ($res) { $row = sqlsrv_fetch_array($res); $activeSubs = $row['cnt']; }
}

if ($conn && $role === 'MemberRole') {
    $uid = getUserID();
    $res = sqlsrv_query($conn, "SELECT m.FullName, m.Phone, m.JoinDate, m.Weight, m.Height FROM Members m WHERE m.MemberID = ?", [$uid]);
    if ($res) { $memberInfo = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC); }

    $myTrainers = [];
    $res = sqlsrv_query($conn, "SELECT t.TrainerName, t.Specialty FROM MemberTrainer mt JOIN Trainers t ON mt.TrainerID = t.TrainerID WHERE mt.MemberID = ?", [$uid]);
    if ($res) { while ($r = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC)) { $myTrainers[] = $r; } }
}

if ($conn && $role === 'TrainerRole') {
    $uid = getUserID();
    $res = sqlsrv_query($conn, "SELECT dbo.fn_GetTrainerMemberCount(?) AS cnt", [$uid]);
    if ($res) { $row = sqlsrv_fetch_array($res); $myMemberCount = $row['cnt']; }

    $res = sqlsrv_query($conn, "SELECT Specialty, Salary FROM Trainers WHERE TrainerID = ?", [$uid]);
    if ($res) { $trainerInfo = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC); }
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
        <div class="stat-value"><?= $activeSubs ?? '—' ?></div>
        <div class="stat-label">Active Subscriptions</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">$<?= $totalRevenue !== null ? number_format($totalRevenue, 2) : '—' ?></div>
        <div class="stat-label">Revenue This Month</div>
    </div>
</div>

<div class="card">
    <h2>Quick Actions</h2>
    <div class="quick-actions">
        <a href="members.php" class="btn btn-primary">Add Member</a>
        <a href="subscriptions.php" class="btn btn-primary">New Subscription</a>
        <a href="payments.php" class="btn btn-primary">Record Payment</a>
        <a href="reports.php" class="btn btn-secondary">View Reports</a>
    </div>
</div>

<?php elseif ($role === 'TrainerRole'): ?>
<div class="stats-row">
    <div class="stat-card">
        <div class="stat-value"><?= $myMemberCount ?? '0' ?></div>
        <div class="stat-label">Assigned Members</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= htmlspecialchars($trainerInfo['Specialty'] ?? '—') ?></div>
        <div class="stat-label">Specialty</div>
    </div>
</div>

<div class="card">
    <h2>Quick Actions</h2>
    <div class="quick-actions">
        <a href="my_members.php" class="btn btn-primary">View My Members</a>
        <a href="trainers.php" class="btn btn-secondary">All Trainers</a>
    </div>
</div>

<?php elseif ($role === 'MemberRole'): ?>
<div class="stats-row">
    <?php if ($memberInfo): ?>
    <div class="stat-card">
        <div class="stat-value"><?= $memberInfo['Weight'] ?> kg</div>
        <div class="stat-label">Weight</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= $memberInfo['Height'] ?> m</div>
        <div class="stat-label">Height</div>
    </div>
    <?php endif; ?>
    <div class="stat-card">
        <div class="stat-value"><?= count($myTrainers) ?></div>
        <div class="stat-label">My Trainers</div>
    </div>
</div>

<?php if (!empty($myTrainers)): ?>
<div class="card">
    <h2>My Trainers</h2>
    <table>
        <thead><tr><th>Name</th><th>Specialty</th></tr></thead>
        <tbody>
        <?php foreach ($myTrainers as $t): ?>
            <tr>
                <td><?= htmlspecialchars($t['TrainerName']) ?></td>
                <td><?= htmlspecialchars($t['Specialty']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
<div class="card">
    <h2>No Trainer Yet</h2>
    <p>You haven't been assigned a trainer. Head to <a href="assign_trainer.php">Pick a Trainer</a> to get started.</p>
</div>
<?php endif; ?>

<div class="card">
    <h2>Quick Actions</h2>
    <div class="quick-actions">
        <a href="my_profile.php" class="btn btn-primary">My Profile</a>
        <a href="assign_trainer.php" class="btn btn-primary">Pick a Trainer</a>
        <a href="trainers.php" class="btn btn-secondary">Browse Trainers</a>
    </div>
</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
