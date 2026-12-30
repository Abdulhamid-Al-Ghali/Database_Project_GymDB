<?php
require_once '../includes/auth.php';
requireRole(['GymAdmin', 'Receptionist']);
require_once '../includes/config.php';
require_once '../includes/header.php';

// Handle Add Member form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $params = [
        [$_POST['member_id'], SQLSRV_PARAM_IN, null, SQLSRV_SQLTYPE_INT],
        [$_POST['full_name']],
        [$_POST['phone']],
        [$_POST['join_date']],
        [(float)$_POST['weight']],
        [(float)$_POST['height']]
    ];
    $stmt = sqlsrv_query($conn, "EXEC sp_AddMember @MemberID=?, @FullName=?, @Phone=?, @JoinDate=?, @Weight=?, @Height=?", [
        (int)$_POST['member_id'], $_POST['full_name'], $_POST['phone'], $_POST['join_date'], (float)$_POST['weight'], (float)$_POST['height']
    ]);
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        $error = $errors[0]['message'] ?? 'Unknown error';
    } else {
        $success = "Member added successfully.";
    }
}

// Handle Delete
if (isset($_GET['delete']) && getUserRole() === 'GymAdmin') {
    $delID = (int)$_GET['delete'];
    $stmt = sqlsrv_query($conn, "EXEC sp_DeleteMember @MemberID=?", [$delID]);
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        $error = $errors[0]['message'] ?? 'Unknown error';
    } else {
        $success = "Member deleted successfully.";
    }
}

// Fetch all members
$members = sqlsrv_query($conn, "SELECT MemberID, FullName, Phone, JoinDate, Weight, Height FROM Members ORDER BY MemberID");
?>

<?php if (isset($error)): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if (isset($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<!-- Add Member Form -->
<div class="card">
    <h2>Add New Member</h2>
    <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="form-row">
            <div class="form-group">
                <label>Member ID</label>
                <input type="number" name="member_id" required>
            </div>
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Phone</label>
                <input type="text" name="phone" required>
            </div>
            <div class="form-group">
                <label>Join Date</label>
                <input type="date" name="join_date" required value="<?= date('Y-m-d') ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Weight (kg)</label>
                <input type="number" name="weight" step="0.01" required>
            </div>
            <div class="form-group">
                <label>Height (m)</label>
                <input type="number" name="height" step="0.01" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Add Member</button>
    </form>
</div>

<!-- Members List -->
<div class="card">
    <h2>All Members</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Phone</th>
                <th>Join Date</th>
                <th>Weight</th>
                <th>Height</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = sqlsrv_fetch_array($members, SQLSRV_FETCH_ASSOC)): ?>
            <tr>
                <td><?= $row['MemberID'] ?></td>
                <td><?= htmlspecialchars($row['FullName']) ?></td>
                <td><?= htmlspecialchars($row['Phone']) ?></td>
                <td><?= $row['JoinDate']->format('Y-m-d') ?></td>
                <td><?= $row['Weight'] ?> kg</td>
                <td><?= $row['Height'] ?> m</td>
                <td>
                    <a href="member_edit.php?id=<?= $row['MemberID'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                    <a href="member_report.php?id=<?= $row['MemberID'] ?>" class="btn btn-success btn-sm">Report</a>
                    <?php if (getUserRole() === 'GymAdmin'): ?>
                        <a href="members.php?delete=<?= $row['MemberID'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure? This will delete the member and all related records.')">Delete</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/footer.php'; ?>
