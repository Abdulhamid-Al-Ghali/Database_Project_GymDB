<?php
require_once '../includes/auth.php';
requireRole(['GymAdmin', 'Receptionist', 'MemberRole']);
require_once '../includes/config.php';

$role = getUserRole();
$conn = getConnection();

// Handle Assign
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'assign') {
        $memberID = ($role === 'MemberRole') ? getUserID() : (int)$_POST['member_id'];
        $stmt = sqlsrv_query($conn, "EXEC dbo.sp_AssignTrainer @MemberID=?, @TrainerID=?", [
            $memberID, (int)$_POST['trainer_id']
        ]);
        if ($stmt === false) {
            $error = getSqlError();
        } else {
            // Consume any info messages from the SP so they don't leak into output
            while (sqlsrv_next_result($stmt)) {}
            $success = "Trainer assigned successfully.";
        }
    } elseif ($_POST['action'] === 'unassign') {
        $memberID = ($role === 'MemberRole') ? getUserID() : (int)$_POST['member_id'];
        $stmt = sqlsrv_query($conn, "EXEC dbo.sp_UnassignTrainer @MemberID=?, @TrainerID=?", [
            $memberID, (int)$_POST['trainer_id']
        ]);
        if ($stmt === false) {
            $error = getSqlError();
        } else {
            while (sqlsrv_next_result($stmt)) {}
            $success = "Trainer unassigned successfully.";
        }
    }
}

// Get available trainers (CORRECT column names: TrainerName, Specialty)
$trainersStmt = sqlsrv_query($conn, "SELECT TrainerID, TrainerName, Specialty FROM Trainers ORDER BY TrainerName");
$trainerList = [];
while ($t = sqlsrv_fetch_array($trainersStmt, SQLSRV_FETCH_ASSOC)) {
    $trainerList[] = $t;
}

// Get current assignments
if ($role === 'MemberRole') {
    $assignments = sqlsrv_query($conn, "
        SELECT mt.MemberID, m.FullName AS MemberName, mt.TrainerID, t.TrainerName, t.Specialty
        FROM MemberTrainer mt
        JOIN Members m ON mt.MemberID = m.MemberID
        JOIN Trainers t ON mt.TrainerID = t.TrainerID
        WHERE mt.MemberID = ?
        ORDER BY t.TrainerName
    ", [getUserID()]);
} else {
    $assignments = sqlsrv_query($conn, "
        SELECT mt.MemberID, m.FullName AS MemberName, mt.TrainerID, t.TrainerName, t.Specialty
        FROM MemberTrainer mt
        JOIN Members m ON mt.MemberID = m.MemberID
        JOIN Trainers t ON mt.TrainerID = t.TrainerID
        ORDER BY m.FullName, t.TrainerName
    ");
}

require_once '../includes/header.php';
?>

<div class="page-header">
    <h1><?= $role === 'MemberRole' ? 'Pick a Trainer' : 'Assign Trainer' ?></h1>
    <p><?= $role === 'MemberRole' ? 'Choose a trainer to work with' : 'Assign trainers to members' ?></p>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if (isset($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="card">
    <h2><?= $role === 'MemberRole' ? 'Pick a Trainer' : 'Assign Trainer to Member' ?></h2>
    <form method="POST">
        <input type="hidden" name="action" value="assign">
        <div class="form-row">
            <?php if ($role !== 'MemberRole'): ?>
            <div class="form-group">
                <label>Member ID</label>
                <input type="number" name="member_id" required>
            </div>
            <?php endif; ?>
            <div class="form-group">
                <label>Trainer</label>
                <select name="trainer_id" required>
                    <option value="">Select a trainer</option>
                    <?php foreach ($trainerList as $t): ?>
                        <option value="<?= $t['TrainerID'] ?>"><?= htmlspecialchars($t['TrainerName']) ?> — <?= htmlspecialchars($t['Specialty']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button type="submit" class="btn btn-primary" style="margin-top:8px;">Assign Trainer</button>
    </form>
</div>

<div class="card">
    <h2><?= $role === 'MemberRole' ? 'My Trainers' : 'All Assignments' ?></h2>
    <table>
        <thead>
            <tr>
                <?php if ($role !== 'MemberRole'): ?>
                    <th>Member ID</th>
                    <th>Member</th>
                <?php endif; ?>
                <th>Trainer ID</th>
                <th>Trainer</th>
                <th>Specialty</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($assignments): ?>
            <?php while ($row = sqlsrv_fetch_array($assignments, SQLSRV_FETCH_ASSOC)): ?>
            <tr>
                <?php if ($role !== 'MemberRole'): ?>
                    <td><?= $row['MemberID'] ?></td>
                    <td><?= htmlspecialchars($row['MemberName']) ?></td>
                <?php endif; ?>
                <td><?= $row['TrainerID'] ?></td>
                <td><?= htmlspecialchars($row['TrainerName']) ?></td>
                <td><?= htmlspecialchars($row['Specialty']) ?></td>
                <td>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="action" value="unassign">
                        <?php if ($role !== 'MemberRole'): ?>
                            <input type="hidden" name="member_id" value="<?= $row['MemberID'] ?>">
                        <?php endif; ?>
                        <input type="hidden" name="trainer_id" value="<?= $row['TrainerID'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Unassign this trainer?')">Unassign</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/footer.php'; ?>
