<?php
header('Content-Type: application/json');
require_once 'config.php';
require_once 'cache-manager.php';

// Get database connection (lazy - only when needed)
$conn = getDBConnection();
if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$action = $_GET['action'] ?? 'status';

switch ($action) {
    case 'status':
        getCacheStatus();
        break;
    case 'warm':
        warmCache();
        break;
    case 'clear':
        if ($_GET['confirm'] !== 'yes') {
            sendJSON(['success' => false, 'message' => 'Confirmation required']);
            exit;
        }
        CacheManager::clearAll();
        sendJSON(['success' => true, 'message' => 'Cache cleared']);
        break;
    default:
        sendJSON(['success' => false, 'message' => 'Unknown action']);
}

function getCacheStatus() {
    // List all cache files with their status
    $cacheDir = __DIR__ . '/../cache';
    $files = glob($cacheDir . '/*.json');
    $now = time();
    
    $caches = [];
    foreach ($files as $file) {
        $data = json_decode(file_get_contents($file), true);
        $expired = ($data['expires'] ?? 0) < $now;
        $fileName = basename($file);
        
        $caches[] = [
            'file' => $fileName,
            'size_kb' => round(filesize($file) / 1024, 2),
            'cached_at' => $data['cached_at'] ?? 'unknown',
            'expires_at' => date('Y-m-d H:i:s', $data['expires'] ?? 0),
            'expired' => $expired,
            'ttl_remaining_seconds' => max(0, ($data['expires'] ?? 0) - $now)
        ];
    }
    
    sendJSON([
        'success' => true,
        'current_time' => date('Y-m-d H:i:s', $now),
        'cache_files' => $caches,
        'total_files' => count($files),
        'stats' => CacheManager::getStats()
    ]);
}

function warmCache() {
    // Pre-populate cache with featured properties
    try {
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
        ";

        $result = $conn->query($query);
        $properties = [];
        $propertyIds = [];

        while ($row = $result->fetch_assoc()) {
            $properties[$row['id']] = $row;
            $propertyIds[] = $row['id'];
        }

        if (!empty($propertyIds)) {
            $ids_str = implode(',', $propertyIds);

            // Batch fetch images
            $images_by_property = [];
            $imgResult = $conn->query("SELECT property_id, id, image_url, file_name, alt_text, is_primary, image_order FROM property_images WHERE property_id IN ($ids_str) ORDER BY property_id, is_primary DESC, image_order ASC");
            while ($row = $imgResult->fetch_assoc()) {
                $pid = $row['property_id'];
                if (!isset($images_by_property[$pid])) {
                    $images_by_property[$pid] = [];
                }
                if (count($images_by_property[$pid]) < 4) {
                    $images_by_property[$pid][] = $row;
                }
            }

            // Batch fetch reviews
            $reviews_by_property = [];
            $revResult = $conn->query("SELECT property_id, id, guest_id, guest_name, rating, comment, status, created_at FROM property_reviews WHERE property_id IN ($ids_str) AND status = 'approved' ORDER BY property_id, created_at DESC");
            while ($row = $revResult->fetch_assoc()) {
                $pid = $row['property_id'];
                if (!isset($reviews_by_property[$pid])) {
                    $reviews_by_property[$pid] = [];
                }
                $reviews_by_property[$pid][] = $row;
            }

            // Batch fetch amenities
            $amenities_by_property = [];
            $amenResult = $conn->query("SELECT pa.property_id, a.id as amenity_id, a.name, a.icon FROM property_amenities pa JOIN amenities a ON a.id = pa.amenity_id WHERE pa.property_id IN ($ids_str)");
            while ($row = $amenResult->fetch_assoc()) {
                $pid = $row['property_id'];
                if (!isset($amenities_by_property[$pid])) {
                    $amenities_by_property[$pid] = [];
                }
                if (count($amenities_by_property[$pid]) < 3) {
                    $amenities_by_property[$pid][] = $row;
                }
            }

            // Merge and cache individual properties
            $cached_count = 0;
            foreach ($propertyIds as $pid) {
                $properties[$pid]['images'] = $images_by_property[$pid] ?? [];
                $properties[$pid]['reviews'] = $reviews_by_property[$pid] ?? [];
                $properties[$pid]['amenities'] = $amenities_by_property[$pid] ?? [];
                $properties[$pid]['booked_dates'] = [];
                
                CacheManager::setProperty($pid, $properties[$pid], 3600);
                $cached_count++;
            }
            
            sendJSON([
                'success' => true,
                'message' => "Cached $cached_count properties",
                'properties_cached' => $cached_count
            ]);
        } else {
            sendJSON(['success' => false, 'message' => 'No approved properties found']);
        }
    } catch (Exception $e) {
        sendJSON(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>
