<?php
session_start();
require_once '../database/db_connection.php';

// Verify user is logged in and is a teacher
if (!isset($_SESSION['userid']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login.php");
    exit();
}

// Get teacher information
$userid = $_SESSION['userid'];
$teacherQuery = "SELECT teacherid FROM teacher WHERE userid = ?";
$stmt = $conn->prepare($teacherQuery);
$stmt->bind_param("s", $userid);
$stmt->execute();
$teacherResult = $stmt->get_result();
$teacherData = $teacherResult->fetch_assoc();
$teacherid = $teacherData['teacherid'];

// Get format parameter (default to CSV)
$format = isset($_GET['format']) ? $_GET['format'] : 'csv';

// Get student list for this teacher (only those in their halaqah)
$studentsQuery = "SELECT s.studentid, u.firstname, u.lastname, u.email,
                 GROUP_CONCAT(DISTINCT vc.course_name SEPARATOR ', ') as courses,
                 (SELECT AVG(score) FROM vle_assessment_submissions WHERE studentid = s.studentid) as progress,
                 (SELECT MAX(submitted_at) FROM vle_assessment_submissions WHERE studentid = s.studentid) as last_activity
                 FROM student s
                 JOIN users u ON s.userid = u.userid
                 JOIN vle_enrollment ve ON s.studentid = ve.studentid
                 JOIN vle_courses vc ON ve.courseid = vc.courseid
                 WHERE s.halaqahid = (SELECT halaqahid FROM teacher WHERE teacherid = ?)
                 GROUP BY s.studentid";
$stmt = $conn->prepare($studentsQuery);
$stmt->bind_param("s", $teacherid);
$stmt->execute();
$studentsResult = $stmt->get_result();
$students = $studentsResult->fetch_all(MYSQLI_ASSOC);

// Format and output data based on requested format
if ($format === 'csv') {
    // Set headers for CSV download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="student_data_' . date('Y-m-d') . '.csv"');
    
    // Create output handle
    $output = fopen('php://output', 'w');
    
    // Add CSV headers
    fputcsv($output, ['Student ID', 'First Name', 'Last Name', 'Email', 'Courses', 'Progress (%)', 'Last Activity']);
    
    // Add data rows
    foreach ($students as $student) {
        $row = [
            $student['studentid'],
            $student['firstname'],
            $student['lastname'],
            $student['email'],
            $student['courses'],
            isset($student['progress']) ? round($student['progress']) . '%' : '0%',
            isset($student['last_activity']) ? date('Y-m-d', strtotime($student['last_activity'])) : 'Never'
        ];
        fputcsv($output, $row);
    }
    
    // Close the output
    fclose($output);
} elseif ($format === 'excel') {
    // For Excel export, we'll use a simple HTML table that Excel can open
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="student_data_' . date('Y-m-d') . '.xls"');
    
    echo '<table border="1">';
    echo '<tr><th>Student ID</th><th>First Name</th><th>Last Name</th><th>Email</th><th>Courses</th><th>Progress (%)</th><th>Last Activity</th></tr>';
    
    foreach ($students as $student) {
        echo '<tr>';
        echo '<td>' . $student['studentid'] . '</td>';
        echo '<td>' . $student['firstname'] . '</td>';
        echo '<td>' . $student['lastname'] . '</td>';
        echo '<td>' . $student['email'] . '</td>';
        echo '<td>' . $student['courses'] . '</td>';
        echo '<td>' . (isset($student['progress']) ? round($student['progress']) . '%' : '0%') . '</td>';
        echo '<td>' . (isset($student['last_activity']) ? date('Y-m-d', strtotime($student['last_activity'])) : 'Never') . '</td>';
        echo '</tr>';
    }
    
    echo '</table>';
}

exit();
?>