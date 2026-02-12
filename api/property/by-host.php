<?php
// Get properties by host

header('Content-Type: application/json');
include('../config.php');
require_once '../helpers/PropertyJsonManager.php';

try {
    $host_id = isset($_GET['host_id']) ? intval($_GET['host_id']) : 0;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 2;
    $exclude_property = isset($_GET['exclude_property_id']) ? intval($_GET['exclude_property_id']) : 0;

    if (!$host_id) {
        throw new Exception('Host ID required');
    }

    // Check cache first - STRICT MODE
    $cacheKey = 'host_' . $host_id . '_limit_' . $limit;
    if ($exclude_property) {
        $cacheKey .= '_excl_' . $exclude_property;
    }
    $cacheFile = __DIR__ . '/../../cache/' . $cacheKey . '.json';
    
    if (file_exists($cacheFile)) {
        $cacheData = json_decode(file_get_contents($cacheFile), true);
        if ($cacheData && isset($cacheData['expires']) && $cacheData['expires'] > time()) {
            echo json_encode([
                'success' => true,
                'data' => $cacheData['data'],
                'cached' => true,
                'source' => 'cache'
            ]);
            exit;
        }
    }

    // Try to load from JSON files first (works even if DB is down)
    $propertiesDir = __DIR__ . '/../../properties';
    $jsonProperties = [];
    
    if (is_dir($propertiesDir)) {
        $files = glob($propertiesDir . '/property_*.json');
        foreach ($files as $file) {
            if (count($jsonProperties) >= $limit) break;
            
            $data = json_decode(file_get_contents($file), true);
            if ($data && $data['host_id'] == $host_id && $data['status'] === 'approved') {
                if ($exclude_property && $data['id'] == $exclude_property) {
                    continue;
                }
                $flattened = PropertyJsonManager::flattenPropertyJson($data);
                $jsonProperties[] = [
                    'id' => $flattened['id'],
                    'title' => $flattened['title'],
                    'location_address' => $flattened['location_address'] ?? '',
                    'location_city' => $flattened['location_city'] ?? '',
                    'guests_max' => $flattened['guests_max'] ?? 0,
                    'bedrooms' => $flattened['bedrooms'] ?? 0,
                    'bathrooms' => $flattened['bathrooms'] ?? 0,
                    'base_price' => $flattened['base_price'] ?? 0,
                    'image' => !empty($flattened['images']) ? $flattened['images'][0]['image_url'] : null,
                    'avg_rating' => isset($flattened['stats']['avg_rating']) ? $flattened['stats']['avg_rating'] : 0
                ];
            }
        }
    }
    
    // If we found enough from JSON, return immediately (don't even try DB)
    if (count($jsonProperties) >= $limit) {
        $properties = array_slice($jsonProperties, 0, $limit);
        $cacheData = [
            'data' => $properties,
            'expires' => time() + 3600,
            'cached_at' => date('Y-m-d H:i:s'),
            'host_id' => $host_id,
            'limit' => $limit,
            'exclude_property' => $exclude_property
        ];
        $cacheDir = __DIR__ . '/../../cache';
        if (!is_dir($cacheDir)) mkdir($cacheDir, 0755, true);
        $fp = fopen($cacheFile, 'w');
        if ($fp) {
            flock($fp, LOCK_EX);
            fwrite($fp, json_encode($cacheData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            flock($fp, LOCK_UN);
            fclose($fp);
        }
        echo json_encode(['success' => true, 'data' => $properties, 'source' => 'json']);
        exit;
    }

    // JSON wasn't enough, try database (lazy connection)
    $conn = getDBConnection();
    if (!$conn) {
        // No database available, return what we have from JSON
        $properties = array_slice($jsonProperties, 0, $limit);
        echo json_encode(['success' => true, 'data' => $properties, 'source' => 'json']);
        exit;
    }

    // Build query with lazy connection
    if ($exclude_property) {
        $result = $conn->query("
            SELECT 
                p.id, p.title,
                pd.location_address, pd.location_city, pd.guests_max, pd.bedrooms, pd.bathrooms,
                pr.base_price,
                (SELECT image_url FROM property_images WHERE property_id = p.id LIMIT 1) AS image,
                (SELECT COALESCE(AVG(rating), 0) FROM property_reviews WHERE property_id = p.id) AS avg_rating
            FROM properties p
            LEFT JOIN property_details pd ON p.id = pd.property_id
            LEFT JOIN property_pricing pr ON p.id = pr.property_id
            WHERE p.host_id = $host_id AND p.status = 'approved' AND p.id != $exclude_property
            ORDER BY p.id DESC
            LIMIT $limit
        ");
    } else {
        $result = $conn->query("
            SELECT 
                p.id, p.title,
                pd.location_address, pd.location_city, pd.guests_max, pd.bedrooms, pd.bathrooms,
                pr.base_price,
                (SELECT image_url FROM property_images WHERE property_id = p.id LIMIT 1) AS image,
                (SELECT COALESCE(AVG(rating), 0) FROM property_reviews WHERE property_id = p.id) AS avg_rating
            FROM properties p
            LEFT JOIN property_details pd ON p.id = pd.property_id
            LEFT JOIN property_pricing pr ON p.id = pr.property_id
            WHERE p.host_id = $host_id AND p.status = 'approved'
            ORDER BY p.id DESC
            LIMIT $limit
        ");
    }
    
    $properties = [];
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // Try to load from JSON first
            $jsonData = PropertyJsonManager::loadPropertyJson($row['id']);
            if ($jsonData) {
                // Flatten JSON and extract fields for this response format
                $flattened = PropertyJsonManager::flattenPropertyJson($jsonData);
                $properties[] = [
                    'id' => $flattened['id'],
                    'title' => $flattened['title'],
                    'location_address' => $flattened['location_address'] ?? '',
                    'location_city' => $flattened['location_city'] ?? '',
                    'guests_max' => $flattened['guests_max'] ?? 0,
                    'bedrooms' => $flattened['bedrooms'] ?? 0,
                    'bathrooms' => $flattened['bathrooms'] ?? 0,
                    'base_price' => $flattened['base_price'] ?? 0,
                    'image' => !empty($flattened['images']) ? $flattened['images'][0]['image_url'] : null,
                    'avg_rating' => isset($flattened['stats']['avg_rating']) ? $flattened['stats']['avg_rating'] : 0
                ];
            } else {
                // Fallback to fetched row
                $properties[] = $row;
            }
        }
    }
    
    // Cache the result BEFORE returning - STRICT MODE
    $cacheDir = __DIR__ . '/../../cache';
    if (!is_dir($cacheDir)) {
        mkdir($cacheDir, 0755, true);
    }
    
    $cacheData = [
        'data' => $properties,
        'expires' => time() + 3600, // 1 hour TTL
        'cached_at' => date('Y-m-d H:i:s'),
        'host_id' => $host_id,
        'limit' => $limit,
        'exclude_property' => $exclude_property
    ];
    
    $fp = fopen($cacheFile, 'w');
    if ($fp) {
        flock($fp, LOCK_EX);
        fwrite($fp, json_encode($cacheData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        flock($fp, LOCK_UN);
        fclose($fp);
    }
    
    echo json_encode(['success' => true, 'data' => $properties, 'source' => 'mixed']);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
