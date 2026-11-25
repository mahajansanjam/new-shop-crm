<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/connection.php';

header('Content-Type: application/json');

$action = trim($_POST['action'] ?? '');

// ==========================================
// ACTION 1: SEND OTP FOR REGISTRATION
// ==========================================
if ($action === 'send_otp') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    $captcha = trim($_POST['captcha'] ?? '');

    // 1. Validate Captcha
    if (empty($captcha)) {
        echo json_encode(['status' => 'error', 'message' => 'Please enter the security captcha code.']);
        exit;
    }

    if (!isset($_SESSION['captcha_code']) || strtoupper($captcha) !== strtoupper($_SESSION['captcha_code'])) {
        echo json_encode(['status' => 'error', 'message' => 'Incorrect captcha code! Please try again.']);
        exit;
    }

    // 2. Validate Inputs
    if (empty($name) || empty($phone) || empty($email) || empty($password) || empty($confirm_password)) {
        echo json_encode(['status' => 'error', 'message' => 'Please fill in all required fields.']);
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['status' => 'error', 'message' => 'Please enter a valid email address.']);
        exit;
    }

    if (strlen($password) < 6) {
        echo json_encode(['status' => 'error', 'message' => 'Password must be at least 6 characters long.']);
        exit;
    }

    if ($password !== $confirm_password) {
        echo json_encode(['status' => 'error', 'message' => 'Passwords do not match. Please verify both passwords.']);
        exit;
    }

    // Normalize phone
    $cleanDigits = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($cleanDigits) < 10) {
        echo json_encode(['status' => 'error', 'message' => 'Please enter a valid 10-digit mobile number.']);
        exit;
    }
    $last10 = substr($cleanDigits, -10);

    // 3. Check if Email or Phone is already registered (Direct SQL)
    $esc_email = $conn->real_escape_string($email);
    $esc_paramPhone = $conn->real_escape_string('%' . $last10);
    $checkSql = "SELECT id FROM users WHERE email = '$esc_email' OR REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', '') LIKE '$esc_paramPhone' LIMIT 1";
    $checkResult = $conn->query($checkSql);

    if ($checkResult && $checkResult->num_rows > 0) {
        echo json_encode([
            'status' => 'error',
            'message' => 'This mobile number or email is already registered in Mahajan Karyana Store. Please sign in instead.'
        ]);
        exit;
    }
    $checkStmt->close();

    // 4. Generate 6-Digit Registration OTP
    $otp = (string) random_int(100000, 999999);

    // Store in Session temporarily until verified
    $_SESSION['reg_otp'] = $otp;
    $_SESSION['reg_otp_time'] = time();
    $_SESSION['reg_name'] = $name;
    $_SESSION['reg_phone'] = $phone;
    $_SESSION['reg_email'] = $email;
    $_SESSION['reg_password'] = password_hash($password, PASSWORD_DEFAULT);

    // 5. SMS Gateway Hook (For Live SMS)
    /*
    $apiKey = "YOUR_FAST2SMS_API_KEY";
    $fields = [
        "route" => "otp",
        "variables_values" => $otp,
        "numbers" => $last10
    ];
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => "https://www.fast2sms.com/dev/bulkV2",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($fields),
        CURLOPT_HTTPHEADER => ["authorization: " . $apiKey, "Content-Type: application/json"]
    ]);
    curl_exec($curl);
    curl_close($curl);
    */

    $maskedPhone = '+91 ' . substr($last10, 0, 2) . '******' . substr($last10, -2);

    echo json_encode([
        'status' => 'success',
        'message' => 'OTP dispatched successfully to your mobile number!',
        'masked_phone' => $maskedPhone,
        'otp_code' => $otp
    ]);
    exit;
}

// ==========================================
// ACTION 2: VERIFY OTP & COMPLETE REGISTRATION
// ==========================================
if ($action === 'verify_and_register') {
    $enteredOtp = trim($_POST['otp'] ?? '');
    $sessionOtp = $_SESSION['reg_otp'] ?? '';
    $otpTime = $_SESSION['reg_otp_time'] ?? 0;

    if (empty($enteredOtp)) {
        echo json_encode(['status' => 'error', 'message' => 'Please enter the 6-digit OTP code.']);
        exit;
    }

    if (empty($sessionOtp) || !isset($_SESSION['reg_name'])) {
        echo json_encode(['status' => 'error', 'message' => 'Session expired. Please re-fill the registration form.']);
        exit;
    }

    // Check 5-minute expiry (300 seconds)
    if (time() - $otpTime > 300) {
        echo json_encode(['status' => 'error', 'message' => 'OTP has expired! Please request a new OTP.']);
        exit;
    }

    if ($enteredOtp !== $sessionOtp) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid OTP code! Please enter the correct 6-digit code.']);
        exit;
    }

    // OTP Valid! Insert user into database
    $name = $_SESSION['reg_name'];
    $email = $_SESSION['reg_email'];
    $phone = $_SESSION['reg_phone'];
    $hashedPassword = $_SESSION['reg_password'];
    $role = 'staff';
    $provider = 'local';

    $esc_name = $conn->real_escape_string($name);
    $esc_email = $conn->real_escape_string($email);
    $esc_phone = $conn->real_escape_string($phone);
    $esc_hashed = $conn->real_escape_string($hashedPassword);
    $esc_role = $conn->real_escape_string($role);
    $esc_provider = $conn->real_escape_string($provider);

    $insertSql = "INSERT INTO users (name, email, phone, password, role, provider) 
                  VALUES ('$esc_name', '$esc_email', '$esc_phone', '$esc_hashed', '$esc_role', '$esc_provider')";

    if ($conn->query($insertSql)) {
        // Clear registration session data
            unset($_SESSION['reg_otp']);
            unset($_SESSION['reg_otp_time']);
            unset($_SESSION['reg_name']);
            unset($_SESSION['reg_phone']);
            unset($_SESSION['reg_email']);
            unset($_SESSION['reg_password']);

            echo json_encode([
                'status' => 'success',
                'message' => 'You are registered successfully! Welcome to Mahajan Karyana Store.',
                'redirect' => 'login.php?registered=1'
            ]);
            exit;
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $conn->error]);
            exit;
        }
    }

echo json_encode(['status' => 'error', 'message' => 'Invalid action.']);
exit;
?>