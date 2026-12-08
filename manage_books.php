<?php
require 'auth.php';
requireRole('admin', 'librarian');

$errors = [];
$title = $author = $isbn = '';
$copiesRaw = '1';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $isbn = trim($_POST['isbn'] ?? '');
    $copiesRaw = trim($_POST['copies'] ?? '');
    $copies = filter_var($copiesRaw, FILTER_VALIDATE_INT);

    if ($title === '' || strlen($title) > 200) {
        $errors[] = 'Title is required (max 200  characters).';
    }
    if ($author === '' || strlen($author) > 150) {
        $errors[] = 'Author is required (max 150 characters).';
    }
    if ($isbn === '' || strlen($isbn) > 20) {
        $errors[] = 'ISBN is required (max 20 characters).';
    }
    if ($copies === false || $copies < 1 || $copies > 1000) {
        $errors[] = 'Copies must be a whole number between 1 and 1000.';
    }

    if (!$errors) {
        $sql = "INSERT INTO books (title, author, isbn, total_copies, available_copies)
        VALUES (?, ?, ?, ?, ?)";
        try {
            $pdo->prepare($sql)->execute([
                $title,     //title
                $author,    //author
                $isbn,      //isbn
                $copies,    //total_copies
                $copies,    //available_copies (all copies are on the shelf at the start)
            ]);
            $_SESSION['flash'] = 'Book "' . $title . '" added.';
            header('Location: manage_books.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === 23000) {
                $errors[] = 'A book with that ISBN alerady exists.';
            } else {
                $errors[] = 'Could not add the book.Please try again.';
            }
        }
    }
}

//One-time messages, shown once  then cleared
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$flashError = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_error']);

$books = $pdo->query(
    'SELECT id, title, author, isbn, total_copies, available_copies
    from books ORDER BY title ASC'
)->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Books</title>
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

        .card {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .08);
            margin-top: 16px;
        }

        .grid {
            display: grid;
            grid-template-columns: 2fr 2fr 1.5fr 1fr;
            gap: 12px;
        }

        label {
            display: block;
            font-size: 13px;
            margin-bottom: 4px;
        }

        input {
            width: 100%;
            padding: 9px;
            box-sizing: border-box;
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

        .btn-danger {
            background: #dc2626;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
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

        .flash-error,
        .error {
            background: #fee2e2;
            color: #b91c1c;
            padding: 10px;
            border-radius: 4px;
            margin-top: 16px;
            font-size: 14px;
        }

        .error ul {
            margin: 0;
            padding-left: 18px;
        }

        .in-stock {
            color: #166534;
            font-weight: bold;
        }

        .out-stock {
            color: #b91c1c;
            font-weight: bold;
        }

        form {
            margin: 0;
        }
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
        <h2>Manage Books</h2>

        <?php if ($flash): ?>
            <div class="flash"><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="flash-error"><?= htmlspecialchars($flashError) ?></div>
        <?php endif; ?>
        <?php if ($errors): ?>
            <div class="error">
                <ul>
                    <?php foreach ($errors as $e): ?>
                        <li><?= htmlspecialchars($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card">
            <strong>Add a book</strong>
            <form method="post" action="manage_books.php" style="margin-top:12px;">
                <div class="grid">
                    <div>
                        <label for="title">Title</label>
                        <input type="text" id="title" name="title" required maxlength="200"
                            value="<?= htmlspecialchars($title) ?>">
                    </div>
                    <div>
                        <label for="author">Author</label>
                        <input type="text" id="author" name="author" required maxlength="150"
                            value="<?= htmlspecialchars($author) ?>">
                    </div>
                    <div>
                        <label for="isbn">ISBN</label>
                        <input type="text" id="isbn" name="isbn" required maxlength="20"
                            value="<?= htmlspecialchars($isbn) ?>">
                    </div>
                    <div>
                        <label for="copies">Copies</label>
                        <input type="number" id="copies" name="copies" required min="1" max="1000"
                            value="<?= htmlspecialchars($copiesRaw) ?>">
                    </div>
                </div>
                <button type="submit" class="btn" style="margin-top:14px;">Add Book</button>
            </form>
        </div>

        <h3>All books (<?= count($books) ?>)</h3>
        <table>
            <tr>
                <th>Title</th>
                <th>Author</th>
                <th>ISBN</th>
                <th>Available / Total</th>
                <th>Action</th>
            </tr>
            <?php foreach ($books as $b): ?>
                <tr>
                    <td><?= htmlspecialchars($b['title']) ?></td>
                    <td><?= htmlspecialchars($b['author']) ?></td>
                    <td><?= htmlspecialchars($b['isbn']) ?></td>
                    <td>
                        <?php if ((int) $b['available_copies'] > 0): ?>
                            <span class="in-stock"><?= (int) $b['available_copies'] ?> / <?= (int) $b['total_copies'] ?></span>
                        <?php else: ?>
                            <span class="out-stock">Out of stock (0 / <?= (int) $b['total_copies'] ?>)</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="post" action="delete_book.php" onsubmit="return confirm('Remove this book?');">
                            <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                            <button type="submit" class="btn btn-danger">Remove</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</body>

</html>