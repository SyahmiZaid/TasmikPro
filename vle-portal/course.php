<?php
// filepath: c:\Users\Asus\OneDrive\Desktop\FYP\(4) Development\TasmikPro\vle-portal\course.php
$pageTitle = "Course";
$breadcrumb = "Pages / VLE - Teacher Portal / Course";
$bodyClass = "loading"; // Add bodyClass variable for loading state
include '../include/header.php';

// Get course ID from URL parameter
$courseId = isset($_GET['courseid']) ? $_GET['courseid'] : '';

// Get the current teacher's ID
$teacherId = isset($_SESSION['userid']) ? $_SESSION['userid'] : '';

// Get the teacher ID from the user ID
$teacherQuery = "SELECT teacherid FROM teacher WHERE userid = ?";
$teacherStmt = $conn->prepare($teacherQuery);
$teacherStmt->bind_param("s", $teacherId);
$teacherStmt->execute();
$teacherResult = $teacherStmt->get_result();

if ($teacherResult->num_rows > 0) {
    $teacher = $teacherResult->fetch_assoc();
    $currentTeacherId = $teacher['teacherid'];
} else {
    // Handle case where user is not a teacher
    echo "<div class='alert alert-danger'>You do not have permission to view this page.</div>";
    exit;
}

// Database connection
require_once '../database/db_connection.php';
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get success or error messages from the URL
$successMessage = isset($_GET['success']) ? $_GET['success'] : '';
$errorMessage = isset($_GET['error']) ? $_GET['error'] : '';

// Get course details
$courseSql = "SELECT c.course_name FROM vle_courses c WHERE c.courseid = ?";
$courseStmt = $conn->prepare($courseSql);
$courseStmt->bind_param("s", $courseId);
$courseStmt->execute();
$courseResult = $courseStmt->get_result();

if ($courseResult->num_rows > 0) {
    $course = $courseResult->fetch_assoc();
    $courseName = ucwords(strtolower($course['course_name']));
} else {
    $courseName = "Course Not Found";
}

// Get current teacher's name
$currentTeacherSql = "SELECT u.firstname, u.lastname 
                      FROM teacher t
                      JOIN users u ON t.userid = u.userid
                      WHERE t.teacherid = ?";
$currentTeacherStmt = $conn->prepare($currentTeacherSql);
$currentTeacherStmt->bind_param("s", $currentTeacherId);
$currentTeacherStmt->execute();
$currentTeacherResult = $currentTeacherStmt->get_result();

if ($currentTeacherResult->num_rows > 0) {
    $currentTeacher = $currentTeacherResult->fetch_assoc();
    $teacherName = ucwords(strtolower($currentTeacher['firstname'] . ' ' . $currentTeacher['lastname']));
} else {
    $teacherName = "Unknown Teacher";
}

// Get assessments for this course created by the current teacher
$assessmentSql = "SELECT a.*, t.teacherid, u.firstname, u.lastname 
                 FROM vle_assessments a
                 JOIN teacher t ON a.teacherid = t.teacherid
                 JOIN users u ON t.userid = u.userid
                 WHERE a.courseid = ? AND a.teacherid = ?
                 ORDER BY a.due_date DESC";
$assessmentStmt = $conn->prepare($assessmentSql);
$assessmentStmt->bind_param("ss", $courseId, $currentTeacherId);
$assessmentStmt->execute();
$assessmentResult = $assessmentStmt->get_result();

$assessments = [];
while ($row = $assessmentResult->fetch_assoc()) {
    $assessments[] = $row;
}
?>

