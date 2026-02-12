<?php
/**
 * Trip Board JSON Manager
 * Handles reading/writing complete trip data to JSON files for caching and failover
 * Each trip JSON file contains: trip metadata, members, destinations, days, events, rentals, notes, todos
 */

class TripBoardJsonManager {
    private static $tripsDir = __DIR__ . '/../../trips';
    
    /**
     * Load complete trip data from JSON file
     * Includes: trip metadata, members, destinations, days with events, rentals, notes, todos
     * @param int $tripId Trip ID
     * @return array|null Complete trip data or null if not found
     */
    public static function loadTripJson($tripId) {
        $filePath = self::$tripsDir . '/trip_' . intval($tripId) . '.json';
        
        if (!file_exists($filePath)) {
            return null;
        }
        
        try {
            $data = json_decode(file_get_contents($filePath), true);
            return is_array($data) ? $data : null;
        } catch (Exception $e) {
            error_log('Error loading trip JSON: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Load all trips for a user from JSON files
     * @param int $userId User ID
     * @return array Array of trips (basic info only - owner or member)
     */
    public static function loadUserTripsJson($userId) {
        $trips = [];
        
        if (!is_dir(self::$tripsDir)) {
            return $trips;
        }
        
        try {
            $files = glob(self::$tripsDir . '/trip_*.json');
            foreach ($files as $file) {
                $data = json_decode(file_get_contents($file), true);
                if ($data && isset($data['trip'])) {
                    $trip = $data['trip'];
                    // Check if user is owner
                    if ($trip['user_id'] == $userId) {
                        $trips[] = self::extractTripBasicInfo($data);
                    } else {
                        // Check if user is member
                        if (isset($data['members']) && is_array($data['members'])) {
                            foreach ($data['members'] as $member) {
                                if ($member['user_id'] == $userId) {
                                    $trips[] = self::extractTripBasicInfo($data);
                                    break;
                                }
                            }
                        }
                    }
                }
            }
            
            // Sort by updated_at descending
            usort($trips, function($a, $b) {
                return strtotime($b['updated_at'] ?? 0) - strtotime($a['updated_at'] ?? 0);
            });
        } catch (Exception $e) {
            error_log('Error loading user trips JSON: ' . $e->getMessage());
        }
        
        return $trips;
    }
    
    /**
     * Extract basic trip info for listing
     * @param array $tripData Full trip data
     * @return array Basic trip info
     */
    private static function extractTripBasicInfo($tripData) {
        $trip = $tripData['trip'];
        return [
            'id' => $trip['id'],
            'user_id' => $trip['user_id'],
            'title' => $trip['title'],
            'description' => $trip['description'],
            'status' => $trip['status'],
            'start_date' => $trip['start_date'],
            'end_date' => $trip['end_date'],
            'created_at' => $trip['created_at'],
            'updated_at' => $trip['updated_at']
        ];
    }
    
    /**
     * Save complete trip data to JSON file
     * @param int $tripId Trip ID
     * @param array $tripData Complete trip data (trip, members, destinations, days, events, rentals, notes, todos)
     * @return bool Success or failure
     */
    public static function saveTripJson($tripId, $tripData) {
        if (!is_dir(self::$tripsDir)) {
            mkdir(self::$tripsDir, 0755, true);
        }
        
        $filePath = self::$tripsDir . '/trip_' . intval($tripId) . '.json';
        
        try {
            $fp = fopen($filePath, 'w');
            if (!$fp) {
                return false;
            }
            
            flock($fp, LOCK_EX);
            fwrite($fp, json_encode($tripData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            flock($fp, LOCK_UN);
            fclose($fp);
            
            return true;
        } catch (Exception $e) {
            error_log('Error saving trip JSON: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete trip JSON file
     * @param int $tripId Trip ID
     * @return bool Success or failure
     */
    public static function deleteTripJson($tripId) {
        $filePath = self::$tripsDir . '/trip_' . intval($tripId) . '.json';
        
        try {
            if (file_exists($filePath)) {
                return unlink($filePath);
            }
            return true;
        } catch (Exception $e) {
            error_log('Error deleting trip JSON: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Build complete trip data structure from database
     * Fetches trip metadata, members, destinations, days, events, rentals, notes, todos
     * @param mysqli $conn Database connection
     * @param int $tripId Trip ID
     * @return array|null Complete trip data or null if not found
     */
    public static function buildTripDataFromDB($conn, $tripId) {
        if (!$conn) {
            return null;
        }
        
        try {
            // Get trip metadata
            $tripStmt = $conn->prepare("SELECT * FROM trips WHERE id = ?");
            $tripStmt->bind_param("i", $tripId);
            $tripStmt->execute();
            $tripResult = $tripStmt->get_result();
            
            if ($tripResult->num_rows === 0) {
                return null;
            }
            
            $trip = $tripResult->fetch_assoc();
            $tripStmt->close();
            
            // Get members (editors and other collaborators)
            $membersStmt = $conn->prepare("
                SELECT tm.id, tm.trip_id, tm.user_id, LOWER(tm.role) as role, tm.joined_at, u.full_name, u.email 
                FROM trip_members tm
                LEFT JOIN users u ON tm.user_id = u.id
                WHERE tm.trip_id = ?
            ");
            $membersStmt->bind_param("i", $tripId);
            $membersStmt->execute();
            $membersResult = $membersStmt->get_result();
            $members = [];
            while ($member = $membersResult->fetch_assoc()) {
                $members[] = $member;
            }
            $membersStmt->close();
            
            // Add owner to members list if not already there
            $ownerExists = false;
            foreach ($members as $m) {
                if ($m['role'] === 'owner') {
                    $ownerExists = true;
                    break;
                }
            }
            
            if (!$ownerExists) {
                // Get owner info
                $ownerStmt = $conn->prepare("SELECT id, full_name, email FROM users WHERE id = ?");
                $ownerStmt->bind_param("i", $trip['user_id']);
                $ownerStmt->execute();
                $ownerResult = $ownerStmt->get_result();
                
                if ($ownerResult->num_rows > 0) {
                    $owner = $ownerResult->fetch_assoc();
                    array_unshift($members, [
                        'id' => 0,
                        'trip_id' => $tripId,
                        'user_id' => $owner['id'],
                        'role' => 'owner',
                        'joined_at' => $trip['created_at'],
                        'full_name' => $owner['full_name'],
                        'email' => $owner['email']
                    ]);
                }
                $ownerStmt->close();
            }
            
            // Get destinations
            $destStmt = $conn->prepare("
                SELECT * FROM trip_destinations 
                WHERE trip_id = ? 
                ORDER BY destination_order ASC
            ");
            $destStmt->bind_param("i", $tripId);
            $destStmt->execute();
            $destResult = $destStmt->get_result();
            $destinations = [];
            while ($dest = $destResult->fetch_assoc()) {
                $destinations[] = $dest;
            }
            $destStmt->close();
            
            // Get days with events
            $daysStmt = $conn->prepare("
                SELECT * FROM trip_days 
                WHERE trip_id = ? 
                ORDER BY day_order ASC
            ");
            $daysStmt->bind_param("i", $tripId);
            $daysStmt->execute();
            $daysResult = $daysStmt->get_result();
            $days = [];
            while ($day = $daysResult->fetch_assoc()) {
                // Get events for this day
                $eventsStmt = $conn->prepare("
                    SELECT * FROM trip_events 
                    WHERE trip_day_id = ? 
                    ORDER BY event_order ASC
                ");
                $eventsStmt->bind_param("i", $day['id']);
                $eventsStmt->execute();
                $eventsResult = $eventsStmt->get_result();
                $day['events'] = [];
                while ($event = $eventsResult->fetch_assoc()) {
                    $day['events'][] = $event;
                }
                $eventsStmt->close();
                $days[] = $day;
            }
            $daysStmt->close();
            
            // Get rentals
            $rentalsStmt = $conn->prepare("
                SELECT * FROM trip_rentals 
                WHERE trip_id = ? 
                ORDER BY check_in_date ASC
            ");
            $rentalsStmt->bind_param("i", $tripId);
            $rentalsStmt->execute();
            $rentalsResult = $rentalsStmt->get_result();
            $rentals = [];
            while ($rental = $rentalsResult->fetch_assoc()) {
                $rentals[] = $rental;
            }
            $rentalsStmt->close();
            
            // Get notes
            $notesStmt = $conn->prepare("
                SELECT tn.*, u.full_name 
                FROM trip_notes tn
                LEFT JOIN users u ON tn.created_by = u.id
                WHERE tn.trip_id = ? 
                ORDER BY note_order ASC
            ");
            $notesStmt->bind_param("i", $tripId);
            $notesStmt->execute();
            $notesResult = $notesStmt->get_result();
            $notes = [];
            while ($note = $notesResult->fetch_assoc()) {
                $notes[] = $note;
            }
            $notesStmt->close();
            
            // Get todos
            $todosStmt = $conn->prepare("
                SELECT tt.*, u.full_name 
                FROM trip_todos tt
                LEFT JOIN users u ON tt.created_by = u.id
                WHERE tt.trip_id = ? 
                ORDER BY todo_order ASC
            ");
            $todosStmt->bind_param("i", $tripId);
            $todosStmt->execute();
            $todosResult = $todosStmt->get_result();
            $todos = [];
            while ($todo = $todosResult->fetch_assoc()) {
                $todos[] = $todo;
            }
            $todosStmt->close();
            
            // Build complete structure
            // Normalize field names to lowercase
            $trip = array_change_key_case($trip, CASE_LOWER);
            
            return [
                'trip' => $trip,
                'members' => $members,
                'destinations' => $destinations,
                'days' => $days,
                'rentals' => $rentals,
                'notes' => $notes,
                'todos' => $todos,
                'source' => 'database'
            ];
            
        } catch (Exception $e) {
            error_log('Error building trip data from DB: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Update specific section of trip JSON (partial update)
     * @param int $tripId Trip ID
     * @param string $section Section to update (members, destinations, days, rentals, notes, todos)
     * @param array $data Data for that section
     * @return bool Success or failure
     */
    public static function updateTripSection($tripId, $section, $data) {
        $tripData = self::loadTripJson($tripId);
        if (!$tripData) {
            return false;
        }
        
        // Update the specific section
        if (in_array($section, ['members', 'destinations', 'days', 'rentals', 'notes', 'todos'])) {
            $tripData[$section] = $data;
            return self::saveTripJson($tripId, $tripData);
        }
        
        return false;
    }
    
    /**
     * Update trip metadata only
     * @param int $tripId Trip ID
     * @param array $tripMetadata Trip metadata fields (title, description, status, etc.)
     * @return bool Success or failure
     */
    public static function updateTripMetadata($tripId, $tripMetadata) {
        $tripData = self::loadTripJson($tripId);
        if (!$tripData) {
            return false;
        }
        
        // Merge metadata
        $tripData['trip'] = array_merge($tripData['trip'], $tripMetadata);
        return self::saveTripJson($tripId, $tripData);
    }
    
    /**
     * Get JSON directory path
     * @return string Directory path
     */
    public static function getTripsDirectory() {
        return self::$tripsDir;
    }
}
?>
