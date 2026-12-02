<?php

require_once __DIR__ . '/app/admin-auth.php';
requireAdmin();
require_once __DIR__ . '/app/game-data.php';
require_once __DIR__ . '/app/game-validation.php';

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

if ($id) {
    try {
        require_once __DIR__ . '/config/conn.php';
        $game = findGameById($conn, $id);
        if ($game !== null) {
            $platformOptions = getPlatformOptions($conn);
        }
    } catch (RuntimeException $exception) {
        error_log('GameSpark could not load a game for editing: ' . $exception->getMessage());
        http_response_code(503);
        $databaseUnavailable = true;
    }
}

if ($game === null && !$databaseUnavailable) {
    http_response_code(404);
}

$errors = [];
$message = '';

if ($game !== null && !$databaseUnavailable) {
    $name = $game['name'];
    $selectedPlatforms = $game['platforms'];
    $newPlatforms = '';
    $genre = $game['genre'] ?? '';
    $releaseYear = (string) $game['release_year'];
    $status = $game['status'];
    $rating = (string) ($game['rating'] ?? '');
    $imageUrl = $game['image_url'] ?? '';
    $note = normalizeGameNote($game['note'] ?? '');
    $recommendedBy = $game['recommended_by'] ?? '';

    if ($method === 'POST') {
        $token = filter_input(INPUT_POST, 'game_edit_token');
        $sessionToken = $_SESSION['game_edit_tokens'][$id] ?? '';

        if ($sessionToken === '' || !is_string($token) || !hash_equals($sessionToken, $token)) {
            http_response_code(403);
            $message = 'Beveiligingscontrole mislukt. Probeer het opnieuw.';
        } else {
            $name = trim((string) filter_input(INPUT_POST, 'name'));
            $selectedPlatforms = filter_input(INPUT_POST, 'platforms', FILTER_DEFAULT, FILTER_REQUIRE_ARRAY) ?: [];
            $newPlatforms = (string) filter_input(INPUT_POST, 'new_platforms');
            $platforms = submittedGamePlatforms($selectedPlatforms, $newPlatforms);
            $genre = trim((string) filter_input(INPUT_POST, 'genre'));
            $releaseYear = trim((string) filter_input(INPUT_POST, 'release_year'));
            $status = (string) filter_input(INPUT_POST, 'status');
            $rating = trim((string) filter_input(INPUT_POST, 'rating'));
            $imageUrl = trim((string) filter_input(INPUT_POST, 'image_url'));
            $submittedNote = filter_input(INPUT_POST, 'note');
            $note = is_string($submittedNote) ? normalizeGameNote($submittedNote) : $note;
            $submittedRecommendedBy = filter_input(INPUT_POST, 'recommended_by');
            $recommendedBy = is_string($submittedRecommendedBy) ? trim($submittedRecommendedBy) : $recommendedBy;
            $cleanRating = str_replace(',', '.', $rating);

            $errors = validateGame($name, $platforms, $genre, $releaseYear, $status, $cleanRating, $imageUrl, $game, $note, $recommendedBy);
            if ($errors !== []) {
                http_response_code(422);
                $message = 'Controleer de gemarkeerde velden.';
            } else {
                $duplicate = false;
                try {
                    $duplicate = hasDuplicateGame($conn, $name, (int) $releaseYear, $id);
                    if (!$duplicate) {
                        $updated = updateGame($conn, $id, [
                            'name' => $name,
                            'platform' => $platforms[0],
                            'genre' => $genre === '' ? $game['genre'] : $genre,
                            'release_year' => (int) $releaseYear,
                            'status' => $status,
                            'rating' => $cleanRating === '' ? $game['rating'] : $cleanRating,
                            'image_url' => $imageUrl === '' ? null : $imageUrl,
                            'note' => trim($note) === '' ? null : $note,
                            'recommended_by' => $recommendedBy === '' ? null : $recommendedBy,
                        ], $platforms);
                        if (!$updated) {
                            $game = null;
                            http_response_code(404);
                        } else {
                            $_SESSION['game_updated_id'] = $id;
                            header('Location: games.php#game-' . $id, true, 303);
                            exit;
                        }
                    }
                } catch (RuntimeException $exception) {
                    if ($exception instanceof PDOException && ($exception->errorInfo[1] ?? null) === 1062) {
                        $duplicate = true;
                    } else {
                        error_log('GameSpark could not update a game: ' . $exception->getMessage());
                        http_response_code(503);
                        $message = 'Opslaan is tijdelijk niet beschikbaar. Probeer het later opnieuw.';
                    }
                }

                if ($duplicate) {
                    http_response_code(409);
                    $errors['name'] = 'Er bestaat al een game met deze naam en dit releasejaar.';
                    $message = 'Controleer de gamenaam en het releasejaar.';
                }
            }
        }
    }
}

if ($game !== null) {
    $_SESSION['game_edit_tokens'][$id] ??= bin2hex(random_bytes(32));
}

$pageTitle = 'Game bewerken | GameSpark';
$activePage = 'game-edit';
require __DIR__ . '/resources/views/components/header.php';
?>
<main class="page-shell admin-layout" id="inhoud">
    <?php require __DIR__ . '/resources/views/components/admin-sidebar.php'; ?>
    <section class="admin-content" aria-labelledby="game-edit-title">
        <?php if ($databaseUnavailable): ?>
            <h1 id="game-edit-title">Game bewerken</h1>
            <?php require __DIR__ . '/resources/views/components/database-error.php'; ?>
        <?php elseif ($game === null): ?>
            <h1 id="game-edit-title">Game niet gevonden</h1>
            <a class="button button-secondary back-link" href="<?= escapeHtml($returnUrl) ?>">← Terug naar beheer</a>
        <?php else: ?>
            <h1 id="game-edit-title">Game bewerken</h1>
            <form class="game-form game-edit-form" action="game-edit.php?id=<?= $id ?><?= $fromDashboard ? '&amp;from=dashboard' : '' ?>" method="post" novalidate>
                <input type="hidden" name="game_edit_token" value="<?= escapeHtml($_SESSION['game_edit_tokens'][$id]) ?>">
                <?php if ($message !== ''): ?>
                    <p class="message" role="alert"><?= escapeHtml($message) ?></p>
                <?php endif; ?>
                <div class="game-edit-image">
                    <?php require __DIR__ . '/resources/views/games/cover.php'; ?>
                    <?php require __DIR__ . '/resources/views/games/image-url-field.php'; ?>
                </div>
                <div class="game-edit-fields">
                    <?php require __DIR__ . '/resources/views/games/form-fields.php'; ?>
                </div>
                <div class="game-form-actions">
                    <a class="button button-secondary" href="<?= escapeHtml($returnUrl) ?>">Annuleren</a>
                    <button class="button button-primary" type="submit">Opslaan</button>
                </div>
            </form>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
