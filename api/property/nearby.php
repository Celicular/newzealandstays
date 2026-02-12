<?php
/**
 * Nearby Properties API (Safe, Optimized, Cached)
 * Requirements:
 *  - lat   (required)
 *  - long  (required)
 * Optional:
 *  - radius (default: 15 KM)
 *  - limit  (default: 6)
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../helpers/PropertyJsonManager.php';
require_once __DIR__ . '/../cache-manager.php';

/**
 * Calculate distance between two coordinates using Haversine formula
 */
function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371; // Radius of the earth in km
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon / 2) * sin($dLon / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    $distance = $earthRadius * $c;
    return round($distance, 2);
}

try {
    // Input validation
    if (!isset($_GET['lat']) || !isset($_GET['long'])) {
        throw new Exception("Latitude and longitude are required");
    }

    $lat = floatval($_GET['lat']);
    $long = floatval($_GET['long']);
    $radius = isset($_GET['radius']) ? intval($_GET['radius']) : 15;
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 6;

    // Try to get from cache first
    $cached = CacheManager::getNearbyProperties($lat, $long, $limit);
    if ($cached) {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'count' => count($cached),
            'data' => $cached,
            'cached' => true
        ]);
        exit;
    }

    // Try to load from JSON files first (works even if DB is down)
    $propertiesDir = __DIR__ . '/../../properties';
    $jsonProperties = [];
    
    if (is_dir($propertiesDir)) {
        $files = glob($propertiesDir . '/property_*.json');
        foreach ($files as $file) {
            $data = json_decode(file_get_contents($file), true);
            if ($data && $data['status'] === 'approved' && empty($data['is_disabled'])) {
                $lat_diff = abs($data['location_latitude'] - $lat);
                $long_diff = abs($data['location_longitude'] - $long);
                // Simple distance check (enough for most nearby search)
                if ($lat_diff < 1 && $long_diff < 1) {
                    $property = PropertyJsonManager::flattenPropertyJson($data);
                    // Calculate and add distance
                    $property['distance'] = calculateDistance(
                        $lat, 
                        $long, 
                        $data['location_latitude'], 
                        $data['location_longitude']
                    );
                    $jsonProperties[] = $property;
                }
            }
        }
        
        if (!empty($jsonProperties)) {
            // Sort by distance
            usort($jsonProperties, function($a, $b) {
                return $a['distance'] <=> $b['distance'];
            });
            
            $output = array_slice($jsonProperties, 0, $limit);
            
            // Cache the result
            CacheManager::setNearbyProperties($lat, $long, $limit, $output, 1800); // Cache for 30 minutes
            
            http_response_code(200);
            echo json_encode([
                'success' => true,
                'count' => count($output),
                'data' => $output,
                'source' => 'json'
            ]);
            exit;
        }
    }

    // JSON didn't give us enough, try database (lazy connection)
    $conn = getDBConnection();
    if (!$conn) {
        // No database available, return what we have from JSON
        if (!empty($jsonProperties)) {
            // Sort by distance if we have JSON properties
            usort($jsonProperties, function($a, $b) {
                return $a['distance'] <=> $b['distance'];
            });
            
            $output = array_slice($jsonProperties, 0, $limit);
            http_response_code(200);
            echo json_encode([
                'success' => true,
                'count' => count($output),
                'data' => $output,
                'source' => 'json'
            ]);
        } else {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'No nearby properties found'
            ]);
        }
        exit;
    }

    // Prepared SQL Query (safe)
    $sql = "
    SELECT 
        p.id,
        p.title,
        p.description,

        pd.property_type,
        pd.bedrooms,
        pd.bathrooms,
        pd.guests_max,

        pd.location_city,
        pd.location_address,
        pd.location_latitude,
        pd.location_longitude,

        pp.base_price,
        pp.currency,

        (6371 * ACOS(
            COS(RADIANS(?)) * COS(RADIANS(pd.location_latitude)) *
            COS(RADIANS(pd.location_longitude) - RADIANS(?)) +
            SIN(RADIANS(?)) * SIN(RADIANS(pd.location_latitude))
        )) AS distance,

        JSON_ARRAYAGG(
            JSON_OBJECT(
                'image_url', pi.image_url,
                'is_primary', pi.is_primary
            )
        ) AS images,

        JSON_ARRAYAGG(
        CASE WHEN pr.id IS NOT NULL THEN
            JSON_OBJECT(
                'rating', pr.rating,
                'comment', pr.comment,
                'guest_name', pr.guest_name,
                'created_at', pr.created_at
            )
        END
        ) AS reviews,

        JSON_ARRAYAGG(
            CASE WHEN pa.id IS NOT NULL THEN
                JSON_OBJECT(
                    'name', pa.name
                )
            END
        ) AS amenities,

        AVG(pr.rating) AS avg_rating,
        COUNT(DISTINCT pr.id) AS review_count

    FROM properties p
    LEFT JOIN property_details pd ON p.id = pd.property_id
    LEFT JOIN property_pricing pp ON p.id = pp.property_id
    LEFT JOIN property_images pi ON p.id = pi.property_id
    LEFT JOIN property_reviews pr ON p.id = pr.property_id
    LEFT JOIN property_amenities pam ON p.id = pam.property_id
    LEFT JOIN amenities pa ON pam.amenity_id = pa.id

    WHERE pd.location_latitude IS NOT NULL
      AND pd.location_longitude IS NOT NULL
      AND (p.is_disabled = 0 OR p.is_disabled IS NULL)

    GROUP BY p.id
    ORDER BY distance ASC
    LIMIT ?
";


    $stmt = $conn->prepare($sql);
    $stmt->bind_param("dddi", $lat, $long, $lat, $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    $properties = [];

    while ($row = $result->fetch_assoc()) {
        // Try to load from JSON first
        $jsonData = PropertyJsonManager::loadPropertyJson($row['id']);
        if ($jsonData) {
            $property = PropertyJsonManager::flattenPropertyJson($jsonData);
            // Add distance from database query
            $property['distance'] = round($row['distance'], 2);
            $properties[] = $property;
        } else {
            // Clean null JSON arrays
            $row['images'] = json_decode($row['images'], true) ?? [];
            $row['reviews'] = array_values(array_filter(json_decode($row['reviews'], true) ?? []));
            $row['amenities'] = array_values(array_filter(json_decode($row['amenities'], true) ?? []));

            $row['distance'] = round($row['distance'], 2);

            $properties[] = $row;
        }
    }

    // Cache the result
    CacheManager::setNearbyProperties($lat, $long, $limit, $properties, 1800); // Cache for 30 minutes

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'count' => count($properties),
        'data' => $properties,
        'source' => 'mixed'
    ]);

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
