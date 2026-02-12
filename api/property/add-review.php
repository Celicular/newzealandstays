<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../helpers/PropertyJsonManager.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

$input = json_decode(file_get_contents('php://input'), true);
$hostId = intval($input['host_id'] ?? $_SESSION['host_id'] ?? 0);

if ($hostId <= 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: host_id required']);
}
$propertyId = intval($input['property_id'] ?? 0);
$guestName = sanitizeInput($input['guest_name'] ?? '');
$rating = intval($input['rating'] ?? 0);
$comment = sanitizeInput($input['comment'] ?? '');

if ($propertyId === 0 || !$guestName || $rating < 1 || $rating > 5 || !$comment) {
    sendJSON(['success' => false, 'message' => 'Invalid input']);
}

// Verify property ownership
$stmt = $conn->prepare("SELECT host_id FROM properties WHERE id = ?");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$result = $stmt->get_result();
$property = $result->fetch_assoc();
$stmt->close();

if (!$property || $property['host_id'] !== $hostId) {
    sendJSON(['success' => false, 'message' => 'Unauthorized']);
}

// For manually added reviews by host, set guest_id to 0 (indicates host review)
$guestId = 0;

// Insert review
$status = 'pending';
$stmt = $conn->prepare("
    INSERT INTO property_reviews (property_id, guest_id, guest_name, rating, comment, status)
    VALUES (?, ?, ?, ?, ?, ?)
");
$stmt->bind_param('iisiss', $propertyId, $guestId, $guestName, $rating, $comment, $status);

if ($stmt->execute()) {
    $reviewId = $conn->insert_id;
    $stmt->close();
    
    // Update JSON reviews list
    $stmt = $conn->prepare("SELECT id, guest_id, guest_name, rating, comment, status, created_at FROM property_reviews WHERE property_id = ? ORDER BY created_at DESC");
    $stmt->bind_param('i', $propertyId);
    $stmt->execute();
    $reviews = [];
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $reviews[] = [
            'id' => intval($row['id']),
            'guest_id' => intval($row['guest_id']),
            'guest_name' => $row['guest_name'],
            'rating' => intval($row['rating']),
            'comment' => $row['comment'],
            'status' => $row['status'],
            'created_at' => $row['created_at']
        ];
    }
    $stmt->close();
    PropertyJsonManager::updatePropertyJson($propertyId, ['reviews' => $reviews]);
    
    sendJSON(['success' => true, 'message' => 'Review added successfully', 'data' => ['review_id' => $reviewId]]);
} else {
    sendJSON(['success' => false, 'message' => 'Error creating review: ' . $stmt->error]);
}
?>
