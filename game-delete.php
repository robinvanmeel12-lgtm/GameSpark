<?php

require_once __DIR__ . '/app/admin-auth.php';
requireAdmin();
require_once __DIR__ . '/app/game-data.php';

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$returnUrl = ($_GET['from'] ?? '') === 'dashboard' ? 'admin.php' : 'admin.php?games=all';
$game = null;
$databaseUnavailable = false;

if ($id) {
    try {
        require_once __DIR__ . '/config/conn.php';
        $game = findGameById($conn, $id);
    } catch (RuntimeException $exception) {
        error_log('GameSpark could not load delete confirmation: ' . $exception->getMessage());
        http_response_code(503);
        $databaseUnavailable = true;
    }
}

if ($game === null && !$databaseUnavailable) {
    http_response_code(404);
}

$pageTitle = 'Game verwijderen | GameSpark';
$activePage = 'game-delete';
require __DIR__ . '/resources/views/components/header.php';
?>
<main class="page-shell admin-layout" id="inhoud">
    <?php require __DIR__ . '/resources/views/components/admin-sidebar.php'; ?>
    <section class="admin-content" aria-labelledby="game-delete-title">
        <?php if ($databaseUnavailable): ?>
            <h1 id="game-delete-title">Game verwijderen</h1>
            <?php require __DIR__ . '/resources/views/components/database-error.php'; ?>
        <?php elseif ($game === null): ?>
            <h1 id="game-delete-title">Game niet gevonden</h1>
            <a class="button button-secondary back-link" href="<?= escapeHtml($returnUrl) ?>">← Terug naar beheer</a>
        <?php else: ?>
            <h1 id="game-delete-title">Game verwijderen?</h1>
            <div class="message game-delete-confirmation">
                <p><strong><?= escapeHtml($game['name']) ?></strong> (<?= (int) $game['release_year'] ?>)</p>
                <p>Verwijderen is nog niet beschikbaar.</p>
                <div class="game-form-actions">
                    <a class="button button-secondary" href="<?= escapeHtml($returnUrl) ?>">Annuleren</a>
                    <button class="button" type="button" disabled>Verwijderen</button>
                </div>
            </div>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
