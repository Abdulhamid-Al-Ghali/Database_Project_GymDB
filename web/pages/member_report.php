<?php
require_once '../includes/auth.php';
requireRole(['GymAdmin', 'Receptionist']);
require_once '../includes/config.php';

if (!isset($_GET['id'])) {
    header('Location: members.php');
    exit;
}
$id = (int)$_GET['id'];
$conn = getConnection();

// Call sp_GetMemberReport
$stmt = $conn ? sqlsrv_query($conn, "EXEC dbo.sp_GetMemberReport @MemberID=?", [$id]) : false;

require_once '../includes/header.php';
?>

<div class="page-header">
    <h1>Member Report</h1>
    <p><a href="members.php" class="btn btn-secondary btn-sm">Back to Members</a></p>
</div>

<div class="card">
    <?php if ($stmt): ?>
        <?php
        // First result set: Member info
        $member = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        if ($member):
        ?>
        <div class="report-section">
            <h3><?= htmlspecialchars($member['FullName']) ?> (ID: <?= $member['MemberID'] ?>)</h3>
            <table>
                <tr><th style="width:140px;">Phone</th><td><?= htmlspecialchars($member['Phone']) ?></td></tr>
                <tr><th>Join Date</th><td><?= $member['JoinDate'] instanceof DateTime ? $member['JoinDate']->format('Y-m-d') : $member['JoinDate'] ?></td></tr>
                <tr><th>Weight</th><td><?= $member['Weight'] ?> kg</td></tr>
                <tr><th>Height</th><td><?= $member['Height'] ?> m</td></tr>
                <tr><th>Total Paid</th><td><strong>$<?= number_format($member['TotalPaid'] ?? 0, 2) ?></strong></td></tr>
            </table>
        </div>

        <?php
        // Second result set: Subscriptions
        sqlsrv_next_result($stmt);
        ?>
        <div class="report-section">
            <h3>Subscriptions</h3>
            <table>
                <thead>
                    <tr>
                        <th>Plan</th>
                        <th>Price</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($sub = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)): ?>
                    <tr>
                        <td><?= htmlspecialchars($sub['PlanName']) ?></td>
                        <td>$<?= number_format($sub['Price'] ?? 0, 2) ?></td>
                        <td><?= $sub['StartDate'] instanceof DateTime ? $sub['StartDate']->format('Y-m-d') : $sub['StartDate'] ?></td>
                        <td><?= $sub['EndDate'] ? ($sub['EndDate'] instanceof DateTime ? $sub['EndDate']->format('Y-m-d') : $sub['EndDate']) : 'N/A' ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <?php
        // Third result set: Payments (no PaymentMethod column)
        sqlsrv_next_result($stmt);
        ?>
        <div class="report-section">
            <h3>Payments</h3>
            <table>
                <thead>
                    <tr>
                        <th>Payment ID</th>
                        <th>Amount</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($pay = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)): ?>
                    <tr>
                        <td><?= $pay['PaymentID'] ?></td>
                        <td>$<?= number_format($pay['Amount'], 2) ?></td>
                        <td><?= $pay['PaymentDate'] instanceof DateTime ? $pay['PaymentDate']->format('Y-m-d') : $pay['PaymentDate'] ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <?php
        // Fourth result set: Trainers (TrainerName, Specialty — NOT FullName)
        sqlsrv_next_result($stmt);
        ?>
        <div class="report-section">
            <h3>Assigned Trainers</h3>
            <table>
                <thead>
                    <tr>
                        <th>Trainer ID</th>
                        <th>Name</th>
                        <th>Specialty</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($tr = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)): ?>
                    <tr>
                        <td><?= $tr['TrainerID'] ?></td>
                        <td><?= htmlspecialchars($tr['TrainerName']) ?></td>
                        <td><?= htmlspecialchars($tr['Specialty']) ?></td>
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
