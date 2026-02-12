<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../helpers/PropertyJsonManager.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

// Get host_id and property_id from query parameters
$hostId = $_SESSION['host_id'] ?? 0;
$propertyId = intval($_GET['id'] ?? 0);

if ($hostId <= 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: host_id required']);
}

if ($propertyId <= 0) {
    sendJSON(['success' => false, 'message' => 'Property ID is required']);
}

// Try to load from JSON first (NO database connection needed)
$jsonData = PropertyJsonManager::loadPropertyJson($propertyId);
if ($jsonData) {
    // Flatten JSON to match database format for backward compatibility
    $flattenedData = PropertyJsonManager::flattenPropertyJson($jsonData);
    sendJSON(['success' => true, 'data' => $flattenedData, 'source' => 'json']);
    exit;
}

// JSON not available, now get database connection (lazy)
$conn = getDBConnection();
if (!$conn) {
    sendJSON(['success' => false, 'message' => 'Database connection failed and no JSON cache available']);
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
    sendJSON(['success' => false, 'message' => 'Unauthorized: You do not own this property']);
}
$stmt->close();

// Fallback to database
$query = "
    SELECT 
        p.id, p.title, p.description, p.house_rules, p.property_type, p.status, p.created_at, p.updated_at,
        pd.bedrooms, pd.bathrooms, pd.guests_max, pd.location_city, pd.location_address, pd.location_description,
        pd.location_latitude, pd.location_longitude, pd.check_in_time, pd.check_out_time,
        pp.base_price, pp.currency, pp.weekly_discount, pp.monthly_discount, pp.cancellation_policy
    FROM properties p
    LEFT JOIN property_details pd ON p.id = pd.property_id
    LEFT JOIN property_pricing pp ON p.id = pp.property_id
    WHERE p.id = ?
";

$stmt = $conn->prepare($query);
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$propertyData = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$propertyData) {
    sendJSON(['success' => false, 'message' => 'Property data not found']);
}

// Get images
$images = [];
$stmt = $conn->prepare("SELECT id, image_url, file_name, alt_text, is_primary, image_order FROM property_images WHERE property_id = ? ORDER BY is_primary DESC, image_order ASC");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $images[] = $row;
}
$stmt->close();
$propertyData['images'] = $images;

// Get amenities
$amenities = [];
$stmt = $conn->prepare("SELECT a.id as amenity_id, a.name, a.icon FROM amenities a JOIN property_amenities pa ON a.id = pa.amenity_id WHERE pa.property_id = ? ORDER BY a.name ASC");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $amenities[] = $row;
}
$stmt->close();
$propertyData['amenities'] = $amenities;

// Get highlights
$highlights = [];
$stmt = $conn->prepare("SELECT id, title, description, icon_type, highlight_order FROM property_highlights WHERE property_id = ? ORDER BY highlight_order ASC");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $highlights[] = $row;
}
$stmt->close();
$propertyData['highlights'] = $highlights;

// Get landmarks
$landmarks = [];
$stmt = $conn->prepare("SELECT id, name, description, distance, icon_type, landmark_order FROM nearby_landmarks WHERE property_id = ? ORDER BY landmark_order ASC");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $landmarks[] = $row;
}
$stmt->close();
$propertyData['landmarks'] = $landmarks;

// Get reviews
$reviews = [];
$stmt = $conn->prepare("SELECT id, guest_id, guest_name, rating, comment, status, created_at FROM property_reviews WHERE property_id = ? ORDER BY status DESC, created_at DESC");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $reviews[] = $row;
}
$stmt->close();
$propertyData['reviews'] = $reviews;

// Helper functions
function parseDelimitedString($str, $delimiter = ';') {
    if (empty($str)) {
        return [];
    }
    $items = explode($delimiter, $str);
    return array_filter(array_map('trim', $items));
}

// Get house rules (structured)
$stmt = $conn->prepare("SELECT pets_allowed, no_smoking, no_parties, no_loud_noise, no_unregistered_guests, custom_rules FROM property_rules WHERE property_id = ?");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$rulesData = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($rulesData) {
    $propertyData['rules'] = [
        'predefined' => [
            'pets_allowed' => intval($rulesData['pets_allowed']),
            'no_smoking' => intval($rulesData['no_smoking']),
            'no_parties' => intval($rulesData['no_parties']),
            'no_loud_noise' => intval($rulesData['no_loud_noise']),
            'no_unregistered_guests' => intval($rulesData['no_unregistered_guests'])
        ],
        'custom' => parseDelimitedString($rulesData['custom_rules'])
    ];
} else {
    $propertyData['rules'] = [
        'predefined' => [
            'pets_allowed' => 0,
            'no_smoking' => 0,
            'no_parties' => 0,
            'no_loud_noise' => 0,
            'no_unregistered_guests' => 0
        ],
        'custom' => []
    ];
}

