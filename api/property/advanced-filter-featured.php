<?php
header('Content-Type: application/json');
require_once '../config.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

// Get JSON data
$json = file_get_contents('php://input');
$data = json_decode($json, true);

// Extract filter parameters
$distanceKm = isset($data['distance']) ? intval($data['distance']) : 50;
$searchLat = isset($data['search_lat']) ? floatval($data['search_lat']) : null;
$searchLon = isset($data['search_lon']) ? floatval($data['search_lon']) : null;
$priceMin = isset($data['price_min']) ? floatval($data['price_min']) : 0;
$priceMax = isset($data['price_max']) ? floatval($data['price_max']) : 10000;
$bedroomsMin = isset($data['bedrooms_min']) ? intval($data['bedrooms_min']) : 0;
$guestsMin = isset($data['guests_min']) ? intval($data['guests_min']) : 0;
$bathroomsMin = isset($data['bathrooms_min']) ? intval($data['bathrooms_min']) : 0;
$minStayDays = isset($data['min_stay_days']) ? intval($data['min_stay_days']) : 0;
$amenities = isset($data['amenities']) ? (array)$data['amenities'] : [];
$propertyTypes = isset($data['property_types']) ? (array)$data['property_types'] : [];
$ratingMin = isset($data['rating_min']) ? floatval($data['rating_min']) : 0;
$cancellationPolicy = isset($data['cancellation_policy']) ? $data['cancellation_policy'] : null;
$houseRules = isset($data['house_rules']) ? (array)$data['house_rules'] : [];
$checkInDate = isset($data['check_in_date']) ? $data['check_in_date'] : null;
$checkOutDate = isset($data['check_out_date']) ? $data['check_out_date'] : null;
$filterAvailability = isset($data['filter_availability']) ? boolval($data['filter_availability']) : false;

$properties = [];
$cacheFile = __DIR__ . '/../../cache/featured_properties.json';

// Try to load from cache first
if (file_exists($cacheFile)) {
    $cacheData = json_decode(file_get_contents($cacheFile), true);
    
    // Check if cache is still valid
    $currentTime = time();
    $cacheExpires = isset($cacheData['expires']) ? intval($cacheData['expires']) : 0;
    
    if ($currentTime < $cacheExpires && isset($cacheData['data']) && is_array($cacheData['data'])) {
        // Cache is valid, filter the cached data
        $properties = filterProperties($cacheData['data'], $distanceKm, $searchLat, $searchLon, $priceMin, $priceMax, $bedroomsMin, $guestsMin, $bathroomsMin, $minStayDays, $amenities, $propertyTypes, $ratingMin, $cancellationPolicy, $houseRules, $checkInDate, $checkOutDate, $filterAvailability);
    } else {
        // Cache expired, fall back to database
        $properties = loadFromDatabase($distanceKm, $searchLat, $searchLon, $priceMin, $priceMax, $bedroomsMin, $guestsMin, $bathroomsMin, $minStayDays, $amenities, $propertyTypes, $ratingMin, $cancellationPolicy, $houseRules, $checkInDate, $checkOutDate, $filterAvailability);
    }
} else {
    // No cache file, use database
    $properties = loadFromDatabase($distanceKm, $searchLat, $searchLon, $priceMin, $priceMax, $bedroomsMin, $guestsMin, $bathroomsMin, $minStayDays, $amenities, $propertyTypes, $ratingMin, $cancellationPolicy, $houseRules, $checkInDate, $checkOutDate, $filterAvailability);
}

// Sort by distance if coordinates provided
if (!empty($properties) && $searchLat !== null && $searchLon !== null) {
    usort($properties, function($a, $b) {
        return ($a['distance'] ?? 999999) - ($b['distance'] ?? 999999);
    });
}

