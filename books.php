<?php
require 'auth.php';
$user = requireLogin();
$isStudent = $user['role'] === 'student';

$q = trim($_GET['q'] ?? '');

if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt = $pdo->prepare(
        'SELECT id, title, author, isbn, total_copies, available_copies
        FROM books
        WHERE title LIKE ? OR author LIKE ? OR isbn LIKE ?
        ORDER BY title ASC'
    );
    $stmt->execute([$like, $like, $like]);
} else {
    $stmt = $pdo->query(
        'SELECT id, title, author, isbn, total_copies, available_copies
        FROM books
        ORDER BY title ASC'
    );
}
$books = $stmt->fetchAll();

//Which book does this student have an active request for?
$active = [];
if ($isStudent) {
    $s = $pdo->prepare(
        "SELECT book_id, status FROM book_requests
        WHERE user_id = ? AND status IN ('pending', 'approved')"
    );
    $s->execute([$user['id']]);
    foreach ($s->fetchAll() as $r) {
        $active[(int) $r['book_id']] = $r['status'];
    }
}

// One-Time messages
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
    <title>Books</title>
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
            max-width: 900px;
            margin: 24px auto;
            padding: 0 16px;
        }

        .search {
            display: flex;
            gap: 8px;
            margin-top: 16px;
        }

        .search input {
            flex: 1;
            padding: 10px;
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
            text-decoration: none;
        }

        .btn-grey {
            background: #6b7280;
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

        .in-stock {
            color: #166534;
            font-weight: bold;
        }

        .out-stock {
            color: #b91c1c;
            font-weight: bold;
        }

        .note {
            color: #6b7280;
            font-size: 13px;
        }

        form {
            margin: 0;
        }
    </style>
</head>

<body>
    <div class="topbar">
        <span>Logged in as <strong><?= htmlspecialchars($user['first_name']) ?></strong></span>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <h2>Book Catalogue</h2>

        <form class="search" method="get" action="books.php">
            <input type="text" name="q" placeholder="Search by title, author or ISBN"
                value="<?= htmlspecialchars($q) ?>">
            <button type="submit" class="btn">Search</button>
            <?php if ($q !== ''): ?>
                <a href="books.php" class="btn btn-grey">Clear</a>
            <?php endif; ?>
        </form>

        <?php if ($flash): ?>
            <div class="flash"><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="flash-error"><?= htmlspecialchars($flashError) ?></div>
        <?php endif; ?>

        <?php if (!$books): ?>
            <p><?= $q !== '' ? 'No books match your search.' : 'There are no books in the library yet.' ?></p>
        <?php else: ?>
            <table>
                <tr>
                    <th>Title</th>
                    <th>Author</th>
                    <th>ISBN</th>
                    <th>Availability</th>
                    <?php if ($isStudent): ?>
                        <th>Action</th><?php endif; ?>
                </tr>
                <?php foreach ($books as $b): ?>
                    <?php $available = (int) $b['available_copies']; ?>
                    <tr>
                        <td><?= htmlspecialchars($b['title']) ?></td>
                        <td><?= htmlspecialchars($b['author']) ?></td>
                        <td><?= htmlspecialchars($b['isbn']) ?></td>
                        <td>
                            <?php if ($available > 0): ?>
                                <span class="in-stock"><?= $available ?> available</span>
                            <?php else: ?>
                                <span class="out-stock">Out of stock</span>
                            <?php endif; ?>
                        </td>
                        <?php if ($isStudent): ?>
                            <td>
                                <?php if (isset($active[(int) $b['id']])): ?>
                                    <span class="note">
                                        <?= $active[(int) $b['id']] === 'pending' ? 'Request pending' : 'Issued to you' ?>
                                    </span>
                                <?php elseif ($available > 0): ?>
                                    <form method="post" action="request_book.php">
                                        <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                                        <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">
                                        <button type="submit" class="btn">Request</button>
                                    </form>
                                <?php else: ?>
                                    <span class="note">Unavailable</span>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>
</body>

</html>