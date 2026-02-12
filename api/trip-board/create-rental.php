<?php
// POST /api/trip-board/create-rental.php?trip_id={trip_id}
// Create a new rental/hotel booking for a trip
// Takes property_id (from viewlisting.html?id=X) and booking dates

require_once '../config.php';
require_once '../helpers/TripBoardJsonManager.php';
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$trip_id = $_GET['trip_id'] ?? null;
if (!$trip_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Trip ID required']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$property_id = $data['property_id'] ?? null;
$check_in_date = $data['check_in_date'] ?? null;
$check_out_date = $data['check_out_date'] ?? null;
$total_price = $data['total_price'] ?? null;

if (!$property_id || !$check_in_date || !$check_out_date) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Property ID, check-in, and check-out dates required', 'received' => ['property_id' => $property_id, 'check_in_date' => $check_in_date, 'check_out_date' => $check_out_date]]);
    exit;
}

try {
    // Verify trip access
    $tripStmt = $conn->prepare("SELECT id FROM trips WHERE id = ?");
    $tripStmt->bind_param("i", $trip_id);
    $tripStmt->execute();
    $tripResult = $tripStmt->get_result();
    
    if ($tripResult->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Trip not found']);
        exit;
    }
    
    // Get property data from properties table (via viewlisting?id=X format)
    $propStmt = $conn->prepare("
        SELECT p.id, p.title as property_title, pp.currency, pd.location_address
        FROM properties p
        LEFT JOIN property_details pd ON p.id = pd.property_id
        LEFT JOIN property_pricing pp ON p.id = pp.property_id
        WHERE p.id = ? AND p.status = 'approved'
    ");
    $propStmt->bind_param("i", $property_id);
    $propStmt->execute();
    $propResult = $propStmt->get_result();
    
    if ($propResult->num_rows === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Property not found']);
        exit;
    }
    
    $property = $propResult->fetch_assoc();
    $location_address = $property['location_address'] ?? '';
    $currency = $property['currency'] ?? 'USD';
    $property_title = $property['property_title'];
    
    // Create rental record
    $stmt = $conn->prepare("
        INSERT INTO trip_rentals 
        (trip_id, property_id, property_title, location_address, check_in_date, check_out_date, total_price, currency, created_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    if (!$stmt) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        exit;
    }
    
    $created_by = $_SESSION['user_id'];
    $price = !empty($total_price) ? floatval($total_price) : null;
    $price_str = $price !== null ? strval($price) : null;
    
    $stmt->bind_param("iissssssi", 
        $trip_id, 
        $property_id, 
        $property_title,
        $location_address,
        $check_in_date,
        $check_out_date,
        $price_str,
        $currency,
        $created_by
    );
    
    if (!$stmt->execute()) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $stmt->error]);
        exit;
    }
    
    $rental_id = $conn->insert_id;
    $stmt->close();
    $tripStmt->close();
    $propStmt->close();
    
    // Update JSON cache
    $tripData = TripBoardJsonManager::buildTripDataFromDB($conn, $trip_id);
    if ($tripData) {
        TripBoardJsonManager::saveTripJson($trip_id, $tripData);
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'id' => $rental_id,
            'trip_id' => $trip_id,
            'property_id' => $property_id,
            'property_title' => $property_title,
            'check_in_date' => $check_in_date,
            'check_out_date' => $check_out_date,
            'location_address' => $location_address,
            'total_price' => $price,
            'currency' => $currency
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
