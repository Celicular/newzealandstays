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

    if (!$wishlist_id) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Wishlist ID is required'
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
    $verify_result = $verify_stmt->get_result();
    $verify_stmt->close();

    if ($verify_result->num_rows === 0) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Wishlist not found or unauthorized'
        ]);
        exit();
    }

    // Delete properties in the wishlist first
    $delete_props_stmt = $conn->prepare("
        DELETE FROM wishlist_properties
        WHERE wishlist_id = ?
    ");
    $delete_props_stmt->bind_param("i", $wishlist_id);
    $delete_props_stmt->execute();
    $delete_props_stmt->close();

    // Delete the wishlist
    $delete_stmt = $conn->prepare("
        DELETE FROM wishlists
        WHERE id = ? AND user_id = ?
    ");
    $delete_stmt->bind_param("ii", $wishlist_id, $user_id);
    $delete_stmt->execute();
    $delete_stmt->close();

    // Delete wishlist JSON file
    WishlistJsonManager::deleteWishlistJson($wishlist_id);

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Wishlist deleted successfully'
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error deleting wishlist: ' . $e->getMessage()
    ]);
}
?>
