<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (empty($query) || strlen($query) < 2) {
    http_response_code(400);
    echo json_encode(['error' => 'Query must be at least 2 characters']);
    exit;
}

try {
    // Call Nominatim API from server side (no CORS issues)
    $url = 'https://nominatim.openstreetmap.org/search?' . http_build_query([
        'q' => $query,
        'format' => 'json',
        'limit' => 5,
        'addressdetails' => 1
    ]);

    // Add User-Agent header as required by Nominatim
    $context = stream_context_create([
        'http' => [
            'header' => "User-Agent: RelyOnUs-PropertySearch/1.0\r\n"
        ]
    ]);

    $response = @file_get_contents($url, false, $context);

    if ($response === false) {
        http_response_code(503);
        echo json_encode(['error' => 'Unable to search locations']);
        exit;
    }

    $results = json_decode($response, true);

    if (!is_array($results)) {
        echo json_encode([]);
        exit;
    }

    // Filter and format results
    $filtered = array_map(function($result) {
        return [
            'lat' => $result['lat'] ?? null,
            'lon' => $result['lon'] ?? null,
            'name' => $result['name'] ?? $result['display_name'] ?? 'Unknown',
            'address' => $result['display_name'] ?? ''
        ];
    }, $results);

    echo json_encode($filtered);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>
