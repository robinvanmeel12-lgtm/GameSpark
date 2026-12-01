<?php
if (!isset($_SESSION['admin_id'])) {
    http_response_code(404);
    return;
}

$_SESSION['logout_token'] ??= bin2hex(random_bytes(32));
?>
<form class="admin-logout" action="logout.php" method="post">
    <input type="hidden" name="logout_token" value="<?= escapeHtml($_SESSION['logout_token']) ?>">
    <button class="button button-secondary" type="submit">Uitloggen</button>
</form>
