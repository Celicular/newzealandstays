<?php
header('Content-Type: application/json');
require_once '../config.php';

// Check admin authentication
session_start();
if (!isset($_SESSION['admin_id'])) {
    sendJSON(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$conn = getDBConnection();
if (!$conn) {
    sendJSON(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

try {
    if (empty($_GET['event_id'])) {
        throw new Exception("Event ID is required");
    }

    $event_id = (int)$_GET['event_id'];

    $query = "SELECT e.id, e.event_name, e.event_type, e.event_date, e.location,
                     e.location_latitude, e.location_longitude, e.description, 
                     e.event_image, e.max_attendees, e.current_attendees, e.status,
                     u.full_name as created_by_admin, e.created_at, e.updated_at
              FROM events e
              LEFT JOIN users u ON e.created_by_admin_id = u.id
              WHERE e.id = $event_id";

    $result = $conn->query($query);
    if (!$result || $result->num_rows == 0) {
        throw new Exception("Event not found");
    }

    $event = $result->fetch_assoc();

    sendJSON([
        'success' => true,
        'data' => $event
    ]);
} catch (Exception $e) {
    sendJSON(['success' => false, 'message' => $e->getMessage()]);
}
?>
