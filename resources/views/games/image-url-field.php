<?php
if (!isset($imageUrl, $errors)) {
    http_response_code(404);
    return;
}
?>
<div class="game-field">
    <label for="image_url">Afbeeldings-URL (optioneel)</label>
    <input type="url" id="image_url" name="image_url" maxlength="2048" value="<?= escapeHtml($imageUrl) ?>"<?= isset($errors['image_url']) ? ' aria-invalid="true" aria-describedby="image_url-error"' : '' ?>>
    <?php if (isset($errors['image_url'])): ?>
        <p class="game-field-error" id="image_url-error"><?= escapeHtml($errors['image_url']) ?></p>
    <?php endif; ?>
</div>
