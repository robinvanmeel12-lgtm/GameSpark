<?php

require_once __DIR__ . '/app/game-data.php';

$activePage = 'games';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$game = null;
$databaseUnavailable = false;

if ($id) {
    try {
        require_once __DIR__ . '/config/conn.php';
        $game = findGameById($conn, $id);
    } catch (RuntimeException $exception) {
        error_log('GameSpark could not load a game: ' . $exception->getMessage());
        http_response_code(503);
        $databaseUnavailable = true;
    }
}

$pageTitle = ($game['name'] ?? 'Game') . ' | GameSpark';
$note = $game['note'] ?? '';
$recommendedBy = trim($game['recommended_by'] ?? '');
if ($game === null && !$databaseUnavailable) {
    http_response_code(404);
}
require __DIR__ . '/resources/views/components/header.php';
?>
<main class="page-shell" id="inhoud">
    <section class="content-panel game-detail">
        <?php if ($databaseUnavailable): ?>
            <?php require __DIR__ . '/resources/views/components/database-error.php'; ?>
        <?php elseif ($game === null): ?>
            <h1>Game niet gevonden</h1>
            <a class="button button-secondary back-link" href="games.php">← Terug naar games</a>
        <?php else: ?>
            <a class="back-link" href="games.php">← Terug naar games</a>
            <div class="detail-header">
                <?php require __DIR__ . '/resources/views/games/cover.php'; ?>
                <div class="detail-info">
                    <h1><?= escapeHtml($game['name']) ?></h1>
                    <?php require __DIR__ . '/resources/views/games/rating.php'; ?>
                    <dl class="game-facts">
                        <dt>Genre</dt><dd><?= escapeHtml($game['genre'] ?? '—') ?></dd>
                        <dt>Release</dt><dd><?= (int) $game['release_year'] ?></dd>
                        <dt>Platformen</dt><dd><?= escapeHtml(implode(', ', $game['platforms'])) ?></dd>
                        <dt>Status</dt><dd><?= escapeHtml($game['status']) ?></dd>
                        <?php if ($recommendedBy !== ''): ?>
                            <dt>Aangeraden door</dt><dd><?= escapeHtml($recommendedBy) ?></dd>
                        <?php endif; ?>
                    </dl>
                </div>
            </div>
            <div class="detail-bottom">
                <div class="review-panel">
                    <h2>Notitie</h2>
                    <?php if (trim($note) === ''): ?>
                        <p>Er is nog geen notitie voor deze game.</p>
                    <?php else: ?>
                        <p class="game-detail-note"><?= escapeHtml($note) ?></p>
                    <?php endif; ?>
                </div>
                <div class="score-panel">
                    <h2>Eindscore</h2>
                    <?php if ($game['rating'] === null): ?>
                        <p>Nog niet beoordeeld</p>
                    <?php else: ?>
                        <p><strong><?= escapeHtml($game['rating']) ?></strong> / 10</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
