<?php

require_once __DIR__ . '/app/admin-auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

$token = $_POST['logout_token'] ?? '';
$sessionToken = $_SESSION['logout_token'] ?? '';
if (!is_string($token) || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
    http_response_code(403);
    exit('Open de beheerpagina opnieuw om uit te loggen.');
}

$_SESSION = [];
if (!session_destroy()) {
    http_response_code(500);
    exit('Uitloggen is tijdelijk niet beschikbaar.');
}

if (ini_get('session.use_cookies')) {
    $cookieOptions = session_get_cookie_params();
    unset($cookieOptions['lifetime']);
    $cookieOptions['expires'] = time() - 3600;
    setcookie(session_name(), '', $cookieOptions);
}

header('Location: login.php', true, 303);
exit;
