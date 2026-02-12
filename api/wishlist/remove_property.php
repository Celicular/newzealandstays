<?php
header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../config.php';
    require_once __DIR__ . '/../helpers/WishlistJsonManager.php';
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
    $data = json_decode(file_get_contents('php://input'), true);
    
    $wishlist_id = isset($data['wishlist_id']) ? intval($data['wishlist_id']) : null;
    $property_id = isset($data['property_id']) ? intval($data['property_id']) : null;


    // Validate inputs
    if (empty($wishlist_id) || empty($property_id)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Wishlist ID and Property ID are required'
        ]);
        exit();
    }

    // Verify the wishlist belongs to the user
    $verify_stmt = $conn->prepare("
        SELECT id FROM wishlists 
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
    $verify_stmt->close();

    // Remove property from wishlist
    $delete_stmt = $conn->prepare("
        DELETE FROM wishlist_properties 
        WHERE wishlist_id = ? AND property_id = ?
    ");
    $delete_stmt->bind_param("ii", $wishlist_id, $property_id);

    if ($delete_stmt->execute()) {
        // Rebuild and save wishlist JSON without the removed property
        $wishlistData = WishlistJsonManager::buildWishlistDataFromDB($conn, $wishlist_id);
        if ($wishlistData) {
            WishlistJsonManager::saveWishlistJson($wishlist_id, $wishlistData);
        }

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Property removed from wishlist',
            'wishlist_id' => $wishlist_id,
            'property_id' => $property_id
        ]);
    } else {
        throw new Exception('Error removing property: ' . $delete_stmt->error);
    }

    $delete_stmt->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error removing property: ' . $e->getMessage()
    ]);
}
?>
