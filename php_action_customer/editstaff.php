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
    echo json_encode(['status' => 'error', 'message' => 'Invalid staff ID.']);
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

// 2. Check if phone already used by another staff
$checkStmt = $conn->prepare("SELECT id, name FROM `staff` WHERE phone = ? AND id != ? LIMIT 1");
$checkStmt->bind_param("si", $phone, $id);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult && $checkResult->num_rows > 0) {
    $existing = $checkResult->fetch_assoc();
    echo json_encode([
        'status' => 'error',
        'message' => "Another staff member ({$existing['name']}) already has mobile number: $phone"
    ]);
    exit;
}
$checkStmt->close();

// 3. Update staff member
$updateStmt = $conn->prepare("UPDATE `staff` SET 
    name = ?, 
    phone = ?, 
    alternate_phone = ?, 
    email = ?, 
    role = ?, 
    salary = ?, 
    joining_date = ?, 
    address = ?, 
    shift_timing = ?, 
    id_proof_number = ?, 
    status = ?, 
    notes = ? 
    WHERE id = ?");

if ($updateStmt) {
    $updateStmt->bind_param(
        "sssssdssssssi",
        $name, $phone, $alternatePhone, $email,
        $role, $salary, $joiningDate, $address,
        $shiftTiming, $idProofNumber, $status, $notes,
        $id
    );

    if ($updateStmt->execute()) {
        $updateStmt->close();
        echo json_encode([
            'status' => 'success',
            'message' => "Staff details for \"{$name}\" updated successfully."
        ]);
        exit;
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database update error: ' . $conn->error]);
        exit;
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database prepare error: ' . $conn->error]);
    exit;
}
