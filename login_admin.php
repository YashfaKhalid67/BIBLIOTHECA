<?php
require_once 'config.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $conn     = getDBConnection();
    $stmt     = $conn->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        header('Location: admin_dashboard.php');
        exit;
    } else {
        $error = 'Invalid email or password.';
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Sign In — Bibliotheca</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="page-auth">
<div class="auth-split">

    <!-- Left decorative panel -->
    <div class="auth-panel-left admin-panel">
        <div class="auth-brand">
            <div class="auth-logo">
                <svg viewBox="0 0 24 24"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
            </div>
            <h1>Bibliotheca</h1>
            <div class="auth-tagline">Admin Portal</div>

            <div class="book-stack" style="margin-top:40px">
                <div class="book-bar" style="background:#c4a0b8;width:220px">The Art of Administration</div>
                <div class="book-bar" style="background:#b5a8d6;width:190px">Managing Knowledge</div>
                <div class="book-bar" style="background:#9ec5d6;width:240px">Library Systems &amp; Practice</div>
                <div class="book-bar" style="background:#a8c5a0;width:200px">Cataloguing &amp; Curation</div>
                <div class="book-bar" style="background:#e8b4c0;width:175px">Archive Essentials</div>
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

            <h2>Welcome back,<br>Administrator</h2>
            <p class="form-subtitle">Sign in to manage books, users, and borrowings.</p>

            <?php if ($error): ?>
                <div class="error-msg"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required placeholder="admin@library.com"
                           value="admin@library.com">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="Enter your password"
                           value="admin123">
                </div>
                <button type="submit" class="btn-primary-auth admin-btn">Sign In</button>
            </form>

            <div class="demo-hint">
                Demo credentials: <strong>admin@library.com</strong> / <strong>admin123</strong>
            </div>

            <div class="auth-switch">
                Not an admin? <a href="login_reader.php">Sign in as Reader</a>
            </div>
        </div>
    </div>

</div>
</body>
</html>
