<?php
require_once 'config.php';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $password = password_hash(trim($_POST['password']), PASSWORD_DEFAULT);
    $conn     = getDBConnection();

    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $err = "This email is already registered.";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'client')");
        $stmt->bind_param("sss", $name, $email, $password);
        if ($stmt->execute()) {
            header("Location: login_reader.php?registered=1");
            exit;
        } else {
            $err = "Something went wrong. Please try again.";
        }
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join Bibliotheca — Reader Sign Up</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="page-auth">
<div class="auth-split">

    <!-- Left decorative panel -->
    <div class="auth-panel-left client-panel">
        <div class="auth-brand">
            <div class="auth-logo">
                <svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
            </div>
            <h1>Bibliotheca</h1>
            <div class="auth-tagline">Join Our Community</div>

            <div class="book-stack" style="margin-top:40px">
                <div class="book-bar" style="background:#a8c5a0;width:230px">The Great Gatsby</div>
                <div class="book-bar" style="background:#9ec5d6;width:200px">To Kill a Mockingbird</div>
                <div class="book-bar" style="background:#b5a8d6;width:215px">Pride and Prejudice</div>
                <div class="book-bar" style="background:#e8b4c0;width:185px">The Alchemist</div>
                <div class="book-bar" style="background:#c4a0b8;width:240px">Brave New World</div>
            </div>
        </div>
    </div>

    <!-- Right form area -->
    <div class="auth-panel-right">
        <div class="auth-form-box">
            <a href="index.php" class="back-link">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
                Back to Home
            </a>

            <h2>Start Your<br>Reading Journey</h2>
            <p class="form-subtitle">Create a free reader account to borrow books.</p>

            <?php if ($err): ?>
                <div class="error-msg"><?= htmlspecialchars($err) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" required placeholder="Your full name">
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required placeholder="you@example.com">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="Minimum 6 characters" minlength="6">
                </div>
                <button type="submit" class="btn-primary-auth client-btn">Create Reader Account</button>
            </form>

            <div class="auth-switch">
                Already have an account? <a href="login_reader.php">Sign in here</a>
            </div>
        </div>
    </div>

</div>
</body>
</html>
