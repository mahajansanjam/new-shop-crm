<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/connection.php';

header('Content-Type: application/json; charset=utf-8');

// Verhoeff Algorithm Implementation for Aadhaar 12-digit validation
class Verhoeff {
    private static $d = [
        [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
        [1, 2, 3, 4, 0, 6, 7, 8, 9, 5],
        [2, 3, 4, 0, 1, 7, 8, 9, 5, 6],
        [3, 4, 0, 1, 2, 8, 9, 5, 6, 7],
        [4, 0, 1, 2, 3, 9, 5, 6, 7, 8],
        [5, 9, 8, 7, 6, 0, 4, 3, 2, 1],
        [6, 5, 9, 8, 7, 1, 0, 4, 3, 2],
        [7, 6, 5, 9, 8, 2, 1, 0, 4, 3],
        [8, 7, 6, 5, 9, 3, 2, 1, 0, 4],
        [9, 8, 7, 6, 5, 4, 3, 2, 1, 0]
    ];

    private static $p = [
        [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
        [1, 5, 7, 6, 2, 8, 3, 0, 9, 4],
        [5, 8, 0, 3, 7, 9, 6, 1, 4, 2],
        [8, 9, 1, 6, 0, 4, 3, 5, 2, 7],
        [9, 4, 5, 3, 1, 2, 6, 8, 7, 0],
        [4, 2, 8, 6, 5, 7, 3, 9, 0, 1],
        [2, 7, 9, 3, 8, 0, 6, 4, 1, 5],
        [7, 0, 4, 6, 9, 1, 3, 2, 5, 8]
    ];

    public static function validate($num) {
        $num = preg_replace('/\D/', '', (string)$num);
        if (strlen($num) !== 12) {
            return false;
        }
        // Aadhaar cannot start with 0 or 1
        if ($num[0] === '0' || $num[0] === '1') {
            return false;
        }

        $c = 0;
        $rev = array_reverse(str_split($num));
        foreach ($rev as $i => $digit) {
            $c = self::$d[$c][self::$p[$i % 8][(int)$digit]];
        }
        return $c === 0;
    }
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Save verification result
if ($action === 'save_verification') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized. Please login.']);
        exit;
    }

    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true);
    if (!$data) {
        $data = $_POST;
    }

    $aadhaar_number = preg_replace('/\D/', '', $data['aadhaar_number'] ?? '');
    $person_name = trim($data['person_name'] ?? 'Not Detected');
    $dob = trim($data['dob'] ?? '');
    $gender = trim($data['gender'] ?? '');
    $address = trim($data['address'] ?? '');
    $card_photo = $data['card_photo'] ?? null;
    $verification_mode = trim($data['verification_mode'] ?? 'LIVE_CAMERA');
    $confidence_score = intval($data['confidence_score'] ?? 95);

    if (empty($aadhaar_number) || strlen($aadhaar_number) !== 12) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Invalid Aadhaar number format. Must be 12 digits.'
        ]);
        exit;
    }

    $verhoeff_valid = Verhoeff::validate($aadhaar_number) ? 1 : 0;
    $masked_aadhaar = 'XXXX XXXX ' . substr($aadhaar_number, -4);
    $verification_code = 'KYC-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

    // Save photo if it's base64 data URI to file or keep as data
    $photo_path = null;
    if (!empty($card_photo) && strpos($card_photo, 'data:image') === 0) {
        $upload_dir = __DIR__ . '/uploads/kyc_cards/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $parts = explode(',', $card_photo);
        if (count($parts) === 2) {
            $imgData = base64_decode($parts[1]);
            $fileName = 'aadhaar_' . time() . '_' . rand(1000, 9999) . '.jpg';
            $filePath = $upload_dir . $fileName;
            if (file_put_contents($filePath, $imgData)) {
                $photo_path = 'uploads/kyc_cards/' . $fileName;
            }
        }
    }

    $status = ($verhoeff_valid === 1) ? 'VERIFIED' : 'SUSPICIOUS_CHECKSUM_FAILED';
    $stored_photo = $photo_path ?? $card_photo;

    // Direct clean SQL without stmt or prepare
    $esc_code = $conn->real_escape_string($verification_code);
    $esc_num = $conn->real_escape_string($aadhaar_number);
    $esc_masked = $conn->real_escape_string($masked_aadhaar);
    $esc_name = $conn->real_escape_string($person_name);
    $esc_dob = $conn->real_escape_string($dob);
    $esc_gender = $conn->real_escape_string($gender);
    $esc_address = $conn->real_escape_string($address);
    $esc_status = $conn->real_escape_string($status);
    $esc_mode = $conn->real_escape_string($verification_mode);
    $esc_photo = $conn->real_escape_string($stored_photo ?? '');

    $sql = "INSERT INTO aadhaar_verifications 
        (verification_code, aadhaar_number, masked_aadhaar, person_name, dob, gender, address, status, confidence_score, verhoeff_valid, verification_mode, card_photo) 
        VALUES (
            '$esc_code',
            '$esc_num',
            '$esc_masked',
            '$esc_name',
            '$esc_dob',
            '$esc_gender',
            '$esc_address',
            '$esc_status',
            $confidence_score,
            $verhoeff_valid,
            '$esc_mode',
            '$esc_photo'
        )";

    if ($conn->query($sql)) {
        $insertId = $conn->insert_id;
        echo json_encode([
            'status' => 'success',
            'message' => 'Aadhaar Card successfully verified and KYC log saved!',
            'data' => [
                'id' => $insertId,
                'verification_code' => $verification_code,
                'aadhaar_number' => $aadhaar_number,
                'masked_aadhaar' => $masked_aadhaar,
                'person_name' => $person_name,
                'dob' => $dob,
                'gender' => $gender,
                'verhoeff_valid' => (bool)$verhoeff_valid,
                'status' => $status,
                'verified_at' => date('d M Y, h:i A'),
                'card_photo' => $stored_photo
            ]
        ]);
    } else {
        echo json_encode([
            'status' => 'error',
            'message' => 'Failed to store verification record: ' . $conn->error
        ]);
    }
    exit;
}

// Quick validation endpoint
if ($action === 'validate_number') {
    $num = preg_replace('/\D/', '', $_GET['number'] ?? $_POST['number'] ?? '');
    $isValid = Verhoeff::validate($num);
    echo json_encode([
        'status' => 'success',
        'number' => $num,
        'valid' => $isValid,
        'message' => $isValid ? 'Valid UIDAI Verhoeff Checksum' : 'Invalid Aadhaar Checksum'
    ]);
    exit;
}

// Fetch list of recent verifications
if ($action === 'list_verifications') {
    $limit = intval($_GET['limit'] ?? 20);
    $res = $conn->query("SELECT id, verification_code, masked_aadhaar, person_name, dob, gender, status, verhoeff_valid, verification_mode, card_photo, created_at FROM aadhaar_verifications ORDER BY id DESC LIMIT $limit");
    $list = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $list[] = $row;
        }
    }
    echo json_encode(['status' => 'success', 'data' => $list]);
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid action request.']);
