<?php

function findGameById(PDO $conn, int $id): ?array
{
    $query = 'SELECT * FROM gamedata WHERE id = :id';
    $statement = $conn->prepare($query);
    $statement->execute(['id' => $id]);

    $game = $statement->fetch(PDO::FETCH_ASSOC);
    return $game === false ? null : withGamePlatforms($conn, [$game])[0];
}

function withGamePlatforms(PDO $conn, array $games): array
{
    if ($games === []) {
        return [];
    }

    $ids = array_column($games, 'id');
    $placeholders = implode(', ', array_fill(0, count($ids), '?'));
    $statement = $conn->prepare("SELECT game_id, platform FROM game_platforms WHERE game_id IN ($placeholders) ORDER BY platform");
    $statement->execute($ids);

    $platformsByGame = [];
    foreach ($statement->fetchAll() as $row) {
        $platformsByGame[$row['game_id']][] = $row['platform'];
    }
    foreach ($games as $index => $game) {
        $games[$index]['platforms'] = $platformsByGame[$game['id']] ?? [];
    }

    return $games;
}

function getPlatformOptions(PDO $conn): array
{
    return $conn->query('SELECT DISTINCT platform FROM game_platforms ORDER BY platform')->fetchAll(PDO::FETCH_COLUMN);
}

function replaceGamePlatforms(PDO $conn, int $id, array $platforms): void
{
    $delete = $conn->prepare('DELETE FROM game_platforms WHERE game_id = ?');
    $delete->execute([$id]);

    $insert = $conn->prepare('INSERT INTO game_platforms (game_id, platform) VALUES (?, ?)
                              ON DUPLICATE KEY UPDATE platform = game_platforms.platform');
    foreach ($platforms as $platform) {
        $insert->execute([$id, $platform]);
    }
}

function hasDuplicateGame(PDO $conn, string $name, int $releaseYear, int $currentId): bool
{
    $query = 'SELECT 1 FROM gamedata WHERE name = :name AND release_year = :release_year AND id <> :id LIMIT 1';
    $statement = $conn->prepare($query);
    $statement->execute(['name' => $name, 'release_year' => $releaseYear, 'id' => $currentId]);

    return $statement->fetchColumn() !== false;
}

function updateGame(PDO $conn, int $id, array $values, array $platforms): bool
{
    $query = 'UPDATE gamedata
              SET name = :name, platform = :platform, genre = :genre,
                  release_year = :release_year, status = :status,
                  rating = :rating, image_url = :image_url, note = :note, recommended_by = :recommended_by
              WHERE id = :id';
    $statement = $conn->prepare($query);
    $values['id'] = $id;
    $conn->beginTransaction();
    try {
        $statement->execute($values);
        if ($statement->rowCount() === 0 && findGameById($conn, $id) === null) {
            $conn->rollBack();
            return false;
        }

        replaceGamePlatforms($conn, $id, $platforms);
        $conn->commit();
        return true;
    } catch (Throwable $exception) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        throw $exception;
    }
}

function deleteGameById(PDO $conn, int $id): bool
{
    $query = 'DELETE FROM gamedata WHERE id = :id';
    $statement = $conn->prepare($query);
    $statement->execute(['id' => $id]);

    return $statement->rowCount() === 1;
}
