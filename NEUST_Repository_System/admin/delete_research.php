<?php
session_start();

/* Verify if admin is logged in */
if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

/* Include database connection */
$possiblePaths = [
    __DIR__ . '/../config/db_connect.php',
    __DIR__ . '/config/db_connect.php',
    dirname(__DIR__) . '/config/db_connect.php',
    $_SERVER['DOCUMENT_ROOT'] . '/NEUST_Repository_System/config/db_connect.php'
];

$dbIncluded = false;
foreach ($possiblePaths as $path) {
    if (file_exists($path)) {
        include_once $path;
        $dbIncluded = true;
        break;
    }
}

if (!$dbIncluded) {
    die("<strong>Database connection file not found.</strong>");
}

/* Check if ID is provided */
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $_SESSION['message'] = "Invalid research ID.";
    $_SESSION['message_type'] = "danger";
    header("Location: view_uploads.php");
    exit();
}

$research_id = intval($_GET['id']);

/* Get research details to find the file path */
$stmt = $conn->prepare("SELECT file_path FROM research WHERE id = ?");
$stmt->bind_param("i", $research_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['message'] = "Research not found.";
    $_SESSION['message_type'] = "danger";
    header("Location: view_uploads.php");
    exit();
}

$research = $result->fetch_assoc();
$file_path = $_SERVER['DOCUMENT_ROOT'] . "/NEUST_Repository_System/" . $research['file_path'];

/* Delete the physical file if it exists */
if (file_exists($file_path)) {
    unlink($file_path);
}

/* Delete the database record */
$delete_stmt = $conn->prepare("DELETE FROM research WHERE id = ?");
$delete_stmt->bind_param("i", $research_id);
$delete_result = $delete_stmt->execute();

if ($delete_result) {
    $_SESSION['message'] = "Research deleted successfully.";
    $_SESSION['message_type'] = "success";
} else {
    $_SESSION['message'] = "Error deleting research.";
    $_SESSION['message_type'] = "danger";
}

/* Redirect back to view_uploads.php */
header("Location: view_uploads.php");
exit();
?>