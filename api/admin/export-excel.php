<?php
/* =====================================================
   SAFE CSV EXPORT FOR ADMIN (NO 500 ERRORS)
   ===================================================== */

/* -------- DEBUG (REMOVE IN PRODUCTION) -------- */
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

/* -------- BOOTSTRAP -------- */
require_once '../config.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    exit('Database connection failed');
}

/* -------- AUTH FIRST -------- */
session_start();
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    exit('Unauthorized');
}

/* -------- INPUT -------- */
$type      = $_GET['type'] ?? 'bookings';
$dateRange = $_GET['date_range'] ?? 'all';

/* -------- HEADERS -------- */
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="report.csv"');
header('Pragma: no-cache');
header('Expires: 0');

/* Excel UTF-8 BOM */
echo "\xEF\xBB\xBF";

/* -------- HELPERS -------- */
function csv($value): string {
    return '"' . str_replace('"', '""', (string)$value) . '"';
}

/* Date filter ONLY when column exists */
function dateFilter(?string $column, string $range): string {
    if (!$column || $range === 'all') {
        return '';
    }

    switch ($range) {
        case 'today':
            return "AND DATE($column) = CURDATE()";
        case 'week':
            return "AND DATE($column) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        case 'month':
            return "AND DATE($column) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        default:
            return '';
    }
}

/* -------- ROUTER -------- */
switch ($type) {
    case 'bookings':
        exportBookings($conn, $dateRange);
        break;
    case 'properties':
        exportProperties($conn, $dateRange);
        break;
    case 'payments':
        exportPayments($conn, $dateRange);
        break;
    case 'users':
        exportUsers($conn, $dateRange);
        break;
    default:
        exit('Invalid export type');
}

/* =====================================================
   EXPORT FUNCTIONS
   ===================================================== */

function exportBookings(mysqli $conn, string $range): void {
    $filter = dateFilter('b.created_at', $range);

    $sql = "
        SELECT b.id, b.status, b.check_in, b.check_out, b.total_price,
               u.full_name AS guest_name, u.email AS guest_email,
               p.title AS property_name
        FROM bookings b
        JOIN users u ON b.guest_id = u.id
        JOIN properties p ON b.property_id = p.id
        WHERE 1=1 $filter
        ORDER BY b.id DESC
    ";

    $res = $conn->query($sql) or exit($conn->error);

    echo "Booking ID,Guest Name,Guest Email,Property,Status,Check-in,Check-out,Total Price\n";

    while ($r = $res->fetch_assoc()) {
        echo implode(',', [
            $r['id'],
            csv($r['guest_name']),
            csv($r['guest_email']),
            csv($r['property_name']),
            csv($r['status']),
            $r['check_in'],
            $r['check_out'],
            $r['total_price']
        ]) . "\n";
    }
}

function exportProperties(mysqli $conn, string $range): void {
    $filter = dateFilter('p.created_at', $range);

    $sql = "
        SELECT p.id, p.title, p.status, p.base_price,
               u.full_name AS host_name,
               COUNT(b.id) AS total_bookings
        FROM properties p
        JOIN users u ON p.host_id = u.id
        LEFT JOIN bookings b ON p.id = b.property_id
        WHERE 1=1 $filter
        GROUP BY p.id
        ORDER BY p.id DESC
    ";

    $res = $conn->query($sql) or exit($conn->error);

    echo "Property ID,Title,Host,Status,Base Price,Total Bookings\n";

    while ($r = $res->fetch_assoc()) {
        echo implode(',', [
            $r['id'],
            csv($r['title']),
            csv($r['host_name']),
            csv($r['status']),
            $r['base_price'],
            $r['total_bookings']
        ]) . "\n";
    }
}

function exportPayments(mysqli $conn, string $range): void {
    $filter = dateFilter('hp.created_at', $range);

    $sql = "
        SELECT hp.id, hp.package_type, hp.is_paid, hp.amount,
               hp.transaction_id, hp.payment_method,
               u.full_name AS host_name, u.email AS host_email
        FROM host_packages hp
        JOIN users u ON hp.host_id = u.id
        WHERE 1=1 $filter
        ORDER BY hp.id DESC
    ";

    $res = $conn->query($sql) or exit($conn->error);

    echo "Payment ID,Host Name,Host Email,Package,Amount,Status,Transaction ID,Payment Method\n";

    while ($r = $res->fetch_assoc()) {
        echo implode(',', [
            $r['id'],
            csv($r['host_name']),
            csv($r['host_email']),
            csv($r['package_type']),
            $r['amount'],
            $r['is_paid'] ? 'Paid' : 'Unpaid',
            csv($r['transaction_id']),
            csv($r['payment_method'])
        ]) . "\n";
    }
}

function exportUsers(mysqli $conn, string $range): void {
    $filter = dateFilter('u.created_at', $range);

    $sql = "
        SELECT u.id, u.full_name, u.email, u.phone, u.role, u.is_verified,
               MAX(COALESCE(hp.is_paid,0)) AS is_paid
        FROM users u
        LEFT JOIN host_packages hp ON u.id = hp.host_id
        WHERE u.role IN ('host','guest') $filter
        GROUP BY u.id
        ORDER BY u.id DESC
    ";

    $res = $conn->query($sql) or exit($conn->error);

    echo "User ID,Name,Email,Phone,Role,Verified,Payment Status\n";

    while ($r = $res->fetch_assoc()) {
        echo implode(',', [
            $r['id'],
            csv($r['full_name']),
            csv($r['email']),
            csv($r['phone']),
            csv($r['role']),
            $r['is_verified'] ? 'Yes' : 'No',
            $r['is_paid'] ? 'Paid' : 'Unpaid'
        ]) . "\n";
    }
}
