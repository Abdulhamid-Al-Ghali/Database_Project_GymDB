<?php
require_once '../includes/auth.php';
requireRole(['GymAdmin', 'Receptionist']);
require_once '../includes/config.php';
require_once '../includes/header.php';

$revenue = null;
$selectedYear = date('Y');
$selectedMonth = date('m');

if (isset($_GET['year']) && isset($_GET['month'])) {
    $selectedYear = (int)$_GET['year'];
    $selectedMonth = (int)$_GET['month'];
}

// Get monthly revenue
$stmt = sqlsrv_query($conn, "SELECT dbo.fn_GetMonthlyRevenue(?, ?) AS Revenue", [$selectedYear, $selectedMonth]);
if ($stmt) {
    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    $revenue = $row['Revenue'] ?? 0;
}

// Get total members
$memberCount = 0;
$stmt = sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM Members");
if ($stmt) {
    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    $memberCount = $row['cnt'];
}

// Active subscriptions
$activeSubs = 0;
$stmt = sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM Subscriptions WHERE EndDate >= GETDATE()");
if ($stmt) {
    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    $activeSubs = $row['cnt'];
}

// Total trainers
$trainerCount = 0;
$stmt = sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM Trainers");
if ($stmt) {
    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    $trainerCount = $row['cnt'];
}

// Get total payments for the selected month
$totalPayments = 0;
$stmt = sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM Payments WHERE YEAR(PaymentDate) = ? AND MONTH(PaymentDate) = ?", [$selectedYear, $selectedMonth]);
if ($stmt) {
    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    $totalPayments = $row['cnt'];
}

$months = ['January','February','March','April','May','June','July','August','September','October','November','December'];
?>

<div class="dashboard-grid">
    <div class="dashboard-card">
        <div class="card-icon">👥</div>
        <h3><?= $memberCount ?></h3>
        <p>Total Members</p>
    </div>
    <div class="dashboard-card">
        <div class="card-icon">📋</div>
        <h3><?= $activeSubs ?></h3>
        <p>Active Subscriptions</p>
    </div>
    <div class="dashboard-card">
        <div class="card-icon">🏋️</div>
        <h3><?= $trainerCount ?></h3>
        <p>Trainers</p>
    </div>
    <div class="dashboard-card">
        <div class="card-icon">💳</div>
        <h3><?= $totalPayments ?></h3>
        <p>Payments This Month</p>
    </div>
</div>

<!-- Monthly Revenue -->
<div class="card">
    <h2>Monthly Revenue Report</h2>
    <form method="GET" class="search-form">
        <div class="form-row">
            <div class="form-group">
                <label>Year</label>
                <input type="number" name="year" value="<?= $selectedYear ?>" min="2020" max="2030">
            </div>
            <div class="form-group">
                <label>Month</label>
                <select name="month">
                    <?php for ($i = 1; $i <= 12; $i++): ?>
                        <option value="<?= $i ?>" <?= $i == $selectedMonth ? 'selected' : '' ?>><?= $months[$i-1] ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="form-group" style="align-self:flex-end;">
                <button type="submit" class="btn btn-primary">Get Report</button>
            </div>
        </div>
    </form>

    <div style="text-align:center; padding:30px 0;">
        <h3 style="color: var(--text-secondary);"><?= $months[$selectedMonth - 1] ?> <?= $selectedYear ?></h3>
        <p style="font-size:3rem; font-weight:bold; color: var(--accent);">$<?= number_format($revenue, 2) ?></p>
        <p style="color: var(--text-secondary);">Total Revenue</p>
    </div>
</div>

<!-- Payment Log (audit trail) -->
<div class="card">
    <h2>Payment Audit Log</h2>
    <?php
    $logs = sqlsrv_query($conn, "
        SELECT pl.PaymentLogID, pl.PaymentID, pl.MemberID, m.FullName, pl.Amount, pl.LogDate
        FROM PaymentLog pl
        JOIN Members m ON pl.MemberID = m.MemberID
        ORDER BY pl.LogDate DESC
    ");
    ?>
    <table>
        <thead>
            <tr>
                <th>Log ID</th>
                <th>Payment ID</th>
                <th>Member</th>
                <th>Amount</th>
                <th>Logged At</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($logs): ?>
                <?php while ($log = sqlsrv_fetch_array($logs, SQLSRV_FETCH_ASSOC)): ?>
                <tr>
                    <td><?= $log['PaymentLogID'] ?></td>
                    <td><?= $log['PaymentID'] ?></td>
                    <td><?= htmlspecialchars($log['FullName']) ?> (#<?= $log['MemberID'] ?>)</td>
                    <td>$<?= number_format($log['Amount'], 2) ?></td>
                    <td><?= $log['LogDate']->format('Y-m-d H:i:s') ?></td>
                </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/footer.php'; ?>
