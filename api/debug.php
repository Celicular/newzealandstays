<?php
header('Content-Type: application/json');
require_once 'config.php';

// Debug info
$debug = [
    'session_id' => session_id(),
    'session_data' => $_SESSION,
    'host_id_set' => isset($_SESSION['host_id']),
    'cookies' => $_COOKIE,
    'method' => $_SERVER['REQUEST_METHOD']
];

sendJSON([
    'success' => true,
    'message' => 'Debug info',
    'debug' => $debug
]);
?>
