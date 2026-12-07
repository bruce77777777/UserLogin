<?php
// auth.php needs to be included at the top of every page
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db.php';

// Makes sure someone is logged in.Returns their current data from the database.
function requireLogin(): array
{
    global $pdo;

    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    $stmt = $pdo->prepare('SELECT id, first_name,last_name, role FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    //The account was deleted while the person was logged in
    if (!$user) {
        session_unset();
        session_destroy();
        header('Location: login.php');
        exit;
    }

    $_SESSION['user_name'] = $user['first_name'];
    $_SESSION['role'] = $user['role'];
    return $user;
}

//Same as above but also only let's the listed roles in
function requireRole(string ...$roles): array
{
    $user = requireLogin();

    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('403 Forbidden: you do not have permission to view this page. <a href="dashboard.php">Back to 
        dashboard</a>');
    }
    return $user;
}