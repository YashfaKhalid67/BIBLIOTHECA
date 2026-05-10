<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') { header('Location: index.php'); exit; }

$conn = getDBConnection();
$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'edit') {
        $title  = trim($_POST['title']);
        $author = trim($_POST['author']);
        $isbn   = trim($_POST['isbn']);
        $genre  = trim($_POST['genre']);
        $year   = (int)$_POST['published_year'];
        $copies = max(1, (int)$_POST['total_copies']);
        $desc   = trim($_POST['description']);
        $color  = trim($_POST['cover_color']);

        if ($action === 'add') {
            $stmt = $conn->prepare("INSERT INTO books (title,author,isbn,genre,total_copies,available_copies,published_year,description,cover_color) VALUES (?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param("ssssiisss", $title, $author, $isbn, $genre, $copies, $copies, $year, $desc, $color);
            if ($stmt->execute()) $msg = "Book added successfully!";
            else $err = "Error: " . $conn->error;
        } else {
            $id = (int)$_POST['book_id'];
            $avail = (int)$_POST['available_copies'];
            $stmt = $conn->prepare("UPDATE books SET title=?,author=?,isbn=?,genre=?,total_copies=?,available_copies=?,published_year=?,description=?,cover_color=? WHERE id=?");
            $stmt->bind_param("ssssiisssi", $title, $author, $isbn, $genre, $copies, $avail, $year, $desc, $color, $id);
            if ($stmt->execute()) $msg = "Book updated!";
            else $err = "Error: " . $conn->error;
        }
    }

    if ($action === 'delete') {
        $id = (int)$_POST['book_id'];
        $conn->query("DELETE FROM books WHERE id=$id");
        $msg = "Book deleted.";
    }
}

$search = trim($_GET['search'] ?? '');
$genre_filter = trim($_GET['genre'] ?? '');
$q = "SELECT * FROM books WHERE 1=1";
if ($search) $q .= " AND (title LIKE '%".  $conn->real_escape_string($search)."%' OR author LIKE '%".$conn->real_escape_string($search)."%')";
if ($genre_filter) $q .= " AND genre='".$conn->real_escape_string($genre_filter)."'";
$q .= " ORDER BY title";
$books = $conn->query($q)->fetch_all(MYSQLI_ASSOC);
$genres = $conn->query("SELECT DISTINCT genre FROM books ORDER BY genre")->fetch_all(MYSQLI_ASSOC);

$edit_book = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $edit_book = $conn->query("SELECT * FROM books WHERE id=$eid")->fetch_assoc();
}

$conn->close();
$show_form = (isset($_GET['action']) && $_GET['action'] === 'add') || $edit_book;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Books — Admin — Bibliotheca</title>
</head>
<body>
<?php include 'nav.php'; ?>

<div class="page-header">
    <h2>Book Management</h2>
</div>

<div class="container">
    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>

    <form method="GET" style="display:contents">
        <div class="toolbar">
            <input type="text" name="search" class="search-box" placeholder="Search by title or author..." value="<?= htmlspecialchars($search) ?>">
            <select name="genre" class="filter" onchange="this.form.submit()">
                <option value="">All Genres</option>
                <?php foreach ($genres as $g): ?>
                    <option value="<?= htmlspecialchars($g['genre']) ?>" <?= $genre_filter === $g['genre'] ? 'selected' : '' ?>><?= htmlspecialchars($g['genre']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">Search</button>
            <a href="admin_books.php?action=add" class="btn btn-primary">+ Add Book</a>
        </div>
    </form>

    <?php if (empty($books)): ?>
        <div class="empty">No books found. <a href="admin_books.php?action=add">Add one!</a></div>
    <?php else: ?>
    <div class="books-grid">
        <?php foreach ($books as $b): ?>
        <div class="book-card">
            <div class="book-cover book-cover-sm" style="background:<?= htmlspecialchars($b['cover_color']) ?>">
                <svg viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
                <span class="book-avail"><?= $b['available_copies'] ?>/<?= $b['total_copies'] ?></span>
            </div>
            <div class="book-info">
                <div class="book-title"><?= htmlspecialchars(substr($b['title'],0,40)) ?></div>
                <div class="book-author"><?= htmlspecialchars($b['author']) ?></div>
                <div class="book-genre"><?= htmlspecialchars($b['genre']) ?></div>
                <div class="book-actions">
                    <a href="admin_books.php?edit=<?= $b['id'] ?>" class="btn btn-sm btn-edit">Edit</a>
                    <form method="POST" style="display:inline" onsubmit="return confirm('Delete this book?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="book_id" value="<?= $b['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-del">Delete</button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php if ($show_form): ?>
<div class="form-overlay">
    <div class="form-panel">
        <h3><?= $edit_book ? 'Edit Book' : 'Add New Book' ?></h3>
        <form method="POST">
            <input type="hidden" name="action" value="<?= $edit_book ? 'edit' : 'add' ?>">
            <?php if ($edit_book): ?>
                <input type="hidden" name="book_id" value="<?= $edit_book['id'] ?>">
                <input type="hidden" name="available_copies" value="<?= $edit_book['available_copies'] ?>">
            <?php endif; ?>
            <div class="form-grid">
                <div class="form-group full">
                    <label>Title</label>
                    <input type="text" name="title" required value="<?= htmlspecialchars($edit_book['title'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Author</label>
                    <input type="text" name="author" required value="<?= htmlspecialchars($edit_book['author'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>ISBN</label>
                    <input type="text" name="isbn" value="<?= htmlspecialchars($edit_book['isbn'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Genre</label>
                    <input type="text" name="genre" value="<?= htmlspecialchars($edit_book['genre'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Published Year</label>
                    <input type="number" name="published_year" value="<?= $edit_book['published_year'] ?? date('Y') ?>">
                </div>
                <div class="form-group">
                    <label>Total Copies</label>
                    <input type="number" name="total_copies" min="1" value="<?= $edit_book['total_copies'] ?? 1 ?>">
                </div>
                <div class="form-group">
                    <label>Cover Color</label>
                    <input type="color" name="cover_color" value="<?= $edit_book['cover_color'] ?? '#b5a8d6' ?>">
                </div>
                <div class="form-group full">
                    <label>Description</label>
                    <textarea name="description"><?= htmlspecialchars($edit_book['description'] ?? '') ?></textarea>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= $edit_book ? 'Save Changes' : 'Add Book' ?></button>
                <a href="admin_books.php" class="btn btn-cancel">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
</body>
</html>
