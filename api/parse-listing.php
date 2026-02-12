<?php
// parse-listing.php - API endpoint to parse VRBO property listings

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
    exit();
}

// Include the textparser helper
require_once __DIR__ . '/helpers/textparser.php';

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['text'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing "text" field']);
    exit();
}

try {
    // Parse the listing text
    $parsed = PropertyTextParser::parseListing($input['text']);
    
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'data' => $parsed
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
