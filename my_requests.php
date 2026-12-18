<?php
require 'auth.php';
$user = requireRole('student');

$stmt = $pdo->prepare(
    'SELECT r.id, r.status, r.requested_at, r.responded_at, r.returned_at,
    b.title, b.author
    FROM book_requests r
    JOIN books b ON b.id = r.book_id
    WHERE r.user_id = ?
    ORDER BY r.requested_at DESC'
);
$stmt->execute([$user['id']]);
$requests = $stmt->fetchAll();

$labels = [
    'pending' => 'Waiting for the librarian',
    'approved' => 'Issued to you (please return it)',
    'rejected' => 'Rejected',
    'returned' => 'Returned',
];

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
    <title>My Requests</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f2f4f7;
            margin: 0;
        }

        .container {
            max-width: 900px;
            margin: 24px auto;
            padding: 0 16px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            margin-top: 16px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .08);
        }

        th,
        td {
            padding: 10px 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            font-size: 14px;
        }

        th {
            background: #f8fafc;
        }

        .status {
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 12px;
            white-space: nowrap;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-approved {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-rejected {
            background: #fee2e2;
            color: #b91c1c;
        }

        .status-returned {
            background: #dcfce7;
            color: #166534;
        }

        .btn {
            background: #dc2626;
            color: #fff;
            padding: 6px 12px;
            border-radius: 4px;
            border: 0;
            cursor: pointer;
            font-size: 13px;
        }

        .flash {
            background: #dcfce7;
            color: #166534;
            padding: 10px;
            border-radius: 4px;
            margin-top: 16px;
        }

        .flash-error {
            background: #fee2e2;
            color: #b91c1c;
            padding: 10px;
            border-radius: 4px;
            margin-top: 16px;
        }

        form {
            margin: 0;
        }
    </style>
</head>

<body>
    <?php include 'topbar.php'; ?>

    <div class="container">
        <h2>My Requests (<?= count($requests) ?>)</h2>

        <?php if ($flash): ?>
            <div class="flash"><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="flash-error"><?= htmlspecialchars($flashError) ?></div>
        <?php endif; ?>

        <?php if (!$requests): ?>
            <p>You haven't requested any books yet. <a href="books.php">Browse the catalogue</a>.</p>
        <?php else: ?>
            <table>
                <tr>
                    <th>Book</th>
                    <th>Status</th>
                    <th>Requested</th>
                    <th>Issued</th>
                    <th>Returned</th>
                    <th>Action</th>
                </tr>
                <?php foreach ($requests as $r): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($r['title']) ?><br>
                            <small><?= htmlspecialchars($r['author']) ?></small>
                        </td>
                        <td>
                            <span class="status status-<?= htmlspecialchars($r['status']) ?>">
                                <?= htmlspecialchars($labels[$r['status']] ?? $r['status']) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($r['requested_at']) ?></td>
                        <td><?= $r['status'] === 'rejected' || $r['status'] === 'pending'
                            ? '-' : htmlspecialchars($r['responded_at'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($r['returned_at'] ?? '-') ?></td>
                        <td>
                            <?php if ($r['status'] === 'pending'): ?>
                                <form method="post" action="cancel_request.php" onsubmit="return confirm('Cancel this request?');">
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <button type="submit" class="btn">Cancel</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</body>

</html>