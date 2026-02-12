<?php
/**
 * Daily Checkout Review Reminder
 * 
 * This script runs daily via cron job to send checkout review reminders
 * to guests on their checkout date.
 * 
 * Add to crontab:
 * 0 0 * * * /usr/bin/php /path/to/daily-checkout-reminder.php
 * 
 * Or for Windows Task Scheduler:
 * Task: PHP Daily Checkout Reminder
 * Program: C:\PHP\php.exe
 * Arguments: C:\path\to\daily-checkout-reminder.php
 * Schedule: Daily at 00:00
 */

require_once '../config.php';
require_once '../helpers/EmailSender.php';

// Set execution time limit for cron job
set_time_limit(300);

// Get database connection
$conn = getDBConnection();
if (!$conn) {
    error_log('Daily Checkout Reminder: Database connection failed');
    exit(1);
}

// Get today's date in format matching database
$today = date('Y-m-d');

try {
    // Query for all bookings with checkout date today
    $query = "
        SELECT 
            b.id as booking_id,
            b.check_out_date,
            u.email as guest_email,
            u.full_name as guest_name,
            p.title as property_title,
            h.full_name as host_name,
            h.email as host_email
        FROM bookings b
        JOIN users u ON b.guest_id = u.id
        JOIN properties p ON b.property_id = p.id
        JOIN users h ON b.host_id = h.id
        WHERE DATE(b.check_out_date) = ?
        AND b.status IN ('confirmed', 'in_progress', 'approved')
        AND b.checkout_reminder_sent = 0
    ";
    
    $stmt = $conn->prepare($query);
    if (!$stmt) {
        error_log('Daily Checkout Reminder: Prepare failed - ' . $conn->error);
        $conn->close();
        exit(1);
    }
    
    $stmt->bind_param('s', $today);
    if (!$stmt->execute()) {
        error_log('Daily Checkout Reminder: Execute failed - ' . $stmt->error);
        $stmt->close();
        $conn->close();
        exit(1);
    }
    
    $result = $stmt->get_result();
    $sent_count = 0;
    $failed_count = 0;
    
    while ($booking = $result->fetch_assoc()) {
        try {
            // Send checkout review reminder email
            $emailSent = EmailSender::sendCheckoutReviewReminder(
                $booking['guest_email'],
                $booking['guest_name'],
                $booking['property_title'],
                $booking['booking_id'],
                $booking['host_name']
            );
            
            if ($emailSent) {
                // Mark checkout reminder as sent
                $updateStmt = $conn->prepare("
                    UPDATE bookings 
                    SET checkout_reminder_sent = 1, checkout_reminder_sent_at = NOW()
                    WHERE id = ?
                ");
                if ($updateStmt) {
                    $updateStmt->bind_param('i', $booking['booking_id']);
                    $updateStmt->execute();
                    $updateStmt->close();
                    $sent_count++;
                    
                    error_log("Daily Checkout Reminder: Sent to {$booking['guest_email']} for booking {$booking['booking_id']}");
                }
            } else {
                $failed_count++;
                error_log("Daily Checkout Reminder: Failed to send to {$booking['guest_email']} for booking {$booking['booking_id']}");
            }
        } catch (Exception $e) {
            $failed_count++;
            error_log("Daily Checkout Reminder: Exception for booking {$booking['booking_id']}: " . $e->getMessage());
        }
    }
    
    $stmt->close();
    
    // Log completion
    error_log("Daily Checkout Reminder: Completed - Sent: $sent_count, Failed: $failed_count");
    
    $conn->close();
    exit(0);
    
} catch (Exception $e) {
    error_log('Daily Checkout Reminder: Exception - ' . $e->getMessage());
    $conn->close();
    exit(1);
}
?>
