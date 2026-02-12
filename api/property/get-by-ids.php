<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../helpers/PropertyJsonManager.php';

// ===============================
// METHOD CHECK
// ===============================

if (!in_array($_SERVER['REQUEST_METHOD'], ['POST', 'GET'], true)) {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// ===============================
// INPUT (GET or POST)
// ===============================

$ids = [];

// GET → ?ids=1,2,3
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_GET['ids'])) {
    $ids = explode(',', $_GET['ids']);
}

// POST → { "ids": [1,2,3] }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $ids = $data['ids'] ?? $data['property_ids'] ?? [];
}

// ===============================
// VALIDATION
// ===============================

if (!is_array($ids) || empty($ids)) {
    sendJSON(['success' => false, 'message' => 'No property IDs provided']);
    exit;
}

// Sanitize IDs
$ids = array_values(array_filter(array_map('intval', $ids)));

if (empty($ids)) {
    sendJSON(['success' => false, 'message' => 'Invalid property IDs']);
    exit;
}

try {
    $properties = [];
    
    // Try to load from JSON first (works even if DB is down)
    foreach ($ids as $id) {
        $jsonData = PropertyJsonManager::loadPropertyJson($id);
        if ($jsonData) {
            $properties[] = PropertyJsonManager::flattenPropertyJson($jsonData);
        }
    }
    
    // If we got all from JSON, return immediately
    if (count($properties) === count($ids)) {
        sendJSON([
            'success' => true,
            'data' => $properties,
            'count' => count($properties),
            'source' => 'json'
        ]);
        exit;
    }
    
    // For missing properties, try database (lazy connection)
    $conn = getDBConnection();
    if (!$conn) {
        // No database available, return what we have from JSON
        if (!empty($properties)) {
            sendJSON([
                'success' => true,
                'data' => $properties,
                'count' => count($properties),
                'source' => 'json'
            ]);
        } else {
            sendJSON(['success' => false, 'message' => 'Properties not found']);
        }
        exit;
    }
    
    // Build query with IN clause (for missing ones)
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    
$query = "
    SELECT 
        p.id,
        p.title,
        p.description,
        p.property_type,
        p.status,

        -- DETAILS
        pd.bedrooms,
        pd.bathrooms,
        pd.guests_max,
        pd.location_city,
        pd.location_address,

        -- PRICING
        pp.base_price,

        -- RATINGS
        COALESCE(ROUND(AVG(pr.rating), 1), 0) AS rating,
        COUNT(DISTINCT pr.id) AS review_count,

        -- 1 IMAGE ONLY
        (
            SELECT pi.image_url
            FROM property_images pi
            WHERE pi.property_id = p.id
            ORDER BY pi.is_primary DESC, pi.image_order ASC
            LIMIT 1
        ) AS image

    FROM properties p

    LEFT JOIN property_details pd 
        ON pd.property_id = p.id

    LEFT JOIN property_pricing pp 
        ON pp.property_id = p.id

    LEFT JOIN property_reviews pr 
        ON pr.property_id = p.id 
        AND pr.status = 'approved'

    WHERE p.id IN ($placeholders)
      AND p.status = 'approved'
      AND p.is_disabled = 0

    GROUP BY p.id
";

    
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        // Database failed, return what we have from JSON
        if (!empty($properties)) {
            sendJSON([
                'success' => true,
                'data' => $properties,
                'count' => count($properties),
                'source' => 'json'
            ]);
            exit;
        }
        throw new Exception('Database error: ' . $conn->error);
    }
    
    $stmt->bind_param(str_repeat('i', count($ids)), ...$ids);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $jsonIds = array_map(fn($p) => $p['id'], $properties);
    
    while ($row = $result->fetch_assoc()) {
        // Skip if already loaded from JSON
        if (in_array($row['id'], $jsonIds)) {
            continue;
        }
        
        // Try to load from JSON first
        $jsonData = PropertyJsonManager::loadPropertyJson($row['id']);
        if ($jsonData) {
            $properties[] = PropertyJsonManager::flattenPropertyJson($jsonData);
        } else {
            // Fallback to fetched row and parse images
            $images = [];
            if ($row['images']) {
                $imageUrls = explode(',', $row['images']);
                foreach ($imageUrls as $url) {
                    $images[] = ['image_url' => $url];
                }
            }
            $row['images'] = $images;
            $properties[] = $row;
        }
    }
    
    sendJSON([
        'success' => true,
        'data' => $properties,
        'count' => count($properties),
        'source' => 'mixed'
    ]);
    
} catch (Exception $e) {
    sendJSON(['success' => false, 'message' => $e->getMessage()]);
}

?>
