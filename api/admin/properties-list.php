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
$search = sanitizeInput($_GET['search'] ?? '');
$customLimit = intval($_GET['limit'] ?? 0);
$limit = $customLimit > 0 ? $customLimit : 10; // Allow custom limit, default to 10
$offset = ($page - 1) * $limit;

// Build base query
$query = "
    SELECT 
        p.id, p.title, p.description, p.status, p.is_disabled,
        p.rejection_reason, p.created_at, p.approved_at,
        u.id as host_id, u.full_name, u.email,
        COUNT(DISTINCT pi.id) as image_count
    FROM properties p
    JOIN users u ON p.host_id = u.id
    LEFT JOIN property_images pi ON p.id = pi.property_id
    WHERE 1=1
";

$countQuery = "
    SELECT COUNT(DISTINCT p.id) as total
    FROM properties p
    JOIN users u ON p.host_id = u.id
    WHERE 1=1
";

$params = [];
$types = '';

// Filter by status - handle multiple comma-separated statuses
if (!empty($status)) {
    $statusArray = array_filter(array_map('trim', explode(',', $status)));
    $validStatuses = ['pending', 'approved', 'rejected', 'draft'];
    $statusArray = array_filter($statusArray, fn($s) => in_array($s, $validStatuses));
    
    if (!empty($statusArray)) {
        $placeholders = implode(',', array_fill(0, count($statusArray), '?'));
        $query .= " AND p.status IN ($placeholders)";
        $countQuery .= " AND p.status IN ($placeholders)";
        foreach ($statusArray as $s) {
            $params[] = $s;
            $types .= 's';
        }
    }
}

// Search by title or description
if (!empty($search)) {
    $query .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $countQuery .= " AND (p.title LIKE ? OR p.description LIKE ?)";
    $searchTerm = '%' . $search . '%';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= 'ss';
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
$query .= " GROUP BY p.id ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
$stmt = $conn->prepare($query);

$params[] = $limit;
$params[] = $offset;
$bindTypes = $types . 'ii';
$stmt->bind_param($bindTypes, ...$params);

$stmt->execute();
$result = $stmt->get_result();

$properties = [];
while ($row = $result->fetch_assoc()) {
    $properties[] = $row;
}
$stmt->close();

sendJSON([
    'success' => true,
    'data' => [
        'properties' => $properties,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $totalPages,
            'total_items' => $total,
            'items_per_page' => $limit
        ]
    ]
]);
?>
