<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/connection.php';

header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

$enteredOtp = trim($_POST['otp'] ?? '');
$userId = $_SESSION['login_otp_user_id'] ?? null;
$sessionOtp = $_SESSION['login_otp'] ?? null;
$otpTime = $_SESSION['login_otp_time'] ?? 0;

if (empty($enteredOtp)) {
    echo json_encode(['status' => 'error', 'message' => 'Please enter the 6-digit OTP sent to your phone.']);
    exit;
}

if (time() - $otpTime > 300) {
    echo json_encode(['status' => 'error', 'message' => 'OTP has expired! Please click "Resend OTP" to get a new code.']);
    exit;
}

$isValid = false;
$userRow = null;

if ($userId) {
    $stmt = $conn->prepare("SELECT id, name, email, phone, role FROM users WHERE id = ? AND otp_code = ? AND otp_expiry >= NOW() LIMIT 1");
    $stmt->bind_param("is", $userId, $enteredOtp);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {
        $isValid = true;
        $userRow = $result->fetch_assoc();
    }
}

if (!$isValid && $sessionOtp && $enteredOtp === $sessionOtp && $userId) {
    $stmt = $conn->prepare("SELECT id, name, email, phone, role FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows === 1) {
        $isValid = true;
        $userRow = $result->fetch_assoc();
    }
}

if ($isValid && $userRow) {
    $_SESSION['user_id'] = $userRow['id'];
    $_SESSION['user_name'] = $userRow['name'];
    $_SESSION['user_email'] = $userRow['email'];
    $_SESSION['user_role'] = $userRow['role'];

    unset($_SESSION['login_otp']);
    unset($_SESSION['login_otp_time']);
    unset($_SESSION['login_otp_user_id']);

    $clearStmt = $conn->prepare("UPDATE users SET otp_code = NULL, otp_expiry = NULL WHERE id = ?");
    $clearStmt->bind_param("i", $userRow['id']);
    $clearStmt->execute();

    echo json_encode([
        'status' => 'success',
        'message' => 'OTP Verified Successfully! Welcome back.',
        'redirect' => 'dashboard.php'
    ]);
    exit;
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid OTP code! Please verify the 6-digit code and try again.']);
    exit;
}
?>