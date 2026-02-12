<?php
// ========================
// COMPLETE REGISTRATION API
// ========================
// Handles both guest and host registration completion
// For guests: updates details and marks account as verified
// For hosts: creates package record and handles payment info

header('Content-Type: application/json');
require_once '../config.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON([
        'success' => false,
        'message' => 'Only POST method allowed'
    ]);
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    sendJSON([
        'success' => false,
        'message' => 'Invalid JSON input'
    ]);
}

// Determine if this is a host or guest registration
$is_host_registration = isset($input['host_id']) || isset($input['package_type']);

if ($is_host_registration) {
    // ========================
    // HOST REGISTRATION - Package & Payment Handler
    // ========================
    
    // Validate required fields for host
    if (empty($input['host_id'])) {
        http_response_code(400);
        sendJSON(["success" => false, "message" => "Host ID is required"]);
    }

    if (empty($input['package_type']) || !in_array($input['package_type'], ["basic", "premium"])) {
        http_response_code(400);
        error_log("Invalid package type received: " . json_encode($input));
        sendJSON(["success" => false, "message" => "Invalid package type. Received: " . ($input['package_type'] ?? 'empty')]);
    }

    $host_id = intval($input['host_id']);
    $package_type = $input['package_type'];
    $is_paid = isset($input['is_paid']) ? intval($input['is_paid']) : 0;
    $transaction_id = $input['transaction_id'] ?? null;
    $payment_method = $input['payment_method'] ?? null;
    $cardholder_name = $input['cardholder_name'] ?? null;
    $card_last_four = $input['card_last_four'] ?? null;
    $email = $input['email'] ?? null;
    $amount = isset($input['amount']) ? floatval($input['amount']) : ($package_type === "premium" ? 79.00 : 29.00);

    // Map package type to package name
    $package_names = [
        "basic" => "Basic Package",
        "premium" => "Premium Package",
    ];
    $package_name = $package_names[$package_type];

    // Determine billing cycle
    $billing_cycle = "one-time";

    // Calculate expiry date (1 year from now for one-time payment)
    $expiry_date = date("Y-m-d H:i:s", strtotime("+1 year"));

    // Payment date (if paid)
    $payment_date = $is_paid ? date("Y-m-d H:i:s") : null;

    // Begin transaction for data consistency
    $conn->begin_transaction();

    try {
        // Check if host_packages record already exists
        $check_query = "SELECT id FROM host_packages WHERE host_id = ?";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bind_param("i", $host_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $check_stmt->close();

        if ($check_result->num_rows > 0) {
            // Update existing record
            if ($is_paid) {
                // If paying, include payment_date
                $update_query = "
                    UPDATE host_packages 
                    SET 
                        package_type = ?,
                        package_name = ?,
                        is_paid = ?,
                        transaction_id = ?,
                        payment_method = ?,
                        payment_date = ?,
                        price = ?,
                        billing_cycle = ?,
                        expiry_date = ?,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE host_id = ?
                ";
                $update_stmt = $conn->prepare($update_query);
                $update_stmt->bind_param(
                    "ssisssdssi",
                    $package_type,
                    $package_name,
                    $is_paid,
                    $transaction_id,
                    $payment_method,
                    $payment_date,
                    $amount,
                    $billing_cycle,
                    $expiry_date,
                    $host_id
                );
            } else {
                // If not paying, don't set payment_date
                $update_query = "
                    UPDATE host_packages 
                    SET 
                        package_type = ?,
                        package_name = ?,
                        is_paid = ?,
                        transaction_id = ?,
                        payment_method = ?,
                        price = ?,
                        billing_cycle = ?,
                        expiry_date = ?,
                        updated_at = CURRENT_TIMESTAMP
                    WHERE host_id = ?
                ";
                $update_stmt = $conn->prepare($update_query);
                $update_stmt->bind_param(
                    "ssissdssi",
                    $package_type,
                    $package_name,
                    $is_paid,
                    $transaction_id,
                    $payment_method,
                    $amount,
                    $billing_cycle,
                    $expiry_date,
                    $host_id
                );
            }
            $update_stmt->execute();
            $update_stmt->close();
        } else {
            // Insert new record
            $insert_query = "
                INSERT INTO host_packages (
                    host_id,
                    package_type,
                    package_name,
                    is_paid,
                    transaction_id,
                    payment_method,
                    payment_date,
                    price,
                    billing_cycle,
                    expiry_date,
                    notes
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
                    ?
                )
            ";
            $insert_stmt = $conn->prepare($insert_query);
            
            // Prepare notes
            $notes = "Account created via registration. ";
            if ($is_paid) {
                $notes .= "Payment received via {$payment_method}. ";
                if (!empty($card_last_four)) {
                    $notes .= "Card ending in {$card_last_four}.";
                }
            } else {
                $notes .= "Payment pending. User can upgrade or pay later.";
            }

            $insert_stmt->bind_param(
                "ississsdsss",
                $host_id,
                $package_type,
                $package_name,
                $is_paid,
                $transaction_id,
                $payment_method,
                $payment_date,
                $amount,
                $billing_cycle,
                $expiry_date,
                $notes
            );
            $insert_stmt->execute();
            $insert_stmt->close();
        }

        // Optional: Update users table current_package if column exists
        // This provides quick access without joining tables
        $update_user_query = "
            UPDATE users 
            SET current_package = ?, is_verified = 1
            WHERE id = ?
        ";
        $user_stmt = $conn->prepare($update_user_query);
        if ($user_stmt) {
            $user_stmt->bind_param("si", $package_type, $host_id);
            $user_stmt->execute();
            $user_stmt->close();
        }

        // Commit transaction
        $conn->commit();

        // Log the event
        $log_message = "Host #$host_id registered with $package_type package. Payment: " . ($is_paid ? "Completed (TXN: $transaction_id)" : "Pending");
        error_log($log_message);

        // Return success response
        http_response_code(200);
        sendJSON([
            "success" => true,
            "message" => "Registration completed successfully",
            "data" => [
                "host_id" => $host_id,
                "package_type" => $package_type,
                "package_name" => $package_name,
                "is_paid" => $is_paid,
                "transaction_id" => $transaction_id,
                "expiry_date" => $expiry_date,
            ],
        ]);

    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        http_response_code(500);
        sendJSON([
            "success" => false,
            "message" => "Database error: " . $e->getMessage(),
        ]);
        error_log("Complete Registration Error: " . $e->getMessage());
    }

} else {
    // ========================
    // GUEST REGISTRATION - Standard guest details handler
    // ========================
    
    // Check authentication - should have temp session from OTP
    if (!isset($_SESSION['temp_user_id']) || $_SESSION['user_role'] !== 'guest') {
        sendJSON([
            'success' => false,
            'message' => 'Unauthorized. Please verify your email first.'
        ]);
    }

    $user_id = $_SESSION['temp_user_id'];

    // Extract and sanitize required fields
    $phone = isset($input['phone']) ? sanitizeInput($input['phone']) : '';
    $address = isset($input['address']) ? sanitizeInput($input['address']) : '';
    $city = isset($input['city']) ? sanitizeInput($input['city']) : '';
    $pin_code = isset($input['pin_code']) ? sanitizeInput($input['pin_code']) : '';
    $country = isset($input['country']) ? sanitizeInput($input['country']) : '';

    // Validate required fields
    if (empty($phone) || empty($address) || empty($city) || empty($pin_code) || empty($country)) {
        sendJSON([
            'success' => false,
            'message' => 'All fields are required'
        ]);
    }

    // Optional bio
    $bio = isset($input['bio']) ? sanitizeInput($input['bio']) : '';

    // First check if guest_details exists for this user
    $checkStmt = $conn->prepare("SELECT id FROM guest_details WHERE user_id = ?");
    $checkStmt->bind_param("i", $user_id);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    $guestDetailsExists = $checkResult->num_rows > 0;
    $checkStmt->close();

    if ($guestDetailsExists) {
        // Update existing record
        $stmt = $conn->prepare("UPDATE guest_details SET phone = ?, address = ?, city = ?, pin_code = ?, country = ?, bio = ? WHERE user_id = ?");
        $stmt->bind_param("ssssssi", $phone, $address, $city, $pin_code, $country, $bio, $user_id);
    } else {
        // Insert new record
        $stmt = $conn->prepare("INSERT INTO guest_details (user_id, email, phone, address, city, pin_code, country, bio) VALUES (?, (SELECT email FROM users WHERE id = ?), ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iissssss", $user_id, $user_id, $phone, $address, $city, $pin_code, $country, $bio);
    }

    if (!$stmt) {
        sendJSON([
            'success' => false,
            'message' => 'Database error: ' . $conn->error
        ]);
    }

    if (!$stmt->execute()) {
        sendJSON([
            'success' => false,
            'message' => 'Failed to update guest details: ' . $stmt->error
        ]);
    }

    $stmt->close();

    // Mark user account as fully verified
    $stmt = $conn->prepare("UPDATE users SET is_verified = 1 WHERE id = ?");

    if (!$stmt) {
        sendJSON([
            'success' => false,
            'message' => 'Database error: ' . $conn->error
        ]);
    }

    $stmt->bind_param("i", $user_id);

    if (!$stmt->execute()) {
        sendJSON([
            'success' => false,
            'message' => 'Failed to verify account: ' . $stmt->error
        ]);
    }

    $stmt->close();

    // NOW set the full session - account is fully verified
    $_SESSION['user_id'] = $user_id;
    $_SESSION['user_role'] = 'guest';
    $_SESSION['account_verified'] = 1;

    // Clear temp session
    unset($_SESSION['temp_user_id']);
    unset($_SESSION['email_verified']);

    // Fetch updated guest details
    $stmt = $conn->prepare("SELECT * FROM guest_details WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $details = $result->fetch_assoc();
    $stmt->close();

    sendJSON([
        'success' => true,
        'message' => 'Registration completed successfully!',
        'guest_details' => $details,
        'redirect' => 'findrooms.html'
    ]);
}

$conn->close();
?>

