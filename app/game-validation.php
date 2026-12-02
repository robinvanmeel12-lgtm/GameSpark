<?php

require_once __DIR__ . '/helpers.php';

const GAME_STATUSES = ['Wishlist', 'In bezit', 'Speelt nu', 'Uitgespeeld'];
const GAME_NOTE_MAX_LENGTH = 280;
const GAME_RECOMMENDED_BY_MAX_LENGTH = 100;

function normalizeGameNote(string $note): string
{
    return str_replace(["\r\n", "\r"], "\n", $note);
}

function readPlatforms(string $input): array
{
    $platforms = [];
    foreach (explode("\n", str_replace("\r", "\n", $input)) as $line) {
        $platform = trim($line);
        if ($platform !== '' && !in_array($platform, $platforms, true)) {
            $platforms[] = $platform;
        }
    }

    return $platforms;
}

function validateGameBasics(string $name, array $platforms, string $releaseYear): array
{
    $errors = [];

    if (trim($name) === '') {
        $errors['name'] = 'Vul een gamenaam in.';
    } elseif (mb_strlen($name) > 255) {
        $errors['name'] = 'Gebruik maximaal 255 tekens voor de gamenaam.';
    }

    if ($platforms === []) {
        $errors['platform'] = 'Vul minstens één platform in.';
    }
    foreach ($platforms as $platform) {
        if (mb_strlen($platform) > 100) {
            $errors['platform'] = 'Gebruik maximaal 100 tekens per platform.';
            break;
        }
    }

    if ($releaseYear === '') {
        $errors['release_year'] = 'Vul het releasejaar in.';
    } elseif (!preg_match('/\A[1-9][0-9]{3}\z/', $releaseYear)) {
        $errors['release_year'] = 'Vul een releasejaar van vier cijfers in (1000–9999).';
    }

    return $errors;
}

function validateGame(
    string $name,
    array $platforms,
    string $genre,
    string $releaseYear,
    string $status,
    string $rating,
    string $imageUrl,
    ?array $existingGame = null,
    string $note = '',
    string $recommendedBy = ''
): array {
    $errors = validateGameBasics($name, $platforms, $releaseYear);

    // Older games can have no genre or rating.
    if ($genre === '' && ($existingGame === null || (string) $existingGame['genre'] !== '')) {
        $errors['genre'] = 'Vul een genre in.';
    } elseif (mb_strlen($genre) > 100) {
        $errors['genre'] = 'Gebruik maximaal 100 tekens voor het genre.';
    }

    if (!in_array($status, GAME_STATUSES, true)) {
        $errors['status'] = 'Kies een status uit de lijst.';
    }

    if ($rating === '' && ($existingGame === null || (string) $existingGame['rating'] !== '')) {
        $errors['rating'] = 'Vul een beoordeling in.';
    } elseif ($rating !== '' && !preg_match('/\A(?:[1-9](?:\.[0-9])?|10(?:\.0)?)\z/', $rating)) {
        $errors['rating'] = 'Vul een beoordeling van 1 tot 10 in met maximaal één decimaal.';
    }

    if ($imageUrl !== '' && (mb_strlen($imageUrl) > 2048 || !isGameImageUrl($imageUrl))) {
        $errors['image_url'] = 'Vul een geldige afbeeldings-URL in die begint met http:// of https://.';
    }

    if (mb_strlen(normalizeGameNote($note), 'UTF-8') > GAME_NOTE_MAX_LENGTH) {
        $errors['note'] = 'Gebruik maximaal ' . GAME_NOTE_MAX_LENGTH . ' tekens voor de notitie.';
    }

    if (mb_strlen($recommendedBy, 'UTF-8') > GAME_RECOMMENDED_BY_MAX_LENGTH) {
        $errors['recommended_by'] = 'Gebruik maximaal ' . GAME_RECOMMENDED_BY_MAX_LENGTH . ' tekens voor Aangeraden door.';
    }

    return $errors;
}
