<?php

require_once __DIR__ . '/app/admin-auth.php';
requireAdmin();

$statuses = ['Wishlist', 'In bezit', 'Speelt nu', 'Uitgespeeld'];
$_SESSION['game_create_token'] ??= bin2hex(random_bytes(32));

$name = '';
$platform = '';
$releaseYear = '';
$status = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) filter_input(INPUT_POST, 'name'));
    $platform = trim((string) filter_input(INPUT_POST, 'platform'));
    $releaseYear = (string) filter_input(INPUT_POST, 'release_year');
    $status = (string) filter_input(INPUT_POST, 'status');
    $token = (string) filter_input(INPUT_POST, 'game_create_token');
    $year = filter_var($releaseYear, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1000, 'max_range' => 9999]]);

    if (!hash_equals($_SESSION['game_create_token'], $token)) {
        http_response_code(403);
        $message = 'Open het formulier opnieuw en probeer het nog eens.';
    } elseif ($name === '' || $platform === '' || $releaseYear === '' || $status === '') {
        $message = 'Vul alle velden in.';
    } elseif (mb_strlen($name) > 255 || mb_strlen($platform) > 100) {
        $message = 'Gebruik maximaal 255 tekens voor de naam en 100 voor het platform.';
    } elseif ($year === false) {
        $message = 'Vul een geldig releasejaar van vier cijfers in.';
    } elseif (!in_array($status, $statuses, true)) {
        $message = 'Kies een geldige status.';
    } else {
        try {
            // 1. Verbinding
            require_once __DIR__ . '/config/conn.php';

            // 2. Query
            $query = 'INSERT INTO gamedata (name, platform, release_year, status)
                      VALUES (:name, :platform, :release_year, :status)';

            // 3. Prepare
            $statement = $conn->prepare($query);

            // 4. Execute
            $statement->execute([
                'name' => $name,
                'platform' => $platform,
                'release_year' => $year,
                'status' => $status,
            ]);

            $gameId = (int) $conn->lastInsertId();
            header('Location: game.php?id=' . $gameId, true, 303);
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

$pageTitle = 'Game toevoegen | GameSpark';
$activePage = 'game-create';
require __DIR__ . '/resources/views/components/header.php';
?>
<main class="page-shell admin-layout" id="inhoud">
    <?php require __DIR__ . '/resources/views/components/admin-sidebar.php'; ?>
    <section class="admin-content" aria-labelledby="game-create-title">
        <h1 id="game-create-title">Game toevoegen</h1>
        <form class="game-form" action="game-create.php" method="post">
            <input type="hidden" name="game_create_token" value="<?= escapeHtml($_SESSION['game_create_token']) ?>">

            <?php if ($message !== ''): ?>
                <p class="message" role="alert"><?= escapeHtml($message) ?></p>
            <?php endif; ?>

            <div class="game-field">
                <label for="name">Naam</label>
                <input type="text" id="name" name="name" maxlength="255" value="<?= escapeHtml($name) ?>" required>
            </div>

            <div class="game-field">
                <label for="platform">Platform</label>
                <input type="text" id="platform" name="platform" maxlength="100" value="<?= escapeHtml($platform) ?>" required>
            </div>

            <div class="game-field">
                <label for="release_year">Releasejaar</label>
                <input type="number" id="release_year" name="release_year" min="1000" max="9999" value="<?= escapeHtml($releaseYear) ?>" required>
            </div>

            <div class="game-field">
                <label for="status">Status</label>
                <select id="status" name="status" required>
                    <option value="">Kies een status</option>
                    <?php foreach ($statuses as $option): ?>
                        <option value="<?= escapeHtml($option) ?>"<?= $status === $option ? ' selected' : '' ?>><?= escapeHtml($option) ?></option>
                    <?php endforeach; ?>
                </select>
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
