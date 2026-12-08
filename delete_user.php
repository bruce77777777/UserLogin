<?php
require 'auth.php';
requireRole('admin');

//Must be logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
//Only accepts POST(Typing URL in the browser will not do anything)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: users.php');
    exit;
}
$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

if (!$id) {
    $_SESSION['flash_error'] = 'Invalid user.';
} elseif ($id === (int) $_SESSION['user_id']) {
    //Doesn't let someone delete the account they're logged in with
    $_SESSION['flash_error'] = 'You cannot delete the account you are logged in with.';
} else {
    $stmt = $pdo->prepare('SELECT first_name, last_name FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $user = $stmt->fetch();

    if (!$user) {
        $_SESSION['flash_error'] = 'user not found.';
    } else {
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        $_SESSION['flash'] = 'User ' . $user['first_name'] . ' ' . $user['last_name'] . ' deleted.';
    }
}

header('Location: users.php');
exit;