<?php
header('Content-Type: application/json');
require_once '../config.php';
require_once '../helpers/PropertyJsonManager.php';

$conn = getDBConnection();
if (!$conn) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['success' => false, 'message' => 'Invalid request method']);
}

$data = json_decode(file_get_contents('php://input'), true);
$hostId = $_SESSION['host_id'] ?? 0;
$propertyId = isset($data['property_id']) ? intval($data['property_id']) : 0;
$basePrice = isset($data['base_price']) ? floatval($data['base_price']) : 0;
$currency = sanitizeInput($data['currency'] ?? 'USD');
$weeklyDiscount = isset($data['weekly_discount']) ? intval($data['weekly_discount']) : 0;
$monthlyDiscount = isset($data['monthly_discount']) ? intval($data['monthly_discount']) : 0;
$cancellationPolicy = sanitizeInput($data['cancellation_policy'] ?? 'flexible');
$customPrices = $data['custom_prices'] ?? [];

// Handle custom pricing
$customPriceNames = '';
$customPriceValues = '';
if (!empty($customPrices) && is_array($customPrices)) {
    $names = $customPrices['names'] ?? [];
    $values = $customPrices['values'] ?? [];
    if (!empty($names) && !empty($values)) {
        $customPriceNames = implode('|', array_map('sanitizeInput', $names));
        $customPriceValues = implode('|', array_map(function($v) { return floatval($v); }, $values));
    }
}

if ($hostId <= 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: host_id required']);
}

if ($propertyId <= 0) {
    error_log("Save Pricing Error - Invalid Property ID. Received: " . var_export($data['property_id'], true));
    sendJSON(['success' => false, 'message' => 'Property ID is required']);
}

if ($basePrice <= 0) {
    sendJSON(['success' => false, 'message' => 'Base price must be greater than 0']);
}

// Verify host exists
$stmt = $conn->prepare("SELECT id FROM users WHERE id = ? AND role = 'host'");
$stmt->bind_param('i', $hostId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    sendJSON(['success' => false, 'message' => 'Unauthorized: Invalid host']);
}
$stmt->close();

// Verify ownership
$stmt = $conn->prepare("SELECT host_id FROM properties WHERE id = ?");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    error_log("VALIDATION FAILED: Property $propertyId not found");
    sendJSON(['success' => false, 'message' => 'Property not found']);
}

$prop = $result->fetch_assoc();
if ($prop['host_id'] !== $hostId) {
    error_log("VALIDATION FAILED: Host $hostId does not own property $propertyId (actual owner: {$prop['host_id']})");
    sendJSON(['success' => false, 'message' => 'Unauthorized']);
}
$stmt->close();

// Check if pricing exists
$stmt = $conn->prepare("SELECT id FROM property_pricing WHERE property_id = ?");
$stmt->bind_param('i', $propertyId);
$stmt->execute();
$result = $stmt->get_result();
$pricingExists = $result->num_rows > 0;
$stmt->close();
error_log("SAVE PRICING: Pricing exists for property $propertyId: " . ($pricingExists ? 'YES' : 'NO'));

if ($pricingExists) {
    error_log("SAVE PRICING: Updating existing pricing for property $propertyId");
    $stmt = $conn->prepare("UPDATE property_pricing SET base_price = ?, currency = ?, weekly_discount = ?, monthly_discount = ?, cancellation_policy = ?, custom_price_names = ?, custom_price_values = ? WHERE property_id = ?");
    $stmt->bind_param('dsiisssi', $basePrice, $currency, $weeklyDiscount, $monthlyDiscount, $cancellationPolicy, $customPriceNames, $customPriceValues, $propertyId);
} else {
    error_log("SAVE PRICING: Creating new pricing record for property $propertyId");
    $stmt = $conn->prepare("INSERT INTO property_pricing (property_id, base_price, currency, weekly_discount, monthly_discount, cancellation_policy, custom_price_names, custom_price_values) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('idsiisss', $propertyId, $basePrice, $currency, $weeklyDiscount, $monthlyDiscount, $cancellationPolicy, $customPriceNames, $customPriceValues);
}

if (!$stmt->execute()) {
    error_log("SAVE PRICING ERROR: Database execution failed. Error: " . $stmt->error);
    sendJSON(['success' => false, 'message' => 'Error saving pricing to database']);
}
$stmt->close();

// Update JSON pricing section
$customPricesArray = PropertyJsonManager::parseCustomPrices($customPriceNames, $customPriceValues);
$pricingData = [
    'base_price' => floatval($basePrice),
    'currency' => $currency,
    'weekly_discount' => intval($weeklyDiscount),
    'monthly_discount' => intval($monthlyDiscount),
    'cancellation_policy' => $cancellationPolicy,
    'custom_prices' => $customPricesArray
];
PropertyJsonManager::updatePropertyJson($propertyId, ['pricing' => $pricingData]);

error_log("SAVE PRICING SUCCESS - Property $propertyId, Base Price: $basePrice, Custom Prices: " . json_encode($customPricesArray));
sendJSON(['success' => true, 'message' => 'Pricing saved successfully']);
?>