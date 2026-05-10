<?php
require_once 'config.php';

$role = isset($_GET['role']) ? $_GET['role'] : 'client';
if (!in_array($role, ['admin', 'client'])) $role = 'client';

// Handle login
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND role = ?");
    $stmt->bind_param("ss", $email, $role);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        header('Location: ' . ($role === 'admin' ? 'admin_dashboard.php' : 'client_dashboard.php'));
        exit;
    } else {
        $error = 'Invalid email or password.';
    }
    $conn->close();
}

$isAdmin = $role === 'admin';
$accentColor = $isAdmin ? '#6b2737' : '#2d4a22';
$accentBg = $isAdmin ? 'rgba(107,39,55,0.08)' : 'rgba(45,74,34,0.08)';
$icon = $isAdmin ? '🔑' : '📖';
$label = $isAdmin ? 'Administrator' : 'Reader';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Bibliotheca</title>
    <link rel="stylesheet" href="style.css">
    <style>
        :root { --accent: <?= $accentColor ?>; --accent-bg: <?= $accentBg ?>; }
    </style>
</head>
<body class="page-login">
    <div class="bg-pattern"></div>
    <div class="login-card">
        <a href="index.php" class="back-link">← Back</a>

        <div class="role-badge"><?= $icon ?> <?= $label ?></div>
        <h1>Welcome<br>Back</h1>
        <p class="tagline">Sign in to access your <?= strtolower($label) ?> portal</p>
        <div class="divider-hr"></div>

        <?php if ($error): ?>
            <div class="error-msg">⚠ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="role" value="<?= $role ?>">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" required placeholder="your@email.com"
                    value="<?= $isAdmin ? 'admin@library.com' : 'john@example.com' ?>">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="••••••••"
                    value="<?= $isAdmin ? 'admin123' : 'client123' ?>">
            </div>
            <button type="submit" class="btn-login">Sign In →</button>
        </form>

        <div class="demo-hint">
            <?php if ($isAdmin): ?>
                Demo: <strong>admin@library.com</strong> / <strong>admin123</strong>
            <?php else: ?>
                Demo: <strong>john@example.com</strong> / <strong>client123</strong>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>