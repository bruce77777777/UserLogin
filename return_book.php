<?php
require 'auth.php';
requireRole('admin', 'librarian');

//Only accept POST

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: issued.php');
    exit;
}

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

if (!$id) {
    $_SESSION['flash_error'] = 'Invalid request.';
    header('Location: issued.php');
    exit;
}

try {
    $pdo->beginTransaction();

    //Lock this request row so it can't be returned twice at the same moment
    $stmt = $pdo->prepare('SELECT id, book_id, status FROM book_requests WHERE id = ? FOR UPDATE');
    $stmt->execute([$id]);
    $req = $stmt->fetch();

    if (!$req || $req['status'] !== 'approved') {
        $pdo->rollBack();
        $_SESSION['flash_error'] = 'That book was already returned or is not currently issued';
        header('Location: issued.php');
        exit;
    }

    //Put one copy back on the shelf but never above the total
    $upd = $pdo->prepare(
        'UPDATE books SET available_copies = available_copies + 1
        WHERE id = ? AND available_copies < total_copies'
    );
    $upd->execute([$req['book_id']]);

    if ($upd->rowCount() === 0) {
        $pdo->rollBack();
        $_SESSION['flash_error'] = 'The stock for this book is already full, so the return cannot be recorded.
        Please check the stock in Manage Books.';
        header('Location: issued.php');
        exit;
    }
    $pdo->prepare("UPDATE book_requests SET status = 'returned', returned_at = NOW() WHERE id = ?")
        ->execute([$id]);

    $pdo->commit();
    $_SESSION['flash'] = 'Book marked as returned. Stock updated.';
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['flash_error'] = 'Something went wrong. Please try again.';
}
header('Location: issued.php');
exit;