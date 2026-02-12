<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../helpers/PropertyJsonManager.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

// Handle both FormData and JSON requests
$isRemote = false;
$remoteImageUrl = null;
$remoteImageUrls = [];
$remoteImageName = null;
$isBatch = false;

// Check if it's a JSON request (remote image) or FormData (local image)
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (strpos($contentType, 'application/json') !== false) {
    // Remote image request (single or batch)
    $input = json_decode(file_get_contents('php://input'), true);
    $hostId = $_SESSION['host_id'] ?? 0;
    $propertyId = intval($input['property_id'] ?? 0);
    $isRemote = $input['is_remote'] ?? false;
    $remoteImageUrl = $input['image_url'] ?? null;
    $remoteImageUrls = $input['image_urls'] ?? [];
    $remoteImageName = $input['image_name'] ?? null;
    
    // Determine if batch request
    $isBatch = !empty($remoteImageUrls) && is_array($remoteImageUrls);
    
    // If batch, handle differently
    if ($isBatch) {
        handleBatchRemoteImages($conn, $hostId, $propertyId, $remoteImageUrls);
        return;
    }
} else {
    // Local image request (FormData)
    $hostId = $_SESSION['host_id'] ?? 0;
    $propertyId = intval($_POST['property_id'] ?? 0);
}

if ($hostId <= 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: host_id required']);
}

if ($propertyId <= 0) {
    sendJSON(['success' => false, 'message' => 'Property ID is required']);
}

// Verify host exists
$stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'host'");
$stmt->bind_param('i', $hostId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: Invalid host']);
}
$stmt->close();

// Verify ownership
$stmt = $conn->prepare("SELECT host_id FROM properties WHERE id = ?");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendJSON(['success' => false, 'message' => 'Property not found']);
}

$prop = $result->fetch_assoc();
if ($prop['host_id'] !== $hostId) {
    sendJSON(['success' => false, 'message' => 'Unauthorized']);
}
$stmt->close();

// Handle local vs remote images differently
if ($isRemote && $remoteImageUrl) {
    // Remote image: download from URL and convert to file
    error_log("🌐 Processing remote image from: " . $remoteImageUrl);
    
    $imageData = @file_get_contents($remoteImageUrl, false, stream_context_create([
        'http' => [
            'timeout' => 10,
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
        ],
        'https' => [
            'timeout' => 10,
            'verify_peer' => false,
            'verify_peer_name' => false
        ]
    ]));
    
    if ($imageData === false) {
        sendJSON(['success' => false, 'message' => 'Failed to download image from remote URL']);
    }
    
    // Create a temporary file
    $tempFile = tempnam(sys_get_temp_dir(), 'img_');
    if ($tempFile === false) {
        sendJSON(['success' => false, 'message' => 'Failed to create temporary file']);
    }
    
    file_put_contents($tempFile, $imageData);
    
    // Get MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $tempFile);
    finfo_close($finfo);
    
    // Create $_FILES style array for validation
    $_FILES['image'] = [
        'name' => $remoteImageName ?: 'remote-image.jpg',
        'type' => $mimeType,
        'tmp_name' => $tempFile,
        'error' => 0,
        'size' => filesize($tempFile)
    ];
} else {
    // Local image
    if (!isset($_FILES['image'])) {
        sendJSON(['success' => false, 'message' => 'No image provided']);
    }
}

// Validate image
$validation = validateImageUpload($_FILES['image']);
if (!$validation['success']) {
    if ($isRemote && isset($tempFile)) {
        @unlink($tempFile);
    }
    sendJSON($validation);
}

// Save image
$saveResult = saveImage($_FILES['image'], $propertyId);
if (!$saveResult['success']) {
    if ($isRemote && isset($tempFile)) {
        @unlink($tempFile);
    }
    sendJSON($saveResult);
}

// Clean up temp file if it was created
if ($isRemote && isset($tempFile)) {
    @unlink($tempFile);
}

$isPrimary = isset($_POST['is_primary']) && $_POST['is_primary'] === '1' ? 1 : 0;
$altText = sanitizeInput($_POST['alt_text'] ?? '');

// Get max order
$stmt = $conn->prepare("SELECT MAX(image_order) as max_order FROM property_images WHERE property_id = ?");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$imageOrder = ($row['max_order'] ?? 0) + 1;
$stmt->close();

// Check image limits based on package
$stmt = $conn->prepare("SELECT u.current_package FROM users u JOIN properties p ON p.host_id = u.id WHERE p.id = ?");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$result = $stmt->get_result();
$userData = $result->fetch_assoc();
$package = $userData['current_package'] ?? 'basic';
$stmt->close();

