<?php
session_start();
require_once '../database/db_connection.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if the user is logged in
if (!isset($_SESSION['userid'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

// Get the user's role and ID
$role = $_SESSION['role'];
$userid = $_SESSION['userid'];

// Only allow admin and teacher to access this page
if ($role != 'admin' && $role != 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Handle form submission for making announcements
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $message = trim($_POST['message']);
    $created_at = date("Y-m-d H:i:s");

    // Validate inputs
    if (empty($title)) {
        echo json_encode(['success' => false, 'message' => 'Title cannot be empty.']);
        exit();
    } elseif (empty($message)) {
        echo json_encode(['success' => false, 'message' => 'Message cannot be empty.']);
        exit();
    } elseif (!isset($_POST['target_audience']) || empty($_POST['target_audience'])) {
        echo json_encode(['success' => false, 'message' => 'Please select at least one target audience.']);
        exit();
    } else {
        // Generate unique announcement ID
        $announcement_prefix = "ANN";
        $stmt = $conn->prepare("SELECT MAX(CAST(SUBSTRING(announcementid, 4) AS UNSIGNED)) AS max_id FROM announcement");
        $stmt->execute();
        $stmt->bind_result($max_id);
        $stmt->fetch();
        $stmt->close();
        $new_id = $max_id + 1;
        $announcement_id = $announcement_prefix . str_pad($new_id, 3, '0', STR_PAD_LEFT);

        // Ensure teachers can only select "Students" and "Parents"
        if ($role == 'teacher') {
            $target_audience = array_intersect($_POST['target_audience'], ['Students', 'Parents']);
        } else {
            $target_audience = $_POST['target_audience'];
        }

        $target_audience = implode(', ', $target_audience); // Combine selected values into a string

        // Insert the announcement into the database
        $stmt = $conn->prepare("INSERT INTO announcement (announcementid, title, message, created_at, target_audience, userid) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $announcement_id, $title, $message, $created_at, $target_audience, $userid);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Announcement created successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $stmt->error]);
        }

        $stmt->close();
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$conn->close();
?>