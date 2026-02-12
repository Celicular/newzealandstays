<?php
/**
 * Reverse Geocoding Endpoint
 * Converts latitude/longitude to address using Nominatim API
 * Called from server-side to avoid CORS issues
 */

header('Content-Type: application/json');

try {
    // Get latitude and longitude from request
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['latitude']) || !isset($input['longitude'])) {
        throw new Exception("Missing latitude or longitude");
    }
    
    $latitude = floatval($input['latitude']);
    $longitude = floatval($input['longitude']);
    
    // Validate coordinates
    if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
        throw new Exception("Invalid coordinates");
    }
    
    // Call Nominatim API using cURL
    $url = "https://nominatim.openstreetmap.org/reverse?format=json&lat={$latitude}&lon={$longitude}";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_USERAGENT, 'BHR-Property-Import/1.0');
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        throw new Exception("cURL error: " . $error);
    }
    
    if ($httpCode !== 200) {
        throw new Exception("Nominatim API returned HTTP {$httpCode}");
    }
    
    $data = json_decode($response, true);
    
    if (!$data) {
        throw new Exception("Invalid response from Nominatim API");
    }
    
    // Extract address components
    $address = $data['address'] ?? [];
    $displayName = $data['display_name'] ?? '';
    
    // Extract city name from various address fields
    $city = $address['city'] ?? 
            $address['town'] ?? 
            $address['village'] ?? 
            $address['county'] ?? 
            $address['state'] ?? 
            '';
    
    // Return success response
    echo json_encode([
        'success' => true,
        'data' => [
            'full_address' => $displayName,
            'city' => $city,
            'address' => $address,
            'latitude' => $latitude,
            'longitude' => $longitude
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