// Get current image count
$stmt = $conn->prepare("SELECT COUNT(*) as count FROM property_images WHERE property_id = ?");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$result = $stmt->get_result();
$countResult = $result->fetch_assoc();
$imageCount = $countResult['count'];
$stmt->close();

// Check limits
if ($package === 'basic' && $imageCount >= 15) {
    sendJSON(['success' => false, 'message' => 'Basic package allows maximum 15 images. Upgrade to Premium for unlimited images.', 'code' => 'image_limit', 'limit' => 15, 'current' => $imageCount]);
}

// If primary, unset other primary images
if ($isPrimary) {
    $stmt = $conn->prepare("UPDATE property_images SET is_primary = 0 WHERE property_id = ?");
    $stmt->bind_param('i', $propertyId);
    $stmt->execute();
    $stmt->close();
}

$relativePath = $saveResult['filepath'];

// Insert image record
$stmt = $conn->prepare("INSERT INTO property_images (property_id, image_url, file_name, alt_text, is_primary, image_order) VALUES (?, ?, ?, ?, ?, ?)");
$stmt->bind_param('isssii', $propertyId, $relativePath, $saveResult['filename'], $altText, $isPrimary, $imageOrder);
$stmt->execute();
$imageId = $conn->insert_id;
$stmt->close();

// Update JSON images list
$stmt = $conn->prepare("SELECT id, image_url, file_name, alt_text, is_primary, image_order FROM property_images WHERE property_id = ? ORDER BY is_primary DESC, image_order ASC");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$images = [];
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $images[] = [
        'id' => intval($row['id']),
        'image_url' => $row['image_url'],
        'file_name' => $row['file_name'],
        'alt_text' => $row['alt_text'],
        'is_primary' => intval($row['is_primary']),
        'image_order' => intval($row['image_order'])
    ];
}
$stmt->close();
PropertyJsonManager::updatePropertyJson($propertyId, ['images' => $images]);

sendJSON(['success' => true, 'message' => 'Image uploaded successfully', 'image_id' => $imageId, 'image_url' => $saveResult['filepath']]);

// ========================
// BATCH REMOTE IMAGES HANDLER
// ========================

