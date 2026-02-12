<?php
// Get relevant/similar properties by area (or price range as fallback)

header('Content-Type: application/json');
include('../config.php');
require_once '../helpers/PropertyJsonManager.php';
include('../cache-manager.php');

try {
    $property_id = isset($_GET['property_id']) ? intval($_GET['property_id']) : 0;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 3;

    if (!$property_id) {
        throw new Exception('Property ID required');
    }

    // Check cache first - STRICT MODE
    $cacheFile = __DIR__ . '/../../cache/relevant_' . $property_id . '_' . $limit . '.json';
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

    // Try to load current property from JSON first
    $currentJson = PropertyJsonManager::loadPropertyJson($property_id);
    $location_city = null;
    $base_price = 0;
    
    if ($currentJson) {
        $location_city = $currentJson['location_city'] ?? null;
        $base_price = floatval($currentJson['base_price'] ?? 0);
    }
    
    $properties = [];
    
    // Try to find relevant properties from JSON files first (works even if DB is down)
    if (!empty($location_city) || $base_price > 0) {
        $propertiesDir = __DIR__ . '/../../properties';
        if (is_dir($propertiesDir)) {
            $files = glob($propertiesDir . '/property_*.json');
            foreach ($files as $file) {
                if (count($properties) >= $limit) break;
                
                $data = json_decode(file_get_contents($file), true);
                if ($data && $data['id'] != $property_id && $data['status'] === 'approved' && !($data['is_disabled'] ?? 0)) {
                    // Match by location or price range
                    $matches = false;
                    if (!empty($location_city) && $data['location_city'] === $location_city) {
                        $matches = true;
                    } elseif ($base_price > 0) {
                        $price = floatval($data['base_price'] ?? 0);
                        if ($price >= $base_price * 0.7 && $price <= $base_price * 1.3) {
                            $matches = true;
                        }
                    }
                    
                    if ($matches) {
                        $flattened = PropertyJsonManager::flattenPropertyJson($data);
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
                    }
                }
            }
        }
        
        // If we got properties from JSON, cache and return them
        if (!empty($properties)) {
            $properties = array_slice($properties, 0, $limit);
            $cacheDir = __DIR__ . '/../../cache';
            if (!is_dir($cacheDir)) mkdir($cacheDir, 0755, true);
            $cacheData = [
                'data' => $properties,
                'expires' => time() + 3600,
                'cached_at' => date('Y-m-d H:i:s'),
                'property_id' => $property_id,
                'limit' => $limit
            ];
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
    }
    
    // If JSON didn't give us enough, try database (lazy connection)
    $conn = getDBConnection();
    if (!$conn) {
        // No database available, return what we have from JSON
        if (!empty($properties)) {
            echo json_encode(['success' => true, 'data' => array_slice($properties, 0, $limit), 'source' => 'json']);
        } else {
            echo json_encode(['success' => false, 'message' => 'No relevant properties found']);
        }
        exit;
    }
    
    // Get current property details from database (if not already from JSON)
    if (empty($location_city) && $base_price === 0) {
        $result = $conn->query("
            SELECT pd.location_city, pp.base_price
            FROM property_details pd
            LEFT JOIN property_pricing pp ON pd.property_id = pp.property_id
            WHERE pd.property_id = $property_id
        ");
        
        if ($result && $result->num_rows > 0) {
            $current_property = $result->fetch_assoc();
            $location_city = $conn->real_escape_string($current_property['location_city']);
            $base_price = floatval($current_property['base_price']);
        }
    }
    
    // First, try to get properties from same city
    if (!empty($location_city)) {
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
            WHERE pd.location_city = '$location_city' AND p.id != $property_id AND p.status = 'approved' AND p.is_disabled = 0
            ORDER BY RAND()
            LIMIT $limit
        ");
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                if (count($properties) >= $limit) break;
                // Try to load from JSON first
                $jsonData = PropertyJsonManager::loadPropertyJson($row['id']);
                if ($jsonData) {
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
                    $properties[] = $row;
                }
            }
        }
    }

    // Fallback: Get properties with similar price range
    if (count($properties) < $limit && $base_price > 0) {
        $min_price = $base_price * 0.7;
        $max_price = $base_price * 1.3;
        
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
            WHERE pr.base_price BETWEEN $min_price AND $max_price AND p.id != $property_id AND p.status = 'approved' AND p.is_disabled = 0
            ORDER BY RAND()
            LIMIT $limit
        ");
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                if (count($properties) >= $limit) break;
                // Try to load from JSON first
                $jsonData = PropertyJsonManager::loadPropertyJson($row['id']);
                if ($jsonData && !($jsonData['is_disabled'] ?? 0)) {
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
                    $properties[] = $row;
                }
            }
        }
    }

    // Final fallback: Get any random approved properties
    if (count($properties) < $limit) {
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
            WHERE p.id != $property_id AND p.status = 'approved' AND p.is_disabled = 0
            ORDER BY RAND()
            LIMIT $limit
        ");
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                if (count($properties) >= $limit) break;
                // Try to load from JSON first
                $jsonData = PropertyJsonManager::loadPropertyJson($row['id']);
                if ($jsonData && !($jsonData['is_disabled'] ?? 0)) {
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
                    $properties[] = $row;
                }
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
        'property_id' => $property_id,
        'limit' => $limit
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
?>
