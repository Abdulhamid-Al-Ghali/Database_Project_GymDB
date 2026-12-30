<?php
require_once '../includes/auth.php';
requireLogin();
require_once '../includes/config.php';
require_once '../includes/header.php';

$role = getUserRole();

// Handle Add Trainer (Admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add' && $role === 'GymAdmin') {
    $stmt = sqlsrv_query($conn, "EXEC sp_AddTrainer @TrainerID=?, @FullName=?, @Specialization=?, @Phone=?, @Salary=?", [
        (int)$_POST['trainer_id'], $_POST['full_name'], $_POST['specialization'], $_POST['phone'], (float)$_POST['salary']
    ]);
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        $error = $errors[0]['message'] ?? 'Unknown error';
    } else {
        $success = "Trainer added successfully.";
    }
}

// Search trainers
$searchSpec = '';
$trainers = null;
if (isset($_GET['specialization']) && $_GET['specialization'] !== '') {
    $searchSpec = $_GET['specialization'];
    $trainers = sqlsrv_query($conn, "EXEC sp_SearchTrainers @Specialization=?", [$searchSpec]);
} else {
    // Show all trainers
    if ($role === 'GymAdmin') {
        $trainers = sqlsrv_query($conn, "SELECT TrainerID, FullName, Specialization, Phone, Salary FROM Trainers ORDER BY TrainerID");
    } else {
        $trainers = sqlsrv_query($conn, "SELECT TrainerID, FullName, Specialization, Phone FROM Trainers ORDER BY TrainerID");
    }
}
?>

<?php if (isset($error)): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if (isset($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<?php if ($role === 'GymAdmin'): ?>
<!-- Add Trainer Form -->
<div class="card">
    <h2>Add New Trainer</h2>
    <form method="POST">
        <input type="hidden" name="action" value="add">
        <div class="form-row">
            <div class="form-group">
                <label>Trainer ID</label>
                <input type="number" name="trainer_id" required>
            </div>
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Specialization</label>
                <input type="text" name="specialization" required>
            </div>
            <div class="form-group">
                <label>Phone</label>
                <input type="text" name="phone" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Salary</label>
                <input type="number" name="salary" step="0.01" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Add Trainer</button>
    </form>
</div>
<?php endif; ?>

<!-- Search -->
<div class="card">
    <h2>Search Trainers</h2>
    <form method="GET" class="search-form">
        <div class="form-row">
            <div class="form-group" style="flex:3">
                <input type="text" name="specialization" placeholder="Search by specialization..." value="<?= htmlspecialchars($searchSpec) ?>">
            </div>
            <div class="form-group" style="flex:1">
                <button type="submit" class="btn btn-primary">Search</button>
                <?php if ($searchSpec): ?>
                    <a href="trainers.php" class="btn btn-secondary">Clear</a>
                <?php endif; ?>
            </div>
        </div>
    </form>
</div>

<!-- Trainers List -->
<div class="card">
    <h2>Trainers <?= $searchSpec ? '— Results for "'.htmlspecialchars($searchSpec).'"' : '' ?></h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Specialization</th>
                <th>Phone</th>
                <?php if ($role === 'GymAdmin'): ?>
                    <th>Salary</th>
                <?php endif; ?>
                <th>Members</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = sqlsrv_fetch_array($trainers, SQLSRV_FETCH_ASSOC)): ?>
            <?php
                $countStmt = sqlsrv_query($conn, "SELECT dbo.fn_GetTrainerMemberCount(?) AS cnt", [$row['TrainerID']]);
                $countRow = sqlsrv_fetch_array($countStmt, SQLSRV_FETCH_ASSOC);
                $memberCount = $countRow['cnt'] ?? 0;
            ?>
            <tr>
                <td><?= $row['TrainerID'] ?></td>
                <td><?= htmlspecialchars($row['FullName']) ?></td>
                <td><?= htmlspecialchars($row['Specialization']) ?></td>
                <td><?= htmlspecialchars($row['Phone']) ?></td>
                <?php if ($role === 'GymAdmin'): ?>
                    <td>$<?= isset($row['Salary']) ? number_format($row['Salary'], 2) : 'N/A' ?></td>
                <?php endif; ?>
                <td><span class="badge badge-info"><?= $memberCount ?></span></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/footer.php'; ?>