// Generate counts for filter options
function generateFilterCounts($allProperties, $searchLat, $searchLon, $distanceKm) {
    $counts = [
        'bedrooms' => [],
        'bathrooms' => [],
        'guests' => [],
        'ratings' => [],
        'property_types' => [],
        'cancellation_policies' => [],
        'amenities' => []
    ];
    
    foreach ($allProperties as $prop) {
        // Bedrooms count
        $bedrooms = intval($prop['bedrooms'] ?? 0);
        $counts['bedrooms'][$bedrooms] = ($counts['bedrooms'][$bedrooms] ?? 0) + 1;
        
        // Bathrooms count
        $bathrooms = intval($prop['bathrooms'] ?? 0);
        $counts['bathrooms'][$bathrooms] = ($counts['bathrooms'][$bathrooms] ?? 0) + 1;
        
        // Guests count
        $guests = intval($prop['guests_max'] ?? 0);
        if ($guests >= 2 && $guests <= 4) {
            $counts['guests']['2-4'] = ($counts['guests']['2-4'] ?? 0) + 1;
        } elseif ($guests > 4) {
            $counts['guests']['5+'] = ($counts['guests']['5+'] ?? 0) + 1;
        }
        
        // Rating count
        $rating = isset($prop['rating']) ? round($prop['rating']) : 5;
        $counts['ratings'][$rating] = ($counts['ratings'][$rating] ?? 0) + 1;
        
        // Property type count
        $propType = trim($prop['property_type'] ?? 'Other');
        $counts['property_types'][$propType] = ($counts['property_types'][$propType] ?? 0) + 1;
        
        // Cancellation policy count
        $policy = $prop['cancellation_policy'] ?? 'Moderate';
        $counts['cancellation_policies'][$policy] = ($counts['cancellation_policies'][$policy] ?? 0) + 1;
        
        // Amenities count
        if (isset($prop['amenities']) && is_array($prop['amenities'])) {
            foreach ($prop['amenities'] as $amenity) {
                $amenityId = isset($amenity['id']) ? $amenity['id'] : (is_numeric($amenity) ? $amenity : null);
                if ($amenityId) {
                    $counts['amenities'][$amenityId] = ($counts['amenities'][$amenityId] ?? 0) + 1;
                }
            }
        }
    }
    
    return $counts;
}

// Calculate counts for all properties before filtering
$allPropertiesForCounts = [];
if (file_exists($cacheFile)) {
    $cacheData = json_decode(file_get_contents($cacheFile), true);
    if (isset($cacheData['data']) && is_array($cacheData['data'])) {
        $allPropertiesForCounts = $cacheData['data'];
    }
}
if (empty($allPropertiesForCounts)) {
    $allPropertiesForCounts = loadFromDatabase($distanceKm, $searchLat, $searchLon, 0, 10000, 0, 0, 0, 0, [], [], 0, null, [], null, null, false);
}

$filterCounts = generateFilterCounts($allPropertiesForCounts, $searchLat, $searchLon, $distanceKm);

sendJSON([
    'success' => true,
    'data' => $properties,
    'count' => count($properties),
    'filter_counts' => $filterCounts,
    'filters_applied' => [
        'distance' => $distanceKm,
        'price_range' => [$priceMin, $priceMax],
        'bedrooms' => $bedroomsMin,
        'guests' => $guestsMin,
        'bathrooms' => $bathroomsMin,
        'min_stay_days' => $minStayDays,
        'amenities_count' => count($amenities),
        'property_types' => $propertyTypes,
        'rating_min' => $ratingMin,
        'cancellation_policy' => $cancellationPolicy,
        'house_rules' => $houseRules
    ],
    'source' => isset($cacheData) && $currentTime < $cacheExpires ? 'cache' : 'database'
]);

// Filter cached properties in memory
function filterProperties($properties, $distanceKm, $searchLat, $searchLon, $priceMin, $priceMax, $bedroomsMin, $guestsMin, $bathroomsMin, $minStayDays, $amenities, $propertyTypes, $ratingMin, $cancellationPolicy, $houseRules, $checkInDate, $checkOutDate, $filterAvailability) {
    $filtered = [];
    
    foreach ($properties as $prop) {
        // Skip properties that don't match filters
        if (!matchesFilters($prop, $distanceKm, $searchLat, $searchLon, $priceMin, $priceMax, $bedroomsMin, $guestsMin, $bathroomsMin, $minStayDays, $amenities, $propertyTypes, $ratingMin, $cancellationPolicy, $houseRules, $checkInDate, $checkOutDate, $filterAvailability)) {
            continue;
        }
        
        // Calculate distance if search coordinates provided
        $distance = null;
        if ($searchLat !== null && $searchLon !== null && isset($prop['location_latitude']) && isset($prop['location_longitude'])) {
            $distance = calculateHaversineDistance(
                $searchLat,
                $searchLon,
                floatval($prop['location_latitude']),
                floatval($prop['location_longitude'])
            );
            $prop['distance'] = $distance;
        }
        
        // Calculate average rating from reviews
        $avgRating = 5;
        if (isset($prop['reviews']) && is_array($prop['reviews']) && count($prop['reviews']) > 0) {
            $totalRating = 0;
            foreach ($prop['reviews'] as $review) {
                $totalRating += floatval($review['rating']);
            }
            $avgRating = round($totalRating / count($prop['reviews']), 1);
        }
        
        $prop['rating'] = $avgRating;
        $prop['review_count'] = isset($prop['reviews']) ? count($prop['reviews']) : 0;
        
        $filtered[] = $prop;
    }
    
    return $filtered;
}

