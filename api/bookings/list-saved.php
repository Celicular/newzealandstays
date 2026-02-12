<?php
/**
 * List Saved Properties API
 * Returns all saved properties for logged-in user
 */

header('Content-Type: application/json');
require_once '../config.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

try {
    $user_id = $_SESSION['user_id'];

    $sql = "
    SELECT 
        p.id,
        p.title,
        p.description,
        pd.property_type,
        pd.bedrooms,
        pd.bathrooms,
        pd.guests_max,
        CONCAT(pd.location_address, ', ', pd.location_city) AS location,
        pp.base_price AS price_per_night,
        pp.currency,
        JSON_ARRAYAGG(
            JSON_OBJECT(
                'image_url', pi.image_url,
                'is_primary', pi.is_primary
            )
        ) AS images,
        AVG(pr.rating) AS rating,
        COUNT(DISTINCT pr.id) AS review_count,
        sp.saved_at
    FROM saved_properties sp
    LEFT JOIN properties p ON sp.property_id = p.id
    LEFT JOIN property_details pd ON p.id = pd.property_id
    LEFT JOIN property_pricing pp ON p.id = pp.property_id
    LEFT JOIN property_images pi ON p.id = pi.property_id
    LEFT JOIN property_reviews pr ON p.id = pr.property_id
    WHERE sp.user_id = ?
    GROUP BY p.id, sp.saved_at
    ORDER BY sp.saved_at DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $properties = [];
    while ($row = $result->fetch_assoc()) {
        $row['images'] = json_decode($row['images'], true) ?? [];
        $properties[] = $row;
    }

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'count' => count($properties),
        'data' => $properties
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
