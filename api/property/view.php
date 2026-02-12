<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
require_once '../config.php';
require_once '../helpers/PropertyJsonManager.php';
require_once '../cache-manager.php';

// If this is a preflight request, stop here
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}


if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

$propertyId = intval($_GET['id'] ?? 0);
$listMode = isset($_GET['list']) ? true : false;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : null;
$type = isset($_GET['type']) ? strtolower($_GET['type']) : null;

// Single property view - try JSON first
if ($propertyId > 0 && !$listMode) {
    // Load from JSON if exists (NO database connection needed)
    $jsonData = PropertyJsonManager::loadPropertyJson($propertyId);
    if ($jsonData) {
        // For single property view, we still need to fetch booked_dates from DB
        // to ensure calendar availability is always up-to-date
        $conn = getDBConnection();
        if ($conn) {
            // Get booked dates for this property
            $bookedDates = [];
            $bookResult = $conn->query("SELECT check_in_date, check_out_date FROM bookings WHERE property_id = $propertyId AND status IN ('confirmed', 'completed') ORDER BY check_in_date ASC");
            while ($row = $bookResult->fetch_assoc()) {
                // Generate array of all dates between check-in and check-out
                $startDate = new DateTime($row['check_in_date']);
                $endDate = new DateTime($row['check_out_date']);
                $currentDate = clone $startDate;
                
                while ($currentDate < $endDate) {
                    $bookedDates[] = $currentDate->format('Y-m-d');
                    $currentDate->modify('+1 day');
                }
            }
            $jsonData['booked_dates'] = array_values(array_unique($bookedDates));
            
            // Also fetch fresh host information from database to ensure it's always up-to-date
            $hostResult = $conn->query("SELECT u.full_name as host_name, u.email as host_email, u.phone as host_phone, u.bio as host_bio FROM users u JOIN properties p ON u.id = p.host_id WHERE p.id = $propertyId");
            if ($hostResult && $hostRow = $hostResult->fetch_assoc()) {
                $jsonData['host_name'] = $hostRow['host_name'];
                $jsonData['host_email'] = $hostRow['host_email'];
                $jsonData['host_phone'] = $hostRow['host_phone'];
                $jsonData['host_bio'] = $hostRow['host_bio'];
            }
        }
        
        // Flatten JSON to match database format for backward compatibility
        $flattenedData = PropertyJsonManager::flattenPropertyJson($jsonData);
        sendJSON([
            'success' => true,
            'data' => $flattenedData,
            'source' => 'json'
        ]);
        exit;
    }
}

