<?php
require_once '../includes/auth.php';
requireRole(['GymAdmin', 'Receptionist']);
require_once '../includes/config.php';

if (!isset($_GET['id'])) {
    header('Location: members.php');
    exit;
}
$id = (int)$_GET['id'];

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = sqlsrv_query($conn, "EXEC dbo.sp_UpdateMember @MemberID=?, @FullName=?, @Phone=?, @Weight=?, @Height=?", [
        $id, $_POST['full_name'], $_POST['phone'], (float)$_POST['weight'], (float)$_POST['height']
    ]);
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        $error = $errors[0]['message'] ?? 'Unknown error';
    } else {
        $success = "Member updated successfully.";
    }
}

// Fetch member
$stmt = sqlsrv_query($conn, "SELECT MemberID, FullName, Phone, JoinDate, Weight, Height FROM Members WHERE MemberID = ?", [$id]);
$member = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

if (!$member) {
    header('Location: members.php');
    exit;
}

require_once '../includes/header.php';
?>

<div class="page-header">
    <h1>Edit Member</h1>
    <p>Update member information</p>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if (isset($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="card">
    <h2>Edit Member #<?= $member['MemberID'] ?></h2>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" value="<?= htmlspecialchars($member['FullName']) ?>" required>
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="text" name="phone" value="<?= htmlspecialchars($member['Phone']) ?>" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Weight (kg)</label>
                <input type="number" name="weight" step="0.01" value="<?= $member['Weight'] ?>" required>
            </div>
            <div class="form-group">
                <label>Height (m)</label>
                <input type="number" name="height" step="0.01" value="<?= $member['Height'] ?>" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Update Member</button>
        <a href="members.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>
