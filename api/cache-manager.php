<?php
// ========================
// CACHE MANAGER
// ========================
// Handles caching of property data to reduce database queries

class CacheManager {
    private static $cacheDir = null;
    private static $cacheTimeout = 3600; // 1 hour default
    
    public static function init() {
        self::$cacheDir = __DIR__ . '/../cache';
        if (!is_dir(self::$cacheDir)) {
            mkdir(self::$cacheDir, 0755, true);
        }
    }
    
    /**
     * Get cached property data
     */
    public static function getProperty($propertyId) {
        self::init();
        $file = self::$cacheDir . '/property_' . $propertyId . '.json';
        
        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true);
            if ($data && isset($data['expires']) && $data['expires'] > time()) {
                return $data['data'] ?? null;
            } else {
                // Cache expired, delete it
                unlink($file);
            }
        }
        return null;
    }
    
    /**
     * Cache property data
     */
    public static function setProperty($propertyId, $data, $ttl = 3600) {
        self::init();
        $file = self::$cacheDir . '/property_' . $propertyId . '.json';
        $cacheData = [
            'id' => $propertyId,
            'data' => $data,
            'expires' => time() + $ttl,
            'cached_at' => date('Y-m-d H:i:s')
        ];
        file_put_contents($file, json_encode($cacheData), LOCK_EX);
    }
    
    /**
     * Get all cached properties list
     */
    public static function getPropertiesList($page = 1, $limit = 50) {
        self::init();
        $file = self::$cacheDir . '/properties_list_page_' . $page . '.json';
        
        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true);
            if ($data && isset($data['expires']) && $data['expires'] > time()) {
                return $data['data'] ?? null;
            } else {
                unlink($file);
            }
        }
        return null;
    }
    
    /**
     * Cache properties list
     */
    public static function setPropertiesList($page, $data, $ttl = 1800) {
        self::init();
        $file = self::$cacheDir . '/properties_list_page_' . $page . '.json';
        $cacheData = [
            'page' => $page,
            'data' => $data,
            'expires' => time() + $ttl,
            'cached_at' => date('Y-m-d H:i:s'),
            'count' => count($data)
        ];
        file_put_contents($file, json_encode($cacheData), LOCK_EX);
    }
    
    /**
     * Get featured properties cache
     */
    public static function getFeaturedProperties() {
        self::init();
        $file = self::$cacheDir . '/featured_properties.json';
        
        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true);
            if ($data && isset($data['expires']) && $data['expires'] > time()) {
                return $data['data'] ?? null;
            } else {
                unlink($file);
            }
        }
        return null;
    }
    
    /**
     * Cache featured properties
     */
    public static function setFeaturedProperties($data, $ttl = 1800) {
        self::init();
        $file = self::$cacheDir . '/featured_properties.json';
        $cacheData = [
            'data' => $data,
            'expires' => time() + $ttl,
            'cached_at' => date('Y-m-d H:i:s'),
            'count' => count($data)
        ];
        file_put_contents($file, json_encode($cacheData), LOCK_EX);
    }
    
    /**
     * Invalidate single property cache
     */
    public static function invalidateProperty($propertyId) {
        self::init();
        $file = self::$cacheDir . '/property_' . $propertyId . '.json';
        if (file_exists($file)) {
            unlink($file);
        }
    }
    
    /**
     * Invalidate all properties list cache
     */
    public static function invalidatePropertiesList() {
        self::init();
        $files = glob(self::$cacheDir . '/properties_list_page_*.json');
        foreach ($files as $file) {
            unlink($file);
        }
    }
    
    /**
     * Invalidate featured properties cache
     */
    public static function invalidateFeaturedProperties() {
        self::init();
        $file = self::$cacheDir . '/featured_properties.json';
        if (file_exists($file)) {
            unlink($file);
        }
    }

    /**
     * Get nearby properties cache
     */
    public static function getNearbyProperties($lat, $lon, $limit = 5) {
        self::init();
        // Create a cache key based on location rounded to 2 decimals and limit
        $lat_rounded = round($lat, 2);
        $lon_rounded = round($lon, 2);
        $cacheKey = md5("nearby_{$lat_rounded}_{$lon_rounded}_{$limit}");
        $file = self::$cacheDir . '/nearby_' . $cacheKey . '.json';
        
        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true);
            if ($data && isset($data['expires']) && $data['expires'] > time()) {
                return $data['data'] ?? null;
            } else {
                unlink($file);
            }
        }
        return null;
    }

    /**
     * Cache nearby properties
     */
    public static function setNearbyProperties($lat, $lon, $limit, $data, $ttl = 1800) {
        self::init();
        $lat_rounded = round($lat, 2);
        $lon_rounded = round($lon, 2);
        $cacheKey = md5("nearby_{$lat_rounded}_{$lon_rounded}_{$limit}");
        $file = self::$cacheDir . '/nearby_' . $cacheKey . '.json';
        $cacheData = [
            'lat' => $lat,
            'lon' => $lon,
            'limit' => $limit,
            'data' => $data,
            'expires' => time() + $ttl,
            'cached_at' => date('Y-m-d H:i:s'),
            'count' => count($data)
        ];
        file_put_contents($file, json_encode($cacheData), LOCK_EX);
    }

    /**
     * Invalidate all nearby properties cache
     */
    public static function invalidateNearbyProperties() {
        self::init();
        $files = glob(self::$cacheDir . '/nearby_*.json');
        foreach ($files as $file) {
            unlink($file);
        }
    }
    
    /**
     * Clear all cache
     */
    public static function clearAll() {
        self::init();
        // Clear main cache directory
        $files = glob(self::$cacheDir . '/*.json');
        foreach ($files as $file) {
            unlink($file);
        }
        
        // Clear events cache
        $eventsDir = __DIR__ . '/../events';
        $eventsCacheFile = $eventsDir . '/.published_cache.json';
        if (file_exists($eventsCacheFile)) {
            unlink($eventsCacheFile);
        }
    }
    
    /**
     * Get cache stats
     */
    public static function getStats() {
        self::init();
        $files = glob(self::$cacheDir . '/*.json');
        $totalSize = 0;
        $totalFiles = count($files);
        
        foreach ($files as $file) {
            $totalSize += filesize($file);
        }
        
        // Include events cache file in stats
        $eventsDir = __DIR__ . '/../events';
        $eventsCacheFile = $eventsDir . '/.published_cache.json';
        if (file_exists($eventsCacheFile)) {
            $totalFiles++;
            $totalSize += filesize($eventsCacheFile);
        }
        
        return [
            'total_files' => $totalFiles,
            'total_size_kb' => round($totalSize / 1024, 2),
            'cache_dir' => self::$cacheDir
        ];
    }
}

// Auto-initialize on include
CacheManager::init();
?>
