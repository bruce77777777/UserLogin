<?php
require 'auth.php';
$currentUser = requireRole('admin');


if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

//One-time message (e.g "User Created"), shown only once then it is cleared
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);

$users = $pdo->query(
    'SELECT id, first_name, last_name, email, date_of_birth, role, created_at FROM users ORDER BY id ASC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Users</title>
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

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn {
            display: inline-block;
            background: #2563eb;
            color: #fff;
            padding: 8px 14px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 14px;
            border: 0;
            cursor: pointer;
        }

        .btn-danger {
            background: #dc2626;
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
            .flash-error {
                background: #fee2e2;
                color: #b91c1c;

                    {
                    padding: 10px;
                    border-radius: 4px;
                    margin-top: 16px;
                }
            }

            background: #dcfce7;
            color: #166534;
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
        <span>Logged in as <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
        <a href="dashboard.php">Dashboard</a>
        <a href="logout.php">Logout</a>
    </div>

    <div class="container">
        <div class="header">
            <h2>Users (<?= count($users) ?>)</h2>
            <a class="btn" href="create_user.php">+ Add User</a>
        </div>

        <?php if ($flash): ?>
            <div class="flash"><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="flash-error"><?= htmlspecialchars($flashError) ?></div>
        <?php endif; ?>

        <table>
            <tr>
                <th>ID</th>
                <th>First name</th>
                <th>Last name</th>
                <th>Email</th>
                <th>Date of birth</th>
                <th>Role</th>
                <th>Action</th>
            </tr>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= (int) $u['id'] ?></td>
                    <td><?= htmlspecialchars($u['first_name']) ?></td>
                    <td><?= htmlspecialchars($u['last_name']) ?></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><?= htmlspecialchars($u['date_of_birth']) ?></td>
                    <td><?= htmlspecialchars($u['role']) ?></td>
                    <td>
                        <?php if ((int) $u['id'] === (int) $_SESSION['user_id']): ?>
                            <em>(you)</em>
                        <?php else: ?>
                            <form method="post" action="delete_user.php" onsubmit="return confirm('Delete this user?');">
                                <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                <button type="submit" class="btn btn-danger">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</body>

</html>