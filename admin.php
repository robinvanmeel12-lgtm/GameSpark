<?php

require_once __DIR__ . '/app/admin-auth.php';
requireAdmin();

$pageTitle = 'Admin | GameSpark';
$activePage = 'admin';
require __DIR__ . '/resources/views/components/header.php';
?>
<main class="page-shell login-page" id="inhoud">
    <section class="content-panel" aria-labelledby="admin-title">
        <h1 id="admin-title">Admin</h1>
        <div class="login-form">
            <p class="message" role="status">Je bent ingelogd als <?= escapeHtml($_SESSION['admin_username']) ?>.</p>
        </div>
    </section>
</main>
</body>
</html>
