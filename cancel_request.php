<?php
require 'auth.php';
$user = requireRole('student');

//Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my_requests.php');
    exit;
}

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

if (!$id) {
    $_SESSION['flash_error'] = 'Invalid request.';
} else {
    //Only the student's own request and only while its still pending
    $stmt = $pdo->prepare("DELETE FROM book_requests WHERE id = ? AND user_id = ? AND status = 'pending'");
    $stmt->execute([
        $id,     //request id
        $user['id'],     //must belong to this student
    ]);

    if ($stmt->rowCount() > 0) {
        $_SESSION['flash'] = 'Request cancelled.';
    } else {
        $_SESSION['flash_error'] = 'That request cannot be cancelled. It was already handled or is not yours.';
    }
}

header('Location: my_requests.php');
exit;