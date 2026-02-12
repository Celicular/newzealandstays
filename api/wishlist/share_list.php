<?php
header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../config.php';
    $conn = getDBConnection();
    if (!$conn) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit;
    }

    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Not logged in'
        ]);
        exit();
    }

    $user_id = $_SESSION['user_id'];
    $wishlist_id = isset($_POST['wishlist_id']) ? intval($_POST['wishlist_id']) : null;

    // Validate input
    if (empty($wishlist_id)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Wishlist ID is required'
        ]);
        exit();
    }

    // Verify the wishlist belongs to the user
    $verify_stmt = $conn->prepare("
        SELECT id, list_name FROM wishlists 
        WHERE id = ? AND user_id = ?
    ");
    $verify_stmt->bind_param("ii", $wishlist_id, $user_id);
    $verify_stmt->execute();
    $result = $verify_stmt->get_result();

    if ($result->num_rows === 0) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized: Wishlist does not belong to this user'
        ]);
        $verify_stmt->close();
        exit();
    }

    $wishlist = $result->fetch_assoc();
    $verify_stmt->close();

    // Fetch all properties in the wishlist
    $props_stmt = $conn->prepare("
        SELECT property_id FROM wishlist_properties
        WHERE wishlist_id = ?
        ORDER BY added_at DESC
    ");
    $props_stmt->bind_param("i", $wishlist_id);
    $props_stmt->execute();
    $props_result = $props_stmt->get_result();
    
    $properties = [];
    while ($row = $props_result->fetch_assoc()) {
        $properties[] = $row['property_id'];
    }
    $props_stmt->close();

    // Create shareable data
    $shareData = [
        'list_name' => $wishlist['list_name'],
        'properties' => $properties
    ];

    // Encode the data for URL
    $encoded_data = urlencode(json_encode($shareData));
    $share_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') 
                 . '://' . $_SERVER['HTTP_HOST'] . '/findrooms.html?import_wishlist=' . $encoded_data;

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Wishlist ready to share',
        'wishlist_id' => $wishlist_id,
        'list_name' => $wishlist['list_name'],
        'share_url' => $share_url,
        'share_text' => "Check out my wishlist: " . $wishlist['list_name'],
        'properties_count' => count($properties)
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error preparing share: ' . $e->getMessage()
    ]);
}
?>
