<?php

require_once __DIR__ . '/helpers.php';

const GAME_STATUSES = ['Wishlist', 'In bezit', 'Speelt nu', 'Uitgespeeld'];

function validateGame(
    string $name,
    string $platform,
    string $genre,
    string $releaseYear,
    string $status,
    string $rating,
    string $imageUrl,
    ?array $existingGame = null
): array {
    $errors = [];

    if (trim($name) === '') {
        $errors['name'] = 'Vul een gamenaam in.';
    } elseif (mb_strlen($name) > 255) {
        $errors['name'] = 'Gebruik maximaal 255 tekens voor de gamenaam.';
    }

    if (trim($platform) === '') {
        $errors['platform'] = 'Vul een platform in.';
    } elseif (mb_strlen($platform) > 100) {
        $errors['platform'] = 'Gebruik maximaal 100 tekens voor het platform.';
    }

    // Older games can have empty values in the three nullable columns.
    if ($genre === '' && ($existingGame === null || (string) $existingGame['genre'] !== '')) {
        $errors['genre'] = 'Vul een genre in.';
    } elseif (mb_strlen($genre) > 100) {
        $errors['genre'] = 'Gebruik maximaal 100 tekens voor het genre.';
    }

    if ($releaseYear === '') {
        $errors['release_year'] = 'Vul het releasejaar in.';
    } elseif (!preg_match('/\A[1-9][0-9]{3}\z/', $releaseYear)) {
        $errors['release_year'] = 'Vul een releasejaar van vier cijfers in (1000–9999).';
    }

    if (!in_array($status, GAME_STATUSES, true)) {
        $errors['status'] = 'Kies een status uit de lijst.';
    }

    if ($rating === '' && ($existingGame === null || (string) $existingGame['rating'] !== '')) {
        $errors['rating'] = 'Vul een beoordeling in.';
    } elseif ($rating !== '' && !preg_match('/\A(?:[1-9](?:\.[0-9])?|10(?:\.0)?)\z/', $rating)) {
        $errors['rating'] = 'Vul een beoordeling van 1 tot 10 in met maximaal één decimaal.';
    }

    if ($imageUrl === '' && ($existingGame === null || (string) $existingGame['image_url'] !== '')) {
        $errors['image_url'] = 'Vul een afbeeldings-URL in.';
    } elseif ($imageUrl !== '' && (mb_strlen($imageUrl) > 2048 || !isGameImageUrl($imageUrl))) {
        $errors['image_url'] = 'Vul een geldige afbeeldings-URL in die begint met http:// of https://.';
    }

    return $errors;
}
