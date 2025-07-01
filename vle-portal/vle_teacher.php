<?php
$pageTitle = "VLE - Teacher Portal";
$breadcrumb = "Pages / VLE - Teacher Portal";
include '../include/header.php';

// Add at top of file after include header.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Debug session data
echo "<!-- Session data: ";
print_r($_SESSION);
echo " -->";

// Database connection
require_once '../database/db_connection.php';

// Check if user is logged in and is a teacher
if (!isset($_SESSION['userid']) || $_SESSION['role'] !== 'teacher') {
    // Redirect to login page if not logged in or not a teacher
    header("Location: ../login.php");
    exit();
}

// Get teacher information
$userid = $_SESSION['userid'];
$teacherQuery = "SELECT t.teacherid, u.firstname, u.lastname, u.profile_image 
                FROM teacher t 
                JOIN users u ON t.userid = u.userid 
                WHERE u.userid = ?";
$stmt = $conn->prepare($teacherQuery);
$stmt->bind_param("s", $userid);
$stmt->execute();
$teacherResult = $stmt->get_result();
$teacherData = $teacherResult->fetch_assoc();
$teacherid = $teacherData['teacherid'];
$teacherName = $teacherData['firstname'] . ' ' . $teacherData['lastname'];
// Don't use # as a fallback - this causes page reloads
$teacherImage = null; // We'll use icons instead of images

// Fetch courses this teacher has access to
$coursesQuery = "SELECT * FROM vle_courses";
$coursesResult = $conn->query($coursesQuery);
$courses = $coursesResult->fetch_all(MYSQLI_ASSOC);

// Count total students enrolled in the teacher's halaqah
$studentsCountQuery = "SELECT COUNT(DISTINCT s.studentid) as total_students 
                      FROM student s
                      JOIN vle_enrollment ve ON s.studentid = ve.studentid
                      JOIN vle_courses vc ON ve.courseid = vc.courseid
                      WHERE s.halaqahid = (SELECT halaqahid FROM teacher WHERE teacherid = ?)";
$stmt = $conn->prepare($studentsCountQuery);
$stmt->bind_param("s", $teacherid);
$stmt->execute();
$studentsResult = $stmt->get_result();
$studentsData = $studentsResult->fetch_assoc();
$totalStudents = $studentsData['total_students'] ?? 0;

// Count active courses
$activeCoursesQuery = "SELECT COUNT(*) as active_courses FROM vle_courses";
$activeCoursesResult = $conn->query($activeCoursesQuery);
$activeCoursesData = $activeCoursesResult->fetch_assoc();
$activeCourses = $activeCoursesData['active_courses'] ?? 0;

// Count pending assignments/assessments 
$pendingTasksQuery = "SELECT COUNT(*) as pending_tasks FROM vle_assessments va
                     WHERE va.teacherid = ? AND va.status = 'published'";
$stmt = $conn->prepare($pendingTasksQuery);
$stmt->bind_param("s", $teacherid);
$stmt->execute();
$pendingTasksResult = $stmt->get_result();
$pendingTasksData = $pendingTasksResult->fetch_assoc();
$pendingTasks = $pendingTasksData['pending_tasks'] ?? 0;

// Count submissions that need grading
$pendingGradingQuery = "SELECT COUNT(*) as pending_grading 
                       FROM vle_assessment_submissions vas
                       JOIN vle_assessments va ON vas.assessmentid = va.assessmentid
                       WHERE va.teacherid = ? AND vas.status = 'pending'";
$stmt = $conn->prepare($pendingGradingQuery);
$stmt->bind_param("s", $teacherid);
$stmt->execute();
$pendingGradingResult = $stmt->get_result();
$pendingGradingData = $pendingGradingResult->fetch_assoc();
$pendingGrading = $pendingGradingData['pending_grading'] ?? 0;

// Count tasmik sessions scheduled for today
$today = date('Y-m-d');
$tasmikSessionsQuery = "SELECT COUNT(*) as tasmik_sessions 
                       FROM tasmik t
                       JOIN student s ON t.studentid = s.studentid
                       WHERE t.tasmik_date = ? AND t.status = 'pending'
                       AND s.halaqahid = (SELECT halaqahid FROM teacher WHERE teacherid = ?)";
$stmt = $conn->prepare($tasmikSessionsQuery);
$stmt->bind_param("ss", $today, $teacherid);
$stmt->execute();
$tasmikSessionsResult = $stmt->get_result();
$tasmikSessionsData = $tasmikSessionsResult->fetch_assoc();
$tasmikSessions = $tasmikSessionsData['tasmik_sessions'] ?? 0;

// Count at-risk students (students with low performance or missing assignments)
$atRiskStudentsQuery = "SELECT COUNT(DISTINCT s.studentid) as at_risk_students 
                       FROM student s
                       JOIN vle_enrollment ve ON s.studentid = ve.studentid
                       JOIN vle_assessment_submissions vas ON s.studentid = vas.studentid
                       WHERE (vas.score < 60 OR vas.is_done = 0)
                       AND s.halaqahid = (SELECT halaqahid FROM teacher WHERE teacherid = ?)";
$stmt = $conn->prepare($atRiskStudentsQuery);
$stmt->bind_param("s", $teacherid);
$stmt->execute();
$atRiskStudentsResult = $stmt->get_result();
$atRiskStudentsData = $atRiskStudentsResult->fetch_assoc();
$atRiskStudents = $atRiskStudentsData['at_risk_students'] ?? 0;

// Get today's scheduled tasmik sessions
$todaySessionsQuery = "SELECT t.*, u.firstname, u.lastname, zm.meeting_link 
                      FROM tasmik t
                      JOIN student s ON t.studentid = s.studentid
                      JOIN users u ON s.userid = u.userid
                      LEFT JOIN zoom_meetings zm ON t.tasmikid = zm.tasmikid
                      WHERE t.tasmik_date = ? 
                      AND s.halaqahid = (SELECT halaqahid FROM teacher WHERE teacherid = ?)
                      ORDER BY t.submitted_at ASC";
$stmt = $conn->prepare($todaySessionsQuery);
$stmt->bind_param("ss", $today, $teacherid);
$stmt->execute();
$todaySessionsResult = $stmt->get_result();
$todaySessions = $todaySessionsResult->fetch_all(MYSQLI_ASSOC);

