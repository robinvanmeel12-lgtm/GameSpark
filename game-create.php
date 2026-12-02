<?php

require_once __DIR__ . '/app/admin-auth.php';
requireAdmin();
require_once __DIR__ . '/app/game-validation.php';
require_once __DIR__ . '/app/game-data.php';

$wishlistForm = ($_GET['wishlist'] ?? '') === '1';
$name = '';
$selectedPlatforms = [];
$newPlatforms = '';
$genre = '';
$releaseYear = '';
$status = '';
$rating = '';
$imageUrl = '';
$note = '';
$recommendedBy = '';
$message = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = (string) filter_input(INPUT_POST, 'name');
    $selectedPlatforms = filter_input(INPUT_POST, 'platforms', FILTER_DEFAULT, FILTER_REQUIRE_ARRAY) ?: [];
    $newPlatforms = (string) filter_input(INPUT_POST, 'new_platforms');
    $releaseYear = (string) filter_input(INPUT_POST, 'release_year');
    if (!$wishlistForm) {
        $genre = (string) filter_input(INPUT_POST, 'genre');
        $status = (string) filter_input(INPUT_POST, 'status');
        $rating = (string) filter_input(INPUT_POST, 'rating');
        $imageUrl = (string) filter_input(INPUT_POST, 'image_url');
        $note = normalizeGameNote((string) filter_input(INPUT_POST, 'note'));
        $recommendedBy = trim((string) filter_input(INPUT_POST, 'recommended_by'));
    }
    $token = filter_input(INPUT_POST, 'game_create_token');
    $sessionToken = $_SESSION['game_create_token'] ?? '';

    $cleanName = trim($name);
    $platforms = submittedGamePlatforms($selectedPlatforms, $newPlatforms);
    $cleanGenre = trim($genre);
    $cleanReleaseYear = trim($releaseYear);
    $cleanRating = str_replace(',', '.', trim($rating));
    $cleanImageUrl = trim($imageUrl);

    $errors = $wishlistForm
        ? validateGameBasics($cleanName, $platforms, $cleanReleaseYear)
        : validateGame($cleanName, $platforms, $cleanGenre, $cleanReleaseYear, $status, $cleanRating, $cleanImageUrl, note: $note, recommendedBy: $recommendedBy);

    if ($sessionToken === '' || !is_string($token) || !hash_equals($sessionToken, $token)) {
        http_response_code(403);
        $message = 'Beveiligingscontrole mislukt. Probeer het opnieuw.';
    } elseif ($errors !== []) {
        http_response_code(422);
        $message = 'Controleer de gemarkeerde velden.';
    } else {
        try {
            // 1. Verbinding
            require_once __DIR__ . '/config/conn.php';
            $conn->beginTransaction();

            // 2. Query
            $query = 'INSERT INTO gamedata (name, platform, genre, release_year, status, rating, image_url, note, recommended_by)
                      VALUES (:name, :platform, :genre, :release_year, :status, :rating, :image_url, :note, :recommended_by)';

            // 3. Prepare
            $statement = $conn->prepare($query);

            // 4. Execute
            $statement->execute([
                'name' => $cleanName,
                'platform' => $platforms[0],
                'genre' => $wishlistForm ? null : $cleanGenre,
                'release_year' => (int) $cleanReleaseYear,
                'status' => $wishlistForm ? 'Wishlist' : $status,
                'rating' => $wishlistForm ? null : $cleanRating,
                'image_url' => $cleanImageUrl === '' ? null : $cleanImageUrl,
                'note' => trim($note) === '' ? null : $note,
                'recommended_by' => $recommendedBy === '' ? null : $recommendedBy,
            ]);
            replaceGamePlatforms($conn, (int) $conn->lastInsertId(), $platforms);
            $conn->commit();

            $_SESSION['game_created'] = true;
            header('Location: games.php', true, 303);
            exit;
        } catch (RuntimeException $exception) {
            if (isset($conn) && $conn->inTransaction()) {
                $conn->rollBack();
            }
            if ($exception instanceof PDOException && ($exception->errorInfo[1] ?? null) === 1062) {
                http_response_code(409);
                $errors['name'] = 'Er bestaat al een game met deze naam en dit releasejaar.';
                $message = 'Controleer de gamenaam en het releasejaar.';
            } else {
                error_log('GameSpark could not add a game: ' . $exception->getMessage());
                http_response_code(503);
                $message = 'Opslaan is tijdelijk niet beschikbaar. Probeer het later opnieuw.';
            }
        }
    }
}

$databaseUnavailable = false;
try {
    require_once __DIR__ . '/config/conn.php';
    $platformOptions = getPlatformOptions($conn);
} catch (RuntimeException $exception) {
    error_log('GameSpark could not load platforms: ' . $exception->getMessage());
    http_response_code(503);
    $databaseUnavailable = true;
}

$_SESSION['game_create_token'] ??= bin2hex(random_bytes(32));

$heading = $wishlistForm ? 'Toevoegen aan Wishlist' : 'Game toevoegen';
$pageTitle = $heading . ' | GameSpark';
$activePage = $wishlistForm ? 'wishlist-create' : 'game-create';
$formAction = $wishlistForm ? 'game-create.php?wishlist=1' : 'game-create.php';
require __DIR__ . '/resources/views/components/header.php';
?>
<main class="page-shell admin-layout" id="inhoud">
    <?php require __DIR__ . '/resources/views/components/admin-sidebar.php'; ?>
    <section class="admin-content" aria-labelledby="game-create-title">
        <h1 id="game-create-title"><?= escapeHtml($heading) ?></h1>
        <?php if ($databaseUnavailable): ?>
            <?php require __DIR__ . '/resources/views/components/database-error.php'; ?>
        <?php else: ?>
        <form class="game-form" action="<?= escapeHtml($formAction) ?>" method="post" novalidate>
            <input type="hidden" name="game_create_token" value="<?= escapeHtml($_SESSION['game_create_token']) ?>">

            <?php if ($message !== ''): ?>
                <p class="message" role="alert"><?= escapeHtml($message) ?></p>
            <?php endif; ?>

            <?php require __DIR__ . '/resources/views/games/form-fields.php'; ?>
            <?php if (!$wishlistForm): ?>
                <?php require __DIR__ . '/resources/views/games/image-url-field.php'; ?>
            <?php endif; ?>

            <div class="game-form-actions">
                <a class="button button-secondary" href="admin.php">Annuleren</a>
                <button class="button button-primary" type="submit">Opslaan</button>
            </div>
        </form>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
