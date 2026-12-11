<?php
require 'auth.php';
requireRole('admin', 'librarian');

$issued = $pdo->query(
    "SELECT r.id, r.responded_at,
    b.title, b.isbn,
    u.first_name, u.last_name, u.email
    FROM book_requests r
    JOIN books b ON b.id = r.book_id
    JOIN users u ON u.id = r.user_id
    WHERE r.status = 'approved'
    ORDER BY r.responded_at ASC"
)->fetchAll();

$now = new DateTime();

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
    <title>Issued Books</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f2f4f7;
            margin: 0;
        }

        .topbar {
            background: #1e293b;
            color: #fff;
            padding: 14px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .topbar a {
            color: #fff;
            text-decoration: none;
            background: #475569;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 14px;
        }

        .topbar div a {
            margin-left: 8px;
        }

        .container {
            max-width: 1000px;
            margin: 24px auto;
            padding: 0 16px;
        }

        .btn {
            display: inline-block;
            background: #2563eb;
            color: #fff;
            padding: 8px 14px;
            border-radius: 4px;
            border: 0;
            cursor: pointer;
            font-size: 14px;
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
    <div class="topbar">
        <span>Logged in as <strong>
                <?= htmlspecialchars($_SESSION['user_name']) ?>
            </strong></span>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <h2>Issued Books (
            <?= count($issued) ?>)
        </h2>

        <?php if ($flash): ?>
            <div class="flash">
                <?= htmlspecialchars($flash) ?>
            </div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="flash-error">
                <?= htmlspecialchars($flashError) ?>
            </div>
        <?php endif; ?>

        <?php if (!$issued): ?>
            <p>No books are currently issued.</p>
        <?php else: ?>
            <table>
                <tr>
                    <th>Student</th>
                    <th>Book</th>
                    <th>Issued on</th>
                    <th>Days out</th>
                    <th>Action</th>
                </tr>
                <?php foreach ($issued as $i): ?>
                    <?php $days = (new DateTime($i['responded_at']))->diff($now)->days; ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($i['first_name'] . ' ' . $i['last_name']) ?><br>
                            <small>
                                <?= htmlspecialchars($i['email']) ?>
                            </small>
                        </td>
                        <td>
                            <?= htmlspecialchars($i['title']) ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($i['responded_at']) ?>
                        </td>
                        <td>
                            <?= (int) $days ?>
                        </td>
                        <td>
                            <form method="post" action="return_book.php"
                                onsubmit="return confirm('Mark this book as returned?');">
                                <input type="hidden" name="id" value="<?= (int) $i['id'] ?>">
                                <button type="submit" class="btn">Mark returned</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</body>

</html>