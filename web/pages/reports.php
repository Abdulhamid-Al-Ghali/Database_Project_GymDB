<?php
require_once '../includes/auth.php';
requireRole(['GymAdmin', 'Receptionist']);
require_once '../includes/config.php';

$conn = getConnection();

$selectedYear = date('Y');
$selectedMonth = date('m');

if (isset($_GET['year']) && isset($_GET['month'])) {
    $selectedYear = (int)$_GET['year'];
    $selectedMonth = (int)$_GET['month'];
}

$revenue = 0;
$memberCount = 0;
$activeSubs = 0;
$trainerCount = 0;
$totalPayments = 0;

if ($conn) {
    $stmt = sqlsrv_query($conn, "SELECT dbo.fn_GetMonthlyRevenue(?, ?) AS Revenue", [$selectedYear, $selectedMonth]);
    if ($stmt) { $row = sqlsrv_fetch_array($stmt); $revenue = $row['Revenue'] ?? 0; }

    $stmt = sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM Members");
    if ($stmt) { $row = sqlsrv_fetch_array($stmt); $memberCount = $row['cnt']; }

    $stmt = sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM Subscriptions WHERE EndDate >= GETDATE()");
    if ($stmt) { $row = sqlsrv_fetch_array($stmt); $activeSubs = $row['cnt']; }

    $stmt = sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM Trainers");
    if ($stmt) { $row = sqlsrv_fetch_array($stmt); $trainerCount = $row['cnt']; }

    $stmt = sqlsrv_query($conn, "SELECT COUNT(*) AS cnt FROM Payments WHERE YEAR(PaymentDate) = ? AND MONTH(PaymentDate) = ?", [$selectedYear, $selectedMonth]);
    if ($stmt) { $row = sqlsrv_fetch_array($stmt); $totalPayments = $row['cnt']; }
}

$months = ['January','February','March','April','May','June','July','August','September','October','November','December'];

require_once '../includes/header.php';
?>

<div class="page-header">
    <h1>Reports</h1>
    <p>Revenue and gym statistics</p>
</div>

<div class="stats-row">
    <div class="stat-card">
        <div class="stat-value"><?= $memberCount ?></div>
        <div class="stat-label">Total Members</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= $activeSubs ?></div>
        <div class="stat-label">Active Subscriptions</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= $trainerCount ?></div>
        <div class="stat-label">Trainers</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= $totalPayments ?></div>
        <div class="stat-label">Payments This Month</div>
    </div>
</div>

<div class="card">
    <h2>Monthly Revenue</h2>
    <form method="GET" class="search-form" style="margin-bottom:24px;">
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
        <button type="submit" class="btn btn-primary">Get Report</button>
    </form>

    <div class="revenue-display">
        <div class="month"><?= $months[$selectedMonth - 1] ?> <?= $selectedYear ?></div>
        <div class="amount">$<?= number_format($revenue, 2) ?></div>
        <div class="label">Total Revenue</div>
    </div>
</div>

<div class="card">
    <h2>Payment Audit Log</h2>
    <?php
    $logs = $conn ? sqlsrv_query($conn, "
        SELECT pl.PaymentLogID, pl.PaymentID, pl.MemberID, m.FullName, pl.Amount, pl.LogDate
        FROM PaymentLog pl
        JOIN Members m ON pl.MemberID = m.MemberID
        ORDER BY pl.LogDate DESC
    ") : false;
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
                    <td><?= $log['LogDate'] instanceof DateTime ? $log['LogDate']->format('Y-m-d H:i:s') : $log['LogDate'] ?></td>
                </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/footer.php'; ?>
