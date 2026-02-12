<?php
header('Content-Type: application/json');

require_once __DIR__ . '/config.php';

// Only POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'POST only']);
    exit;
}

// Read JSON body
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON']);
    exit;
}

$propertyId = $data['property_id'] ?? null;
$embedding  = $data['embedding'] ?? null;

if (!is_int($propertyId) || !is_array($embedding)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Invalid payload']);
    exit;
}

// DB connection
$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB connection failed']);
    exit;
}

// Insert / update
$stmt = $conn->prepare("
    INSERT INTO property_embeddings (property_id, embedding)
    VALUES (?, ?)
    ON DUPLICATE KEY UPDATE embedding = VALUES(embedding)
");

$jsonEmbedding = json_encode($embedding);

$stmt->bind_param("is", $propertyId, $jsonEmbedding);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB insert failed']);
    exit;
}

echo json_encode([
    'success' => true,
    'property_id' => $propertyId
]);
