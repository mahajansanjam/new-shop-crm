<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(__DIR__) . '/connection.php';

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized. Please login first.']);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

$id = intval($_POST['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid customer ID.']);
    exit;
}

$name = trim($_POST['name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$alternatePhone = trim($_POST['alternate_phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$address = trim($_POST['address'] ?? '');
$landmark = trim($_POST['landmark'] ?? '');
$city = trim($_POST['city'] ?? 'Local');
$pincode = trim($_POST['pincode'] ?? '');
$khataType = trim($_POST['khata_type'] ?? 'Regular Monthly');
$creditLimit = floatval($_POST['credit_limit'] ?? 5000.00);
$currentBalance = floatval($_POST['current_balance'] ?? 0.00);
$rationPreferences = trim($_POST['ration_preferences'] ?? '');
$deliveryDay = trim($_POST['delivery_day'] ?? 'Anytime');
$customerTag = trim($_POST['customer_tag'] ?? 'Regular Customer');
$notes = trim($_POST['notes'] ?? '');
$status = trim($_POST['status'] ?? 'Active');

// 1. Validation
if (empty($name)) {
    echo json_encode(['status' => 'error', 'message' => 'Customer name is required.']);
    exit;
}

if (empty($phone)) {
    echo json_encode(['status' => 'error', 'message' => 'Primary mobile number is required.']);
    exit;
}

// 2. Check if phone is already used by another customer
$checkStmt = $conn->prepare("SELECT id, name FROM customers WHERE phone = ? AND id != ? LIMIT 1");
$checkStmt->bind_param("si", $phone, $id);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult && $checkResult->num_rows > 0) {
    $existing = $checkResult->fetch_assoc();
    echo json_encode([
        'status' => 'error',
        'message' => "Another customer ({$existing['name']}) already has mobile number: $phone"
    ]);
    exit;
}
$checkStmt->close();

// 3. Update customer
$updateStmt = $conn->prepare("UPDATE customers SET 
    name = ?, 
    phone = ?, 
    alternate_phone = ?, 
    email = ?, 
    address = ?, 
    landmark = ?, 
    city = ?, 
    pincode = ?, 
    khata_type = ?, 
    credit_limit = ?, 
    current_balance = ?, 
    ration_preferences = ?, 
    delivery_day = ?, 
    customer_tag = ?, 
    status = ?, 
    notes = ? 
    WHERE id = ?");

if ($updateStmt) {
    $updateStmt->bind_param(
        "sssssssssdddssssi",
        $name, $phone, $alternatePhone, $email,
        $address, $landmark, $city, $pincode, $khataType,
        $creditLimit, $currentBalance,
        $rationPreferences, $deliveryDay, $customerTag, $status, $notes,
        $id
    );

    if ($updateStmt->execute()) {
        $updateStmt->close();

        // Also update legacy leads table if matching phone exists
        $updateLead = $conn->prepare("UPDATE leads SET customer_name = ?, expected_amount = ?, product_interest = ? WHERE phone = ? LIMIT 1");
        if ($updateLead) {
            $updateLead->bind_param("sdss", $name, $currentBalance, $rationPreferences, $phone);
            $updateLead->execute();
            $updateLead->close();
        }

        echo json_encode([
            'status' => 'success',
            'message' => "Customer details for {$name} updated successfully."
        ]);
        exit;
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Database update failed: ' . $conn->error
        ]);
        exit;
    }
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Prepare statement failed: ' . $conn->error
    ]);
    exit;
}