function handleBatchRemoteImages($conn, $hostId, $propertyId, $imageUrls) {
    // Verify auth
    if ($hostId <= 0) {
        sendJSON(['success' => false, 'message' => 'Unauthorized: host_id required']);
    }

    if ($propertyId <= 0) {
        sendJSON(['success' => false, 'message' => 'Property ID is required']);
    }

    // Verify host exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'host'");
    $stmt->bind_param('i', $hostId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 0) {
        sendJSON(['success' => false, 'message' => 'Unauthorized: Invalid host']);
    }
    $stmt->close();

    // Verify ownership
    $stmt = $conn->prepare("SELECT host_id FROM properties WHERE id = ?");
    $stmt->bind_param('i', $propertyId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        sendJSON(['success' => false, 'message' => 'Property not found']);
    }

    $prop = $result->fetch_assoc();
    if ($prop['host_id'] !== $hostId) {
        sendJSON(['success' => false, 'message' => 'Unauthorized']);
    }
    $stmt->close();

    // Process all images
    $uploadResults = [];
    $tempFiles = [];

    foreach ($imageUrls as $idx => $imageUrl) {
        try {
            error_log("🌐 Downloading remote image [$idx]: " . $imageUrl);
            
            // Download image
            $imageData = @file_get_contents($imageUrl, false, stream_context_create([
                'http' => [
                    'timeout' => 10,
                    'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
                ],
                'https' => [
                    'timeout' => 10,
                    'verify_peer' => false,
                    'verify_peer_name' => false
                ]
            ]));
            
            if ($imageData === false) {
                $uploadResults[] = [
                    'success' => false,
                    'url' => $imageUrl,
                    'message' => 'Failed to download image from URL'
                ];
                continue;
            }
            
            // Create temp file
            $tempFile = tempnam(sys_get_temp_dir(), 'img_');
            if ($tempFile === false) {
                $uploadResults[] = [
                    'success' => false,
                    'url' => $imageUrl,
                    'message' => 'Failed to create temporary file'
                ];
                continue;
            }
            
            file_put_contents($tempFile, $imageData);
            $tempFiles[] = $tempFile;
            
            // Get MIME type
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $tempFile);
            finfo_close($finfo);
            
            // Validate image
            if (getimagesize($tempFile) === false) {
                @unlink($tempFile);
                $uploadResults[] = [
                    'success' => false,
                    'url' => $imageUrl,
                    'message' => 'Downloaded file is not a valid image'
                ];
                continue;
            }
            
            // Create $_FILES style array
            $file = [
                'name' => 'remote_' . $idx . '_' . time() . '.jpg',
                'type' => $mimeType,
                'tmp_name' => $tempFile,
                'error' => 0,
                'size' => filesize($tempFile)
            ];
            
            // Validate
            $validation = validateImageUpload($file);
            if (!$validation['success']) {
                @unlink($tempFile);
                $uploadResults[] = [
                    'success' => false,
                    'url' => $imageUrl,
                    'message' => $validation['message']
                ];
                continue;
            }
            
            // Save image
            $saveResult = saveImage($file, $propertyId);
            if (!$saveResult['success']) {
                @unlink($tempFile);
                $uploadResults[] = [
                    'success' => false,
                    'url' => $imageUrl,
                    'message' => $saveResult['message']
                ];
                continue;
            }
            
            // Insert DB record
            $isPrimary = 0;
            $altText = '';
            
            // Get max order
            $stmt = $conn->prepare("SELECT MAX(image_order) as max_order FROM property_images WHERE property_id = ?");
            $stmt->bind_param('i', $propertyId);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $imageOrder = ($row['max_order'] ?? 0) + 1;
            $stmt->close();
            
            // Check limits
            $stmt = $conn->prepare("SELECT u.current_package FROM users u JOIN properties p ON p.host_id = u.id WHERE p.id = ?");
            $stmt->bind_param('i', $propertyId);
            $stmt->execute();
            $result = $stmt->get_result();
            $userData = $result->fetch_assoc();
            $package = $userData['current_package'] ?? 'basic';
            $stmt->close();
            
            // Count current images
            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM property_images WHERE property_id = ?");
            $stmt->bind_param('i', $propertyId);
            $stmt->execute();
            $result = $stmt->get_result();
            $countResult = $result->fetch_assoc();
            $imageCount = $countResult['count'];
            $stmt->close();
            
            if ($package === 'basic' && $imageCount >= 15) {
                @unlink($tempFile);
                $uploadResults[] = [
                    'success' => false,
                    'url' => $imageUrl,
                    'message' => 'Package limit reached (15 images max)'
                ];
                continue;
            }
            
            $relativePath = $saveResult['filepath'];
            
            // Insert image record
            $stmt = $conn->prepare("INSERT INTO property_images (property_id, image_url, file_name, alt_text, is_primary, image_order) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('isssii', $propertyId, $relativePath, $saveResult['filename'], $altText, $isPrimary, $imageOrder);
            $stmt->execute();
            $imageId = $conn->insert_id;
            $stmt->close();
            
            error_log("✅ Remote image saved: " . $saveResult['filename']);
            
            $uploadResults[] = [
                'success' => true,
                'url' => $imageUrl,
                'image_id' => $imageId,
                'image_url' => $relativePath
            ];
            
        } catch (Exception $e) {
            error_log("❌ Error processing remote image: " . $e->getMessage());
            $uploadResults[] = [
                'success' => false,
                'url' => $imageUrl,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }

    // Cleanup temp files
    foreach ($tempFiles as $tempFile) {
        @unlink($tempFile);
    }

    // Update JSON images list if any succeeded
    $successCount = count(array_filter($uploadResults, fn($r) => $r['success']));
    if ($successCount > 0) {
        $stmt = $conn->prepare("SELECT id, image_url, file_name, alt_text, is_primary, image_order FROM property_images WHERE property_id = ? ORDER BY is_primary DESC, image_order ASC");
        $stmt->bind_param('i', $propertyId);
        $stmt->execute();
        $images = [];
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $images[] = [
                'id' => intval($row['id']),
                'image_url' => $row['image_url'],
                'file_name' => $row['file_name'],
                'alt_text' => $row['alt_text'],
                'is_primary' => intval($row['is_primary']),
                'image_order' => intval($row['image_order'])
            ];
        }
        $stmt->close();
        PropertyJsonManager::updatePropertyJson($propertyId, ['images' => $images]);
    }

    sendJSON([
        'success' => $successCount > 0,
        'message' => "Processed " . count($uploadResults) . " images, " . $successCount . " succeeded",
        'results' => $uploadResults
    ]);
}
?>