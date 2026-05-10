<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: index.php'); exit;
}

$conn = getDBConnection();

$stats = [];
$stats['total_books'] = $conn->query("SELECT COUNT(*) as c FROM books")->fetch_assoc()['c'];
$stats['total_users'] = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='client'")->fetch_assoc()['c'];
$stats['active_loans'] = $conn->query("SELECT COUNT(*) as c FROM borrowings WHERE status='borrowed'")->fetch_assoc()['c'];
$stats['overdue'] = $conn->query("SELECT COUNT(*) as c FROM borrowings WHERE status='borrowed' AND due_date < CURDATE()")->fetch_assoc()['c'];

$recent_borrows = $conn->query("
    SELECT b.id, u.name as user_name, bk.title, b.borrow_date, b.due_date, b.status
    FROM borrowings b
    JOIN users u ON b.user_id = u.id
    JOIN books bk ON b.book_id = bk.id
    ORDER BY b.borrow_date DESC LIMIT 8
")->fetch_all(MYSQLI_ASSOC);

$low_stock = $conn->query("SELECT * FROM books WHERE available_copies = 0 LIMIT 5")->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Admin Dashboard — Bibliotheca</title>
</head>
<body>
<?php include 'nav.php'; ?>

<div class="page-header">
    <h2>Admin Dashboard</h2>
    <p>Good <?= date('G') < 12 ? 'morning' : (date('G') < 17 ? 'afternoon' : 'evening') ?>, <?= htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]) ?>. Here's what's happening today.</p>
</div>

<div class="container">
    <div class="quick-actions">
        <a href="admin_books.php?action=add" class="btn btn-primary">+ Add Book</a>
        <a href="admin_users.php?action=add" class="btn btn-secondary">+ Add User</a>
        <a href="admin_borrowings.php" class="btn btn-secondary">All Loans</a>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
            </div>
            <div class="stat-num"><?= $stats['total_books'] ?></div>
            <div class="stat-label">Total Books</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">
                <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>
            </div>
            <div class="stat-num"><?= $stats['total_users'] ?></div>
            <div class="stat-label">Registered Readers</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">
                <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
            </div>
            <div class="stat-num"><?= $stats['active_loans'] ?></div>
            <div class="stat-label">Active Loans</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            </div>
            <div class="stat-num"><?= $stats['overdue'] ?></div>
            <div class="stat-label">Overdue</div>
        </div>
    </div>

    <div class="two-col">
        <div class="panel">
            <div class="panel-header">
                <h3>Recent Borrowings</h3>
                <a href="admin_borrowings.php" class="panel-link">View All</a>
            </div>
            <?php if (empty($recent_borrows)): ?>
                <div class="empty-state">No borrowing records yet.</div>
            <?php else: ?>
            <table>
                <thead><tr><th>Reader</th><th>Book</th><th>Due Date</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($recent_borrows as $b): ?>
                <tr>
                    <td><?= htmlspecialchars($b['user_name']) ?></td>
                    <td><?= htmlspecialchars(substr($b['title'], 0, 30)) ?><?= strlen($b['title']) > 30 ? '...' : '' ?></td>
                    <td><?= date('M j, Y', strtotime($b['due_date'])) ?></td>
                    <td>
                        <?php $status = ($b['status'] === 'borrowed' && $b['due_date'] < date('Y-m-d')) ? 'overdue' : $b['status']; ?>
                        <span class="badge badge-<?= $status ?>"><?= $status ?></span>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <div class="panel">
            <div class="panel-header">
                <h3>Out of Stock</h3>
                <a href="admin_books.php" class="panel-link">All Books</a>
            </div>
            <?php if (empty($low_stock)): ?>
                <div class="empty-state" style="padding:24px;">All books available.</div>
            <?php else: ?>
            <?php $colors = ['#e8b4c0','#b5a8d6','#a8c5a0','#9ec5d6','#c4a0b8']; $ci = 0;
            foreach ($low_stock as $b): ?>
            <div class="book-out">
                <div class="book-spine" style="background:<?= $colors[$ci++ % 5] ?>"></div>
                <div>
                    <div class="book-out-title"><?= htmlspecialchars(substr($b['title'], 0, 28)) ?></div>
                    <div class="book-out-author"><?= htmlspecialchars($b['author']) ?></div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
