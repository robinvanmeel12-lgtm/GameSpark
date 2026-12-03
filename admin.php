<?php

require_once __DIR__ . '/app/admin-auth.php';
requireAdmin();

$showAllGames = ($_GET['games'] ?? '') === 'all';
$heading = $showAllGames ? 'Games beheren' : 'Dashboard';
$pageTitle = $heading . ' | GameSpark';
$activePage = $showAllGames ? 'admin-games' : 'admin';
$query = 'SELECT * FROM gamedata ORDER BY id DESC';
if (!$showAllGames) {
    $query .= ' LIMIT 3';
}
require_once __DIR__ . '/app/load-games.php';
require __DIR__ . '/resources/views/components/header.php';
?>
<main class="page-shell admin-layout" id="inhoud">
    <?php require __DIR__ . '/resources/views/components/admin-sidebar.php'; ?>
    <section class="admin-content" aria-labelledby="admin-title">
        <h1 id="admin-title"><?= escapeHtml($heading) ?></h1>
        <?php if (!$showAllGames): ?>
            <p class="admin-signed-in">Je bent ingelogd als <?= escapeHtml($_SESSION['admin_username']) ?>.</p>
        <?php endif; ?>

        <section class="admin-recent" aria-labelledby="admin-recent-title">
            <div class="admin-section-heading">
                <h2 id="admin-recent-title"><?= $showAllGames ? 'Alle games' : 'Recent toegevoegde games' ?></h2>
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
                                <span>
                                    <strong><?= escapeHtml($game['name']) ?></strong> <span class="admin-game-year"><?= (int) $game['release_year'] ?></span>
                                    <?php if ($game['platforms'] !== []): ?>
                                        <span class="game-meta admin-game-platforms"><?= escapeHtml(implode(', ', $game['platforms'])) ?></span>
                                    <?php endif; ?>
                                </span>
                                <?php require __DIR__ . '/resources/views/games/rating.php'; ?>
                            </a>
                            <div class="admin-game-actions">
                                <?php require __DIR__ . '/resources/views/games/edit-link.php'; ?>
                                <a class="button game-delete-link" href="game-delete.php?id=<?= (int) $game['id'] ?><?= $showAllGames ? '' : '&amp;from=dashboard' ?>" aria-label="Verwijderen: <?= escapeHtml($game['name']) ?> (<?= (int) $game['release_year'] ?>)">
                                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M4 7h16 M9 7V4h6v3 M6 7l1 13h10l1-13 M10 10v7 M14 10v7"/>
                                    </svg>
                                </a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if (!$showAllGames): ?>
                    <a class="button button-secondary admin-all-games-link" href="admin.php?games=all">Alle games beheren</a>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </section>
</main>
</body>
</html>
