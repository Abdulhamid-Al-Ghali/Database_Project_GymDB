<?php
require_once '../includes/auth.php';
requireRole(['MemberRole']);
require_once '../includes/config.php';

$memberID = getUserID();
$conn = getConnection();

// Fetch member info
$stmt = sqlsrv_query($conn, "SELECT MemberID, FullName, Phone, JoinDate, Weight, Height FROM Members WHERE MemberID = ?", [$memberID]);
$member = $stmt ? sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC) : null;

// Fetch subscriptions
$subs = sqlsrv_query($conn, "
    SELECT s.SubscriptionID, p.PlanName, s.StartDate, s.EndDate,
           dbo.fn_IsSubscriptionActive(s.SubscriptionID) AS IsActive,
           dbo.fn_GetRemainingDays(s.SubscriptionID) AS RemainingDays
    FROM Subscriptions s
    JOIN MembershipPlans p ON s.PlanID = p.PlanID
    WHERE s.MemberID = ?
    ORDER BY s.StartDate DESC
", [$memberID]);

// Fetch total payments
$payStmt = sqlsrv_query($conn, "SELECT dbo.fn_GetTotalPayments(?) AS Total", [$memberID]);
$payRow = $payStmt ? sqlsrv_fetch_array($payStmt, SQLSRV_FETCH_ASSOC) : null;
$totalPaid = $payRow['Total'] ?? 0;

// Fetch trainers (CORRECT columns: TrainerName, Specialty)
$trainers = sqlsrv_query($conn, "
    SELECT t.TrainerID, t.TrainerName, t.Specialty
    FROM Trainers t
    JOIN MemberTrainer mt ON t.TrainerID = mt.TrainerID
    WHERE mt.MemberID = ?
    ORDER BY t.TrainerName
", [$memberID]);

require_once '../includes/header.php';
?>

<div class="page-header">
    <h1>My Profile</h1>
    <p>Your membership details at a glance</p>
</div>

<?php if ($member): ?>
<div class="card">
    <h2>Personal Info</h2>
    <table>
        <tr><th style="width:140px;">Member ID</th><td><?= $member['MemberID'] ?></td></tr>
        <tr><th>Name</th><td><?= htmlspecialchars($member['FullName']) ?></td></tr>
        <tr><th>Phone</th><td><?= htmlspecialchars($member['Phone']) ?></td></tr>
        <tr><th>Join Date</th><td><?= $member['JoinDate'] instanceof DateTime ? $member['JoinDate']->format('Y-m-d') : $member['JoinDate'] ?></td></tr>
        <tr><th>Weight</th><td><?= $member['Weight'] ?> kg</td></tr>
        <tr><th>Height</th><td><?= $member['Height'] ?> m</td></tr>
        <tr><th>Total Paid</th><td><strong>$<?= number_format($totalPaid, 2) ?></strong></td></tr>
    </table>
</div>

<div class="card">
    <h2>My Subscriptions</h2>
    <table>
        <thead>
            <tr>
                <th>Plan</th>
                <th>Start</th>
                <th>End</th>
                <th>Status</th>
                <th>Days Left</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($subs): ?>
            <?php while ($s = sqlsrv_fetch_array($subs, SQLSRV_FETCH_ASSOC)): ?>
            <tr>
                <td><?= htmlspecialchars($s['PlanName']) ?></td>
                <td><?= $s['StartDate'] instanceof DateTime ? $s['StartDate']->format('Y-m-d') : $s['StartDate'] ?></td>
                <td><?= $s['EndDate'] ? ($s['EndDate'] instanceof DateTime ? $s['EndDate']->format('Y-m-d') : $s['EndDate']) : 'N/A' ?></td>
                <td>
                    <span class="badge <?= $s['IsActive'] ? 'badge-success' : 'badge-danger' ?>">
                        <?= $s['IsActive'] ? 'Active' : 'Expired' ?>
                    </span>
                </td>
                <td><?= $s['RemainingDays'] > 0 ? $s['RemainingDays'] . ' days' : 'Expired' ?></td>
            </tr>
            <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <h2>My Trainers</h2>
    <table>
        <thead>
            <tr>
                <th>Trainer</th>
                <th>Specialty</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($trainers): ?>
            <?php while ($t = sqlsrv_fetch_array($trainers, SQLSRV_FETCH_ASSOC)): ?>
            <tr>
                <td><?= htmlspecialchars($t['TrainerName']) ?></td>
                <td><?= htmlspecialchars($t['Specialty']) ?></td>
            </tr>
            <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
    <div class="alert alert-error">Could not load your profile. Contact an administrator.</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
