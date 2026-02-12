<?php
header('Content-Type: application/json');
require_once '../config.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

$adminId = $_SESSION['admin_id'] ?? 0;
if ($adminId <= 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: Admin login required']);
}

// Verify admin exists
$stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'admin'");
$stmt->bind_param('i', $adminId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: Invalid admin']);
}
$stmt->close();

// Get filter parameters
$status = sanitizeInput($_GET['status'] ?? '');
$page = intval($_GET['page'] ?? 1);
$limit = 10;
$offset = ($page - 1) * $limit;

// Build query
// Handle both real guests (guest_id > 0) and host-added reviews (guest_id = 0)
$query = "
    SELECT 
        pr.id, 
        pr.guest_id,
        CASE 
            WHEN pr.guest_id = 0 THEN pr.guest_name
            ELSE pr.guest_name
        END AS guest_name,
        pr.rating, pr.comment, pr.status, pr.created_at,
        p.id as property_id, p.title as property_title,
        u.full_name as host_name
    FROM property_reviews pr
    JOIN properties p ON pr.property_id = p.id
    JOIN users u ON p.host_id = u.id
    WHERE 1=1
";

$countQuery = "
    SELECT COUNT(DISTINCT pr.id) as total
    FROM property_reviews pr
    JOIN properties p ON pr.property_id = p.id
    LEFT JOIN users u ON p.host_id = u.id
    WHERE 1=1
";

$params = [];
$types = '';

// Filter by status
if (!empty($status) && in_array($status, ['pending', 'approved', 'rejected'])) {
    $query .= " AND pr.status = ?";
    $countQuery .= " AND pr.status = ?";
    $params[] = $status;
    $types .= 's';
}

// Get total count
$stmt = $conn->prepare($countQuery);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$countResult = $stmt->get_result();
$countRow = $countResult->fetch_assoc();
$total = $countRow['total'];
$totalPages = ceil($total / $limit);
$stmt->close();

// Get paginated results
$query .= " ORDER BY pr.created_at DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($query);

$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt->bind_param($types, ...$params);

$stmt->execute();
$result = $stmt->get_result();

$reviews = [];
while ($row = $result->fetch_assoc()) {
    $reviews[] = $row;
}
$stmt->close();

sendJSON([
    'success' => true,
    'data' => [
        'reviews' => $reviews,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_items' => $total,
            'items_per_page' => $limit
        ]
    ]
]);
?>
