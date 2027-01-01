<?php
require_once '../includes/auth.php';
requireRole(['GymAdmin', 'Receptionist']);
require_once '../includes/config.php';

// Handle New Subscription
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $stmt = sqlsrv_query($conn, "EXEC dbo.sp_AddSubscription @MemberID=?, @PlanID=?, @StartDate=?", [
            (int)$_POST['member_id'], (int)$_POST['plan_id'], $_POST['start_date']
        ]);
        if ($stmt === false) {
            $errors = sqlsrv_errors();
            $error = $errors[0]['message'] ?? 'Unknown error';
        } else {
            $success = "Subscription created successfully.";
        }
    } elseif ($_POST['action'] === 'renew') {
        $stmt = sqlsrv_query($conn, "EXEC dbo.sp_RenewSubscription @MemberID=?, @PlanID=?, @NewStartDate=?", [
            (int)$_POST['member_id'], (int)$_POST['plan_id'], $_POST['start_date']
        ]);
        if ($stmt === false) {
            $errors = sqlsrv_errors();
            $error = $errors[0]['message'] ?? 'Unknown error';
        } else {
            $success = "Subscription renewed successfully.";
        }
    }
}

// Fetch plans for dropdown
$plans = sqlsrv_query($conn, "SELECT PlanID, PlanName, DurationMonths, Price FROM MembershipPlans ORDER BY PlanID");
$planList = [];
while ($p = sqlsrv_fetch_array($plans, SQLSRV_FETCH_ASSOC)) {
    $planList[] = $p;
}

// Fetch all subscriptions with status
$subs = sqlsrv_query($conn, "
    SELECT s.SubscriptionID, s.MemberID, m.FullName, s.PlanID, p.PlanName,
           s.StartDate, s.EndDate,
           dbo.fn_IsSubscriptionActive(s.SubscriptionID) AS IsActive,
           dbo.fn_GetRemainingDays(s.SubscriptionID) AS RemainingDays
    FROM Subscriptions s
    JOIN Members m ON s.MemberID = m.MemberID
    JOIN MembershipPlans p ON s.PlanID = p.PlanID
    ORDER BY s.StartDate DESC
");

require_once '../includes/header.php';
?>

<div class="page-header">
    <h1>Subscriptions</h1>
    <p>Manage member subscription plans</p>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if (isset($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<!-- New Subscription -->
<div class="card">
    <h2>New Subscription</h2>
    <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="form-row">
            <div class="form-group">
                <label>Member ID</label>
                <input type="number" name="member_id" required>
            </div>
            <div class="form-group">
                <label>Plan</label>
                <select name="plan_id" required>
                    <option value="">-- Select Plan --</option>
                    <?php foreach ($planList as $p): ?>
                        <option value="<?= $p['PlanID'] ?>"><?= htmlspecialchars($p['PlanName']) ?> (<?= $p['DurationMonths'] ?> mo - $<?= number_format($p['Price'], 2) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Start Date</label>
                <input type="date" name="start_date" value="<?= date('Y-m-d') ?>" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Create Subscription</button>
    </form>
</div>

<!-- Renew Subscription -->
<div class="card">
    <h2>Renew Subscription</h2>
    <form method="POST">
        <input type="hidden" name="action" value="renew">
        <div class="form-row">
            <div class="form-group">
                <label>Member ID</label>
                <input type="number" name="member_id" required>
            </div>
            <div class="form-group">
                <label>Plan</label>
                <select name="plan_id" required>
                    <option value="">-- Select Plan --</option>
                    <?php foreach ($planList as $p): ?>
                        <option value="<?= $p['PlanID'] ?>"><?= htmlspecialchars($p['PlanName']) ?> (<?= $p['DurationMonths'] ?> mo - $<?= number_format($p['Price'], 2) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>New Start Date</label>
                <input type="date" name="start_date" value="<?= date('Y-m-d') ?>" required>
            </div>
        </div>
        <button type="submit" class="btn btn-success">Renew Subscription</button>
    </form>
</div>

<!-- Subscriptions List -->
<div class="card">
    <h2>All Subscriptions</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Member</th>
                <th>Plan</th>
                <th>Start</th>
                <th>End</th>
                <th>Status</th>
                <th>Days Left</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = sqlsrv_fetch_array($subs, SQLSRV_FETCH_ASSOC)): ?>
            <tr>
                <td><?= $row['SubscriptionID'] ?></td>
                <td><?= htmlspecialchars($row['FullName']) ?> (#<?= $row['MemberID'] ?>)</td>
                <td><?= htmlspecialchars($row['PlanName']) ?></td>
                <td><?= $row['StartDate'] instanceof DateTime ? $row['StartDate']->format('Y-m-d') : $row['StartDate'] ?></td>
                <td><?= $row['EndDate'] instanceof DateTime ? $row['EndDate']->format('Y-m-d') : ($row['EndDate'] ?? 'N/A') ?></td>
                <td>
                    <span class="badge <?= $row['IsActive'] ? 'badge-success' : 'badge-danger' ?>">
                        <?= $row['IsActive'] ? 'Active' : 'Expired' ?>
                    </span>
                </td>
                <td><?= $row['RemainingDays'] > 0 ? $row['RemainingDays'] . ' days' : 'Expired' ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/footer.php'; ?>
