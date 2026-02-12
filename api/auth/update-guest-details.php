<?php
// ========================
// UPDATE GUEST DETAILS API
// ========================

header("Access-Control-Allow-Origin: http://localhost:5173");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Allow-Credentials: true");
header("Content-Type: application/json");

require_once '../config.php';


$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON([
        'success' => false,
        'message' => 'Only POST method allowed'
    ]);
}

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'guest') {
    sendJSON([
        'success' => false,
        'message' => 'Unauthorized. Guest authentication required'
    ]);
}

$user_id = $_SESSION['user_id'];

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    sendJSON([
        'success' => false,
        'message' => 'Invalid JSON input'
    ]);
}

// Extract and sanitize fields
$email = isset($input['email']) ? sanitizeInput($input['email']) : null;
$phone = isset($input['phone']) ? sanitizeInput($input['phone']) : null;
$address = isset($input['address']) ? sanitizeInput($input['address']) : null;
$city = isset($input['city']) ? sanitizeInput($input['city']) : null;
$pin_code = isset($input['pin_code']) ? sanitizeInput($input['pin_code']) : null;
$country = isset($input['country']) ? sanitizeInput($input['country']) : null;
$bio = isset($input['bio']) ? sanitizeInput($input['bio']) : null;

// Build dynamic update query
$updates = [];
$params = [];
$types = '';

if ($email !== null) {
    $updates[] = 'email = ?';
    $params[] = $email;
    $types .= 's';
}
if ($phone !== null) {
    $updates[] = 'phone = ?';
    $params[] = $phone;
    $types .= 's';
}
if ($address !== null) {
    $updates[] = 'address = ?';
    $params[] = $address;
    $types .= 's';
}
if ($city !== null) {
    $updates[] = 'city = ?';
    $params[] = $city;
    $types .= 's';
}
if ($pin_code !== null) {
    $updates[] = 'pin_code = ?';
    $params[] = $pin_code;
    $types .= 's';
}
if ($country !== null) {
    $updates[] = 'country = ?';
    $params[] = $country;
    $types .= 's';
}
if ($bio !== null) {
    $updates[] = 'bio = ?';
    $params[] = $bio;
    $types .= 's';
}

if (empty($updates)) {
    sendJSON([
        'success' => false,
        'message' => 'No fields to update'
    ]);
}

// Add user_id to parameters
$params[] = $user_id;
$types .= 'i';

// Build and execute query
$query = "UPDATE guest_details SET " . implode(', ', $updates) . " WHERE user_id = ?";
$stmt = $conn->prepare($query);

if (!$stmt) {
    sendJSON([
        'success' => false,
        'message' => 'Database error: ' . $conn->error
    ]);
}

// Bind parameters dynamically
$stmt->bind_param($types, ...$params);

if ($stmt->execute()) {
    // Also update full_name and profile_image in users table if needed
    if (isset($input['full_name'])) {
        $full_name = sanitizeInput($input['full_name']);
        $stmt2 = $conn->prepare("UPDATE users SET full_name = ? WHERE id = ?");
        $stmt2->bind_param("si", $full_name, $user_id);
        $stmt2->execute();
        $stmt2->close();
    }
    
    $stmt->close();
    
    // Fetch updated details
    $stmt = $conn->prepare("SELECT * FROM guest_details WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $details = $result->fetch_assoc();
    $stmt->close();
    
    sendJSON([
        'success' => true,
        'message' => 'Guest details updated successfully',
        'guest_details' => $details
    ]);
} else {
    sendJSON([
        'success' => false,
        'message' => 'Failed to update guest details: ' . $stmt->error
    ]);
}

$conn->close();
?>
