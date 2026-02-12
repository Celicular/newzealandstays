<?php
header('Content-Type: application/json');
require_once '../config.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

// Get database connection (lazy - only when needed)
$conn = getDBConnection();
if (!$conn) {
    sendJSON(['success' => false, 'message' => 'Database connection failed']);
}

// Get JSON data
$json = file_get_contents('php://input');
$data = json_decode($json, true);

// Extract filter parameters
$distanceKm = isset($data['distance']) ? intval($data['distance']) : 100;
$searchLat = isset($data['search_lat']) ? floatval($data['search_lat']) : null;
$searchLon = isset($data['search_lon']) ? floatval($data['search_lon']) : null;
$priceMin = isset($data['price_min']) ? floatval($data['price_min']) : 0;
$priceMax = isset($data['price_max']) ? floatval($data['price_max']) : 999999;
$bedroomsMin = isset($data['bedrooms_min']) ? intval($data['bedrooms_min']) : 0;
$guestsMin = isset($data['guests_min']) ? intval($data['guests_min']) : 0;
$bathroomsMin = isset($data['bathrooms_min']) ? intval($data['bathrooms_min']) : 0;
$amenities = isset($data['amenities']) ? (array)$data['amenities'] : [];
$propertyTypes = isset($data['property_types']) ? (array)$data['property_types'] : [];
$ratingMin = isset($data['rating_min']) ? floatval($data['rating_min']) : 0;
$cancellationPolicy = isset($data['cancellation_policy']) ? $data['cancellation_policy'] : null;
$checkInDate = isset($data['check_in_date']) ? $data['check_in_date'] : null;
$checkOutDate = isset($data['check_out_date']) ? $data['check_out_date'] : null;
$filterAvailability = isset($data['filter_availability']) ? boolval($data['filter_availability']) : false;
$limitResults = isset($data['limit']) ? filter_var($data['limit'], FILTER_VALIDATE_BOOLEAN) : false;


// Build the base query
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
";

$conditions = [];
$params = [];
$types = "";

// Price filter
if ($priceMin > 0 || $priceMax < 999999) {
    $conditions[] = "(pp.base_price BETWEEN ? AND ?)";
    $params[] = $priceMin;
    $params[] = $priceMax;
    $types .= "dd";
}

// Bedrooms filter
if ($bedroomsMin > 0) {
    $conditions[] = "(pd.bedrooms >= ?)";
    $params[] = $bedroomsMin;
    $types .= "i";
}

// Guests filter
if ($guestsMin > 0) {
    $conditions[] = "(pd.guests_max >= ?)";
    $params[] = $guestsMin;
    $types .= "i";
}

// Bathrooms filter
if ($bathroomsMin > 0) {
    $conditions[] = "(pd.bathrooms >= ?)";
    $params[] = $bathroomsMin;
    $types .= "i";
}

// Property types filter
if (!empty($propertyTypes)) {
    $placeholders = implode(',', array_fill(0, count($propertyTypes), '?'));
    $conditions[] = "(p.property_type IN ($placeholders))";
    foreach ($propertyTypes as $type) {
        $params[] = $type;
        $types .= "s";
    }
}

// Cancellation policy filter
if ($cancellationPolicy) {
    $conditions[] = "(pp.cancellation_policy = ?)";
    $params[] = $cancellationPolicy;
    $types .= "s";
}

// Combine conditions
if (!empty($conditions)) {
    $query .= " AND " . implode(" AND ", $conditions);
}

$query .= " ORDER BY p.created_at DESC";


// Prepare and execute query
$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$properties = [];

