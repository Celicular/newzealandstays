<?php
header('Content-Type: application/json');
require_once '../config.php';
requireAuth('host');

// Get database connection (lazy - only when needed)
$conn = getDBConnection();
if (!$conn) {
    sendJSON(['success' => false, 'message' => 'Database connection failed']);
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

$hostId = getHostId();
if ($hostId <= 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: host_id required']);
}

// Optional filters
$rating = intval($_GET['rating'] ?? 0);
$status = sanitizeInput($_GET['status'] ?? '');

// Verify host exists
$stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'host'");
$stmt->bind_param('i', $hostId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    $stmt->close();
    sendJSON(['success' => false, 'message' => 'Unauthorized: Invalid host']);
}
$stmt->close();

// Build base query
// Handle both real guests (guest_id > 0) and host-added reviews (guest_id = 0)
$query = "
    SELECT 
        pr.id,
        pr.property_id,
        pr.guest_id,
        pr.rating,
        pr.comment,
        pr.status,
        pr.created_at,
        p.title AS property_title,
        CASE 
            WHEN pr.guest_id = 0 THEN pr.guest_name
            ELSE u.full_name
        END AS guest_name
    FROM property_reviews pr
    JOIN properties p ON pr.property_id = p.id
    LEFT JOIN users u ON pr.guest_id = u.id
    WHERE p.host_id = ?
";

$params = [$hostId];
$types = 'i';

// Apply optional filters
if ($rating > 0) {
    $query .= " AND pr.rating = ?";
    $params[] = $rating;
    $types .= 'i';
}

if (!empty($status)) {
    $query .= " AND pr.status = ?";
    $params[] = $status;
    $types .= 's';
}

$query .= " ORDER BY pr.created_at DESC";

// Prepare statement
$stmt = $conn->prepare($query);
if (!$stmt) {
    sendJSON(['success' => false, 'message' => 'Database error: ' . $conn->error]);
}

$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$reviews = [];
while ($row = $result->fetch_assoc()) {
    $reviews[] = $row;
}

$stmt->close();

sendJSON([
    'success' => true,
    'data' => $reviews
]);
?>
