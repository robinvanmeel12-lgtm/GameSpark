<?php

require_once __DIR__ . '/app/admin-auth.php';
requireAdmin();

$pageTitle = 'Dashboard | GameSpark';
$activePage = 'admin';
$query = 'SELECT * FROM gamedata ORDER BY id DESC LIMIT 3';
require_once __DIR__ . '/app/load-games.php';
require __DIR__ . '/resources/views/components/header.php';
?>
<main class="page-shell admin-layout" id="inhoud">
    <?php require __DIR__ . '/resources/views/components/admin-sidebar.php'; ?>
    <section class="admin-content" aria-labelledby="admin-title">
        <h1 id="admin-title">Dashboard</h1>
        <p class="admin-signed-in">Je bent ingelogd als <?= escapeHtml($_SESSION['admin_username']) ?>.</p>

        <section class="admin-recent" aria-labelledby="admin-recent-title">
            <div class="admin-section-heading">
                <h2 id="admin-recent-title">Recent toegevoegde games</h2>
                <a class="button button-primary" href="game-create.php"><span class="add-icon" aria-hidden="true">+</span> Game toevoegen</a>
            </div>

            <?php if ($databaseUnavailable): ?>
                <?php require __DIR__ . '/resources/views/components/database-error.php'; ?>
            <?php elseif ($games === []): ?>
                <p class="message">Er zijn nog geen games opgeslagen.</p>
            <?php else: ?>
                <ul class="admin-game-list">
                    <?php foreach ($games as $game): ?>
                        <li>
                            <a class="admin-game-row" href="game.php?id=<?= (int) $game['id'] ?>">
                                <?php require __DIR__ . '/resources/views/games/cover.php'; ?>
                                <span><strong><?= escapeHtml($game['name']) ?></strong> <span class="admin-game-year"><?= (int) $game['release_year'] ?></span></span>
                                <?php require __DIR__ . '/resources/views/games/rating.php'; ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </section>
</main>
</body>
</html>
