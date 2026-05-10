<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'client') { header('Location: index.php'); exit; }
$uid  = $_SESSION['user_id'];
$conn = getDBConnection();
$msg  = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'borrow') {
    $bid    = (int)$_POST['book_id'];
    $already = $conn->query("SELECT id FROM borrowings WHERE user_id=$uid AND book_id=$bid AND status != 'returned'")->num_rows;
    if ($already > 0) {
        $err = "You already have this book borrowed.";
    } else {
        $avail = $conn->query("SELECT available_copies FROM books WHERE id=$bid")->fetch_assoc();
        if ($avail && $avail['available_copies'] > 0) {
            $due = date('Y-m-d', strtotime('+14 days'));
            $conn->query("INSERT INTO borrowings (user_id,book_id,borrow_date,due_date,status) VALUES ($uid,$bid,CURDATE(),'$due','borrowed')");
            $conn->query("UPDATE books SET available_copies=available_copies-1 WHERE id=$bid");
            $msg = "Book borrowed! Due back by " . date('F j, Y', strtotime('+14 days')) . ".";
        } else {
            $err = "Sorry, no copies available right now.";
        }
    }
}

$search  = trim($_GET['search'] ?? '');
$genre_f = trim($_GET['genre'] ?? '');
$q = "SELECT * FROM books WHERE 1=1";
if ($search)  $q .= " AND (title LIKE '%".$conn->real_escape_string($search)."%' OR author LIKE '%".$conn->real_escape_string($search)."%')";
if ($genre_f) $q .= " AND genre='".$conn->real_escape_string($genre_f)."'";
$q .= " ORDER BY title";
$books  = $conn->query($q)->fetch_all(MYSQLI_ASSOC);
$genres = $conn->query("SELECT DISTINCT genre FROM books ORDER BY genre")->fetch_all(MYSQLI_ASSOC);

$my_books = array_column($conn->query("SELECT book_id FROM borrowings WHERE user_id=$uid AND status != 'returned'")->fetch_all(MYSQLI_ASSOC), 'book_id');

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Browse Books — Bibliotheca</title>
</head>
<body>
<?php include 'nav.php'; ?>
<div class="page-header"><h2>Browse Books</h2></div>
<div class="container">
    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

    <form method="GET">
        <div class="toolbar">
            <input type="text" name="search" class="search-box" placeholder="Search by title or author..." value="<?= htmlspecialchars($search) ?>">
            <select name="genre" class="filter-select" onchange="this.form.submit()">
                <option value="">All Genres</option>
                <?php foreach ($genres as $g): ?>
                    <option value="<?= htmlspecialchars($g['genre']) ?>" <?= $genre_f===$g['genre']?'selected':'' ?>><?= htmlspecialchars($g['genre']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">Search</button>
        </div>
    </form>

    <div class="results-count"><?= count($books) ?> book<?= count($books) != 1 ? 's' : '' ?> found</div>

    <div class="books-grid">
    <?php foreach ($books as $b):
        $hasBorrowed = in_array($b['id'], $my_books);
        $unavailable = $b['available_copies'] <= 0;
    ?>
    <div class="book-card">
        <div class="book-cover" style="background:<?= htmlspecialchars($b['cover_color']) ?>">
            <svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
            <?php if ($unavailable): ?>
                <div class="unavail-overlay">Out of Stock</div>
            <?php else: ?>
                <span class="avail-tag"><?= $b['available_copies'] ?> left</span>
            <?php endif; ?>
        </div>
        <div class="book-info">
            <div class="book-title"><?= htmlspecialchars(substr($b['title'],0,36)) ?></div>
            <div class="book-author"><?= htmlspecialchars($b['author']) ?></div>
            <div class="book-genre"><?= htmlspecialchars($b['genre']) ?> &middot; <?= $b['published_year'] ?></div>
            <div class="book-desc"><?= htmlspecialchars(substr($b['description'],0,80)) ?>...</div>
            <?php if ($hasBorrowed): ?>
                <button class="btn-borrowed-disabled" disabled>Currently Borrowed</button>
            <?php elseif ($unavailable): ?>
                <button class="btn-borrowed-disabled" disabled>Not Available</button>
            <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="action" value="borrow">
                    <input type="hidden" name="book_id" value="<?= $b['id'] ?>">
                    <button type="submit" class="btn-borrow">Borrow — 14 days</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
    </div>
</div>
</body>
</html>
