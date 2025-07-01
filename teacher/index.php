<?php
$pageTitle = "Dashboard";
$breadcrumb = "Pages / <a href='../teacher/index.php' class='no-link-style'>Dashboard</a>";
include '../include/header.php';

// Fetch key metrics for the teacher
$teacherId = $_SESSION['userid']; // Assuming the teacher's user ID is stored in the session
$halaqahId = $conn->query("SELECT halaqahid FROM teacher WHERE userid = '$teacherId'")->fetch_assoc()['halaqahid'];

// Fetch teacher details for welcome message
$teacherDetails = $conn->query("SELECT u.firstname, u.lastname, h.halaqahname as halaqah_name 
                              FROM users u 
                              JOIN teacher t ON u.userid = t.userid
                              JOIN halaqah h ON t.halaqahid = h.halaqahid
                              WHERE u.userid = '$teacherId'")->fetch_assoc();

$totalStudents = $conn->query("SELECT COUNT(*) AS count FROM student WHERE halaqahid = '$halaqahId'")->fetch_assoc()['count'];
$totalClasses = $conn->query("SELECT COUNT(DISTINCT class) AS count FROM student WHERE halaqahid = '$halaqahId'")->fetch_assoc()['count'];
$totalAnnouncements = $conn->query("SELECT COUNT(*) AS count FROM announcement WHERE target_audience = 'teacher' OR target_audience = 'all'")->fetch_assoc()['count'];
$form = $conn->query("SELECT DISTINCT form FROM student WHERE halaqahid = '$halaqahId'")->fetch_assoc()['form'];

// Get pending tasmik sessions count
$pendingTasmik = $conn->query("SELECT COUNT(*) AS count FROM tasmik t 
                               JOIN student s ON t.studentid = s.studentid 
                               WHERE s.halaqahid = '$halaqahId' AND t.status = 'pending'")->fetch_assoc()['count'];

// Get total completed juzuks for all students
$completedJuzuks = $conn->query("SELECT SUM(juzuk) AS total FROM (
                                 SELECT studentid, MAX(juzuk) as juzuk FROM tasmik 
                                 WHERE status = 'accepted' 
                                 GROUP BY studentid) AS max_juzuks 
                                 JOIN student s ON max_juzuks.studentid = s.studentid 
                                 WHERE s.halaqahid = '$halaqahId'")->fetch_assoc()['total'] ?? 0;

// Get this month's progress (count of accepted tasmik sessions)
$currentMonth = date('m');
$currentYear = date('Y');
$monthlyProgress = $conn->query("SELECT COUNT(*) AS count FROM tasmik t 
                                JOIN student s ON t.studentid = s.studentid 
                                WHERE s.halaqahid = '$halaqahId' 
                                AND t.status = 'accepted' 
                                AND MONTH(t.tasmik_date) = $currentMonth 
                                AND YEAR(t.tasmik_date) = $currentYear")->fetch_assoc()['count'];

// Get upcoming zoom meetings
$upcomingMeetings = $conn->query("SELECT zm.*, u.firstname, u.lastname 
                                 FROM zoom_meetings zm 
                                 JOIN student s ON zm.studentid = s.studentid
                                 JOIN users u ON s.userid = u.userid
                                 WHERE s.halaqahid = '$halaqahId' 
                                 AND zm.scheduled_at > CURDATE()
                                 ORDER BY zm.scheduled_at ASC LIMIT 5");

// Fetch recent announcements for the teacher
$recentAnnouncements = $conn->query("SELECT title, message, target_audience, created_at FROM announcement WHERE target_audience = 'teacher' OR target_audience = 'all' ORDER BY created_at DESC LIMIT 5");

// Get monthly tasmik counts by status for the current year
$currentYear = date('Y');

// Initialize arrays for each status type
$monthlyAllData = array_fill(0, 12, 0);
$monthlyAcceptedData = array_fill(0, 12, 0);
$monthlyPendingData = array_fill(0, 12, 0);
$monthlyRepeatedData = array_fill(0, 12, 0);

// Query for all statuses
$monthlyAllQuery = $conn->query("SELECT MONTH(tasmik_date) as month, COUNT(*) as count 
                              FROM tasmik t JOIN student s ON t.studentid = s.studentid 
                              WHERE s.halaqahid = '$halaqahId' AND YEAR(tasmik_date) = $currentYear 
                              GROUP BY MONTH(tasmik_date)");

if ($monthlyAllQuery) {
    while ($row = $monthlyAllQuery->fetch_assoc()) {
        $monthlyAllData[$row['month'] - 1] = $row['count'];
    }
}

// Query for accepted status
$monthlyAcceptedQuery = $conn->query("SELECT MONTH(tasmik_date) as month, COUNT(*) as count 
                                    FROM tasmik t JOIN student s ON t.studentid = s.studentid 
                                    WHERE s.halaqahid = '$halaqahId' AND YEAR(tasmik_date) = $currentYear 
                                    AND t.status = 'accepted' GROUP BY MONTH(tasmik_date)");

if ($monthlyAcceptedQuery) {
    while ($row = $monthlyAcceptedQuery->fetch_assoc()) {
        $monthlyAcceptedData[$row['month'] - 1] = $row['count'];
    }
}

// Query for pending status
$monthlyPendingQuery = $conn->query("SELECT MONTH(tasmik_date) as month, COUNT(*) as count 
                                   FROM tasmik t JOIN student s ON t.studentid = s.studentid 
                                   WHERE s.halaqahid = '$halaqahId' AND YEAR(tasmik_date) = $currentYear 
                                   AND t.status = 'pending' GROUP BY MONTH(tasmik_date)");

if ($monthlyPendingQuery) {
    while ($row = $monthlyPendingQuery->fetch_assoc()) {
        $monthlyPendingData[$row['month'] - 1] = $row['count'];
    }
}

// Query for repeated status
$monthlyRepeatedQuery = $conn->query("SELECT MONTH(tasmik_date) as month, COUNT(*) as count 
                                    FROM tasmik t JOIN student s ON t.studentid = s.studentid 
                                    WHERE s.halaqahid = '$halaqahId' AND YEAR(tasmik_date) = $currentYear 
                                    AND t.status = 'repeated' GROUP BY MONTH(tasmik_date)");

if ($monthlyRepeatedQuery) {
    while ($row = $monthlyRepeatedQuery->fetch_assoc()) {
        $monthlyRepeatedData[$row['month'] - 1] = $row['count'];
    }
}

// Also prepare yearly data by status
$yearlyAllData = array();
$yearlyAcceptedData = array();
$yearlyPendingData = array();
$yearlyRepeatedData = array();

for ($i = 0; $i < 5; $i++) {
    $year = $currentYear - $i;

    // All statuses
    $count = $conn->query("SELECT COUNT(*) as count FROM tasmik t 
                          JOIN student s ON t.studentid = s.studentid 
                          WHERE s.halaqahid = '$halaqahId' 
                          AND YEAR(tasmik_date) = $year")->fetch_assoc()['count'];
    $yearlyAllData[$i] = $count;

    // Accepted status
    $count = $conn->query("SELECT COUNT(*) as count FROM tasmik t 
                          JOIN student s ON t.studentid = s.studentid 
                          WHERE s.halaqahid = '$halaqahId' 
                          AND YEAR(tasmik_date) = $year 
                          AND t.status = 'accepted'")->fetch_assoc()['count'];
    $yearlyAcceptedData[$i] = $count;

    // Pending status
    $count = $conn->query("SELECT COUNT(*) as count FROM tasmik t 
                          JOIN student s ON t.studentid = s.studentid 
                          WHERE s.halaqahid = '$halaqahId' 
                          AND YEAR(tasmik_date) = $year 
                          AND t.status = 'pending'")->fetch_assoc()['count'];
    $yearlyPendingData[$i] = $count;

    // Repeated status
    $count = $conn->query("SELECT COUNT(*) as count FROM tasmik t 
                          JOIN student s ON t.studentid = s.studentid 
                          WHERE s.halaqahid = '$halaqahId' 
                          AND YEAR(tasmik_date) = $year 
                          AND t.status = 'repeated'")->fetch_assoc()['count'];
    $yearlyRepeatedData[$i] = $count;
}

// Reverse the arrays to show oldest to newest
$yearlyAllData = array_reverse($yearlyAllData);
$yearlyAcceptedData = array_reverse($yearlyAcceptedData);
$yearlyPendingData = array_reverse($yearlyPendingData);
$yearlyRepeatedData = array_reverse($yearlyRepeatedData);
?>

<!-- Required CSS for dashboard components -->
<style>
    .card-body.chart-container {
        height: 400px;
        position: relative;
        overflow: hidden;
        /* Prevent chart overflow */
    }

    .avatar-title {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
    }

    .card-stats .card-body {
        min-height: 130px;
        /* Ensure all cards have the same minimum height */
    }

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

    .bg-gradient-success {
        background: linear-gradient(135deg, #28a745 0%, #218838 100%);
    }

    .bg-gradient-warning {
        background: linear-gradient(135deg, #ffc107 0%, #d39e00 100%);
    }

    /* Card enhancements */
    .card-round {
        border-radius: 15px;
        border: none;
    }

    .shadow-sm {
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08) !important;
    }

    /* Progress card styles */
    .progress-card {
        transition: transform 0.3s;
    }

    .progress-card:hover {
        transform: translateY(-5px);
    }

    /* Quick link styles */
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

    /* Meeting styles */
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

    /* Animation for new items */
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

    /* Badge styling */
    .badge.rounded-pill {
        padding: 0.35em 0.65em;
        font-size: 0.75em;
    }

    /* Empty state styling */
    .empty-state {
        background: linear-gradient(135deg, #f8f9fa 0%, #fff 100%);
        border-radius: 12px;
        margin: 10px;
    }

    /* MOBILE RESPONSIVE STYLES */
    @media (max-width: 991.98px) {
        .container {
            max-width: 100%;
            padding-left: 15px;
            padding-right: 15px;
        }
        
        .card-stats .card-body {
            min-height: 120px;
        }
        
        .card-body.chart-container {
            height: 350px;
        }
    }
    
    @media (max-width: 767.98px) {
        /* Welcome section */
        .welcome-section {
            text-align: center;
        }
        
        .welcome-section .ms-md-auto {
            margin-top: 15px;
        }
        
        /* Card adjustments */
        .card-stats .card-body {
            min-height: auto;
            padding: 15px;
        }
        
        .card-body.chart-container {
            height: 300px;
        }
        
        /* Meeting cards */
        .meeting-card {
            padding: 12px;
            margin-bottom: 10px;
        }
        
        .meeting-actions {
            margin-top: 10px;
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
        }
        
        .meeting-actions .btn {
            margin-top: 5px;
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }
        
        /* Card height resets for mobile */
        .card-round.shadow-sm {
            height: auto !important;
            margin-bottom: 20px;
        }
        
        /* Quick links */
        .quick-link-content {
            padding: 15px 10px;
        }
        
        .quick-link-icon {
            width: 40px;
            height: 40px;
        }
        
        .quick-link-icon i {
            font-size: 16px;
        }
        
        .quick-link-title {
            font-size: 12px;
        }
        
        .quick-link-desc {
            font-size: 10px;
        }
    }
    
    @media (max-width: 575.98px) {
        /* Header and welcome section */
        h3.fw-bold {
            font-size: 1.5rem;
        }
        
        h6.op-7 {
            font-size: 0.8rem;
        }
        
        /* Student table */
        .student-table th, .student-table td {
            padding: 8px 5px;
            font-size: 0.7rem;
        }
        
        .student-avatar {
            width: 30px;
            height: 30px;
            font-size: 14px;
            margin-right: 5px;
        }
        
        .student-name {
            max-width: 80px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        /* Meeting and announcement lists */
        .meeting-list, .announcements-list {
            max-height: 250px;
        }
        
        /* Avatar and icon sizing */
        .avatar-sm {
            width: 32px;
            height: 32px;
        }
        
        .avatar {
            font-size: 14px;
        }
    }
</style>

<div class="container-fluid px-2 px-md-3" style="margin-top: 80px;">
    <div class="page-inner">
        <!-- Welcome Section -->
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4 welcome-section">
            <div>
                <h3 class="fw-bold mb-2">Welcome back, <?php echo ucwords(strtolower($teacherDetails['firstname'])); ?>!</h3>
                <h6 class="op-7 mb-2">
                    <i class="fas fa-home me-1"></i> Halaqah: <?php echo ucwords(strtolower($teacherDetails['halaqah_name'])); ?> |
                    <i class="fas fa-graduation-cap me-1"></i> Form: <?php echo $form; ?>
                </h6>
            </div>
            <div class="ms-md-auto py-2 py-md-0">
                <a href="../announcement/announcement.php" class="btn btn-label-info btn-round me-2 mb-2 mb-md-0">
                    <i class="fas fa-bullhorn me-2"></i>Announcements
                </a>
                <a href="student_progress.php" class="btn btn-primary btn-round">
                    <i class="fas fa-chart-line me-2"></i>View Progress
                </a>
            </div>
        </div>

        <!-- Enhanced Summary Cards -->
        <div class="row">
            <div class="col-sm-6 col-md-3">
                <div class="card card-stats card-round shadow-sm progress-card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-primary bubble-shadow-small">
                                    <i class="fas fa-user-graduate"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Total Students</p>
                                    <h4 class="card-title"><?php echo $totalStudents; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="card card-stats card-round shadow-sm progress-card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-warning bubble-shadow-small">
                                    <i class="fas fa-clock"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Pending Reviews</p>
                                    <h4 class="card-title"><?php echo $pendingTasmik; ?></h4>
                                </div>
                            </div>
                        </div>
                        <div class="mt-2">
                            <a href="student_progress.php" class="btn btn-sm btn-warning w-100" style="margin-bottom: -3px;">Review Now</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="card card-stats card-round shadow-sm progress-card" style="height: 132px;">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-success bubble-shadow-small">
                                    <i class="fas fa-book-open"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Completed Juzuks</p>
                                    <h4 class="card-title"><?php echo $completedJuzuks; ?></h4>
                                </div>
                            </div>
                        </div>
                        <div class="progress mt-2" style="height: 5px;">
                            <?php
                            // Calculate target based on form (Form 2 = 12 juzuks per student)
                            $targetJuzuks = $form == "Form 2" ? 12 * $totalStudents : 18 * $totalStudents;
                            $progressPercent = min(100, ($completedJuzuks / max(1, $targetJuzuks)) * 100);
                            ?>
                            <div class="progress-bar bg-success" role="progressbar" style="width: <?php echo $progressPercent; ?>%"
                                aria-valuenow="<?php echo $progressPercent; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <small class="text-muted"><?php echo round($progressPercent, 1); ?>% of target</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="card card-stats card-round shadow-sm progress-card" style="height: 132px;">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-info bubble-shadow-small">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Monthly Progress</p>
                                    <h4 class="card-title"><?php echo $monthlyProgress; ?> sessions</h4>
                                </div>
                            </div>
                        </div>
                        <?php
                        // Calculate monthly trend (simplified)
                        $lastMonth = date('m', strtotime('-1 month'));
                        $lastMonthYear = date('Y', strtotime('-1 month'));
                        $lastMonthProgress = $conn->query("SELECT COUNT(*) AS count FROM tasmik t 
                                                        JOIN student s ON t.studentid = s.studentid 
                                                        WHERE s.halaqahid = '$halaqahId' AND t.status = 'accepted' 
                                                        AND MONTH(t.tasmik_date) = $lastMonth 
                                                        AND YEAR(t.tasmik_date) = $lastMonthYear")->fetch_assoc()['count'];
                        $trend = $lastMonthProgress > 0 ? (($monthlyProgress - $lastMonthProgress) / $lastMonthProgress) * 100 : 100;
                        $trendIcon = $trend >= 0 ? 'fa-arrow-up text-success' : 'fa-arrow-down text-danger';
                        ?>
                        <div class="d-flex justify-content mt-3">
                            <small class="text-<?php echo $trend >= 0 ? 'success' : 'danger'; ?>">
                                <i class="fas <?php echo $trendIcon; ?>"></i>
                                <?php echo abs(round($trend)); ?>% vs last month
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Monthly Progress Chart -->
        <div class="row">
            <div class="col-md-8">
                <div class="card card-round shadow-sm">
                    <div class="card-header bg-gradient-primary text-white">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-chart-line me-2"></i>
                                <h5 class="card-title mb-0">Monthly Progress Overview</h5>
                            </div>
                            <div class="card-tools d-flex align-items-center">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-outline-light dropdown-toggle" type="button" id="viewToggleDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fas fa-calendar me-1"></i>Monthly
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="viewToggleDropdown">
                                        <li><button class="dropdown-item active" id="view-monthly">Monthly</button></li>
                                        <li><button class="dropdown-item" id="view-yearly">Yearly</button></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body chart-container">
                        <canvas id="progressChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Student Performance -->
            <div class="col-md-4">
                <div class="card card-round shadow-sm">
                    <div class="card-header bg-gradient-info text-white">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-trophy me-2"></i>
                            <h5 class="card-title mb-0">Top Performing Students</h5>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <style>
                            .student-table {
                                width: 100%;
                                border-collapse: separate;
                                border-spacing: 0;
                            }

                            .student-table th {
                                padding: 12px 15px;
                                font-size: 0.85rem;
                                font-weight: 600;
                                text-transform: uppercase;
                                color: #495057;
                                background-color: #f8f9fa;
                                border-bottom: 1px solid #dee2e6;
                            }

                            .student-table td {
                                padding: 15px;
                                vertical-align: middle;
                                border-bottom: 1px solid #f1f1f1;
                            }

                            .student-avatar {
                                width: 40px;
                                height: 40px;
                                border-radius: 50%;
                                background-color: #0d6efd;
                                color: white;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                font-size: 18px;
                                font-weight: 600;
                                margin-right: 12px;
                            }

                            .student-name {
                                font-weight: 500;
                            }

                            .juzuk-value {
                                font-weight: 600;
                                text-align: center;
                            }

                            .kpi-value {
                                font-weight: 600;
                                text-align: right;
                            }
                            
                            @media (max-width: 575.98px) {
                                .student-table th, .student-table td {
                                    padding: 8px 5px;
                                    font-size: 0.7rem;
                                }
                                
                                .student-avatar {
                                    width: 30px;
                                    height: 30px;
                                    font-size: 14px;
                                    margin-right: 5px;
                                }
                                
                                .student-name {
                                    max-width: 80px;
                                    white-space: nowrap;
                                    overflow: hidden;
                                    text-overflow: ellipsis;
                                }
                            }
                        </style>
                        <table class="student-table">
                            <thead>
                                <tr>
                                    <th style="width: 55%">STUDENT</th>
                                    <th style="width: 20%; text-align: center">JUZUK</th>
                                    <th style="width: 25%; text-align: right">KPI %</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // Get top 5 students by completed juzuks
                                $topStudents = $conn->query("
                        SELECT s.studentid, u.firstname, u.lastname, MAX(t.juzuk) as max_juzuk,
                               (MAX(t.juzuk) / " . ($form == "Form 2" ? 12 : 18) . " * 100) as kpi_percent
                        FROM student s
                        JOIN users u ON s.userid = u.userid
                        JOIN tasmik t ON s.studentid = t.studentid
                        WHERE s.halaqahid = '$halaqahId' AND t.status = 'accepted'
                        GROUP BY s.studentid, u.firstname, u.lastname
                        ORDER BY max_juzuk DESC
                        LIMIT 5
                    ");

                                if ($topStudents && $topStudents->num_rows > 0):
                                    while ($student = $topStudents->fetch_assoc()):
                                        $kpiClass = '';
                                        if ($student['kpi_percent'] >= 75) $kpiClass = 'text-success';
                                        elseif ($student['kpi_percent'] >= 50) $kpiClass = 'text-info';
                                        elseif ($student['kpi_percent'] >= 25) $kpiClass = 'text-warning';
                                        else $kpiClass = 'text-danger';
                                ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="student-avatar">
                                                        <?php echo strtoupper($student['firstname'][0]); ?>
                                                    </div>
                                                    <div class="student-name">
                                                        <?php echo $student['firstname'] . ' ' . $student['lastname']; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="juzuk-value"><?php echo $student['max_juzuk']; ?></td>
                                            <td class="kpi-value">
                                                <span class="<?php echo $kpiClass; ?>">
                                                    <?php echo round($student['kpi_percent']); ?>%
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endwhile;
                                else: ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-4">
                                            <p class="mb-0">No student progress data available</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <!-- Upcoming Meetings -->
            <div class="col-md-6">
                <div class="card card-round shadow-sm" style="height: 390px;">
                    <div class="card-header bg-gradient-primary text-white">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-video me-2"></i>
                            <h5 class="card-title mb-0">Upcoming Online Meetings</h5>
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
                                            <div class="d-flex flex-column flex-md-row justify-content-between">
                                                <div class="meeting-info mb-2 mb-md-0">
                                                    <div class="d-flex align-items-center mb-2">
                                                        <div class="avatar-sm me-3">
                                                            <div class="avatar rounded-circle bg-light-primary">
                                                                <span class="avatar-title">
                                                                    <?php echo strtoupper($meeting['firstname'][0]); ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <h6 class="mb-1"><?php echo $meeting['firstname'] . ' ' . $meeting['lastname']; ?></h6>
                                                            <small class="text-muted">Tasmik Session</small>
                                                        </div>
                                                    </div>

                                                    <div class="meeting-time">
                                                        <div class="d-flex align-items-center mb-1">
                                                            <i class="fas fa-calendar-alt text-primary me-2"></i>
                                                            <span>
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

                                                <div class="meeting-actions text-md-end">
                                                    <?php if ($isToday): ?>
                                                        <span class="badge bg-success mb-2">Today</span>
                                                    <?php elseif ($isTomorrow): ?>
                                                        <span class="badge bg-warning mb-2">Tomorrow</span>
                                                    <?php endif; ?>
                                                    <div>
                                                        <a href="<?php echo $meeting['meeting_link']; ?>" class="btn btn-primary btn-sm" target="_blank">
                                                            <i class="fas fa-video me-1"></i>
                                                            Join
                                                        </a>
                                                        <button class="btn btn-sm btn-info copy-btn" data-clipboard-text="<?php echo $meeting['meeting_id']; ?>">
                                                            <i class="fas fa-copy"></i>
                                                        </button>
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
                                <p class="text-muted small mb-3">Your scheduled meetings will appear here</p>
                                <a href="../live-conference/live_conference_schedule.php" class="btn btn-sm btn-primary">
                                    <i class="fas fa-plus-circle me-1"></i> Schedule New Meeting
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Links & Tools -->
            <div class="col-md-6">
                <div class="card card-round shadow-sm">
                    <div class="card-header bg-gradient-info text-white">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-rocket me-2"></i>
                            <h5 class="card-title mb-0">Quick Tools</h5>
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3">
                            <div class="col-6">
                                <a href="student_progress.php" class="quick-link-card">
                                    <div class="quick-link-content">
                                        <div class="quick-link-icon bg-primary">
                                            <i class="fas fa-chart-bar"></i>
                                        </div>
                                        <h6 class="quick-link-title">Student Progress</h6>
                                        <p class="quick-link-desc">Track student achievements</p>
                                    </div>
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="manage_tasmik.php" class="quick-link-card">
                                    <div class="quick-link-content">
                                        <div class="quick-link-icon bg-success">
                                            <i class="fas fa-tasks"></i>
                                        </div>
                                        <h6 class="quick-link-title">Manage Tasmik</h6>
                                        <p class="quick-link-desc">Review student submissions</p>
                                    </div>
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="../live-conference/live_conference_schedule.php" class="quick-link-card">
                                    <div class="quick-link-content">
                                        <div class="quick-link-icon bg-info">
                                            <i class="fas fa-video"></i>
                                        </div>
                                        <h6 class="quick-link-title">Live Conference</h6>
                                        <p class="quick-link-desc">Conduct online sessions</p>
                                    </div>
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="manage_document.php" class="quick-link-card">
                                    <div class="quick-link-content">
                                        <div class="quick-link-icon bg-warning">
                                            <i class="fas fa-file-alt"></i>
                                        </div>
                                        <h6 class="quick-link-title">Documents</h6>
                                        <p class="quick-link-desc">Manage learning resources</p>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Announcements -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card card-round shadow-sm">
                    <div class="card-header bg-gradient-secondary text-white">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-bullhorn me-2"></i>
                                <h5 class="card-title mb-0">Recent Announcements</h5>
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
                                        <div class="announcement-content p-3 border-bottom">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h6 class="mb-0 fw-bold">
                                                    <?php if ($isNew): ?>
                                                        <span class="badge bg-danger rounded-pill me-2">NEW</span>
                                                    <?php endif; ?>
                                                    <?php echo ucwords(htmlspecialchars($announcement['title'])); ?>
                                                </h6>
                                                <small class="text-muted">
                                                    <i class="fas fa-clock me-1"></i>
                                                    <?php echo $announcementDate->format('d M'); ?>
                                                </small>
                                            </div>
                                            <p class="text-muted mb-1">
                                                <?php echo htmlspecialchars($announcement['message']); ?>
                                            </p>
                                            <div class="text-end">
                                                <span class="badge bg-info rounded-pill">
                                                    <?php echo ucwords(htmlspecialchars($announcement['target_audience'])); ?>
                                                </span>
                                            </div>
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
                            <div class="empty-state py-5 text-center">
                                <div class="mb-3">
                                    <i class="fas fa-bullhorn text-muted" style="font-size: 48px; opacity: 0.5;"></i>
                                </div>
                                <h6 class="text-muted mb-2">No Recent Announcements</h6>
                                <p class="text-muted small mb-0">Updates will appear here when available</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Meeting list styling -->
<style>
    .meeting-list {
        height: 350px;
        width: 100%;
        overflow-y: auto;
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
        font-size: 16px;
        font-weight: bold;
    }

    .bg-light-primary {
        background-color: rgba(13, 110, 253, 0.1);
        color: #0d6efd;
    }

    /* Announcements styling */
    .announcements-list {
        max-height: 400px;
        overflow-y: auto;
    }

    .announcement-item:hover {
        background-color: #f8f9fa;
    }

    /* Custom scrollbars */
    .meeting-list::-webkit-scrollbar,
    .announcements-list::-webkit-scrollbar {
        width: 6px;
    }

    .meeting-list::-webkit-scrollbar-track,
    .announcements-list::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 3px;
    }

    .meeting-list::-webkit-scrollbar-thumb,
    .announcements-list::-webkit-scrollbar-thumb {
        background: #c1c1c1;
        border-radius: 3px;
    }

    .meeting-list::-webkit-scrollbar-thumb:hover,
    .announcements-list::-webkit-scrollbar-thumb:hover {
        background: #a8a8a8;
    }
    
    /* Mobile responsive adjustments for meeting list */
    @media (max-width: 767.98px) {
        .meeting-list {
            height: auto;
            max-height: 300px;
        }
        
        .announcements-list {
            max-height: 300px;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Progress Chart Data
        const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const currentMonthIndex = new Date().getMonth();
        const fullMonthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
        const currentYear = <?php echo date('Y'); ?>;

        // Data for all status types
        const monthlyAcceptedData = [<?php echo implode(',', $monthlyAcceptedData); ?>];
        const monthlyPendingData = [<?php echo implode(',', $monthlyPendingData); ?>];
        const monthlyRepeatedData = [<?php echo implode(',', $monthlyRepeatedData); ?>];

        const yearlyAcceptedData = [<?php echo implode(',', $yearlyAcceptedData); ?>];
        const yearlyPendingData = [<?php echo implode(',', $yearlyPendingData); ?>];
        const yearlyRepeatedData = [<?php echo implode(',', $yearlyRepeatedData); ?>];

        // Setup chart
        const ctx = document.getElementById('progressChart').getContext('2d');
        let currentView = 'monthly';

        let progressChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: monthNames,
                datasets: [{
                        label: 'Accepted Sessions',
                        data: monthlyAcceptedData,
                        backgroundColor: 'rgba(40, 167, 69, 0.2)',
                        borderColor: 'rgba(40, 167, 69, 1)',
                        borderWidth: 2,
                        tension: 0.4,
                        fill: false,
                        pointBackgroundColor: 'rgba(40, 167, 69, 1)',
                        pointRadius: 4
                    },
                    {
                        label: 'Pending Sessions',
                        data: monthlyPendingData,
                        backgroundColor: 'rgba(255, 193, 7, 0.2)',
                        borderColor: 'rgba(255, 193, 7, 1)',
                        borderWidth: 2,
                        tension: 0.4,
                        fill: false,
                        pointBackgroundColor: 'rgba(255, 193, 7, 1)',
                        pointRadius: 4
                    },
                    {
                        label: 'Repeated Sessions',
                        data: monthlyRepeatedData,
                        backgroundColor: 'rgba(220, 53, 69, 0.2)',
                        borderColor: 'rgba(220, 53, 69, 1)',
                        borderWidth: 2,
                        tension: 0.4,
                        fill: false,
                        pointBackgroundColor: 'rgba(220, 53, 69, 1)',
                        pointRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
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
                        },
                        ticks: {
                            font: {
                                size: window.innerWidth < 768 ? 8 : 12
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            maxRotation: window.innerWidth < 768 ? 90 : 45,
                            minRotation: window.innerWidth < 768 ? 90 : 45,
                            font: {
                                size: window.innerWidth < 768 ? 8 : 12
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 20,
                            boxWidth: window.innerWidth < 768 ? 10 : 40,
                            font: {
                                size: window.innerWidth < 768 ? 10 : 12
                            }
                        }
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

        // Handle view toggle with dropdown
        document.getElementById('view-monthly').addEventListener('click', function() {
            if (currentView !== 'monthly') {
                currentView = 'monthly';
                updateChart();
                document.getElementById('view-yearly').classList.remove('active');
                this.classList.add('active');
                document.getElementById('viewToggleDropdown').innerHTML = '<i class="fas fa-calendar me-1"></i>Monthly';
            }
        });

        document.getElementById('view-yearly').addEventListener('click', function() {
            if (currentView !== 'yearly') {
                currentView = 'yearly';
                updateChart();
                document.getElementById('view-monthly').classList.remove('active');
                this.classList.add('active');
                document.getElementById('viewToggleDropdown').innerHTML = '<i class="fas fa-calendar-alt me-1"></i>Yearly';
            }
        });

        function updateChart() {
            let labels;

            if (currentView === 'monthly') {
                labels = monthNames;

                progressChart.data.datasets[0].data = monthlyAcceptedData;
                progressChart.data.datasets[1].data = monthlyPendingData;
                progressChart.data.datasets[2].data = monthlyRepeatedData;

                progressChart.options.scales.x = {
                    title: {
                        display: true,
                        text: 'Month'
                    },
                    grid: {
                        display: false
                    },
                    ticks: {
                        maxRotation: window.innerWidth < 768 ? 90 : 45,
                        minRotation: window.innerWidth < 768 ? 90 : 45,
                        font: {
                            size: window.innerWidth < 768 ? 8 : 12
                        }
                    }
                };

                progressChart.options.plugins.tooltip.callbacks.title = function(tooltipItems) {
                    const index = tooltipItems[0].dataIndex;
                    return `${fullMonthNames[index]} ${currentYear}`;
                };
            } else {
                const yearLabels = [];
                for (let i = 4; i >= 0; i--) {
                    yearLabels.push((new Date().getFullYear() - i).toString());
                }
                labels = yearLabels;

                progressChart.data.datasets[0].data = yearlyAcceptedData;
                progressChart.data.datasets[1].data = yearlyPendingData;
                progressChart.data.datasets[2].data = yearlyRepeatedData;

                progressChart.options.scales.x = {
                    title: {
                        display: true,
                        text: 'Year'
                    },
                    grid: {
                        display: false
                    },
                    ticks: {
                        maxRotation: 0,
                        minRotation: 0,
                        font: {
                            size: window.innerWidth < 768 ? 8 : 12
                        }
                    }
                };

                progressChart.options.plugins.tooltip.callbacks.title = function(tooltipItems) {
                    return tooltipItems[0].label;
                };
            }

            progressChart.data.labels = labels;
            progressChart.update();
        }

        // Handle window resize for responsiveness
        window.addEventListener('resize', function() {
            // Update chart options for smaller screens
            progressChart.options.scales.y.ticks.font.size = window.innerWidth < 768 ? 8 : 12;
            progressChart.options.scales.x.ticks = {
                maxRotation: window.innerWidth < 768 ? 90 : 45,
                minRotation: window.innerWidth < 768 ? 90 : 45,
                font: {
                    size: window.innerWidth < 768 ? 8 : 12
                }
            };
            progressChart.options.plugins.legend.labels = {
                usePointStyle: true,
                padding: 20,
                boxWidth: window.innerWidth < 768 ? 10 : 40,
                font: {
                    size: window.innerWidth < 768 ? 10 : 12
                }
            };
            progressChart.update();
        });

        // Initialize clipboard for meeting ID copy buttons
        if (typeof ClipboardJS !== 'undefined') {
            new ClipboardJS('.copy-btn');

            // Add tooltip feedback when copied
            $('.copy-btn').on('click', function() {
                const $this = $(this);
                $this.attr('title', 'Copied!').tooltip('show');

                setTimeout(function() {
                    $this.attr('title', 'Copy meeting ID').tooltip('hide');
                }, 1000);
            });
        }
    });
</script>

<?php include '../include/footer.php'; ?>

<?php
$conn->close();
?>