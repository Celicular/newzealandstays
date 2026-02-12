<?php
// ========================
// CACHE MANAGEMENT API
// ========================
// Access via: /api/cache-control.php?action=stats|clear|warm

header('Content-Type: application/json');
require_once 'cache-manager.php';

$action = $_GET['action'] ?? 'stats';

switch ($action) {
    case 'stats':
        getStats();
        break;
    case 'clear':
        clearCache();
        break;
    case 'warm':
        warmCache();
        break;
    case 'invalidate':
        invalidateProperty();
        break;
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Unknown action']);
}

function getStats() {
    $stats = CacheManager::getStats();
    echo json_encode([
        'status' => 'success',
        'cache_stats' => $stats,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

function clearCache() {
    if (!isset($_GET['confirm']) || $_GET['confirm'] !== 'yes') {
        http_response_code(400);
        echo json_encode(['error' => 'Add ?confirm=yes to clear cache']);
        return;
    }
    
    CacheManager::clearAll();
    echo json_encode([
        'status' => 'success',
        'message' => 'All cache cleared',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}

function invalidateProperty() {
    $propertyId = intval($_GET['property_id'] ?? 0);
    if ($propertyId <= 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Property ID required']);
        return;
    }
    
    CacheManager::invalidateProperty($propertyId);
    echo json_encode([
        'status' => 'success',
        'message' => 'Property cache invalidated',
        'property_id' => $propertyId
    ]);
}

function warmCache() {
    // Pre-populate cache with featured properties and first page
    require_once 'config.php';
    
    // Get database connection (lazy - only when needed)
    $conn = getDBConnection();
    if (!$conn) {
        return false;
    }
    
    // Get featured properties (first 12)
    $result = $conn->query("
        SELECT 
            p.id, p.title, p.description, p.house_rules, p.property_type, p.status,
            pd.bedrooms, pd.bathrooms, pd.guests_max, pd.location_city, pd.location_address,
            pp.base_price, pp.currency,
            u.full_name as host_name
        FROM properties p
        LEFT JOIN property_details pd ON p.id = pd.property_id
        LEFT JOIN property_pricing pp ON p.id = pp.property_id
        LEFT JOIN users u ON p.host_id = u.id
        WHERE p.status = 'approved'
        ORDER BY p.created_at DESC
        LIMIT 12
    ");
    
    $featured = [];
    $propertyIds = [];
    
    while ($row = $result->fetch_assoc()) {
        $featured[] = $row;
        $propertyIds[] = $row['id'];
    }
    
    // Cache featured properties
    CacheManager::setFeaturedProperties($featured, 1800);
    
    // Cache images for featured properties
    if (!empty($propertyIds)) {
        $ids_str = implode(',', $propertyIds);
        $imgResult = $conn->query("
            SELECT property_id, id, image_url, file_name, is_primary 
            FROM property_images 
            WHERE property_id IN ($ids_str) 
            LIMIT 100
        ");
        
        $images_by_property = [];
        while ($row = $imgResult->fetch_assoc()) {
            $pid = $row['property_id'];
            if (!isset($images_by_property[$pid])) {
                $images_by_property[$pid] = [];
            }
            if (count($images_by_property[$pid]) < 4) {
                $images_by_property[$pid][] = $row;
            }
        }
        
        // Add images to featured cache
        foreach ($featured as &$prop) {
            $prop['images'] = $images_by_property[$prop['id']] ?? [];
        }
        
        CacheManager::setFeaturedProperties($featured, 1800);
    }
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Cache warmed successfully',
        'featured_properties_cached' => count($featured),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>
