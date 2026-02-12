<?php
/**
 * Events API - List published events
 * Returns all published events ordered by date
 * Implements JSON-first caching strategy - serves cached data if DB unavailable
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../helpers/EventJsonManager.php';

try {
    // Try to get cached published events first
    $cachedEvents = EventJsonManager::getPublishedEventsCache();
    if ($cachedEvents !== null && is_array($cachedEvents)) {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'data' => $cachedEvents,
            'count' => count($cachedEvents),
            'source' => 'cache'
        ]);
        exit;
    }

    // Get database connection (lazy - only when cache miss or expired)
    $conn = getDBConnection();
    if (!$conn) {
        // If database unavailable, try loading all individual event files
        $allEvents = EventJsonManager::loadAllEventsJson();
        if (!empty($allEvents)) {
            http_response_code(200);
            echo json_encode([
                'success' => true,
                'data' => $allEvents,
                'count' => count($allEvents),
                'source' => 'json'
            ]);
            exit;
        }
        throw new Exception("Database connection failed and no cached data available");
    }

    // Get published events ordered by event_date
    $query = "SELECT 
        id,
        event_name,
        description,
        event_type,
        event_date,
        location,
        location_latitude,
        location_longitude,
        event_image,
        max_attendees,
        current_attendees,
        status,
        created_at
    FROM events 
    WHERE status = 'published'
    ORDER BY event_date DESC";

    $result = $conn->query($query);

    if (!$result) {
        throw new Exception("Query failed: " . $conn->error);
    }

    $events = [];
    while ($row = $result->fetch_assoc()) {
        $row['event_date'] = date('M d, Y h:i A', strtotime($row['event_date']));
        $row['event_date_raw'] = $row['event_date'];
        $events[] = $row;
    }

    // Cache the published events
    EventJsonManager::cachePublishedEvents($events);

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'data' => $events,
        'count' => count($events),
        'source' => 'database'
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching events: ' . $e->getMessage()
    ]);
}
?>
