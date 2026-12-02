<?php
if (!isset($errors)) {
    http_response_code(404);
    return;
}
?>
<div class="game-field">
    <label for="name">Naam</label>
    <input type="text" id="name" name="name" maxlength="255" value="<?= escapeHtml($name) ?>" required<?= isset($errors['name']) ? ' aria-invalid="true" aria-describedby="name-error"' : '' ?>>
    <?php if (isset($errors['name'])): ?>
        <p class="game-field-error" id="name-error"><?= escapeHtml($errors['name']) ?></p>
    <?php endif; ?>
</div>

<fieldset class="game-field game-platforms" aria-describedby="platform-help<?= isset($errors['platform']) ? ' platform-error' : '' ?>">
    <legend>Platformen</legend>
    <?php foreach (array_unique(array_merge($platformOptions, array_filter($selectedPlatforms, 'is_string'))) as $option): ?>
        <label class="game-platform-choice">
            <input type="checkbox" name="platforms[]" value="<?= escapeHtml($option) ?>"<?= in_array($option, $selectedPlatforms, true) ? ' checked' : '' ?>>
            <?= escapeHtml($option) ?>
        </label>
    <?php endforeach; ?>
    <label for="new_platforms">Andere platformen</label>
    <textarea id="new_platforms" name="new_platforms" rows="2" aria-describedby="platform-help<?= isset($errors['platform']) ? ' platform-error' : '' ?>"<?= isset($errors['platform']) ? ' aria-invalid="true"' : '' ?>>
<?= escapeHtml($newPlatforms) ?></textarea>
    <p id="platform-help">Kies minstens één platform of typ een nieuw platform per regel.</p>
    <?php if (isset($errors['platform'])): ?>
        <p class="game-field-error" id="platform-error"><?= escapeHtml($errors['platform']) ?></p>
    <?php endif; ?>
</fieldset>

<?php if (empty($wishlistForm)): ?>
    <div class="game-field">
        <label for="genre">Genre</label>
        <input type="text" id="genre" name="genre" maxlength="100" value="<?= escapeHtml($genre) ?>" required<?= isset($errors['genre']) ? ' aria-invalid="true" aria-describedby="genre-error"' : '' ?>>
        <?php if (isset($errors['genre'])): ?>
            <p class="game-field-error" id="genre-error"><?= escapeHtml($errors['genre']) ?></p>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="game-field">
    <label for="release_year">Releasejaar</label>
    <input type="text" id="release_year" name="release_year" inputmode="numeric" pattern="[1-9][0-9]{3}" value="<?= escapeHtml($releaseYear) ?>" required<?= isset($errors['release_year']) ? ' aria-invalid="true" aria-describedby="release_year-error"' : '' ?>>
    <?php if (isset($errors['release_year'])): ?>
        <p class="game-field-error" id="release_year-error"><?= escapeHtml($errors['release_year']) ?></p>
    <?php endif; ?>
</div>

<?php
if (!empty($wishlistForm)) {
    return;
}
?>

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
    <?php $noteLength = mb_strlen($note, 'UTF-8'); ?>
    <label for="note">Notitie (optioneel)</label>
    <textarea id="note" name="note" rows="4" data-note-limit="<?= GAME_NOTE_MAX_LENGTH ?>" aria-describedby="note-count<?= isset($errors['note']) ? ' note-error' : '' ?>"<?= isset($errors['note']) ? ' aria-invalid="true"' : '' ?>>
<?= escapeHtml($note) ?></textarea>
    <p class="game-note-count<?= $noteLength > GAME_NOTE_MAX_LENGTH ? ' game-field-error' : '' ?>" id="note-count" aria-live="polite"><?= $noteLength ?> / <?= GAME_NOTE_MAX_LENGTH ?> tekens<?= $noteLength > GAME_NOTE_MAX_LENGTH ? ' · te veel' : '' ?></p>
    <?php if (isset($errors['note'])): ?>
        <p class="game-field-error" id="note-error"><?= escapeHtml($errors['note']) ?></p>
    <?php endif; ?>
</div>

<div class="game-field">
    <label for="recommended_by">Aangeraden door (optioneel)</label>
    <input type="text" id="recommended_by" name="recommended_by" maxlength="<?= GAME_RECOMMENDED_BY_MAX_LENGTH ?>" value="<?= escapeHtml($recommendedBy) ?>"<?= isset($errors['recommended_by']) ? ' aria-invalid="true" aria-describedby="recommended_by-error"' : '' ?>>
    <?php if (isset($errors['recommended_by'])): ?>
        <p class="game-field-error" id="recommended_by-error"><?= escapeHtml($errors['recommended_by']) ?></p>
    <?php endif; ?>
</div>

