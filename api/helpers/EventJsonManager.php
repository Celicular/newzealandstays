<?php
/**
 * Event JSON Manager
 * Handles reading/writing event data to JSON files for caching and failover
 */

class EventJsonManager {
    private static $eventsDir = __DIR__ . '/../../events';
    
    /**
     * Load a single event from JSON file
     * @param int $eventId Event ID
     * @return array|null Event data or null if not found
     */
    public static function loadEventJson($eventId) {
        $filePath = self::$eventsDir . '/event_' . intval($eventId) . '.json';
        
        if (!file_exists($filePath)) {
            return null;
        }
        
        try {
            $data = json_decode(file_get_contents($filePath), true);
            return is_array($data) ? $data : null;
        } catch (Exception $e) {
            error_log('Error loading event JSON: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Load all published events from JSON files
     * Returns all events that are marked as published
     * @return array Array of published events
     */
    public static function loadAllEventsJson() {
        $events = [];
        
        if (!is_dir(self::$eventsDir)) {
            return $events;
        }
        
        try {
            $files = glob(self::$eventsDir . '/event_*.json');
            foreach ($files as $file) {
                $data = json_decode(file_get_contents($file), true);
                if ($data && isset($data['status']) && $data['status'] === 'published') {
                    $events[] = $data;
                }
            }
            
            // Sort by event_date descending
            usort($events, function($a, $b) {
                return strtotime($b['event_date'] ?? 0) - strtotime($a['event_date'] ?? 0);
            });
        } catch (Exception $e) {
            error_log('Error loading all events JSON: ' . $e->getMessage());
        }
        
        return $events;
    }
    
    /**
     * Save event data to JSON file
     * @param int $eventId Event ID
     * @param array $eventData Complete event data from database
     * @return bool Success or failure
     */
    public static function saveEventJson($eventId, $eventData) {
        if (!is_dir(self::$eventsDir)) {
            mkdir(self::$eventsDir, 0755, true);
        }
        
        $filePath = self::$eventsDir . '/event_' . intval($eventId) . '.json';
        
        try {
            $fp = fopen($filePath, 'w');
            if (!$fp) {
                return false;
            }
            
            flock($fp, LOCK_EX);
            fwrite($fp, json_encode($eventData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            flock($fp, LOCK_UN);
            fclose($fp);
            
            return true;
        } catch (Exception $e) {
            error_log('Error saving event JSON: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete event JSON file
     * @param int $eventId Event ID
     * @return bool Success or failure
     */
    public static function deleteEventJson($eventId) {
        $filePath = self::$eventsDir . '/event_' . intval($eventId) . '.json';
        
        try {
            if (file_exists($filePath)) {
                return unlink($filePath);
            }
            return true;
        } catch (Exception $e) {
            error_log('Error deleting event JSON: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Flatten event JSON structure for response
     * Converts nested structure to flat for backward compatibility
     * @param array $data Event data from JSON
     * @return array Flattened event data
     */
    public static function flattenEventJson($data) {
        // Events are already stored flat, so just return as-is
        return $data;
    }
    
    /**
     * Check if all published events cache exists
     * @return bool Cache exists and valid
     */
    public static function hasPublishedEventsCache() {
        $cacheFile = self::$eventsDir . '/.published_cache.json';
        
        if (!file_exists($cacheFile)) {
            return false;
        }
        
        try {
            $cache = json_decode(file_get_contents($cacheFile), true);
            if ($cache && isset($cache['expires']) && $cache['expires'] > time()) {
                return true;
            }
        } catch (Exception $e) {
            return false;
        }
        
        return false;
    }
    
    /**
     * Get published events from cache file
     * @return array|null Cached events or null if expired/missing
     */
    public static function getPublishedEventsCache() {
        $cacheFile = self::$eventsDir . '/.published_cache.json';
        
        if (!file_exists($cacheFile)) {
            return null;
        }
        
        try {
            $cache = json_decode(file_get_contents($cacheFile), true);
            if ($cache && isset($cache['expires']) && $cache['expires'] > time()) {
                return $cache['data'] ?? null;
            }
        } catch (Exception $e) {
            return null;
        }
        
        return null;
    }
    
    /**
     * Cache all published events
     * @param array $events Array of published events
     * @param int $ttl Time to live in seconds
     * @return bool Success or failure
     */
    public static function cachePublishedEvents($events, $ttl = 3600) {
        if (!is_dir(self::$eventsDir)) {
            mkdir(self::$eventsDir, 0755, true);
        }
        
        $cacheFile = self::$eventsDir . '/.published_cache.json';
        
        try {
            $cacheData = [
                'data' => $events,
                'expires' => time() + $ttl,
                'cached_at' => date('Y-m-d H:i:s')
            ];
            
            $fp = fopen($cacheFile, 'w');
            if (!$fp) {
                return false;
            }
            
            flock($fp, LOCK_EX);
            fwrite($fp, json_encode($cacheData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            flock($fp, LOCK_UN);
            fclose($fp);
            
            return true;
        } catch (Exception $e) {
            error_log('Error caching published events: ' . $e->getMessage());
            return false;
        }
    }
}
?>
