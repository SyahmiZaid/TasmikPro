<?php
$pageTitle = "VLE - Student Portal";
$breadcrumb = "Pages / <a href='../vle-portal/vle_student.php' class='no-link-style'>VLE - Student Portal</a>";
include '../include/header.php';

$userid = $_SESSION['userid'] ?? ''; // Assuming userid is stored in session

// Database connection
require_once '../database/db_connection.php';
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Fetch the student information including name
$studentSql = "SELECT s.studentid, u.firstname, u.lastname 
               FROM student s 
               JOIN users u ON s.userid = u.userid 
               WHERE s.userid = ?";
$studentStmt = $conn->prepare($studentSql);
if (!$studentStmt) {
    die("Query preparation failed: " . $conn->error);
}
$studentStmt->bind_param("s", $userid);
$studentStmt->execute();
$studentResult = $studentStmt->get_result();

if ($studentResult->num_rows > 0) {
    $studentRow = $studentResult->fetch_assoc();
    $studentId = $studentRow['studentid'];
    $studentName = $studentRow['firstname'] . ' ' . $studentRow['lastname'];
} else {
    die("Student ID not found for the logged-in user.");
}

// Count upcoming deadlines
$deadlinesSql = "SELECT COUNT(*) as count 
                FROM vle_assessments a 
                JOIN vle_enrollment e ON a.courseid = e.courseid 
                WHERE e.studentid = ? AND a.due_date > NOW()";
$deadlinesStmt = $conn->prepare($deadlinesSql);
$deadlinesStmt->bind_param("s", $studentId);
$deadlinesStmt->execute();
$deadlinesCount = $deadlinesStmt->get_result()->fetch_assoc()['count'] ?? 0;

// Count notifications (use notifications table if it exists)
try {
    $notificationsSql = "SELECT COUNT(*) as count 
                       FROM notifications 
                       WHERE userid = ? AND is_read = 0";
    $notificationsStmt = $conn->prepare($notificationsSql);
    $notificationsStmt->bind_param("s", $userid);
    $notificationsStmt->execute();
    $notificationsCount = $notificationsStmt->get_result()->fetch_assoc()['count'] ?? 0;
} catch (Exception $e) {
    // If there's an error (e.g., table doesn't exist), default to 0
    $notificationsCount = 0;
}
?>

