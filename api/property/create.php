<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');
require_once '../config.php';
require_once '../helpers/PropertyJsonManager.php';
require_once '../helpers/EmailSender.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);

// Authenticate - check if hostId is provided in data
$hostId = $_SESSION['host_id'] ?? 0;
if (!$hostId) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: host_id required']);
}

// Verify host exists and get current package
$stmt = $conn->prepare("SELECT u.id, u.current_package, hp.is_paid FROM users u LEFT JOIN host_packages hp ON u.id = hp.host_id WHERE u.id = ? AND u.role = 'host'");
$stmt->bind_param('i', $hostId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: Invalid host']);
}
$hostData = $result->fetch_assoc();
$currentPackage = $hostData['current_package'];
$isPaid = $hostData['is_paid'] ?? 0;
$stmt->close();

// Check if user has paid for their package
if (!$isPaid) {
    sendJSON(['success' => false, 'message' => 'Payment Required', 'code' => 'payment_required']);
}

// Check property limits based on package
if ($currentPackage === 'basic' || !$currentPackage) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM properties WHERE host_id = ? AND status IN ('draft', 'pending', 'approved')");
    $stmt->bind_param('i', $hostId);
    $stmt->execute();
    $result = $stmt->get_result();
    $countResult = $result->fetch_assoc();
    $propertyCount = $countResult['count'];
    $stmt->close();
    
    if ($propertyCount >= 1) {
        sendJSON(['success' => false, 'message' => 'Basic package allows only 1 property. Upgrade to Premium for more.', 'code' => 'limit_reached', 'package' => 'basic', 'limit' => 1, 'current' => $propertyCount]);
    }
} elseif ($currentPackage === 'premium') {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM properties WHERE host_id = ? AND status IN ('draft', 'pending', 'approved')");
    $stmt->bind_param('i', $hostId);
    $stmt->execute();
    $result = $stmt->get_result();
    $countResult = $result->fetch_assoc();
    $propertyCount = $countResult['count'];
    $stmt->close();
    
    if ($propertyCount >= 50) {
        sendJSON(['success' => false, 'message' => 'Premium package allows maximum 50 properties.', 'code' => 'limit_reached', 'package' => 'premium', 'limit' => 50, 'current' => $propertyCount]);
    }
}

// Get form data
$title = sanitizeInput($data['title'] ?? '');
$description = sanitizeInput($data['description'] ?? '');
$propertyType = sanitizeInput($data['property_type'] ?? 'apartment');
$houseRules = sanitizeInput($data['house_rules'] ?? '');
$bedrooms = intval($data['bedrooms'] ?? 1);
$bathrooms = intval($data['bathrooms'] ?? 1);
$guestsMax = intval($data['guests_max'] ?? 2);
$locationCity = sanitizeInput($data['location_city'] ?? '');
$locationAddress = sanitizeInput($data['location_address'] ?? '');
$locationDescription = sanitizeInput($data['location_description'] ?? '');
$locationLatitude = floatval($data['location_latitude'] ?? 0);
$locationLongitude = floatval($data['location_longitude'] ?? 0);
$checkInTime = sanitizeInput($data['check_in_time'] ?? '14:00');
$checkOutTime = sanitizeInput($data['check_out_time'] ?? '11:00');
$basePrice = floatval($data['base_price'] ?? 0);
$currency = sanitizeInput($data['currency'] ?? 'USD');
$weeklyDiscount = intval($data['weekly_discount'] ?? 0);
$monthlyDiscount = intval($data['monthly_discount'] ?? 0);
$cancellationPolicy = sanitizeInput($data['cancellation_policy'] ?? 'flexible');

// New structured data fields
$rules = $data['rules'] ?? [];
$policies = $data['policies'] ?? [];
$cancellation = $data['cancellation'] ?? [];
$rooms = $data['rooms'] ?? [];
$minimumStay = intval($data['minimum_stay'] ?? 1);
$faqs = $data['faqs'] ?? [];
$customAmenities = $data['custom_amenities'] ?? [];

if (!$title) {
    sendJSON(['success' => false, 'message' => 'Property title is required']);
}

// Helper functions for delimiter-based fields
function parseDelimitedString($str, $delimiter = ';') {
    if (empty($str)) {
        return [];
    }
    $items = explode($delimiter, $str);
    return array_filter(array_map('trim', $items));
}

function joinDelimitedString($arr, $delimiter = ';') {
    if (empty($arr)) {
        return '';
    }
    if (is_string($arr)) {
        return $arr;
    }
    return implode($delimiter, array_map(function($item) {
        return is_array($item) ? $item['title'] ?? $item : trim($item);
    }, $arr));
}