if ($listMode) {
    // Check if limit parameter is provided for top-rated properties
    $isFeaturedMode = $limit !== null;
    
    // Try to get from cache first (only for default featured mode without type filter)
    if (!$isFeaturedMode && !$type) {
        $cached = CacheManager::getFeaturedProperties();
        if ($cached) {
            sendJSON(['success' => true, 'data' => $cached, 'cached' => true]);
        }
    }
    
    // Get database connection (lazy - only when needed)
    $conn = getDBConnection();
    if (!$conn) {
        sendJSON(['success' => false, 'message' => 'Database connection failed and no cache available']);
    }
    
    // Build WHERE clause with geographic filter if type is specified
    $whereClause = "WHERE p.status = 'approved'";
    
    if ($type === 'nz') {
        // New Zealand geographic boundaries
        // North: -34.4° (Northland)
        // South: -47.3° (South Island southern tip)
        // West: 166.4° (South Island western coast)
        // East: 178.6° (North Island eastern coast)
        $whereClause .= " AND pd.location_latitude BETWEEN -47.3 AND -34.4 
                         AND pd.location_longitude BETWEEN 166.4 AND 178.6";
        // Order by recently added first when filtering by type
        $orderBy = "ORDER BY p.created_at DESC";
    } else {
        // If limit is specified, sort by average rating; otherwise by creation date
        $orderBy = $isFeaturedMode ? "ORDER BY average_rating DESC, p.created_at DESC" : "ORDER BY p.created_at DESC";
    }
    
    $limitClause = ($isFeaturedMode || $type === 'nz') ? "LIMIT " . ($limit ?? 10) : "";
    
    // Subquery to calculate average rating for each property
    $query = "
        SELECT 
            p.id, p.title, p.description, p.house_rules, p.property_type, p.status, p.created_at, p.updated_at,
            p.host_id,
            pd.bedrooms, pd.bathrooms, pd.guests_max, pd.location_city, pd.location_address, pd.location_description,
            pd.location_latitude, pd.location_longitude, pd.check_in_time, pd.check_out_time,
            pp.base_price, pp.currency, pp.weekly_discount, pp.monthly_discount, pp.cancellation_policy,
            u.full_name as host_name, u.email as host_email, u.phone as host_phone,
            COALESCE(AVG(pr.rating), 0) as average_rating
        FROM properties p
        LEFT JOIN property_details pd ON p.id = pd.property_id
        LEFT JOIN property_pricing pp ON p.id = pp.property_id
        LEFT JOIN users u ON p.host_id = u.id
        LEFT JOIN property_reviews pr ON p.id = pr.property_id AND pr.status = 'approved'
        $whereClause
        GROUP BY p.id
        $orderBy
        $limitClause
    ";

    $result = $conn->query($query);
    $properties = [];
    $propertyIds = [];

    while ($propertyData = $result->fetch_assoc()) {
        $properties[$propertyData['id']] = $propertyData;
        $propertyIds[] = $propertyData['id'];
    }
    
    if (!empty($propertyIds)) {
        $ids_str = implode(',', $propertyIds);
        
        // Batch fetch all images - REMOVED GLOBAL LIMIT
        // We'll limit per property instead
        $images_by_property = [];
        $imgResult = $conn->query("SELECT property_id, id, image_url, file_name, alt_text, is_primary, image_order FROM property_images WHERE property_id IN ($ids_str) ORDER BY property_id, is_primary DESC, image_order ASC");
        
        if ($imgResult) {
            while ($row = $imgResult->fetch_assoc()) {
                $pid = $row['property_id'];
                
                // Initialize array if not exists
                if (!isset($images_by_property[$pid])) {
                    $images_by_property[$pid] = [];
                }
                
                // Limit to 4 images per property
                if (count($images_by_property[$pid]) < 4) {
                    $images_by_property[$pid][] = $row;
                }
            }
        }
        
        // Batch fetch all reviews for display only
        $reviews_by_property = [];
        $revResult = $conn->query("SELECT property_id, id, guest_id, guest_name, rating, comment, status, created_at FROM property_reviews WHERE property_id IN ($ids_str) AND status = 'approved' ORDER BY property_id, created_at DESC");
        
        if ($revResult) {
            while ($row = $revResult->fetch_assoc()) {
                $pid = $row['property_id'];
                
                if (!isset($reviews_by_property[$pid])) {
                    $reviews_by_property[$pid] = [];
                }
                
                // Limit to first 5 reviews per property for list view
                if (count($reviews_by_property[$pid]) < 5) {
                    $reviews_by_property[$pid][] = $row;
                }
            }
        }
        
        // Batch fetch all amenities - REMOVED GLOBAL LIMIT
        $amenities_by_property = [];
        $amenResult = $conn->query("SELECT pa.property_id, a.id as amenity_id, a.name, a.icon FROM property_amenities pa JOIN amenities a ON a.id = pa.amenity_id WHERE pa.property_id IN ($ids_str) ORDER BY pa.property_id, a.name ASC");
        
        if ($amenResult) {
            while ($row = $amenResult->fetch_assoc()) {
                $pid = $row['property_id'];
                
                if (!isset($amenities_by_property[$pid])) {
                    $amenities_by_property[$pid] = [];
                }
                
                // Limit to 3 amenities per property for list view
                if (count($amenities_by_property[$pid]) < 3) {
                    $amenities_by_property[$pid][] = $row;
                }
            }
        }
        
        // Merge data
        $output = [];
        foreach ($propertyIds as $pid) {
            $properties[$pid]['images'] = $images_by_property[$pid] ?? [];
            $properties[$pid]['reviews'] = $reviews_by_property[$pid] ?? [];
            $properties[$pid]['amenities'] = $amenities_by_property[$pid] ?? [];
            // Use average_rating already calculated from SQL query, rounded to 1 decimal
            $properties[$pid]['average_rating'] = round((float)($properties[$pid]['average_rating'] ?? 0), 1);
            $output[] = $properties[$pid];
        }
        $properties = $output;
    }
    
    // Cache the result only for non-limit mode (default featured properties)
    if (!$isFeaturedMode) {
        CacheManager::setFeaturedProperties($properties, 1800); // Cache for 30 minutes
    }
    
    sendJSON(['success' => true, 'data' => $properties]);
}

