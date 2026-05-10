<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') { header('Location: index.php'); exit; }
$uid  = $_SESSION['user_id'];
$conn = getDBConnection();

$borrowed    = $conn->query("SELECT COUNT(*) as c FROM borrowings WHERE user_id=$uid AND status='borrowed'")->fetch_assoc()['c'];
$overdue     = $conn->query("SELECT COUNT(*) as c FROM borrowings WHERE user_id=$uid AND status='borrowed' AND due_date < CURDATE()")->fetch_assoc()['c'];
$total       = $conn->query("SELECT COUNT(*) as c FROM borrowings WHERE user_id=$uid")->fetch_assoc()['c'];
$total_books = $conn->query("SELECT COUNT(*) as c FROM books")->fetch_assoc()['c'];

$active_loans = $conn->query("
    SELECT br.*, bk.title, bk.author, bk.cover_color, bk.genre
    FROM borrowings br JOIN books bk ON br.book_id=bk.id
    WHERE br.user_id=$uid AND br.status != 'returned'
    ORDER BY br.due_date ASC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

$recent_books = $conn->query("SELECT * FROM books WHERE available_copies > 0 ORDER BY id DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>My Library — Bibliotheca</title>
</head>
<body>
<?php include 'nav.php'; ?>

<div class="hero">
    <div class="hero-greeting">Welcome back</div>
    <h2><?= htmlspecialchars($_SESSION['user_name']) ?></h2>
    <p>Your reading journey continues here.</p>
</div>

<div class="container">
    <div class="stats-row">
        <div class="stat"><div class="stat-num"><?= $borrowed ?></div><div class="stat-label">Currently Borrowed</div></div>
        <div class="stat"><div class="stat-num"><?= $overdue ?></div><div class="stat-label">Overdue</div></div>
        <div class="stat"><div class="stat-num"><?= $total ?></div><div class="stat-label">Total Loans</div></div>
        <div class="stat"><div class="stat-num"><?= $total_books ?></div><div class="stat-label">Books in Library</div></div>
    </div>

    <div class="loans-section">
        <h3>Your Active Loans</h3>
        <?php if (empty($active_loans)): ?>
        <div class="empty-loans">
            You have no active loans.<br><br>
            <a href="client_books.php">Browse our collection</a>
        </div>
        <?php else: ?>
        <?php foreach ($active_loans as $l):
            $daysLeft = (strtotime($l['due_date']) - time()) / 86400;
            $dueClass = $daysLeft < 0 ? 'due-late' : ($daysLeft < 3 ? 'due-warn' : 'due-ok');
            $dueText  = $daysLeft < 0 ? 'Overdue by '.abs((int)$daysLeft).' days' : 'Due in '.(int)ceil($daysLeft).' days';
            $status   = $daysLeft < 0 ? 'overdue' : 'borrowed';
        ?>
        <div class="loan-card">
            <div class="loan-spine" style="background:<?= htmlspecialchars($l['cover_color']) ?>"></div>
            <div class="loan-info">
                <div class="loan-title"><?= htmlspecialchars($l['title']) ?></div>
                <div class="loan-author"><?= htmlspecialchars($l['author']) ?></div>
                <div class="loan-due <?= $dueClass ?>"><?= $dueText ?> &middot; <?= date('M j', strtotime($l['due_date'])) ?></div>
            </div>
            <span class="badge badge-<?= $status ?>"><?= $status ?></span>
        </div>
        <?php endforeach; ?>
        <a href="client_mybooks.php" class="view-all">View all my books</a>
        <?php endif; ?>
    </div>

    <div>
        <h3>Recently Added</h3>
        <div class="books-grid-mini">
        <?php foreach ($recent_books as $b): ?>
        <a href="client_books.php" class="mini-book">
            <div class="mini-cover" style="background:<?= htmlspecialchars($b['cover_color']) ?>">
                <svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
            </div>
            <div class="mini-info">
                <div class="mini-title"><?= htmlspecialchars(substr($b['title'],0,28)) ?></div>
                <div class="mini-author"><?= htmlspecialchars(substr($b['author'],0,22)) ?></div>
            </div>
        </a>
        <?php endforeach; ?>
        </div>
        <a href="client_books.php" class="view-all">Browse All Books</a>
    </div>
</div>
</body>
</html>
