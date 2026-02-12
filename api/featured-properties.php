<?php
header('Content-Type: application/json');
require_once 'config.php';
require_once 'helpers/PropertyJsonManager.php';
require_once 'cache-manager.php';

try {
    // Check cache first - STRICT MODE
    $cacheFile = __DIR__ . '/../cache/featured_properties.json';
    if (file_exists($cacheFile)) {
        $cacheData = json_decode(file_get_contents($cacheFile), true);
        if ($cacheData && isset($cacheData['expires']) && $cacheData['expires'] > time()) {
            sendJSON([
                'success' => true,
                'data' => $cacheData['data'],
                'total' => count($cacheData['data']),
                'cached' => true,
                'cache_timestamp' => $cacheData['cached_at'],
                'source' => 'cache'
            ]);
            exit;
        }
    }

    // Try to load from JSON files first (works even if DB is down)
    $propertiesDir = __DIR__ . '/properties';
    $jsonProperties = [];
    
    if (is_dir($propertiesDir)) {
        $files = glob($propertiesDir . '/property_*.json');
        foreach ($files as $file) {
            if (count($jsonProperties) >= 12) break;
            
            $data = json_decode(file_get_contents($file), true);
            if ($data && $data['status'] === 'approved') {
                $jsonProperties[] = PropertyJsonManager::flattenPropertyJson($data);
            }
        }
    }
    
    // If we have enough from JSON, return immediately (don't even try DB)
    if (count($jsonProperties) >= 12) {
        $output = array_slice($jsonProperties, 0, 12);
        $cacheDir = __DIR__ . '/../cache';
        if (!is_dir($cacheDir)) mkdir($cacheDir, 0755, true);
        $cacheFile = $cacheDir . '/featured_properties.json';
        $cacheData = [
            'data' => $output,
            'expires' => time() + 1800,
            'cached_at' => date('Y-m-d H:i:s'),
            'count' => count($output)
        ];
        $fp = fopen($cacheFile, 'w');
        if ($fp) {
            flock($fp, LOCK_EX);
            fwrite($fp, json_encode($cacheData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            flock($fp, LOCK_UN);
            fclose($fp);
        }
        sendJSON([
            'success' => true,
            'data' => $output,
            'total' => count($output),
            'source' => 'json'
        ]);
        exit;
    }

    // If not enough from JSON, try database (lazy connection)
    $conn = getDBConnection();
    if (!$conn) {
        // No database available, return what we have from JSON
        if (!empty($jsonProperties)) {
            $output = array_slice($jsonProperties, 0, 12);
            sendJSON([
                'success' => true,
                'data' => $output,
                'total' => count($output),
                'source' => 'json'
            ]);
        } else {
            sendJSON(['success' => false, 'message' => 'No properties available']);
        }
        exit;
    }
    
    // If not cached, fetch from database
    $query = "
        SELECT 
            p.id, p.title, p.description, p.house_rules, p.property_type, p.status, p.created_at, p.updated_at,
            p.host_id,
            pd.bedrooms, pd.bathrooms, pd.guests_max, pd.location_city, pd.location_address, pd.location_description,
            pd.location_latitude, pd.location_longitude, pd.check_in_time, pd.check_out_time,
            pp.base_price, pp.currency, pp.weekly_discount, pp.monthly_discount, pp.cancellation_policy,
            u.full_name as host_name, u.email as host_email, u.phone as host_phone
        FROM properties p
        LEFT JOIN property_details pd ON p.id = pd.property_id
        LEFT JOIN property_pricing pp ON p.id = pp.property_id
        LEFT JOIN users u ON p.host_id = u.id
        WHERE p.status = 'approved'
        ORDER BY p.created_at DESC
        LIMIT 12
    ";

    $result = $conn->query($query);
    if (!$result) {
        // Database failed, return JSON properties we found
        if (!empty($jsonProperties)) {
            $output = array_slice($jsonProperties, 0, 12);
            sendJSON([
                'success' => true,
                'data' => $output,
                'total' => count($output),
                'source' => 'json'
            ]);
            exit;
        }
        throw new Exception('Query failed: ' . $conn->error);
    }
    
    $properties = [];
    $propertyIds = [];

    while ($propertyData = $result->fetch_assoc()) {
        $properties[$propertyData['id']] = $propertyData;
        $propertyIds[] = $propertyData['id'];
    }

    if (empty($propertyIds)) {
        sendJSON([
            'success' => true,
            'data' => [],
            'total' => 0
        ]);
        exit;
    }

    // Fetch all images in one batch
    $ids_str = implode(',', $propertyIds);
    $imgQuery = "SELECT property_id, id, image_url, file_name, alt_text, is_primary, image_order 
                 FROM property_images 
                 WHERE property_id IN ($ids_str) 
                 ORDER BY property_id, is_primary DESC, image_order ASC 
                 LIMIT 100";
    $imgResult = $conn->query($imgQuery);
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

    // Fetch all reviews in one batch
    $revQuery = "SELECT property_id, id, guest_id, guest_name, rating, comment, status, created_at 
                 FROM property_reviews 
                 WHERE property_id IN ($ids_str) AND status = 'approved' 
                 ORDER BY property_id, created_at DESC";
    $revResult = $conn->query($revQuery);
    $reviews_by_property = [];
    while ($row = $revResult->fetch_assoc()) {
        $pid = $row['property_id'];
        if (!isset($reviews_by_property[$pid])) {
            $reviews_by_property[$pid] = [];
        }
        $reviews_by_property[$pid][] = $row;
    }

    // Fetch all amenities in one batch
    $amenQuery = "SELECT pa.property_id, a.id as amenity_id, a.name, a.icon 
                  FROM property_amenities pa 
                  JOIN amenities a ON a.id = pa.amenity_id 
                  WHERE pa.property_id IN ($ids_str) 
                  LIMIT 100";
    $amenResult = $conn->query($amenQuery);
    $amenities_by_property = [];
    while ($row = $amenResult->fetch_assoc()) {
        $pid = $row['property_id'];
        if (!isset($amenities_by_property[$pid])) {
            $amenities_by_property[$pid] = [];
        }
        if (count($amenities_by_property[$pid]) < 3) {
            $amenities_by_property[$pid][] = $row;
        }
    }

    // Merge data
    $output = [];
    foreach ($propertyIds as $pid) {
        // Try to load from JSON first
        $jsonData = PropertyJsonManager::loadPropertyJson($pid);
        if ($jsonData) {
            $output[] = PropertyJsonManager::flattenPropertyJson($jsonData);
        } else {
            $properties[$pid]['images'] = $images_by_property[$pid] ?? [];
            $properties[$pid]['reviews'] = $reviews_by_property[$pid] ?? [];
            $properties[$pid]['amenities'] = $amenities_by_property[$pid] ?? [];
            $output[] = $properties[$pid];
        }
    }

    // Cache the result BEFORE sending - STRICT MODE
    $cacheDir = __DIR__ . '/../cache';
    if (!is_dir($cacheDir)) {
        mkdir($cacheDir, 0755, true);
    }
    
    $cacheFile = $cacheDir . '/featured_properties.json';
    $cacheData = [
        'data' => $output,
        'expires' => time() + 1800, // 30 minutes TTL
        'cached_at' => date('Y-m-d H:i:s'),
        'count' => count($output)
    ];
    
    $fp = fopen($cacheFile, 'w');
    if ($fp) {
        flock($fp, LOCK_EX);
        fwrite($fp, json_encode($cacheData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        flock($fp, LOCK_UN);
        fclose($fp);
    }

    sendJSON([
        'success' => true,
        'data' => $output,
        'total' => count($output),
        'source' => 'mixed'
    ]);

} catch (Exception $e) {
    sendJSON(['success' => false, 'message' => $e->getMessage()]);
}
?>
