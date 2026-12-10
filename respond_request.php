<?php
require 'auth.php';
requireRole('admin', 'librarian');

//Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: requests.php');
    exit;
}

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
$action = $_POST['action'] ?? '';

if (!$id || !in_array($action, ['approve', 'reject'], true)) {
    $_SESSION['flash_error'] = "Invalid request.";
    header('Location: requests.php');
    exit;
}

try {
    $pdo->beginTransaction();

    //Lock this request row so nobody else can respond to it at the same moment
    $stmt = $pdo->prepare('SELECT id, book_id, status FROM book_requests WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $req = $stmt->fetch();

    if (!$req || $req['status'] !== 'pending') {
        $pdo->rollBack();
        $_SESSION['flash_error'] = 'That request was already handled or no longer exists.';
        header('Location: requests.php');
        exit;
    }

    if ($action === 'approve') {
        //Take one copy off the shelf, but only if one is still there
        $upd = $pdo->prepare(
            'UPDATE books SET available_copies = available_copies - 1
            WHERE id = ? AND available_copies > 0'
        );
        $upd->execute([$req['book_id']]);

        if ($upd->rowCount() === 0) {
            $pdo->rollBack();
            $_SESSION['flash_error'] = 'No copies are available, so this request cannot be approved.';
            header('Location: requests.php');
            exit;
        }

        $pdo->prepare("UPDATE book_requests SET status = 'approved', responded_at = NOW() WHERE id = ?")
            ->execute([$id]);
        $message = 'Request approved. One copy has been issued.';
    } else {
        $pdo->prepare("UPDATE book_requests SET status = 'rejected', responded_at = NOW() WHERE id = ?")
            ->execute([$id]);
        $message = 'Request rejected.';
    }

    $pdo->commit();
    $_SESSION['flash'] = $message;
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['flash_error'] = 'Something went wrong. Please try again.';
}

header('Location: requests.php');
exit;