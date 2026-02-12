<?php
/**
 * Wishlist JSON Manager
 * Handles reading/writing wishlist and property data to JSON files for caching and failover
 * Stores: wishlist metadata, all properties in wishlist with full details
 */

class WishlistJsonManager {
    private static $wishlistDir = __DIR__ . '/../../wishlist';
    
    /**
     * Load a single wishlist from JSON file with all properties
     * @param int $listId Wishlist ID
     * @return array|null Wishlist data with properties or null if not found
     */
    public static function loadWishlistJson($listId) {
        $filePath = self::$wishlistDir . '/wishlist_' . intval($listId) . '.json';
        
        if (!file_exists($filePath)) {
            return null;
        }
        
        try {
            $data = json_decode(file_get_contents($filePath), true);
            return is_array($data) ? $data : null;
        } catch (Exception $e) {
            error_log('Error loading wishlist JSON: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Load all wishlists for a user from JSON files
     * @param int $userId User ID
     * @return array Array of wishlists with basic info
     */
    public static function loadUserWishlistsJson($userId) {
        $wishlists = [];
        
        if (!is_dir(self::$wishlistDir)) {
            return $wishlists;
        }
        
        try {
            $files = glob(self::$wishlistDir . '/wishlist_*.json');
            foreach ($files as $file) {
                $data = json_decode(file_get_contents($file), true);
                if ($data && isset($data['list'])) {
                    $list = $data['list'];
                    if ($list['user_id'] == $userId) {
                        $wishlists[] = self::extractWishlistBasicInfo($data);
                    }
                }
            }
            
            // Sort by created_at descending
            usort($wishlists, function($a, $b) {
                return strtotime($b['created_at'] ?? 0) - strtotime($a['created_at'] ?? 0);
            });
        } catch (Exception $e) {
            error_log('Error loading user wishlists JSON: ' . $e->getMessage());
        }
        
        return $wishlists;
    }
    
    /**
     * Extract basic wishlist info for listing
     * @param array $wishlistData Full wishlist data
     * @return array Basic wishlist info
     */
    private static function extractWishlistBasicInfo($wishlistData) {
        $list = $wishlistData['list'];
        return [
            'id' => $list['id'],
            'user_id' => $list['user_id'],
            'name' => $list['name'],
            'description' => $list['description'],
            'property_count' => count($wishlistData['properties'] ?? []),
            'created_at' => $list['created_at'],
            'updated_at' => $list['updated_at']
        ];
    }
    
    /**
     * Save complete wishlist data to JSON file
     * @param int $listId Wishlist ID
     * @param array $wishlistData Complete wishlist data with properties
     * @return bool Success or failure
     */
    public static function saveWishlistJson($listId, $wishlistData) {
        if (!is_dir(self::$wishlistDir)) {
            mkdir(self::$wishlistDir, 0755, true);
        }
        
        $filePath = self::$wishlistDir . '/wishlist_' . intval($listId) . '.json';
        
        try {
            $fp = fopen($filePath, 'w');
            if (!$fp) {
                return false;
            }
            
            flock($fp, LOCK_EX);
            fwrite($fp, json_encode($wishlistData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            flock($fp, LOCK_UN);
            fclose($fp);
            
            return true;
        } catch (Exception $e) {
            error_log('Error saving wishlist JSON: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete wishlist JSON file
     * @param int $listId Wishlist ID
     * @return bool Success or failure
     */
    public static function deleteWishlistJson($listId) {
        $filePath = self::$wishlistDir . '/wishlist_' . intval($listId) . '.json';
        
        try {
            if (file_exists($filePath)) {
                return unlink($filePath);
            }
            return true;
        } catch (Exception $e) {
            error_log('Error deleting wishlist JSON: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Build complete wishlist data structure from database
     * Fetches wishlist metadata and all associated properties with full details
     * @param mysqli $conn Database connection
     * @param int $listId Wishlist ID
     * @return array|null Complete wishlist data or null if not found
     */
    public static function buildWishlistDataFromDB($conn, $listId) {
        if (!$conn) {
            return null;
        }
        
        try {
            // Get wishlist metadata
            $listStmt = $conn->prepare("SELECT * FROM wishlist_lists WHERE id = ?");
            $listStmt->bind_param("i", $listId);
            $listStmt->execute();
            $listResult = $listStmt->get_result();
            
            if ($listResult->num_rows === 0) {
                return null;
            }
            
            $list = $listResult->fetch_assoc();
            $listStmt->close();
            
            // Get all properties in this wishlist
            $propsStmt = $conn->prepare("
                SELECT p.* FROM properties p
                INNER JOIN wishlist_items wi ON p.id = wi.property_id
                WHERE wi.wishlist_id = ?
                ORDER BY wi.created_at DESC
            ");
            $propsStmt->bind_param("i", $listId);
            $propsStmt->execute();
            $propsResult = $propsStmt->get_result();
            $properties = [];
            while ($prop = $propsResult->fetch_assoc()) {
                $properties[] = $prop;
            }
            $propsStmt->close();
            
            // Build complete structure
            return [
                'list' => $list,
                'properties' => $properties,
                'source' => 'database'
            ];
            
        } catch (Exception $e) {
            error_log('Error building wishlist data from DB: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Update properties section of wishlist JSON
     * @param int $listId Wishlist ID
     * @param array $properties Array of properties
     * @return bool Success or failure
     */
    public static function updateWishlistProperties($listId, $properties) {
        $wishlistData = self::loadWishlistJson($listId);
        if (!$wishlistData) {
            return false;
        }
        
        $wishlistData['properties'] = $properties;
        return self::saveWishlistJson($listId, $wishlistData);
    }
    
    /**
     * Get wishlist directory path
     * @return string Directory path
     */
    public static function getWishlistDirectory() {
        return self::$wishlistDir;
    }
}
?>
