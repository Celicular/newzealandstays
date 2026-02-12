<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../helpers/EventJsonManager.php';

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

    // Fetch event
    $stmt = $conn->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->bind_param("i", $event_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        throw new Exception("Event not found");
    }

    $event = $result->fetch_assoc();
    $stmt->close();

    // Update fields with fallback to existing
    $event_name = $_POST['event_name'] ?? $event['event_name'];
    $event_type = $_POST['event_type'] ?? $event['event_type'];
    $event_date = $_POST['event_date'] ?? $event['event_date'];
    $location = $_POST['location'] ?? $event['location'];
    $latitude = isset($_POST['latitude']) ? (float)$_POST['latitude'] : $event['location_latitude'];
    $longitude = isset($_POST['longitude']) ? (float)$_POST['longitude'] : $event['location_longitude'];
    $description = $_POST['description'] ?? $event['description'];

    // Handle max attendees
    $max_attendees = isset($_POST['max_attendees'])
        ? (!empty($_POST['max_attendees']) ? (int)$_POST['max_attendees'] : NULL)
        : $event['max_attendees'];

    // ENUM validation
    $status = strtolower(trim($_POST['status'] ?? $event['status']));
    $allowed_status = ['draft', 'published', 'cancelled', 'completed'];
    if (!in_array($status, $allowed_status)) {
        throw new Exception("Invalid status value");
    }

    // Image handling
    $event_image = $event['event_image'];
    $image_file_name = $event['image_file_name'];

    if (isset($_FILES['event_image']) && $_FILES['event_image']['error'] === 0) {
        $file = $_FILES['event_image'];

        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file['type'], $allowed_types)) {
            throw new Exception("Invalid image type. Only JPG, PNG, GIF, WebP allowed");
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception("Image size must be less than 5MB");
        }

        // Delete old image
        if ($event_image && file_exists('../../' . $event_image)) {
            unlink('../../' . $event_image);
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

    // Update query using prepared statement
    $query = "UPDATE events SET
        event_name = ?, 
        event_type = ?, 
        event_date = ?, 
        location = ?, 
        location_latitude = ?, 
        location_longitude = ?, 
        description = ?, 
        event_image = ?, 
        image_file_name = ?, 
        max_attendees = ?, 
        status = ?, 
        updated_by_admin_id = ?
        WHERE id = ?";

    $stmt = $conn->prepare($query);

    $stmt->bind_param(
        "ssssddsssisii",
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
        $_SESSION['admin_id'],
        $event_id
    );

    if (!$stmt->execute()) {
        throw new Exception("Database error: " . $stmt->error);
    }

    $stmt->close();

    // Sync to JSON cache
    $updatedEvent = [
        'id' => $event_id,
        'event_name' => $event_name,
        'event_type' => $event_type,
        'event_date' => $event_date,
        'location' => $location,
        'location_latitude' => $latitude,
        'location_longitude' => $longitude,
        'description' => $description,
        'event_image' => $event_image,
        'image_file_name' => $image_file_name,
        'max_attendees' => $max_attendees,
        'current_attendees' => $event['current_attendees'],
        'status' => $status,
        'created_by_admin_id' => $event['created_by_admin_id'],
        'created_at' => $event['created_at']
    ];
    EventJsonManager::saveEventJson($event_id, $updatedEvent);

    sendJSON([
        'success' => true,
        'message' => 'Event updated successfully'
    ]);

} catch (Exception $e) {
    sendJSON(['success' => false, 'message' => $e->getMessage()]);
}
?>
