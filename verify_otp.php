<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Asia/Kolkata');
require_once __DIR__ . '/connection.php';

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

$enteredOtp = trim($_POST['otp'] ?? '');
$enteredOtp = preg_replace('/\D/', '', $enteredOtp);

if (empty($enteredOtp) || strlen($enteredOtp) < 6) {
    echo json_encode(['status' => 'error', 'message' => 'Please enter the complete 6-digit OTP code.']);
    exit;
}

$sessionOtp = $_SESSION['login_otp'] ?? null;
$sessionUserId = $_SESSION['login_otp_user_id'] ?? null;
$userRow = null;
$isValid = false;

// 1. Check by session OTP and session user ID (Direct SQL, No prepare)
if (!empty($sessionOtp) && $enteredOtp === (string)$sessionOtp && !empty($sessionUserId)) {
    $esc_user_id = intval($sessionUserId);
    $res = $conn->query("SELECT id, name, email, phone, role FROM users WHERE id = $esc_user_id LIMIT 1");
    if ($res && $res->num_rows === 1) {
        $userRow = $res->fetch_assoc();
        $isValid = true;
    }
}

// 2. Check by database otp_code directly (Direct SQL, No prepare)
if (!$isValid) {
    $esc_otp = $conn->real_escape_string($enteredOtp);
    $res = $conn->query("SELECT id, name, email, phone, role FROM users WHERE otp_code = '$esc_otp' LIMIT 1");
    if ($res && $res->num_rows === 1) {
        $userRow = $res->fetch_assoc();
        $isValid = true;
    }
}

if ($isValid && $userRow) {
    $_SESSION['user_id'] = $userRow['id'];
    $_SESSION['user_name'] = $userRow['name'];
    $_SESSION['user_email'] = $userRow['email'];
    $_SESSION['user_phone'] = $userRow['phone'];
    $_SESSION['user_role'] = $userRow['role'];

    // Clear OTP in DB and session so it cannot be reused (Direct SQL, No prepare)
    $clean_id = intval($userRow['id']);
    $conn->query("UPDATE users SET otp_code = NULL, otp_expiry = NULL WHERE id = $clean_id");

    unset($_SESSION['login_otp']);
    unset($_SESSION['login_otp_time']);
    unset($_SESSION['login_otp_user_id']);
    unset($_SESSION['login_otp_phone']);

    echo json_encode([
        'status' => 'success',
        'message' => 'OTP Verified Successfully! Welcome back.',
        'redirect' => 'dashboard.php'
    ]);
    exit;
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Invalid OTP code! Please verify the 6-digit code or click Resend.'
    ]);
    exit;
}
