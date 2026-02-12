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

// Get JSON data
$data = json_decode(file_get_contents('php://input'), true);
// Get hostId from session (should be set during login)
session_start();
$hostId = intval($_SESSION['host_id'] ?? 0);
$propertyId = intval($data['id'] ?? 0);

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

$conn->begin_transaction();

try {
    // Update property
    $updates = [];
    $params = [];
    $types = '';

    if (isset($data['title'])) {
        $updates[] = "title = ?";
        $params[] = sanitizeInput($data['title']);
        $types .= 's';
    }
    if (isset($data['description'])) {
        $updates[] = "description = ?";
        $params[] = sanitizeInput($data['description']);
        $types .= 's';
    }
    if (isset($data['house_rules'])) {
        $updates[] = "house_rules = ?";
        $params[] = sanitizeInput($data['house_rules']);
        $types .= 's';
    }
    if (isset($data['property_type'])) {
        $updates[] = "property_type = ?";
        $params[] = sanitizeInput($data['property_type']);
        $types .= 's';
    }

    if ($updates) {
        $updates[] = "updated_at = NOW()";
        $params[] = $propertyId;
        $types .= 'i';

        $query = "UPDATE properties SET " . implode(", ", $updates) . " WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $stmt->close();
    }

    // Update details
    $detailUpdates = [];
    $detailParams = [];
    $detailTypes = '';

    if (isset($data['bedrooms'])) {
        $detailUpdates[] = "bedrooms = ?";
        $detailParams[] = intval($data['bedrooms']);
        $detailTypes .= 'i';
    }
    if (isset($data['bathrooms'])) {
        $detailUpdates[] = "bathrooms = ?";
        $detailParams[] = intval($data['bathrooms']);
        $detailTypes .= 'i';
    }
    if (isset($data['guests_max'])) {
        $detailUpdates[] = "guests_max = ?";
        $detailParams[] = intval($data['guests_max']);
        $detailTypes .= 'i';
    }
    if (isset($data['location_city'])) {
        $detailUpdates[] = "location_city = ?";
        $detailParams[] = sanitizeInput($data['location_city']);
        $detailTypes .= 's';
    }
    if (isset($data['location_address'])) {
        $detailUpdates[] = "location_address = ?";
        $detailParams[] = sanitizeInput($data['location_address']);
        $detailTypes .= 's';
    }
    if (isset($data['check_in_time'])) {
        $detailUpdates[] = "check_in_time = ?";
        $detailParams[] = sanitizeInput($data['check_in_time']);
        $detailTypes .= 's';
    }
    if (isset($data['check_out_time'])) {
        $detailUpdates[] = "check_out_time = ?";
        $detailParams[] = sanitizeInput($data['check_out_time']);
        $detailTypes .= 's';
    }

    if ($detailUpdates) {
        $detailParams[] = $propertyId;
        $detailTypes .= 'i';

        $query = "UPDATE property_details SET " . implode(", ", $detailUpdates) . " WHERE property_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param($detailTypes, ...$detailParams);
        $stmt->execute();
        $stmt->close();
    }

    // Update pricing
    $pricingUpdates = [];
    $pricingParams = [];
    $pricingTypes = '';

    if (isset($data['base_price'])) {
        $pricingUpdates[] = "base_price = ?";
        $pricingParams[] = floatval($data['base_price']);
        $pricingTypes .= 'd';
    }
    if (isset($data['currency'])) {
        $pricingUpdates[] = "currency = ?";
        $pricingParams[] = sanitizeInput($data['currency']);
        $pricingTypes .= 's';
    }
    if (isset($data['weekly_discount'])) {
        $pricingUpdates[] = "weekly_discount = ?";
        $pricingParams[] = intval($data['weekly_discount']);
        $pricingTypes .= 'i';
    }
    if (isset($data['monthly_discount'])) {
        $pricingUpdates[] = "monthly_discount = ?";
        $pricingParams[] = intval($data['monthly_discount']);
        $pricingTypes .= 'i';
    }

    if ($pricingUpdates) {
        $pricingParams[] = $propertyId;
        $pricingTypes .= 'i';

        $query = "UPDATE property_pricing SET " . implode(", ", $pricingUpdates) . " WHERE property_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param($pricingTypes, ...$pricingParams);
        $stmt->execute();
        $stmt->close();
    }

    // Update rules if provided
    if (isset($data['rules'])) {
        $rules = $data['rules'];
        $predefinedRules = $rules['predefined'] ?? [];
        $customRulesStr = joinDelimitedString($rules['custom'] ?? []);
        $petsAllowed = intval($predefinedRules['pets_allowed'] ?? 0);
        $noSmoking = intval($predefinedRules['no_smoking'] ?? 0);
        $noParties = intval($predefinedRules['no_parties'] ?? 0);
        $noLoudNoise = intval($predefinedRules['no_loud_noise'] ?? 0);
        $noUnregisteredGuests = intval($predefinedRules['no_unregistered_guests'] ?? 0);
        
        $stmt = $conn->prepare("
            UPDATE property_rules SET pets_allowed = ?, no_smoking = ?, no_parties = ?, no_loud_noise = ?, no_unregistered_guests = ?, custom_rules = ?
            WHERE property_id = ?
        ");
        $stmt->bind_param('iiiiiss', $petsAllowed, $noSmoking, $noParties, $noLoudNoise, $noUnregisteredGuests, $customRulesStr, $propertyId);
        $stmt->execute();
        $stmt->close();
    }

    // Update policies if provided
    if (isset($data['policies'])) {
        $policies = $data['policies'];
        $paymentPolicy = sanitizeInput($policies['payment_policy'] ?? 'Non-refundable');
        $paymentPolicyCustom = intval($policies['payment_policy_custom'] ?? 0);
        $refundPolicy = sanitizeInput($policies['refund_policy'] ?? 'Not refundable');
        $refundPolicyCustom = intval($policies['refund_policy_custom'] ?? 0);
        $customPoliciesList = $policies['custom_policies'] ?? [];
        $customTitlesStr = joinDelimitedString(array_map(function($p) { return $p['title'] ?? ''; }, $customPoliciesList));
        $customDescStr = joinDelimitedString(array_map(function($p) { return $p['description'] ?? ''; }, $customPoliciesList));
        
        $stmt = $conn->prepare("
            UPDATE property_policies SET payment_policy = ?, payment_policy_custom = ?, refund_policy = ?, refund_policy_custom = ?, custom_policy_titles = ?, custom_policy_descriptions = ?
            WHERE property_id = ?
        ");
        $stmt->bind_param('sisissi', $paymentPolicy, $paymentPolicyCustom, $refundPolicy, $refundPolicyCustom, $customTitlesStr, $customDescStr, $propertyId);
        $stmt->execute();
        $stmt->close();
    }

    // Update cancellation if provided
    if (isset($data['cancellation'])) {
        $cancellation = $data['cancellation'];
        $cancellationType = sanitizeInput($cancellation['type'] ?? 'flexible');
        $cancellationDescription = sanitizeInput($cancellation['description'] ?? null);
        
        $stmt = $conn->prepare("
            UPDATE property_cancellation SET cancellation_type = ?, cancellation_description = ?
            WHERE property_id = ?
        ");
        $stmt->bind_param('ssi', $cancellationType, $cancellationDescription, $propertyId);
        $stmt->execute();
        $stmt->close();
    }

    // Update rooms if provided
    if (isset($data['rooms'])) {
        $roomsData = $data['rooms'];
        
        // Process bedrooms - convert items array to JSON
        $bedroomsJson = '[]';
        if (isset($roomsData['bedrooms']['items']) && is_array($roomsData['bedrooms']['items']) && count($roomsData['bedrooms']['items']) > 0) {
            $bedroomsJson = json_encode($roomsData['bedrooms']['items']);
        }
        
        $bedroomsContent = sanitizeInput($roomsData['bedrooms']['content'] ?? '');
        
        // Process bathrooms - convert items array to JSON
        $bathroomsJson = '[]';
        if (isset($roomsData['bathrooms']['items']) && is_array($roomsData['bathrooms']['items']) && count($roomsData['bathrooms']['items']) > 0) {
            $bathroomsJson = json_encode($roomsData['bathrooms']['items']);
        }
        
        $bathroomsContent = sanitizeInput($roomsData['bathrooms']['content'] ?? '');

        $bedroomsCount = intval($roomsData['bedrooms']['count'] ?? 0);
        $bathroomsCount = intval($roomsData['bathrooms']['count'] ?? 0);
        $hallsCount = intval($roomsData['halls']['count'] ?? 0);
        $kitchensCount = intval($roomsData['kitchens']['count'] ?? 0);
        $hallsContent = sanitizeInput($roomsData['halls']['content'] ?? '');
        $kitchensContent = sanitizeInput($roomsData['kitchens']['content'] ?? '');
        $customRoomNamesStr = joinDelimitedString($roomsData['custom'] ?? []);
        
        $stmt = $conn->prepare("
            UPDATE property_rooms SET bedrooms_count = ?, bathrooms_count = ?, halls_count = ?, kitchens_count = ?, bedrooms_content = ?, bathrooms_content = ?, halls_content = ?, kitchens_content = ?, custom_room_names = ?, bedrooms_json = ?, bathrooms_json = ?, updated_at = NOW()
            WHERE property_id = ?
        ");
        $stmt->bind_param('iiiiissssssi', $bedroomsCount, $bathroomsCount, $hallsCount, $kitchensCount, $bedroomsContent, $bathroomsContent, $hallsContent, $kitchensContent, $customRoomNamesStr, $bedroomsJson, $bathroomsJson, $propertyId);
        $stmt->execute();
        $stmt->close();
    }

    // Update minimum stay if provided
    if (isset($data['minimum_stay'])) {
        $minimumStay = intval($data['minimum_stay']);
        $stmt = $conn->prepare("
            UPDATE property_stay_requirements SET minimum_stay_nights = ?
            WHERE property_id = ?
        ");
        $stmt->bind_param('ii', $minimumStay, $propertyId);
        $stmt->execute();
        $stmt->close();
    }

    // Update FAQs if provided
    if (isset($data['faqs'])) {
        $faqsList = $data['faqs'];
        $faqQuestionsStr = joinDelimitedString(array_map(function($f) { return $f['question'] ?? ''; }, $faqsList));
        $faqAnswersStr = joinDelimitedString(array_map(function($f) { return $f['answer'] ?? ''; }, $faqsList));
        
        $stmt = $conn->prepare("
            UPDATE property_faqs SET faq_questions = ?, faq_answers = ?
            WHERE property_id = ?
        ");
        $stmt->bind_param('ssi', $faqQuestionsStr, $faqAnswersStr, $propertyId);
        $stmt->execute();
        $stmt->close();
    }

    // Update custom amenities if provided
    if (isset($data['custom_amenities'])) {
        $customAmenitiesStr = joinDelimitedString($data['custom_amenities']);
        
        $stmt = $conn->prepare("
            UPDATE property_custom_amenities SET custom_amenity_names = ?
            WHERE property_id = ?
        ");
        $stmt->bind_param('si', $customAmenitiesStr, $propertyId);
        $stmt->execute();
        $stmt->close();
    }

    $conn->commit();
    
    // Update and save JSON file
    $propertyComplete = PropertyJsonManager::getPropertyComplete($propertyId, $conn);
    if ($propertyComplete) {
        PropertyJsonManager::savePropertyJson($propertyId, $propertyComplete);
    }
    
    sendJSON(['success' => true, 'message' => 'Property updated successfully']);
} catch (Exception $e) {
    $conn->rollback();
    sendJSON(['success' => false, 'message' => 'Error updating property: ' . $e->getMessage()]);
}
?>