<?php
if (!isset($pageTitle, $activePage)) {
    http_response_code(404);
    return;
}

require_once __DIR__ . '/../../../app/helpers.php';
require_once __DIR__ . '/../../../app/admin-auth.php';
$accountPage = isAdminLoggedIn() ? 'admin' : 'login';
$accountLabel = $accountPage === 'admin' ? 'Admin' : 'Inloggen';
$accountActive = $activePage === $accountPage || ($accountPage === 'admin' && in_array($activePage, ['admin-games', 'game-create', 'wishlist-create', 'game-edit', 'game-delete'], true));
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escapeHtml($pageTitle) ?></title>
    <link rel="stylesheet" href="css/style.css">
    <script src="js/site.js" defer></script>
</head>
<body>
<header class="site-header">
    <div class="header-inner">
        <a class="site-brand" href="index.php">
            <img src="img/controller.svg" alt="" width="34" height="26">
            GameSpark
        </a>

        <nav class="desktop-nav" aria-label="Hoofdnavigatie">
            <a href="index.php"<?= $activePage === 'home' ? ' aria-current="page"' : '' ?>>Home</a>
            <a href="games.php"<?= $activePage === 'games' ? ' aria-current="page"' : '' ?>>Games</a>
            <a href="<?= $accountPage ?>.php"<?= $accountActive ? ' aria-current="page"' : '' ?>><?= $accountLabel ?></a>
        </nav>

        <details class="mobile-menu">
            <summary aria-label="Navigatiemenu"><span class="menu-icon" aria-hidden="true"></span></summary>
            <nav aria-label="Mobiele navigatie">
                <a href="index.php"<?= $activePage === 'home' ? ' aria-current="page"' : '' ?>>Home</a>
                <a href="games.php"<?= $activePage === 'games' ? ' aria-current="page"' : '' ?>>Games</a>
                <?php if ($accountPage === 'admin'): ?>
                    <a href="game-create.php"<?= $activePage === 'game-create' ? ' aria-current="page"' : '' ?>><span class="add-icon" aria-hidden="true">+</span> Game toevoegen</a>
                    <a href="game-create.php?wishlist=1"<?= $activePage === 'wishlist-create' ? ' aria-current="page"' : '' ?>>Wishlist</a>
                <?php endif; ?>
                <a href="<?= $accountPage ?>.php"<?= $activePage === $accountPage ? ' aria-current="page"' : '' ?>><?= $accountLabel ?></a>
                <?php if ($accountPage === 'admin'): ?>
                    <?php require __DIR__ . '/logout-form.php'; ?>
                <?php endif; ?>
            </nav>
        </details>
    </div>
</header>