// Get pending tasks for this teacher
$tasksQuery = "SELECT va.*, vc.course_name, 
              (SELECT COUNT(*) FROM vle_assessment_submissions WHERE assessmentid = va.assessmentid AND status = 'pending') as submission_count
              FROM vle_assessments va
              JOIN vle_courses vc ON va.courseid = vc.courseid
              WHERE va.teacherid = ?
              ORDER BY COALESCE(va.due_date, '9999-12-31') ASC
              LIMIT 5";
$stmt = $conn->prepare($tasksQuery);
$stmt->bind_param("s", $teacherid);
$stmt->execute();
$tasksResult = $stmt->get_result();
$tasks = $tasksResult->fetch_all(MYSQLI_ASSOC);

// Get at-risk students
$atRiskStudentsDataQuery = "SELECT DISTINCT s.studentid, u.firstname, u.lastname, u.email, vc.course_name,
                           (SELECT AVG(score) FROM vle_assessment_submissions WHERE studentid = s.studentid) as avg_score
                           FROM student s
                           JOIN users u ON s.userid = u.userid
                           JOIN vle_enrollment ve ON s.studentid = ve.studentid
                           JOIN vle_courses vc ON ve.courseid = vc.courseid
                           LEFT JOIN vle_assessment_submissions vas ON s.studentid = vas.studentid
                           WHERE (vas.score < 60 OR vas.is_done = 0)
                           AND s.halaqahid = (SELECT halaqahid FROM teacher WHERE teacherid = ?)
                           LIMIT 3";
$stmt = $conn->prepare($atRiskStudentsDataQuery);
$stmt->bind_param("s", $teacherid);
$stmt->execute();
$atRiskStudentsDataResult = $stmt->get_result();
$atRiskStudentsData = $atRiskStudentsDataResult->fetch_all(MYSQLI_ASSOC);

// Get student list for this teacher (only those in their halaqah)
$studentsQuery = "SELECT DISTINCT s.studentid, u.firstname, u.lastname, u.email, u.profile_image,
                 GROUP_CONCAT(DISTINCT vc.course_name SEPARATOR ', ') as courses,
                 (SELECT AVG(score) FROM vle_assessment_submissions WHERE studentid = s.studentid) as progress,
                 (SELECT MAX(submitted_at) FROM vle_assessment_submissions WHERE studentid = s.studentid) as last_activity
                 FROM student s
                 JOIN users u ON s.userid = u.userid
                 JOIN vle_enrollment ve ON s.studentid = ve.studentid
                 JOIN vle_courses vc ON ve.courseid = vc.courseid
                 WHERE s.halaqahid = (SELECT halaqahid FROM teacher WHERE teacherid = ?)
                 GROUP BY s.studentid
                 LIMIT 50";
$stmt = $conn->prepare($studentsQuery);
$stmt->bind_param("s", $teacherid);
$stmt->execute();
$studentsResult = $stmt->get_result();
$students = $studentsResult->fetch_all(MYSQLI_ASSOC);

// Get performance data for charts
$performanceQuery = "SELECT 
                    vc.course_name,
                    MONTH(vas.submitted_at) as month,
                    AVG(vas.score) as avg_score
                    FROM vle_assessment_submissions vas
                    JOIN vle_assessments va ON vas.assessmentid = va.assessmentid
                    JOIN vle_courses vc ON va.courseid = vc.courseid
                    WHERE va.teacherid = ? AND vas.score IS NOT NULL
                    GROUP BY vc.course_name, MONTH(vas.submitted_at)
                    ORDER BY MONTH(vas.submitted_at)";
$stmt = $conn->prepare($performanceQuery);
$stmt->bind_param("s", $teacherid);
$stmt->execute();
$performanceResult = $stmt->get_result();
$performanceData = $performanceResult->fetch_all(MYSQLI_ASSOC);

// Process performance data for chart
$chartLabels = [];
$chartDatasets = [];
$courseNames = [];

