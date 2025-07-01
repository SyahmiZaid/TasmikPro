<?php
session_start();
require_once __DIR__ . '/../database/db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['userid'])) {
    die('Unauthorized access');
}

// Get document ID
$documentId = isset($_GET['id']) ? $_GET['id'] : null;

if (!$documentId) {
    die('Invalid request: Document ID is required');
}

// Get document information
$stmt = $conn->prepare("SELECT name, path FROM document WHERE documentid = ?");
$stmt->bind_param("s", $documentId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die('Document not found');
}

$document = $result->fetch_assoc();
$filePath = __DIR__ . '/..' . $document['path'];

if (!file_exists($filePath)) {
    die('File not found on server');
}

// Set headers for download
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($document['name']) . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($filePath));
flush();
readfile($filePath);

// Close database connection
$stmt->close();
$conn->close();