<?php
require_once 'config.php';

$registered = isset($_GET['registered']);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $conn     = getDBConnection();
    $stmt     = $conn->prepare("SELECT * FROM users WHERE email = ? AND role = 'client'");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        header('Location: client_dashboard.php');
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
    <title>Reader Sign In — Bibliotheca</title>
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
            <div class="auth-tagline">Reader Portal</div>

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

            <h2>Welcome back,<br>Reader</h2>
            <p class="form-subtitle">Sign in to browse books and manage your loans.</p>

            <?php if ($registered): ?>
                <div class="alert alert-success" style="margin-bottom:20px">Account created! Please sign in.</div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="error-msg"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" required placeholder="john@example.com"
                           value="john@example.com">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="Enter your password"
                           value="client123">
                </div>
                <button type="submit" class="btn-primary-auth client-btn">Sign In</button>
            </form>

            <div class="demo-hint">
                Demo credentials: <strong>john@example.com</strong> / <strong>client123</strong>
            </div>

            <div class="auth-switch">
                New here? <a href="signup_reader.php">Create an account</a>
            </div>
        </div>
    </div>

</div>
</body>
</html>
