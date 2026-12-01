<?php

function findGameById(PDO $conn, int $id): ?array
{
    $query = 'SELECT * FROM gamedata WHERE id = :id';
    $statement = $conn->prepare($query);
    $statement->execute(['id' => $id]);

    $game = $statement->fetch(PDO::FETCH_ASSOC);
    return $game === false ? null : $game;
}
