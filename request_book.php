<?php
require 'auth.php';
$user = requireRole('student');

//Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: books.php');
    exit;
}

$bookId = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
$q = trim($_POST['q'] ?? '');
$back = 'books.php' . ($q !== '' ? '?q=' . urlencode($q) : '');

if (!$bookId) {
    $_SESSION['flash_error'] = "Invalid book.";
} else {
    $stmt = $pdo->prepare('SELECT title, available_copies FROM books WHERE id = ?');
    $stmt->execute([$bookId]);
    $book = $stmt->fetch();

    if (!$book) {
        $_SESSION['flash_error'] = 'book not found.';
    } elseif ((int) $book['available_copies'] < 1) {
        $_SESSION['flash_error'] = 'Sorry, no copies of "' . $book['title'] . '" are available right now';
    } else {
        //Does this student have an active request for this book?
        $check = $pdo->prepare(
            "SELECT id FROM book_requests
            WHERE user_id = ? AND book_id = ? AND status IN ('pending', 'approved')"
        );
        $check->execute([$user['id'], $bookId]);

        if ($check->fetch()) {
            $_SESSION['flash_error'] = 'You already have an active request for "' . $book['title'] . '".';
        } else {
            $pdo->prepare('INSERT into book_requests (user_id, book_id) VALUES (?, ?)')
                ->execute([
                    $user['id'],  //user id
                    $bookId,      //book id
                ]);
            $_SESSION['flash'] = 'Request sent for "' . $book['title'] . '". A librarian will respond soon.';
        }
    }
}
header('Location: ' . $back);
exit;