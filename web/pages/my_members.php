<?php
require_once '../includes/auth.php';
requireRole(['TrainerRole']);
require_once '../includes/config.php';
require_once '../includes/header.php';

$trainerID = getUserId();

// Fetch trainer's assigned members
$members = sqlsrv_query($conn, "
    SELECT m.MemberID, m.FullName, m.Phone, m.JoinDate, m.Weight, m.Height
    FROM Members m
    JOIN MemberTrainer mt ON m.MemberID = mt.MemberID
    WHERE mt.TrainerID = ?
    ORDER BY m.FullName
", [$trainerID]);

// Get count
$countStmt = sqlsrv_query($conn, "SELECT dbo.fn_GetTrainerMemberCount(?) AS cnt", [$trainerID]);
$countRow = sqlsrv_fetch_array($countStmt, SQLSRV_FETCH_ASSOC);
$memberCount = $countRow['cnt'] ?? 0;
?>

<div class="page-header">
    <h1>My Members</h1>
    <p>Members assigned to you</p>
</div>

<div class="card">
    <h2>My Assigned Members <span class="badge badge-info"><?= $memberCount ?> total</span></h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Phone</th>
                <th>Join Date</th>
                <th>Weight</th>
                <th>Height</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($members): ?>
                <?php while ($row = sqlsrv_fetch_array($members, SQLSRV_FETCH_ASSOC)): ?>
                <tr>
                    <td><?= $row['MemberID'] ?></td>
                    <td><?= htmlspecialchars($row['FullName']) ?></td>
                    <td><?= htmlspecialchars($row['Phone']) ?></td>
                    <td><?= $row['JoinDate'] instanceof DateTime ? $row['JoinDate']->format('Y-m-d') : $row['JoinDate'] ?></td>
                    <td><?= $row['Weight'] ?> kg</td>
                    <td><?= $row['Height'] ?> m</td>
                </tr>
                <?php endwhile; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require_once '../includes/footer.php'; ?>
