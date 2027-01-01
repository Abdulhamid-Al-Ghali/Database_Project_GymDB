<?php
require_once '../includes/auth.php';
requireRole(['GymAdmin', 'Receptionist']);
require_once '../includes/config.php';

$conn = getConnection();

// Handle Record Payment (sp_RecordPayment takes @PaymentID, @MemberID, @Amount, @PaymentDate)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $conn) {
    // Auto-generate PaymentID
    $maxStmt = sqlsrv_query($conn, "SELECT ISNULL(MAX(PaymentID),0)+1 AS NextID FROM Payments");
    $nextID = 1;
    if ($maxStmt) {
        $r = sqlsrv_fetch_array($maxStmt, SQLSRV_FETCH_ASSOC);
        $nextID = $r['NextID'];
    }

    $stmt = sqlsrv_query($conn, "EXEC dbo.sp_RecordPayment @PaymentID=?, @MemberID=?, @Amount=?, @PaymentDate=?", [
        $nextID, (int)$_POST['member_id'], (float)$_POST['amount'], date('Y-m-d')
    ]);
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        $error = $errors[0]['message'] ?? 'Unknown error';
    } else {
        $success = "Payment recorded successfully.";
    }
}

// Fetch recent payments (no PaymentMethod column in Payments table)
$payments = $conn ? sqlsrv_query($conn, "
    SELECT p.PaymentID, p.MemberID, m.FullName, p.Amount, p.PaymentDate
    FROM Payments p
    JOIN Members m ON p.MemberID = m.MemberID
    ORDER BY p.PaymentDate DESC
") : false;

require_once '../includes/header.php';
?>

<div class="page-header">
    <h1>Payments</h1>
    <p>Record and view payment history</p>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if (isset($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="card">
    <h2>Record Payment</h2>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label>Member ID</label>
                <input type="number" name="member_id" required>
            </div>
            <div class="form-group">
                <label>Amount ($)</label>
                <input type="number" name="amount" step="0.01" min="0.01" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary" style="margin-top:8px;">Record Payment</button>
    </form>
</div>

<div class="card">
    <h2>Payment History</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Member</th>
                <th>Amount</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($payments): ?>
            <?php while ($row = sqlsrv_fetch_array($payments, SQLSRV_FETCH_ASSOC)): ?>
            <tr>
                <td><?= $row['PaymentID'] ?></td>
                <td><?= htmlspecialchars($row['FullName']) ?> (#<?= $row['MemberID'] ?>)</td>
                <td>$<?= number_format($row['Amount'], 2) ?></td>
                <td><?= $row['PaymentDate'] instanceof DateTime ? $row['PaymentDate']->format('Y-m-d') : $row['PaymentDate'] ?></td>
            </tr>
            <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/footer.php'; ?>
