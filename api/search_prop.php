<?php
header('Content-Type: application/json');
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
// ===============================
// CONFIG
// ===============================

// If this is a preflight request, stop here
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/helpers/PropertyIntentSearchEngine.php';

$PROPERTY_DIR = __DIR__ . '/../properties';
$SCHEMA_FILE  = __DIR__ . '/intent_schema.json';
$LIMIT        = 6;



// ===============================
// METHOD CHECK
// ===============================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Only POST requests are allowed'
    ]);
    exit;
}

// ===============================
// INPUT
// ===============================


$data = json_decode(file_get_contents('php://input'), true);

$query = trim($data['q'] ?? '');

if ($query === '') {
    http_response_code(400);
    sendJSON([
        'success' => false,
        'message' => 'Search query is required'
    ]);
    exit;
}

// ===============================
// SEARCH
// ===============================

try {
    $engine = new PropertyIntentSearchEngine(
        $PROPERTY_DIR,
        $SCHEMA_FILE,
        $LIMIT
    );

    $propertyIds = $engine->search($query);

    echo json_encode([
        'success' => true,
        'query'   => $query,
        'count'   => count($propertyIds),
        'results' => $propertyIds
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Search failed',
        'error'   => $e->getMessage()
    ]);
}
