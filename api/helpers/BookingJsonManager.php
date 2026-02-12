<?php
/**
 * Booking JSON Manager
 * Handles reading/writing booking data to JSON files for caching and failover
 * Each booking JSON stores: booking details, guest info, property info, host info, review info
 */

class BookingJsonManager {
    private static $bookingsDir = __DIR__ . '/../../bookings';
    
    /**
     * Load a single booking from JSON file
     * @param int $bookingId Booking ID
     * @return array|null Booking data or null if not found
     */
    public static function loadBookingJson($bookingId) {
        $filePath = self::$bookingsDir . '/booking_' . intval($bookingId) . '.json';
        
        if (!file_exists($filePath)) {
            return null;
        }
        
        try {
            $data = json_decode(file_get_contents($filePath), true);
            return is_array($data) ? $data : null;
        } catch (Exception $e) {
            error_log('Error loading booking JSON: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Load all bookings for a user from JSON files
     * @param int $userId User ID (guest or host)
     * @param string $type 'guest' or 'host' to filter by user role
     * @return array Array of bookings
     */
    public static function loadUserBookingsJson($userId, $type = 'guest') {
        $bookings = [];
        
        if (!is_dir(self::$bookingsDir)) {
            return $bookings;
        }
        
        try {
            $files = glob(self::$bookingsDir . '/booking_*.json');
            foreach ($files as $file) {
                $data = json_decode(file_get_contents($file), true);
                if ($data && isset($data['booking'])) {
                    $booking = $data['booking'];
                    // Filter by user and type
                    if ($type === 'guest' && $booking['guest_id'] == $userId) {
                        $bookings[] = self::extractBookingBasicInfo($data);
                    } elseif ($type === 'host' && $booking['host_id'] == $userId) {
                        $bookings[] = self::extractBookingBasicInfo($data);
                    }
                }
            }
            
            // Sort by check_in_date descending
            usort($bookings, function($a, $b) {
                return strtotime($b['check_in_date'] ?? 0) - strtotime($a['check_in_date'] ?? 0);
            });
        } catch (Exception $e) {
            error_log('Error loading user bookings JSON: ' . $e->getMessage());
        }
        
        return $bookings;
    }
    
    /**
     * Extract basic booking info for listing
     * @param array $bookingData Full booking data
     * @return array Basic booking info
     */
    private static function extractBookingBasicInfo($bookingData) {
        $booking = $bookingData['booking'];
        return [
            'id' => $booking['id'],
            'guest_id' => $booking['guest_id'],
            'host_id' => $booking['host_id'],
            'property_id' => $booking['property_id'],
            'check_in_date' => $booking['check_in_date'],
            'check_out_date' => $booking['check_out_date'],
            'total_price' => $booking['total_price'],
            'currency' => $booking['currency'],
            'status' => $booking['status'],
            'payment_status' => $booking['payment_status'],
            'created_at' => $booking['created_at'],
            'updated_at' => $booking['updated_at']
        ];
    }
    
    /**
     * Save complete booking data to JSON file
     * @param int $bookingId Booking ID
     * @param array $bookingData Complete booking data from database
     * @return bool Success or failure
     */
    public static function saveBookingJson($bookingId, $bookingData) {
        if (!is_dir(self::$bookingsDir)) {
            mkdir(self::$bookingsDir, 0755, true);
        }
        
        $filePath = self::$bookingsDir . '/booking_' . intval($bookingId) . '.json';
        
        try {
            $fp = fopen($filePath, 'w');
            if (!$fp) {
                return false;
            }
            
            flock($fp, LOCK_EX);
            fwrite($fp, json_encode($bookingData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            flock($fp, LOCK_UN);
            fclose($fp);
            
            return true;
        } catch (Exception $e) {
            error_log('Error saving booking JSON: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete booking JSON file
     * @param int $bookingId Booking ID
     * @return bool Success or failure
     */
    public static function deleteBookingJson($bookingId) {
        $filePath = self::$bookingsDir . '/booking_' . intval($bookingId) . '.json';
        
        try {
            if (file_exists($filePath)) {
                return unlink($filePath);
            }
            return true;
        } catch (Exception $e) {
            error_log('Error deleting booking JSON: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Build complete booking data structure from database
     * Fetches booking metadata, guest info, host info, property info, review info
     * @param mysqli $conn Database connection
     * @param int $bookingId Booking ID
     * @return array|null Complete booking data or null if not found
     */
    public static function buildBookingDataFromDB($conn, $bookingId) {
        if (!$conn) {
            return null;
        }
        
        try {
            // Get booking metadata
            $bookingStmt = $conn->prepare("SELECT * FROM bookings WHERE id = ?");
            $bookingStmt->bind_param("i", $bookingId);
            $bookingStmt->execute();
            $bookingResult = $bookingStmt->get_result();
            
            if ($bookingResult->num_rows === 0) {
                return null;
            }
            
            $booking = $bookingResult->fetch_assoc();
            $bookingStmt->close();
            
            // Get guest details
            $guestStmt = $conn->prepare("SELECT id, full_name, email, phone FROM users WHERE id = ?");
            $guestStmt->bind_param("i", $booking['guest_id']);
            $guestStmt->execute();
            $guestResult = $guestStmt->get_result();
            $guest = $guestResult->num_rows > 0 ? $guestResult->fetch_assoc() : null;
            $guestStmt->close();
            
            // Get host details
            $hostStmt = $conn->prepare("SELECT id, full_name, email FROM users WHERE id = ?");
            $hostStmt->bind_param("i", $booking['host_id']);
            $hostStmt->execute();
            $hostResult = $hostStmt->get_result();
            $host = $hostResult->num_rows > 0 ? $hostResult->fetch_assoc() : null;
            $hostStmt->close();
            
            // Get property details
            $propStmt = $conn->prepare("SELECT id, title, location FROM properties WHERE id = ?");
            $propStmt->bind_param("i", $booking['property_id']);
            $propStmt->execute();
            $propResult = $propStmt->get_result();
            $property = $propResult->num_rows > 0 ? $propResult->fetch_assoc() : null;
            $propStmt->close();
            
            // Get review if exists
            $reviewStmt = $conn->prepare("SELECT * FROM reviews WHERE booking_id = ?");
            $reviewStmt->bind_param("i", $bookingId);
            $reviewStmt->execute();
            $reviewResult = $reviewStmt->get_result();
            $review = $reviewResult->num_rows > 0 ? $reviewResult->fetch_assoc() : null;
            $reviewStmt->close();
            
            // Build complete structure
            return [
                'booking' => $booking,
                'guest' => $guest,
                'host' => $host,
                'property' => $property,
                'review' => $review,
                'source' => 'database'
            ];
            
        } catch (Exception $e) {
            error_log('Error building booking data from DB: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get bookings directory path
     * @return string Directory path
     */
    public static function getBookingsDirectory() {
        return self::$bookingsDir;
    }
}
?>
