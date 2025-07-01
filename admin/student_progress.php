<?php
$pageTitle = "Student Tasmik Progress";
$breadcrumb = "Pages / <a href='../admin/student_progress.php' class='no-link-style'>Student Tasmik Progress</a>";
include '../include/header.php';

// Check if user is admin
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

// Database connection
require_once '../database/db_connection.php';

// Function to get KPI target based on form
function getJuzukKPI($form)
{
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

// Initialize variables
$monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$currentYear = date('Y');
$schoolMonthlyProgress = array_fill_keys(range(1, 12), 0);

// School-wide statistics
$totalStudents = 0;
$totalTeachers = 0;
$totalHalaqahs = 0;
$totalTasmikSubmissions = 0;
$avgSchoolKpi = 0;
$activeStudentsPercentage = 0;

// Get all halaqahs
$halaqahs = [];
$halaqahsResult = $conn->query("
    SELECT h.halaqahid, h.halaqahname, COUNT(s.studentid) as student_count,
           COUNT(DISTINCT t.tasmikid) as tasmik_count,
           IFNULL(SUM(t.end_page - t.start_page + 1), 0) as total_pages
    FROM halaqah h
    LEFT JOIN student s ON h.halaqahid = s.halaqahid
    LEFT JOIN tasmik t ON s.studentid = t.studentid AND t.status = 'accepted'
    GROUP BY h.halaqahid
    ORDER BY h.halaqahname
");

while ($row = $halaqahsResult->fetch_assoc()) {
    $avgPages = $row['student_count'] > 0 ? round($row['total_pages'] / $row['student_count']) : 0;

    $halaqahs[] = [
        'id' => $row['halaqahid'],
        'name' => $row['halaqahname'],
        'student_count' => $row['student_count'],
        'tasmik_count' => $row['tasmik_count'],
        'total_pages' => $row['total_pages'],
        'avg_pages' => $avgPages
    ];
}

// Get school-wide statistics
$schoolStats = $conn->query("
    SELECT 
        (SELECT COUNT(*) FROM student) as total_students,
        (SELECT COUNT(*) FROM teacher) as total_teachers,
        (SELECT COUNT(*) FROM halaqah) as total_halaqahs,
        (SELECT COUNT(*) FROM tasmik) as total_tasmiks
")->fetch_assoc();

$totalStudents = $schoolStats['total_students'];
$totalTeachers = $schoolStats['total_teachers'];
$totalHalaqahs = $schoolStats['total_halaqahs'];
$totalTasmikSubmissions = $schoolStats['total_tasmiks'];

// Calculate active students percentage (active in last 30 days)
$thirtyDaysAgo = date('Y-m-d', strtotime('-30 days'));
$activeStudentsCount = $conn->query("
    SELECT COUNT(DISTINCT s.studentid) as active_count
    FROM student s
    JOIN tasmik t ON s.studentid = t.studentid
    WHERE t.submitted_at >= '$thirtyDaysAgo'
")->fetch_assoc()['active_count'];

$activeStudentsPercentage = $totalStudents > 0 ? round(($activeStudentsCount / $totalStudents) * 100) : 0;

// Get school-wide KPI achievement
$allStudentsKpi = $conn->query("
    SELECT s.studentid, s.form, COUNT(DISTINCT t.juzuk) as juzuk_count
    FROM student s
    LEFT JOIN tasmik t ON s.studentid = t.studentid AND t.status = 'accepted'
    GROUP BY s.studentid
")->fetch_all(MYSQLI_ASSOC);

$totalKpiAchievement = 0;
foreach ($allStudentsKpi as $student) {
    $kpiTarget = getJuzukKPI($student['form']);
    $kpiPercentage = $kpiTarget > 0 ? min(100, round(($student['juzuk_count'] / $kpiTarget) * 100)) : 0;
    $totalKpiAchievement += $kpiPercentage;
}
$avgSchoolKpi = count($allStudentsKpi) > 0 ? round($totalKpiAchievement / count($allStudentsKpi)) : 0;

// Get school monthly progress
$schoolMonthlyProgressResult = $conn->query("
    SELECT MONTH(t.tasmik_date) as month, 
           SUM(t.end_page - t.start_page + 1) as pages
    FROM tasmik t
    WHERE YEAR(t.tasmik_date) = $currentYear AND t.status = 'accepted'
    GROUP BY MONTH(t.tasmik_date)
");

while ($row = $schoolMonthlyProgressResult->fetch_assoc()) {
    $schoolMonthlyProgress[$row['month']] = (int)$row['pages'];
}

// Get submission trends data (weekly submissions)
$weeksLabels = [];
$submissionCounts = [];

// Get last 8 weeks of submissions
$weeklyTrendsQuery = "
SELECT 
    YEARWEEK(tasmik_date, 3) as yearweek,
    MIN(tasmik_date) as week_start_date,
    COUNT(*) as submission_count
FROM tasmik
WHERE tasmik_date >= DATE_SUB(CURDATE(), INTERVAL 8 WEEK)
GROUP BY YEARWEEK(tasmik_date, 3)
ORDER BY yearweek ASC
";

$weeklyTrendsResult = $conn->query($weeklyTrendsQuery);

while ($row = $weeklyTrendsResult->fetch_assoc()) {
    // Format the week start date as "Week of Mon DD"
    $weekStart = date('M d', strtotime($row['week_start_date']));
    $weeksLabels[] = "Week of " . $weekStart;
    $submissionCounts[] = (int)$row['submission_count'];
}

// Get recent tasmik submissions (school-wide)
$recentTasmik = $conn->query("
    SELECT t.*, CONCAT(u.firstname, ' ', u.lastname) AS student_name, 
           u.profile_image, s.gender, h.halaqahname,
           CONCAT(ut.firstname, ' ', ut.lastname) as teacher_name
    FROM tasmik t
    JOIN student s ON t.studentid = s.studentid
    JOIN users u ON s.userid = u.userid
    JOIN halaqah h ON s.halaqahid = h.halaqahid
    JOIN teacher tc ON h.halaqahid = tc.halaqahid
    JOIN users ut ON tc.userid = ut.userid
    ORDER BY t.tasmik_date DESC, t.submitted_at DESC
    LIMIT 10
");

// Helper function
function getGenderColor($gender)
{
    switch (strtolower($gender)) {
        case 'male':
            return 'primary';
        case 'female':
            return 'info';
        default:
            return 'secondary';
    }
}
?>

<div class="container">
    <div class="page-inner">
        <!-- Page Header -->
        <div class="page-header">
            <h2 class="fw-bold pb-2 mb-1"><?= $pageTitle ?> - School Overview</h2>
        </div>

        <!-- School-wide Stats Dashboard -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-primary bubble-shadow-small">
                                    <i class="fas fa-users"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Total Students</p>
                                    <h4 class="card-title"><?= $totalStudents ?></h4>
                                    <div class="progress" style="height: 4px;">
                                        <div class="progress-bar bg-primary" role="progressbar" style="width: 100%" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <p class="text-muted mt-1 mb-0"><small>Across all halaqahs</small></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-info bubble-shadow-small">
                                    <i class="fas fa-chalkboard-teacher"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Halaqahs</p>
                                    <h4 class="card-title"><?= $totalHalaqahs ?></h4>
                                    <div class="progress" style="height: 4px;">
                                        <div class="progress-bar bg-info" role="progressbar" style="width: 100%" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <p class="text-muted mt-1 mb-0"><small><?= $totalTeachers ?> Teachers</small></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-success bubble-shadow-small">
                                    <i class="fas fa-chart-pie"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Avg. KPI Achievement</p>
                                    <h4 class="card-title"><?= $avgSchoolKpi ?>%</h4>
                                    <div class="progress" style="height: 4px;">
                                        <div class="progress-bar bg-success" role="progressbar" style="width: <?= $avgSchoolKpi ?>%" aria-valuenow="<?= $avgSchoolKpi ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <p class="text-muted mt-1 mb-0"><small>School Average</small></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-warning bubble-shadow-small">
                                    <i class="fas fa-book-open"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Tasmik Submissions</p>
                                    <h4 class="card-title"><?= $totalTasmikSubmissions ?></h4>
                                    <div class="progress" style="height: 4px;">
                                        <div class="progress-bar bg-warning" role="progressbar" style="width: <?= $activeStudentsPercentage ?>%" aria-valuenow="<?= $activeStudentsPercentage ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <p class="text-muted mt-1 mb-0"><small><?= $activeStudentsPercentage ?>% active students</small></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- School Overview Charts -->
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <div class="card-title">Submission Trends</div>
                        <div class="card-category">Weekly tasmik submissions across all halaqahs</div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="submissionTrendsChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <div class="card-title">Monthly Progress</div>
                        <div class="card-category">Pages read in <?= date('Y') ?></div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="monthlyProgressChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Halaqah List -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <div class="card-title">Halaqah Progress Overview</div>
                                <div class="card-category">Click on a halaqah to view detailed progress</div>
                            </div>
                            <div>
                                <a href="print_school_report.php" class="btn btn-primary btn-round print-button" target="_blank">
                                    <i class="fas fa-print mr-2" style="margin-right: 5px;"></i>Report
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover" id="halaqahTable">
                                <thead>
                                    <tr>
                                        <th>Halaqah Name</th>
                                        <th>Students</th>
                                        <th>Tasmik Submissions</th>
                                        <th>Total Pages</th>
                                        <th>Avg. Pages</th>
                                        <th class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($halaqahs as $halaqah): ?>
                                        <tr>
                                            <td>
                                                <h6 class="mb-0 fw-bold"><?= htmlspecialchars($halaqah['name']) ?></h6>
                                            </td>
                                            <td><?= $halaqah['student_count'] ?></td>
                                            <td><?= $halaqah['tasmik_count'] ?></td>
                                            <td><?= $halaqah['total_pages'] ?></td>
                                            <td><?= $halaqah['avg_pages'] ?></td>
                                            <td class="text-center">
                                                <a href="halaqah_progress.php?halaqah=<?= $halaqah['id'] ?>"
                                                    class="btn btn-primary btn-round btn-sm">
                                                    <i class="fa fa-eye mr-1" style="margin-right: 5px;"></i> View Details
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Tasmik Submissions -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="card-title">Recent Tasmik Submissions</div>
                                <div class="card-category">Latest tasmik activities across all halaqahs</div>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover" id="recentTasmikTable">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Halaqah</th>
                                        <th>Teacher</th>
                                        <th>Date</th>
                                        <th>Juzuk</th>
                                        <th>Pages</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $recentTasmik->fetch_assoc()):
                                        $statusClass = '';
                                        switch ($row['status']) {
                                            case 'accepted':
                                                $statusClass = 'success';
                                                break;
                                            case 'pending':
                                                $statusClass = 'warning';
                                                break;
                                            case 'repeated':
                                                $statusClass = 'danger';
                                                break;
                                        }

                                        // Calculate pages read
                                        $pagesRead = $row['end_page'] - $row['start_page'] + 1;
                                    ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-sm" style="width: 32px; height: 32px; margin-right: 10px;">
                                                        <?php if (!empty($row['profile_image'])): ?>
                                                            <img src="<?= htmlspecialchars($row['profile_image']) ?>"
                                                                alt="<?= htmlspecialchars(ucwords($row['student_name'])) ?>"
                                                                class="rounded-circle border" 
                                                                style="width: 100%; height: 100%; object-fit: cover;">
                                                        <?php else: ?>
                                                            <div class="avatar-text rounded-circle bg-<?= getGenderColor($row['gender']) ?>" 
                                                                 style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; font-weight: bold; color: white;">
                                                                <?= strtoupper(substr($row['student_name'], 0, 1)) ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div>
                                                        <h6 class="mb-0 fw-bold"><?= htmlspecialchars(ucwords($row['student_name'])) ?></h6>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?= htmlspecialchars($row['halaqahname']) ?></td>
                                            <td><?= htmlspecialchars($row['teacher_name']) ?></td>
                                            <td><?= date('d M Y', strtotime($row['tasmik_date'])) ?></td>
                                            <td><span class="badge bg-primary"><?= $row['juzuk'] ?></span></td>
                                            <td><?= $pagesRead ?> <small class="text-muted">(<?= $row['start_page'] ?>-<?= $row['end_page'] ?>)</small></td>
                                            <td><span class="badge bg-<?= $statusClass ?>"><?= ucfirst($row['status']) ?></span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Basic styles */
    .fw-bold {
        font-weight: 600;
    }

    .card-stats {
        box-shadow: 0 0.75rem 1.5rem rgba(18, 38, 63, 0.03);
        border: none;
    }

    /* Chart container */
    .chart-container {
        position: relative;
        min-height: 250px;
        width: 100%;
    }

    /* Badge styling */
    .badge {
        padding: 0.35em 0.65em;
        font-size: 0.75em;
        font-weight: 600;
        border-radius: 0.25rem;
    }
    
    /* Avatar styling */
    .avatar-sm {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
    }
    
    .rounded-circle {
        border-radius: 50% !important;
    }
    
    .avatar-text {
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        color: white;
        width: 100%;
        height: 100%;
    }
    
    /* Table styles */
    .table td, .table th {
        vertical-align: middle;
    }
    
    /* Button styles */
    .btn-round {
        border-radius: 50px;
    }
    
    /* Color backgrounds for gender */
    .bg-primary {
        background-color: #1572E8 !important;
    }
    
    .bg-info {
        background-color: #48ABF7 !important;
    }
    
    .bg-secondary {
        background-color: #6c757d !important;
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize DataTables
        $('#halaqahTable').DataTable({
            responsive: true,
            pageLength: 10,
            order: [
                [4, 'desc']
            ] // Order by avg pages
        });

        $('#recentTasmikTable').DataTable({
            responsive: true,
            pageLength: 10,
            order: [
                [3, 'desc']
            ] // Order by date
        });

        // Submission trends chart
        var submissionTrendsCtx = document.getElementById('submissionTrendsChart').getContext('2d');
        var submissionTrendsChart = new Chart(submissionTrendsCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode($weeksLabels) ?>,
                datasets: [{
                    label: 'Submissions',
                    data: <?= json_encode($submissionCounts) ?>,
                    backgroundColor: 'rgba(21, 114, 232, 0.2)',
                    borderColor: '#1572E8',
                    borderWidth: 2,
                    pointRadius: 4,
                    pointBackgroundColor: '#1572E8',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    },
                    title: {
                        display: true,
                        text: 'Weekly Tasmik Submissions (Last 8 Weeks)'
                    }
                }
            }
        });

        // Monthly progress chart
        var monthlyProgressCtx = document.getElementById('monthlyProgressChart').getContext('2d');
        var monthlyProgressChart = new Chart(monthlyProgressCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($monthNames) ?>,
                datasets: [{
                    label: 'Pages Read',
                    data: <?= json_encode(array_values($schoolMonthlyProgress)) ?>,
                    backgroundColor: '#31CE36',
                    borderRadius: 5,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: true,
                        text: 'Monthly Pages Read (<?= date('Y') ?>)'
                    }
                }
            }
        });
    });
</script>

<?php include '../include/footer.php'; ?>