<?php
// topbar.php: shared navigation. Include it after requireLogin()/requireRole() has run.
$navRole = $_SESSION['role'] ?? '';
$navName = $_SESSION['user_name'] ?? '';
$navCurrent = basename($_SERVER['SCRIPT_NAME']);

$navLinks = [
    'dashboard.php' => 'Dashboard',
    'books.php' => 'Books',
];
if ($navRole === 'student') {
    $navLinks['my_requests.php'] = 'My requests';
}
if (in_array($navRole, ['admin', 'librarian'], true)) {
    $navLinks['manage_books.php'] = 'Manage Books';
    $navLinks['requests.php'] = 'Requests';
    $navLinks['issued.php'] = 'Issued';
}
if ($navRole === 'admin') {
    $navLinks['users.php'] = 'Users';
}
?>
<style>
    .site-nav {
        background: #1e293b;
        color: #fff;
        padding: 12px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .site-nav a {
        color: #cbd5e1;
        text-decoration: none;
        padding: 6px 12px;
        border-radius: 4px;
        font-size: 14px;
    }

    .site-nav a:hover {
        background: #334155;
        color: #fff;
    }

    .site-nav a.active {
        background: #475569;
        color: #fff;
    }

    .site-nav .who {
        font-size: 14px;
    }

    .site-nav .nav-badge {
        background: #2563eb;
        color: #fff;
        padding: 2px 8px;
        border-radius: 10px;
        font-size: 12px;
        text-transform: capitalize;
        margin: 0 8px;
    }
</style>
<div class="site-nav">
    <div>
        <?php foreach ($navLinks as $file => $label): ?>
            <a href="<?= $file ?>" class="<?= $navCurrent === $file ? 'active' : '' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </div>
    <div class="who">
        <?= htmlspecialchars($navName) ?><span class="nav-badge"><?= htmlspecialchars($navRole) ?></span>
        <a href="logout.php">Logout</a>
    </div>
</div>