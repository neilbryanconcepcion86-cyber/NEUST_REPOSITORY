<?php
require_once '../includes/db_connect.php';
require_once '../includes/functions.php';
session_start();

if (isset($_GET['id']) && isset($_GET['action'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'] === 'approve' ? 'Approved' : 'Rejected';

    // Get faculty information before updating
    $stmt = $conn->prepare("SELECT username, email FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $faculty = $result->fetch_assoc();
    $stmt->close();

    // Update status
    $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $action, $id);
    $stmt->execute();
    $stmt->close();

    // Create notification for admin dashboard
    $notification_message = "Faculty " . $faculty['username'] . " (" . $faculty['email'] . ") has been " . strtolower($action);
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message, type, is_read, created_at) 
                           VALUES (0, ?, 'faculty_verification', 0, NOW())");
    $stmt->bind_param("s", $notification_message);
    $stmt->execute();
    $stmt->close();

    // Create notification for faculty dashboard if approved
    if ($action === 'Approved') {
        $notification_message = "Your faculty account has been verified and approved";
        $stmt = $conn->prepare("INSERT INTO notifications (user_id, message, type, is_read, created_at) 
                               VALUES (?, ?, 'account_verified', 0, NOW())");
        $stmt->bind_param("is", $id, $notification_message);
        $stmt->execute();
        $stmt->close();
    }

    $_SESSION['success_message'] = "Request has been {$action} successfully.";
}

header("Location: dashboard.php");
exit;
?>
