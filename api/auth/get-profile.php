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

// Params
$userId = intval($_GET['id'] ?? $_SESSION['user_id'] ?? 0);
$isGuest = filter_var($_GET['guest'] ?? false, FILTER_VALIDATE_BOOLEAN);

if ($userId <= 0) {
    sendJSON(['success' => false, 'message' => 'User ID required']);
}

/**
 * =========================
 * GUEST PROFILE
 * =========================
 */
if ($isGuest) {

    $stmt = $conn->prepare("
        SELECT 
            id,
            user_id,
            email,
            phone,
            address,
            city,
            pin_code,
            country,
            bio,
            created_at,
            updated_at
        FROM guest_details
        WHERE user_id = ?
    ");

    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $guest = $result->fetch_assoc();
    $stmt->close();

    if (!$guest) {
        sendJSON(['success' => false, 'message' => 'Guest details not found']);
    }

    sendJSON([
        'success' => true,
        'type' => 'guest',
        'data' => $guest
    ]);
}

/**
 * =========================
 * USER / HOST PROFILE
 * =========================
 */
$stmt = $conn->prepare("
    SELECT 
        u.id,
        u.full_name,
        u.email,
        u.phone,
        u.bio,
        u.role,
        u.current_package,
        u.is_verified,
        u.created_at,
        u.profile_image,
        COALESCE(u.show_email, 0) as show_email,
        COALESCE(hp.is_paid, 0) as is_paid,
        COALESCE(us.instagram, '') as instagram,
        COALESCE(us.facebook, '') as facebook,
        COALESCE(us.youtube, '') as youtube,
        COALESCE(us.twitter, '') as twitter
    FROM users u
    LEFT JOIN host_packages hp ON u.id = hp.host_id
    LEFT JOIN user_socials us ON u.id = us.user_id
    WHERE u.id = ?
");

$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    sendJSON(['success' => false, 'message' => 'User not found']);
}

$user['is_paid'] = intval($user['is_paid']);

sendJSON([
    'success' => true,
    'type' => 'user',
    'data' => $user
]);
