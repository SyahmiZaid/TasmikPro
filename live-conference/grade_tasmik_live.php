<?php
// grade_tasmik_live.php
session_start();
require_once '../database/db_connection.php';

// Check if the teacher is logged in
if (!isset($_SESSION['userid']) || $_SESSION['role'] !== 'teacher') {
    echo json_encode(['success' => false, 'message' => 'Access denied.']);
    exit();
}

// Get the teacher ID
$userid = $_SESSION['userid'];
$teacherID = null;

$query = "SELECT teacherid FROM teacher WHERE userid = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $userid);
$stmt->execute();
$stmt->bind_result($teacherID);
$stmt->fetch();
$stmt->close();

if (!$teacherID) {
    echo json_encode(['success' => false, 'message' => 'Teacher profile not found.']);
    exit();
}

// Process the POST data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $meetingId = $_POST['meeting_id'] ?? '';
    $tasmikId = $_POST['tasmik_id'] ?? '';
    $status = $_POST['status'] ?? 'pending';
    $feedback = $_POST['feedback'] ?? '';
    
    if (empty($meetingId) || empty($tasmikId)) {
        echo json_encode(['success' => false, 'message' => 'Missing required parameters.']);
        exit();
    }
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Update the tasmik record status and feedback
        $updateTasmik = $conn->prepare("UPDATE tasmik SET status = ?, feedback = ? WHERE tasmikid = ?");
        $updateTasmik->bind_param("sss", $status, $feedback, $tasmikId);
        $updateTasmik->execute();
        $updateTasmik->close();
        
        // Update meeting status
        $updateMeeting = $conn->prepare("UPDATE zoom_meetings SET meeting_status = 'graded' WHERE id = ? AND teacherid = ?");
        $updateMeeting->bind_param("ss", $meetingId, $teacherID);
        $updateMeeting->execute();
        $updateMeeting->close();
        
        // Commit transaction
        $conn->commit();
        
        echo json_encode(['success' => true, 'message' => 'Tasmik evaluation saved successfully.']);
    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}
?>