// Single property view (detailed)
if ($propertyId <= 0) {
    sendJSON(['success' => false, 'message' => 'Property ID is required']);
}

// Get database connection (lazy - only when needed)
$conn = getDBConnection();
if (!$conn) {
    // Try loading from JSON as last resort
    $jsonData = PropertyJsonManager::loadPropertyJson($propertyId);
    if ($jsonData) {
        $flattenedData = PropertyJsonManager::flattenPropertyJson($jsonData);
        sendJSON([
            'success' => true,
            'data' => $flattenedData,
            'source' => 'json'
        ]);
    }
    sendJSON(['success' => false, 'message' => 'Database connection failed and no cached JSON']);
}

// Get complete property data (public view - only approved properties)
$query = "
    SELECT 
        p.id, p.title, p.description, p.house_rules, p.property_type, p.status, p.created_at, p.updated_at,
        p.host_id,
        pd.bedrooms, pd.bathrooms, pd.guests_max, pd.location_city, pd.location_address, pd.location_description,
        pd.location_latitude, pd.location_longitude, pd.check_in_time, pd.check_out_time,
        pp.base_price, pp.currency, pp.weekly_discount, pp.monthly_discount, pp.cancellation_policy,
        u.full_name as host_name, u.email as host_email, u.phone as host_phone, u.bio as host_bio
    FROM properties p
    LEFT JOIN property_details pd ON p.id = pd.property_id
    LEFT JOIN property_pricing pp ON p.id = pp.property_id
    LEFT JOIN users u ON p.host_id = u.id
    WHERE p.id = $propertyId AND p.status = 'approved'
";


$result = $conn->query($query);
if (!$result || $result->num_rows === 0) {
    sendJSON(['success' => false, 'message' => 'Property not found or not available for viewing']);
}
$propertyData = $result->fetch_assoc();

// Batch fetch all related data with single queries
// Get images
$images = [];
$imgResult = $conn->query("SELECT id, image_url, file_name, alt_text, is_primary, image_order FROM property_images WHERE property_id = $propertyId ORDER BY is_primary DESC, image_order ASC");
while ($row = $imgResult->fetch_assoc()) {
    $images[] = $row;
}
$propertyData['images'] = $images;

// Get amenities
$amenities = [];
$amenResult = $conn->query("SELECT a.id as amenity_id, a.name, a.icon FROM amenities a JOIN property_amenities pa ON a.id = pa.amenity_id WHERE pa.property_id = $propertyId ORDER BY a.name ASC");
while ($row = $amenResult->fetch_assoc()) {
    $amenities[] = $row;
}
$propertyData['amenities'] = $amenities;

// Get highlights
$highlights = [];
$highResult = $conn->query("SELECT id, title, description, icon_type, highlight_order FROM property_highlights WHERE property_id = $propertyId ORDER BY highlight_order ASC");
while ($row = $highResult->fetch_assoc()) {
    $highlights[] = $row;
}
$propertyData['highlights'] = $highlights;

// Get landmarks
$landmarks = [];
$landResult = $conn->query("SELECT id, name, description, distance, icon_type, landmark_order FROM nearby_landmarks WHERE property_id = $propertyId ORDER BY landmark_order ASC");
while ($row = $landResult->fetch_assoc()) {
    $landmarks[] = $row;
}
$propertyData['landmarks'] = $landmarks;

// Get approved reviews only
$reviews = [];
$revResult = $conn->query("SELECT id, guest_id, guest_name, rating, comment, status, created_at FROM property_reviews WHERE property_id = $propertyId AND status = 'approved' ORDER BY created_at DESC LIMIT 10");
while ($row = $revResult->fetch_assoc()) {
    $reviews[] = $row;
}
$propertyData['reviews'] = $reviews;

