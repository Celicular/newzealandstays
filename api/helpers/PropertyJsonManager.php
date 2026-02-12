<?php


/**
 * PropertyJsonManager
 * 
 * Manages JSON file caching for property data.
 * Provides methods to:
 * - Load properties from JSON (with fallback to DB)
 * - Save properties to JSON
 * - Update specific property fields in JSON
 * - Delete property JSON files
 * - Build complete property objects from database
 */

class PropertyJsonManager {
    
    // Base path for property JSON files
    private static $propertiesDir = __DIR__ . '/../../properties';
    
    /**
     * Get the JSON file path for a property
     * 
     * @param int $propertyId
     * @return string Path to JSON file
     */
    private static function getJsonPath($propertyId) {
        return self::$propertiesDir . '/property_' . intval($propertyId) . '.json';
    }
    
    /**
     * Ensure properties directory exists
     */
    private static function ensureDirectory() {
        if (!is_dir(self::$propertiesDir)) {
            mkdir(self::$propertiesDir, 0755, true);
        }
    }
    
    /**
     * Load property from JSON file
     * 
     * @param int $propertyId
     * @return array|null Property data or null if not found
     */
    public static function loadPropertyJson($propertyId) {
        $filePath = self::getJsonPath($propertyId);
        
        if (!file_exists($filePath)) {
            return null;
        }
        
        try {
            $content = file_get_contents($filePath);
            if ($content === false) {
                return null;
            }
            
            $data = json_decode($content, true);
            if (!is_array($data)) {
                return null;
            }
            
            return $data;
        } catch (Exception $e) {
            error_log("Error loading property JSON {$propertyId}: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Save complete property object to JSON file
     * 
     * @param int $propertyId
     * @param array $data Complete property data
     * @return bool Success
     */
public static function savePropertyJson($propertyId, $data, bool $embed = false)
{
    self::ensureDirectory();

    $filePath = self::getJsonPath($propertyId);

    // Add metadata
    $data['cache_metadata'] = [
        'synced_at' => date('Y-m-d\TH:i:s\Z'),
        'version'   => 1
    ];

    try {
        $fp = fopen($filePath, 'w');
        if ($fp === false) {
            error_log("Failed to open JSON file for writing: {$filePath}");
            return false;
        }

        if (!flock($fp, LOCK_EX)) {
            error_log("Failed to acquire lock on JSON file: {$filePath}");
            fclose($fp);
            return false;
        }

        $json = json_encode(
            $data,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        if ($json === false) {
            error_log("Failed to encode property to JSON: " . json_last_error_msg());
            flock($fp, LOCK_UN);
            fclose($fp);
            return false;
        }

        fwrite($fp, $json);
        flock($fp, LOCK_UN);
        fclose($fp);

    } catch (Throwable $e) {
        error_log("Error saving property JSON {$propertyId}: " . $e->getMessage());
        return false;
    }

    /* ===============================
       AUTO-EMBED PROPERTY (OPTIONAL)
       =============================== */

    return true;
}
    /**
     * Update specific fields in property JSON
     * Loads existing JSON, merges updates, and saves back
     * 
     * @param int $propertyId
     * @param array $updates Fields to update (e.g., ['amenities' => [...], 'reviews' => [...]])
     * @return bool Success
     */
    public static function updatePropertyJson($propertyId, $updates) {
        // Try to load existing JSON
        $propertyData = self::loadPropertyJson($propertyId);
        
        if (!is_array($propertyData)) {
            // If JSON doesn't exist, we can't update - would need full DB fetch
            // This shouldn't happen in normal flow since we create/populate on write
            error_log("Cannot update property JSON {$propertyId}: JSON file not found");
            return false;
        }
        
        // Merge updates into existing data
        foreach ($updates as $key => $value) {
            $propertyData[$key] = $value;
        }
        
        // Update metadata
        $propertyData['cache_metadata'] = [
            'synced_at' => date('Y-m-d\TH:i:s\Z'),
            'version' => $propertyData['cache_metadata']['version'] ?? 1
        ];
        
        // Save updated JSON
        return self::savePropertyJson($propertyId, $propertyData);
    }
    
    /**
     * Delete property JSON file
     * 
     * @param int $propertyId
     * @return bool Success
     */
    public static function deletePropertyJson($propertyId) {
        $filePath = self::getJsonPath($propertyId);
        
        if (!file_exists($filePath)) {
            return true; // Already deleted
        }
        
        try {
            if (unlink($filePath)) {
                return true;
            } else {
                error_log("Failed to delete property JSON file: {$filePath}");
                return false;
            }
        } catch (Exception $e) {
            error_log("Error deleting property JSON {$propertyId}: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Helper: Parse delimited string into array
     * @param string $str Delimited string
     * @param string $delimiter Default ';'
     * @return array Array of trimmed values
     */
    private static function parseDelimitedString($str, $delimiter = ';') {
        if (empty($str)) {
            return [];
        }
        $items = explode($delimiter, $str);
        return array_filter(array_map('trim', $items));
    }
    
    /**
     * Helper: Join array into delimited string
     * @param array $arr Array to join
     * @param string $delimiter Default ';'
     * @return string Delimited string
     */
    private static function joinDelimitedString($arr, $delimiter = ';') {
        if (empty($arr)) {
            return '';
        }
        return implode($delimiter, array_map('trim', $arr));
    }

    /**
     * Helper: Parse custom prices from delimited strings
     * @param string $names Pipe-delimited custom price names
     * @param string $values Pipe-delimited custom price values
     * @return array Array of custom price objects
     */
    private static function parseCustomPrices($names, $values) {
        if (empty($names) || empty($values)) {
            return [];
        }
        
        $nameArray = array_filter(array_map('trim', explode('|', $names)));
        $valueArray = array_filter(array_map(function($v) { return floatval($v); }, explode('|', $values)));
        
        $customPrices = [];
        foreach ($nameArray as $idx => $name) {
            if (isset($valueArray[$idx]) && $valueArray[$idx] > 0) {
                $customPrices[] = [
                    'name' => $name,
                    'value' => floatval($valueArray[$idx])
                ];
            }
        }
        
        return $customPrices;
    }

    /**
     * Fetch complete property data from database and return as formatted array
     * Used after property creation/update to build the full JSON structure
     * 
     * @param int $propertyId
     * @param mysqli $conn Database connection
     * @return array|null Complete property data ready for JSON
     */
    public static function getPropertyComplete($propertyId, $conn) {
        global $conn;
        
        if (!isset($conn)) {
            error_log("Database connection not available");
            return null;
        }
        
        // Get main property data
        $query = "
            SELECT 
                p.id, p.host_id, p.title, p.description, p.house_rules, p.property_type, 
                p.status, p.is_disabled, p.created_at, p.updated_at,
                pd.bedrooms, pd.bathrooms, pd.guests_max, pd.location_city, pd.location_address, 
                pd.location_description, pd.location_latitude, pd.location_longitude, 
                pd.check_in_time, pd.check_out_time,
                pp.base_price, pp.currency, pp.weekly_discount, pp.monthly_discount, pp.cancellation_policy,
                pp.custom_price_names, pp.custom_price_values,
                u.full_name as host_name, u.email as host_email, u.phone as host_phone, u.bio as host_bio
            FROM properties p
            LEFT JOIN property_details pd ON p.id = pd.property_id
            LEFT JOIN property_pricing pp ON p.id = pp.property_id
            LEFT JOIN users u ON p.host_id = u.id
            WHERE p.id = ?
        ";
        
        $stmt = $conn->prepare($query);
        if (!$stmt) {
            error_log("Database prepare error: " . $conn->error);
            return null;
        }
        
        $stmt->bind_param('i', $propertyId);
        $stmt->execute();
        $propertyData = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if (!$propertyData) {
            return null;
        }
        
        // Build structured array
        $property = [
            'id' => intval($propertyData['id']),
            'host_id' => intval($propertyData['host_id']),
            'host_name' => $propertyData['host_name'],
            'host_email' => $propertyData['host_email'],
            'host_phone' => $propertyData['host_phone'],
            'host_bio' => $propertyData['host_bio'],
            'title' => $propertyData['title'],
            'description' => $propertyData['description'],
            'house_rules' => $propertyData['house_rules'],
            'property_type' => $propertyData['property_type'],
            'status' => $propertyData['status'],
            'is_disabled' => intval($propertyData['is_disabled'] ?? 0),
            'created_at' => $propertyData['created_at'],
            'updated_at' => $propertyData['updated_at'],
            
            'details' => [
                'bedrooms' => intval($propertyData['bedrooms'] ?? 1),
                'bathrooms' => intval($propertyData['bathrooms'] ?? 1),
                'guests_max' => intval($propertyData['guests_max'] ?? 2),
                'location_city' => $propertyData['location_city'],
                'location_address' => $propertyData['location_address'],
                'location_description' => $propertyData['location_description'],
                'location_latitude' => floatval($propertyData['location_latitude'] ?? 0),
                'location_longitude' => floatval($propertyData['location_longitude'] ?? 0),
                'check_in_time' => $propertyData['check_in_time'] ?? '14:00',
                'check_out_time' => $propertyData['check_out_time'] ?? '11:00'
            ],
            
            'pricing' => [
                'base_price' => floatval($propertyData['base_price'] ?? 0),
                'currency' => $propertyData['currency'] ?? 'USD',
                'weekly_discount' => intval($propertyData['weekly_discount'] ?? 0),
                'monthly_discount' => intval($propertyData['monthly_discount'] ?? 0),
                'cancellation_policy' => $propertyData['cancellation_policy'] ?? 'flexible',
                'custom_prices' => self::parseCustomPrices($propertyData['custom_price_names'] ?? '', $propertyData['custom_price_values'] ?? '')
            ]
        ];
        
        // Get images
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
        $property['images'] = $images;
        
        // Get amenities
        $stmt = $conn->prepare("SELECT a.id as amenity_id, a.name, a.icon FROM amenities a JOIN property_amenities pa ON a.id = pa.amenity_id WHERE pa.property_id = ? ORDER BY a.name ASC");
        $stmt->bind_param('i', $propertyId);
        $stmt->execute();
        $amenities = [];
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $amenities[] = [
                'amenity_id' => intval($row['amenity_id']),
                'name' => $row['name'],
                'icon' => $row['icon']
            ];
        }
        $stmt->close();
        $property['amenities'] = $amenities;
        
        // Get highlights
        $stmt = $conn->prepare("SELECT id, title, description, icon_type, highlight_order FROM property_highlights WHERE property_id = ? ORDER BY highlight_order ASC");
        $stmt->bind_param('i', $propertyId);
        $stmt->execute();
        $highlights = [];
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $highlights[] = [
                'id' => intval($row['id']),
                'title' => $row['title'],
                'description' => $row['description'],
                'icon_type' => $row['icon_type'],
                'highlight_order' => intval($row['highlight_order'])
            ];
        }
        $stmt->close();
        $property['highlights'] = $highlights;
        
        // Get landmarks
        $stmt = $conn->prepare("SELECT id, name, description, distance, icon_type, landmark_order FROM nearby_landmarks WHERE property_id = ? ORDER BY landmark_order ASC");
        $stmt->bind_param('i', $propertyId);
        $stmt->execute();
        $landmarks = [];
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $landmarks[] = [
                'id' => intval($row['id']),
                'name' => $row['name'],
                'description' => $row['description'],
                'distance' => $row['distance'],
                'icon_type' => $row['icon_type'],
                'landmark_order' => intval($row['landmark_order'])
            ];
        }
        $stmt->close();
        $property['landmarks'] = $landmarks;
        
        // Get reviews
        $stmt = $conn->prepare("SELECT id, guest_id, guest_name, rating, comment, status, created_at FROM property_reviews WHERE property_id = ? ORDER BY created_at DESC");
        $stmt->bind_param('i', $propertyId);
        $stmt->execute();
        $reviews = [];
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $reviews[] = [
                'id' => intval($row['id']),
                'guest_id' => intval($row['guest_id']),
                'guest_name' => $row['guest_name'],
                'rating' => intval($row['rating']),
                'comment' => $row['comment'],
                'status' => $row['status'],
                'created_at' => $row['created_at']
            ];
        }
        $stmt->close();
        $property['reviews'] = $reviews;
        
        // Get extras
        $stmt = $conn->prepare("SELECT * FROM property_extras WHERE property_id = ?");
        $stmt->bind_param('i', $propertyId);
        $stmt->execute();
        $extras = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if ($extras) {
            $property['extras'] = [
                'video_url_1' => $extras['video_url_1'],
                'video_url_2' => $extras['video_url_2'],
                'video_file_name_1' => $extras['video_file_name_1'],
                'video_file_name_2' => $extras['video_file_name_2'],
                'seasonal_pricing_spring' => floatval($extras['seasonal_pricing_spring'] ?? 0),
                'seasonal_pricing_summer' => floatval($extras['seasonal_pricing_summer'] ?? 0),
                'seasonal_pricing_fall' => floatval($extras['seasonal_pricing_fall'] ?? 0),
                'seasonal_pricing_winter' => floatval($extras['seasonal_pricing_winter'] ?? 0),
                'near_beach' => intval($extras['near_beach'] ?? 0),
                'near_lake' => intval($extras['near_lake'] ?? 0),
                'near_mountain' => intval($extras['near_mountain'] ?? 0)
            ];
        } else {
            $property['extras'] = [
                'video_url_1' => null,
                'video_url_2' => null,
                'video_file_name_1' => null,
                'video_file_name_2' => null,
                'seasonal_pricing_spring' => 0,
                'seasonal_pricing_summer' => 0,
                'seasonal_pricing_fall' => 0,
                'seasonal_pricing_winter' => 0,
                'near_beach' => 0,
                'near_lake' => 0,
                'near_mountain' => 0
            ];
        }
        
        // Get booked dates from confirmed/completed bookings
        $stmt = $conn->prepare("SELECT check_in_date, check_out_date FROM bookings WHERE property_id = ? AND status IN ('confirmed', 'completed') ORDER BY check_in_date ASC");
        $stmt->bind_param('i', $propertyId);
        $stmt->execute();
        $bookedDates = [];
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            // Generate all dates between check-in and check-out
            $startDate = new DateTime($row['check_in_date']);
            $endDate = new DateTime($row['check_out_date']);
            $currentDate = clone $startDate;
            
            while ($currentDate < $endDate) {
                $bookedDates[] = $currentDate->format('Y-m-d');
                $currentDate->modify('+1 day');
            }
        }
        $stmt->close();
        $property['booked_dates'] = array_values(array_unique($bookedDates));
        
        // Get house rules (structured)
        $stmt = $conn->prepare("SELECT pets_allowed, no_smoking, no_parties, no_loud_noise, no_unregistered_guests, custom_rules FROM property_rules WHERE property_id = ?");
        $stmt->bind_param('i', $propertyId);
        $stmt->execute();
        $rulesData = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if ($rulesData) {
            $property['rules'] = [
                'predefined' => [
                    'pets_allowed' => intval($rulesData['pets_allowed']),
                    'no_smoking' => intval($rulesData['no_smoking']),
                    'no_parties' => intval($rulesData['no_parties']),
                    'no_loud_noise' => intval($rulesData['no_loud_noise']),
                    'no_unregistered_guests' => intval($rulesData['no_unregistered_guests'])
                ],
                'custom' => self::parseDelimitedString($rulesData['custom_rules'])
            ];
        } else {
            $property['rules'] = [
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
            $customTitles = self::parseDelimitedString($policiesData['custom_policy_titles']);
            $customDescriptions = self::parseDelimitedString($policiesData['custom_policy_descriptions']);
            $customPolicies = [];
            foreach ($customTitles as $idx => $title) {
                $customPolicies[] = [
                    'title' => $title,
                    'description' => $customDescriptions[$idx] ?? ''
                ];
            }
            $property['policies'] = [
                'payment_policy' => $policiesData['payment_policy'],
                'payment_policy_custom' => intval($policiesData['payment_policy_custom']),
                'refund_policy' => $policiesData['refund_policy'],
                'refund_policy_custom' => intval($policiesData['refund_policy_custom']),
                'custom_policies' => $customPolicies
            ];
        } else {
            $property['policies'] = [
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
            $property['cancellation'] = [
                'type' => $cancellationData['cancellation_type'] ?? 'flexible',
                'description' => $cancellationData['cancellation_description']
            ];
        } else {
            $property['cancellation'] = [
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
            // Parse dynamic bedroom and bathroom JSON data
            $bedroomsItems = json_decode($roomsData['bedrooms_json'] ?? '[]', true) ?: [];
            $bathroomsItems = json_decode($roomsData['bathrooms_json'] ?? '[]', true) ?: [];
            
            $property['rooms'] = [
                'bedrooms' => [
                    'count' => intval($roomsData['bedrooms_count']),
                    'content' => $roomsData['bedrooms_content'],
                    'items' => $bedroomsItems
                ],
                'bathrooms' => [
                    'count' => intval($roomsData['bathrooms_count']),
                    'content' => $roomsData['bathrooms_content'],
                    'items' => $bathroomsItems
                ],
                'halls' => [
                    'count' => intval($roomsData['halls_count']),
                    'content' => $roomsData['halls_content'],
                    'description' => $roomsData['halls_content']
                ],
                'kitchens' => [
                    'count' => intval($roomsData['kitchens_count']),
                    'content' => $roomsData['kitchens_content'],
                    'description' => $roomsData['kitchens_content']
                ],
                'custom' => self::parseDelimitedString($roomsData['custom_room_names'])
            ];
        } else {
            $property['rooms'] = [
                'bedrooms' => ['count' => 0, 'content' => null, 'items' => []],
                'bathrooms' => ['count' => 0, 'content' => null, 'items' => []],
                'halls' => ['count' => 0, 'content' => null, 'description' => null],
                'kitchens' => ['count' => 0, 'content' => null, 'description' => null],
                'custom' => []
            ];
        }
        
        // Get minimum stay
        $stmt = $conn->prepare("SELECT minimum_stay_nights FROM property_stay_requirements WHERE property_id = ?");
        $stmt->bind_param('i', $propertyId);
        $stmt->execute();
        $stayData = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        $property['minimum_stay'] = $stayData ? intval($stayData['minimum_stay_nights']) : 1;
        
        // Get FAQs
        $stmt = $conn->prepare("SELECT faq_questions, faq_answers FROM property_faqs WHERE property_id = ?");
        $stmt->bind_param('i', $propertyId);
        $stmt->execute();
        $faqData = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        if ($faqData) {
            $questions = self::parseDelimitedString($faqData['faq_questions']);
            $answers = self::parseDelimitedString($faqData['faq_answers']);
            $faqs = [];
            foreach ($questions as $idx => $question) {
                $faqs[] = [
                    'question' => $question,
                    'answer' => $answers[$idx] ?? ''
                ];
            }
            $property['faqs'] = $faqs;
        } else {
            $property['faqs'] = [];
        }
        
        // Get custom amenities
        $stmt = $conn->prepare("SELECT custom_amenity_names FROM property_custom_amenities WHERE property_id = ?");
        $stmt->bind_param('i', $propertyId);
        $stmt->execute();
        $customAmenitiesData = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        
        $property['custom_amenities'] = $customAmenitiesData ? self::parseDelimitedString($customAmenitiesData['custom_amenity_names']) : [];
        
        return $property;
    }
    
    /**
     * Flatten nested JSON structure to match database format
     * Converts nested fields back to flat structure for backward compatibility
     * 
     * @param array $jsonData The nested property data from JSON
     * @return array Flattened property data matching database format
     */
    public static function flattenPropertyJson($jsonData) {
        if (!is_array($jsonData)) {
            return $jsonData;
        }
        
        $flattened = $jsonData;
        
        // Flatten details if present
        if (isset($jsonData['details']) && is_array($jsonData['details'])) {
            foreach ($jsonData['details'] as $key => $value) {
                $flattened[$key] = $value;
            }
        }
        
        // Flatten pricing if present, but preserve the original pricing object
        if (isset($jsonData['pricing']) && is_array($jsonData['pricing'])) {
            foreach ($jsonData['pricing'] as $key => $value) {
                $flattened[$key] = $value;
            }
            // Keep the pricing object intact for custom_prices access
            $flattened['pricing'] = $jsonData['pricing'];
        }
        
        // Flatten rules if present
        if (isset($jsonData['rules']) && is_array($jsonData['rules'])) {
            if (isset($jsonData['rules']['predefined'])) {
                $flattened['rules_predefined'] = $jsonData['rules']['predefined'];
            }
            if (isset($jsonData['rules']['custom'])) {
                $flattened['rules_custom'] = $jsonData['rules']['custom'];
            }
        }
        
        // Flatten policies if present
        if (isset($jsonData['policies']) && is_array($jsonData['policies'])) {
            $flattened['policies'] = $jsonData['policies'];
        }
        
        // Flatten cancellation if present
        if (isset($jsonData['cancellation']) && is_array($jsonData['cancellation'])) {
            $flattened['cancellation'] = $jsonData['cancellation'];
        }
        
        // Flatten rooms if present
        if (isset($jsonData['rooms']) && is_array($jsonData['rooms'])) {
            $flattened['rooms'] = $jsonData['rooms'];
        }
        
        // Add minimum_stay if present
        if (isset($jsonData['minimum_stay'])) {
            $flattened['minimum_stay'] = $jsonData['minimum_stay'];
        }
        
        // Add FAQs if present
        if (isset($jsonData['faqs'])) {
            $flattened['faqs'] = $jsonData['faqs'];
        }
        
        // Add custom amenities if present
        if (isset($jsonData['custom_amenities'])) {
            $flattened['custom_amenities'] = $jsonData['custom_amenities'];
        }
        
        // Preserve booked_dates if present
        if (isset($jsonData['booked_dates'])) {
            $flattened['booked_dates'] = $jsonData['booked_dates'];
        }
        
        // Preserve host information if present
        if (isset($jsonData['host_name'])) {
            $flattened['host_name'] = $jsonData['host_name'];
        }
        if (isset($jsonData['host_email'])) {
            $flattened['host_email'] = $jsonData['host_email'];
        }
        if (isset($jsonData['host_phone'])) {
            $flattened['host_phone'] = $jsonData['host_phone'];
        }
        if (isset($jsonData['host_bio'])) {
            $flattened['host_bio'] = $jsonData['host_bio'];
        }
        
        // Remove nested structures from flattened copy (but keep pricing for custom_prices)
        unset($flattened['details']);
        
        return $flattened;
    }
}
?>
