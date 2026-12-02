<?php
if (!isset($activePage, $_SESSION['admin_id'])) {
    http_response_code(404);
    return;
}
?>
<aside class="admin-sidebar">
    <nav aria-label="Beheermenu">
        <a href="admin.php"<?= $activePage === 'admin' ? ' aria-current="page"' : '' ?>>Dashboard</a>
        <a href="admin.php?games=all"<?= $activePage === 'admin-games' ? ' aria-current="page"' : '' ?>>Games</a>
        <a href="game-create.php"<?= $activePage === 'game-create' ? ' aria-current="page"' : '' ?>><span class="add-icon" aria-hidden="true">+</span> Game toevoegen</a>
        <a href="game-create.php?wishlist=1"<?= $activePage === 'wishlist-create' ? ' aria-current="page"' : '' ?>>Wishlist</a>
    </nav>
    <?php require __DIR__ . '/logout-form.php'; ?>
</aside>