// Start transaction
$conn->begin_transaction();

try {
    // Insert property
    $stmt = $conn->prepare("
        INSERT INTO properties (host_id, title, description, house_rules, property_type, status, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, 'draft', NOW(), NOW())
    ");
    $stmt->bind_param('issss', $hostId, $title, $description, $houseRules, $propertyType);
    $stmt->execute();
    $propertyId = $conn->insert_id;
    $stmt->close();

    // Insert property details
    $stmt = $conn->prepare("
        INSERT INTO property_details (
            property_id, bedrooms, bathrooms, guests_max, property_type,
            location_city, location_address, location_description,
            location_latitude, location_longitude, check_in_time, check_out_time
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        'iiiissssddss',
        $propertyId,
        $bedrooms,
        $bathrooms,
        $guestsMax,
        $propertyType,
        $locationCity,
        $locationAddress,
        $locationDescription,
        $locationLatitude,
        $locationLongitude,
        $checkInTime,
        $checkOutTime
    );

    $stmt->execute();
    $stmt->close();

    // Insert pricing
    if ($basePrice > 0) {
        // Handle custom prices
        $customPrices = $data['custom_prices'] ?? [];
        $customPriceNames = isset($customPrices['names']) ? implode('|', array_map('sanitizeInput', $customPrices['names'])) : '';
        $customPriceValues = isset($customPrices['values']) ? implode('|', array_map('floatval', $customPrices['values'])) : '';
        
        $stmt = $conn->prepare("
            INSERT INTO property_pricing (property_id, base_price, currency, weekly_discount, monthly_discount, cancellation_policy, custom_price_names, custom_price_values)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param('idsissss', $propertyId, $basePrice, $currency, $weeklyDiscount, $monthlyDiscount, $cancellationPolicy, $customPriceNames, $customPriceValues);
        $stmt->execute();
        $stmt->close();
    }

    // Insert rules
    $predefinedRules = $rules['predefined'] ?? [];
    $customRulesStr = joinDelimitedString($rules['custom'] ?? []);
    $petsAllowed = intval($predefinedRules['pets_allowed'] ?? 0);
    $noSmoking = intval($predefinedRules['no_smoking'] ?? 0);
    $noParties = intval($predefinedRules['no_parties'] ?? 0);
    $noLoudNoise = intval($predefinedRules['no_loud_noise'] ?? 0);
    $noUnregisteredGuests = intval($predefinedRules['no_unregistered_guests'] ?? 0);
    
    $stmt = $conn->prepare("
        INSERT INTO property_rules (property_id, pets_allowed, no_smoking, no_parties, no_loud_noise, no_unregistered_guests, custom_rules)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param('iiiiiis', $propertyId, $petsAllowed, $noSmoking, $noParties, $noLoudNoise, $noUnregisteredGuests, $customRulesStr);
    $stmt->execute();
    $stmt->close();

    // Insert policies
    $paymentPolicy = sanitizeInput($policies['payment_policy'] ?? 'Non-refundable');
    $paymentPolicyCustom = intval($policies['payment_policy_custom'] ?? 0);
    $refundPolicy = sanitizeInput($policies['refund_policy'] ?? 'Not refundable');
    $refundPolicyCustom = intval($policies['refund_policy_custom'] ?? 0);
    $customPoliciesList = $policies['custom_policies'] ?? [];
    $customTitlesStr = joinDelimitedString(array_map(function($p) { return $p['title'] ?? ''; }, $customPoliciesList));
    $customDescStr = joinDelimitedString(array_map(function($p) { return $p['description'] ?? ''; }, $customPoliciesList));
    
    $stmt = $conn->prepare("
        INSERT INTO property_policies (property_id, payment_policy, payment_policy_custom, refund_policy, refund_policy_custom, custom_policy_titles, custom_policy_descriptions)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param('isisiss', $propertyId, $paymentPolicy, $paymentPolicyCustom, $refundPolicy, $refundPolicyCustom, $customTitlesStr, $customDescStr);
    $stmt->execute();
    $stmt->close();

    // Insert cancellation
    $cancellationType = sanitizeInput($cancellation['type'] ?? 'flexible');
    $cancellationDescription = sanitizeInput($cancellation['description'] ?? null);
    
    $stmt = $conn->prepare("
        INSERT INTO property_cancellation (property_id, cancellation_type, cancellation_description)
        VALUES (?, ?, ?)
    ");
    $stmt->bind_param('iss', $propertyId, $cancellationType, $cancellationDescription);
    $stmt->execute();
    $stmt->close();

    // Insert rooms
    $roomsData = $rooms;
    $bedroomsContent = $roomsData['bedrooms']['json'] ?? '[]';
    $bathroomsContent = $roomsData['bathrooms']['json'] ?? '[]';
    
    // If JSON is not provided, try to create it from content array
    if (!$bedroomsContent || $bedroomsContent === '[]') {
        $bedroomsList = $roomsData['bedrooms']['content'] ?? [];
        if (!is_array($bedroomsList)) {
            $bedroomsList = [];
        }
        $bedroomsContent = json_encode($bedroomsList);
    }
    
    if (!$bathroomsContent || $bathroomsContent === '[]') {
        $bathroomsList = $roomsData['bathrooms']['content'] ?? [];
        if (!is_array($bathroomsList)) {
            $bathroomsList = [];
        }
        $bathroomsContent = json_encode($bathroomsList);
    }
    
    $hallsCount = intval($roomsData['halls']['count'] ?? 0);
    $kitchensCount = intval($roomsData['kitchens']['count'] ?? 0);
    $hallsContent = sanitizeInput($roomsData['halls']['content'] ?? '');
    $kitchensContent = sanitizeInput($roomsData['kitchens']['content'] ?? '');
    $customRoomNamesStr = joinDelimitedString($roomsData['custom'] ?? []);
    
    $bedroomsCount = intval($roomsData['bedrooms']['count'] ?? 0);
    $bathroomsCount = intval($roomsData['bathrooms']['count'] ?? 0);
    
    $stmt = $conn->prepare("
        INSERT INTO property_rooms (property_id, bedrooms_count, bathrooms_count, halls_count, kitchens_count, bedrooms_content, bathrooms_content, halls_content, kitchens_content, custom_room_names, bedrooms_json, bathrooms_json)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->bind_param('iiiiisssssss', $propertyId, $bedroomsCount, $bathroomsCount, $hallsCount, $kitchensCount, $hallsContent, $kitchensContent, $hallsContent, $kitchensContent, $customRoomNamesStr, $bedroomsContent, $bathroomsContent);
    $stmt->execute();
    $stmt->close();

    // Insert minimum stay
    $stmt = $conn->prepare("
        INSERT INTO property_stay_requirements (property_id, minimum_stay_nights)
        VALUES (?, ?)
    ");
    $stmt->bind_param('ii', $propertyId, $minimumStay);
    $stmt->execute();
    $stmt->close();

    // Insert FAQs
    $faqsList = $faqs;
    $faqQuestionsStr = joinDelimitedString(array_map(function($f) { return $f['question'] ?? ''; }, $faqsList));
    $faqAnswersStr = joinDelimitedString(array_map(function($f) { return $f['answer'] ?? ''; }, $faqsList));
    
    $stmt = $conn->prepare("
        INSERT INTO property_faqs (property_id, faq_questions, faq_answers)
        VALUES (?, ?, ?)
    ");
    $stmt->bind_param('iss', $propertyId, $faqQuestionsStr, $faqAnswersStr);
    $stmt->execute();
    $stmt->close();

    // Insert custom amenities
    $customAmenitiesStr = joinDelimitedString($customAmenities);
    
    $stmt = $conn->prepare("
        INSERT INTO property_custom_amenities (property_id, custom_amenity_names)
        VALUES (?, ?)
    ");
    $stmt->bind_param('is', $propertyId, $customAmenitiesStr);
    $stmt->execute();
    $stmt->close();

    $conn->commit();
    
    // Get host details for email
    $hostStmt = $conn->prepare("SELECT email, full_name FROM users WHERE id = ?");
    $hostStmt->bind_param('i', $hostId);
    $hostStmt->execute();
    $hostResult = $hostStmt->get_result()->fetch_assoc();
    $hostStmt->close();
    
    // Get location for email
    $locationLabel = $locationCity;
    if (!$locationLabel) {
        $locationLabel = $locationAddress ?: 'Holiday Rental Property';
    }
    
    // Send admin notification email
    EmailSender::sendAdminNewPropertyNotification(
        $hostResult['full_name'] ?? 'Host',
        $hostResult['email'] ?? '',
        $title,
        $propertyType,
        $locationLabel,
        date('Y-m-d H:i:s'),
        $propertyId
    );
    
    // Generate and save JSON file
    $propertyComplete = PropertyJsonManager::getPropertyComplete($propertyId, $conn);
    if ($propertyComplete) {
        PropertyJsonManager::savePropertyJson($propertyId, $propertyComplete);
    }
    
    sendJSON(['success' => true, 'message' => 'Property created successfully. Admin notification sent.', 'data' => ['property_id' => $propertyId]]);
} catch (Exception $e) {
    $conn->rollback();
    sendJSON(['success' => false, 'message' => 'Error creating property: ' . $e->getMessage()]);
}
?>