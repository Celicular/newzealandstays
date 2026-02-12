<?php
header('Content-Type: application/json');
require_once '../config.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

$data = json_decode(file_get_contents('php://input'), true);
$userId = $_SESSION['host_id'] ?? 0;

if ($userId <= 0) {
    sendJSON(['success' => false, 'message' => 'User ID required']);
}

// Check if user exists
$stmt = $conn->prepare("SELECT id, role FROM users WHERE id = ?");
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    sendJSON(['success' => false, 'message' => 'User not found']);
}

// Start transaction
$conn->begin_transaction();

try {
    // Delete all properties if host - use batch delete instead of nested loops
    if ($user['role'] === 'host') {
        // Get all property IDs in one query
        $stmt = $conn->prepare("SELECT id FROM properties WHERE host_id = ?");
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $propertyIds = [];
        while ($row = $result->fetch_assoc()) {
            $propertyIds[] = $row['id'];
        }
        $stmt->close();

        // Delete all related data in batch (using IN clause)
        if (!empty($propertyIds)) {
            $ids_str = implode(',', $propertyIds);
            
            // Delete all related records at once
            $tables = ['property_images', 'property_amenities', 'property_highlights', 'nearby_landmarks', 'property_reviews', 'property_pricing', 'property_details'];
            foreach ($tables as $table) {
                // Use direct query instead of prepared statement for batch deletes
                $conn->query("DELETE FROM $table WHERE property_id IN ($ids_str)");
            }
        }

        // Delete properties
        $stmt = $conn->prepare("DELETE FROM properties WHERE host_id = ?");
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $stmt->close();
    }

    // Delete user
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->close();

    // Commit transaction
    $conn->commit();

    sendJSON(['success' => true, 'message' => 'Account deleted successfully']);
} catch (Exception $e) {
    $conn->rollback();
    sendJSON(['success' => false, 'message' => 'Error deleting account: ' . $e->getMessage()]);
}
?>
