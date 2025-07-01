<?php
session_start();

// Include database connection
require_once '../database/db_connection.php';

// Check if the user is authorized
if (!isset($_SESSION['userid']) || ($_SESSION['role'] != 'admin' && $_SESSION['role'] != 'teacher')) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        // AJAX request
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
        exit;
    } else {
        header("Location: ../authentication/signin.php");
        exit();
    }
}

// Get the announcement ID from URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        // AJAX request
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid announcement ID']);
        exit;
    } else {
        header("Location: announcement.php?error=invalid_id");
        exit();
    }
}

$announcementId = $_GET['id'];
$userId = $_SESSION['userid'];
$role = $_SESSION['role'];

// Check if the announcement exists and if the user is authorized to delete it
$stmt = $conn->prepare("SELECT userid FROM announcement WHERE announcementid = ?");
$stmt->bind_param("s", $announcementId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        // AJAX request
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Announcement not found']);
        exit;
    } else {
        header("Location: announcement.php?error=not_found");
        exit();
    }
}

$announcement = $result->fetch_assoc();

// Check authorization
if ($role == 'teacher' && trim((string)$announcement['userid']) !== trim((string)$userId)) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        // AJAX request
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'You are not authorized to delete this announcement']);
        exit;
    } else {
        header("Location: announcement.php?error=unauthorized");
        exit();
    }
}

// Delete the announcement
$deleteStmt = $conn->prepare("DELETE FROM announcement WHERE announcementid = ?");
$deleteStmt->bind_param("s", $announcementId);

if ($deleteStmt->execute()) {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        // AJAX request
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Announcement deleted successfully']);
        exit;
    } else {
        header("Location: announcement.php?delete=success");
    }
} else {
    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        // AJAX request
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Failed to delete announcement: ' . $conn->error]);
        exit;
    } else {
        header("Location: announcement.php?error=delete_failed");
    }
}

$conn->close();
?>