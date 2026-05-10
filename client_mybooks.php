<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') { header('Location: index.php'); exit; }
$uid  = $_SESSION['user_id'];
$conn = getDBConnection();
$msg  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'return') {
    $bid = (int)$_POST['borrow_id'];
    $conn->query("UPDATE borrowings SET status='returned', return_date=CURDATE() WHERE id=$bid AND user_id=$uid");
    $conn->query("UPDATE books SET available_copies=available_copies+1 WHERE id=(SELECT book_id FROM borrowings WHERE id=$bid)");
    $msg = "Book returned successfully!";
}

$filter = $_GET['filter'] ?? 'active';
$q = "SELECT br.*, bk.title, bk.author, bk.cover_color, bk.genre FROM borrowings br JOIN books bk ON br.book_id=bk.id WHERE br.user_id=$uid";
if ($filter === 'active')  $q .= " AND br.status != 'returned'";
elseif ($filter === 'history') $q .= " AND br.status = 'returned'";
$q .= " ORDER BY br.id DESC";
$loans = $conn->query($q)->fetch_all(MYSQLI_ASSOC);
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>My Books — Bibliotheca</title>
</head>
<body>
<?php include 'nav.php'; ?>
<div class="page-header"><h2>My Books</h2></div>
<div class="container">
    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

    <div class="tabs">
        <a href="client_mybooks.php?filter=active"  class="tab <?= $filter==='active' ?'active':'' ?>">Active Loans</a>
        <a href="client_mybooks.php?filter=all"     class="tab <?= $filter==='all'    ?'active':'' ?>">All</a>
        <a href="client_mybooks.php?filter=history" class="tab <?= $filter==='history'?'active':'' ?>">History</a>
    </div>

    <?php if (empty($loans)): ?>
    <div class="empty">
        <?= $filter === 'history' ? 'No returned books yet.' : 'You have no active loans.' ?><br><br>
        <a href="client_books.php">Browse the collection</a>
    </div>
    <?php else: ?>
    <?php foreach ($loans as $l):
        $daysLeft     = (strtotime($l['due_date']) - time()) / 86400;
        $dueClass     = $l['status'] === 'returned' ? '' : ($daysLeft < 0 ? 'due-late' : ($daysLeft < 3 ? 'due-warn' : 'due-ok'));
        $isOverdue    = $l['status'] !== 'returned' && $daysLeft < 0;
        $displayStatus = $isOverdue ? 'overdue' : $l['status'];
    ?>
    <div class="loan-row">
        <div class="loan-row-spine" style="background:<?= htmlspecialchars($l['cover_color']) ?>"></div>
        <div>
            <div class="book-title"><?= htmlspecialchars($l['title']) ?></div>
            <div class="book-author"><?= htmlspecialchars($l['author']) ?></div>
            <div class="book-genre"><?= htmlspecialchars($l['genre']) ?></div>
        </div>
        <div class="loan-dates">
            <strong>Borrowed: <?= date('M j, Y', strtotime($l['borrow_date'])) ?></strong>
            <?php if ($l['status'] === 'returned'): ?>
                <span style="color:#bbb">Returned: <?= date('M j, Y', strtotime($l['return_date'])) ?></span>
            <?php else: ?>
                <span class="<?= $dueClass ?>">
                    <?php if ($daysLeft < 0): ?>
                        Overdue by <?= abs((int)$daysLeft) ?> days
                    <?php else: ?>
                        Due in <?= (int)ceil($daysLeft) ?> days (<?= date('M j', strtotime($l['due_date'])) ?>)
                    <?php endif; ?>
                </span>
            <?php endif; ?>
        </div>
        <div>
            <span class="badge badge-<?= $displayStatus ?>"><?= $displayStatus ?></span>
            <?php if ($l['status'] !== 'returned'): ?>
            <br><br>
            <form method="POST">
                <input type="hidden" name="action" value="return">
                <input type="hidden" name="borrow_id" value="<?= $l['id'] ?>">
                <button type="submit" class="btn-return">Return Book</button>
            </form>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>
</body>
</html>