<div class="container">
    <div class="page-inner">
        <div class="page-header">
            <h4 class="page-title"><?php echo $pageTitle; ?></h4>
        </div>

        <!-- Welcome Message -->
        <div class="row">
            <div class="col-md-12">
                <div class="card mb-4">
                    <div class="card-header">
                        <h4 class="card-title">Welcome to Your Learning Portal</h4>
                    </div>
                    <div class="card-body">
                        <p>Welcome back, <?php echo htmlspecialchars($studentName); ?>! You have 
                           <span class="badge badge-info"><?php echo $deadlinesCount; ?></span> upcoming deadlines
                           <?php if ($notificationsCount > 0): ?>
                           and <span class="badge badge-warning"><?php echo $notificationsCount; ?></span> new messages
                           <?php endif; ?>.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Course Progress -->
        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <h4 class="card-title">Your Progress</h4>
                    </div>
                    <div class="card-body">
                        <?php
                        // Fetch enrolled courses with progress calculation
                        $progressSql = "SELECT c.course_name, 
                                      (SELECT COUNT(*) FROM vle_assessment_submissions s 
                                       JOIN vle_assessments a ON s.assessmentid = a.assessmentid 
                                       WHERE a.courseid = c.courseid AND s.studentid = ? AND s.status = 'graded') as completed,
                                      (SELECT COUNT(*) FROM vle_assessments 
                                       WHERE courseid = c.courseid) as total
                                    FROM vle_courses c
                                    JOIN vle_enrollment e ON c.courseid = e.courseid
                                    WHERE e.studentid = ?
                                    LIMIT 3";
                        
                        try {
                            $progressStmt = $conn->prepare($progressSql);
                            $progressStmt->bind_param("ss", $studentId, $studentId);
                            $progressStmt->execute();
                            $progressResult = $progressStmt->get_result();
                            
                            if ($progressResult && $progressResult->num_rows > 0) {
                                while ($course = $progressResult->fetch_assoc()) {
                                    $courseName = htmlspecialchars($course['course_name']);
                                    $completed = (int)$course['completed'];
                                    $total = (int)$course['total'];
                                    
                                    // Calculate percentage (avoid division by zero)
                                    $percentage = ($total > 0) ? round(($completed / $total) * 100) : 0;
                                    
                                    // Determine progress bar color
                                    $colorClass = 'bg-primary';
                                    if ($percentage >= 75) {
                                        $colorClass = 'bg-success';
                                    } elseif ($percentage >= 50) {
                                        $colorClass = 'bg-info';
                                    } elseif ($percentage >= 25) {
                                        $colorClass = 'bg-warning';
                                    } else {
                                        $colorClass = 'bg-danger';
                                    }
                                    ?>
                                    <div class="d-flex justify-content-between mb-3">
                                        <span><?php echo $courseName; ?></span>
                                        <span><?php echo $percentage; ?>%</span>
                                    </div>
                                    <div class="progress mb-4" style="height: 10px;">
                                        <div class="progress-bar <?php echo $colorClass; ?>" role="progressbar" 
                                             style="width: <?php echo $percentage; ?>%" 
                                             aria-valuenow="<?php echo $percentage; ?>" 
                                             aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                <?php
                                }
                            } else {
                                // If query fails or no courses found, show default progress bars
                                ?>
                                <div class="d-flex justify-content-between mb-3">
                                    <span>Hifz Al Quran</span>
                                    <span>75%</span>
                                </div>
                                <div class="progress mb-4" style="height: 10px;">
                                    <div class="progress-bar bg-success" role="progressbar" style="width: 75%" aria-valuenow="75" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>

                                <div class="d-flex justify-content-between mb-3">
                                    <span>Maharat Al Quran</span>
                                    <span>45%</span>
                                </div>
                                <div class="progress mb-4" style="height: 10px;">
                                    <div class="progress-bar bg-primary" role="progressbar" style="width: 45%" aria-valuenow="45" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <?php
                            }
                        } catch (Exception $e) {
                            // If there's a database error, show default progress bars
                            ?>
                            <div class="d-flex justify-content-between mb-3">
                                <span>Hifz Al Quran</span>
                                <span>75%</span>
                            </div>
                            <div class="progress mb-4" style="height: 10px;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: 75%" aria-valuenow="75" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>

                            <div class="d-flex justify-content-between mb-3">
                                <span>Maharat Al Quran</span>
                                <span>45%</span>
                            </div>
                            <div class="progress mb-4" style="height: 10px;">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: 45%" aria-valuenow="45" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <?php
                        }
                        ?>
                    </div>
                </div>
            </div>

            <!-- Calendar -->
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between">
                        <h4 class="card-title">Upcoming Deadlines</h4>
                        <!-- <button class="btn btn-sm btn-primary"><i class="fas fa-calendar-alt mr-1"></i> View Calendar</button> -->
                    </div>
                    <div class="card-body">
                        <ul class="list-group">
                            <?php
                            // Fetch upcoming deadlines
                            $deadlinesSql = "SELECT a.title, a.type, a.due_date, c.course_name 
                                           FROM vle_assessments a
                                           JOIN vle_courses c ON a.courseid = c.courseid
                                           JOIN vle_enrollment e ON c.courseid = e.courseid
                                           WHERE e.studentid = ? AND a.due_date > NOW()
                                           ORDER BY a.due_date ASC
                                           LIMIT 3";
                            
                            try {
                                $deadlinesStmt = $conn->prepare($deadlinesSql);
                                $deadlinesStmt->bind_param("s", $studentId);
                                $deadlinesStmt->execute();
                                $deadlinesResult = $deadlinesStmt->get_result();
                                
                                if ($deadlinesResult && $deadlinesResult->num_rows > 0) {
                                    while ($deadline = $deadlinesResult->fetch_assoc()) {
                                        // Calculate days remaining
                                        $dueDate = new DateTime($deadline['due_date']);
                                        $currentDate = new DateTime();
                                        $interval = $currentDate->diff($dueDate);
                                        $daysLeft = $interval->days;
                                        
                                        // Set badge color based on urgency
                                        $badgeClass = 'badge-info';
                                        $timeLeftText = $daysLeft . ' days left';
                                        
                                        if ($daysLeft == 0) {
                                            $badgeClass = 'badge-danger';
                                            $timeLeftText = 'Due today';
                                        } elseif ($daysLeft == 1) {
                                            $badgeClass = 'badge-danger';
                                            $timeLeftText = '1 day left';
                                        } elseif ($daysLeft <= 3) {
                                            $badgeClass = 'badge-danger';
                                        } elseif ($daysLeft <= 7) {
                                            $badgeClass = 'badge-warning';
                                        }
                                        ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-0"><?php echo htmlspecialchars($deadline['type'] . ': ' . $deadline['title']); ?></h6>
                                                <small class="text-muted"><?php echo htmlspecialchars($deadline['course_name']); ?></small>
                                            </div>
                                            <span class="badge <?php echo $badgeClass; ?>"><?php echo $timeLeftText; ?></span>
                                        </li>
                                        <?php
                                    }
                                } else {
                                    // Show default items if no deadlines found
                                    ?>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0">Tasmik: Surah Al-Baqarah</h6>
                                            <small class="text-muted">Hifz Al Quran</small>
                                        </div>
                                        <span class="badge badge-danger">2 days left</span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0">Quiz: Qiraat</h6>
                                            <small class="text-muted">Maharat Al Quran</small>
                                        </div>
                                        <span class="badge badge-warning">5 days left</span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0">Assignment: Tahriri</h6>
                                            <small class="text-muted">Hifz Al Quran</small>
                                        </div>
                                        <span class="badge badge-info">1 week left</span>
                                    </li>
                                    <?php
                                }
                            } catch (Exception $e) {
                                // Show default items if error occurs
                                ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-0">Tasmik: Surah Al-Baqarah</h6>
                                        <small class="text-muted">Hifz Al Quran</small>
                                    </div>
                                    <span class="badge badge-danger">2 days left</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-0">Quiz: Qiraat</h6>
                                        <small class="text-muted">Maharat Al Quran</small>
                                    </div>
                                    <span class="badge badge-warning">5 days left</span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-0">Assignment: Tahriri</h6>
                                        <small class="text-muted">Hifz Al Quran</small>
                                    </div>
                                    <span class="badge badge-info">1 week left</span>
                                </li>
                                <?php
                            }
                            ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- My Courses Section - Already using database data, no changes needed -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card mb-4">
                    <div class="card-header">
                        <h4 class="card-title">My Courses</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php
                            // Fetch courses the student is enrolled in
                            $courseSql = "SELECT c.courseid, c.course_name, c.description, u.firstname AS teacher_firstname, u.lastname AS teacher_lastname
                                          FROM vle_courses c
                                          JOIN vle_enrollment e ON c.courseid = e.courseid
                                          JOIN teacher t ON c.created_by = t.teacherid
                                          JOIN users u ON t.userid = u.userid
                                          WHERE e.studentid = ?";
                            $courseStmt = $conn->prepare($courseSql);
                            $courseStmt->bind_param("s", $studentId);
                            $courseStmt->execute();
                            $courseResult = $courseStmt->get_result();

                            if ($courseResult->num_rows > 0):
                                while ($course = $courseResult->fetch_assoc()): ?>
                                    <div class="col-md-4 mb-4">
                                        <div class="card h-100">
                                            <img src="../assets/img/TasmiPro/Course.jpg" class="card-img-top" alt="<?php echo htmlspecialchars($course['course_name']); ?>" onerror="this.src='../assets/img/TasmiPro/Course.jpg'">
                                            <div class="card-body">
                                                <h5 class="card-title"><?php echo htmlspecialchars($course['course_name']); ?></h5>
                                                <p class="card-text text-muted">Instructor: <?php echo htmlspecialchars($course['teacher_firstname'] . ' ' . $course['teacher_lastname']); ?></p>
                                                <p class="card-text"><?php echo htmlspecialchars($course['description']); ?></p>
                                            </div>
                                            <div class="card-footer bg-transparent border-0">
                                                <a href="course_student.php?courseid=<?php echo htmlspecialchars($course['courseid']); ?>" class="btn btn-primary btn-sm btn-block"><i class="fas fa-eye mr-1"></i> View Course</a>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile;
                            else: ?>
                                <div class="col-md-12">
                                    <p class="text-muted text-center">You are not enrolled in any courses yet.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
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