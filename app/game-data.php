<?php

function findGameById(PDO $conn, int $id): ?array
{
    $query = 'SELECT * FROM gamedata WHERE id = :id';
    $statement = $conn->prepare($query);
    $statement->execute(['id' => $id]);

    $game = $statement->fetch(PDO::FETCH_ASSOC);
    return $game === false ? null : $game;
}

function hasDuplicateGame(PDO $conn, string $name, int $releaseYear, int $currentId): bool
{
    $query = 'SELECT 1 FROM gamedata WHERE name = :name AND release_year = :release_year AND id <> :id LIMIT 1';
    $statement = $conn->prepare($query);
    $statement->execute(['name' => $name, 'release_year' => $releaseYear, 'id' => $currentId]);

    return $statement->fetchColumn() !== false;
}

function updateGame(PDO $conn, int $id, array $values): int
{
    $query = 'UPDATE gamedata
              SET name = :name, platform = :platform, genre = :genre,
                  release_year = :release_year, status = :status,
                  rating = :rating, image_url = :image_url, note = :note, recommended_by = :recommended_by
              WHERE id = :id';
    $statement = $conn->prepare($query);
    $values['id'] = $id;
    $statement->execute($values);

    return $statement->rowCount();
}

function deleteGameById(PDO $conn, int $id): bool
{
    $query = 'DELETE FROM gamedata WHERE id = :id';
    $statement = $conn->prepare($query);
    $statement->execute(['id' => $id]);

    return $statement->rowCount() === 1;
}
