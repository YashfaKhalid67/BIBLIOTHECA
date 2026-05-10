<?php
require_once 'config.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') { header('Location: index.php'); exit; }
$conn = getDBConnection();
$msg = $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $name  = trim($_POST['name']);
        $email = trim($_POST['email']);
        $pass  = password_hash(trim($_POST['password']), PASSWORD_DEFAULT);
        $role  = in_array($_POST['role'], ['admin','client']) ? $_POST['role'] : 'client';
        $stmt  = $conn->prepare("INSERT INTO users (name,email,password,role) VALUES (?,?,?,?)");
        $stmt->bind_param("ssss", $name, $email, $pass, $role);
        if ($stmt->execute()) $msg = "User added!";
        else $err = "Email may already exist.";
    }
    if ($action === 'delete') {
        $id = (int)$_POST['user_id'];
        if ($id !== $_SESSION['user_id']) {
            $conn->query("DELETE FROM users WHERE id=$id");
            $msg = "User removed.";
        } else { $err = "Cannot delete yourself."; }
    }
}

$users = $conn->query("
    SELECT u.*, COUNT(b.id) as loan_count
    FROM users u
    LEFT JOIN borrowings b ON u.id = b.user_id
    GROUP BY u.id
    ORDER BY u.role, u.name
")->fetch_all(MYSQLI_ASSOC);

$conn->close();
$show_form = isset($_GET['action']) && $_GET['action'] === 'add';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Users — Admin — Bibliotheca</title>
</head>
<body>
<?php include 'nav.php'; ?>
<div class="page-header"><h2>User Management</h2></div>
<div class="container">
    <?php if ($msg): ?><div class="alert alert-success"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?= htmlspecialchars($err) ?></div><?php endif; ?>
    <div class="toolbar"><a href="admin_users.php?action=add" class="btn btn-primary">+ Add User</a></div>
    <div class="panel">
        <table>
            <thead><tr><th>User</th><th>Role</th><th>Loans</th><th>Joined</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u):
                $avatarBg = $u['role'] === 'admin'
                    ? 'linear-gradient(135deg,#e8b4c0,#c4a0b8)'
                    : 'linear-gradient(135deg,#a8c5a0,#9ec5d6)';
            ?>
            <tr>
                <td>
                    <div class="user-cell">
                        <div class="avatar" style="background:<?= $avatarBg ?>"><?= strtoupper(substr($u['name'],0,1)) ?></div>
                        <div>
                            <div class="user-name-text"><?= htmlspecialchars($u['name']) ?></div>
                            <div class="user-email"><?= htmlspecialchars($u['email']) ?></div>
                        </div>
                    </div>
                </td>
                <td><span class="badge badge-<?= $u['role'] ?>"><?= $u['role'] ?></span></td>
                <td><?= $u['loan_count'] ?> book<?= $u['loan_count'] != 1 ? 's' : '' ?></td>
                <td><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                <td>
                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                    <form method="POST" style="display:inline" onsubmit="return confirm('Delete this user?')">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-del">Delete</button>
                    </form>
                    <?php else: ?>
                        <span style="font-size:11px;color:#bbb">You</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($show_form): ?>
<div class="form-overlay">
    <div class="form-panel">
        <h3>Add New User</h3>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-group"><label>Full Name</label><input type="text" name="name" required placeholder="Jane Doe"></div>
            <div class="form-group"><label>Email</label><input type="email" name="email" required placeholder="jane@example.com"></div>
            <div class="form-group"><label>Password</label><input type="password" name="password" required placeholder="Minimum 6 characters" minlength="6"></div>
            <div class="form-group"><label>Role</label>
                <select name="role">
                    <option value="client">Reader / Client</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Add User</button>
                <a href="admin_users.php" class="btn btn-cancel">Cancel</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
</body>
</html>
