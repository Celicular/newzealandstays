<?php
header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../config.php';

    // Start session if not already started
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    // Get database connection
    $conn = getDBConnection();
    if (!$conn) {
        http_response_code(503);
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed'
        ]);
        exit;
    }

    // Determine user ID and role
    $hostId = $_SESSION['host_id'] ?? null;
    $userId = $_SESSION['user_id'] ?? null;
    $userRole = $_SESSION['user_role'] ?? null;

    // For hosts, get reviews of their properties
    if ($userRole === 'host' && $hostId) {
        // Fetch reviews for all properties of this host
        $stmt = $conn->prepare("
            SELECT 
                pr.id,
                pr.property_id,
                p.title as property_title,
                pr.guest_id,
                pr.guest_name,
                pr.rating,
                pr.comment,
                pr.status,
                pr.created_at
            FROM property_reviews pr
            LEFT JOIN properties p ON pr.property_id = p.id
            WHERE p.host_id = ?
            ORDER BY pr.created_at DESC
            LIMIT 100
        ");
        $stmt->bind_param("i", $hostId);
        $stmt->execute();
        $result = $stmt->get_result();

        $reviews = [];
        while ($row = $result->fetch_assoc()) {
            $reviews[] = $row;
        }
        $stmt->close();

        // Calculate statistics
        $stats = [
            'total_reviews' => count($reviews),
            'average_rating' => 0,
            'rating_breakdown' => [
                '5' => 0,
                '4' => 0,
                '3' => 0,
                '2' => 0,
                '1' => 0
            ]
        ];

        $totalRating = 0;
        $ratedCount = 0;
        foreach ($reviews as $review) {
            if ($review['rating']) {
                $totalRating += intval($review['rating']);
                $ratedCount++;
                $stats['rating_breakdown'][$review['rating']]++;
            }
        }

        if ($ratedCount > 0) {
            $stats['average_rating'] = round($totalRating / $ratedCount, 1);
        }

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'reviews' => $reviews,
            'statistics' => $stats,
            'total_count' => count($reviews)
        ]);
    } else if ($userRole === 'guest' && $userId) {
        // For guests, get reviews they have left
        $stmt = $conn->prepare("
            SELECT 
                pr.id,
                pr.property_id,
                p.title as property_title,
                pr.guest_id,
                pr.guest_name,
                pr.rating,
                pr.comment,
                pr.status,
                pr.created_at
            FROM property_reviews pr
            LEFT JOIN properties p ON pr.property_id = p.id
            WHERE pr.guest_id = ?
            ORDER BY pr.created_at DESC
            LIMIT 100
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        $reviews = [];
        while ($row = $result->fetch_assoc()) {
            $reviews[] = $row;
        }
        $stmt->close();

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'reviews' => $reviews,
            'total_count' => count($reviews)
        ]);
    } else {
        // Not authorized
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Not authorized to view reviews'
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error fetching reviews: ' . $e->getMessage()
    ]);
}
?>
