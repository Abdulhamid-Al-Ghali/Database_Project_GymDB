<?php
require_once '../includes/auth.php';
requireLogin();
require_once '../includes/header.php';
?>

<div class="page-header">
    <h1>About Iron Pulse</h1>
    <p>Project information and technical details</p>
</div>

<div class="card">
    <div class="about-section">
        <h2>What is this?</h2>
        <p>Iron Pulse Gym is a full-stack gym management system built as part of the <strong>Database II (I3306)</strong> course at the Lebanese University, Faculty of Sciences. It demonstrates relational database design, stored procedures, triggers, role-based access control, and a connected web interface.</p>
    </div>

    <div class="about-section">
        <h2>Features</h2>
        <ul>
            <li>Member registration and profile management</li>
            <li>Trainer directory with specialty search</li>
            <li>Subscription creation and renewal tracking</li>
            <li>Payment recording and financial reporting</li>
            <li>Member–Trainer assignment (many-to-many)</li>
            <li>Role-based access: Admin, Receptionist, Trainer, Member</li>
            <li>Stored procedures, functions, triggers, and views</li>
            <li>Audit logging and data integrity constraints</li>
        </ul>
    </div>

    <div class="about-section">
        <h2>Tech Stack</h2>
        <div class="tech-grid">
            <div class="tech-item"><strong>SQL Server</strong>Database</div>
            <div class="tech-item"><strong>PHP</strong>Backend</div>
            <div class="tech-item"><strong>HTML / CSS</strong>Frontend</div>
            <div class="tech-item"><strong>XAMPP</strong>Local Server</div>
        </div>
    </div>

    <div class="about-section">
        <h2>Course</h2>
        <p>Database II — I3306<br>Lebanese University, Faculty of Sciences</p>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
