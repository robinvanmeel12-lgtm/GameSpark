<?php

require_once __DIR__ . '/app/game-validation.php';

$pageTitle = 'Games | GameSpark';
$activePage = 'games';
$search = $_GET['q'] ?? '';
$search = is_string($search) ? trim($search) : '';
$genre = $_GET['genre'] ?? '';
$genre = is_string($genre) ? trim($genre) : '';
$platform = trim((string) filter_input(INPUT_GET, 'platform'));
$status = trim((string) filter_input(INPUT_GET, 'status'));
$minRating = trim((string) filter_input(INPUT_GET, 'rating_min'));
$maxRating = trim((string) filter_input(INPUT_GET, 'rating_max'));
$filters = array_filter([
    'q' => $search,
    'genre' => $genre,
    'platform' => $platform,
    'status' => $status,
    'rating_min' => $minRating,
    'rating_max' => $maxRating,
], static fn (string $value): bool => $value !== '');

if (($_GET['reset_sort'] ?? '') === '1') {
    $url = 'games.php' . ($filters === [] ? '' : '?' . http_build_query($filters));
    header('Location: ' . $url, true, 303);
    exit;
}

$defaultSort = 'latest';
$sortOptions = [
    'latest' => ['Nieuwste toegevoegd', 'id DESC'],
    'name-asc' => ['Naam A–Z', 'name ASC, id DESC'],
    'name-desc' => ['Naam Z–A', 'name DESC, id DESC'],
    'year-asc' => ['Releasejaar oud–nieuw', 'release_year ASC, id DESC'],
    'year-desc' => ['Releasejaar nieuw–oud', 'release_year DESC, id DESC'],
    'rating-asc' => ['Rating laag–hoog', 'rating IS NULL, rating ASC, id DESC'],
    'rating-desc' => ['Rating hoog–laag', 'rating IS NULL, rating DESC, id DESC'],
];
$sort = $_GET['sort'] ?? $defaultSort;
if (!is_string($sort) || !isset($sortOptions[$sort])) {
    $sort = $defaultSort;
}
$clearFiltersUrl = $sort === $defaultSort ? 'games.php' : 'games.php?sort=' . $sort;

$ratingOptions = ['options' => ['min_range' => 1, 'max_range' => 10]];
$min = filter_var(str_replace(',', '.', $minRating), FILTER_VALIDATE_FLOAT, $ratingOptions);
$max = filter_var(str_replace(',', '.', $maxRating), FILTER_VALIDATE_FLOAT, $ratingOptions);
$ratingError = '';
if (($minRating !== '' && $min === false) || ($maxRating !== '' && $max === false)) {
    $ratingError = 'Vul een beoordeling van 1 tot 10 in.';
} elseif ($min !== false && $max !== false && $min > $max) {
    $ratingError = 'De minimumbeoordeling mag niet hoger zijn dan de maximumbeoordeling.';
}

$query = 'SELECT * FROM gamedata';
$conditions = [];
$parameters = [];
if (preg_match('/\A[1-9][0-9]{3}\z/', $search)) {
    $conditions[] = 'release_year = :release_year';
    $parameters['release_year'] = (int) $search;
} elseif ($search !== '') {
    $conditions[] = 'LOCATE(:name, name) > 0';
    $parameters['name'] = $search;
}
if ($genre !== '') {
    $conditions[] = 'TRIM(genre) = :genre';
    $parameters['genre'] = $genre;
}
if ($platform !== '') {
    $conditions[] = 'EXISTS (SELECT 1 FROM game_platforms WHERE game_id = gamedata.id AND platform = :platform)';
    $parameters['platform'] = $platform;
}
if ($status !== '') {
    $conditions[] = 'status = :status';
    $parameters['status'] = $status;
}
if ($min !== false) {
    $conditions[] = 'rating >= :rating_min';
    $parameters['rating_min'] = $min;
}
if ($max !== false) {
    $conditions[] = 'rating <= :rating_max';
    $parameters['rating_max'] = $max;
}
if ($conditions !== []) {
    $query .= ' WHERE ' . implode(' AND ', $conditions);
}
$query .= ' ORDER BY ' . $sortOptions[$sort][1];
$hasFilters = $conditions !== [] || $ratingError !== '';

require_once __DIR__ . '/app/load-games.php';

$genres = [];
$platforms = [];
if (!$databaseUnavailable) {
    try {
        $genres = $conn->query("SELECT DISTINCT TRIM(genre) AS genre FROM gamedata WHERE TRIM(genre) <> '' ORDER BY genre")
            ->fetchAll(PDO::FETCH_COLUMN);
        $platforms = getPlatformOptions($conn);
    } catch (RuntimeException $exception) {
        error_log('GameSpark could not load the game filter options: ' . $exception->getMessage());
        http_response_code(503);
        $databaseUnavailable = true;
    }
}

