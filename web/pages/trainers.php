<?php
require_once '../includes/auth.php';
requireLogin();
require_once '../includes/config.php';

$role = getUserRole();
$conn = getConnection();

// Handle Add Trainer (Admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add' && $role === 'GymAdmin') {
    $stmt = sqlsrv_query($conn, "EXEC dbo.sp_AddTrainer @TrainerID=?, @TrainerName=?, @Specialty=?, @Salary=?", [
        (int)$_POST['trainer_id'], $_POST['trainer_name'], $_POST['specialty'], (float)$_POST['salary']
    ]);
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        $error = $errors[0]['message'] ?? 'Unknown error';
    } else {
        $success = "Trainer added successfully.";
    }
}

// Search trainers
$searchTerm = '';
$trainers = null;
if (isset($_GET['search']) && $_GET['search'] !== '') {
    $searchTerm = $_GET['search'];
    $trainers = sqlsrv_query($conn, "EXEC dbo.sp_SearchTrainers @SearchTerm=?", [$searchTerm]);
} else {
    if ($role === 'GymAdmin') {
        $trainers = sqlsrv_query($conn, "SELECT TrainerID, TrainerName, Specialty, Salary FROM Trainers ORDER BY TrainerID");
    } else {
        $trainers = sqlsrv_query($conn, "SELECT TrainerID, TrainerName, Specialty FROM Trainers ORDER BY TrainerID");
    }
}

require_once '../includes/header.php';
?>

<div class="page-header">
    <h1>Trainers</h1>
    <p>Browse and search the trainer directory</p>
</div>

<?php if (isset($error)): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>
<?php if (isset($success)): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<?php if ($role === 'GymAdmin'): ?>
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
                <label>Trainer Name</label>
                <input type="text" name="trainer_name" required>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Specialty</label>
                <input type="text" name="specialty" required>
            </div>
            <div class="form-group">
                <label>Salary</label>
                <input type="number" name="salary" step="0.01" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary" style="margin-top:8px;">Add Trainer</button>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <h2>Search Trainers</h2>
    <form method="GET" class="search-form">
        <div class="form-group">
            <input type="text" name="search" placeholder="Search by name or specialty..." value="<?= htmlspecialchars($searchTerm) ?>">
        </div>
        <button type="submit" class="btn btn-primary">Search</button>
        <?php if ($searchTerm): ?>
            <a href="trainers.php" class="btn btn-secondary">Clear</a>
        <?php endif; ?>
    </form>
</div>

<div class="card">
    <h2>Trainers <?= $searchTerm ? '— "'.htmlspecialchars($searchTerm).'"' : '' ?></h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Specialty</th>
                <?php if ($role === 'GymAdmin'): ?>
                    <th>Salary</th>
                <?php endif; ?>
                <th>Members</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($trainers): ?>
            <?php while ($row = sqlsrv_fetch_array($trainers, SQLSRV_FETCH_ASSOC)): ?>
            <?php
                $countStmt = sqlsrv_query($conn, "SELECT dbo.fn_GetTrainerMemberCount(?) AS cnt", [$row['TrainerID']]);
                $countRow = sqlsrv_fetch_array($countStmt, SQLSRV_FETCH_ASSOC);
                $memberCount = $countRow['cnt'] ?? 0;
            ?>
            <tr>
                <td><?= $row['TrainerID'] ?></td>
                <td><?= htmlspecialchars($row['TrainerName']) ?></td>
                <td><?= htmlspecialchars($row['Specialty']) ?></td>
                <?php if ($role === 'GymAdmin'): ?>
                    <td>$<?= isset($row['Salary']) ? number_format($row['Salary'], 2) : 'N/A' ?></td>
                <?php endif; ?>
                <td><span class="badge badge-info"><?= $memberCount ?></span></td>
            </tr>
            <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/footer.php'; ?>
