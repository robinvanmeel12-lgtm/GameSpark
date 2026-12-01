<?php

require_once __DIR__ . '/app/admin-auth.php';
requireAdmin();
require_once __DIR__ . '/app/game-data.php';

$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$fromDashboard = ($_GET['from'] ?? '') === 'dashboard';
$returnUrl = $fromDashboard ? 'admin.php' : 'admin.php?games=all';
$game = null;
$databaseUnavailable = false;
$message = '';

if ($id) {
    try {
        require_once __DIR__ . '/config/conn.php';
        $game = findGameById($conn, $id);

        if ($game !== null && $method === 'POST') {
            $token = filter_input(INPUT_POST, 'game_delete_token');
            $sessionToken = $_SESSION['game_delete_tokens'][$id] ?? '';

            if ($sessionToken === '' || !is_string($token) || !hash_equals($sessionToken, $token)) {
                http_response_code(403);
                $message = 'Beveiligingscontrole mislukt. Probeer het opnieuw.';
            } else {
                $deleted = deleteGameById($conn, $id);
                unset($_SESSION['game_delete_tokens'][$id]);

                if ($deleted) {
                    header('Location: ' . $returnUrl, true, 303);
                    exit;
                }

                $game = null;
            }
        }
    } catch (RuntimeException $exception) {
        error_log('GameSpark could not process game removal: ' . $exception->getMessage());
        http_response_code(503);
        $databaseUnavailable = true;
    }
}

if ($game === null && !$databaseUnavailable) {
    http_response_code(404);
}

if ($game !== null && !$databaseUnavailable) {
    $_SESSION['game_delete_tokens'][$id] ??= bin2hex(random_bytes(32));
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
            <form class="message game-delete-confirmation" action="game-delete.php?id=<?= $id ?><?= $fromDashboard ? '&amp;from=dashboard' : '' ?>" method="post">
                <input type="hidden" name="game_delete_token" value="<?= escapeHtml($_SESSION['game_delete_tokens'][$id]) ?>">
                <p><strong><?= escapeHtml($game['name']) ?></strong> (<?= (int) $game['release_year'] ?>)</p>
                <p>Je verwijdert deze game definitief uit de collectie.</p>
                <?php if ($message !== ''): ?>
                    <p class="game-field-error" role="alert"><?= escapeHtml($message) ?></p>
                <?php endif; ?>
                <div class="game-form-actions">
                    <a class="button button-secondary" href="<?= escapeHtml($returnUrl) ?>">Annuleren</a>
                    <button class="button button-danger" type="submit">Verwijderen</button>
                </div>
            </form>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
