<?php
// ========================
// TRIP BOARD API ROUTER
// ========================

header('Content-Type: application/json');
require_once 'config.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    sendJSON(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Require authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    sendJSON(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? null;

if (!$action) {
    http_response_code(400);
    sendJSON(['success' => false, 'message' => 'No action specified']);
    exit;
}

// Route to appropriate handler
$handlers = [
    // Trips
    'list_trips' => 'trip-board/trips.php',
    'get_trip' => 'trip-board/trips.php',
    'create_trip' => 'trip-board/trips.php',
    'update_trip' => 'trip-board/trips.php',
    'delete_trip' => 'trip-board/trips.php',
    'add_destination' => 'trip-board/trips.php',
    
    // Members & Sharing
    'generate_share_link' => 'trip-board/members.php',
    'join_trip' => 'trip-board/members.php',
    'get_members' => 'trip-board/members.php',
    'remove_member' => 'trip-board/members.php',
    
    // Itinerary
    'get_days' => 'trip-board/itinerary.php',
    'create_day' => 'trip-board/itinerary.php',
    'update_day' => 'trip-board/itinerary.php',
    'delete_day' => 'trip-board/itinerary.php',
    'create_event' => 'trip-board/itinerary.php',
    'update_event' => 'trip-board/itinerary.php',
    'delete_event' => 'trip-board/itinerary.php',
    'reorder_events' => 'trip-board/itinerary.php',
    
    // Notes & Todos
    'get_notes' => 'trip-board/notes-todos.php',
    'create_note' => 'trip-board/notes-todos.php',
    'update_note' => 'trip-board/notes-todos.php',
    'delete_note' => 'trip-board/notes-todos.php',
    'get_todos' => 'trip-board/notes-todos.php',
    'create_todo' => 'trip-board/notes-todos.php',
    'update_todo' => 'trip-board/notes-todos.php',
    'delete_todo' => 'trip-board/notes-todos.php',
    'toggle_todo' => 'trip-board/notes-todos.php',
    
    // Rentals
    'get_rentals' => 'trip-board/rentals.php',
    'create_rental' => 'trip-board/rentals.php',
    'update_rental' => 'trip-board/rentals.php',
    'delete_rental' => 'trip-board/rentals.php',
];

if (!isset($handlers[$action])) {
    http_response_code(400);
    sendJSON(['success' => false, 'message' => 'Unknown action: ' . $action]);
    exit;
}

$handler_file = __DIR__ . '/' . $handlers[$action];

if (!file_exists($handler_file)) {
    http_response_code(500);
    sendJSON(['success' => false, 'message' => 'Handler file not found']);
    exit;
}

// Include and execute handler
try {
    require $handler_file;
} catch (Exception $e) {
    http_response_code(500);
    sendJSON(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

$conn->close();
?>
