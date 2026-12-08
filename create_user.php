<?php
require 'auth.php';
requireRole('admin');

$allowedRoles = ['admin', 'librarian', 'student'];
$errors = [];
$first = $last = $email = $dob = '';
$role = 'student';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first = trim($_POST['first_name'] ?? '');
    $last = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $dob = trim($_POST['date_of_birth'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    if ($first === '')
        $errors[] = 'First name is required.';
    if ($last === '')
        $errors[] = 'Last name is required.';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    $d = DateTime::createFromFormat('Y-m-d', $dob);
    if (!$d || $d->format('Y-m-d') !== $dob) {
        $errors[] = 'Please enter a valid date of birth.';
    } elseif ($d > new DateTime('today')) {
        $errors[] = 'Date of birth cannot be in the future.';
    }

    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }

    if (!in_array($role, $allowedRoles, true)) {
        $errors[] = 'Please choose a valid role.';
    }

    if (!$errors) {
        $sql = "INSERT INTO users (first_name, last_name, email, date_of_birth, password, role)
        VALUES (?, ?, ?, ?, ?, ?)";
        try {
            $pdo->prepare($sql)->execute([
                $first,
                $last,
                $email,
                $dob,
                password_hash($password, PASSWORD_DEFAULT),
                $role,
            ]);
            $_SESSION['flash'] = 'User ' . $first . ' ' . $last . ' created as ' . $role . '.';
            header('Location: users.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'A user with that email already exists.';
            } else {
                $errors[] = 'Could not create the user. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add User</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f2f4f7;
            margin: 0;
        }

        .box {
            background: #fff;
            max-width: 400px;
            margin: 40px auto;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .1);
        }

        h2 {
            margin-top: 0;
        }

        label {
            display: block;
            margin-top: 12px;
            font-size: 14px;
        }

        input {
            width: 100%;
            padding: 9px;
            margin-top: 4px;
            box-sizing: border-box;
        }

        .actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        button,
        .cancel {
            flex: 1;
            padding: 10px;
            border-radius: 4px;
            font-size: 15px;
            text-align: center;
            text-decoration: none;
            box-sizing: border-box;
        }

        button {
            background: #2563eb;
            color: #fff;
            border: 0;
            cursor: pointer;
        }

        .cancel {
            background: #e5e7eb;
            color: #111;
        }

        .error {
            background: #fee2e2;
            color: #b91c1c;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .error ul {
            margin: 0;
            padding-left: 18px;
        }
    </style>
</head>

<body>
    <div class="box">
        <h2>Add User</h2>

        <?php if ($errors): ?>
            <div class="error">
                <ul>
                    <?php foreach ($errors as $e): ?>
                        <li>
                            <?= htmlspecialchars($e) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="create_user.php">
            <label for="first_name">First name</label>
            <input type="text" id="first_name" name="first_name" required value="<?= htmlspecialchars($first) ?>">

            <label for="last_name">Last name</label>
            <input type="text" id="last_name" name="last_name" required value="<?= htmlspecialchars($last) ?>">

            <label for="email">Email</label>
            <input type="email" id="email" name="email" required value="<?= htmlspecialchars($email) ?>">

            <label for="date_of_birth">Date of birth</label>
            <input type="date" id="date_of_birth" name="date_of_birth" required value="<?= htmlspecialchars($dob) ?>">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required minlength="6">

            <label for="role">Role</label>
            <select id="role" name="role" style="width: 100%; padding: 9px; margin-top: 4px; box-sizing: border-box;">
                <?php foreach ($allowedRoles as $r): ?>
                    <option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                <?php endforeach; ?>
            </select>

            <div class="actions">
                <a class="cancel" href="users.php">Cancel</a>
                <button type="submit">Create User</button>
            </div>
        </form>
    </div>
</body>

</html>