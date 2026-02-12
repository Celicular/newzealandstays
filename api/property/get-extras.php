<?php
// ========================
// GET PROPERTY EXTRAS
// ========================

header('Content-Type: application/json');

// Include database config
require_once '../config.php';
require_once '../cache-manager.php';

// Check if request is GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit;
}

try {
    $property_id = intval($_GET['property_id'] ?? 0);

    if (!$property_id) {
        echo json_encode([
            'success' => false,
            'message' => 'Property ID required'
        ]);
        exit;
    }

    // Check cache first - STRICT MODE
    $cacheFile = __DIR__ . '/../cache/extras_' . $property_id . '.json';
    if (file_exists($cacheFile)) {
        $cacheData = json_decode(file_get_contents($cacheFile), true);
        if ($cacheData && isset($cacheData['expires']) && $cacheData['expires'] > time()) {
            echo json_encode([
                'success' => true,
                'data' => $cacheData['data'],
                'cached' => true
            ]);
            exit;
        }
    }

    // Get database connection (lazy - only when needed)
    $conn = getDBConnection();
    if (!$conn) {
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed'
        ]);
        exit;
    }

    // Check if property exists
    $result = $conn->query("SELECT id FROM properties WHERE id = $property_id");

    if ($result->num_rows === 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Property not found'
        ]);
        exit;
    }

    // Get property extras
    $result = $conn->query("
        SELECT 
            id,
            property_id,
            video_url_1,
            video_url_2,
            video_file_name_1,
            video_file_name_2,
            seasonal_pricing_spring,
            seasonal_pricing_summer,
            seasonal_pricing_fall,
            seasonal_pricing_winter,
            near_beach,
            near_lake,
            near_mountain,
            custom_amenities
        FROM property_extras 
        WHERE property_id = $property_id
    ");

    if ($result->num_rows > 0) {
        $extras = $result->fetch_assoc();
    } else {
        $extras = null;
    }
    
    // Cache the result BEFORE returning - STRICT MODE
    $cacheDir = __DIR__ . '/../cache';
    if (!is_dir($cacheDir)) {
        mkdir($cacheDir, 0755, true);
    }
    
    $cacheData = [
        'data' => $extras,
        'expires' => time() + 3600, // 1 hour TTL
        'cached_at' => date('Y-m-d H:i:s')
    ];
    
    $fp = fopen($cacheFile, 'w');
    if ($fp) {
        flock($fp, LOCK_EX);
        fwrite($fp, json_encode($cacheData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        flock($fp, LOCK_UN);
        fclose($fp);
    }
    
    echo json_encode([
        'success' => true,
        'data' => $extras
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
?>
