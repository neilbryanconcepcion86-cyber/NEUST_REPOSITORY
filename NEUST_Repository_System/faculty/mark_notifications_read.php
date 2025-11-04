<?php
require_once '../includes/session.php';
require_once '../includes/db.php';

// Restrict access to faculty only
restrict_access(['faculty']);

$user_id = $_SESSION['user_id'];

// Mark all notifications as read
$stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0");
$stmt->bind_param("i", $user_id);
$stmt->execute();

// Return success response
header('Content-Type: application/json');
echo json_encode(['success' => true]);
?>