// Get unique course names
if (!empty($performanceData)) {
    foreach ($performanceData as $data) {
        if (!in_array($data['course_name'], $courseNames)) {
            $courseNames[] = $data['course_name'];
        }

        $monthName = date('F', mktime(0, 0, 0, $data['month'], 1));
        if (!in_array($monthName, $chartLabels)) {
            $chartLabels[] = $monthName;
        }
    }

    // Initialize datasets for each course
    foreach ($courseNames as $i => $courseName) {
        $chartDatasets[$i] = [
            'label' => $courseName,
            'data' => [],
            'backgroundColor' => $i === 0 ? 'rgba(40, 167, 69, 0.2)' : 'rgba(0, 123, 255, 0.2)',
            'borderColor' => $i === 0 ? 'rgba(40, 167, 69, 1)' : 'rgba(0, 123, 255, 1)',
            'borderWidth' => 2,
            'pointBackgroundColor' => $i === 0 ? 'rgba(40, 167, 69, 1)' : 'rgba(0, 123, 255, 1)',
            'tension' => 0.4
        ];

        // Fill data for each month
        foreach ($chartLabels as $month) {
            $found = false;
            foreach ($performanceData as $data) {
                $dataMonth = date('F', mktime(0, 0, 0, $data['month'], 1));
                if ($data['course_name'] === $courseName && $dataMonth === $month) {
                    $chartDatasets[$i]['data'][] = round($data['avg_score'], 1);
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                $chartDatasets[$i]['data'][] = null;
            }
        }
    }
}

// If no performance data, provide empty chart
if (empty($chartLabels)) {
    $chartLabels = ['January', 'February', 'March', 'April', 'May'];
    $chartDatasets = [
        [
            'label' => 'No Course Data',
            'data' => [0, 0, 0, 0, 0],
            'backgroundColor' => 'rgba(40, 167, 69, 0.2)',
            'borderColor' => 'rgba(40, 167, 69, 1)',
            'borderWidth' => 2,
            'pointBackgroundColor' => 'rgba(40, 167, 69, 1)',
            'tension' => 0.4
        ]
    ];
}

// Convert to JSON for chart.js
$chartLabelsJSON = json_encode($chartLabels);
$chartDatasetsJSON = json_encode($chartDatasets);
?>

<div class="container">
    <div class="page-inner">
        <div class="page-header">
            <h4 class="page-title"><?php echo $pageTitle; ?></h4>
        </div>

        <!-- Teacher Dashboard -->
        <div class="row">
            <!-- Welcome Message & Stats -->
            <div class="col-md-12">
                <div class="card mb-4">
                    <div class="card-header bg-primary">
                        <h4 class="card-title mb-0" style="color: white">Teacher Dashboard</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h5 class="mb-3">Welcome back, <?php echo $teacherName; ?>!</h5>
                                <p>You have <span class="badge badge-danger"><?php echo $pendingGrading; ?></span> assignments pending review,
                                    <span class="badge badge-warning"><?php echo $tasmikSessions; ?></span> tasmik sessions scheduled today, and
                                    <span class="badge badge-info"><?php echo $pendingTasks; ?></span> active tasks.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Stats Cards -->
            <div class="col-md-3">
                <div class="card card-stats mb-4">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-5">
                                <div class="icon-big text-center icon-primary">
                                    <i class="fas fa-users"></i>
                                </div>
                            </div>
                            <div class="col-7 d-flex align-items-center">
                                <div class="numbers">
                                    <p class="card-category">Total Students</p>
                                    <h4 class="card-title"><?php echo $totalStudents; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card card-stats mb-4">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-5">
                                <div class="icon-big text-center icon-success">
                                    <i class="fas fa-book-open"></i>
                                </div>
                            </div>
                            <div class="col-7 d-flex align-items-center">
                                <div class="numbers">
                                    <p class="card-category">Active Courses</p>
                                    <h4 class="card-title"><?php echo $activeCourses; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card card-stats mb-4">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-5">
                                <div class="icon-big text-center icon-warning">
                                    <i class="fas fa-clipboard-list"></i>
                                </div>
                            </div>
                            <div class="col-7 d-flex align-items-center">
                                <div class="numbers">
                                    <p class="card-category">Pending Tasks</p>
                                    <h4 class="card-title"><?php echo $pendingTasks; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card card-stats mb-4">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-5">
                                <div class="icon-big text-center icon-danger">
                                    <i class="fas fa-exclamation-circle"></i>
                                </div>
                            </div>
                            <div class="col-7 d-flex align-items-center">
                                <div class="numbers">
                                    <p class="card-category">At-Risk Students</p>
                                    <h4 class="card-title"><?php echo $atRiskStudents; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Upcoming Sessions & Tasks -->
        <div class="row">
            <!-- Tasks & Assignments -->
            <div class="col-md-7">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="card-title">Pending Tasks</h4>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-primary dropdown-toggle" type="button" id="dropdownMenuButton" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                Filter
                            </button>
                            <div class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                                <a class="dropdown-item" href="#">All Tasks</a>
                                <a class="dropdown-item" href="#">Assignments to Grade</a>
                                <a class="dropdown-item" href="#">Tasmik Reports</a>
                                <a class="dropdown-item" href="#">Administrative</a>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Task</th>
                                        <th>Course</th>
                                        <th>Priority</th>
                                        <th>Deadline</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($tasks)): ?>
                                        <?php foreach ($tasks as $task): ?>
                                            <?php
                                            // Set priority based on due date
                                            if (!empty($task['due_date'])) {
                                                $dueDate = new DateTime($task['due_date']);
                                                $today = new DateTime();
                                                $interval = $today->diff($dueDate);
                                                $daysLeft = $interval->days;

                                                if ($today > $dueDate) {
                                                    $priority = '<span class="badge badge-danger">High</span>';
                                                } elseif ($daysLeft <= 3) {
                                                    $priority = '<span class="badge badge-warning">Medium</span>';
                                                } else {
                                                    $priority = '<span class="badge badge-info">Low</span>';
                                                }

                                                // Format date
                                                $formattedDueDate = $dueDate->format('M d, Y');
                                            } else {
                                                // Handle case where due_date is null
                                                $priority = '<span class="badge badge-secondary">No date</span>';
                                                $formattedDueDate = 'Not set';
                                            }
                                            ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($task['title']); ?> <?php if ($task['submission_count'] > 0): ?>(<?php echo $task['submission_count']; ?>)<?php endif; ?></td>
                                                <td><?php echo htmlspecialchars($task['course_name']); ?></td>
                                                <td><?php echo $priority; ?></td>
                                                <td><?php echo $formattedDueDate; ?></td>
                                                <td>
                                                    <a href="manage_submission.php?assessment_id=<?php echo $task['assessmentid']; ?>" class="btn btn-sm btn-primary">Grade</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center">No pending tasks found</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Today Assignment Due - Redesigned -->
            <div class="col-md-5">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center bg-primary text-white">
                        <h4 class="card-title mb-0">Assignments Due Today</h4>
                    </div>
                    <div class="card-body p-0">
                        <?php
                        // Get assignments due today
                        $todayDate = date('Y-m-d');
                        $todayAssignmentsQuery = "SELECT va.*, vc.course_name, COUNT(vas.submissionid) as submissions 
                FROM vle_assessments va
                JOIN vle_courses vc ON va.courseid = vc.courseid
                LEFT JOIN vle_assessment_submissions vas ON va.assessmentid = vas.assessmentid
                WHERE va.teacherid = ? AND va.due_date = ?
                GROUP BY va.assessmentid
                ORDER BY va.created_at ASC";
                        $stmt = $conn->prepare($todayAssignmentsQuery);
                        $stmt->bind_param("ss", $teacherid, $todayDate);
                        $stmt->execute();
                        $todayAssignmentsResult = $stmt->get_result();
                        $hasAssignments = $todayAssignmentsResult && $todayAssignmentsResult->num_rows > 0;
                        ?>

                        <?php if ($hasAssignments): ?>
                            <div class="list-group list-group-flush">
                                <?php while ($assignment = $todayAssignmentsResult->fetch_assoc()): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <h6 class="mb-0 text-primary">
                                                <?php echo htmlspecialchars($assignment['title']); ?>
                                            </h6>
                                            <small class="text-muted"><?php echo date('g:i A', strtotime($assignment['created_at'])); ?></small>
                                        </div>
                                        <div class="mb-2">
                                            <span class="badge badge-light">Course: <?php echo htmlspecialchars($assignment['course_name']); ?></span>
                                            <span class="badge badge-info"><?php echo $assignment['submissions']; ?> submissions</span>
                                        </div>
                                        <a href="assessment_details.php?id=<?php echo $assignment['assessmentid']; ?>" class="btn btn-sm btn-outline-primary">View Details</a>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                            <div class="card-footer bg-light text-center">
                                <a href="add_assessment.php" class="btn btn-sm btn-primary">
                                    <i class="fas fa-plus mr-1"></i> Create New Assignment
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <div class="mb-3">
                                    <i class="fas fa-calendar-check text-muted" style="font-size: 3rem;"></i>
                                </div>
                                <h6 class="text-muted">No assignments due today</h6>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Courses & Student Performance -->
        <!-- My Courses -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="card-title">My Courses</h4>
                        <a href="add_course.php" class="btn btn-sm btn-success">
                            <i class="fas fa-plus mr-1"></i> Create New Course
                        </a>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php if (!empty($courses)): ?>
                                <?php foreach ($courses as $course): ?>
                                    <div class="col-md-4 mb-4">
                                        <div class="card h-100">
                                            <img src="../assets/img/TasmiPro/Course.jpg" class="card-img-top" alt="<?php echo htmlspecialchars($course['course_name']); ?>" onerror="this.onerror=null; this.src='../assets/img/blogpost.jpg'">
                                            <div class="card-body">
                                                <h5 class="card-title"><?php echo htmlspecialchars($course['course_name']); ?></h5>
                                                <p class="card-text"><?php echo htmlspecialchars($course['description']); ?></p>
                                            </div>
                                            <div class="card-footer bg-transparent border-0 d-flex justify-content-between">
                                                <a href="course.php?courseid=<?php echo $course['courseid']; ?>" class="btn btn-primary btn-sm"><i class="fas fa-eye mr-1"></i> View Details</a>
                                                <!-- <a href="#" class="btn btn-success btn-sm"><i class="fas fa-users mr-1"></i> Manage Students</a> -->
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="col-md-12">
                                    <p class="text-muted text-center">No courses found. Create a new course to get started.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Student Performance & Analytics -->
        <div class="row">
            <!-- Class Performance -->
            <div class="col-md-12">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-gradient-primary text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <h4 class="card-title mb-0">Student Performance Analytics</h4>
                            <div class="d-flex align-items-center filter-controls">
                                <div class="custom-dropdown mr-2">
                                    <select id="viewTypeDropdown">
                                        <option value="monthly" selected>Monthly</option>
                                        <option value="weekly">Weekly</option>
                                    </select>
                                    <i class="fas fa-chevron-down"></i>
                                </div>

                                <div class="custom-dropdown">
                                    <select id="yearDropdown">
                                        <?php
                                        $currentYear = date('Y');
                                        for ($year = $currentYear; $year >= $currentYear - 2; $year--) {
                                            $selected = ($year == $currentYear) ? 'selected' : '';
                                            echo "<option value=\"$year\" $selected>$year</option>";
                                        }
                                        ?>
                                    </select>
                                    <i class="fas fa-chevron-down"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Side-by-side layout using row and columns -->
                        <div class="row">
                            <!-- Chart on the left side -->
                            <div class="col-md-7">
                                <div class="chart-container p-3 bg-white rounded shadow-sm" style="position: relative; height: 400px;">
                                    <canvas id="performanceChart"></canvas>
                                </div>
                            </div>

                            <!-- Course cards on the right side -->
                            <div class="col-md-5">
                                <?php
                                // Same query as before
                                $courseMetricsQuery = "SELECT 
                                                            vc.courseid, 
                                                            vc.course_name,
                                                            COUNT(DISTINCT s.studentid) as student_count,
                                                            AVG(vas.score) as avg_score,
                                                            (SELECT COUNT(*) FROM vle_assessment_submissions vas2 
                                                            JOIN vle_assessments va2 ON vas2.assessmentid = va2.assessmentid
                                                            JOIN student s2 ON vas2.studentid = s2.studentid
                                                            WHERE va2.courseid = vc.courseid AND vas2.is_done = 1
                                                            AND s2.halaqahid = (SELECT halaqahid FROM teacher WHERE teacherid = ?)) / 
                                                            NULLIF((SELECT COUNT(*) FROM vle_assessments WHERE courseid = vc.courseid), 0) * 100 as completion_rate
                                                        FROM vle_courses vc
                                                        LEFT JOIN vle_enrollment ve ON vc.courseid = ve.courseid
                                                        LEFT JOIN student s ON ve.studentid = s.studentid
                                                        LEFT JOIN vle_assessments va ON vc.courseid = va.courseid
                                                        LEFT JOIN vle_assessment_submissions vas ON va.assessmentid = vas.assessmentid AND vas.studentid = s.studentid
                                                        WHERE s.halaqahid = (SELECT halaqahid FROM teacher WHERE teacherid = ?)
                                                        GROUP BY vc.courseid
                                                        LIMIT 2";
                                $stmt = $conn->prepare($courseMetricsQuery);
                                $stmt->bind_param("ss", $teacherid, $teacherid);
                                $stmt->execute();
                                $courseMetricsResult = $stmt->get_result();

                                if ($courseMetricsResult && $courseMetricsResult->num_rows > 0) {
                                    while ($metrics = $courseMetricsResult->fetch_assoc()) {
                                        // Calculate color classes based on values
                                        $scoreClass = $metrics['avg_score'] < 60 ? 'danger' : ($metrics['avg_score'] < 75 ? 'warning' : 'success');
                                        $completionClass = $metrics['completion_rate'] < 50 ? 'danger' : ($metrics['completion_rate'] < 75 ? 'warning' : 'success');

                                        // Format values
                                        $avgScore = round($metrics['avg_score'] ?? 0, 1);
                                        $completionRate = round($metrics['completion_rate'] ?? 0, 1);
                                ?>

                                        <!-- Course performance card - slightly modified for side layout -->
                                        <div class="card border-0 shadow-sm mb-3">
                                            <div class="card-body p-3">
                                                <!-- Course header with better spacing -->
                                                <h6 class="text-primary d-flex align-items-center mb-2">
                                                    <i class="fas fa-book mr-2" style="margin-right: 10px;"></i>
                                                    <?php echo htmlspecialchars($metrics['course_name']); ?>
                                                    <span class="badge badge-light ml-auto"><?php echo $metrics['student_count']; ?> Students</span>
                                                </h6>

                                                <!-- Average Score -->
                                                <div class="d-flex align-items-center mb-3">
                                                    <div class="icon-stat bg-light-<?php echo $scoreClass; ?> text-<?php echo $scoreClass; ?> rounded-circle mr-2" style="width: 36px; height: 36px; margin-right: 10px;">
                                                        <i class="fas fa-chart-line"></i>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <div class="small text-muted mb-0">Average Score</div>
                                                        <div class="d-flex align-items-center">
                                                            <div class="h6 mb-0 mr-2 text-<?php echo $scoreClass; ?>"><?php echo $avgScore; ?>/100</div>
                                                            <?php if ($avgScore > 75): ?>
                                                                <span class="badge badge-soft-success"><i class="fas fa-arrow-up mr-1"></i> Good</span>
                                                            <?php elseif ($avgScore > 60): ?>
                                                                <span class="badge badge-soft-warning"><i class="fas fa-minus mr-1"></i> Average</span>
                                                            <?php else: ?>
                                                                <span class="badge badge-soft-danger"><i class="fas fa-arrow-down mr-1"></i> Low</span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Completion Rate -->
                                                <div class="d-flex align-items-center mb-3">
                                                    <div class="icon-stat bg-light-<?php echo $completionClass; ?> text-<?php echo $completionClass; ?> rounded-circle mr-2" style="width: 36px; height: 36px; margin-right: 10px;">
                                                        <i class="fas fa-tasks"></i>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <div class="small text-muted mb-0">Completion Rate</div>
                                                        <div class="progress" style="height: 6px;">
                                                            <div class="progress-bar bg-<?php echo $completionClass; ?>" role="progressbar"
                                                                style="width: <?php echo $completionRate; ?>%"
                                                                aria-valuenow="<?php echo $completionRate; ?>"
                                                                aria-valuemin="0" aria-valuemax="100"></div>
                                                        </div>
                                                        <div class="d-flex justify-content-between mt-1">
                                                            <small class="text-muted"><?php echo $completionRate; ?>% Complete</small>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- View Analytics button -->
                                                <!-- <a href="course.php?courseid=<?php echo $metrics['courseid']; ?>&view=analytics" class="btn btn-sm btn-outline-primary btn-block">
                                                    <i class="fas fa-chart-bar mr-1"></i> View Detailed Analytics
                                                </a> -->
                                            </div>
                                        </div>
                                    <?php }
                                } else { ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-chart-area text-muted" style="font-size: 3rem;"></i>
                                        <p class="text-muted mt-3">No course analytics data available yet</p>
                                        <button type="button" class="btn btn-primary">
                                            <i class="fas fa-sync-alt mr-1"></i> Generate Reports
                                        </button>
                                    </div>
                                <?php } ?>
                            </div>
                        </div>

                        <!-- Add some CSS to support the design -->
                        <style>
                            /* Modern dropdown styling */
                            .filter-controls .custom-dropdown {
                                position: relative;
                                min-width: 100px;
                            }

                            .filter-controls .custom-dropdown select {
                                appearance: none;
                                -webkit-appearance: none;
                                -moz-appearance: none;
                                background: rgba(255, 255, 255, 0.15);
                                color: white;
                                border: 1px solid rgba(255, 255, 255, 0.3);
                                border-radius: 4px;
                                padding: 6px 30px 6px 12px;
                                width: 100%;
                                font-size: 0.85rem;
                                font-weight: 500;
                                cursor: pointer;
                                transition: all 0.2s ease;
                                outline: none;
                            }

                            .filter-controls .custom-dropdown select:hover {
                                background: rgba(255, 255, 255, 0.25);
                                border-color: rgba(255, 255, 255, 0.4);
                                box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.1);
                            }

                            .filter-controls .custom-dropdown select:focus {
                                background: rgba(255, 255, 255, 0.3);
                                border-color: rgba(255, 255, 255, 0.5);
                                box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.2);
                            }

                            .filter-controls .custom-dropdown i {
                                position: absolute;
                                right: 10px;
                                top: 50%;
                                transform: translateY(-50%);
                                color: rgba(255, 255, 255, 0.7);
                                pointer-events: none;
                                font-size: 0.75rem;
                            }

                            /* Dropdown options styling */
                            .filter-controls .custom-dropdown select option {
                                background-color: #2c3e50;
                                color: white;
                                padding: 10px;
                            }

                            /* Make dropdowns more readable on smaller screens */
                            @media (max-width: 576px) {
                                .filter-controls {
                                    margin-top: 10px;
                                    width: 100%;
                                }

                                .filter-controls .custom-dropdown {
                                    min-width: 0;
                                    flex: 1;
                                }
                            }

                            .bg-gradient-primary {
                                background: linear-gradient(to right, #4e73df, #224abe);
                            }

                            .btn-outline-light {
                                color: white;
                                border-color: rgba(255, 255, 255, 0.5);
                            }

                            .btn-outline-light:hover,
                            .btn-outline-light.active {
                                background-color: rgba(255, 255, 255, 0.2);
                                color: white;
                            }

                            .icon-stat {
                                display: flex;
                                align-items: center;
                                justify-content: center;
                            }

                            .bg-light-success {
                                background-color: rgba(40, 167, 69, 0.15);
                            }

                            .bg-light-warning {
                                background-color: rgba(255, 193, 7, 0.15);
                            }

                            .bg-light-danger {
                                background-color: rgba(220, 53, 69, 0.15);
                            }

                            .badge-soft-success {
                                background-color: rgba(40, 167, 69, 0.15);
                                color: #28a745;
                            }

                            .badge-soft-warning {
                                background-color: rgba(255, 193, 7, 0.15);
                                color: #ffc107;
                            }

                            .badge-soft-danger {
                                background-color: rgba(220, 53, 69, 0.15);
                                color: #dc3545;
                            }
                        </style>
                    </div>
                </div>
            </div>

            <!-- Students Requiring Attention -->
            <!-- <div class="col-md-5">
                <div class="card mb-4">
                    <div class="card-header">
                        <h4 class="card-title">Students Requiring Attention</h4>
                    </div>
                    <div class="card-body">
                        <ul class="list-group">
                            <?php if (!empty($atRiskStudentsData)): ?>
                                <?php foreach ($atRiskStudentsData as $student): ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0"><?php echo htmlspecialchars($student['firstname'] . ' ' . $student['lastname']); ?></h6>
                                            <small class="text-muted">
                                                <?php echo htmlspecialchars($student['course_name']); ?> •
                                                <?php
                                                if (isset($student['avg_score']) && $student['avg_score'] < 60) {
                                                    echo 'Low assessment scores (' . round($student['avg_score'], 1) . '%)';
                                                } else {
                                                    echo 'Missing assignments';
                                                }
                                                ?>
                                            </small>
                                        </div>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-primary dropdown-toggle" type="button" id="dropdownMenuButton<?php echo $student['studentid']; ?>" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                <i class="fas fa-ellipsis-v"></i>
                                            </button>
                                            <div class="dropdown-menu" aria-labelledby="dropdownMenuButton<?php echo $student['studentid']; ?>">
                                                <a class="dropdown-item" href="student_profile.php?id=<?php echo $student['studentid']; ?>">View Profile</a>
                                                <a class="dropdown-item" href="#">Send Message</a>
                                                <a class="dropdown-item" href="#">Schedule Meeting</a>
                                            </div>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <li class="list-group-item text-center">
                                    <p class="text-muted mb-0">No at-risk students found</p>
                                </li>
                            <?php endif; ?>
                            <li class="list-group-item text-center">
                                <a href="at_risk_students.php" class="btn btn-sm btn-outline-primary"><i class="fas fa-user-shield mr-1"></i> View All At-Risk Students</a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div> -->
        </div>
    </div>
</div>

<!-- Add Chart.js script for the performance chart with error handling -->
<script>
    // Store data for different time periods
    let performanceData = {
        monthly: {
            <?php echo $currentYear; ?>: {
                labels: <?php echo $chartLabelsJSON; ?>,
                datasets: <?php echo $chartDatasetsJSON; ?>
            },
            <?php echo $currentYear - 1; ?>: null,
            <?php echo $currentYear - 2; ?>: null
        },
        weekly: {
            <?php echo $currentYear; ?>: null,
            <?php echo $currentYear - 1; ?>: null,
            <?php echo $currentYear - 2; ?>: null
        }
    };

    // Performance chart reference
    let performanceChart;

    document.addEventListener('DOMContentLoaded', function() {
        if (document.getElementById('performanceChart')) {
            try {
                if (typeof Chart !== 'undefined') {
                    const ctx = document.getElementById('performanceChart').getContext('2d');

                    // Initialize with current year monthly data
                    const initialData = performanceData.monthly[<?php echo $currentYear; ?>];

                    performanceChart = new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: initialData.labels,
                            datasets: initialData.datasets
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: false,
                                    min: 0,
                                    max: 100,
                                    title: {
                                        display: true,
                                        text: 'Average Score (%)'
                                    }
                                },
                                x: {
                                    title: {
                                        display: true,
                                        text: 'Time Period'
                                    }
                                }
                            },
                            plugins: {
                                title: {
                                    display: true,
                                    text: 'Course Performance Trends (<?php echo date("Y"); ?> - Monthly)',
                                    font: {
                                        size: 16
                                    }
                                },
                                legend: {
                                    position: 'bottom'
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            return context.dataset.label + ': ' + context.parsed.y.toFixed(1) + '%';
                                        }
                                    }
                                }
                            }
                        }
                    });

                    // Add event listeners for the dropdown filters
                    document.getElementById('viewTypeDropdown').addEventListener('change', updateChartData);
                    document.getElementById('yearDropdown').addEventListener('change', updateChartData);

                } else {
                    document.getElementById('performanceChart').innerHTML = '<div class="text-center py-5"><i class="fas fa-chart-line fa-3x mb-3 text-muted"></i><p>Chart library not available</p></div>';
                }
            } catch (e) {
                console.error("Chart error:", e);
                document.getElementById('performanceChart').innerHTML = '<div class="text-center py-5"><i class="fas fa-exclamation-triangle fa-3x mb-3 text-warning"></i><p>Unable to render chart</p></div>';
            }
        }

        // Additional script to ensure dropdown styling works across browsers
        document.addEventListener('DOMContentLoaded', function() {
            // Apply custom styling to select elements
            const dropdowns = document.querySelectorAll('.custom-dropdown select');

            // Add event listeners for visual feedback
            dropdowns.forEach(dropdown => {
                // Show active state when dropdown is opened
                dropdown.addEventListener('mousedown', function() {
                    this.parentNode.classList.add('active');
                });

                // Remove active state when focus is lost
                dropdown.addEventListener('blur', function() {
                    this.parentNode.classList.remove('active');
                });

                // Ensure the change event triggers chart update
                dropdown.addEventListener('change', updateChartData);
            });
        });

        // Initialize DataTables for student table
        $(document).ready(function() {
            $("#student-datatables").DataTable({
                "paging": true,
                "searching": true,
                "ordering": true,
                "info": true,
                "responsive": true,
                "language": {
                    "paginate": {
                        "previous": "Previous",
                        "next": "Next"
                    }
                },
                "pageLength": 10,
                "lengthMenu": [5, 10, 25, 50],
                "dom": '<"top"lf>rt<"bottom"ip><"clear">',
                "pagingType": "simple_numbers"
            });
        });
    });

    // Fix for the Tasks Filter dropdown
    const taskFilterDropdown = document.getElementById('dropdownMenuButton');
    if (taskFilterDropdown) {
        taskFilterDropdown.addEventListener('click', function(e) {
            e.preventDefault();
            const dropdownMenu = this.nextElementSibling;
            dropdownMenu.classList.toggle('show');
        });
    }

    // Handle task filtering when a filter option is clicked
    const filterItems = document.querySelectorAll('.dropdown-menu[aria-labelledby="dropdownMenuButton"] .dropdown-item');
    filterItems.forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const filterType = this.textContent.trim();

            // Update the dropdown button text to show selected filter
            taskFilterDropdown.innerHTML = filterType;
            // Hide dropdown after selection
            this.closest('.dropdown-menu').classList.remove('show');

            // Get all task rows
            const taskRows = document.querySelectorAll('.table-hover tbody tr');

            // Filter logic - you can customize this based on your needs
            taskRows.forEach(row => {
                if (filterType === 'All Tasks') {
                    row.style.display = ''; // Show all
                } else if (filterType === 'Assignments to Grade') {
                    // Show only rows with submission counts > 0
                    const hasSubmissions = row.querySelector('td:first-child').textContent.includes('(');
                    row.style.display = hasSubmissions ? '' : 'none';
                } else if (filterType === 'Tasmik Reports') {
                    // Filter based on course name containing "Tasmik" or "Quran"
                    const courseName = row.querySelector('td:nth-child(2)').textContent.toLowerCase();
                    row.style.display = (courseName.includes('tasmik') || courseName.includes('quran')) ? '' : 'none';
                } else if (filterType === 'Administrative') {
                    // Show tasks with high priority
                    const priority = row.querySelector('td:nth-child(3)').textContent.toLowerCase();
                    row.style.display = priority.includes('high') ? '' : 'none';
                }
            });
        });
    });

    // Close dropdowns when clicking outside (extend existing handler)
    document.addEventListener('click', function(e) {
        if (!e.target.matches('.dropdown-toggle') && !e.target.closest('.dropdown-menu')) {
            const openDropdowns = document.querySelectorAll('.dropdown-menu.show');
            openDropdowns.forEach(menu => {
                menu.classList.remove('show');
            });
        }
    });

    // Function to update chart based on dropdown selections
    function updateChartData() {
        if (!performanceChart) return;

        const viewType = document.getElementById('viewTypeDropdown').value;
        const year = document.getElementById('yearDropdown').value;

        // Check if we have data for the selected period
        if (!performanceData[viewType][year]) {
            // In a real app, you might fetch this data via AJAX
            // For this demo, we'll generate some sample data
            performanceData[viewType][year] = generateSampleData(viewType, year);
        }

        const chartData = performanceData[viewType][year];

        // Update chart with new data
        performanceChart.data.labels = chartData.labels;
        performanceChart.data.datasets = chartData.datasets;
        performanceChart.options.plugins.title.text = `Course Performance Trends (${year} - ${viewType.charAt(0).toUpperCase() + viewType.slice(1)})`;
        performanceChart.update();

        // Update chart container height for weekly view (more data points)
        const chartContainer = document.querySelector('.chart-container');
        if (viewType === 'weekly') {
            chartContainer.style.height = '450px';
        } else {
            chartContainer.style.height = '400px';
        }
    }

    // Helper function to generate sample data for years without data
    function generateSampleData(viewType, year) {
        // This would normally come from the server
        const currentYear = <?php echo $currentYear ?? date('Y'); ?>;
        const scale = 0.8 + ((currentYear - year) * 0.1); // Older years have slightly lower scores

        let labels, datasets;

        if (viewType === 'monthly') {
            labels = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

            datasets = [{
                    label: 'Quran Studies',
                    data: labels.map(() => Math.floor(Math.random() * 30 + 60) * scale),
                    backgroundColor: 'rgba(40, 167, 69, 0.2)',
                    borderColor: 'rgba(40, 167, 69, 1)',
                    borderWidth: 2,
                    pointBackgroundColor: 'rgba(40, 167, 69, 1)',
                    tension: 0.4
                },
                {
                    label: 'Islamic History',
                    data: labels.map(() => Math.floor(Math.random() * 25 + 65) * scale),
                    backgroundColor: 'rgba(0, 123, 255, 0.2)',
                    borderColor: 'rgba(0, 123, 255, 1)',
                    borderWidth: 2,
                    pointBackgroundColor: 'rgba(0, 123, 255, 1)',
                    tension: 0.4
                }
            ];
        } else {
            // Generate weekly labels
            labels = [];
            const months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
            months.forEach(month => {
                for (let week = 1; week <= 4; week++) {
                    labels.push(`${month.substring(0, 3)} W${week}`);
                }
            });

            datasets = [{
                    label: 'Quran Studies',
                    data: labels.map(() => Math.floor(Math.random() * 30 + 60) * scale),
                    backgroundColor: 'rgba(40, 167, 69, 0.2)',
                    borderColor: 'rgba(40, 167, 69, 1)',
                    borderWidth: 2,
                    pointBackgroundColor: 'rgba(40, 167, 69, 1)',
                    tension: 0.4
                },
                {
                    label: 'Islamic History',
                    data: labels.map(() => Math.floor(Math.random() * 25 + 65) * scale),
                    backgroundColor: 'rgba(0, 123, 255, 0.2)',
                    borderColor: 'rgba(0, 123, 255, 1)',
                    borderWidth: 2,
                    pointBackgroundColor: 'rgba(0, 123, 255, 1)',
                    tension: 0.4
                }
            ];
        }

        return {
            labels,
            datasets
        };
    }

    // Add CSS for better styling of dropdown options
    document.addEventListener('DOMContentLoaded', function() {
        const style = document.createElement('style');
        style.textContent = `
            .custom-select option {
                background-color: #fff;
                color: #333;
            }
            .custom-select:focus {
                border-color: rgba(255,255,255,0.5);
                box-shadow: 0 0 0 0.2rem rgba(255,255,255,0.25);
            }
        `;
        document.head.appendChild(style);
    });

    // Export functionality
    document.addEventListener('DOMContentLoaded', function() {
        const exportLinks = document.querySelectorAll('.dropdown-item[href^="export_students.php"]');

        exportLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                // Show a notification that export is in progress
                const format = this.href.includes('format=excel') ? 'Excel' : 'CSV';
                const notification = `<div class="alert alert-info alert-dismissible fade show" role="alert">
                <i class="fas fa-spinner fa-spin mr-2"></i> Exporting student data as ${format}...
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>`;

                // Insert the notification at the top of the table
                const tableContainer = document.querySelector('.table-responsive').parentNode;
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = notification;
                tableContainer.insertBefore(tempDiv.firstChild, tableContainer.firstChild);

                // Let the download start
                setTimeout(() => {
                    const successMsg = `<div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle mr-2"></i> Export complete! The download should begin automatically.
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>`;

                    // Replace the notification
                    document.querySelector('.alert-info').remove();
                    const successDiv = document.createElement('div');
                    successDiv.innerHTML = successMsg;
                    tableContainer.insertBefore(successDiv.firstChild, tableContainer.firstChild);

                    // Auto-dismiss after 5 seconds
                    setTimeout(() => {
                        const alert = document.querySelector('.alert-success');
                        if (alert) alert.remove();
                    }, 5000);
                }, 1500);
            });
        });
    });