// Get house rules (new)
$rules = [
    'predefined' => [
        'pets_allowed' => 0,
        'no_smoking' => 0,
        'no_parties' => 0,
        'no_loud_noise' => 0
    ],
    'custom' => []
];
$ruleResult = $conn->query("SELECT pets_allowed, no_smoking, no_parties, no_loud_noise, custom_rules FROM property_rules WHERE property_id = $propertyId LIMIT 1");
if ($ruleRow = $ruleResult->fetch_assoc()) {
    $rules['predefined'] = [
        'pets_allowed' => intval($ruleRow['pets_allowed']),
        'no_smoking' => intval($ruleRow['no_smoking']),
        'no_parties' => intval($ruleRow['no_parties']),
        'no_loud_noise' => intval($ruleRow['no_loud_noise'])
    ];
    if ($ruleRow['custom_rules']) {
        $rules['custom'] = array_filter(array_map('trim', explode(';', $ruleRow['custom_rules'])));
    }
}
$propertyData['rules'] = $rules;

// Get policies (new)
$policies = [
    'payment_policy' => 'Non-refundable',
    'payment_policy_custom' => 0,
    'refund_policy' => 'Not refundable',
    'refund_policy_custom' => 0,
    'custom_policies' => []
];
$policyResult = $conn->query("SELECT payment_policy, payment_policy_custom, refund_policy, refund_policy_custom, custom_policy_titles, custom_policy_descriptions FROM property_policies WHERE property_id = $propertyId LIMIT 1");
if ($policyRow = $policyResult->fetch_assoc()) {
    $policies['payment_policy'] = $policyRow['payment_policy'];
    $policies['payment_policy_custom'] = intval($policyRow['payment_policy_custom']);
    $policies['refund_policy'] = $policyRow['refund_policy'];
    $policies['refund_policy_custom'] = intval($policyRow['refund_policy_custom']);
    
    $titles = array_filter(array_map('trim', explode(';', $policyRow['custom_policy_titles'] ?? '')));
    $descriptions = array_filter(array_map('trim', explode(';', $policyRow['custom_policy_descriptions'] ?? '')));
    
    foreach ($titles as $idx => $title) {
        $policies['custom_policies'][] = [
            'title' => $title,
            'description' => $descriptions[$idx] ?? ''
        ];
    }
}
$propertyData['policies'] = $policies;

// Get cancellation policy (new)
$cancellation = [
    'type' => 'flexible',
    'description' => null
];
$cancelResult = $conn->query("SELECT cancellation_type, cancellation_description FROM property_cancellation WHERE property_id = $propertyId LIMIT 1");
if ($cancelRow = $cancelResult->fetch_assoc()) {
    $cancellation['type'] = $cancelRow['cancellation_type'];
    $cancellation['description'] = $cancelRow['cancellation_description'];
}
$propertyData['cancellation'] = $cancellation;

// Get rooms (new)
$rooms = [
    'bedrooms' => ['count' => 0, 'content' => null, 'items' => []],
    'bathrooms' => ['count' => 0, 'content' => null, 'items' => []],
    'halls' => ['count' => 0, 'content' => null],
    'kitchens' => ['count' => 0, 'content' => null],
    'custom' => []
];
$roomResult = $conn->query("SELECT bedrooms_count, bathrooms_count, halls_count, kitchens_count, bedrooms_content, bathrooms_content, halls_content, kitchens_content, custom_room_names, bedrooms_json, bathrooms_json FROM property_rooms WHERE property_id = $propertyId LIMIT 1");
if ($roomRow = $roomResult->fetch_assoc()) {
    // Parse JSON bedrooms if available
    $bedroomItems = [];
    if (!empty($roomRow['bedrooms_json'])) {
        $decoded = json_decode($roomRow['bedrooms_json'], true);
        if (is_array($decoded)) {
            $bedroomItems = $decoded;
        }
    }
    
    // Parse JSON bathrooms if available
    $bathroomItems = [];
    if (!empty($roomRow['bathrooms_json'])) {
        $decoded = json_decode($roomRow['bathrooms_json'], true);
        if (is_array($decoded)) {
            $bathroomItems = $decoded;
        }
    }
    
    $rooms['bedrooms'] = ['count' => intval($roomRow['bedrooms_count']), 'content' => $roomRow['bedrooms_content'], 'items' => $bedroomItems];
    $rooms['bathrooms'] = ['count' => intval($roomRow['bathrooms_count']), 'content' => $roomRow['bathrooms_content'], 'items' => $bathroomItems];
    $rooms['halls'] = ['count' => intval($roomRow['halls_count']), 'content' => $roomRow['halls_content']];
    $rooms['kitchens'] = ['count' => intval($roomRow['kitchens_count']), 'content' => $roomRow['kitchens_content']];
    if ($roomRow['custom_room_names']) {
        $rooms['custom'] = array_filter(array_map('trim', explode(';', $roomRow['custom_room_names'])));
    }
}
$propertyData['rooms'] = $rooms;

