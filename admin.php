<?php

require_once __DIR__ . '/app/admin-auth.php';
requireAdmin();

$_SESSION['logout_token'] ??= bin2hex(random_bytes(32));

$pageTitle = 'Admin | GameSpark';
$activePage = 'admin';
require __DIR__ . '/resources/views/components/header.php';
?>
<main class="page-shell login-page" id="inhoud">
    <section class="content-panel" aria-labelledby="admin-title">
        <h1 id="admin-title">Admin</h1>
        <div class="admin-actions">
            <p class="message" role="status">Je bent ingelogd als <?= escapeHtml($_SESSION['admin_username']) ?>.</p>
            <a class="button button-primary" href="game-create.php">Game toevoegen</a>
            <form action="logout.php" method="post">
                <input type="hidden" name="logout_token" value="<?= escapeHtml($_SESSION['logout_token']) ?>">
                <button class="button button-secondary" type="submit">Uitloggen</button>
            </form>
        </div>
    </section>
</main>
</body>
</html>