// Get policies
$stmt = $conn->prepare("SELECT payment_policy, payment_policy_custom, refund_policy, refund_policy_custom, custom_policy_titles, custom_policy_descriptions FROM property_policies WHERE property_id = ?");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$policiesData = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($policiesData) {
    $customTitles = parseDelimitedString($policiesData['custom_policy_titles']);
    $customDescriptions = parseDelimitedString($policiesData['custom_policy_descriptions']);
    $customPolicies = [];
    foreach ($customTitles as $idx => $title) {
        $customPolicies[] = [
            'title' => $title,
            'description' => $customDescriptions[$idx] ?? ''
        ];
    }
    $propertyData['policies'] = [
        'payment_policy' => $policiesData['payment_policy'],
        'payment_policy_custom' => intval($policiesData['payment_policy_custom']),
        'refund_policy' => $policiesData['refund_policy'],
        'refund_policy_custom' => intval($policiesData['refund_policy_custom']),
        'custom_policies' => $customPolicies
    ];
} else {
    $propertyData['policies'] = [
        'payment_policy' => 'Non-refundable',
        'payment_policy_custom' => 0,
        'refund_policy' => 'Not refundable',
        'refund_policy_custom' => 0,
        'custom_policies' => []
    ];
}

// Get cancellation details
$stmt = $conn->prepare("SELECT cancellation_type, cancellation_description FROM property_cancellation WHERE property_id = ?");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$cancellationData = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($cancellationData) {
    $propertyData['cancellation'] = [
        'type' => $cancellationData['cancellation_type'] ?? 'flexible',
        'description' => $cancellationData['cancellation_description']
    ];
} else {
    $propertyData['cancellation'] = [
        'type' => 'flexible',
        'description' => null
    ];
}

// Get rooms
$stmt = $conn->prepare("SELECT bedrooms_count, bathrooms_count, halls_count, kitchens_count, bedrooms_content, bathrooms_content, halls_content, kitchens_content, custom_room_names, bedrooms_json, bathrooms_json FROM property_rooms WHERE property_id = ?");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$roomsData = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($roomsData) {
    // Parse JSON bedrooms if available
    $bedroomItems = [];
    if (!empty($roomsData['bedrooms_json'])) {
        $decoded = json_decode($roomsData['bedrooms_json'], true);
        if (is_array($decoded)) {
            $bedroomItems = $decoded;
        }
    }
    
    // Parse JSON bathrooms if available
    $bathroomItems = [];
    if (!empty($roomsData['bathrooms_json'])) {
        $decoded = json_decode($roomsData['bathrooms_json'], true);
        if (is_array($decoded)) {
            $bathroomItems = $decoded;
        }
    }
    
    $propertyData['rooms'] = [
        'bedrooms' => [
            'count' => intval($roomsData['bedrooms_count']),
            'content' => $roomsData['bedrooms_content'],
            'items' => $bedroomItems
        ],
        'bathrooms' => [
            'count' => intval($roomsData['bathrooms_count']),
            'content' => $roomsData['bathrooms_content'],
            'items' => $bathroomItems
        ],
        'halls' => [
            'count' => intval($roomsData['halls_count']),
            'content' => $roomsData['halls_content']
        ],
        'kitchens' => [
            'count' => intval($roomsData['kitchens_count']),
            'content' => $roomsData['kitchens_content']
        ],
        'custom' => parseDelimitedString($roomsData['custom_room_names'])
    ];
} else {
    $propertyData['rooms'] = [
        'bedrooms' => ['count' => 0, 'content' => null, 'items' => []],
        'bathrooms' => ['count' => 0, 'content' => null, 'items' => []],
        'halls' => ['count' => 0, 'content' => null],
        'kitchens' => ['count' => 0, 'content' => null],
        'custom' => []
    ];
}

// Get minimum stay
$stmt = $conn->prepare("SELECT minimum_stay_nights FROM property_stay_requirements WHERE property_id = ?");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$stayData = $stmt->get_result()->fetch_assoc();
$stmt->close();

$propertyData['minimum_stay'] = $stayData ? intval($stayData['minimum_stay_nights']) : 1;

// Get FAQs
$stmt = $conn->prepare("SELECT faq_questions, faq_answers FROM property_faqs WHERE property_id = ?");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$faqData = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($faqData) {
    $questions = parseDelimitedString($faqData['faq_questions']);
    $answers = parseDelimitedString($faqData['faq_answers']);
    $faqs = [];
    foreach ($questions as $idx => $question) {
        $faqs[] = [
            'question' => $question,
            'answer' => $answers[$idx] ?? ''
        ];
    }
    $propertyData['faqs'] = $faqs;
} else {
    $propertyData['faqs'] = [];
}

// Get custom amenities
$stmt = $conn->prepare("SELECT custom_amenity_names FROM property_custom_amenities WHERE property_id = ?");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$customAmenitiesData = $stmt->get_result()->fetch_assoc();
$stmt->close();

$propertyData['custom_amenities'] = $customAmenitiesData ? parseDelimitedString($customAmenitiesData['custom_amenity_names']) : [];

// Save to JSON as backup cache
PropertyJsonManager::savePropertyJson($propertyId, $propertyData);

sendJSON(['success' => true, 'data' => $propertyData, 'source' => 'database']);
?>