// Check if property matches all filters
function matchesFilters($prop, $distanceKm, $searchLat, $searchLon, $priceMin, $priceMax, $bedroomsMin, $guestsMin, $bathroomsMin, $minStayDays, $amenities, $propertyTypes, $ratingMin, $cancellationPolicy, $houseRules, $checkInDate, $checkOutDate, $filterAvailability) {
    // Price filter
    $price = floatval($prop['base_price'] ?? 0);
    if ($price < $priceMin || $price > $priceMax) {
        return false;
    }
    
    // Bedrooms filter
    if ($bedroomsMin > 0 && intval($prop['bedrooms'] ?? 0) < $bedroomsMin) {
        return false;
    }
    
    // Guests filter
    if ($guestsMin > 0 && intval($prop['guests_max'] ?? 0) < $guestsMin) {
        return false;
    }
    
    // Bathrooms filter
    if ($bathroomsMin > 0 && intval($prop['bathrooms'] ?? 0) < $bathroomsMin) {
        return false;
    }
    
    // Property type filter
    if (!empty($propertyTypes)) {
        $propType = trim($prop['property_type'] ?? '');
        $hasType = false;
        foreach ($propertyTypes as $type) {
            if (strtolower($propType) === strtolower($type)) {
                $hasType = true;
                break;
            }
        }
        if (!$hasType) {
            return false;
        }
    }
    
    // Cancellation policy filter
    if ($cancellationPolicy) {
        if (strtolower($prop['cancellation_policy'] ?? '') !== strtolower($cancellationPolicy)) {
            return false;
        }
    }
    
    // Amenities filter (must have at least one of the selected amenities)
    if (!empty($amenities)) {
        $propAmenities = isset($prop['amenities']) ? $prop['amenities'] : [];
        $amenityIds = array_column($propAmenities, 'amenity_id');
        $hasAmenity = false;
        
        foreach ($amenities as $reqAmenity) {
            if (in_array($reqAmenity, $amenityIds)) {
                $hasAmenity = true;
                break;
            }
        }
        
        if (!$hasAmenity) {
            return false;
        }
    }
    
    // House rules filter (property must have at least one selected rule)
    if (!empty($houseRules)) {
        $propRules = strtolower($prop['house_rules'] ?? '');
        $hasRule = false;
        
        foreach ($houseRules as $rule) {
            $ruleCheck = strtolower($rule);
            if (strpos($propRules, $ruleCheck) !== false) {
                $hasRule = true;
                break;
            }
        }
        
        if (!$hasRule) {
            return false;
        }
    }
    
    // Rating filter
    $avgRating = 5;
    if (isset($prop['reviews']) && is_array($prop['reviews']) && count($prop['reviews']) > 0) {
        $totalRating = 0;
        foreach ($prop['reviews'] as $review) {
            $totalRating += floatval($review['rating']);
        }
        $avgRating = round($totalRating / count($prop['reviews']), 1);
    }
    
    if ($ratingMin > 0 && $avgRating < $ratingMin) {
        return false;
    }
    
    // Distance filter
    if ($searchLat !== null && $searchLon !== null && isset($prop['location_latitude']) && isset($prop['location_longitude'])) {
        $distance = calculateHaversineDistance(
            $searchLat,
            $searchLon,
            floatval($prop['location_latitude']),
            floatval($prop['location_longitude'])
        );
        
        if ($distance > $distanceKm) {
            return false;
        }
    }
    
    return true;
}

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

// Load from database (fallback)
function loadFromDatabase($distanceKm, $searchLat, $searchLon, $priceMin, $priceMax, $bedroomsMin, $guestsMin, $bathroomsMin, $minStayDays, $amenities, $propertyTypes, $ratingMin, $cancellationPolicy, $houseRules, $checkInDate, $checkOutDate, $filterAvailability) {
    $conn = getDBConnection();
    if (!$conn) {
        return [];
    }
    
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
    if ($priceMin > 0 || $priceMax < 10000) {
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
    
    while ($propertyData = $result->fetch_assoc()) {
        // Calculate distance if search coordinates provided
        $distance = null;
        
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
        
        // Add data to property
        $propertyData['distance'] = $distance;
        $propertyData['rating'] = round($avgRating, 1);
        $propertyData['review_count'] = $reviewCount;
        $propertyData['reviews'] = $reviews;
        $propertyData['images'] = $images;
        $propertyData['amenities'] = $amenities_list;
        
        $properties[] = $propertyData;
    }
    
    $stmt->close();
    return $properties;
}
?>
