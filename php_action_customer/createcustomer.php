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
$openingBalance = floatval($_POST['opening_balance'] ?? 0.00);
$currentBalance = $openingBalance;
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

// 2. Check if phone already registered in customers table
$checkStmt = $conn->prepare("SELECT id, name FROM customers WHERE phone = ? LIMIT 1");
$checkStmt->bind_param("s", $phone);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult && $checkResult->num_rows > 0) {
    $existing = $checkResult->fetch_assoc();
    echo json_encode([
        'status' => 'error',
        'message' => "A customer with mobile number ($phone) already exists: " . htmlspecialchars($existing['name'])
    ]);
    exit;
}
$checkStmt->close();

// 3. Generate unique Customer Code (e.g. CUST-1001)
$countQuery = $conn->query("SELECT MAX(id) as max_id FROM customers");
$maxId = intval($countQuery->fetch_assoc()['max_id'] ?? 0);
$customerCode = 'CUST-' . str_pad($maxId + 1, 4, '0', STR_PAD_LEFT);

// 4. Insert Customer
$insertStmt = $conn->prepare("INSERT INTO customers (
    customer_code, name, phone, alternate_phone, email, 
    address, landmark, city, pincode, khata_type, 
    credit_limit, opening_balance, current_balance, 
    ration_preferences, delivery_day, customer_tag, status, notes
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

if ($insertStmt) {
    $insertStmt->bind_param(
        "ssssssssssdddsssss",
        $customerCode, $name, $phone, $alternatePhone, $email,
        $address, $landmark, $city, $pincode, $khataType,
        $creditLimit, $openingBalance, $currentBalance,
        $rationPreferences, $deliveryDay, $customerTag, $status, $notes
    );

    if ($insertStmt->execute()) {
        $newCustomerId = $insertStmt->insert_id;
        $insertStmt->close();

        // Also add a corresponding entry to leads/khata for backward compatibility if needed
        $conn->query("INSERT INTO leads (customer_name, phone, email, product_interest, expected_amount, status) VALUES (
            '" . $conn->real_escape_string($name) . "',
            '" . $conn->real_escape_string($phone) . "',
            '" . $conn->real_escape_string($email) . "',
            '" . $conn->real_escape_string($rationPreferences ?: 'Monthly Ration') . "',
            " . $openingBalance . ",
            'New'
        )");

        // Mailtrap Welcome Email Dispatch
        require_once dirname(__DIR__) . '/mailer.php';
        $emailResult = sendCustomerWelcomeEmail([
            'id' => $newCustomerId,
            'customer_code' => $customerCode,
            'name' => $name,
            'phone' => $phone,
            'alternate_phone' => $alternatePhone,
            'email' => $email,
            'address' => $address,
            'landmark' => $landmark,
            'city' => $city,
            'pincode' => $pincode,
            'khata_type' => $khataType,
            'credit_limit' => $creditLimit,
            'opening_balance' => $openingBalance,
            'ration_preferences' => $rationPreferences,
            'delivery_day' => $deliveryDay,
            'customer_tag' => $customerTag
        ]);

        echo json_encode([
            'status' => 'success',
            'message' => "Customer \"$name\" ($customerCode) added successfully to Mahajan Karyana Store!",
            'customer_id' => $newCustomerId,
            'customer_code' => $customerCode,
            'customer_name' => $name,
            'email' => $email,
            'email_sent' => $emailResult['success'] ?? false,
            'email_message' => $emailResult['message'] ?? '',
            'email_needs_config' => $emailResult['needs_config'] ?? false
        ]);
        exit;
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database execution error: ' . $conn->error]);
        exit;
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database prepare error: ' . $conn->error]);
    exit;
}
?>