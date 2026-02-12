<?php
require_once '../config.php';
require_once '../helpers/PropertyJsonManager.php';

// If this is a preflight request, stop here
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

// Get host_id from query parameters
$hostId = $_SESSION['host_id'] ?? 0;

if ($hostId <= 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: host_id required']);
}

$status = sanitizeInput($_GET['status'] ?? '');
$propertyIds = [];

// Try database first to get list of properties
try {
    // Get database connection (lazy - only when needed)
    $conn = getDBConnection();
    
    if ($conn) {
        // Verify host exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'host'");
        $stmt->bind_param('i', $hostId);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 0) {
            sendJSON(['success' => false, 'message' => 'Unauthorized: Invalid host']);
        }
        $stmt->close();

        $query = "SELECT id, title, description, property_type, status, is_disabled, created_at, updated_at FROM properties WHERE host_id = ? AND is_disabled = 0";
        $params = [$hostId];
        $types = 'i';

        if ($status) {
            $query .= " AND status = ?";
            $params[] = $status;
            $types .= 's';
        }

        $query .= " ORDER BY created_at DESC";

        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $propertyIds[] = $row['id'];
        }

        $stmt->close();
    }
} catch (Exception $e) {
    // Database is down, try to load from JSON cache
    $propertiesDir = __DIR__ . '/../../properties';
    if (is_dir($propertiesDir)) {
        $files = glob($propertiesDir . '/property_*.json');
        foreach ($files as $file) {
            $data = json_decode(file_get_contents($file), true);
            if ($data && isset($data['host_id']) && $data['host_id'] == $hostId) {
                if (!$status || $data['status'] === $status) {
                    $propertyIds[] = $data['id'];
                }
            }
        }
    }
}

// If we got properties from DB or JSON, proceed; otherwise fail
if (empty($propertyIds)) {
    sendJSON(['success' => false, 'message' => 'No properties found']);
}

// Try to load properties from JSON first, fallback to DB for each
$properties = [];
foreach ($propertyIds as $propId) {
    $jsonData = PropertyJsonManager::loadPropertyJson($propId);
    if ($jsonData) {
        // Flatten JSON for backward compatibility
        $prop = PropertyJsonManager::flattenPropertyJson($jsonData);
        $prop['_source'] = 'json';
        $properties[] = $prop;
    } else {
        // Try fallback to database fetch for this property
        try {
            $conn = getDBConnection();
            if ($conn) {
                $stmt = $conn->prepare("SELECT id, title, description, property_type, status, created_at, updated_at FROM properties WHERE id = ? AND host_id = ?");
                $stmt->bind_param('ii', $propId, $hostId);
                $stmt->execute();
                $propData = $stmt->get_result()->fetch_assoc();
                $stmt->close();
                if ($propData) {
                    $propData['_source'] = 'database';
                    $properties[] = $propData;
                }
            }
        } catch (Exception $e) {
            // DB failed, but we already got ID from JSON, so skip DB fetch
        }
    }
}

sendJSON(['success' => true, 'data' => $properties, 'source' => 'mixed']);
?>