<?php
$coverUrl = $game['image_url'] ?? '';
?>
<div class="game-cover">
    <img class="cover-placeholder" src="img/controller.svg" alt="" width="44" height="33">
    <?php if (isGameImageUrl($coverUrl)): ?>
        <img class="cover-image" src="<?= escapeHtml($coverUrl) ?>" alt="">
    <?php endif; ?>
</div>
