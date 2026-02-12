<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// ========================
// GET BOOKING DETAILS ENDPOINT
// ========================
// Returns detailed information for a specific booking

header('Content-Type: application/json');
require_once '../config.php';
require_once '../helpers/PropertyJsonManager.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJSON([
        'success' => false,
        'message' => 'Invalid request method'
    ]);
    exit();
}

// Check authentication
if (!isset($_SESSION['user_id'])) {
    sendJSON([
        'success' => false,
        'message' => 'Unauthorized. Please login.'
    ]);
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'] ?? 'guest';

// Get booking ID from query parameter
$booking_id = isset($_GET['id']) ? intval($_GET['id']) : null;

if (!$booking_id) {
    sendJSON([
        'success' => false,
        'message' => 'Booking ID is required'
    ]);
    exit();
}

// Try JSON cache first
$booking = null;
$bookingsDir = __DIR__ . '/../../bookings/';
$bookingFile = $bookingsDir . 'booking_' . $booking_id . '.json';

if (file_exists($bookingFile)) {
    $jsonData = json_decode(file_get_contents($bookingFile), true);
    if ($jsonData && isset($jsonData['id'])) {
        // Verify user permission on JSON data
        if ($user_role === 'guest' && $jsonData['guest_id'] == $user_id) {
            $booking = $jsonData;
        } elseif ($user_role === 'host' && $jsonData['host_id'] == $user_id) {
            $booking = $jsonData;
        } elseif ($user_role === 'admin') {
            $booking = $jsonData;
        }
        if ($booking) {
            error_log("Booking loaded from JSON cache: ID=" . $booking_id);
        }
    }
}

// If JSON cache not found or invalid, try database
if (!$booking) {
    error_log('Booking not found in JSON cache, checking database');
    
    $conn = getDBConnection();
    
    if ($conn) {
        try {
            // Build query based on user role
            if ($user_role === 'guest') {
                // Guests can only see their own bookings
                $query = "
                    SELECT 
                        b.id,
                        b.property_id,
                        p.title as property_name,
                        COALESCE(pd.location_address, '') as property_address,
                        b.check_in_date,
                        b.check_out_date,
                        b.total_guests,
                        b.total_price,
                        b.status,
                        b.created_at,
                        u.full_name as host_name,
                        u.email as host_email,
                        COALESCE(bd.adults_count, 0) as adults_count,
                        COALESCE(bd.children_count, 0) as children_count,
                        COALESCE(bd.infants_count, 0) as infants_count,
                        COALESCE(bd.pets_count, 0) as pets_count,
                        COALESCE(bd.male_guests, 0) as male_guests,
                        COALESCE(bd.female_guests, 0) as female_guests,
                        COALESCE(bd.special_requests, '') as special_requests,
                        COALESCE(bd.guest_notes, '') as notes,
                        COALESCE(bp.payment_method, '') as payment_method,
                        COALESCE(bp.payment_status, '') as payment_status,
                        COALESCE(bp.transaction_id, '') as transaction_id,
                        COALESCE(br.can_review, 0) as can_review
                    FROM bookings b
                    JOIN properties p ON b.property_id = p.id
                    LEFT JOIN property_details pd ON p.id = pd.property_id
                    JOIN users u ON b.host_id = u.id
                    LEFT JOIN booking_details bd ON b.id = bd.booking_id
                    LEFT JOIN booking_payment bp ON b.id = bp.booking_id
                    LEFT JOIN booking_reviews br ON b.id = br.booking_id
                    WHERE b.id = ? AND b.guest_id = ?
                ";
                
                $stmt = $conn->prepare($query);
                $stmt->bind_param("ii", $booking_id, $user_id);
                
            } else if ($user_role === 'host') {
                // Hosts can only see bookings for their properties
                $query = "
                    SELECT 
                        b.id,
                        b.property_id,
                        p.title as property_name,
                        COALESCE(pd.location_address, '') as property_address,
                        b.guest_id,
                        g.full_name as guest_name,
                        g.email as guest_email,
                        COALESCE(gd.phone, '') as guest_phone,
                        COALESCE(gd.address, '') as guest_address,
                        COALESCE(gd.city, '') as guest_city,
                        b.check_in_date,
                        b.check_out_date,
                        b.total_guests,
                        b.total_price,
                        b.status,
                        b.created_at,
                        COALESCE(bd.adults_count, 0) as adults_count,
                        COALESCE(bd.children_count, 0) as children_count,
                        COALESCE(bd.infants_count, 0) as infants_count,
                        COALESCE(bd.pets_count, 0) as pets_count,
                        COALESCE(bd.male_guests, 0) as male_guests,
                        COALESCE(bd.female_guests, 0) as female_guests,
                        COALESCE(bd.special_requests, '') as special_requests,
                        COALESCE(bd.guest_notes, '') as notes,
                        COALESCE(bp.payment_method, '') as payment_method,
                        COALESCE(bp.payment_status, '') as payment_status,
                        COALESCE(bp.transaction_id, '') as transaction_id
                    FROM bookings b
                    JOIN properties p ON b.property_id = p.id
                    LEFT JOIN property_details pd ON p.id = pd.property_id
                    JOIN users g ON b.guest_id = g.id
                    LEFT JOIN guest_details gd ON g.id = gd.user_id
                    LEFT JOIN booking_details bd ON b.id = bd.booking_id
                    LEFT JOIN booking_payment bp ON b.id = bp.booking_id
                    WHERE b.id = ? AND b.host_id = ?
                ";
                
                $stmt = $conn->prepare($query);
                $stmt->bind_param("ii", $booking_id, $user_id);
                
            } else if ($user_role === 'admin') {
                // Admins can see all bookings
                $query = "
                    SELECT 
                        b.id,
                        b.property_id,
                        p.title as property_name,
                        COALESCE(pd.location_address, '') as property_address,
                        b.guest_id,
                        g.full_name as guest_name,
                        g.email as guest_email,
                        COALESCE(gd.phone, '') as guest_phone,
                        COALESCE(gd.address, '') as guest_address,
                        COALESCE(gd.city, '') as guest_city,
                        b.host_id,
                        h.full_name as host_name,
                        h.email as host_email,
                        b.check_in_date,
                        b.check_out_date,
                        b.total_guests,
                        b.total_price,
                        b.status,
                        b.created_at,
                        COALESCE(bd.adults_count, 0) as adults_count,
                        COALESCE(bd.children_count, 0) as children_count,
                        COALESCE(bd.infants_count, 0) as infants_count,
                        COALESCE(bd.pets_count, 0) as pets_count,
                        COALESCE(bd.male_guests, 0) as male_guests,
                        COALESCE(bd.female_guests, 0) as female_guests,
                        COALESCE(bd.special_requests, '') as special_requests,
                        COALESCE(bd.guest_notes, '') as notes,
                        COALESCE(bp.payment_method, '') as payment_method,
                        COALESCE(bp.payment_status, '') as payment_status,
                        COALESCE(bp.transaction_id, '') as transaction_id
                    FROM bookings b
                    JOIN properties p ON b.property_id = p.id
                    LEFT JOIN property_details pd ON p.id = pd.property_id
                    JOIN users g ON b.guest_id = g.id
                    JOIN users h ON b.host_id = h.id
                    LEFT JOIN guest_details gd ON g.id = gd.user_id
                    LEFT JOIN booking_details bd ON b.id = bd.booking_id
                    LEFT JOIN booking_payment bp ON b.id = bp.booking_id
                    WHERE b.id = ?
                ";
                
                $stmt = $conn->prepare($query);
                $stmt->bind_param("i", $booking_id);
                
            }
            
            if ($stmt) {
                $stmt->execute();
                $result = $stmt->get_result();
                $booking = $result->fetch_assoc();
                $stmt->close();
                if ($booking) {
                    error_log("Booking loaded from database: ID=" . $booking_id);
                }
            }
        } catch (Exception $e) {
            error_log('Database query error in bookings detail: ' . $e->getMessage());
        }
        
        if ($conn) {
            $conn->close();
        }
    }
}

if (!$booking) {
    error_log("Booking not found: ID=" . $booking_id . ", Role=" . $user_role . ", UserID=" . $user_id);
    sendJSON([
        'success' => false,
        'message' => 'Booking not found or you do not have permission to view it'
    ]);
    exit();
}

// Log successful fetch
error_log("Booking fetched successfully: ID=" . $booking_id);

// Try to enrich with property JSON data
if (isset($booking['property_id'])) {
    $propertyJson = PropertyJsonManager::loadPropertyJson($booking['property_id']);
    if ($propertyJson) {
        // Flatten JSON to match database format
        $booking['property_data'] = PropertyJsonManager::flattenPropertyJson($propertyJson);
    }
}

// Check if user can review
// Guest can review if: booking is confirmed AND database can_review flag is 1 (hasn't reviewed yet) AND checkout date has passed
if ($user_role === 'guest' && isset($booking['status']) && $booking['status'] === 'confirmed' && isset($booking['can_review']) && $booking['can_review'] == 1 && isset($booking['check_out_date']) && strtotime($booking['check_out_date']) < time()) {
    $booking['can_review'] = true;
} else {
    $booking['can_review'] = false;
}

sendJSON([
    'success' => true,
    'data' => $booking
]);
?>
