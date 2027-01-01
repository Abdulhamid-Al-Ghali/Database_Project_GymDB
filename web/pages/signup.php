<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iron Pulse Gym — Sign Up</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="brand">Iron<span>Pulse</span></div>
        <p class="tagline">Create your account</p>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-error"><?= htmlspecialchars($_GET['error']) ?></div>
        <?php endif; ?>

        <form action="signup_handler.php" method="POST">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="fullname" required placeholder="Your full name">
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required placeholder="Choose a username">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Choose a password">
            </div>
            <div class="form-group">
                <label>Role</label>
                <select name="role" required>
                    <option value="">Select your role</option>
                    <option value="GymAdmin">Admin</option>
                    <option value="Receptionist">Receptionist</option>
                    <option value="TrainerRole">Trainer</option>
                    <option value="MemberRole">Member</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Sign up</button>
        </form>

        <div class="auth-toggle">
            Already have an account? <a href="../index.php">Log in</a>
        </div>
    </div>
</div>
</body>
</html>