$csvAvailable = !$databaseUnavailable && $ratingError === '';
if (($_GET['download'] ?? '') === 'csv') {
    if (!$csvAvailable) {
        http_response_code($databaseUnavailable ? 503 : 422);
    } else {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="gamespark.csv"');
        $csv = fopen('php://output', 'w');
        fwrite($csv, "\xEF\xBB\xBF");
        fputcsv($csv, [
            'ID',
            'Naam',
            'Platformen',
            'Genre',
            'Releasejaar',
            'Status',
            'Beoordeling (1–10)',
            'Afbeeldings-URL',
            'Notitie',
            'Aangeraden door',
        ], ';', '"', '', "\r\n");

        foreach ($games as $game) {
            $row = [
                $game['id'],
                $game['name'],
                implode(', ', $game['platforms']),
                $game['genre'] ?? '',
                $game['release_year'],
                $game['status'],
                $game['rating'] === null ? '' : str_replace('.', ',', (string) $game['rating']),
                $game['image_url'] ?? '',
                $game['note'] ?? '',
                $game['recommended_by'] ?? '',
            ];
            // Laat spreadsheets tekst die op een formule lijkt als tekst openen.
            foreach ($row as $index => $value) {
                if (is_string($value) && preg_match('/^(?:[\t\r\n]|\s*[=+@－＋＝＠-])/u', $value)) {
                    $row[$index] = "'" . $value;
                }
            }
            fputcsv($csv, $row, ';', '"', '', "\r\n");
        }

        fclose($csv);
        exit;
    }
}
$csvUrl = 'games.php?' . http_build_query($filters + ['sort' => $sort, 'download' => 'csv']);

require_once __DIR__ . '/app/session.php';
$gameCreated = $_SESSION['game_created'] ?? false;
$gameUpdated = isset($_SESSION['game_updated_id']);
unset($_SESSION['game_created'], $_SESSION['game_updated_id']);

require __DIR__ . '/resources/views/components/header.php';
?>
<main class="page-shell" id="inhoud">
    <section class="content-panel" aria-labelledby="games-title">
        <h1 id="games-title">Games</h1>

        <?php if ($gameCreated): ?>
            <p class="message game-success" role="status">Game toegevoegd.</p>
        <?php endif; ?>
        <?php if ($gameUpdated): ?>
            <p class="message game-success" role="status">Game opgeslagen.</p>
        <?php endif; ?>

        <form class="game-filters" method="get" action="games.php">
            <div class="game-filter-row">
                <div class="search-field">
                    <button class="search-button" type="submit" aria-label="Zoeken"></button>
                    <input type="search" name="q" aria-label="Zoek op naam of releasejaar" placeholder="Zoek op naam of releasejaar..." value="<?= escapeHtml($search) ?>">
                </div>
                <label class="sort-field">
                    <span id="game-sort-label">Sorteer op</span>
                    <select name="sort" aria-labelledby="game-sort-label" data-auto-submit>
                        <?php foreach ($sortOptions as $value => [$label]): ?>
                            <option value="<?= escapeHtml($value) ?>"<?= $value === $sort ? ' selected' : '' ?>><?= escapeHtml($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="sort-field">
                    Genre
                    <select name="genre" data-auto-submit>
                        <option value="">Alle genres</option>
                        <?php foreach ($genres as $option): ?>
                            <option value="<?= escapeHtml($option) ?>"<?= $option === $genre ? ' selected' : '' ?>><?= escapeHtml($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="sort-field">
                    Platform
                    <select name="platform" aria-label="Platform" data-auto-submit>
                        <option value="">Alle platformen</option>
                        <?php foreach ($platforms as $option): ?>
                            <option value="<?= escapeHtml($option) ?>"<?= $option === $platform ? ' selected' : '' ?>><?= escapeHtml($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>

            <div class="game-filter-row game-filter-options">
                <label class="sort-field">
                    Status
                    <select name="status" data-auto-submit>
                        <option value="">Alle statussen</option>
                        <?php foreach (GAME_STATUSES as $option): ?>
                            <option value="<?= escapeHtml($option) ?>"<?= $option === $status ? ' selected' : '' ?>><?= escapeHtml($option) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <fieldset class="rating-filter">
                    <legend>Beoordeling (1–10)</legend>
                    <label class="game-field">
                        Minimum
                        <input type="text" inputmode="decimal" name="rating_min" value="<?= escapeHtml($minRating) ?>"<?= $ratingError !== '' ? ' aria-invalid="true" aria-describedby="rating-filter-error"' : '' ?>>
                    </label>
                    <label class="game-field">
                        Maximum
                        <input type="text" inputmode="decimal" name="rating_max" value="<?= escapeHtml($maxRating) ?>"<?= $ratingError !== '' ? ' aria-invalid="true" aria-describedby="rating-filter-error"' : '' ?>>
                    </label>
                </fieldset>

                <div class="game-filter-actions">
                    <button class="button button-primary" type="submit">Filters toepassen</button>
                    <?php if ($hasFilters): ?>
                        <a class="button button-secondary" href="<?= escapeHtml($clearFiltersUrl) ?>">Wis filters</a>
                    <?php endif; ?>
                    <?php if ($sort !== $defaultSort): ?>
                        <button class="button button-secondary" type="submit" name="reset_sort" value="1">Sortering herstellen</button>
                    <?php endif; ?>
                    <?php if ($csvAvailable): ?>
                        <a class="button button-secondary" href="<?= escapeHtml($csvUrl) ?>">Download CSV</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>

        <?php if ($ratingError !== '' && !$databaseUnavailable): ?>
            <p class="message" id="rating-filter-error" role="alert"><?= escapeHtml($ratingError) ?></p>
        <?php elseif (!$databaseUnavailable && $games === [] && $hasFilters): ?>
            <p class="message" role="status">Geen games gevonden voor deze selectie.</p>
        <?php else: ?>
            <?php require __DIR__ . '/resources/views/games/cards.php'; ?>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
