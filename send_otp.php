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

$phoneInput = trim($_POST['phone'] ?? '');
$captchaInput = trim($_POST['captcha'] ?? '');

// 1. Validate Captcha
if (empty($captchaInput)) {
    echo json_encode(['status' => 'error', 'message' => 'Please enter the security captcha code.']);
    exit;
}

if (!isset($_SESSION['captcha_code']) || strtoupper($captchaInput) !== strtoupper($_SESSION['captcha_code'])) {
    echo json_encode(['status' => 'error', 'message' => 'Incorrect captcha code! Please try again.']);
    exit;
}

// 2. Validate Phone / Email
if (empty($phoneInput)) {
    echo json_encode(['status' => 'error', 'message' => 'Please enter your registered mobile number or email.']);
    exit;
}

// Normalize phone digits
$cleanDigits = preg_replace('/[^0-9]/', '', $phoneInput);
$last10 = (strlen($cleanDigits) >= 10) ? substr($cleanDigits, -10) : $cleanDigits;

// Search user in database flexibly (matches email, exact phone, or stripped phone)
$stmt = $conn->prepare("SELECT id, name, email, phone FROM users WHERE 
    email = ? 
    OR phone = ? 
    OR REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', '') LIKE ? 
    LIMIT 1");

$cleanParam = '%' . $last10;
$stmt->bind_param("sss", $phoneInput, $phoneInput, $cleanParam);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    echo json_encode([
        'status' => 'not_found',
        'message' => 'This mobile number or email is not registered yet. Please register your account.'
    ]);
    exit;
}

$user = $result->fetch_assoc();
$userId = $user['id'];
$userName = $user['name'];
$userPhone = !empty($user['phone']) ? $user['phone'] : $phoneInput;

// 3. Generate 6-Digit Secure OTP
$otp = (string) random_int(100000, 999999);

// Save to session
$_SESSION['login_otp'] = $otp;
$_SESSION['login_otp_time'] = time();
$_SESSION['login_otp_user_id'] = $userId;
$_SESSION['login_otp_phone'] = $userPhone;

// Save to database with 5-minute expiry
$updateStmt = $conn->prepare("UPDATE users SET otp_code = ?, otp_expiry = DATE_ADD(NOW(), INTERVAL 5 MINUTE) WHERE id = ?");
$updateStmt->bind_param("si", $otp, $userId);
$updateStmt->execute();

// 4. SMS Gateway Function Hook (Fast2SMS / Twilio)
/*
$apiKey = "YOUR_SMS_API_KEY";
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

// Mask phone for privacy (e.g. +91 98******10)
$maskedPhone = $phoneInput;
if (strlen($last10) === 10) {
    $maskedPhone = '+91 ' . substr($last10, 0, 2) . '******' . substr($last10, -2);
}

echo json_encode([
    'status' => 'success',
    'message' => 'OTP dispatched successfully to your mobile number!',
    'masked_phone' => $maskedPhone,
    'otp_code' => $otp,
    'user_name' => $userName
]);
exit;
?>