</script>

<!-- Student Management Section -->
<div class="container" style="margin-top: -50px;">
    <div class="page-inner">
        <div class="row">
            <div class="col-md-12">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h4 class="card-title">Student Management</h4>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-info dropdown-toggle" type="button" id="exportDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <i class="fas fa-file-export mr-1"></i> Export
                            </button>
                            <div class="dropdown-menu dropdown-menu-right" aria-labelledby="exportDropdown">
                                <a class="dropdown-item" href="export_students.php?format=csv">
                                    <i class="fas fa-file-csv mr-2"></i> Export as CSV
                                </a>
                                <a class="dropdown-item" href="export_students.php?format=excel">
                                    <i class="fas fa-file-excel mr-2"></i> Export as Excel
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="student-datatables" class="display table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th style="background-color: #343a40; color: white;">ID</th>
                                        <th style="background-color: #343a40; color: white;">Student Name</th>
                                        <th style="background-color: #343a40; color: white;">Progress</th>
                                        <th style="background-color: #343a40; color: white;">Last Activity</th>
                                        <th style="background-color: #343a40; color: white;">Status</th>
                                        <!-- Commented out Actions column temporarily
            <th style="background-color: #343a40; color: white;">Actions</th>
            -->
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($students)): ?>
                                        <?php foreach ($students as $student): ?>
                                            <?php
                                            $progress = isset($student['progress']) ? round($student['progress']) : 0;
                                            $lastActivity = isset($student['last_activity']) ? date('M d, Y', strtotime($student['last_activity'])) : 'Never';

                                            // Determine status based on progress
                                            if ($progress < 40) {
                                                $statusClass = 'badge-danger';
                                                $statusText = 'At Risk';
                                            } elseif ($progress < 70) {
                                                $statusClass = 'badge-warning';
                                                $statusText = 'Needs Help';
                                            } else {
                                                $statusClass = 'badge-success';
                                                $statusText = 'Excellent';
                                            }
                                            ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($student['studentid']); ?></td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="avatar avatar-sm mr-2 bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; margin-right: 10px">
                                                            <i class="fas fa-user text-white" style="font-size: 14px;"></i>
                                                        </div>
                                                        <div>
                                                            <?php echo htmlspecialchars($student['firstname'] . ' ' . $student['lastname']); ?>
                                                            <small class="d-block text-muted"><?php echo htmlspecialchars($student['email']); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="progress mr-2" style="height: 6px; width: 100px; margin-right: 10px">
                                                            <div class="progress-bar bg-<?php echo $progress < 40 ? 'danger' : ($progress < 70 ? 'warning' : 'success'); ?>"
                                                                role="progressbar" style="width: <?php echo $progress; ?>%"
                                                                aria-valuenow="<?php echo $progress; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                                        </div>
                                                        <small><?php echo $progress; ?>%</small>
                                                    </div>
                                                </td>
                                                <td><?php echo $lastActivity; ?></td>
                                                <td><span class="badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span></td>
                                                <!-- Commented out Actions column temporarily 
                    <td>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-primary dropdown-toggle student-action-btn" type="button"
                                data-student-id="<?php echo $student['studentid']; ?>">
                                Actions
                            </button>
                            <div class="dropdown-menu action-dropdown-menu">
                                <a class="dropdown-item" href="student_profile.php?id=<?php echo $student['studentid']; ?>">
                                    <i class="fas fa-user mr-1"></i> View Profile
                                </a>
                                <a class="dropdown-item" href="student_progress.php?id=<?php echo $student['studentid']; ?>">
                                    <i class="fas fa-chart-line mr-1"></i> Progress Report
                                </a>
                                <a class="dropdown-item" href="#">
                                    <i class="fas fa-envelope mr-1"></i> Send Message
                                </a>
                                <a class="dropdown-item" href="#">
                                    <i class="fas fa-calendar-plus mr-1"></i> Schedule Meeting
                                </a>
                                <div class="dropdown-divider"></div>
                                <a class="dropdown-item text-danger" href="#">
                                    <i class="fas fa-user-times mr-1"></i> Remove from Course
                                </a>
                            </div>
                        </div>
                    </td>
                    -->
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center">No students found</td> <!-- Changed from colspan="6" to "5" -->
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Fix for the Export dropdown button
        const exportDropdown = document.getElementById('exportDropdown');
        if (exportDropdown) {
            exportDropdown.addEventListener('click', function(e) {
                e.preventDefault();
                const dropdownMenu = this.nextElementSibling;
                dropdownMenu.classList.toggle('show');
            });
        }

        // Fix for student action dropdowns
        const actionButtons = document.querySelectorAll('.student-action-btn');
        actionButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();

                // Close all other open dropdowns first
                const allDropdowns = document.querySelectorAll('.action-dropdown-menu');
                allDropdowns.forEach(menu => {
                    if (menu !== this.nextElementSibling) {
                        menu.classList.remove('show');
                    }
                });

                // Toggle current dropdown
                const dropdownMenu = this.nextElementSibling;
                dropdownMenu.classList.toggle('show');
            });
        });

        // Close dropdowns when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.matches('.dropdown-toggle') && !e.target.closest('.dropdown-menu')) {
                const openDropdowns = document.querySelectorAll('.dropdown-menu.show');
                openDropdowns.forEach(menu => {
                    menu.classList.remove('show');
                });
            }
        });
    });
</script>

<!-- Add custom styles for dropdowns -->
<style>
    .dropdown-menu.show {
        display: block;
        position: absolute;
        z-index: 1000;
    }

    .table .dropdown-menu.show {
        right: 0;
        left: auto;
        min-width: 10rem;
    }

    /* Ensuring dropdown items have proper hover effects */
    .dropdown-item:hover {
        background-color: #f8f9fa;
        color: #16181b;
    }

    /* Ensure dropdown toggle has pointer cursor */
    .dropdown-toggle {
        cursor: pointer;
    }
</style>

<?php include '../include/footer.php'; ?>