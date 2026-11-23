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
$role = trim($_POST['role'] ?? 'Store Helper / Packer');
$salary = floatval($_POST['salary'] ?? 0.00);
$joiningDate = !empty($_POST['joining_date']) ? trim($_POST['joining_date']) : date('Y-m-d');
$address = trim($_POST['address'] ?? '');
$shiftTiming = trim($_POST['shift_timing'] ?? 'Full Day (8 AM - 8 PM)');
$idProofNumber = trim($_POST['id_proof_number'] ?? '');
$status = trim($_POST['status'] ?? 'Active');
$notes = trim($_POST['notes'] ?? '');

// 1. Validation
if (empty($name)) {
    echo json_encode(['status' => 'error', 'message' => 'Staff full name is required.']);
    exit;
}

if (empty($phone)) {
    echo json_encode(['status' => 'error', 'message' => 'Primary mobile number is required.']);
    exit;
}

// 2. Check if phone is already registered in staff
$checkStmt = $conn->prepare("SELECT id, name FROM `staff` WHERE phone = ? LIMIT 1");
$checkStmt->bind_param("s", $phone);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult && $checkResult->num_rows > 0) {
    $existing = $checkResult->fetch_assoc();
    echo json_encode([
        'status' => 'error',
        'message' => "A staff member with mobile number ({$phone}) already exists: " . htmlspecialchars($existing['name'])
    ]);
    exit;
}
$checkStmt->close();

// 3. Generate unique Staff Code (e.g. STF-0001)
$countQuery = $conn->query("SELECT MAX(id) as max_id FROM `staff`");
$maxId = intval($countQuery->fetch_assoc()['max_id'] ?? 0);
$staffCode = 'STF-' . str_pad($maxId + 1, 4, '0', STR_PAD_LEFT);

// 4. Insert Staff Record
$insertStmt = $conn->prepare("INSERT INTO `staff` (
    staff_code, name, phone, alternate_phone, email,
    role, salary, joining_date, address, shift_timing,
    id_proof_number, status, notes
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

if ($insertStmt) {
    $insertStmt->bind_param(
        "ssssssdssssss",
        $staffCode, $name, $phone, $alternatePhone, $email,
        $role, $salary, $joiningDate, $address, $shiftTiming,
        $idProofNumber, $status, $notes
    );

    if ($insertStmt->execute()) {
        $newStaffId = $insertStmt->insert_id;
        $insertStmt->close();

        echo json_encode([
            'status' => 'success',
            'message' => "Staff member \"{$name}\" ({$staffCode}) added successfully to Mahajan Karyana Store!",
            'staff_id' => $newStaffId,
            'staff_code' => $staffCode,
            'staff_name' => $name,
            'role' => $role
        ]);
        exit;
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database execution failed: ' . $conn->error]);
        exit;
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database prepare failed: ' . $conn->error]);
    exit;
}
