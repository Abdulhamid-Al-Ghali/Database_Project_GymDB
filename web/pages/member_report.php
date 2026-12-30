<?php
require_once '../includes/auth.php';
requireRole(['GymAdmin', 'Receptionist']);
require_once '../includes/config.php';
require_once '../includes/header.php';

if (!isset($_GET['id'])) {
    header('Location: members.php');
    exit;
}
$id = (int)$_GET['id'];

// Call sp_GetMemberReport
$stmt = sqlsrv_query($conn, "EXEC sp_GetMemberReport @MemberID=?", [$id]);
?>

<div class="card">
    <h2>Member Report</h2>
    <a href="members.php" class="btn btn-secondary" style="margin-bottom:15px;">← Back to Members</a>

    <?php if ($stmt): ?>
        <?php
        // First result set: Member info
        $member = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        if ($member):
        ?>
        <div class="report-section">
            <h3><?= htmlspecialchars($member['FullName']) ?> (ID: <?= $member['MemberID'] ?>)</h3>
            <table>
                <tr><th>Phone</th><td><?= htmlspecialchars($member['Phone']) ?></td></tr>
                <tr><th>Join Date</th><td><?= $member['JoinDate']->format('Y-m-d') ?></td></tr>
                <tr><th>Weight</th><td><?= $member['Weight'] ?> kg</td></tr>
                <tr><th>Height</th><td><?= $member['Height'] ?> m</td></tr>
            </table>
        </div>

        <?php
        // Move to second result set: Subscriptions
        sqlsrv_next_result($stmt);
        ?>
        <div class="report-section">
            <h3>Subscriptions</h3>
            <table>
                <thead>
                    <tr>
                        <th>Plan</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($sub = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)): ?>
                    <tr>
                        <td><?= htmlspecialchars($sub['PlanName']) ?></td>
                        <td><?= $sub['StartDate']->format('Y-m-d') ?></td>
                        <td><?= $sub['EndDate'] ? $sub['EndDate']->format('Y-m-d') : 'N/A' ?></td>
                        <td>
                            <span class="badge <?= $sub['IsActive'] ? 'badge-success' : 'badge-danger' ?>">
                                <?= $sub['IsActive'] ? 'Active' : 'Expired' ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <?php
        // Move to third result set: Payments
        sqlsrv_next_result($stmt);
        ?>
        <div class="report-section">
            <h3>Payments</h3>
            <table>
                <thead>
                    <tr>
                        <th>Payment ID</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($pay = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)): ?>
                    <tr>
                        <td><?= $pay['PaymentID'] ?></td>
                        <td>$<?= number_format($pay['Amount'], 2) ?></td>
                        <td><?= htmlspecialchars($pay['PaymentMethod']) ?></td>
                        <td><?= $pay['PaymentDate']->format('Y-m-d') ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <?php
        // Move to fourth result set: Trainers
        sqlsrv_next_result($stmt);
        ?>
        <div class="report-section">
            <h3>Assigned Trainers</h3>
            <table>
                <thead>
                    <tr>
                        <th>Trainer ID</th>
                        <th>Name</th>
                        <th>Specialization</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($tr = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)): ?>
                    <tr>
                        <td><?= $tr['TrainerID'] ?></td>
                        <td><?= htmlspecialchars($tr['FullName']) ?></td>
                        <td><?= htmlspecialchars($tr['Specialization']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="alert alert-error">Could not load member report.</div>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
