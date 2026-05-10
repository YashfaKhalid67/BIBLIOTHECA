<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') { header('Location: index.php'); exit; }
$conn = getDBConnection();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'return') {
    $id = (int)$_POST['borrow_id'];
    $conn->query("UPDATE borrowings SET status='returned', return_date=CURDATE() WHERE id=$id");
    $conn->query("UPDATE books SET available_copies = available_copies + 1 WHERE id = (SELECT book_id FROM borrowings WHERE id=$id)");
    $msg = "Book marked as returned!";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'issue') {
    $uid  = (int)$_POST['user_id'];
    $bid  = (int)$_POST['book_id'];
    $days = max(1,(int)$_POST['loan_days']);
    $due  = date('Y-m-d', strtotime("+$days days"));
    $avail = $conn->query("SELECT available_copies FROM books WHERE id=$bid")->fetch_assoc();
    if ($avail && $avail['available_copies'] > 0) {
        $conn->query("INSERT INTO borrowings (user_id,book_id,borrow_date,due_date,status) VALUES ($uid,$bid,CURDATE(),'$due','borrowed')");
        $conn->query("UPDATE books SET available_copies = available_copies - 1 WHERE id=$bid");
        $msg = "Book issued successfully!";
    } else {
        $msg = "No copies available.";
    }
}

$conn->query("UPDATE borrowings SET status='overdue' WHERE status='borrowed' AND due_date < CURDATE()");

$filter = $_GET['filter'] ?? 'all';
$q = "SELECT br.*, u.name as user_name, bk.title, bk.author FROM borrowings br JOIN users u ON br.user_id=u.id JOIN books bk ON br.book_id=bk.id";
if ($filter === 'active')   $q .= " WHERE br.status='borrowed'";
elseif ($filter === 'overdue')  $q .= " WHERE br.status='overdue'";
elseif ($filter === 'returned') $q .= " WHERE br.status='returned'";
$q .= " ORDER BY br.id DESC";
$borrowings = $conn->query($q)->fetch_all(MYSQLI_ASSOC);

$users       = $conn->query("SELECT id,name FROM users WHERE role='client' ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$avail_books = $conn->query("SELECT id,title,author FROM books WHERE available_copies > 0 ORDER BY title")->fetch_all(MYSQLI_ASSOC);
$conn->close();

$show_issue = isset($_GET['action']) && $_GET['action'] === 'issue';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Borrowings — Admin — Bibliotheca</title>
</head>
<body>
<?php include 'nav.php'; ?>
<div class="page-header"><h2>Borrowing Records</h2></div>
<div class="container">
    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <div class="toolbar">
        <a href="admin_borrowings.php"               class="filter-btn <?= $filter==='all'     ?'active':'' ?>">All</a>
        <a href="admin_borrowings.php?filter=active"  class="filter-btn <?= $filter==='active'  ?'active':'' ?>">Active</a>
        <a href="admin_borrowings.php?filter=overdue" class="filter-btn <?= $filter==='overdue' ?'active':'' ?>">Overdue</a>
        <a href="admin_borrowings.php?filter=returned" class="filter-btn <?= $filter==='returned'?'active':'' ?>">Returned</a>
        <div class="sep"></div>
        <a href="admin_borrowings.php?action=issue" class="btn btn-primary">+ Issue Book</a>
    </div>
    <div class="panel">
        <?php if (empty($borrowings)): ?>
            <div class="empty">No records found.</div>
        <?php else: ?>
        <table>
            <thead><tr><th>#</th><th>Reader</th><th>Book</th><th>Borrowed</th><th>Due Date</th><th>Returned</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($borrowings as $br): ?>
            <tr>
                <td style="color:#bbb;font-size:12px"><?= $br['id'] ?></td>
                <td><?= htmlspecialchars($br['user_name']) ?></td>
                <td>
                    <div style="font-weight:600;color:var(--ink)"><?= htmlspecialchars(substr($br['title'],0,32)) ?></div>
                    <div style="font-size:11px;color:#bbb"><?= htmlspecialchars($br['author']) ?></div>
                </td>
                <td><?= date('M j, Y', strtotime($br['borrow_date'])) ?></td>
                <td><?= date('M j, Y', strtotime($br['due_date'])) ?></td>
                <td><?= $br['return_date'] ? date('M j, Y', strtotime($br['return_date'])) : '—' ?></td>
                <td><span class="badge badge-<?= $br['status'] ?>"><?= $br['status'] ?></span></td>
                <td>
                    <?php if ($br['status'] !== 'returned'): ?>
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="action" value="return">
                        <input type="hidden" name="borrow_id" value="<?= $br['id'] ?>">
                        <button type="submit" class="btn-return">Return</button>
                    </form>
                    <?php else: ?><span style="color:#bbb;font-size:11px">—</span><?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php if ($show_issue): ?>
<div class="form-overlay">
    <div class="form-panel">
        <h3>Issue a Book</h3>
        <form method="POST">
            <input type="hidden" name="action" value="issue">
            <div class="form-group">
                <label>Reader</label>
                <select name="user_id" required>
                    <option value="">Select reader...</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= $u['id'] ?>"><?= htmlspecialchars($u['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Book (Available Only)</label>
                <select name="book_id" required>
                    <option value="">Select book...</option>
                    <?php foreach ($avail_books as $b): ?>
                        <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['title']) ?> — <?= htmlspecialchars($b['author']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Loan Period (Days)</label>
                <input type="number" name="loan_days" value="14" min="1" max="90">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Issue Book</button>
                <a href="admin_borrowings.php" class="btn btn-cancel">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
</body>
</html>
