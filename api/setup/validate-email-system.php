<?php
/**
 * Email System Validation & Setup Script
 * 
 * This script validates the email system setup and creates necessary database structures
 * Run this once to ensure all email infrastructure is in place.
 * 
 * Usage: php api/setup/validate-email-system.php
 */

header('Content-Type: application/json');

// Set execution time limit
set_time_limit(60);

require_once '../config.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$results = [];
$warnings = [];
$errors = [];

// 1. Check if EmailSender.php exists
$emailSenderPath = __DIR__ . '/../helpers/EmailSender.php';
if (file_exists($emailSenderPath)) {
    $results[] = '✓ EmailSender.php helper found';
    require_once $emailSenderPath;
} else {
    $errors[] = '✗ EmailSender.php not found at ' . $emailSenderPath;
}

// 2. Check if emails_log table exists
$checkTable = $conn->query("SHOW TABLES LIKE 'emails_log'");
if ($checkTable && $checkTable->num_rows > 0) {
    $results[] = '✓ emails_log table exists';
} else {
    $warnings[] = '⚠ emails_log table does not exist. Run: database/emails_log_schema.sql';
}

// 3. Check if bookings table has tracking columns
$checkCol = $conn->query("SHOW COLUMNS FROM bookings LIKE 'checkout_reminder_sent'");
if ($checkCol && $checkCol->num_rows > 0) {
    $results[] = '✓ bookings.checkout_reminder_sent column exists';
} else {
    $warnings[] = '⚠ bookings.checkout_reminder_sent column missing. Run: database/emails_log_schema.sql';
}

// 4. Check if users table has otp column
$checkOtp = $conn->query("SHOW COLUMNS FROM users LIKE 'otp'");
if ($checkOtp && $checkOtp->num_rows > 0) {
    $results[] = '✓ users.otp column exists';
} else {
    $errors[] = '✗ users.otp column missing. Please create it manually.';
}

// 5. Check if email APIs are updated
$apiFilesToCheck = [
    '../register.php' => 'register',
    '../resend-otp.php' => 'resend-otp',
    '../bookings/create.php' => 'bookings/create',
    '../bookings/accept.php' => 'bookings/accept',
    '../bookings/reject.php' => 'bookings/reject',
    '../bookings/add-review.php' => 'bookings/add-review',
    '../property/create.php' => 'property/create',
    '../admin/approve-property.php' => 'admin/approve-property',
    '../admin/reject-property.php' => 'admin/reject-property',
];

foreach ($apiFilesToCheck as $filePath => $fileName) {
    $fullPath = __DIR__ . '/' . $filePath;
    if (file_exists($fullPath)) {
        $content = file_get_contents($fullPath);
        if (strpos($content, 'EmailSender') !== false) {
            $results[] = "✓ $fileName has EmailSender integration";
        } else {
            $warnings[] = "⚠ $fileName might not have EmailSender integration";
        }
    } else {
        $errors[] = "✗ $fileName not found at $fullPath";
    }
}

// 6. Check if cron job exists
$cronPath = __DIR__ . '/../cron/daily-checkout-reminder.php';
if (file_exists($cronPath)) {
    $results[] = '✓ Cron job (daily-checkout-reminder.php) exists';
} else {
    $warnings[] = '⚠ Cron job not found. Create daily-checkout-reminder.php for automated reminders';
}

// 7. Test email configuration
if (class_exists('EmailSender')) {
    $results[] = '✓ EmailSender class successfully loaded';
    
    // Check if it has required methods
    $requiredMethods = [
        'sendOTPEmail',
        'sendGuestBookingConfirmation',
        'sendHostBookingNotification',
        'sendGuestBookingApprovedEmail',
        'sendGuestBookingRejectedEmail',
        'sendHostReviewNotification',
        'sendAdminNewPropertyNotification',
        'sendPropertyApprovedEmail',
        'sendPropertyRejectedEmail',
        'sendCheckoutReviewReminder'
    ];
    
    $missingMethods = [];
    foreach ($requiredMethods as $method) {
        if (!method_exists('EmailSender', $method)) {
            $missingMethods[] = $method;
        }
    }
    
    if (empty($missingMethods)) {
        $results[] = '✓ All 10 email methods are available';
    } else {
        $errors[] = '✗ Missing email methods: ' . implode(', ', $missingMethods);
    }
} else {
    $errors[] = '✗ EmailSender class could not be loaded';
}

// 8. Check admin dashboard OTP display
$dashboardPath = __DIR__ . '/../../admin-dashboard.html';
if (file_exists($dashboardPath)) {
    $content = file_get_contents($dashboardPath);
    if (strpos($content, 'user.otp') !== false) {
        $results[] = '✓ Admin dashboard displays OTP column';
    } else {
        $warnings[] = '⚠ Admin dashboard might not display OTP column';
    }
} else {
    $errors[] = '✗ Admin dashboard not found';
}

$conn->close();

// Compile final response
$response = [
    'success' => empty($errors),
    'status' => empty($errors) ? 'Email system is properly configured!' : 'Email system has errors',
    'results' => $results,
    'warnings' => $warnings,
    'errors' => $errors,
    'next_steps' => []
];

// Add next steps
if (!empty($errors)) {
    $response['next_steps'][] = 'Fix all errors listed above';
}
if (!empty($warnings)) {
    $response['next_steps'][] = 'Consider running database/emails_log_schema.sql to add email tracking';
}
if (empty($errors) && empty($warnings)) {
    $response['next_steps'][] = 'Email system is ready! Test by:';
    $response['next_steps'][] = '1. Register a new user (OTP email should be sent)';
    $response['next_steps'][] = '2. Create a booking (confirmation emails should be sent)';
    $response['next_steps'][] = '3. Check admin dashboard users section for OTP display';
}

echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
?>
