<?php

require_once __DIR__ . '/app/admin-auth.php';
requireAdmin();
require_once __DIR__ . '/app/game-validation.php';

$name = '';
$platform = '';
$genre = '';
$releaseYear = '';
$status = '';
$rating = '';
$imageUrl = '';
$message = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = (string) filter_input(INPUT_POST, 'name');
    $platform = (string) filter_input(INPUT_POST, 'platform');
    $genre = (string) filter_input(INPUT_POST, 'genre');
    $releaseYear = (string) filter_input(INPUT_POST, 'release_year');
    $status = (string) filter_input(INPUT_POST, 'status');
    $rating = (string) filter_input(INPUT_POST, 'rating');
    $imageUrl = (string) filter_input(INPUT_POST, 'image_url');
    $token = filter_input(INPUT_POST, 'game_create_token');
    $sessionToken = $_SESSION['game_create_token'] ?? '';

    $cleanName = trim($name);
    $cleanPlatform = trim($platform);
    $cleanGenre = trim($genre);
    $cleanReleaseYear = trim($releaseYear);
    $cleanRating = str_replace(',', '.', trim($rating));
    $cleanImageUrl = trim($imageUrl);

    if ($sessionToken === '' || !is_string($token) || !hash_equals($sessionToken, $token)) {
        http_response_code(403);
        $message = 'Beveiligingscontrole mislukt. Probeer het opnieuw.';
    } elseif (($errors = validateGame($cleanName, $cleanPlatform, $cleanGenre, $cleanReleaseYear, $status, $cleanRating, $cleanImageUrl)) !== []) {
        http_response_code(422);
        $message = 'Controleer de gemarkeerde velden.';
    } else {
        try {
            // 1. Verbinding
            require_once __DIR__ . '/config/conn.php';

            // 2. Query
            $query = 'INSERT INTO gamedata (name, platform, genre, release_year, status, rating, image_url)
                      VALUES (:name, :platform, :genre, :release_year, :status, :rating, :image_url)';

            // 3. Prepare
            $statement = $conn->prepare($query);

            // 4. Execute
            $statement->execute([
                'name' => $cleanName,
                'platform' => $cleanPlatform,
                'genre' => $cleanGenre,
                'release_year' => (int) $cleanReleaseYear,
                'status' => $status,
                'rating' => $cleanRating,
                'image_url' => $cleanImageUrl,
            ]);

            $_SESSION['game_created'] = true;
            header('Location: games.php', true, 303);
            exit;
        } catch (RuntimeException $exception) {
            if ($exception instanceof PDOException && ($exception->errorInfo[1] ?? null) === 1062) {
                $message = 'Er bestaat al een game met deze naam en dit releasejaar.';
            } else {
                error_log('GameSpark could not add a game: ' . $exception->getMessage());
                http_response_code(503);
                $message = 'Opslaan is tijdelijk niet beschikbaar. Probeer het later opnieuw.';
            }
        }
    }
}

$_SESSION['game_create_token'] ??= bin2hex(random_bytes(32));

$pageTitle = 'Game toevoegen | GameSpark';
$activePage = 'game-create';
require __DIR__ . '/resources/views/components/header.php';
?>
<main class="page-shell admin-layout" id="inhoud">
    <?php require __DIR__ . '/resources/views/components/admin-sidebar.php'; ?>
    <section class="admin-content" aria-labelledby="game-create-title">
        <h1 id="game-create-title">Game toevoegen</h1>
        <form class="game-form" action="game-create.php" method="post" novalidate>
            <input type="hidden" name="game_create_token" value="<?= escapeHtml($_SESSION['game_create_token']) ?>">

            <?php if ($message !== ''): ?>
                <p class="message" role="alert"><?= escapeHtml($message) ?></p>
            <?php endif; ?>

            <div class="game-field">
                <label for="name">Naam</label>
                <input type="text" id="name" name="name" maxlength="255" value="<?= escapeHtml($name) ?>" required<?= isset($errors['name']) ? ' aria-invalid="true" aria-describedby="name-error"' : '' ?>>
                <?php if (isset($errors['name'])): ?>
                    <p class="game-field-error" id="name-error"><?= escapeHtml($errors['name']) ?></p>
                <?php endif; ?>
            </div>

            <div class="game-field">
                <label for="platform">Platform</label>
                <input type="text" id="platform" name="platform" maxlength="100" value="<?= escapeHtml($platform) ?>" required<?= isset($errors['platform']) ? ' aria-invalid="true" aria-describedby="platform-error"' : '' ?>>
                <?php if (isset($errors['platform'])): ?>
                    <p class="game-field-error" id="platform-error"><?= escapeHtml($errors['platform']) ?></p>
                <?php endif; ?>
            </div>

            <div class="game-field">
                <label for="genre">Genre</label>
                <input type="text" id="genre" name="genre" maxlength="100" value="<?= escapeHtml($genre) ?>" required<?= isset($errors['genre']) ? ' aria-invalid="true" aria-describedby="genre-error"' : '' ?>>
                <?php if (isset($errors['genre'])): ?>
                    <p class="game-field-error" id="genre-error"><?= escapeHtml($errors['genre']) ?></p>
                <?php endif; ?>
            </div>

            <div class="game-field">
                <label for="release_year">Releasejaar</label>
                <input type="text" id="release_year" name="release_year" inputmode="numeric" pattern="[1-9][0-9]{3}" value="<?= escapeHtml($releaseYear) ?>" required<?= isset($errors['release_year']) ? ' aria-invalid="true" aria-describedby="release_year-error"' : '' ?>>
                <?php if (isset($errors['release_year'])): ?>
                    <p class="game-field-error" id="release_year-error"><?= escapeHtml($errors['release_year']) ?></p>
                <?php endif; ?>
            </div>

            <div class="game-field">
                <label for="status">Status</label>
                <select id="status" name="status" required<?= isset($errors['status']) ? ' aria-invalid="true" aria-describedby="status-error"' : '' ?>>
                    <option value="">Kies een status</option>
                    <?php foreach (GAME_STATUSES as $option): ?>
                        <option value="<?= escapeHtml($option) ?>"<?= $status === $option ? ' selected' : '' ?>><?= escapeHtml($option) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['status'])): ?>
                    <p class="game-field-error" id="status-error"><?= escapeHtml($errors['status']) ?></p>
                <?php endif; ?>
            </div>

            <div class="game-field">
                <label for="rating">Beoordeling (1–10)</label>
                <input type="text" id="rating" name="rating" inputmode="decimal" value="<?= escapeHtml($rating) ?>" required<?= isset($errors['rating']) ? ' aria-invalid="true" aria-describedby="rating-error"' : '' ?>>
                <?php if (isset($errors['rating'])): ?>
                    <p class="game-field-error" id="rating-error"><?= escapeHtml($errors['rating']) ?></p>
                <?php endif; ?>
            </div>

            <div class="game-field">
                <label for="image_url">Afbeeldings-URL</label>
                <input type="url" id="image_url" name="image_url" maxlength="2048" value="<?= escapeHtml($imageUrl) ?>" required<?= isset($errors['image_url']) ? ' aria-invalid="true" aria-describedby="image_url-error"' : '' ?>>
                <?php if (isset($errors['image_url'])): ?>
                    <p class="game-field-error" id="image_url-error"><?= escapeHtml($errors['image_url']) ?></p>
                <?php endif; ?>
            </div>

            <div class="game-form-actions">
                <a class="button button-secondary" href="admin.php">Annuleren</a>
                <button class="button button-primary" type="submit">Opslaan</button>
            </div>
        </form>
    </section>
</main>
</body>
</html>
