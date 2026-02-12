<?php
header('Content-Type: application/json');
require_once '../config.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

$adminId = $_SESSION['admin_id'] ?? 0;
if ($adminId <= 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: Admin login required']);
}

// Verify admin exists
$stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'admin'");
$stmt->bind_param('i', $adminId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    $stmt->close();
    sendJSON(['success' => false, 'message' => 'Unauthorized: Invalid admin']);
}
$stmt->close();

$propertyId = intval($_GET['id'] ?? 0);
if ($propertyId <= 0) {
    sendJSON(['success' => false, 'message' => 'Property ID required']);
}

// Get property with all details
$stmt = $conn->prepare("
    SELECT 
        p.id, p.title, p.description, p.house_rules, p.property_type,
        p.status, p.is_disabled, p.rejection_reason, p.created_at, p.updated_at, p.approved_at,
        u.id as host_id, u.full_name, u.email, u.phone,
        pd.bedrooms, pd.bathrooms, pd.guests_max,
        pd.location_city, pd.location_address, pd.location_description,
        pd.location_latitude, pd.location_longitude,
        pd.check_in_time, pd.check_out_time,
        pp.base_price, pp.currency, pp.weekly_discount, pp.monthly_discount, pp.cancellation_policy
    FROM properties p
    JOIN users u ON p.host_id = u.id
    LEFT JOIN property_details pd ON p.id = pd.property_id
    LEFT JOIN property_pricing pp ON p.id = pp.property_id
    WHERE p.id = ?
");

$stmt->bind_param('i', $propertyId);
$stmt->execute();
$result = $stmt->get_result();
$property = $result->fetch_assoc();
$stmt->close();

if (!$property) {
    sendJSON(['success' => false, 'message' => 'Property not found']);
}

// Batch fetch all related data with single queries instead of separate prepared statements
$pid = $propertyId;

// Get images - use simple query (still safe, no user input)
$images = [];
$imgResult = $conn->query("SELECT id, image_url, file_name, alt_text, image_order, is_primary FROM property_images WHERE property_id = $pid ORDER BY image_order ASC");
while ($row = $imgResult->fetch_assoc()) {
    $images[] = $row;
}
$property['images'] = $images;

// Get amenities
$amenities = [];
$amenResult = $conn->query("SELECT pa.id, a.id as amenity_id, a.name, a.icon FROM property_amenities pa JOIN amenities a ON pa.amenity_id = a.id WHERE pa.property_id = $pid");
while ($row = $amenResult->fetch_assoc()) {
    $amenities[] = $row;
}
$property['amenities'] = $amenities;

// Get highlights
$highlights = [];
$highResult = $conn->query("SELECT id, title, description, icon_type FROM property_highlights WHERE property_id = $pid");
while ($row = $highResult->fetch_assoc()) {
    $highlights[] = $row;
}
$property['highlights'] = $highlights;

// Get landmarks
$landmarks = [];
$landResult = $conn->query("SELECT id, name, description, distance, icon_type FROM nearby_landmarks WHERE property_id = $pid");
while ($row = $landResult->fetch_assoc()) {
    $landmarks[] = $row;
}
$property['landmarks'] = $landmarks;

// Get reviews
$reviews = [];
$revResult = $conn->query("SELECT id, guest_name, rating, comment, status, created_at FROM property_reviews WHERE property_id = $pid ORDER BY created_at DESC");
while ($row = $revResult->fetch_assoc()) {
    $reviews[] = $row;
}
$property['reviews'] = $reviews;

// Get extras (videos, seasonal pricing, etc.)
$extras = [];
$extResult = $conn->query("SELECT video_url_1, video_url_2, video_file_name_1, video_file_name_2, seasonal_pricing_spring, seasonal_pricing_summer, seasonal_pricing_fall, seasonal_pricing_winter, near_beach, near_lake, near_mountain FROM property_extras WHERE property_id = $pid");
if ($extResult && $extResult->num_rows > 0) {
    $extras = $extResult->fetch_assoc();
}
$property['extras'] = $extras;

// ===== NEW FIELDS =====
// Get rules
$rulesData = $conn->query("SELECT pets_allowed, no_smoking, no_parties, no_loud_noise, no_unregistered_guests, custom_rules FROM property_rules WHERE property_id = $pid");
$rules = ['predefined' => [], 'custom' => []];
if ($rulesData && $rulesData->num_rows > 0) {
    $rRow = $rulesData->fetch_assoc();
    $rules['predefined'] = [
        'pets_allowed' => $rRow['pets_allowed'],
        'no_smoking' => $rRow['no_smoking'],
        'no_parties' => $rRow['no_parties'],
        'no_loud_noise' => $rRow['no_loud_noise']
    ];
    if ($rRow['custom_rules']) {
        $rules['custom'] = array_filter(array_map('trim', explode(';', $rRow['custom_rules'])));
    }
}
$property['rules'] = $rules;

// Get policies
$policiesData = $conn->query("SELECT payment_policy, payment_policy_custom, refund_policy, refund_policy_custom, custom_policy_titles, custom_policy_descriptions FROM property_policies WHERE property_id = $pid");
$policies = ['payment_policy' => '', 'payment_policy_custom' => 0, 'refund_policy' => '', 'refund_policy_custom' => 0, 'custom_policies' => []];
if ($policiesData && $policiesData->num_rows > 0) {
    $pRow = $policiesData->fetch_assoc();
    $policies = [
        'payment_policy' => $pRow['payment_policy'] ?: '',
        'payment_policy_custom' => $pRow['payment_policy_custom'],
        'refund_policy' => $pRow['refund_policy'] ?: '',
        'refund_policy_custom' => $pRow['refund_policy_custom'],
        'custom_policies' => []
    ];
    if ($pRow['custom_policy_titles'] && $pRow['custom_policy_descriptions']) {
        $titles = array_filter(array_map('trim', explode(';', $pRow['custom_policy_titles'])));
        $descriptions = array_filter(array_map('trim', explode(';', $pRow['custom_policy_descriptions'])));
        foreach ($titles as $idx => $title) {
            $policies['custom_policies'][] = [
                'title' => $title,
                'description' => $descriptions[$idx] ?? ''
            ];
        }
    }
}
$property['policies'] = $policies;

// Get cancellation
$cancData = $conn->query("SELECT cancellation_type, cancellation_description FROM property_cancellation WHERE property_id = $pid");
$cancellation = ['type' => '', 'description' => ''];
if ($cancData && $cancData->num_rows > 0) {
    $cRow = $cancData->fetch_assoc();
    $cancellation = ['type' => $cRow['cancellation_type'] ?: '', 'description' => $cRow['cancellation_description'] ?: ''];
}
$property['cancellation'] = $cancellation;

// Get rooms
$roomsData = $conn->query("SELECT bedrooms_count, bathrooms_count, halls_count, kitchens_count, bedrooms_content, bathrooms_content, halls_content, kitchens_content, custom_room_names FROM property_rooms WHERE property_id = $pid");
$rooms = ['bedrooms' => [], 'bathrooms' => [], 'halls' => [], 'kitchens' => [], 'custom' => []];
if ($roomsData && $roomsData->num_rows > 0) {
    $rRow = $roomsData->fetch_assoc();
    $rooms = [
        'bedrooms' => ['count' => $rRow['bedrooms_count'], 'content' => $rRow['bedrooms_content']],
        'bathrooms' => ['count' => $rRow['bathrooms_count'], 'content' => $rRow['bathrooms_content']],
        'halls' => ['count' => $rRow['halls_count'], 'content' => $rRow['halls_content']],
        'kitchens' => ['count' => $rRow['kitchens_count'], 'content' => $rRow['kitchens_content']],
        'custom' => []
    ];
    if ($rRow['custom_room_names']) {
        $rooms['custom'] = array_filter(array_map('trim', explode(';', $rRow['custom_room_names'])));
    }
}
$property['rooms'] = $rooms;

// Get minimum stay
$stayData = $conn->query("SELECT minimum_stay_nights FROM property_stay_requirements WHERE property_id = $pid");
$minimum_stay = 1;
if ($stayData && $stayData->num_rows > 0) {
    $sRow = $stayData->fetch_assoc();
    $minimum_stay = $sRow['minimum_stay_nights'] ?: 1;
}
$property['minimum_stay'] = $minimum_stay;

// Get FAQs
$faqsData = $conn->query("SELECT faq_questions, faq_answers FROM property_faqs WHERE property_id = $pid");
$faqs = [];
if ($faqsData && $faqsData->num_rows > 0) {
    $fRow = $faqsData->fetch_assoc();
    if ($fRow['faq_questions'] && $fRow['faq_answers']) {
        $questions = array_filter(array_map('trim', explode(';', $fRow['faq_questions'])));
        $answers = array_filter(array_map('trim', explode(';', $fRow['faq_answers'])));
        foreach ($questions as $idx => $question) {
            $faqs[] = ['question' => $question, 'answer' => $answers[$idx] ?? ''];
        }
    }
}
$property['faqs'] = $faqs;

// Get custom amenities
$customAmenData = $conn->query("SELECT custom_amenity_names FROM property_custom_amenities WHERE property_id = $pid");
$custom_amenities = [];
if ($customAmenData && $customAmenData->num_rows > 0) {
    $aRow = $customAmenData->fetch_assoc();
    if ($aRow['custom_amenity_names']) {
        $custom_amenities = array_filter(array_map('trim', explode(';', $aRow['custom_amenity_names'])));
    }
}
$property['custom_amenities'] = $custom_amenities;

sendJSON(['success' => true, 'data' => $property]);
?>
