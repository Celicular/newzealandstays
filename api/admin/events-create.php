<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../helpers/EventJsonManager.php';

session_start();
if (!isset($_SESSION['admin_id'])) {
    sendJSON(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

try {
    // Get database connection (lazy - only when needed)
    $conn = getDBConnection();
    if (!$conn) {
        sendJSON(['success' => false, 'message' => 'Database connection failed']);
    }
    // Required fields
    $required_fields = ['event_name', 'event_type', 'event_date', 'location', 'latitude', 'longitude', 'description'];
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            throw new Exception("Missing required field: $field");
        }
    }

    // Sanitize inputs
    $event_name = trim($_POST['event_name']);
    $event_type = trim($_POST['event_type']);
    $event_date = trim($_POST['event_date']);
    $location = trim($_POST['location']);
    $latitude = (float)$_POST['latitude'];
    $longitude = (float)$_POST['longitude'];
    $description = trim($_POST['description']);
    $max_attendees = !empty($_POST['max_attendees']) ? (int)$_POST['max_attendees'] : null;

    // Validate ENUM
    $status = strtolower(trim($_POST['status'] ?? 'draft'));
    $allowed_status = ['draft', 'published', 'cancelled', 'completed'];
    if (!in_array($status, $allowed_status)) {
        $status = 'draft';
    }

    $event_image = null;
    $image_file_name = null;

    // Image Upload
    if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] === 0) {
        $file = $_FILES['event_image'];

        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file['type'], $allowed_types)) {
            throw new Exception("Invalid image type. Only JPG, PNG, GIF, WebP allowed");
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception("Image size must be less than 5MB");
        }

        $upload_dir = '../../uploads/events/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $unique_name = 'event_' . time() . '_' . uniqid() . '.' . $ext;
        $upload_path = $upload_dir . $unique_name;

        if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
            throw new Exception("Failed to upload image");
        }

        $event_image = 'uploads/events/' . $unique_name;
        $image_file_name = $file['name'];
    }

    // Convert empty strings to NULL BEFORE binding:
    $event_image = $event_image ?: NULL;
    $image_file_name = $image_file_name ?: NULL;

    // Insert Query
    $query = "INSERT INTO events 
        (event_name, event_type, event_date, location, location_latitude, location_longitude,
         description, event_image, image_file_name, max_attendees, status, created_by_admin_id)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($query);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    // Correct binding pattern
    $stmt->bind_param(
        "ssssddsssisi",
        $event_name,
        $event_type,
        $event_date,
        $location,
        $latitude,
        $longitude,
        $description,
        $event_image,
        $image_file_name,
        $max_attendees,
        $status,
        $_SESSION['admin_id']
    );

    if (!$stmt->execute()) {
        throw new Exception("Execution failed: " . $stmt->error);
    }

    $event_id = $stmt->insert_id;
    $stmt->close();

    // Sync to JSON cache
    $eventData = [
        'id' => $event_id,
        'event_name' => $event_name,
        'event_type' => $event_type,
        'event_date' => $event_date,
        'location' => $location,
        'location_latitude' => $latitude,
        'location_longitude' => $longitude,
        'description' => $description,
        'event_image' => $event_image,
        'max_attendees' => $max_attendees,
        'current_attendees' => 0,
        'status' => $status,
        'created_by_admin_id' => $_SESSION['admin_id'],
        'created_at' => date('Y-m-d H:i:s')
    ];
    EventJsonManager::saveEventJson($event_id, $eventData);

    sendJSON([
        'success' => true,
        'message' => 'Event created successfully',
        'event_id' => $event_id
    ]);

} catch (Exception $e) {
    sendJSON(['success' => false, 'message' => $e->getMessage()]);
}
?>