// Haversine formula for distance calculation
function calculateHaversineDistance($lat1, $lon1, $lat2, $lon2) {
    $R = 6371; // Earth's radius in km
    $dLat = ($lat2 - $lat1) * (M_PI / 180);
    $dLon = ($lon2 - $lon1) * (M_PI / 180);
    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos($lat1 * (M_PI / 180)) * cos($lat2 * (M_PI / 180)) *
         sin($dLon / 2) * sin($dLon / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $R * $c;
}

while ($propertyData = $result->fetch_assoc()) {
    // Calculate distance if search coordinates provided
    $distance = null;
    $unavailableMarker = false;
    
    if ($searchLat !== null && $searchLon !== null && $propertyData['location_latitude'] && $propertyData['location_longitude']) {
        $distance = calculateHaversineDistance(
            $searchLat,
            $searchLon,
            floatval($propertyData['location_latitude']),
            floatval($propertyData['location_longitude'])
        );
        
        // Skip properties outside distance range
        if ($distance > $distanceKm) {
            continue;
        }
    }
    
    // Check availability if filter is enabled and dates are provided
    if ($filterAvailability && $checkInDate && $checkOutDate) {
        $availabilityStmt = $conn->prepare("
            SELECT COUNT(*) as booking_count 
            FROM bookings 
            WHERE property_id = ? 
            AND status IN ('confirmed', 'pending')
            AND (
                (check_in_date < ? AND check_out_date > ?)
                OR (check_in_date >= ? AND check_in_date < ?)
            )
        ");
        
        $availabilityStmt->bind_param(
            'issis',
            $propertyData['id'],
            $checkOutDate,
            $checkInDate,
            $checkInDate,
            $checkOutDate
        );
        
        $availabilityStmt->execute();
        $availResult = $availabilityStmt->get_result();
        $availData = $availResult->fetch_assoc();
        
        // Skip property if bookings conflict (don't include in results)
        if ($availData['booking_count'] > 0) {
            $availabilityStmt->close();
            continue;
        }
        
        $availabilityStmt->close();
    }
    
    // Get amenities
    $amenities_list = [];
    $amenStmt = $conn->prepare("
        SELECT a.id as amenity_id, a.name, a.icon 
        FROM amenities a 
        JOIN property_amenities pa ON a.id = pa.amenity_id 
        WHERE pa.property_id = ?
    ");
    $amenStmt->bind_param('i', $propertyData['id']);
    $amenStmt->execute();
    $amenResult = $amenStmt->get_result();
    
    while ($row = $amenResult->fetch_assoc()) {
        $amenities_list[] = $row;
    }
    $amenStmt->close();
    
    // Filter by amenities if specified
    if (!empty($amenities)) {
        $amenityIds = array_column($amenities_list, 'amenity_id');
        $hasRequiredAmenities = false;
        
        foreach ($amenities as $requiredAmenity) {
            if (in_array($requiredAmenity, $amenityIds)) {
                $hasRequiredAmenities = true;
                break;
            }
        }
        
        if (!$hasRequiredAmenities) {
            continue;
        }
    }
    
    // Get reviews and calculate rating
    $reviews = [];
    $revStmt = $conn->prepare("
        SELECT id, guest_id, guest_name, rating, comment, status, created_at 
        FROM property_reviews 
        WHERE property_id = ? AND status = 'approved' 
        ORDER BY created_at DESC
    ");
    $revStmt->bind_param('i', $propertyData['id']);
    $revStmt->execute();
    $revResult = $revStmt->get_result();
    
    $totalRating = 0;
    $reviewCount = 0;
    
    while ($row = $revResult->fetch_assoc()) {
        $reviews[] = $row;
        $totalRating += $row['rating'];
        $reviewCount++;
    }
    $revStmt->close();
    
    $avgRating = $reviewCount > 0 ? ($totalRating / $reviewCount) : 5;
    
    // Filter by minimum rating
    if ($ratingMin > 0 && $avgRating < $ratingMin) {
        continue;
    }
    
    // Get images
    $images = [];
    $imgStmt = $conn->prepare("
        SELECT id, image_url, file_name, alt_text, is_primary, image_order 
        FROM property_images 
        WHERE property_id = ? 
        ORDER BY is_primary DESC, image_order ASC LIMIT 4
    ");
    $imgStmt->bind_param('i', $propertyData['id']);
    $imgStmt->execute();
    $imgResult = $imgStmt->get_result();
    
    while ($row = $imgResult->fetch_assoc()) {
        $images[] = $row;
    }
    $imgStmt->close();
    
    // Get nearby landmarks
    $landmarks = [];
    $landmarkStmt = $conn->prepare("
        SELECT id, name, description, distance, icon_type, landmark_order 
        FROM nearby_landmarks 
        WHERE property_id = ? 
        ORDER BY landmark_order ASC LIMIT 5
    ");
    $landmarkStmt->bind_param('i', $propertyData['id']);
    $landmarkStmt->execute();
    $landmarkResult = $landmarkStmt->get_result();
    
    while ($row = $landmarkResult->fetch_assoc()) {
        $landmarks[] = $row;
    }
    $landmarkStmt->close();
    
    // Add distance to property data
    $propertyData['distance'] = $distance;
    $propertyData['rating'] = round($avgRating, 1);
    $propertyData['review_count'] = $reviewCount;
    $propertyData['reviews'] = $reviews;
    $propertyData['images'] = $images;
    $propertyData['amenities'] = $amenities_list;
    $propertyData['landmarks'] = $landmarks;
    
    $properties[] = $propertyData;
}

$stmt->close();

// Sort by distance if available
if (!empty($properties) && $searchLat !== null && $searchLon !== null) {
    usort($properties, function($a, $b) {
        return ($a['distance'] ?? 999999) - ($b['distance'] ?? 999999);
    });
}

sendJSON([
    'success' => true,
    'data' => $properties,
    'count' => count($properties),
    'filters_applied' => [
        'distance' => $distanceKm,
        'price_range' => [$priceMin, $priceMax],
        'bedrooms' => $bedroomsMin,
        'guests' => $guestsMin,
        'bathrooms' => $bathroomsMin,
        'amenities_count' => count($amenities),
        'property_types' => $propertyTypes,
        'rating_min' => $ratingMin,
        'cancellation_policy' => $cancellationPolicy
    ]
]);
