<?php
// ========================
// LOGOUT API
// ========================

// ---------- CORS HEADERS ----------
$allowedOrigins = [
    'http://localhost:5173',
    'https://bookholidayrental.com',
    'https://bhrnew-891z.onrender.com'
];

if (isset($_SERVER['HTTP_ORIGIN']) && in_array($_SERVER['HTTP_ORIGIN'], $allowedOrigins)) {
    header("Access-Control-Allow-Origin: " . $_SERVER['HTTP_ORIGIN']);
    header("Access-Control-Allow-Credentials: true");
}

header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Content-Type: application/json");

// ---------- PREFLIGHT ----------
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once 'config.php';

// ---------- SESSION ----------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---------- CLEAR SESSION ----------
$_SESSION = [];

// ---------- DELETE SESSION COOKIE ----------
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(session_name(), '', [
        'expires'  => time() - 42000,
        'path'     => $params['path'],
        'domain'   => $params['domain'],
        'secure'   => true,      // HTTPS required
        'httponly' => true,
        'samesite' => 'None'     // Required for cross-site cookies
    ]);
}

// ---------- DESTROY SESSION ----------
session_destroy();

// ---------- RESPONSE ----------
echo json_encode([
    'success' => true,
    'message' => 'Logged out successfully'
]);

exit;
