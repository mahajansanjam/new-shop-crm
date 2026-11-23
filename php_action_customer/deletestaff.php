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

$id = intval($_POST['id'] ?? ($_GET['id'] ?? 0));

if ($id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid staff ID.']);
    exit;
}

$stmt = $conn->prepare("DELETE FROM `staff` WHERE id = ?");
$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    echo json_encode([
        'status' => 'success',
        'message' => 'Staff member removed successfully from directory.'
    ]);
} else {
    echo json_encode([
        'status' => 'error',
        'message' => 'Could not delete staff member: ' . $conn->error
    ]);
}
$stmt->close();
exit;
