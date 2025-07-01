<?php
$pageTitle = "Dashboard";
$breadcrumb = "Pages / <a href='../student/index.php' class='no-link-style'>Dashboard</a>";
include '../include/header.php';

// Fetch student information
$studentId = $_SESSION['userid']; // Assuming the student's user ID is stored in the session
$studentDetails = $conn->query("SELECT s.*, u.firstname, u.lastname, h.halaqahname as halaqah_name, t.userid as teacherid, 
                             CONCAT(tu.firstname, ' ', tu.lastname) as teacher_name
                             FROM student s 
                             JOIN users u ON s.userid = u.userid
                             JOIN halaqah h ON s.halaqahid = h.halaqahid
                             JOIN teacher t ON h.halaqahid = t.halaqahid
                             JOIN users tu ON t.userid = tu.userid
                             WHERE s.userid = '$studentId'")->fetch_assoc();

// Get studentid value
$studentIdValue = $studentDetails['studentid'];

// Fetch key metrics
$completedPages = $conn->query("SELECT COUNT(*) as count FROM tasmik WHERE studentid = '$studentIdValue' AND status = 'accepted'")->fetch_assoc()['count'];
$pendingReviews = $conn->query("SELECT COUNT(*) as count FROM tasmik WHERE studentid = '$studentIdValue' AND status = 'pending'")->fetch_assoc()['count'];
$rejectedReviews = $conn->query("SELECT COUNT(*) as count FROM tasmik WHERE studentid = '$studentIdValue' AND status = 'repeated'")->fetch_assoc()['count'];

// Current progress
$currentJuzuk = $conn->query("SELECT MAX(juzuk) as juzuk FROM tasmik WHERE studentid = '$studentIdValue' AND status = 'accepted'")->fetch_assoc()['juzuk'] ?? 0;
$currentPage = $conn->query("SELECT MAX(end_page) as page FROM tasmik WHERE studentid = '$studentIdValue' AND status = 'accepted'")->fetch_assoc()['page'] ?? 0;

// Form-based target
$form = $studentDetails['form'] ?? "Form 1";
$targetJuzuks = ($form == "Form 2") ? 12 : 18;
$progressPercent = min(100, ($currentJuzuk / $targetJuzuks) * 100);

// Upcoming zoom meetings
$upcomingMeetings = $conn->query("SELECT zm.*, CONCAT(u.firstname, ' ', u.lastname) as teacher_name 
                                 FROM zoom_meetings zm 
                                 JOIN teacher t ON zm.teacherid = t.teacherid
                                 JOIN users u ON t.userid = u.userid
                                 WHERE zm.studentid = '$studentIdValue' 
                                --  AND zm.scheduled_at > NOW()
                                 AND DATE(zm.scheduled_at) >= CURDATE()
                                 ORDER BY zm.scheduled_at ASC LIMIT 3");

// Recent tasmik sessions
$recentTasmik = $conn->query("SELECT t.*, 
                             CASE 
                                WHEN t.status = 'accepted' THEN 'success'
                                WHEN t.status = 'pending' THEN 'warning'
                                ELSE 'danger' 
                             END as status_class
                             FROM tasmik t 
                             WHERE t.studentid = '$studentIdValue' 
                             ORDER BY t.tasmik_date DESC LIMIT 5");

// Recent announcements
$recentAnnouncements = $conn->query("SELECT title, message, target_audience, created_at 
                                   FROM announcement 
                                   WHERE target_audience = 'student' OR target_audience = 'all' 
                                   ORDER BY created_at DESC LIMIT 3");

// Monthly progress data for chart - collect all statuses
$currentYear = date('Y');
$monthlyAcceptedData = array_fill(0, 12, 0);
$monthlyPendingData = array_fill(0, 12, 0);
$monthlyRepeatedData = array_fill(0, 12, 0);

// Query to get counts for all statuses by month
$monthlyQuery = $conn->query("SELECT MONTH(tasmik_date) as month, status, COUNT(*) as count 
                            FROM tasmik 
                            WHERE studentid = '$studentIdValue' 
                            AND YEAR(tasmik_date) = $currentYear 
                            GROUP BY MONTH(tasmik_date), status");

if ($monthlyQuery) {
    while ($row = $monthlyQuery->fetch_assoc()) {
        $monthIndex = $row['month'] - 1;
        $status = $row['status'];

        if ($status == 'accepted') {
            $monthlyAcceptedData[$monthIndex] = $row['count'];
        } else if ($status == 'pending') {
            $monthlyPendingData[$monthIndex] = $row['count'];
        } else if ($status == 'repeated') {
            $monthlyRepeatedData[$monthIndex] = $row['count'];
        }
    }
}

// For backwards compatibility - $monthlyData will contain accepted data
$monthlyData = $monthlyAcceptedData;
?>

<!-- Required CSS -->
<style>
    .card-body.chart-container {
        height: 250px;
        position: relative;
        overflow: hidden;
        /* Prevent chart overflow */
    }

    #monthlyProgressChart {
        max-height: 100%;
        max-width: 100%;
    }

    .avatar-title {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
    }

    .progress-radial {
        position: relative;
        width: 120px;
        height: 120px;
        border-radius: 50%;
        margin: 0 auto;
        overflow: hidden;
    }

    .progress-card {
        transition: transform 0.3s;
    }

    .progress-card:hover {
        transform: translateY(-5px);
    }

    .announcement-card {
        transition: all 0.3s;
    }

    .announcement-card:hover {
        box-shadow: 0 8px 16px 0 rgba(0, 0, 0, 0.1);
    }

    .circle-progress {
        position: relative;
        margin: 0 auto;
    }

    .circle-progress-value {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-size: 24px;
        font-weight: bold;
    }

    .quick-link {
        transition: all 0.2s;
    }

    .quick-link:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    select.form-select {
        appearance: none;
        -webkit-appearance: none;
        -moz-appearance: none;
        background-image: none !important;
    }
</style>

<div class="container">
    <div class="page-inner">
        <!-- Welcome Section -->
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
            <div>
                <h3 class="fw-bold mb-2">Welcome back, <?php echo ucwords(strtolower($studentDetails['firstname'])); ?>!</h3>
                <h6 class="op-7 mb-2">
                    <i class="fas fa-home me-1"></i> Halaqah: <?php echo ucwords(strtolower($studentDetails['halaqah_name'])); ?> |
                    <i class="fas fa-chalkboard-teacher me-1"></i> Teacher: <?php echo ucwords(strtolower($studentDetails['teacher_name'])); ?>
                </h6>
            </div>
            <div class="ms-md-auto py-2 py-md-0">
                <a href="my_progress.php" class="btn btn-primary btn-round">
                    <i class="fas fa-chart-line me-2"></i>My Progress
                </a>
            </div>
        </div>

        <!-- Progress Overview -->
        <div class="row">
            <div class="col-md-6">
                <div class="card card-round progress-card overflow-hidden">
                    <div class="card-body d-flex align-items-center" style="padding: 23px;">
                        <div class="col-8">
                            <h4 class="fw-bold">My Quran Journey</h4>
                            <div class="d-flex mt-3">
                                <div class="me-5">
                                    <h3 class="fw-bold mb-1"><?php echo $currentJuzuk; ?>/30</h3>
                                    <span class="text-muted">Juzuk Completed</span>
                                </div>
                                <div>
                                    <h3 class="fw-bold mb-1"><?php echo $currentPage; ?>/604</h3>
                                    <span class="text-muted">Pages Completed</span>
                                </div>
                            </div>
                            <div class="progress mt-4" style="height: 8px;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $progressPercent; ?>%"
                                    aria-valuenow="<?php echo $progressPercent; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <div class="d-flex justify-content-between mt-2">
                                <span class="text-success"><?php echo round($progressPercent, 1); ?>% completed</span>
                                <span class="text-muted">Target: <?php echo $targetJuzuks; ?> juzuks</span>
                            </div>
                        </div>
                        <div class="col-4 text-end">
                            <div class="circle-progress" id="progressCircle"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="col-md-6">
                <div class="row">
                    <div class="col-6">
                        <div class="card card-stats card-round mb-3 progress-card">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-icon">
                                        <div class="icon-big text-center icon-primary bubble-shadow-small">
                                            <i class="fas fa-check-circle"></i>
                                        </div>
                                    </div>
                                    <div class="col col-stats ms-3">
                                        <div class="numbers">
                                            <p class="card-category">Completed Sessions</p>
                                            <h4 class="card-title"><?php echo $completedPages; ?></h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="card card-stats card-round mb-3 progress-card">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-icon">
                                        <div class="icon-big text-center icon-warning bubble-shadow-small">
                                            <i class="fas fa-hourglass-half"></i>
                                        </div>
                                    </div>
                                    <div class="col col-stats ms-3">
                                        <div class="numbers">
                                            <p class="card-category">Pending Reviews</p>
                                            <h4 class="card-title"><?php echo $pendingReviews; ?></h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="card card-stats card-round progress-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="fw-bold mb-2">Current Progress</h6>
                                        <h3 class="fw-bold text-success mb-0">Juzuk <?php echo $currentJuzuk; ?></h3>
                                        <small class="text-muted">Page <?php echo $currentPage; ?></small>
                                    </div>
                                    <a href="tasmik_form.php" class="btn btn-success btn-sm">
                                        <i class="fas fa-plus me-1"></i> Submit New
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Monthly Progress Chart & Upcoming Meetings -->
        <div class="row">
            <div class="col-md-7">
                <div class="card card-round">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="card-title">Monthly Progress <?php echo $currentYear; ?></div>
                            <div>
                                <select id="progressChartFilter" class="form-select form-select-sm" style="width: auto;">
                                    <option value="accepted" selected>Accepted</option>
                                    <option value="pending">Pending</option>
                                    <option value="repeated">Repeated</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="card-body chart-container">
                        <canvas id="monthlyProgressChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Upcoming Meetings -->
            <div class="col-md-5">
                <div class="card card-round">
                    <div class="card-header bg-primary text-white">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-video me-2"></i>
                            <h5 class="card-title mb-0">Upcoming Meetings</h5>
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <?php if ($upcomingMeetings && $upcomingMeetings->num_rows > 0): ?>
                            <div class="meeting-list">
                                <?php while ($meeting = $upcomingMeetings->fetch_assoc()):
                                    $meetingDate = new DateTime($meeting['scheduled_at']);
                                    $isToday = $meetingDate->format('Y-m-d') === date('Y-m-d');
                                    $isTomorrow = $meetingDate->format('Y-m-d') === date('Y-m-d', strtotime('+1 day'));
                                ?>
                                    <div class="meeting-item <?php echo $isToday ? 'meeting-today' : ''; ?> mb-3">
                                        <div class="meeting-card">
                                            <div class="d-flex justify-content-between align-items-start">
                                                <div class="meeting-info">
                                                    <div class="d-flex align-items-center mb-2">
                                                        <div class="avatar-sm me-3">
                                                            <div class="avatar avatar-circle bg-light-primary text-primary">
                                                                <i class="fas fa-user"></i>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <h6 class="meeting-teacher mb-1">
                                                                <?php echo ucwords(strtolower($meeting['teacher_name'])); ?>
                                                            </h6>
                                                            <small class="text-muted">Tasmik Session</small>
                                                        </div>
                                                    </div>

                                                    <div class="meeting-time">
                                                        <div class="d-flex align-items-center mb-1">
                                                            <i class="fas fa-calendar-alt text-primary me-2"></i>
                                                            <span class="fw-medium">
                                                                <?php
                                                                if ($isToday) {
                                                                    echo 'Today';
                                                                } elseif ($isTomorrow) {
                                                                    echo 'Tomorrow';
                                                                } else {
                                                                    echo $meetingDate->format('M d, Y');
                                                                }
                                                                ?>
                                                            </span>
                                                        </div>
                                                        <div class="d-flex align-items-center">
                                                            <i class="fas fa-clock text-secondary me-2"></i>
                                                            <span class="text-muted"><?php echo $meetingDate->format('g:i A'); ?></span>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="meeting-actions text-end">
                                                    <?php if ($isToday): ?>
                                                        <span class="badge bg-success mb-2">Today</span>
                                                    <?php elseif ($isTomorrow): ?>
                                                        <span class="badge bg-warning mb-2">Tomorrow</span>
                                                    <?php endif; ?>
                                                    <div>
                                                        <a href="<?php echo $meeting['meeting_link']; ?>"
                                                            class="btn btn-primary btn-sm join-btn"
                                                            target="_blank">
                                                            <i class="fas fa-video me-1"></i>
                                                            Join
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state text-center py-5">
                                <div class="mb-3">
                                    <i class="fas fa-calendar-check text-muted" style="font-size: 48px; opacity: 0.5;"></i>
                                </div>
                                <h6 class="text-muted mb-2">No Upcoming Meetings</h6>
                                <p class="text-muted small mb-0">Your scheduled meetings will appear here</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <style>
                .meeting-list {
                    height: 270px;
                    overflow-y: auto;
                    padding-right: 5px;
                }

                .meeting-item {
                    position: relative;
                }

                .meeting-card {
                    background: #f8f9fa;
                    border-radius: 12px;
                    padding: 16px;
                    border: 1px solid #e9ecef;
                    transition: all 0.3s ease;
                }

                .meeting-card:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
                    border-color: #007bff;
                }

                .meeting-today .meeting-card {
                    background: linear-gradient(135deg, #fff5f5 0%, #fff 100%);
                    border-color: #dc3545;
                    box-shadow: 0 2px 8px rgba(220, 53, 69, 0.1);
                }

                .avatar-sm {
                    width: 40px;
                    height: 40px;
                }

                .avatar {
                    width: 100%;
                    height: 100%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    border-radius: 50%;
                    font-size: 16px;
                }

                .bg-light-primary {
                    background-color: rgba(13, 110, 253, 0.1);
                }

                .meeting-teacher {
                    color: #495057;
                    font-weight: 600;
                    margin: 0;
                }

                .meeting-time {
                    margin-left: 52px;
                }

                .meeting-actions {
                    min-width: 80px;
                }

                .join-btn {
                    border-radius: 20px;
                    padding: 6px 16px;
                    font-weight: 500;
                    transition: all 0.3s ease;
                }

                .join-btn:hover {
                    transform: scale(1.05);
                    box-shadow: 0 2px 8px rgba(13, 110, 253, 0.3);
                }

                .empty-state {
                    background: linear-gradient(135deg, #f8f9fa 0%, #fff 100%);
                    border-radius: 12px;
                    margin: 10px 0;
                }

                .badge {
                    font-size: 10px;
                    padding: 4px 8px;
                    border-radius: 6px;
                    font-weight: 500;
                }

                /* Custom scrollbar for meeting list */
                .meeting-list::-webkit-scrollbar {
                    width: 6px;
                }

                .meeting-list::-webkit-scrollbar-track {
                    background: #f1f1f1;
                    border-radius: 3px;
                }

                .meeting-list::-webkit-scrollbar-thumb {
                    background: #c1c1c1;
                    border-radius: 3px;
                }

                .meeting-list::-webkit-scrollbar-thumb:hover {
                    background: #a8a8a8;
                }

                /* Responsive adjustments */
                @media (max-width: 768px) {
                    .meeting-card {
                        padding: 12px;
                    }

                    .meeting-time {
                        margin-left: 45px;
                    }

                    .avatar-sm {
                        width: 35px;
                        height: 35px;
                    }
                }
            </style>

            <!-- Recent Activity and Quick Links -->
            <div class="row mt-4">
                <!-- Recent Tasmik Activity -->
                <div class="col-md-6">
                    <div class="card card-round shadow-sm">
                        <div class="card-header bg-gradient-primary text-white">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-history me-2"></i>
                                <h5 class="card-title mb-0">Recent Activity</h5>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <?php if ($recentTasmik && $recentTasmik->num_rows > 0): ?>
                                <div class="activity-list">
                                    <?php while ($activity = $recentTasmik->fetch_assoc()):
                                        $tasmikDate = new DateTime($activity['tasmik_date']);
                                        $isRecent = $tasmikDate->diff(new DateTime())->days <= 2;
                                    ?>
                                        <div class="activity-item <?php echo $isRecent ? 'recent-item' : ''; ?>">
                                            <div class="activity-content">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div class="activity-details">
                                                        <div class="activity-date">
                                                            <i class="fas fa-calendar-alt text-muted me-1"></i>
                                                            <span class="fw-medium"><?php echo $tasmikDate->format('d M Y'); ?></span>
                                                        </div>
                                                        <div class="activity-info mt-1">
                                                            <span class="juzuk-badge">Juzuk <?php echo $activity['juzuk']; ?></span>
                                                            <span class="text-muted ms-2">
                                                                <i class="fas fa-book-open me-1"></i>
                                                                Pages <?php echo $activity['start_page']; ?>-<?php echo $activity['end_page']; ?>
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <div class="activity-status">
                                                        <span class="status-badge status-<?php echo $activity['status']; ?>">
                                                            <i class="fas fa-<?php echo $activity['status'] === 'accepted' ? 'check-circle' : ($activity['status'] === 'pending' ? 'clock' : 'redo'); ?> me-1"></i>
                                                            <?php echo ucfirst($activity['status']); ?>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                                <div class="card-footer bg-light text-center">
                                    <a href="tasmik_progress.php" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye me-1"></i> View All Activity
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="empty-state py-5">
                                    <div class="text-center">
                                        <i class="fas fa-chart-line text-muted mb-3" style="font-size: 48px; opacity: 0.3;"></i>
                                        <h6 class="text-muted">No Recent Activity</h6>
                                        <p class="text-muted small mb-3">Start submitting your Tasmik to see your progress here</p>
                                        <a href="submit_tasmik.php" class="btn btn-primary btn-sm">
                                            <i class="fas fa-plus me-1"></i> Submit Tasmik
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Quick Links & Announcements -->
                <div class="col-md-6">
                    <!-- Quick Links -->
                    <div class="card card-round shadow-sm mb-4">
                        <div class="card-header bg-gradient-info text-white">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-rocket me-2"></i>
                                <h5 class="card-title mb-0">Quick Links</h5>
                            </div>
                        </div>
                        <div class="card-body p-3">
                            <div class="row g-3">
                                <div class="col-6">
                                    <a href="tasmik_form.php" class="quick-link-card">
                                        <div class="quick-link-content">
                                            <div class="quick-link-icon bg-primary">
                                                <i class="fas fa-tasks"></i>
                                            </div>
                                            <h6 class="quick-link-title">Submit Tasmik</h6>
                                            <p class="quick-link-desc">Record your daily recitation</p>
                                        </div>
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="tasmik_progress.php" class="quick-link-card">
                                        <div class="quick-link-content">
                                            <div class="quick-link-icon bg-success">
                                                <i class="fas fa-chart-line"></i>
                                            </div>
                                            <h6 class="quick-link-title">My Progress</h6>
                                            <p class="quick-link-desc">Track your achievements</p>
                                        </div>
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="../vle-portal/vle_student.php" class="quick-link-card">
                                        <div class="quick-link-content">
                                            <div class="quick-link-icon bg-warning">
                                                <i class="fas fa-graduation-cap"></i>
                                            </div>
                                            <h6 class="quick-link-title">VLE</h6>
                                            <p class="quick-link-desc">Virtual Learning Environment</p>
                                        </div>
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="live_conference.php" class="quick-link-card">
                                        <div class="quick-link-content">
                                            <div class="quick-link-icon bg-danger">
                                                <i class="fas fa-video"></i>
                                            </div>
                                            <h6 class="quick-link-title">Live Conference</h6>
                                            <p class="quick-link-desc">Join online sessions</p>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Announcements -->
                    <div class="card card-round shadow-sm">
                        <div class="card-header bg-gradient-secondary text-white">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center">
                                    <i class="fas fa-bullhorn me-2"></i>
                                    <h5 class="card-title mb-0">Announcements</h5>
                                </div>
                                <span class="badge bg-light text-dark">Latest</span>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <?php if ($recentAnnouncements && $recentAnnouncements->num_rows > 0): ?>
                                <div class="announcements-list">
                                    <?php while ($announcement = $recentAnnouncements->fetch_assoc()):
                                        $announcementDate = new DateTime($announcement['created_at']);
                                        $isNew = $announcementDate->diff(new DateTime())->days <= 1;
                                    ?>
                                        <div class="announcement-item">
                                            <div class="announcement-content">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <h6 class="announcement-title">
                                                        <?php if ($isNew): ?>
                                                            <span class="new-badge">NEW</span>
                                                        <?php endif; ?>
                                                        <?php echo ucwords(htmlspecialchars($announcement['title'])); ?>
                                                    </h6>
                                                    <small class="announcement-date">
                                                        <i class="fas fa-clock me-1"></i>
                                                        <?php echo $announcementDate->format('d M'); ?>
                                                    </small>
                                                </div>
                                                <p class="announcement-text">
                                                    <?php echo htmlspecialchars($announcement['message']); ?>
                                                </p>
                                            </div>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                                <div class="card-footer bg-light text-center">
                                    <a href="../announcement/announcement.php" class="btn btn-sm btn-outline-secondary">
                                        <i class="fas fa-list me-1"></i> View All Announcements
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="empty-state py-4">
                                    <div class="text-center">
                                        <i class="fas fa-bullhorn text-muted mb-3" style="font-size: 42px; opacity: 0.3;"></i>
                                        <h6 class="text-muted">No Announcements</h6>
                                        <p class="text-muted small mb-0">Updates will appear here when available</p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <style>
                /* Gradient backgrounds */
                .bg-gradient-primary {
                    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
                }

                .bg-gradient-info {
                    background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
                }

                .bg-gradient-secondary {
                    background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
                }

                /* Recent Activity Styles */
                .activity-list {
                    max-height: 350px;
                    overflow-y: auto;
                }

                .activity-item {
                    border-bottom: 1px solid #f1f1f1;
                    transition: all 0.3s ease;
                }

                .activity-item:hover {
                    background-color: #f8f9fa;
                }

                .activity-item:last-child {
                    border-bottom: none;
                }

                .recent-item {
                    background: linear-gradient(90deg, rgba(13, 110, 253, 0.05) 0%, transparent 100%);
                    border-left: 3px solid #007bff;
                }

                .activity-content {
                    padding: 16px 20px;
                }

                .activity-date {
                    font-size: 13px;
                    color: #6c757d;
                    margin-bottom: 4px;
                }

                .juzuk-badge {
                    background: #e7f1ff;
                    color: #0d6efd;
                    padding: 2px 8px;
                    border-radius: 12px;
                    font-size: 12px;
                    font-weight: 500;
                }

                .status-badge {
                    padding: 4px 10px;
                    border-radius: 15px;
                    font-size: 11px;
                    font-weight: 500;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                }

                .status-accepted {
                    background: #d1e7dd;
                    color: #0f5132;
                }

                .status-pending {
                    background: #fff3cd;
                    color: #664d03;
                }

                .status-repeated {
                    background: #f8d7da;
                    color: #721c24;
                }

                /* Quick Links Styles */
                .quick-link-card {
                    display: block;
                    text-decoration: none;
                    color: inherit;
                    height: 100%;
                    transition: all 0.3s ease;
                }

                .quick-link-content {
                    background: white;
                    border: 2px solid #e9ecef;
                    border-radius: 12px;
                    padding: 20px 16px;
                    text-align: center;
                    height: 100%;
                    display: flex;
                    flex-direction: column;
                    justify-content: center;
                    transition: all 0.3s ease;
                    position: relative;
                    overflow: hidden;
                }

                .quick-link-card:hover .quick-link-content {
                    transform: translateY(-5px);
                    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
                    border-color: #007bff;
                }

                .quick-link-icon {
                    width: 48px;
                    height: 48px;
                    border-radius: 12px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    margin: 0 auto 12px;
                    transition: all 0.3s ease;
                }

                .quick-link-card:hover .quick-link-icon {
                    transform: scale(1.1);
                }

                .quick-link-icon i {
                    font-size: 20px;
                    color: white;
                }

                .quick-link-title {
                    font-size: 14px;
                    font-weight: 600;
                    margin-bottom: 4px;
                    color: #495057;
                }

                .quick-link-desc {
                    font-size: 11px;
                    color: #6c757d;
                    margin: 0;
                    line-height: 1.4;
                }

                /* Announcements Styles */
                .announcements-list {
                    max-height: 300px;
                    overflow-y: auto;
                }

                .announcement-item {
                    padding: 16px 20px;
                    border-bottom: 1px solid #f1f1f1;
                    transition: all 0.3s ease;
                }

                .announcement-item:hover {
                    background-color: #f8f9fa;
                    border-left: 3px solid #6c757d;
                    padding-left: 17px;
                }

                .announcement-item:last-child {
                    border-bottom: none;
                }

                .new-badge {
                    background: #dc3545;
                    color: white;
                    font-size: 9px;
                    padding: 2px 6px;
                    border-radius: 8px;
                    margin-right: 8px;
                    font-weight: 600;
                    letter-spacing: 0.5px;
                }

                .announcement-title {
                    color: #495057;
                    font-weight: 600;
                    font-size: 14px;
                    margin: 0;
                    line-height: 1.4;
                }

                .announcement-date {
                    color: #6c757d;
                    font-size: 11px;
                    white-space: nowrap;
                }

                .announcement-text {
                    color: #6c757d;
                    font-size: 13px;
                    line-height: 1.5;
                    margin: 0;
                    display: -webkit-box;
                    line-clamp: 2;
                    -webkit-box-orient: vertical;
                    overflow: hidden;
                }

                /* Empty states */
                .empty-state {
                    background: linear-gradient(135deg, #f8f9fa 0%, #fff 100%);
                    border-radius: 12px;
                    margin: 10px;
                }

                /* Card enhancements */
                .card-round {
                    border-radius: 15px;
                    border: none;
                }

                .shadow-sm {
                    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08) !important;
                }

                /* Custom scrollbars */
                .activity-list::-webkit-scrollbar,
                .announcements-list::-webkit-scrollbar {
                    width: 6px;
                }

                .activity-list::-webkit-scrollbar-track,
                .announcements-list::-webkit-scrollbar-track {
                    background: #f1f1f1;
                    border-radius: 3px;
                }

                .activity-list::-webkit-scrollbar-thumb,
                .announcements-list::-webkit-scrollbar-thumb {
                    background: #c1c1c1;
                    border-radius: 3px;
                }

                .activity-list::-webkit-scrollbar-thumb:hover,
                .announcements-list::-webkit-scrollbar-thumb:hover {
                    background: #a8a8a8;
                }

                /* Responsive adjustments */
                @media (max-width: 768px) {
                    .quick-link-content {
                        padding: 16px 12px;
                    }

                    .quick-link-icon {
                        width: 40px;
                        height: 40px;
                    }

                    .quick-link-icon i {
                        font-size: 18px;
                    }

                    .activity-content,
                    .announcement-item {
                        padding: 12px 16px;
                    }
                }

                /* Animation for recent items */
                @keyframes slideIn {
                    from {
                        opacity: 0;
                        transform: translateX(-20px);
                    }

                    to {
                        opacity: 1;
                        transform: translateX(0);
                    }
                }

                .recent-item {
                    animation: slideIn 0.5s ease-out;
                }
            </style>
        </div>
    </div>

    <!-- Required JavaScript for Charts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/progressbar.js@1.1.0/dist/progressbar.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Get current year for labels
            const currentYear = <?php echo $currentYear; ?>;

            // Month labels without year
            const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const monthLabels = monthNames;
            const fullMonthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

            // Data for progress chart status filtering
            const acceptedProgressData = [<?php echo implode(',', $monthlyAcceptedData); ?>];
            const pendingProgressData = [<?php echo implode(',', $monthlyPendingData); ?>];
            const repeatedProgressData = [<?php echo implode(',', $monthlyRepeatedData); ?>];

            // Monthly Progress Chart with filtering
            const ctx = document.getElementById('monthlyProgressChart').getContext('2d');
            let monthlyProgressChart;

            function initProgressChart(filter = 'accepted') {
                // Define dataset based on filter
                let backgroundColor = 'rgba(78, 115, 223, 0.1)';
                let borderColor = 'rgba(78, 115, 223, 1)';
                let label = 'Accepted Sessions';
                let data = acceptedProgressData;

                if (filter === 'pending') {
                    backgroundColor = 'rgba(241, 196, 15, 0.1)';
                    borderColor = 'rgba(241, 196, 15, 1)';
                    label = 'Pending Sessions';
                    data = pendingProgressData;
                } else if (filter === 'repeated') {
                    backgroundColor = 'rgba(231, 76, 60, 0.1)';
                    borderColor = 'rgba(231, 76, 60, 1)';
                    label = 'Repeated Sessions';
                    data = repeatedProgressData;
                }

                // If chart exists, destroy it
                if (monthlyProgressChart) {
                    monthlyProgressChart.destroy();
                }

                // Create new chart
                monthlyProgressChart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: monthLabels,
                        datasets: [{
                            label: label,
                            data: data,
                            backgroundColor: backgroundColor,
                            borderColor: borderColor,
                            borderWidth: 2,
                            tension: 0.4,
                            fill: true,
                            pointBackgroundColor: borderColor,
                            pointRadius: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: true,
                        aspectRatio: 2.5,
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: {
                                    drawBorder: false,
                                    color: 'rgba(0, 0, 0, 0.1)'
                                },
                                title: {
                                    display: true,
                                    text: 'Number of Sessions'
                                }
                            },
                            x: {
                                grid: {
                                    display: false
                                },
                                title: {
                                    display: false
                                },
                                ticks: {
                                    maxRotation: 45,
                                    minRotation: 45
                                }
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    title: function(tooltipItems) {
                                        const index = tooltipItems[0].dataIndex;
                                        return `${fullMonthNames[index]} ${currentYear}`;
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // Initialize the progress chart with 'accepted' as default
            initProgressChart('accepted');

            // Handle dropdown change for progress chart
            document.getElementById('progressChartFilter').addEventListener('change', function() {
                initProgressChart(this.value);
            });

            // Progress Circle
            const progressPercent = <?php echo $progressPercent; ?>;
            const progressCircle = new ProgressBar.Circle('#progressCircle', {
                color: '#2ecc71',
                strokeWidth: 10,
                trailWidth: 10,
                trailColor: '#f4f4f4',
                easing: 'easeInOut',
                duration: 1400,
                text: {
                    autoStyleContainer: false
                },
                from: {
                    color: '#2ecc71',
                    width: 10
                },
                to: {
                    color: '#2ecc71',
                    width: 10
                },
                step: function(state, circle) {
                    circle.path.setAttribute('stroke', state.color);
                    circle.path.setAttribute('stroke-width', state.width);

                    const value = Math.round(circle.value() * 100);
                    circle.setText(`${value}%`);
                }
            });

            progressCircle.text.style.fontSize = '1.5rem';
            progressCircle.text.style.fontWeight = 'bold';
            progressCircle.text.style.color = '#2ecc71';

            progressCircle.animate(progressPercent / 100);
        });
    </script>

    <?php include '../include/footer.php'; ?>