// Get minimum stay (new)
$minimumStay = 1;
$stayResult = $conn->query("SELECT minimum_stay_nights FROM property_stay_requirements WHERE property_id = $propertyId LIMIT 1");
if ($stayRow = $stayResult->fetch_assoc()) {
    $minimumStay = intval($stayRow['minimum_stay_nights']);
}
$propertyData['minimum_stay'] = $minimumStay;

// Get FAQs (new)
$faqs = [];
$faqResult = $conn->query("SELECT faq_questions, faq_answers FROM property_faqs WHERE property_id = $propertyId LIMIT 1");
if ($faqRow = $faqResult->fetch_assoc()) {
    $questions = array_filter(array_map('trim', explode(';', $faqRow['faq_questions'] ?? '')));
    $answers = array_filter(array_map('trim', explode(';', $faqRow['faq_answers'] ?? '')));
    
    foreach ($questions as $idx => $question) {
        $faqs[] = [
            'question' => $question,
            'answer' => $answers[$idx] ?? ''
        ];
    }
}
$propertyData['faqs'] = $faqs;

// Get custom amenities (new)
$customAmenities = [];
$customAmenResult = $conn->query("SELECT custom_amenity_names FROM property_custom_amenities WHERE property_id = $propertyId LIMIT 1");
if ($customAmenRow = $customAmenResult->fetch_assoc()) {
    if ($customAmenRow['custom_amenity_names']) {
        $customAmenities = array_filter(array_map('trim', explode(';', $customAmenRow['custom_amenity_names'])));
    }
}
$propertyData['custom_amenities'] = $customAmenities;

// Get seasonal pricing from extras table
$seasonalPricing = [];
$extrasResult = $conn->query("SELECT seasonal_pricing_spring, seasonal_pricing_summer, seasonal_pricing_fall, seasonal_pricing_winter FROM property_extras WHERE property_id = $propertyId LIMIT 1");
if ($extrasResult && $extrasRow = $extrasResult->fetch_assoc()) {
    $seasons = [
        'spring' => $extrasRow['seasonal_pricing_spring'],
        'summer' => $extrasRow['seasonal_pricing_summer'],
        'fall' => $extrasRow['seasonal_pricing_fall'],
        'winter' => $extrasRow['seasonal_pricing_winter']
    ];
    
    foreach ($seasons as $season_name => $price) {
        if ($price !== null && $price > 0) {
            $seasonalPricing[] = [
                'season_name' => $season_name,
                'price' => floatval($price)
            ];
        }
    }
}
$propertyData['seasonal_pricing'] = $seasonalPricing;

// Get booked dates for this property
$bookedDates = [];
$bookResult = $conn->query("SELECT check_in_date, check_out_date FROM bookings WHERE property_id = $propertyId AND status IN ('confirmed', 'completed') ORDER BY check_in_date ASC");
while ($row = $bookResult->fetch_assoc()) {
    // Generate array of all dates between check-in and check-out
    $startDate = new DateTime($row['check_in_date']);
    $endDate = new DateTime($row['check_out_date']);
    $currentDate = clone $startDate;
    
    while ($currentDate < $endDate) {
        $bookedDates[] = $currentDate->format('Y-m-d');
        $currentDate->modify('+1 day');
    }
}
$propertyData['booked_dates'] = array_values(array_unique($bookedDates));

// Save to JSON as fallback cache
PropertyJsonManager::savePropertyJson($propertyId, $propertyData, false);

sendJSON(['success' => true, 'data' => $propertyData, 'source' => 'database']);
?>
