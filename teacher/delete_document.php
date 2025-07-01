<?php
session_start();
require_once __DIR__ . '/../database/db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['userid'])) {
    $response = [
        'status' => 'error',
        'message' => 'Unauthorized access'
    ];
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Get request data
$data = json_decode(file_get_contents('php://input'), true);
$documentId = isset($data['documentId']) ? $data['documentId'] : null;

if (!$documentId) {
    $response = [
        'status' => 'error',
        'message' => 'Document ID is required'
    ];
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

// Get document info before deleting (to delete the file)
$stmt = $conn->prepare("SELECT path FROM document WHERE documentid = ? AND userid = ?");
$stmt->bind_param("ss", $documentId, $_SESSION['userid']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $response = [
        'status' => 'error',
        'message' => 'Document not found or you do not have permission to delete it'
    ];
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}

$document = $result->fetch_assoc();
$filePath = __DIR__ . '/..' . $document['path'];

// Delete record from database
$stmt = $conn->prepare("DELETE FROM document WHERE documentid = ? AND userid = ?");
$stmt->bind_param("ss", $documentId, $_SESSION['userid']);

if ($stmt->execute()) {
    // Delete the actual file
    if (file_exists($filePath)) {
        unlink($filePath);
    }
    
    $response = [
        'status' => 'success',
        'message' => 'Document deleted successfully'
    ];
} else {
    $response = [
        'status' => 'error',
        'message' => 'Failed to delete document: ' . $conn->error
    ];
}

header('Content-Type: application/json');
echo json_encode($response);
$stmt->close();
$conn->close();