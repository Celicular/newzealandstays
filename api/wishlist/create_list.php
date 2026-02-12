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
$list_name = isset($data['list_name']) ? trim($data['list_name']) : null;


    // Validate input
    if (empty($list_name)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'List name is required'
        ]);
        exit();
    }

    // Create new wishlist
    $stmt = $conn->prepare("
        INSERT INTO wishlists (user_id, list_name, created_at)
        VALUES (?, ?, NOW())
    ");
    $stmt->bind_param("is", $user_id, $list_name);

    if ($stmt->execute()) {
        $list_id = $stmt->insert_id;
        
        // Build and save wishlist JSON
        $wishlistData = WishlistJsonManager::buildWishlistDataFromDB($conn, $list_id);
        if ($wishlistData) {
            WishlistJsonManager::saveWishlistJson($list_id, $wishlistData);
        }

        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Wishlist created successfully',
            'list_id' => $list_id,
            'list_name' => $list_name,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    } else {
        throw new Exception('Error creating wishlist: ' . $stmt->error);
    }

    $stmt->close();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error creating wishlist: ' . $e->getMessage()
    ]);
}
?>
