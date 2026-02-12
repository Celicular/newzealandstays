<?php
/**
 * EmailSender.php - PHPMailer Edition
 * Reusable email sending utility for roud.org
 * Updated to use PHPMailer with SMTP (roud.org webmail)
 * 
 * REQUIRES: 
 * - composer require phpmailer/phpmailer
 * 
 * SMTP Configuration (hardcoded):
 * - Host: mail.roud.org
 * - Port: 587
 * - Encryption: tls
 * - Username/Password: Update in this file
 */

// Check if PHPMailer is installed
if (!file_exists(__DIR__ . '/../vendor/autoload.php')) {
    error_log("PHPMailer not installed. Run: composer require phpmailer/phpmailer");
    // Fallback to basic mail() function
    define('USE_PHPMAILER', false);
} else {
    require_once __DIR__ . '/../vendor/autoload.php';
    define('USE_PHPMAILER', true);
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class EmailSender {
    
    // Configuration - roud.org Branding
    private static $appName = 'bookholidayrental.com';
    private static $appUrl = 'https://bookholidayrental.com';
    private static $appDomain = 'bookholidayrental.com';
    
    // Email aliases for different purposes
    private static $fromEmails = [
        'noreply' => ['email' => 'noreply@bookholidayrental.com', 'name' => 'roud.org'],
        'support' => ['email' => 'support@bookholidayrental.com', 'name' => 'roud.org Support'],
        'admin' => ['email' => 'admin@bookholidayrental.com', 'name' => 'roud.org Admin']
    ];
    
    private static $replyTo = 'support@bookholidayrental.com';
    
    /**
     * Send HTML email using PHPMailer (SMTP) or fallback to mail()
     * @param string $toEmail - Recipient email
     * @param string $subject - Email subject
     * @param string $htmlBody - HTML email body
     * @param string $fromSender - 'noreply', 'support', or 'admin'
     * @param array $metadata - Optional metadata for logging
     * @return bool Success status
     */
    public static function send($toEmail, $subject, $htmlBody, $fromSender = 'noreply', $metadata = []) {
        // Validate email
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            error_log("❌ Invalid email address: $toEmail");
            return false;
        }
        
        // Use PHPMailer if available, otherwise use basic mail()
        if (USE_PHPMAILER && defined('USE_PHPMAILER') && USE_PHPMAILER) {
            return self::sendViaPhpMailer($toEmail, $subject, $htmlBody, $fromSender, $metadata);
        } else {
            return self::sendViaMailFunction($toEmail, $subject, $htmlBody, $fromSender, $metadata);
        }
    }
    
    /**
     * Send via PHPMailer (SMTP)
     */
    private static function sendViaPhpMailer($toEmail, $subject, $htmlBody, $fromSender, $metadata = []) {
        try {
            $mail = new PHPMailer(true);
            
            // Server settings - SMTP Configuration (Hardcoded)
            $mail->isSMTP();
            $mail->Host = 'mail.roud.org';
            $mail->Port = 587;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->SMTPAuth = true;
            $mail->Username = 'noreply@roud.org';  // UPDATE: Your roud.org email
            $mail->Password = 'Abc@#123';  // UPDATE: Your roud.org password
            
            // Set debug level (0 = off)
            $mail->SMTPDebug = 0;
            $mail->Timeout = 10;
            $mail->SMTPKeepAlive = true;
            
            // Sender configuration
            $senderConfig = self::getFromEmailConfig($fromSender);
            $mail->setFrom($senderConfig['email'], $senderConfig['name']);
            $mail->addReplyTo(self::$replyTo, self::$appName);
            
            // Recipients
            $mail->addAddress($toEmail);
            
            // Content
            $mail->isHTML(true);
            $mail->CharSet = 'UTF-8';
            $mail->Encoding = 'base64';
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = strip_tags($htmlBody); // Plain text version
            
            // Send
            $result = $mail->send();
            
            // Log success
            $logMessage = "✅ EMAIL SENT | From: {$senderConfig['email']} | To: $toEmail | Subject: $subject";
            if (!empty($metadata)) {
                $logMessage .= " | Type: " . ($metadata['type'] ?? 'unknown');
            }
            error_log($logMessage);
            
            // Log to database if available
            self::logEmailToDatabase($toEmail, $subject, $result, $metadata, $senderConfig['email']);
            
            return $result;
            
        } catch (Exception $e) {
            error_log("❌ PHPMailer Error | To: $toEmail | Error: " . $e->getMessage());
            self::logEmailToDatabase($toEmail, $subject, false, $metadata, '');
            return false;
        }
    }
    
    /**
     * Fallback: Send via mail() function
     */
    private static function sendViaMailFunction($toEmail, $subject, $htmlBody, $fromSender, $metadata = []) {
        try {
            $senderConfig = self::getFromEmailConfig($fromSender);
            
            // Headers for HTML email
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-type: text/html; charset=UTF-8\r\n";
            $headers .= "From: " . $senderConfig['name'] . " <" . $senderConfig['email'] . ">\r\n";
            $headers .= "Reply-To: " . self::$replyTo . "\r\n";
            $headers .= "X-Mailer: " . self::$appName . "\r\n";
            
            // Send email
            $result = @mail($toEmail, $subject, $htmlBody, $headers);
            
            // Log
            $logMessage = ($result ? "✅" : "❌") . " EMAIL (mail()) | From: {$senderConfig['email']} | To: $toEmail | Subject: $subject";
            if (!empty($metadata)) {
                $logMessage .= " | Type: " . ($metadata['type'] ?? 'unknown');
            }
            error_log($logMessage);
            
            // Log to database
            self::logEmailToDatabase($toEmail, $subject, $result, $metadata, $senderConfig['email']);
            
            return $result;
            
        } catch (Exception $e) {
            error_log("❌ mail() Error | To: $toEmail | Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get sender email configuration
     */
    private static function getFromEmailConfig($sender = 'noreply') {
        return self::$fromEmails[$sender] ?? self::$fromEmails['noreply'];
    }
    
    /**
     * Get admin email address
     */
    private static function getAdminEmail() {
        return self::$fromEmails['admin']['email'];
    }
    
    /**
     * Log email to database for audit trail
     */
    private static function logEmailToDatabase($toEmail, $subject, $status, $metadata = [], $fromEmail = '') {
        try {
            global $conn;
            if (!$conn) {
                // Try to get connection if not available
                if (function_exists('getDBConnection')) {
                    $conn = getDBConnection();
                }
            }
            
            if (!$conn) {
                return; // Database not available
            }
            
            // Check if emails_log table exists
            $result = $conn->query("SHOW TABLES LIKE 'emails_log'");
            if ($result->num_rows === 0) {
                return; // Table doesn't exist
            }
            
            $type = $metadata['type'] ?? 'general';
            $bookingId = $metadata['booking_id'] ?? null;
            $propertyId = $metadata['property_id'] ?? null;
            $statusText = $status ? 'sent' : 'failed';
            $recipientName = $metadata['recipient_name'] ?? null;
            
            $stmt = $conn->prepare("
                INSERT INTO emails_log (recipient_email, recipient_name, subject, email_type, status, booking_id, property_id, sent_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            if ($stmt) {
                $stmt->bind_param("sssssii", $toEmail, $recipientName, $subject, $type, $statusText, $bookingId, $propertyId);
                $stmt->execute();
                $stmt->close();
            }
        } catch (Exception $e) {
            // Silently fail - logging shouldn't break email sending
            error_log("⚠️ Email logging error: " . $e->getMessage());
        }
    }
    
    /**
     * Get HTML template wrapper with branding
     */
    private static function wrapTemplate($content) {
        return "
        <!DOCTYPE html>
        <html lang='en'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body { font-family: 'Open Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background-color: #f5f7fa; line-height: 1.6; color: #333; }
                .email-container { max-width: 600px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #0b2b32 0%, #1e5f6b 100%); color: white; padding: 30px 20px; text-align: center; }
                .header h1 { margin: 0; font-size: 28px; font-weight: 700; letter-spacing: -0.5px; }
                .header .logo { font-size: 13px; opacity: 0.9; margin-top: 8px; font-weight: 400; }
                .content { padding: 30px 20px; color: #333; }
                .content p { margin-bottom: 15px; }
                .content h3 { color: #0b2b32; font-size: 18px; font-weight: 600; margin: 20px 0 15px 0; }
                .content ul { margin: 15px 0 15px 20px; }
                .content li { margin-bottom: 8px; color: #555; }
                .footer { background-color: #f9fafb; padding: 20px; text-align: center; font-size: 11px; color: #999; border-top: 1px solid #eee; }
                .button { display: inline-block; background: linear-gradient(135deg, #0b2b32 0%, #1e5f6b 100%); color: white; padding: 12px 28px; text-decoration: none; border-radius: 6px; margin: 15px 0; font-weight: 600; }
                .button:hover { opacity: 0.9; }
                .otp-box { background-color: #f0f7fa; padding: 20px; border-left: 5px solid #0b2b32; margin: 20px 0; font-size: 24px; font-weight: 700; letter-spacing: 4px; text-align: center; font-family: 'Courier New', monospace; color: #0b2b32; }
                .info-box { background-color: #f9fafb; padding: 15px; border-left: 4px solid #1e5f6b; margin: 15px 0; }
                .success-box { background-color: #d4edda; padding: 15px; border-left: 4px solid #28a745; margin: 15px 0; color: #155724; }
                .warning-box { background-color: #fff3cd; padding: 15px; border-left: 4px solid #ffc107; margin: 15px 0; color: #856404; }
                .error-box { background-color: #f8d7da; padding: 15px; border-left: 4px solid #dc3545; margin: 15px 0; color: #721c24; }
                .booking-details { background-color: #f9fafb; padding: 15px; border-radius: 6px; margin: 15px 0; }
                .booking-details-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #eee; }
                .booking-details-row:last-child { border-bottom: none; }
                .booking-details-label { font-weight: 600; color: #0b2b32; }
                .booking-details-value { color: #666; }
                .stars { font-size: 20px; letter-spacing: 2px; }
            </style>
        </head>
        <body>
            <div class='email-container'>
                $content
                <div class='footer'>
                    <p style='margin: 0 0 8px 0;'><strong>" . self::$appName . "</strong></p>
                    <p style='margin: 0 0 8px 0;'>© " . date('Y') . " " . self::$appName . " | support@roud.org</p>
                    <p style='margin: 0; opacity: 0.7;'>This is an automated email. Please do not reply directly to this email.</p>
                </div>
            </div>
        </body>
        </html>";
    }
    
    // ====================================
    // EMAIL TEMPLATES (10 Total)
    // ====================================
    
    /**
     * 1. OTP Verification Email
     */
    public static function sendOTPEmail($email, $otp, $fullName = '', $userType = 'guest') {
        $name = $fullName ?: 'User';
        
        $content = "
            <div class='header'>
                <h1>🔐 Verify Your Email</h1>
                <p class='logo'>Book Holiday Rentals Verification</p>
            </div>
            <div class='content'>
                <p>Hello $name,</p>
                <p>Thank you for signing up with " . self::$appName . "! Your One-Time Password (OTP) for email verification is:</p>
                
                <div class='otp-box'>$otp</div>
                
                <p style='font-size: 13px; color: #666;'><strong>⏱️ Valid for: 10 minutes</strong></p>
                
                <div class='info-box'>
                    <p><strong>Security Notice:</strong></p>
                    <p style='margin: 8px 0 0 0;'>Never share your OTP with anyone. " . self::$appName . " staff will never ask for your OTP.</p>
                </div>
                
                <p>If you did not request this verification code, please ignore this email.</p>
            </div>";
        
        $subject = "🔐 Verify Your Email – " . self::$appName;
        $htmlBody = self::wrapTemplate($content);
        
        return self::send($email, $subject, $htmlBody, 'noreply', ['type' => 'otp', 'user_type' => $userType]);
    }
    
    /**
     * 2. Guest Booking Confirmation Email
     */
    public static function sendGuestBookingConfirmation($guestEmail, $guestName, $bookingId, $propertyName, $checkIn, $checkOut, $totalAmount, $currency = 'USD', $hostName = '', $hostEmail = '') {
        $checkInFormatted = date('M d, Y', strtotime($checkIn));
        $checkOutFormatted = date('M d, Y', strtotime($checkOut));
        $nights = ceil((strtotime($checkOut) - strtotime($checkIn)) / (24 * 3600));
        
        $content = "
            <div class='header'>
                <h1>✅ Booking Confirmed!</h1>
                <p class='logo'>Your holiday rental is reserved</p>
            </div>
            <div class='content'>
                <p>Dear $guestName,</p>
                <p>Your booking request has been successfully submitted! Here are your reservation details:</p>
                
                <div class='booking-details'>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Booking ID:</span>
                        <span class='booking-details-value'>#$bookingId</span>
                    </div>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Property:</span>
                        <span class='booking-details-value'>$propertyName</span>
                    </div>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Check-in:</span>
                        <span class='booking-details-value'>$checkInFormatted</span>
                    </div>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Check-out:</span>
                        <span class='booking-details-value'>$checkOutFormatted</span>
                    </div>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Nights:</span>
                        <span class='booking-details-value'>$nights</span>
                    </div>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Total:</span>
                        <span class='booking-details-value' style='font-weight: 600; color: #28a745;'>$currency " . number_format($totalAmount, 2) . "</span>
                    </div>
                </div>
                
                " . (!empty($hostName) ? "
                <h3>Host Information</h3>
                <div class='info-box'>
                    <p><strong>$hostName</strong>" . (!empty($hostEmail) ? "<br>$hostEmail" : '') . "</p>
                </div>
                " : "") . "
                
                <div class='warning-box'>
                    <p><strong>⏳ Next Step:</strong> Your booking is awaiting host approval. You'll receive an email once the host confirms your reservation.</p>
                </div>
            </div>";
        
        $subject = "✅ Booking Confirmed – $propertyName (#$bookingId)";
        $htmlBody = self::wrapTemplate($content);
        
        return self::send($guestEmail, $subject, $htmlBody, 'noreply', ['type' => 'booking_guest_confirmed', 'booking_id' => $bookingId, 'recipient_name' => $guestName]);
    }
    
    /**
     * 3. Host Booking Notification Email
     */
    public static function sendHostBookingNotification($hostEmail, $hostName, $bookingId, $guestName, $guestEmail, $propertyName, $checkIn, $checkOut, $totalGuests, $totalAmount, $currency = 'USD') {
        $checkInFormatted = date('M d, Y', strtotime($checkIn));
        $checkOutFormatted = date('M d, Y', strtotime($checkOut));
        
        $content = "
            <div class='header'>
                <h1>📩 New Booking Received!</h1>
                <p class='logo'>Action required - Review and approve</p>
            </div>
            <div class='content'>
                <p>Hello $hostName,</p>
                <p>You have a new booking request for <strong>$propertyName</strong>:</p>
                
                <div class='booking-details'>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Booking ID:</span>
                        <span class='booking-details-value'>#$bookingId</span>
                    </div>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Guest:</span>
                        <span class='booking-details-value'>$guestName</span>
                    </div>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Check-in:</span>
                        <span class='booking-details-value'>$checkInFormatted</span>
                    </div>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Check-out:</span>
                        <span class='booking-details-value'>$checkOutFormatted</span>
                    </div>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Guests:</span>
                        <span class='booking-details-value'>$totalGuests</span>
                    </div>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Total:</span>
                        <span class='booking-details-value' style='font-weight: 600;'>$currency " . number_format($totalAmount, 2) . "</span>
                    </div>
                </div>
                
                <p><strong>Guest Email:</strong> $guestEmail</p>
                
                <div class='warning-box'>
                    <p><strong>⏳ Action Required:</strong> Please respond within 24 hours to confirm your availability.</p>
                </div>
            </div>";
        
        $subject = "📩 New Booking Request – $propertyName (#$bookingId)";
        $htmlBody = self::wrapTemplate($content);
        
        return self::send($hostEmail, $subject, $htmlBody, 'support', ['type' => 'booking_host_new', 'booking_id' => $bookingId, 'recipient_name' => $hostName]);
    }
    
    /**
     * 4. Checkout Review Reminder Email
     */
    public static function sendCheckoutReviewReminder($guestEmail, $guestName, $propertyName, $bookingId, $checkOutDate) {
        $checkOutFormatted = date('M d, Y', strtotime($checkOutDate));
        
        $content = "
            <div class='header'>
                <h1>🏠 Check Out Today!</h1>
                <p class='logo'>Share your experience</p>
            </div>
            <div class='content'>
                <p>Hello $guestName,</p>
                <p>Today is your checkout day from your stay at <strong>$propertyName</strong>.</p>
                
                <div class='info-box'>
                    <p><strong>Checkout Date:</strong> $checkOutFormatted<br>
                    <strong>Booking ID:</strong> #$bookingId</p>
                </div>
                
                <h3>Share Your Experience</h3>
                <p>Your feedback helps other travelers and property owners. Please leave a review!</p>
                
                <div class='success-box'>
                    <p style='margin: 0;'><strong>✨ Why leave a review?</strong><br>
                    Help other guests find great stays & support honest property reviews.</p>
                </div>
            </div>";
        
        $subject = "🏠 Check Out Today – Share Your Review for $propertyName";
        $htmlBody = self::wrapTemplate($content);
        
        return self::send($guestEmail, $subject, $htmlBody, 'noreply', ['type' => 'checkout_reminder', 'booking_id' => $bookingId, 'recipient_name' => $guestName]);
    }
    
    /**
     * 5. Host Review Notification Email
     */
    public static function sendHostReviewNotification($hostEmail, $hostName, $guestName, $rating, $reviewMessage, $propertyName, $bookingId) {
        $ratingStars = str_repeat('⭐', intval($rating)) . str_repeat('☆', 5 - intval($rating));
        
        $content = "
            <div class='header'>
                <h1>⭐ New Review Received!</h1>
                <p class='logo'>Guest feedback for your property</p>
            </div>
            <div class='content'>
                <p>Hello $hostName,</p>
                <p>You've received a new review for <strong>$propertyName</strong> from guest <strong>$guestName</strong>.</p>
                
                <div class='booking-details'>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Rating:</span>
                        <span class='booking-details-value stars'>$ratingStars</span>
                    </div>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Booking ID:</span>
                        <span class='booking-details-value'>#$bookingId</span>
                    </div>
                </div>
                
                <h3>Review Message</h3>
                <div class='info-box'>
                    <p style='margin: 0; font-style: italic;'>\"" . nl2br(htmlspecialchars($reviewMessage)) . "\"</p>
                </div>
                
                <div class='success-box'>
                    <p style='margin: 0;'><strong>Great work!</strong> Thank you for providing an excellent experience.</p>
                </div>
            </div>";
        
        $subject = "⭐ New $rating-Star Review – $propertyName";
        $htmlBody = self::wrapTemplate($content);
        
        return self::send($hostEmail, $subject, $htmlBody, 'support', ['type' => 'review_notification', 'booking_id' => $bookingId, 'recipient_name' => $hostName]);
    }
    
    /**
     * 6. New Property Submission (to Admin)
     */
    public static function sendAdminNewPropertyNotification($hostName, $hostEmail, $propertyTitle, $propertyType, $location, $submissionDate, $propertyId) {
        $submissionDateFormatted = date('M d, Y H:i A', strtotime($submissionDate));
        
        $content = "
            <div class='header'>
                <h1>📋 New Property Awaiting Approval</h1>
                <p class='logo'>Admin Review Required</p>
            </div>
            <div class='content'>
                <p>A new holiday rental property has been submitted for review.</p>
                
                <div class='booking-details'>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Title:</span>
                        <span class='booking-details-value'>$propertyTitle</span>
                    </div>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Type:</span>
                        <span class='booking-details-value'>$propertyType</span>
                    </div>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Location:</span>
                        <span class='booking-details-value'>$location</span>
                    </div>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Property ID:</span>
                        <span class='booking-details-value'>#$propertyId</span>
                    </div>
                </div>
                
                <h3>Host Information</h3>
                <div class='info-box'>
                    <p><strong>$hostName</strong><br>
                    $hostEmail<br>
                    <strong>Submitted:</strong> $submissionDateFormatted</p>
                </div>
                
                <div class='warning-box'>
                    <p style='margin: 0;'><strong>⏳ Status:</strong> Pending Approval</p>
                </div>
            </div>";
        
        $subject = "📋 New Property Submission – $propertyTitle (#$propertyId)";
        $htmlBody = self::wrapTemplate($content);
        
        return self::send(self::getAdminEmail(), $subject, $htmlBody, 'admin', ['type' => 'property_submitted', 'property_id' => $propertyId]);
    }
    
    /**
     * 7. Property Approved Email
     */
    public static function sendPropertyApprovedEmail($hostEmail, $hostName, $propertyTitle, $propertyId, $location = '') {
        $content = "
            <div class='header'>
                <h1>✅ Your Property Has Been Approved!</h1>
                <p class='logo'>Now accepting bookings</p>
            </div>
            <div class='content'>
                <p>Congratulations, $hostName!</p>
                <p>Your property <strong>\"$propertyTitle\"</strong> has been approved and is now live on " . self::$appName . "!</p>
                
                <div class='success-box'>
                    <p style='margin: 0;'><strong>🎉 Your property is now visible to guests and accepting bookings!</strong></p>
                </div>
                
                <h3>Next Steps</h3>
                <ul>
                    <li>Manage your calendar and availability</li>
                    <li>Set pricing and special rates</li>
                    <li>Monitor bookings in real-time</li>
                    <li>Communicate with guests</li>
                </ul>
                
                <p>Best of luck! We're excited to have you as part of the " . self::$appName . " community.</p>
            </div>";
        
        $subject = "✅ Your Property is Live – $propertyTitle (#$propertyId)";
        $htmlBody = self::wrapTemplate($content);
        
        return self::send($hostEmail, $subject, $htmlBody, 'admin', ['type' => 'property_approved', 'property_id' => $propertyId, 'recipient_name' => $hostName]);
    }
    
    /**
     * 8. Property Rejected Email
     */
    public static function sendPropertyRejectedEmail($hostEmail, $hostName, $propertyTitle, $rejectionReason = '', $propertyId = '') {
        $content = "
            <div class='header'>
                <h1>⚠️ Property Requires Revision</h1>
                <p class='logo'>Action needed before approval</p>
            </div>
            <div class='content'>
                <p>Hello $hostName,</p>
                <p>Thank you for submitting \"$propertyTitle\" to " . self::$appName . ".</p>
                
                <div class='error-box'>
                    <p style='margin: 0;'><strong>Status:</strong> Requires Revision</p>
                </div>
                
                " . (!empty($rejectionReason) ? "
                <h3>Feedback</h3>
                <div class='info-box'>
                    <p style='margin: 0;'>" . nl2br(htmlspecialchars($rejectionReason)) . "</p>
                </div>
                " : "") . "
                
                <h3>What to Do Next</h3>
                <p>Please update your property details according to the feedback and resubmit for review. Contact support@roud.org if you have questions.</p>
            </div>";
        
        $subject = "⚠️ Property Revision Required – $propertyTitle";
        $htmlBody = self::wrapTemplate($content);
        
        return self::send($hostEmail, $subject, $htmlBody, 'admin', ['type' => 'property_rejected', 'property_id' => $propertyId, 'recipient_name' => $hostName]);
    }
    
    /**
     * 9. Booking Approved (to Guest)
     */
    public static function sendGuestBookingApprovedEmail($guestEmail, $guestName, $bookingId, $propertyName, $checkIn, $checkOut, $hostName, $hostEmail, $hostPhone = '') {
        $checkInFormatted = date('M d, Y', strtotime($checkIn));
        $checkOutFormatted = date('M d, Y', strtotime($checkOut));
        
        $content = "
            <div class='header'>
                <h1>✅ Your Booking Is Confirmed!</h1>
                <p class='logo'>Ready for your holiday!</p>
            </div>
            <div class='content'>
                <p>Great news, $guestName!</p>
                <p>Your booking for <strong>$propertyName</strong> has been approved by the host!</p>
                
                <div class='success-box'>
                    <p style='margin: 0;'><strong>🎉 Your booking is confirmed!</strong></p>
                </div>
                
                <div class='booking-details'>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Booking ID:</span>
                        <span class='booking-details-value'>#$bookingId</span>
                    </div>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Check-in:</span>
                        <span class='booking-details-value'>$checkInFormatted</span>
                    </div>
                    <div class='booking-details-row'>
                        <span class='booking-details-label'>Check-out:</span>
                        <span class='booking-details-value'>$checkOutFormatted</span>
                    </div>
                </div>
                
                <h3>Host Contact Information</h3>
                <div class='info-box'>
                    <p><strong>$hostName</strong><br>
                    $hostEmail" . (!empty($hostPhone) ? "<br>$hostPhone" : "") . "</p>
                </div>
                
                <p>The host will reach out shortly with check-in details. Have a wonderful stay!</p>
            </div>";
        
        $subject = "✅ Your Booking Is Confirmed – $propertyName (#$bookingId)";
        $htmlBody = self::wrapTemplate($content);
        
        return self::send($guestEmail, $subject, $htmlBody, 'noreply', ['type' => 'booking_guest_approved', 'booking_id' => $bookingId, 'recipient_name' => $guestName]);
    }
    
    /**
     * 10. Booking Rejected (to Guest)
     */
    public static function sendGuestBookingRejectedEmail($guestEmail, $guestName, $bookingId, $propertyName, $rejectionReason = '') {
        $content = "
            <div class='header'>
                <h1>Booking Update</h1>
                <p class='logo'>Try other amazing properties</p>
            </div>
            <div class='content'>
                <p>Hello $guestName,</p>
                <p>Unfortunately, your booking for \"$propertyName\" (ID: #$bookingId) has been declined by the host.</p>
                
                " . (!empty($rejectionReason) ? "
                <h3>Host Message</h3>
                <div class='error-box'>
                    <p style='margin: 0;'>" . nl2br(htmlspecialchars($rejectionReason)) . "</p>
                </div>
                " : "") . "
                
                <h3>What's Next?</h3>
                <p>Don't worry! There are many other amazing properties on " . self::$appName . " waiting for you. Explore similar properties in the same area or try different locations.</p>
                
                <p>For assistance, contact support@roud.org</p>
            </div>";
        
        $subject = "Booking Update – Booking ID #$bookingId";
        $htmlBody = self::wrapTemplate($content);
        
        return self::send($guestEmail, $subject, $htmlBody, 'noreply', ['type' => 'booking_guest_rejected', 'booking_id' => $bookingId, 'recipient_name' => $guestName]);
    }
}

?>
