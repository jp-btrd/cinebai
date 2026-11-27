<?php
// ============================================================
// FILE: logout.php (POST lang)
// ANO ITO: Nagla-logout: binubura ang session at ang remember-username cookie.
// TABLES: -
// PHP CONCEPTS: session_destroy, setcookie, POST + CSRF check
// ============================================================
require_once __DIR__ . '/includes.php';
start_app_session();

// POST na may tamang CSRF token lang ang magla-logout. Pag GET (tinype sa URL) o mali ang token,
// walang mangyayari, balik lang sa movies (kung hindi naka-login, dadalhin siya nun sa login)
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid()) {
    header('Location: movies.php');
    exit;
}

// Clear all session data and destroy the current session.
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $params['path'] ?: '/',
        'domain' => $params['domain'] ?? '',
        'secure' => $params['secure'] ?? false,
        'httponly' => $params['httponly'] ?? true,
        'samesite' => $params['samesite'] ?? 'Lax'
    ]);
}
session_destroy();

// Remove the saved username cookie as requested.
setcookie('saved_username', '', cookie_options(time() - 3600));

header('Location: login.php?logged_out=1');
exit;
