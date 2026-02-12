<?php
header('Content-Type: application/json');
require_once '../config.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

$adminId = $_SESSION['admin_id'] ?? 0;
if ($adminId <= 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: Admin login required']);
}

// Verify admin exists
$stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'admin'");
$stmt->bind_param('i', $adminId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: Invalid admin']);
}
$stmt->close();

$reviewId = intval($_GET['id'] ?? 0);
if ($reviewId <= 0) {
    sendJSON(['success' => false, 'message' => 'Review ID required']);
}

// Get review details
// Handle both real guests (guest_id > 0) and host-added reviews (guest_id = 0)
$stmt = $conn->prepare("
    SELECT 
        pr.id, 
        pr.guest_id,
        CASE 
            WHEN pr.guest_id = 0 THEN pr.guest_name
            ELSE pr.guest_name
        END AS guest_name,
        pr.rating, pr.comment, pr.status, pr.created_at,
        p.id as property_id, p.title as property_title,
        u.id as host_id, u.full_name as host_name, u.email as host_email
    FROM property_reviews pr
    JOIN properties p ON pr.property_id = p.id
    LEFT JOIN users u ON p.host_id = u.id
    WHERE pr.id = ?
");

$stmt->bind_param('i', $reviewId);
$stmt->execute();
$result = $stmt->get_result();
$review = $result->fetch_assoc();
$stmt->close();

if (!$review) {
    sendJSON(['success' => false, 'message' => 'Review not found']);
}

sendJSON(['success' => true, 'data' => $review]);
?>
