<?php
require 'auth.php';
$user = requireLogin();
$role = $user['role'];
$pending = 0;
$out = 0;
if (in_array($role, ['admin', 'librarian'], true)) {
    $pending = (int) $pdo->query("SELECT COUNT(*) FROM book_requests WHERE status = 'pending'")->fetchColumn();
    $out = (int) $pdo->query("SELECT COUNT(*) FROM book_requests WHERE status = 'approved'")->fetchColumn();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard</title>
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

        .container {
            max-width: 700px;
            margin: 24px auto;
            padding: 0 16px;
        }

        .badge {
            background: #2563eb;
            color: #fff;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 12px;
            text-transform: capitalize;
        }

        .menu a {
            display: block;
            background: #fff;
            padding: 16px;
            margin-top: 12px;
            border-radius: 6px;
            text-decoration: none;
            color: #111;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .08);
        }
    </style>
</head>

<body>
    <div class="topbar">
        <span>Logged in as <strong>
                <?= htmlspecialchars($user['first_name']) ?>
            </strong>
            <span class="badge">
                <?= htmlspecialchars($role) ?>
            </span></span>
        <a href="logout.php">Logout</a>
    </div>

    <div class="container">
        <h2>Welcome,
            <?= htmlspecialchars($user['first_name']) ?>!
        </h2>

        <div class="menu">
            <a href="books.php">Search Books</a>
            <?php if ($role === 'admin'): ?>
                <a href="users.php">Manage users</a>
            <?php endif; ?>

            <?php if (in_array($role, ['admin', 'librarian'], true)): ?>
                <a href="manage_books.php">Manage books</a>
                <a href="requests.php">Book requests (<?= $pending ?> pending)</a>
                <a href="issued.php">Issued books (<?= $out ?> out)</a>
            <?php endif; ?>

            <?php if ($role === 'student'): ?>
                <a href="my_requests.php">My requests</a>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>