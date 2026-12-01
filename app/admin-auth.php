<?php

require_once __DIR__ . '/session.php';

function isAdminLoggedIn(): bool
{
    return isset($_SESSION['admin_id']);
}

function requireAdmin(): void
{
    if (!isAdminLoggedIn()) {
        header('Location: login.php', true, 303);
        exit;
    }
}
