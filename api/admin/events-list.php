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
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $status = isset($_GET['status']) ? $_GET['status'] : '';
    $event_type = isset($_GET['event_type']) ? $_GET['event_type'] : '';

    $query = "SELECT e.id, e.event_name, e.event_type, e.event_date, e.location,
                     e.status, e.current_attendees, e.max_attendees,
                     u.full_name as created_by_admin,
                     e.created_at
              FROM events e
              LEFT JOIN users u ON e.created_by_admin_id = u.id
              WHERE 1=1";

    if (!empty($search)) {
        $search = $conn->real_escape_string($search);
        $query .= " AND (e.event_name LIKE '%$search%' OR e.description LIKE '%$search%' OR e.location LIKE '%$search%')";
    }

    if (!empty($status)) {
        $status = $conn->real_escape_string($status);
        $query .= " AND e.status = '$status'";
    }

    if (!empty($event_type)) {
        $event_type = $conn->real_escape_string($event_type);
        $query .= " AND e.event_type = '$event_type'";
    }

    $query .= " ORDER BY e.event_date DESC";

    $result = $conn->query($query);
    if (!$result) {
        throw new Exception("Query error: " . $conn->error);
    }

    $events = [];
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }

    sendJSON([
        'success' => true,
        'data' => $events,
        'total' => count($events)
    ]);
} catch (Exception $e) {
    sendJSON(['success' => false, 'message' => $e->getMessage()]);
}
?>
