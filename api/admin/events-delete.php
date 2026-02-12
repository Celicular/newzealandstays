<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../helpers/EventJsonManager.php';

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
    if (empty($_POST['event_id'])) {
        throw new Exception("Event ID is required");
    }

    $event_id = (int)$_POST['event_id'];

    // Get event to delete image
    $result = $conn->query("SELECT event_image FROM events WHERE id = $event_id");
    if (!$result || $result->num_rows == 0) {
        throw new Exception("Event not found");
    }
    $event = $result->fetch_assoc();

    // Delete image file if exists
    if ($event['event_image'] && file_exists('../../' . $event['event_image'])) {
        unlink('../../' . $event['event_image']);
    }

    // Delete event
    $query = "DELETE FROM events WHERE id = $event_id";
    
    if (!$conn->query($query)) {
        throw new Exception("Database error: " . $conn->error);
    }

    // Delete JSON file
    EventJsonManager::deleteEventJson($event_id);

    sendJSON([
        'success' => true,
        'message' => 'Event deleted successfully'
    ]);
} catch (Exception $e) {
    sendJSON(['success' => false, 'message' => $e->getMessage()]);
}
?>