<!-- Move skeleton styles to head -->
<style>
    /* Loading State Control */
    body.loading .page-inner {
        display: none !important;
    }

    body.loaded .skeleton-loader {
        opacity: 0;
        visibility: hidden;
    }

    /* Skeleton Loader Styles */
    .skeleton-loader {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: #ffffff;
        display: flex;
        z-index: 9999;
        transition: opacity 0.5s ease-in-out, visibility 0.5s ease-in-out;
    }

    /* Adding sidebar skeleton */
    .skeleton-sidebar {
        width: 240px;
        height: 100%;
        background-color: #004d40;
        flex-shrink: 0;
    }

    .skeleton-logo {
        height: 60px;
        background: linear-gradient(90deg, #005a4b, #007565, #005a4b);
        background-size: 200% 100%;
        animation: shimmer 2s infinite;
        display: flex;
        align-items: center;
        padding: 0 20px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .skeleton-logo-text {
        height: 24px;
        width: 120px;
        background-color: rgba(255, 255, 255, 0.2);
        border-radius: 4px;
        margin-left: 10px;
    }

    .skeleton-nav-item {
        height: 40px;
        margin: 8px 15px;
        background: linear-gradient(90deg, #005a4b, #007565, #005a4b);
        background-size: 200% 100%;
        animation: shimmer 2s infinite;
        border-radius: 4px;
    }

    .skeleton-nav-header {
        height: 30px;
        margin: 15px 15px 5px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 4px;
        font-size: 12px;
        color: rgba(255, 255, 255, 0.5);
        display: flex;
        align-items: center;
        padding: 0 10px;
    }

    .skeleton-content {
        width: calc(100% - 240px);
        max-width: 1200px;
        padding: 20px;
        /* overflow-y: auto; */
    }

    .skeleton-header {
        height: 60px;
        background: linear-gradient(90deg, #f0f0f0, #e0e0e0, #f0f0f0);
        background-size: 200% 100%;
        animation: shimmer 2s infinite;
        border-radius: 10px;
        margin-bottom: 20px;
    }

    .skeleton-banner {
        height: 200px;
        background: linear-gradient(90deg, #e9f5f0, #d5eae0, #e9f5f0);
        background-size: 200% 100%;
        animation: shimmer 2s infinite;
        border-radius: var(--border-radius);
        margin-bottom: 20px;
    }

    .skeleton-tabs {
        display: flex;
        gap: 10px;
        margin-bottom: 20px;
    }

    .skeleton-tab {
        height: 45px;
        width: 120px;
        background: linear-gradient(90deg, #f0f0f0, #e0e0e0, #f0f0f0);
        background-size: 200% 100%;
        animation: shimmer 2s infinite;
        border-radius: 8px;
    }

    .skeleton-tab:first-child {
        background: linear-gradient(90deg, #e9f5f0, #d5eae0, #e9f5f0);
    }

    .skeleton-card {
        height: 150px;
        background: linear-gradient(90deg, #f0f0f0, #e0e0e0, #f0f0f0);
        background-size: 200% 100%;
        animation: shimmer 2s infinite;
        border-radius: var(--border-radius);
        margin-bottom: 20px;
    }

    .skeleton-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 20px;
    }

    .skeleton-table-row {
        display: flex;
        width: 100%;
        height: 40px;
        margin-bottom: 8px;
    }

    .skeleton-table-header {
        background: linear-gradient(90deg, #e9f5f0, #d5eae0, #e9f5f0);
        background-size: 200% 100%;
        animation: shimmer 2s infinite;
        border-radius: 5px;
        height: 45px;
        margin-bottom: 15px;
    }

    .skeleton-table-cell {
        flex: 1;
        height: 100%;
        background: linear-gradient(90deg, #f0f0f0, #e0e0e0, #f0f0f0);
        background-size: 200% 100%;
        animation: shimmer 2s infinite;
        border-radius: 5px;
        margin-right: 8px;
    }

    .loader-spinner {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        border: 3px solid transparent;
        border-top-color: #28a745;
        border-bottom-color: #28a745;
        animation: spin 1s linear infinite;
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
    }

    @keyframes shimmer {
        0% {
            background-position: -200% 0;
        }

        100% {
            background-position: 200% 0;
        }
    }

    @keyframes spin {
        0% {
            transform: rotate(0deg);
        }

        100% {
            transform: rotate(360deg);
        }
    }
</style>

<div class="container">
    <link rel="stylesheet" href="style.css" />

    <!-- Show skeleton loader first -->
    <div class="skeleton-loader">
        <!-- Add sidebar skeleton -->
        <div class="skeleton-sidebar">
            <div class="skeleton-logo">
                <div class="book-icon-skeleton">
                    <i class="fas fa-book-open" style="color: white;"></i>
                </div>
                <div class="skeleton-logo-text"></div>
            </div>

            <!-- Navigation items -->
            <div class="skeleton-nav-item" style="margin-top: 20px;"></div>
            <div class="skeleton-nav-item"></div>

            <div class="skeleton-nav-header"></div>

            <div class="skeleton-nav-item"></div>
            <div class="skeleton-nav-item"></div>
            <div class="skeleton-nav-item"></div>
            <div class="skeleton-nav-item"></div>
            <div class="skeleton-nav-item"></div>
            <div class="skeleton-nav-item"></div>
        </div>

        <div class="skeleton-content">
            <div class="skeleton-banner"></div>

            <div class="skeleton-tabs">
                <div class="skeleton-tab"></div>
                <div class="skeleton-tab"></div>
                <div class="skeleton-tab"></div>
            </div>

            <div class="skeleton-card"></div>
            <div class="skeleton-card"></div>

            <div class="skeleton-table">
                <div class="skeleton-table-header"></div>
                <div class="skeleton-table-row">
                    <div class="skeleton-table-cell"></div>
                    <div class="skeleton-table-cell"></div>
                    <div class="skeleton-table-cell"></div>
                    <div class="skeleton-table-cell"></div>
                </div>
                <div class="skeleton-table-row">
                    <div class="skeleton-table-cell"></div>
                    <div class="skeleton-table-cell"></div>
                    <div class="skeleton-table-cell"></div>
                    <div class="skeleton-table-cell"></div>
                </div>
                <div class="skeleton-table-row">
                    <div class="skeleton-table-cell"></div>
                    <div class="skeleton-table-cell"></div>
                    <div class="skeleton-table-cell"></div>
                    <div class="skeleton-table-cell"></div>
                </div>
            </div>
        </div>

        <div class="loader-spinner"></div>
    </div>

    <div class="page-inner">
        <!-- Banner section -->
        <div class="col-md-12">
            <div class="card mb-4">
                <div class="custom-banner-container" style="height: 200px; margin-top: 0; padding-top: 0;">
                    <div class="custom-banner-bg"></div>
                    <div class="custom-banner-content col-md-8">
                        <h1 class="custom-banner-title"><?php echo htmlspecialchars($courseName); ?></h1>
                        <p class="custom-banner-subtitle">Instructor: <?php echo htmlspecialchars($teacherName); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-12">
            <ul class="nav nav-pills nav-secondary" id="pills-tab" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" id="pills-home-tab" data-bs-toggle="pill" href="#pills-home" role="tab" aria-controls="pills-home" aria-selected="true">Course</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="pills-profile-tab" data-bs-toggle="pill" href="#pills-profile" role="tab" aria-controls="pills-profile" aria-selected="false">Participants</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" id="pills-grades-tab" data-bs-toggle="pill" href="#pills-grades" role="tab" aria-controls="pills-grades" aria-selected="false">Grades</a>
                </li>
            </ul>
            <div class="tab-content mt-2 mb-3" id="pills-tabContent">
                <div class="tab-pane fade show active" id="pills-home" role="tabpanel" aria-labelledby="pills-home-tab">
                    <div class="mb-3">
                        <a href="create_assignment.php?courseid=<?php echo htmlspecialchars($courseId); ?>" class="btn btn-success">
                            <i class="fas fa-plus"></i> Add Assignment
                        </a>
                    </div>

                    <!-- Course Assignments and Assessments -->
                    <?php if (count($assessments) > 0): ?>
                        <?php foreach ($assessments as $assessment): ?>
                            <div class="col-md-12">
                                <div class="card mb-4">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <div class="d-flex align-items-center">
                                            <!-- Add Icon Based on Assessment Type -->
                                            <?php
                                            $icon = '';
                                            switch ($assessment['type']) {
                                                case 'exercise':
                                                    $icon = '<i class="fas fa-clipboard-list me-2" style="color: #007bff;"></i>'; // Exercise icon
                                                    break;
                                                case 'note':
                                                    $icon = '<i class="fas fa-sticky-note me-2" style="color: #ffc107;"></i>'; // Note icon
                                                    break;
                                                case 'tasmik':
                                                    $icon = '<i class="fas fa-book-reader me-2" style="color: #28a745;"></i>'; // Tasmik icon
                                                    break;
                                                case 'murajaah':
                                                    $icon = '<i class="fas fa-book me-2" style="color: #17a2b8;"></i>'; // Murajaah icon
                                                    break;
                                                default:
                                                    $icon = '<i class="fas fa-question-circle me-2" style="color: #6c757d;"></i>'; // Default icon
                                                    break;
                                            }
                                            ?>
                                            <!-- Display Icon and Title -->
                                            <h4 class="card-title mb-0 me-2" style="color: black">
                                                <?php echo $icon; ?>
                                                <?php echo ucfirst(htmlspecialchars($assessment['type'])); ?>: <?php echo htmlspecialchars(ucwords(strtolower($assessment['title']))); ?>
                                            </h4>
                                            <span class="badge bg-<?php echo $assessment['status'] == 'published' ? 'success' : ($assessment['status'] == 'draft' ? 'warning' : 'danger'); ?>">
                                                <?php echo ucfirst(htmlspecialchars($assessment['status'])); ?>
                                            </span>
                                        </div>
                                        <div>
                                            <a href="edit_assessment.php?id=<?php echo htmlspecialchars($assessment['assessmentid']); ?>" class="btn btn-outline-success btn-sm me-2">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <!-- Delete Button -->
                                            <button type="button" class="btn btn-outline-danger btn-sm" onclick="confirmDelete('<?php echo htmlspecialchars($assessment['assessmentid']); ?>', '<?php echo htmlspecialchars($courseId); ?>')">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <p><?php echo htmlspecialchars($assessment['description']); ?></p>
                                                <?php if ($assessment['type'] !== 'note'): ?>
                                                    <p><strong>Due Date:</strong> <?php echo date('F j, Y, g:i a', strtotime($assessment['due_date'])); ?></p>
                                                <?php endif; ?>
                                            </div>
                                            <div class="col-md-4 d-flex justify-content-end align-items-end flex-column">
                                                <?php
                                                // Get submission count
                                                $submissionCountSql = "SELECT COUNT(*) as count FROM vle_assessment_submissions WHERE assessmentid = ?";
                                                $submissionCountStmt = $conn->prepare($submissionCountSql);
                                                $submissionCountStmt->bind_param("s", $assessment['assessmentid']);
                                                $submissionCountStmt->execute();
                                                $submissionCount = $submissionCountStmt->get_result()->fetch_assoc()['count'] ?? 0;
                                                ?>
                                                <div class="mb-2">
                                                    <span class="badge <?php echo $submissionCount > 0 ? 'bg-primary' : 'bg-secondary'; ?>">
                                                        <?php echo $submissionCount; ?> Submissions
                                                    </span>
                                                </div>
                                                <a href="view_assessment.php?id=<?php echo htmlspecialchars($assessment['assessmentid']); ?>" class="btn custom-view-details mb-2">
                                                    View Details
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-md-12">
                            <div class="card mb-4">
                                <div class="card-body">
                                    <div class="alert alert-info" role="alert">
                                        <i class="fas fa-info-circle me-2"></i> No assessments found for this course. Create your first assignment by clicking the "Add Assignment" button.
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Participants Tab -->
                <div class="tab-pane fade" id="pills-profile" role="tabpanel" aria-labelledby="pills-profile-tab">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h4 class="card-title mb-0">Course Participants</h4>
                        </div>
                        <div class="card-body">
                            <!-- Teacher section -->
                            <h5 class="mb-3">Teacher</h5>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="bg-light">
                                        <tr>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Role</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        // Get current teacher's information
                                        $teacherSql = "SELECT t.teacherid, u.firstname, u.lastname, u.email
                                                    FROM teacher t
                                                    JOIN users u ON t.userid = u.userid
                                                    WHERE t.teacherid = ?";
                                        $teacherStmt = $conn->prepare($teacherSql);
                                        $teacherStmt->bind_param("s", $currentTeacherId);
                                        $teacherStmt->execute();
                                        $teacherResult = $teacherStmt->get_result();

                                        while ($teacher = $teacherResult->fetch_assoc()):
                                        ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars(ucwords(strtolower($teacher['firstname'] . ' ' . $teacher['lastname']))); ?></td>
                                                <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                                <td>Teacher</td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Students section -->
                            <h5 class="mb-3 mt-4">Students</h5>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover" id="studentsTable">
                                    <thead>
                                        <tr>
                                            <th>Student ID</th>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Form/Class</th>
                                            <th>Enrolled Since</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        // Get enrolled students
                                        $studentsSql = "SELECT s.studentid, u.firstname, u.lastname, u.email, 
                                                        s.form, s.class, e.enrolled_at,
                                                        (SELECT AVG(score) FROM vle_assessment_submissions 
                                                         WHERE studentid = s.studentid AND assessmentid IN 
                                                         (SELECT assessmentid FROM vle_assessments WHERE courseid = ?)) as avg_score
                                                        FROM vle_enrollment e
                                                        JOIN student s ON e.studentid = s.studentid
                                                        JOIN users u ON s.userid = u.userid
                                                        WHERE e.courseid = ? AND s.halaqahid = (SELECT halaqahid FROM teacher WHERE teacherid = ?)
                                                        ORDER BY u.lastname, u.firstname";
                                        $studentsStmt = $conn->prepare($studentsSql);
                                        $studentsStmt->bind_param("sss", $courseId, $courseId, $currentTeacherId);
                                        $studentsStmt->execute();
                                        $studentsResult = $studentsStmt->get_result();

                                        if ($studentsResult->num_rows > 0) {
                                            while ($student = $studentsResult->fetch_assoc()):
                                                // Determine status based on average score
                                                $avgScore = $student['avg_score'] ?? 0;
                                                if ($avgScore >= 70) {
                                                    $statusClass = 'bg-success';
                                                    $statusText = 'Excellent';
                                                } elseif ($avgScore >= 50) {
                                                    $statusClass = 'bg-warning';
                                                    $statusText = 'Average';
                                                } else {
                                                    $statusClass = 'bg-danger';
                                                    $statusText = 'Needs Help';
                                                }
                                        ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($student['studentid']); ?></td>
                                                    <td><?php echo htmlspecialchars(ucwords(strtolower($student['firstname'] . ' ' . $student['lastname']))); ?></td>
                                                    <td><?php echo htmlspecialchars($student['email']); ?></td>
                                                    <td><?php echo htmlspecialchars($student['form'] . '/' . $student['class']); ?></td>
                                                    <td><?php echo date('d M Y', strtotime($student['enrolled_at'])); ?></td>
                                                    <td><span class="badge <?php echo $statusClass; ?>"><?php echo $statusText; ?></span></td>
                                                </tr>
                                        <?php endwhile;
                                        } else {
                                            echo '<tr><td colspan="6" class="text-center">No students enrolled in this course.</td></tr>';
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Grades Tab -->
                <div class="tab-pane fade" id="pills-grades" role="tabpanel" aria-labelledby="pills-grades-tab">
                    <!-- Empty grades tab content will go here -->
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Close database connection
$conn->close();
include '../include/footer.php';
?>

<!-- Include SweetAlert2 Library -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- JavaScript for SweetAlert2 Confirmation -->
<script>
    // Initialize page load handling
    document.addEventListener('DOMContentLoaded', function() {
        // Keep the skeleton loader visible during page load
        document.body.classList.add('loading');
    });

    function confirmDelete(assessmentId, courseId) {
        Swal.fire({
            title: 'Are you sure?',
            text: "You are about to delete this assessment.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                // Redirect to delete_assessment.php with the assessment ID and course ID
                window.location.href = `delete_assessment.php?assessment_id=${encodeURIComponent(assessmentId)}&courseid=${encodeURIComponent(courseId)}`;
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        // Capital first letter of names in tables
        setTimeout(capitalizeNames, 100);

        // Initialize DataTables for participants table
        if ($.fn.DataTable) {
            $('#studentsTable').DataTable({
                "pageLength": 10,
                "initComplete": function() {
                    setTimeout(capitalizeNames, 100);
                }
            });
        }
    });

    // Function to capitalize names in tables
    function capitalizeNames() {
        // Process participant tables
        const nameElements = document.querySelectorAll('#studentsTable tbody td:nth-child(2), .table tbody td:nth-child(1)');
        nameElements.forEach(element => {
            if (element.innerText) {
                element.innerText = element.innerText.split(' ')
                    .map(word => word.charAt(0).toUpperCase() + word.slice(1).toLowerCase())
                    .join(' ');
            }
        });
    }

    // Improved page load handling
    window.addEventListener('load', function() {
        // Short delay for smoother transition
        setTimeout(function() {
            document.body.classList.remove('loading');
            document.body.classList.add('loaded');
        }, 300);
    });

    // Fallback to ensure skeleton always hides even if load event fails
    setTimeout(function() {
        document.body.classList.remove('loading');
        document.body.classList.add('loaded');
    }, 3000);

    document.addEventListener("DOMContentLoaded", function() {
        // Show skeleton immediately
        document.body.classList.add("loading");

        // Hide skeleton and show content when everything is loaded
        window.addEventListener("load", function() {
            setTimeout(function() {
                document.body.classList.remove("loading");
                document.body.classList.add("loaded");
            }, 300); // Short delay for smoother transition
        });
    });
</script>

<!-- Custom Styles -->
<style>
    /* Banner styling */
    .custom-banner-container {
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        position: relative;
    }

    .custom-banner-bg {
        background: linear-gradient(rgba(86, 156, 86, 0.7), rgba(0, 100, 0, 0.29)), url('/assets/img/Vle-Banner.jpg') no-repeat center center;
        background-size: cover;
        height: 100%;
        width: 100%;
        position: absolute;
    }

    .custom-banner-content {
        padding: 2.5rem;
        position: relative;
        z-index: 10;
    }

    .custom-banner-title {
        color: white;
        font-weight: 700;
        font-size: 2.5rem;
        text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.2);
        margin-bottom: 0.5rem;
    }

    .custom-banner-subtitle {
        color: rgba(255, 255, 255, 0.9);
        font-size: 1.25rem;
    }

    /* Tab styling */
    .nav-pills .nav-link {
        border-radius: 8px;
        font-weight: 600;
        padding: 12px 20px;
        transition: all 0.3s ease;
    }

    /* Change nav pills active color from blue to green */
    .nav-pills .nav-link.active {
        background-color: #28a745;
        /* Change from #4e73df to Bootstrap green */
        box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3);
        /* Green shadow */
    }

    .nav-pills .nav-link:not(.active):hover {
        background-color: #f8f9fc;
        transform: translateY(-1px);
    }

    /* For the current tabs */
    .nav-secondary .nav-link.active {
        background-color: #28a745 !important;
        box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3) !important;
    }

    /* For hover state */
    .nav-secondary .nav-link:hover:not(.active) {
        background-color: #eefff4 !important;
        color: #28a745 !important;
    }

    /* Override any other Bootstrap default tab colors */
    .nav-tabs .nav-link.active,
    .nav-tabs .nav-item.show .nav-link {
        color: #28a745 !important;
        border-color: #28a745 !important;
    }

    /* Card styling */
    .card {
        border: none;
        box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        border-radius: 10px;
        margin-bottom: 1.5rem;
        transition: all 0.2s ease-in-out;
    }

    .card:hover {
        box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.25);
    }

    .card-header {
        padding: 1rem 1.25rem;
        border-bottom: 1px solid #e3e6f0;
        background-color: #f8f9fc;
        border-top-left-radius: 10px !important;
        border-top-right-radius: 10px !important;
    }

    /* Change card header gradient from blue to green */
    .card-header.bg-primary {
        background: linear-gradient(135deg, #64c368 0%, #218838 100%) !important;
        /* Green gradient */
        border-bottom: none;
    }

    .card-header.bg-primary .card-title {
        color: white;
    }

    .card-body {
        padding: 1.25rem;
    }

    /* Table styling */
    .table {
        margin-bottom: 0;
        color: #5a5c69;
        border-color: #e3e6f0;
    }

    .table-bordered th,
    .table-bordered td {
        border: 1px solid #e3e6f0;
    }

    .table thead th {
        background-color: rgb(40, 44, 0) !important;
        /* Blue instead of green */
        color: white;
    }

    .table-hover tbody tr:hover {
        background-color: #f8f9fc;
    }

    /* Button styling */
    .custom-view-details {
        background-color: #eef4ff;
        color: #4e73df;
        border: 1px solid #d1e1ff;
        border-radius: 8px;
        padding: 0.5rem 1rem;
        font-weight: 600;
        transition: all 0.2s ease;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.05);
    }

    .custom-view-details:hover {
        background-color: #4e73df;
        color: white;
        border-color: #4e73df;
        box-shadow: 0 0.25rem 0.5rem rgba(78, 115, 223, 0.25);
        transform: translateY(-1px);
    }

    /* Success button styling */
    .btn-outline-success {
        background-color: #f8f9fa;
        color: #28a745;
        border: 1px solid #28a745;
        border-radius: 8px;
        font-weight: 600;
        padding: 0.5rem 1rem;
        transition: all 0.2s ease;
    }

    .btn-outline-success:hover {
        background-color: #28a745;
        color: #fff;
        box-shadow: 0 0.25rem 0.5rem rgba(40, 167, 69, 0.25);
        transform: translateY(-1px);
    }

    .btn-success {
        background-color: #28a745;
        color: #fff;
        border: 1px solid #28a745;
        border-radius: 8px;
        font-weight: 600;
        padding: 0.5rem 1rem;
        transition: all 0.2s ease;
    }

    .btn-success:hover {
        background-color: #218838;
        border-color: #1e7e34;
        box-shadow: 0 0.25rem 0.5rem rgba(40, 167, 69, 0.25);
        transform: translateY(-1px);
    }

    /* Danger button styling */
    .btn-outline-danger {
        background-color: #f8f9fa;
        color: #dc3545;
        border: 1px solid #dc3545;
        border-radius: 8px;
        font-weight: 600;
        padding: 0.5rem 1rem;
        transition: all 0.2s ease;
    }

    .btn-outline-danger:hover {
        background-color: #dc3545;
        color: #fff;
        box-shadow: 0 0.25rem 0.5rem rgba(220, 53, 69, 0.25);
        transform: translateY(-1px);
    }

    /* Badge styling */
    .badge {
        font-size: 0.85rem;
        padding: 0.4rem 0.6rem;
        font-weight: 600;
        border-radius: 8px;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    }

    .badge.bg-success {
        background-color: #1cc88a !important;
    }

    .badge.bg-warning {
        background-color: #f6c23e !important;
        color: #444 !important;
    }

    .badge.bg-danger {
        background-color: #e74a3b !important;
    }

    /* DataTables customization */
    .dataTables_wrapper .dataTables_paginate .paginate_button {
        border-radius: 5px;
        margin: 0 3px;
    }

    /* Change DataTables pagination buttons */
    .dataTables_wrapper .dataTables_paginate .paginate_button.current {
        background: #28a745 !important;
        /* Green instead of #4e73df */
        border-color: #28a745 !important;
    }

    .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
        background: #eefff4 !important;
        /* Light green background */
        border-color: #d1ffd8 !important;
        color: #28a745 !important;
    }
</style>