<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Ensure user is logged in and is a student
if (!isset($_SESSION['user_id']) || !is_student()) {
    // Set an error message and redirect
    $_SESSION['error_messages'] = ["You must be logged in as a student to make a request."];
    header("Location: login.php");
    exit;
}

// Process the request when form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $research_id = isset($_POST['research_id']) ? intval($_POST['research_id']) : 0;
    $reason = isset($_POST['reason']) ? sanitize_input($_POST['reason']) : '';

    // Validate inputs
    if (empty($research_id) || empty($reason)) {
        $_SESSION['error_messages'] = ["Invalid request. Please provide a reason."];
        header("Location: student/dashboard.php");
        exit;
    }

    // Fetch student details from the session or database
    $user_id = $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT full_name, student_id, section FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $student = $result->fetch_assoc();

    if (!$student) {
        $_SESSION['error_messages'] = ["Could not find your student details."];
        header("Location: student/dashboard.php");
        exit;
    }

    // Insert the request into the database
    $stmt = $conn->prepare("
        INSERT INTO manuscript_requests (research_id, requester_id, requester_name, requester_section, reason, status, created_at)
        VALUES (?, ?, ?, ?, ?, 'pending', NOW())
    ");
    $stmt->bind_param("issss", $research_id, $student['student_id'], $student['full_name'], $student['section'], $reason);

    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Your request has been submitted successfully. You will be notified once it is processed.";
    } else {
        $_SESSION['error_messages'] = ["Failed to submit your request. Please try again."];
    }

    header("Location: student/dashboard.php");
    exit;
}

// If accessed directly, redirect
header("Location: student/dashboard.php");
exit;
?>