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
    $sync_data = json_decode(file_get_contents('php://input'), true);

    if (empty($sync_data) || !is_array($sync_data)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'No sync data provided'
        ]);
        exit();
    }

    $synced_lists = [];
    $synced_properties = 0;

    // Debug logging
    error_log("Sync data received: " . json_encode($sync_data));

    // Process each list from localStorage
    foreach ($sync_data as $list_data) {
        $list_name = $list_data['list_name'] ?? 'Imported List';
        $properties = $list_data['properties'] ?? [];

        // Check if list already exists
        $check_stmt = $conn->prepare("
            SELECT id FROM wishlists
            WHERE user_id = ? AND list_name = ?
        ");
        $check_stmt->bind_param("is", $user_id, $list_name);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $check_stmt->close();

        if ($check_result->num_rows > 0) {
            // List already exists, skip
            continue;
        }

        // Create new list
        $create_stmt = $conn->prepare("
            INSERT INTO wishlists (user_id, list_name, created_at)
            VALUES (?, ?, NOW())
        ");
        $create_stmt->bind_param("is", $user_id, $list_name);
        $create_stmt->execute();
        $wishlist_id = $create_stmt->insert_id;
        $create_stmt->close();

        // Build and save wishlist JSON
        $wishlistData = WishlistJsonManager::buildWishlistDataFromDB($conn, $wishlist_id);
        if ($wishlistData) {
            WishlistJsonManager::saveWishlistJson($wishlist_id, $wishlistData);
        }

        // Add properties to this list
        if (!empty($properties) && is_array($properties)) {
            error_log("Processing " . count($properties) . " properties for wishlist: $wishlist_id");
            
            foreach ($properties as $property_item) {
                // Handle both numeric and object properties
                $property_id = 0;
                
                if (is_array($property_item)) {
                    $property_id = intval($property_item['id'] ?? $property_item['property_id'] ?? 0);
                } elseif (is_object($property_item)) {
                    $property_id = intval($property_item->id ?? $property_item->property_id ?? 0);
                } else {
                    $property_id = intval($property_item);
                }

                error_log("Extracted property_id: $property_id from: " . json_encode($property_item));

                // Skip if no valid property ID
                if ($property_id <= 0) {
                    error_log("Skipping invalid property_id: $property_id");
                    continue;
                }

                // Check if already exists
                $check_prop_stmt = $conn->prepare("
                    SELECT id FROM wishlist_properties
                    WHERE wishlist_id = ? AND property_id = ?
                ");
                $check_prop_stmt->bind_param("ii", $wishlist_id, $property_id);
                $check_prop_stmt->execute();
                $check_prop_result = $check_prop_stmt->get_result();
                $check_prop_stmt->close();

                if ($check_prop_result->num_rows === 0) {
                    // Add property
                    $add_stmt = $conn->prepare("
                        INSERT INTO wishlist_properties (wishlist_id, property_id, added_at)
                        VALUES (?, ?, NOW())
                    ");
                    $add_stmt->bind_param("ii", $wishlist_id, $property_id);
                    
                    if ($add_stmt->execute()) {
                        $synced_properties++;
                        error_log("Successfully added property $property_id to wishlist $wishlist_id");
                    } else {
                        error_log("Failed to add property: " . $add_stmt->error);
                    }
                    $add_stmt->close();
                } else {
                    error_log("Property $property_id already exists in wishlist $wishlist_id");
                }
            }
        } else {
            error_log("Properties array is empty or not an array: " . json_encode($properties));
        }

        // Rebuild and save final wishlist JSON with all properties
        $wishlistData = WishlistJsonManager::buildWishlistDataFromDB($conn, $wishlist_id);
        if ($wishlistData) {
            WishlistJsonManager::saveWishlistJson($wishlist_id, $wishlistData);
        }

        $synced_lists[] = [
            'id' => $wishlist_id,
            'list_name' => $list_name,
            'property_count' => count($properties)
        ];
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'message' => 'Sync completed successfully',
        'synced_lists' => count($synced_lists),
        'synced_properties' => $synced_properties,
        'lists' => $synced_lists
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error during sync: ' . $e->getMessage()
    ]);
}
?>
