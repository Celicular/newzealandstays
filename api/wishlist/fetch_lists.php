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

    // Try to load wishlists from JSON first
    $wishlists = WishlistJsonManager::loadUserWishlistsJson($user_id);
    if (!empty($wishlists)) {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'data' => $wishlists,
            'source' => 'json'
        ]);
        exit;
    }

    // If no JSON found, fetch from database
    // Fetch all wishlists for this user
    $lists_stmt = $conn->prepare("
        SELECT id, list_name, created_at
        FROM wishlists
        WHERE user_id = ?
        ORDER BY created_at DESC
    ");
    $lists_stmt->bind_param("i", $user_id);
    $lists_stmt->execute();
    $lists_result = $lists_stmt->get_result();

    $lists = [];
    while ($row = $lists_result->fetch_assoc()) {
        $list_id = $row['id'];

        // Get properties in this list
        $props_stmt = $conn->prepare("
            SELECT 
                wp.property_id,
                wp.added_at,
                p.title,
                pd.location_city,
                pd.location_address,
                pp.base_price,
                pp.currency
            FROM wishlist_properties wp
            LEFT JOIN properties p ON wp.property_id = p.id
            LEFT JOIN property_details pd ON wp.property_id = pd.property_id
            LEFT JOIN property_pricing pp ON wp.property_id = pp.property_id
            WHERE wp.wishlist_id = ?
            ORDER BY wp.added_at DESC
        ");
        $props_stmt->bind_param("i", $list_id);
        $props_stmt->execute();
        $props_result = $props_stmt->get_result();

        $properties = [];
        while ($prop = $props_result->fetch_assoc()) {
            $properties[] = $prop;
        }
        $props_stmt->close();

        $lists[] = [
            'id' => $row['id'],
            'list_name' => $row['list_name'],
            'created_at' => $row['created_at'],
            'property_count' => count($properties),
            'properties' => $properties
        ];
    }
    $lists_stmt->close();

    // If user has no lists, create default "My Wishlist"
    if (empty($lists)) {
        $default_name = "My Wishlist";
        $create_stmt = $conn->prepare("
            INSERT INTO wishlists (user_id, list_name, created_at)
            VALUES (?, ?, NOW())
        ");
        $create_stmt->bind_param("is", $user_id, $default_name);
        $create_stmt->execute();
        $default_id = $create_stmt->insert_id;
        $create_stmt->close();

        $lists = [
            [
                'id' => $default_id,
                'list_name' => $default_name,
                'created_at' => date('Y-m-d H:i:s'),
                'property_count' => 0,
                'properties' => [],
                'is_default' => true
            ]
        ];
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'lists' => $lists,
        'total_lists' => count($lists)
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching wishlists: ' . $e->getMessage()
    ]);
}
?>
