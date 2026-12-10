<?php
require 'auth.php';
requireRole('admin', 'librarian');

$requests = $pdo->query(
    "SELECT r.id, r.requested_at, 
    b.title, b.available_copies,
    u.first_name, u.last_name, u.email
    FROM book_requests r
    JOIN books b ON b.id = r.book_id
    JOIN users u ON u.id = r.user_id
    WHERE r.status = 'pending'
    ORDER BY r.requested_at ASC"
)->fetchAll();

//One-time messages
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Book Requests</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f2f4f7; margin: 0; }
        .topbar { background: #1e293b; color: #fff; padding: 14px 24px;
                  display: flex; justify-content: space-between; align-items: center; }
        .topbar a { color: #fff; text-decoration: none; background: #475569;
                    padding: 6px 12px; border-radius: 4px; font-size: 14px; }
        .topbar div a { margin-left: 8px; }
        .container { max-width: 1000px; margin: 24px auto; padding: 0 16px; }
        .btn { display: inline-block; background: #16a34a; color: #fff; padding: 8px 14px;
               border-radius: 4px; border: 0; cursor: pointer; font-size: 14px; }
        .btn-danger { background: #dc2626; }
        .btn[disabled] { background: #9ca3af; cursor: not-allowed; }
        table { width: 100%; border-collapse: collapse; background: #fff; margin-top: 16px;
                box-shadow: 0 2px 10px rgba(0,0,0,.08); }
        th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #e5e7eb; font-size: 14px; }
        th { background: #f8fafc; }
        .flash { background: #dcfce7; color: #166534; padding: 10px; border-radius: 4px; margin-top: 16px; }
        .flash-error { background: #fee2e2; color: #b91c1c; padding: 10px; border-radius: 4px; margin-top: 16px; }
        .in-stock { color: #166534; font-weight: bold; }
        .out-stock { color: #b91c1c; font-weight: bold; }
        .actions { display: flex; gap: 8px; }
        form { margin: 0; }
    </style>
</head>
<body>
    <div class="topbar">
        <span>Logged in as <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <h2>Pending Requests (<?= count($requests) ?>)</h2>

        <?php if ($flash): ?>
            <div class="flash"><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="flash-error"><?= htmlspecialchars($flashError) ?></div>
        <?php endif; ?>

        <?php if (!$requests): ?>
            <p>No pending requests.</p>
        <?php else: ?>
            <table>
                <tr>
                    <th>Student</th>
                    <th>Book</th>
                    <th>Stock</th>
                    <th>Requested</th>
                    <th>Respond</th>
                </tr>
                <?php foreach ($requests as $r): ?>
                    <?php $available = (int)$r['available_copies']; ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($r['first_name'] . ' ' . $r['last_name']) ?><br>
                            <small><?= htmlspecialchars($r['email']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($r['title']) ?></td>
                        <td>
                            <?php if ($available > 0): ?>
                                <span class="in-stock"><?= $available ?> available</span>
                            <?php else: ?>
                                <span class="out-stock">Out of stock</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($r['requested_at']) ?></td>
                        <td>
                            <form method="post" action="respond_request.php">
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <div class="actions">
                                    <button type="submit" name="action" value="approve" class="btn"
                                            <?= $available < 1 ? 'disabled' : '' ?>>Approve</button>
                                    <button type="submit" name="action" value="reject" class="btn btn-danger"
                                            onclick="return confirm('Reject this request?');">Reject</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</body>
</html>