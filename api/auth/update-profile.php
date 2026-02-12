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

// Handle both JSON and form data
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (strpos($contentType, 'application/json') !== false) {
    $data = json_decode(file_get_contents('php://input'), true);
} else {
    $data = $_POST;
}

$userId = intval($data['user_id'] ?? 0);
$fullName = sanitizeInput($data['full_name'] ?? '');
$phone = sanitizeInput($data['phone'] ?? '');
$bio = sanitizeInput($data['bio'] ?? '');
$showEmail = intval($data['show_email'] ?? 0);
$instagram = sanitizeInput($data['instagram'] ?? '');
$facebook = sanitizeInput($data['facebook'] ?? '');
$youtube = sanitizeInput($data['youtube'] ?? '');
$twitter = sanitizeInput($data['twitter'] ?? '');

if ($userId <= 0) {
    sendJSON(['success' => false, 'message' => 'User ID required']);
}

if (!$fullName) {
    sendJSON(['success' => false, 'message' => 'Full name is required']);
}

// Check if user exists
$stmt = $conn->prepare("SELECT id, profile_image FROM users WHERE id = ?");
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    sendJSON(['success' => false, 'message' => 'User not found']);
}
$user = $result->fetch_assoc();
$stmt->close();

$profileImage = $user['profile_image'];

// Handle profile photo upload
if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['profile_photo'];
    
    // Validate file size (5MB max)
    if ($file['size'] > 5 * 1024 * 1024) {
        sendJSON(['success' => false, 'message' => 'Profile photo must be less than 5MB']);
    }
    
    // Validate file type
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mime, $allowed)) {
        sendJSON(['success' => false, 'message' => 'Invalid file type. Only JPEG, PNG, GIF, and WebP allowed']);
    }
    
    // Create uploads directory if it doesn't exist
    $uploadsDir = __DIR__ . '/../../uploads/profiles/';
    if (!is_dir($uploadsDir)) {
        mkdir($uploadsDir, 0755, true);
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'profile_' . $userId . '_' . time() . '.' . $extension;
    $filepath = $uploadsDir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        // Delete old profile image if it exists
        if ($profileImage && file_exists(__DIR__ . '/../../' . $profileImage)) {
            unlink(__DIR__ . '/../../' . $profileImage);
        }
        $profileImage = 'uploads/profiles/' . $filename;
    } else {
        sendJSON(['success' => false, 'message' => 'Failed to upload profile photo']);
    }
}

// Update user profile
$stmt = $conn->prepare("
    UPDATE users 
    SET full_name = ?, phone = ?, bio = ?, show_email = ?, profile_image = ?
    WHERE id = ?
");

$stmt->bind_param('sssisi', $fullName, $phone, $bio, $showEmail, $profileImage, $userId);

if (!$stmt->execute()) {
    $stmt->close();
    sendJSON(['success' => false, 'message' => 'Failed to update profile']);
}
$stmt->close();

// Update or insert social media information
// First check if social media record exists
$stmt = $conn->prepare("SELECT id FROM user_socials WHERE user_id = ?");
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

if ($result->num_rows > 0) {
    // Update existing social media record
    $stmt = $conn->prepare("
        UPDATE user_socials 
        SET instagram = ?, facebook = ?, youtube = ?, twitter = ?
        WHERE user_id = ?
    ");
    $stmt->bind_param('ssssi', $instagram, $facebook, $youtube, $twitter, $userId);
} else {
    // Insert new social media record
    $stmt = $conn->prepare("
        INSERT INTO user_socials (user_id, instagram, facebook, youtube, twitter)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param('issss', $userId, $instagram, $facebook, $youtube, $twitter);
}

if ($stmt->execute()) {
    $stmt->close();
    sendJSON(['success' => true, 'message' => 'Profile updated successfully']);
} else {
    $stmt->close();
    sendJSON(['success' => false, 'message' => 'Failed to update social media information']);
}
?>
