<?php
require 'auth.php';
requireRole('admin', 'librarian');

//Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: manage_books.php');
    exit;
}

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

if (!$id) {
    $_SESSION['flash_error'] = 'Invalid Book.';
} else {
    $stmt = $pdo->prepare('SELECT title FROM books WHERE id = ?');
    $stmt->execute([$id]);
    $book = $stmt->fetch();

    if (!$book) {
        $_SESSION['flash_error'] = 'Book not found.';
    } else {
        $chk = $pdo->prepare("SELECT COUNT(*) FROM book_requests WHERE book_id = ? AND status = 'approved'");
        $chk->execute([$id]);
        $issued = (int) $chk->fetchColumn();

        if ($issued > 0) {
            $_SESSION['flash_error'] = '"' . $book['title'] . '" cannot be removed: ' . $issued
                . ' cop' . ($issued === 1 ? 'y is' : 'ies are') . ' currently issued to students.';
        } else {
            $pdo->prepare('DELETE FROM books WHERE id = ?')->execute([$id]);
            $_SESSION['flash'] = 'Book "' . $book['title'] . '" removed.';
        }
    }
}

header('Location: manage_books.php');
exit;