<?php
$pageTitle = "Student Progress";
$breadcrumb = "Pages / <a href='../parent/index.php' class='no-link-style'>Dashboard</a> / <a href='student_progress.php' class='no-link-style'>Student Progress</a>";
include '../include/header.php';

// Fetch parent ID
$parentId = $_SESSION['userid'];
$parentInfo = $conn->query("SELECT p.parentid FROM parent p WHERE p.userid = '$parentId'")->fetch_assoc();
$parentUserId = $parentInfo['parentid'] ?? '';

// Get all children of this parent
$childrenQuery = $conn->query("
    SELECT s.studentid, s.form, u.firstname, u.lastname, h.halaqahname,
           (SELECT COUNT(*) FROM tasmik t WHERE t.studentid = s.studentid) as tasmik_count,
           (SELECT MAX(juzuk) FROM tasmik t WHERE t.studentid = s.studentid AND t.status = 'accepted') as current_juzuk
    FROM student s
    JOIN users u ON s.userid = u.userid
    LEFT JOIN halaqah h ON s.halaqahid = h.halaqahid
    WHERE s.parentid = '$parentUserId'
    ORDER BY u.firstname
");

// Function to get KPI target based on form
function getJuzukKPI($form) {
    $formNumber = (int)str_replace('Form ', '', $form);
    $kpiTargets = [
        1 => 6,   // Form 1: 6 juzu'
        2 => 12,  // Form 2: 12 juzu'
        3 => 18,  // Form 3: 18 juzu'
        4 => 24,  // Form 4: 24 juzu'
        5 => 30   // Form 5: 30 juzu'
    ];
    return isset($kpiTargets[$formNumber]) ? $kpiTargets[$formNumber] : 0;
}

// Function to determine progress color class
function getProgressColorClass($percentage) {
    if ($percentage >= 90) return 'success';
    if ($percentage >= 70) return 'info';
    if ($percentage >= 50) return 'primary';
    if ($percentage >= 25) return 'warning';
    return 'danger';
}

// Fetch overall statistics
$totalSubmissions = $conn->query("
    SELECT COUNT(*) as count FROM tasmik t 
    JOIN student s ON t.studentid = s.studentid 
    WHERE s.parentid = '$parentUserId'
")->fetch_assoc()['count'];

$acceptedSubmissions = $conn->query("
    SELECT COUNT(*) as count FROM tasmik t 
    JOIN student s ON t.studentid = s.studentid 
    WHERE s.parentid = '$parentUserId' AND t.status = 'accepted'
")->fetch_assoc()['count'];

$pendingSubmissions = $conn->query("
    SELECT COUNT(*) as count FROM tasmik t 
    JOIN student s ON t.studentid = s.studentid 
    WHERE s.parentid = '$parentUserId' AND t.status = 'pending'
")->fetch_assoc()['count'];

$repeatedSubmissions = $conn->query("
    SELECT COUNT(*) as count FROM tasmik t 
    JOIN student s ON t.studentid = s.studentid 
    WHERE s.parentid = '$parentUserId' AND t.status = 'repeated'
")->fetch_assoc()['count'];

// Get monthly progress data for chart
$currentYear = date('Y');
$monthlyData = [];
for ($i = 1; $i <= 12; $i++) {
    $monthlyData[$i] = [
        'accepted' => 0,
        'pending' => 0,
        'repeated' => 0
    ];
}

// Query for accepted submissions by month
$acceptedMonthly = $conn->query("
    SELECT MONTH(tasmik_date) as month, COUNT(*) as count 
    FROM tasmik t 
    JOIN student s ON t.studentid = s.studentid 
    WHERE s.parentid = '$parentUserId' 
    AND t.status = 'accepted' 
    AND YEAR(tasmik_date) = $currentYear 
    GROUP BY MONTH(tasmik_date)
");

while ($row = $acceptedMonthly->fetch_assoc()) {
    $monthlyData[$row['month']]['accepted'] = (int)$row['count'];
}

// Query for pending submissions by month
$pendingMonthly = $conn->query("
    SELECT MONTH(tasmik_date) as month, COUNT(*) as count 
    FROM tasmik t 
    JOIN student s ON t.studentid = s.studentid 
    WHERE s.parentid = '$parentUserId' 
    AND t.status = 'pending' 
    AND YEAR(tasmik_date) = $currentYear 
    GROUP BY MONTH(tasmik_date)
");

while ($row = $pendingMonthly->fetch_assoc()) {
    $monthlyData[$row['month']]['pending'] = (int)$row['count'];
}

// Query for repeated submissions by month
$repeatedMonthly = $conn->query("
    SELECT MONTH(tasmik_date) as month, COUNT(*) as count 
    FROM tasmik t 
    JOIN student s ON t.studentid = s.studentid 
    WHERE s.parentid = '$parentUserId' 
    AND t.status = 'repeated' 
    AND YEAR(tasmik_date) = $currentYear 
    GROUP BY MONTH(tasmik_date)
");

while ($row = $repeatedMonthly->fetch_assoc()) {
    $monthlyData[$row['month']]['repeated'] = (int)$row['count'];
}

// Get daily submission data for the last 14 days
$dailySubmissions = [];
$dailyLabels = [];

// Get date range for the last 14 days
$endDate = date('Y-m-d');
$startDate = date('Y-m-d', strtotime('-14 days'));

// Initialize array with dates
for ($i = 13; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $formattedDate = date('M d', strtotime($date));
    $dailyLabels[] = $formattedDate;
    $dailySubmissions[$date] = [
        'date' => $formattedDate,
        'total' => 0,
        'accepted' => 0,
        'pending' => 0,
        'repeated' => 0
    ];
}

// Query for submissions by day for the last 14 days
$dailyQuery = $conn->query("
    SELECT 
        DATE(t.tasmik_date) as submission_date, 
        t.status,
        COUNT(*) as count
    FROM tasmik t 
    JOIN student s ON t.studentid = s.studentid 
    WHERE s.parentid = '$parentUserId' 
    AND t.tasmik_date BETWEEN '$startDate' AND '$endDate'
    GROUP BY DATE(t.tasmik_date), t.status
    ORDER BY submission_date ASC
");

if ($dailyQuery) {
    while ($row = $dailyQuery->fetch_assoc()) {
        $date = $row['submission_date'];
        if (isset($dailySubmissions[$date])) {
            $dailySubmissions[$date][$row['status']] = (int)$row['count'];
            $dailySubmissions[$date]['total'] += (int)$row['count'];
        }
    }
}

// Convert to arrays for chart data
$dailyTotals = [];
$dailyAccepted = [];
$dailyPending = [];
$dailyRepeated = [];

foreach ($dailySubmissions as $data) {
    $dailyTotals[] = $data['total'];
    $dailyAccepted[] = $data['accepted'];
    $dailyPending[] = $data['pending'];
    $dailyRepeated[] = $data['repeated'];
}

// Get recent tasmik submissions
$recentTasmik = $conn->query("
    SELECT t.*, u.firstname, u.lastname, 
           DATE_FORMAT(t.tasmik_date, '%d %b %Y') as formatted_date
    FROM tasmik t 
    JOIN student s ON t.studentid = s.studentid 
    JOIN users u ON s.userid = u.userid
    WHERE s.parentid = '$parentUserId' 
    ORDER BY t.submitted_at DESC 
");
?>

<style>
    /* Student Progress Specific Styles */
    .progress-card {
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        transition: transform 0.3s, box-shadow 0.3s;
    }
    
    .progress-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.12);
    }
    
    .child-profile {
        display: flex;
        align-items: center;
        padding: 20px;
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-bottom: 1px solid #dee2e6;
    }
    
    .child-avatar {
        width: 60px;
        height: 60px;
        border-radius: 30px;
        background-color: #0d6efd;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        font-weight: 600;
        margin-right: 15px;
    }
    
    .child-info h5 {
        margin-bottom: 5px;
        font-weight: 600;
    }
    
    .child-info p {
        margin-bottom: 0;
        color: #6c757d;
        font-size: 0.9rem;
    }
    
    .child-progress {
        padding: 20px;
    }
    
    .progress-stats {
        display: flex;
        justify-content: space-between;
        margin-bottom: 20px;
    }
    
    .stat-item {
        text-align: center;
        flex: 1;
        padding: 0 10px;
    }
    
    .stat-value {
        font-size: 24px;
        font-weight: 700;
        color: #0d6efd;
        margin-bottom: 5px;
    }
    
    .stat-label {
        font-size: 12px;
        text-transform: uppercase;
        color: #6c757d;
    }
    
    .juzuk-progress {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 8px;
    }
    
    .juzuk-grid {
        display: grid;
        grid-template-columns: repeat(10, 1fr);
        grid-gap: 5px;
        margin-top: 10px;
    }
    
    .juzuk-item {
        position: relative;
        padding-top: 100%; /* Create a square */
        border-radius: 4px;
        background: #e9ecef;
        cursor: pointer;
        transition: all 0.2s;
    }
    
    .juzuk-item.completed {
        background: #28a745;
    }
    
    .juzuk-item.in-progress {
        background: #ffc107;
    }
    
    .juzuk-item span {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-size: 12px;
        font-weight: 600;
        color: #495057;
    }
    
    .juzuk-item.completed span,
    .juzuk-item.in-progress span {
        color: white;
    }
    
    .recent-activity {
        margin-top: 20px;
    }
    
    .status-badge {
        padding: 5px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        display: inline-block;
        text-align: center;
        min-width: 80px;
    }
    
    .status-pending {
        background-color: #fff3cd;
        color: #856404;
    }
    
    .status-accepted {
        background-color: #d4edda;
        color: #155724;
    }
    
    .status-repeated {
        background-color: #f8d7da;
        color: #721c24;
    }
    
    /* Chart container */
    .chart-container {
        position: relative;
        height: 350px;
        width: 100%;
    }
    
    .child-kpi-progress {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 20px;
    }
    
    .kpi-title {
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 8px;
        color: #495057;
    }
    
    .kpi-progress-bar {
        height: 10px;
        background-color: #e9ecef;
        border-radius: 5px;
        overflow: hidden;
        margin-bottom: 8px;
    }
    
    .kpi-progress-fill {
        height: 100%;
        border-radius: 5px;
    }
    
    .kpi-stats {
        display: flex;
        justify-content: space-between;
        font-size: 12px;
    }
    
    /* Daily tracking styles */
    .small-stats {
        padding: 15px;
        background: #f8f9fa;
        border-radius: 8px;
        height: 100%;
    }

    .stats-label {
        font-size: 12px;
        text-transform: uppercase;
        font-weight: 600;
        color: #6c757d;
        margin-bottom: 5px;
    }

    .stats-value {
        font-size: 24px;
        font-weight: 700;
        margin-bottom: 3px;
    }
    
    /* Enhanced DataTable Styling */
    .dataTables_wrapper .dataTable {
        border-collapse: separate;
        border-spacing: 0;
        width: 100%;
        border-radius: 6px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }

    /* Improved DataTable styling with dark headers */
    #tasmik-submissions-table {
        width: 100% !important;
        border-collapse: separate;
        border-spacing: 0;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        border-radius: 0.25rem;
        overflow: hidden;
    }
    
    #tasmik-submissions-table th {
        white-space: nowrap;
        font-weight: 600;
        background-color: #343a40;
        color: white;
        padding: 10px;
    }
    
    #tasmik-submissions-table td {
        vertical-align: middle;
        padding: 10px;
        border-bottom: 1px solid #f0f0f0;
    }
    
    /* Custom striping for better visibility */
    #tasmik-submissions-table tbody tr:nth-of-type(odd) {
        background-color: rgba(0, 0, 0, 0.02);
    }
    
    #tasmik-submissions-table tbody tr:nth-of-type(even) {
        background-color: #ffffff;
    }
    
    #tasmik-submissions-table tbody tr:hover {
        background-color: rgba(0, 0, 0, 0.05);
    }
    
    /* DataTable controls styling */
    .dataTables_wrapper .dataTables_length select,
    .dataTables_wrapper .dataTables_filter input {
        border: 1px solid #dee2e6;
        border-radius: 4px;
        padding: 0.375rem 0.75rem;
        background-color: #fff;
    }
    
    .dataTables_wrapper .dataTables_info {
        padding-top: 1rem;
    }
    
    .dataTables_wrapper .dataTables_paginate .paginate_button {
        padding: 0.25rem 0.5rem;
        margin-left: 0.25rem;
        border-radius: 0.25rem;
    }
    
    .dataTables_wrapper .dataTables_paginate .paginate_button.current {
        background: #343a40 !important;
        border-color: #343a40 !important;
        color: white !important;
    }
    
    /* Responsive adjustments */
    @media (max-width: 768px) {
        .progress-stats {
            flex-wrap: wrap;
        }
        
        .stat-item {
            flex-basis: 50%;
            margin-bottom: 15px;
        }
        
        .juzuk-grid {
            grid-template-columns: repeat(5, 1fr);
        }
        
        .chart-container {
            height: 300px;
        }
        
        .small-stats {
            padding: 10px;
        }
        
        .stats-value {
            font-size: 20px;
        }
    }
</style>

<div class="container-fluid px-2 px-md-3" style="margin-top: 80px;">
    <div class="page-inner">
        <!-- Page Header -->
        <div class="d-flex align-items-left align-items-md-center flex-column flex-md-row pt-2 pb-4">
            <div>
                <h3 class="fw-bold mb-2">Student Progress Tracking</h3>
                <p class="mb-2 text-muted">
                    Monitor your children's Quranic memorization journey
                </p>
            </div>
            <div class="ms-md-auto py-2 py-md-0">
                <a href="index.php" class="btn btn-outline-secondary me-2">
                    <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                </a>
                <a href="#" class="btn btn-primary" onclick="window.print()">
                    <i class="fas fa-print me-1"></i>Print Report
                </a>
            </div>
        </div>
        
        <!-- Progress Overview -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card card-stats card-round shadow-sm">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-primary bubble-shadow-small">
                                    <i class="fas fa-tasks"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3">
                                <div class="numbers">
                                    <p class="card-category">Total Submissions</p>
                                    <h4 class="card-title"><?php echo $totalSubmissions; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stats card-round shadow-sm">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-success bubble-shadow-small">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3">
                                <div class="numbers">
                                    <p class="card-category">Accepted</p>
                                    <h4 class="card-title"><?php echo $acceptedSubmissions; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stats card-round shadow-sm">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-warning bubble-shadow-small">
                                    <i class="fas fa-clock"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3">
                                <div class="numbers">
                                    <p class="card-category">Pending</p>
                                    <h4 class="card-title"><?php echo $pendingSubmissions; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card card-stats card-round shadow-sm">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-danger bubble-shadow-small">
                                    <i class="fas fa-redo-alt"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3">
                                <div class="numbers">
                                    <p class="card-category">Repeated</p>
                                    <h4 class="card-title"><?php echo $repeatedSubmissions; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Children Progress Cards -->
        <div class="row">
            <?php if ($childrenQuery->num_rows > 0): ?>
                <?php while ($child = $childrenQuery->fetch_assoc()): 
                    // Calculate KPI progress
                    $currentJuzuk = $child['current_juzuk'] ?? 0;
                    $kpiTarget = getJuzukKPI($child['form']);
                    $kpiProgress = $kpiTarget > 0 ? min(100, ($currentJuzuk / $kpiTarget) * 100) : 0;
                    $statusClass = getProgressColorClass($kpiProgress);
                    
                    // Get juzuk details for this student
                    $juzukDetails = $conn->query("
                        SELECT DISTINCT juzuk 
                        FROM tasmik 
                        WHERE studentid = '{$child['studentid']}' 
                        AND status = 'accepted'
                        ORDER BY juzuk
                    ");
                    
                    $completedJuzuks = [];
                    while ($juzuk = $juzukDetails->fetch_assoc()) {
                        $completedJuzuks[] = $juzuk['juzuk'];
                    }
                    
                    // Get latest tasmik info
                    $latestTasmik = $conn->query("
                        SELECT tasmik_date, juzuk, status
                        FROM tasmik
                        WHERE studentid = '{$child['studentid']}'
                        ORDER BY tasmik_date DESC
                        LIMIT 1
                    ")->fetch_assoc();
                ?>
                <div class="col-md-6 mb-4">
                    <div class="card progress-card">
                        <div class="child-profile">
                            <div class="child-avatar" style="background-color: <?php echo sprintf('#%06X', mt_rand(0, 0xFFFFFF)); ?>">
                                <?php echo strtoupper(substr($child['firstname'], 0, 1)); ?>
                            </div>
                            <div class="child-info">
                                <h5><?php echo $child['firstname'] . ' ' . $child['lastname']; ?></h5>
                                <p>
                                    <i class="fas fa-graduation-cap me-1"></i> <?php echo $child['form']; ?> | 
                                    <i class="fas fa-users me-1"></i> <?php echo $child['halaqahname']; ?>
                                </p>
                            </div>
                        </div>
                        
                        <div class="child-progress">
                            <div class="child-kpi-progress">
                                <div class="kpi-title">KPI Progress (Form <?php echo str_replace('Form ', '', $child['form']); ?>)</div>
                                <div class="kpi-progress-bar">
                                    <div class="kpi-progress-fill bg-<?php echo $statusClass; ?>" style="width: <?php echo $kpiProgress; ?>%"></div>
                                </div>
                                <div class="kpi-stats">
                                    <span><?php echo round($kpiProgress); ?>% Complete</span>
                                    <span class="text-<?php echo $statusClass; ?>"><?php echo $currentJuzuk; ?> / <?php echo $kpiTarget; ?> Juzuks</span>
                                </div>
                            </div>
                            
                            <div class="progress-stats">
                                <div class="stat-item">
                                    <div class="stat-value"><?php echo $child['tasmik_count']; ?></div>
                                    <div class="stat-label">Submissions</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-value"><?php echo count($completedJuzuks); ?></div>
                                    <div class="stat-label">Completed Juzuks</div>
                                </div>
                                <div class="stat-item">
                                    <div class="stat-value">
                                        <?php 
                                            if (!empty($latestTasmik)) {
                                                echo date('d M', strtotime($latestTasmik['tasmik_date']));
                                            } else {
                                                echo '-';
                                            }
                                        ?>
                                    </div>
                                    <div class="stat-label">Last Submission</div>
                                </div>
                            </div>
                            
                            <div class="juzuk-progress mt-4">
                                <h6 class="mb-3">Juzuk Completion Overview</h6>
                                <div class="juzuk-grid">
                                    <?php for ($i = 1; $i <= 30; $i++): ?>
                                        <?php 
                                            $juzukClass = '';
                                            if (in_array($i, $completedJuzuks)) {
                                                $juzukClass = 'completed';
                                            } elseif (!empty($latestTasmik) && $i == $latestTasmik['juzuk'] && $latestTasmik['status'] != 'accepted') {
                                                $juzukClass = 'in-progress';
                                            }
                                        ?>
                                        <div class="juzuk-item <?php echo $juzukClass; ?>" 
                                             title="Juzuk <?php echo $i; ?> <?php echo $juzukClass ? '(' . ucfirst($juzukClass) . ')' : ''; ?>">
                                            <span><?php echo $i; ?></span>
                                        </div>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <a href="../student/tasmik_progress.php?studentid=<?php echo $child['studentid']; ?>" class="btn btn-primary">
                                    <i class="fas fa-chart-line me-1"></i> View Detailed Progress
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-user-graduate fa-3x text-muted mb-3"></i>
                            <h4>No Students Found</h4>
                            <p class="text-muted">There are no students registered under your account yet.</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Progress Charts -->
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-gradient-primary text-white">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-chart-bar me-2"></i>
                            <h5 class="card-title mb-0">Monthly Tasmik Submissions (<?php echo date('Y'); ?>)</h5>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="monthlyProgressChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-gradient-info text-white">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-chart-pie me-2"></i>
                            <h5 class="card-title mb-0">Submission Status</h5>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="submissionStatusChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Daily Submission Tracking -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-gradient-success text-white">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-calendar-day me-2"></i>
                                <h5 class="card-title mb-0">Daily Submission Activity</h5>
                            </div>
                            <span class="badge bg-light text-dark">Last 14 Days</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="dailyActivityChart"></canvas>
                        </div>
                        
                        <!-- Activity Overview -->
                        <div class="mt-4 pt-3 border-top">
                            <h6 class="text-muted mb-3">Activity Summary</h6>
                            <div class="row">
                                <?php
                                // Calculate statistics
                                $totalDailySubmissions = array_sum($dailyTotals);
                                $activeDays = count(array_filter($dailyTotals));
                                $avgSubmissionsPerDay = $activeDays > 0 ? round($totalDailySubmissions / $activeDays, 1) : 0;
                                $mostActiveDay = max($dailyTotals) > 0 ? array_search(max($dailyTotals), $dailyTotals) : 0;
                                $mostActiveDate = isset($dailyLabels[$mostActiveDay]) ? $dailyLabels[$mostActiveDay] : 'N/A';
                                ?>
                                
                                <div class="col-md-3 col-6 mb-3">
                                    <div class="small-stats">
                                        <div class="stats-label">Active Days</div>
                                        <div class="stats-value text-primary"><?php echo $activeDays; ?> of 14</div>
                                        <div class="text-muted small"><?php echo round(($activeDays / 14) * 100); ?>% activity rate</div>
                                    </div>
                                </div>
                                
                                <div class="col-md-3 col-6 mb-3">
                                    <div class="small-stats">
                                        <div class="stats-label">Daily Average</div>
                                        <div class="stats-value text-info"><?php echo $avgSubmissionsPerDay; ?></div>
                                        <div class="text-muted small">submissions per active day</div>
                                    </div>
                                </div>
                                
                                <div class="col-md-3 col-6 mb-3">
                                    <div class="small-stats">
                                        <div class="stats-label">Most Active Day</div>
                                        <div class="stats-value text-success"><?php echo $mostActiveDate; ?></div>
                                        <div class="text-muted small"><?php echo max($dailyTotals); ?> submissions</div>
                                    </div>
                                </div>
                                
                                <div class="col-md-3 col-6 mb-3">
                                    <div class="small-stats">
                                        <div class="stats-label">Streak</div>
                                        <?php
                                        // Calculate current streak
                                        $streak = 0;
                                        for ($i = count($dailyTotals) - 1; $i >= 0; $i--) {
                                            if ($dailyTotals[$i] > 0) {
                                                $streak++;
                                            } else {
                                                break;
                                            }
                                        }
                                        ?>
                                        <div class="stats-value text-warning"><?php echo $streak; ?> days</div>
                                        <div class="text-muted small">current activity streak</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Activity Table -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-gradient-secondary text-white">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-history me-2"></i>
                            <h5 class="card-title mb-0">Recent Tasmik Submissions</h5>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if ($recentTasmik->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table id="tasmik-submissions-table" class="display table table-striped table-hover">
                                <thead style="background-color: #343a40; color: white;">
                                    <tr>
                                        <th style="background-color: #343a40; color: white;">Student</th>
                                        <th style="background-color: #343a40; color: white;">Date</th>
                                        <th style="background-color: #343a40; color: white;">Juzuk</th>
                                        <th style="background-color: #343a40; color: white;">Pages</th>
                                        <th style="background-color: #343a40; color: white;">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($tasmik = $recentTasmik->fetch_assoc()): 
                                        $statusClass = '';
                                        $statusText = ucfirst($tasmik['status']);
                                        if ($tasmik['status'] == 'accepted') $statusClass = 'status-accepted';
                                        elseif ($tasmik['status'] == 'pending') $statusClass = 'status-pending';
                                        elseif ($tasmik['status'] == 'repeated') $statusClass = 'status-repeated';
                                    ?>
                                    <tr data-status="<?php echo $tasmik['status']; ?>">
                                        <td><?php echo $tasmik['firstname'] . ' ' . $tasmik['lastname']; ?></td>
                                        <td><?php echo $tasmik['formatted_date']; ?></td>
                                        <td>Juzuk <?php echo $tasmik['juzuk']; ?></td>
                                        <td><?php echo $tasmik['start_page']; ?> - <?php echo $tasmik['end_page']; ?></td>
                                        <td>
                                            <span class="status-badge <?php echo $statusClass; ?>">
                                                <?php echo $statusText; ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-book-open fa-3x text-muted mb-3"></i>
                            <h5>No Recent Submissions</h5>
                            <p class="text-muted">There are no recent tasmik submissions to display.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Monthly Progress Chart
    const ctx = document.getElementById('monthlyProgressChart').getContext('2d');
    const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    
    const acceptedData = [];
    const pendingData = [];
    const repeatedData = [];
    
    <?php foreach ($monthlyData as $month => $data): ?>
        acceptedData.push(<?php echo $data['accepted']; ?>);
        pendingData.push(<?php echo $data['pending']; ?>);
        repeatedData.push(<?php echo $data['repeated']; ?>);
    <?php endforeach; ?>
    
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: monthNames,
            datasets: [
                {
                    label: 'Accepted',
                    data: acceptedData,
                    backgroundColor: 'rgba(40, 167, 69, 0.7)',
                    borderColor: 'rgb(40, 167, 69)',
                    borderWidth: 1
                },
                {
                    label: 'Pending',
                    data: pendingData,
                    backgroundColor: 'rgba(255, 193, 7, 0.7)',
                    borderColor: 'rgb(255, 193, 7)',
                    borderWidth: 1
                },
                {
                    label: 'Repeated',
                    data: repeatedData,
                    backgroundColor: 'rgba(220, 53, 69, 0.7)',
                    borderColor: 'rgb(220, 53, 69)',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Submissions'
                    }
                }
            },
            plugins: {
                legend: {
                    position: 'top',
                },
                tooltip: {
                    callbacks: {
                        title: function(tooltipItems) {
                            return monthNames[tooltipItems[0].dataIndex] + ' <?php echo date('Y'); ?>';
                        }
                    }
                }
            }
        }
    });
    
    // Submission Status Chart
    const statusCtx = document.getElementById('submissionStatusChart').getContext('2d');
    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: ['Accepted', 'Pending', 'Repeated'],
            datasets: [{
                data: [
                    <?php echo $acceptedSubmissions; ?>,
                    <?php echo $pendingSubmissions; ?>,
                    <?php echo $repeatedSubmissions; ?>
                ],
                backgroundColor: [
                    'rgba(40, 167, 69, 0.7)',
                    'rgba(255, 193, 7, 0.7)',
                    'rgba(220, 53, 69, 0.7)'
                ],
                borderColor: [
                    'rgb(40, 167, 69)',
                    'rgb(255, 193, 7)',
                    'rgb(220, 53, 69)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
    
    // Daily Activity Chart
    const dailyCtx = document.getElementById('dailyActivityChart').getContext('2d');
    const dailyChart = new Chart(dailyCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($dailyLabels); ?>,
            datasets: [
                {
                    label: 'Total Submissions',
                    data: <?php echo json_encode($dailyTotals); ?>,
                    backgroundColor: 'rgba(13, 110, 253, 0.2)',
                    borderColor: 'rgba(13, 110, 253, 1)',
                    borderWidth: 2,
                    tension: 0.3,
                    fill: true,
                    pointBackgroundColor: 'white',
                    pointBorderColor: 'rgba(13, 110, 253, 1)',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    order: 0
                },
                {
                    label: 'Accepted',
                    data: <?php echo json_encode($dailyAccepted); ?>,
                    borderColor: 'rgba(40, 167, 69, 1)',
                    borderWidth: 2,
                    tension: 0.3,
                    pointRadius: 3,
                    pointBackgroundColor: 'rgba(40, 167, 69, 1)',
                    fill: false,
                    order: 1
                },
                {
                    label: 'Pending',
                    data: <?php echo json_encode($dailyPending); ?>,
                    borderColor: 'rgba(255, 193, 7, 1)',
                    borderWidth: 2,
                    tension: 0.3,
                    pointRadius: 3,
                    pointBackgroundColor: 'rgba(255, 193, 7, 1)',
                    fill: false,
                    order: 1
                },
                {
                    label: 'Repeated',
                    data: <?php echo json_encode($dailyRepeated); ?>,
                    borderColor: 'rgba(220, 53, 69, 1)',
                    borderWidth: 2,
                    tension: 0.3,
                    pointRadius: 3,
                    pointBackgroundColor: 'rgba(220, 53, 69, 1)',
                    fill: false,
                    order: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Number of Submissions'
                    },
                    suggestedMax: Math.max(...<?php echo json_encode($dailyTotals); ?>, 5) // Set max based on data
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        title: function(context) {
                            return context[0].label;
                        }
                    }
                },
                legend: {
                    position: 'top'
                }
            }
        }
    });
    
    // Initialize DataTable for tasmik submissions with updated styling
    if ($.fn.DataTable) {
        $('#tasmik-submissions-table').DataTable({
            "paging": true,
            "searching": true,
            "ordering": true,
            "info": true,
            "responsive": true,
            "pageLength": 10,
            "lengthMenu": [[5, 10, 25, 50, -1], [5, 10, 25, 50, "All"]],
            "columnDefs": [
                { "type": "date", "targets": 1 },
                { "orderable": false, "targets": 4 }
            ]
        });
    }
    
    // Initialize tooltips
    if (typeof bootstrap !== 'undefined') {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
    }
});
</script>

<?php include '../include/footer.php'; ?>