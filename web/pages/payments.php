<?php
require_once '../includes/auth.php';
requireRole(['GymAdmin', 'Receptionist']);
require_once '../includes/config.php';
require_once '../includes/header.php';

// Handle Record Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = sqlsrv_query($conn, "EXEC sp_RecordPayment @MemberID=?, @Amount=?, @PaymentMethod=?", [
        (int)$_POST['member_id'], (float)$_POST['amount'], $_POST['payment_method']
    ]);
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        $error = $errors[0]['message'] ?? 'Unknown error';
    } else {
        $success = "Payment recorded successfully.";
    }
}

// Fetch recent payments
$payments = sqlsrv_query($conn, "
    SELECT p.PaymentID, p.MemberID, m.FullName, p.Amount, p.PaymentMethod, p.PaymentDate
    FROM Payments p
    JOIN Members m ON p.MemberID = m.MemberID
    ORDER BY p.PaymentDate DESC
");
?>

<?php if (isset($error)): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if (isset($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<!-- Record Payment -->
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
            <div class="form-group">
                <label>Payment Method</label>
                <select name="payment_method" required>
                    <option value="Cash">Cash</option>
                    <option value="Credit Card">Credit Card</option>
                    <option value="Debit Card">Debit Card</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                </select>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Record Payment</button>
    </form>
</div>

<!-- Payments List -->
<div class="card">
    <h2>Payment History</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Member</th>
                <th>Amount</th>
                <th>Method</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = sqlsrv_fetch_array($payments, SQLSRV_FETCH_ASSOC)): ?>
            <tr>
                <td><?= $row['PaymentID'] ?></td>
                <td><?= htmlspecialchars($row['FullName']) ?> (#<?= $row['MemberID'] ?>)</td>
                <td>$<?= number_format($row['Amount'], 2) ?></td>
                <td><?= htmlspecialchars($row['PaymentMethod']) ?></td>
                <td><?= $row['PaymentDate']->format('Y-m-d') ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/footer.php'; ?>
