<?php
session_start();
require_once __DIR__ . '/connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$id = intval($_GET['id'] ?? ($_POST['id'] ?? 0));

if ($id > 0) {
    $stmt = $conn->prepare("DELETE FROM customers WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
}

header("Location: customer.php?deleted=1");
exit;
?>
