<?php
// nav.php — shared navigation bar
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
$isAdmin  = $_SESSION['user_role'] === 'admin';
$dashUrl  = $isAdmin ? 'admin_dashboard.php' : 'client_dashboard.php';
$current  = basename($_SERVER['PHP_SELF']);
?>
<link rel="stylesheet" href="style.css">
<nav class="topnav">
    <a href="<?= $dashUrl ?>" class="topnav-brand">
        <svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
        Bibliotheca
    </a>

    <div class="topnav-links">
        <?php if ($isAdmin): ?>
            <a href="admin_dashboard.php" class="topnav-link <?= $current === 'admin_dashboard.php' ? 'active' : '' ?>">Dashboard</a>
            <a href="admin_books.php"     class="topnav-link <?= $current === 'admin_books.php'     ? 'active' : '' ?>">Books</a>
            <a href="admin_users.php"     class="topnav-link <?= $current === 'admin_users.php'     ? 'active' : '' ?>">Users</a>
            <a href="admin_borrowings.php" class="topnav-link <?= $current === 'admin_borrowings.php' ? 'active' : '' ?>">Borrowings</a>
        <?php else: ?>
            <a href="client_dashboard.php" class="topnav-link <?= $current === 'client_dashboard.php' ? 'active' : '' ?>">Home</a>
            <a href="client_books.php"     class="topnav-link <?= $current === 'client_books.php'     ? 'active' : '' ?>">Browse Books</a>
            <a href="client_mybooks.php"   class="topnav-link <?= $current === 'client_mybooks.php'   ? 'active' : '' ?>">My Books</a>
        <?php endif; ?>
    </div>

    <div class="topnav-sep"></div>

    <div class="topnav-user">
        <div class="user-avatar <?= $isAdmin ? 'is-admin' : 'is-client' ?>"><?= strtoupper(substr($_SESSION['user_name'], 0, 1)) ?></div>
        <div>
            <div class="user-name"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
        </div>
        <span class="topnav-role <?= $isAdmin ? 'is-admin' : 'is-client' ?>"><?= ucfirst($_SESSION['user_role']) ?></span>
        <a href="logout.php" class="btn-logout">Sign Out</a>
    </div>
</nav>
