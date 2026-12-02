<?php
if (!isset($game)) {
    http_response_code(404);
    return;
}
?>
<a class="button game-edit-link" href="game-edit.php?id=<?= (int) $game['id'] ?><?= empty($showAllGames) ? '&amp;from=dashboard' : '' ?>" aria-label="Bewerken: <?= escapeHtml($game['name']) ?>">
    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M16 3a2.8 2.8 0 0 1 4 4L8 19l-5 2 2-5Z M14 5l4 4"/>
    </svg>
</a>
