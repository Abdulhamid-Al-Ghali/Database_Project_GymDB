<?php
require_once '../includes/auth.php';
requireRole(['GymAdmin', 'Receptionist']);
require_once '../includes/config.php';

// Handle Add Member form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $memberID = (int)$_POST['member_id'];
    $fullName = $_POST['full_name'];
    $stmt = sqlsrv_query($conn, "EXEC dbo.sp_AddMember @MemberID=?, @FullName=?, @Phone=?, @JoinDate=?, @Weight=?, @Height=?", [
        $memberID, $fullName, $_POST['phone'], $_POST['join_date'], (float)$_POST['weight'], (float)$_POST['height']
    ]);
    if ($stmt === false) {
        $error = getSqlError();
    } else {
        // Auto-create a login account for this member
        $username = strtolower(trim($fullName));
        $password = strtolower(trim($fullName)) . '123';
        $userStmt = sqlsrv_query($conn, "EXEC dbo.sp_RegisterUser @Username=?, @Password=?, @FullName=?, @Role='MemberRole', @LinkedID=?", [
            $username, $password, $fullName, $memberID
        ]);
        if ($userStmt !== false) {
            $success = "Member added. Login: username <strong>" . htmlspecialchars($username) . "</strong>, password <strong>" . htmlspecialchars($password) . "</strong>";
        } else {
            $success = "Member added, but login account could not be created: " . getSqlError();
        }
    }
}

// Handle Delete
if (isset($_GET['delete']) && getUserRole() === 'GymAdmin') {
    $delID = (int)$_GET['delete'];
    // Also remove their login account
    sqlsrv_query($conn, "DELETE FROM Users WHERE LinkedID = ? AND Role = 'MemberRole'", [$delID]);
    $stmt = sqlsrv_query($conn, "EXEC dbo.sp_DeleteMember @MemberID=?", [$delID]);
    if ($stmt === false) {
        $error = getSqlError();
    } else {
        $success = "Member and their login account deleted.";
    }
}

// Fetch all members
$members = sqlsrv_query($conn, "SELECT MemberID, FullName, Phone, JoinDate, Weight, Height FROM Members ORDER BY MemberID");

require_once '../includes/header.php';
?>

<div class="page-header">
    <h1>Members</h1>
    <p>Register and manage gym members</p>
</div>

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
                <td><?= $row['JoinDate'] instanceof DateTime ? $row['JoinDate']->format('Y-m-d') : $row['JoinDate'] ?></td>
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
