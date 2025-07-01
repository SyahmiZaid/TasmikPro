<?php
$pageTitle = "Halaqah Progress Details";
$breadcrumb = "Pages / Student Tasmik Progress / Halaqah Details";
include '../include/header.php';

// Check if user is admin
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

// Database connection
require_once '../database/db_connection.php';

// Check if halaqah ID is provided
if (!isset($_GET['halaqah'])) {
    echo '<script>window.location.href = "student_progress.php";</script>';
    exit();
}

$halaqahId = $_GET['halaqah'];
$students = [];
$classKpiAchievement = 0;
$classAveragePages = 0;
$formDistribution = [];
$pendingTasmikCount = 0;
$monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$classMonthlyProgress = array_fill_keys(range(1, 12), 0);
$currentYear = date('Y');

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

// Get halaqah information
$stmt = $conn->prepare("SELECT halaqahname FROM halaqah WHERE halaqahid = ?");
$stmt->bind_param("s", $halaqahId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Halaqah not found
    echo '<script>window.location.href = "student_progress.php";</script>';
    exit();
}

$halaqahName = $result->fetch_assoc()['halaqahname'];

// Get all students in selected halaqah
$stmt = $conn->prepare("
    SELECT s.studentid, CONCAT(u.firstname, ' ', u.lastname) AS full_name, 
           s.form, s.class, s.gender, u.profile_image
    FROM student s
    JOIN users u ON s.userid = u.userid
    WHERE s.halaqahid = ?
    ORDER BY s.form, s.class, u.firstname
");
$stmt->bind_param("s", $halaqahId);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $students[] = $row;

    // Count students by form
    $formKey = $row['form'];
    if (!isset($formDistribution[$formKey])) {
        $formDistribution[$formKey] = 1;
    } else {
        $formDistribution[$formKey]++;
    }
}

// Get pending tasmik submissions count
$stmt = $conn->prepare("
    SELECT COUNT(*) as pending_count
    FROM tasmik t
    JOIN student s ON t.studentid = s.studentid
    WHERE s.halaqahid = ? AND t.status = 'pending'
");
$stmt->bind_param("s", $halaqahId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $pendingTasmikCount = $row['pending_count'];
}

// Get submission trends data (weekly submissions)
$weeksLabels = [];
$submissionCounts = [];

// Get last 8 weeks of submissions
$stmt = $conn->prepare("
    SELECT 
        YEARWEEK(t.tasmik_date, 3) as yearweek,
        MIN(t.tasmik_date) as week_start_date,
        COUNT(*) as submission_count
    FROM tasmik t
    JOIN student s ON t.studentid = s.studentid
    WHERE t.tasmik_date >= DATE_SUB(CURDATE(), INTERVAL 8 WEEK)
    AND s.halaqahid = ?
    GROUP BY YEARWEEK(t.tasmik_date, 3)
    ORDER BY yearweek ASC
");
$stmt->bind_param("s", $halaqahId);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    // Format the week start date as "Week of Mon DD"
    $weekStart = date('M d', strtotime($row['week_start_date']));
    $weeksLabels[] = "Week of " . $weekStart;
    $submissionCounts[] = (int)$row['submission_count'];
}

// Get class monthly progress
$stmt = $conn->prepare("
    SELECT MONTH(t.tasmik_date) as month, 
           SUM(t.end_page - t.start_page + 1) as pages
    FROM tasmik t
    JOIN student s ON t.studentid = s.studentid
    WHERE s.halaqahid = ? AND YEAR(t.tasmik_date) = ? AND t.status = 'accepted'
    GROUP BY MONTH(t.tasmik_date)
");
$stmt->bind_param("si", $halaqahId, $currentYear);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $classMonthlyProgress[$row['month']] = (int)$row['pages'];
}

// Calculate progress statistics for each student
if (!empty($students)) {
    $totalKpiAchievement = 0;
    $totalPagesRead = 0;

    foreach ($students as $index => $student) {
        $studentId = $student['studentid'];

        // Get student's total pages and juzuk progress
        $stmt = $conn->prepare("
            SELECT 
                SUM(end_page - start_page + 1) as total_pages,
                COUNT(DISTINCT juzuk) as juzuk_count
            FROM tasmik
            WHERE studentid = ? AND status = 'accepted'
        ");
        $stmt->bind_param("s", $studentId);
        $stmt->execute();
        $result = $stmt->get_result();
        $progressData = $result->fetch_assoc();

        $totalPages = $progressData['total_pages'] ?: 0;
        $juzukCount = $progressData['juzuk_count'] ?: 0;

        // Calculate KPI achievement
        $kpiTarget = getJuzukKPI($student['form']);
        $kpiPercentage = $kpiTarget > 0 ? min(100, round(($juzukCount / $kpiTarget) * 100)) : 0;

        // Add to class totals
        $totalKpiAchievement += $kpiPercentage;
        $totalPagesRead += $totalPages;

        // Store progress data
        $students[$index]['progress'] = [
            'total_pages' => $totalPages,
            'juzuk_count' => $juzukCount,
            'kpi_target' => $kpiTarget,
            'kpi_percentage' => $kpiPercentage
        ];
    }

    // Calculate class average stats
    $studentCount = count($students);
    if ($studentCount > 0) {
        $classKpiAchievement = round($totalKpiAchievement / $studentCount);
        $classAveragePages = round($totalPagesRead / $studentCount);
    }

    // Sort students by KPI achievement (descending)
    usort($students, function ($a, $b) {
        return $b['progress']['kpi_percentage'] - $a['progress']['kpi_percentage'];
    });
}

// Helper functions
function progressColorClass($percentage)
{
    if ($percentage >= 90) return 'success';
    if ($percentage >= 70) return 'info';
    if ($percentage >= 50) return 'primary';
    if ($percentage >= 25) return 'warning';
    return 'danger';
}

function getStudentRowClass($kpiPercentage)
{
    if ($kpiPercentage < 30) return 'table-danger-light';
    if ($kpiPercentage < 50) return 'table-warning-light';
    if ($kpiPercentage >= 90) return 'table-success-light';
    return '';
}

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
        <div class="page-header d-flex flex-wrap align-items-center justify-content-between mb-4">
            <div class="page-title-container">
                <h2 class="fw-bold pb-0 mb-2">Halaqah: <?= htmlspecialchars($halaqahName) ?></h2>
                <p class="text-muted mb-0 fs-6"><i class="fas fa-users me-1"></i> <?= count($students) ?> students enrolled</p>
            </div>
            <div class="mt-3 mt-md-0">
                <a href="student_progress.php" class="btn btn-outline-primary btn-sm px-3 d-flex align-items-center">
                    <i class="fas fa-chevron-left me-2"></i>
                    <span>Back to Overview</span>
                </a>
            </div>
        </div>

        <!-- Halaqah Overview Stats -->
        <div class="row mb-4">
            <!-- KPI Achievement Card -->
            <div class="col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-primary bubble-shadow-small">
                                    <i class="fas fa-chart-pie"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">KPI Achievement</p>
                                    <h4 class="card-title"><?= $classKpiAchievement ?>%</h4>
                                    <div class="progress" style="height: 4px;">
                                        <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $classKpiAchievement ?>%" aria-valuenow="<?= $classKpiAchievement ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <p class="text-muted mt-1 mb-0"><small>Class Average</small></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pages Read Card -->
            <div class="col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-success bubble-shadow-small">
                                    <i class="fas fa-book-open"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Pages Read</p>
                                    <h4 class="card-title"><?= $classAveragePages ?></h4>
                                    <div class="progress" style="height: 4px;">
                                        <div class="progress-bar bg-success" role="progressbar" style="width: <?= min(100, $classAveragePages / 10) ?>%" aria-valuenow="<?= $classAveragePages ?>" aria-valuemin="0" aria-valuemax="604"></div>
                                    </div>
                                    <p class="text-muted mt-1 mb-0"><small>Average per Student</small></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Students Count Card -->
            <div class="col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-warning bubble-shadow-small">
                                    <i class="fas fa-users"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Students</p>
                                    <h4 class="card-title"><?= count($students) ?></h4>
                                    <div class="progress" style="height: 4px;">
                                        <div class="progress-bar bg-warning" role="progressbar" style="width: 100%" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <p class="text-muted mt-1 mb-0"><small>Total in halaqah</small></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pending Reviews Card -->
            <div class="col-md-3">
                <div class="card card-stats card-round">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-info bubble-shadow-small">
                                    <i class="fas fa-clock"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Pending Reviews</p>
                                    <h4 class="card-title"><?= $pendingTasmikCount ?></h4>
                                    <div class="progress" style="height: 4px;">
                                        <div class="progress-bar bg-info" role="progressbar" style="width: <?= min(100, $pendingTasmikCount * 5) ?>%" aria-valuenow="<?= $pendingTasmikCount ?>" aria-valuemin="0" aria-valuemax="20"></div>
                                    </div>
                                    <p class="text-muted mt-1 mb-0"><small>Awaiting assessment</small></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Progress Chart for selected halaqah -->
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <div class="card-title">Progress Overview</div>
                        <div class="card-category">Pages read in <?= date('Y') ?></div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="classMonthlyProgress"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <div class="card-title">Individual Student Progress</div>
                        <div class="card-category">KPI achievement by student</div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="studentComparisonChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Student Progress Board -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center flex-nowrap">
                                <h4 class="card-title mb-0 mr-3 text-nowrap">Student Progress</h4>
                            </div>
                            <div class="d-flex align-items-center">
                                <div id="studentTableSearch"></div>
                                <a href="../teacher/print_progress_report.php?halaqah=<?= $halaqahId ?>"
                                    class="btn btn-primary btn-round print-button ml-3" target="_blank">
                                    <i class="fas fa-print mr-2" style="margin-right: 5px;"></i>Report
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped" id="studentTable">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>KPI Target</th>
                                        <th class="w-15">Progress</th>
                                        <th>Status</th>
                                        <th>Pages</th>
                                        <th class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($students as $student): ?>
                                        <tr class="<?= getStudentRowClass($student['progress']['kpi_percentage']) ?>">
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar avatar-sm">
                                                        <?php if (!empty($student['profile_image'])): ?>
                                                            <img src="<?= htmlspecialchars($student['profile_image']) ?>"
                                                                alt="<?= htmlspecialchars(ucwords($student['full_name'])) ?>"
                                                                class="avatar-img rounded-circle shadow-sm border border-light">
                                                        <?php else: ?>
                                                            <span class="avatar-text rounded-circle bg-<?= getGenderColor($student['gender']) ?> shadow-sm">
                                                                <?= strtoupper(substr($student['full_name'], 0, 1)) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="ms-3">
                                                        <h6 class="mb-0 fw-bold"><?= htmlspecialchars(ucwords($student['full_name'])) ?></h6>
                                                        <small class="text-muted"><?= htmlspecialchars($student['form']) ?> (<?= htmlspecialchars($student['class']) ?>)</small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="target-display">
                                                    <span class="target-number"><?= $student['progress']['kpi_target'] ?></span>
                                                    <span class="target-label">Juzuk</span>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-column">
                                                    <div class="d-flex justify-content-between mb-1">
                                                        <span class="fw-bold"><?= $student['progress']['kpi_percentage'] ?>%</span>
                                                        <span class="text-muted"><?= $student['progress']['juzuk_count'] ?>/<?= $student['progress']['kpi_target'] ?> Juzuk</span>
                                                    </div>
                                                    <div class="progress" style="height: 6px;">
                                                        <div class="progress-bar bg-<?= progressColorClass($student['progress']['kpi_percentage']) ?>"
                                                            role="progressbar"
                                                            style="width: <?= $student['progress']['kpi_percentage'] ?>%"
                                                            aria-valuenow="<?= $student['progress']['kpi_percentage'] ?>"
                                                            aria-valuemin="0"
                                                            aria-valuemax="100">
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <?php
                                                // More granular progress status categories
                                                if ($student['progress']['kpi_percentage'] < 15): ?>
                                                    <small class="text-danger"><i class="fas fa-exclamation-triangle"></i> Critical attention needed</small>
                                                <?php elseif ($student['progress']['kpi_percentage'] < 30): ?>
                                                    <small class="text-danger"><i class="fas fa-exclamation-circle"></i> Below target</small>
                                                <?php elseif ($student['progress']['kpi_percentage'] < 50): ?>
                                                    <small class="text-warning"><i class="fas fa-exclamation"></i> Needs improvement</small>
                                                <?php elseif ($student['progress']['kpi_percentage'] < 70): ?>
                                                    <small class="text-warning"><i class="fas fa-info-circle"></i> On track</small>
                                                <?php elseif ($student['progress']['kpi_percentage'] < 90): ?>
                                                    <small class="text-success"><i class="fas fa-check-circle"></i> Good progress</small>
                                                <?php else: ?>
                                                    <small class="text-primary"><i class="fas fa-medal"></i> Outstanding achievement</small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="pages-badge">
                                                    <i class="fas fa-book-open text-muted mr-1" style="margin-right: 5px;"></i> <?= $student['progress']['total_pages'] ?>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <a href="../student/tasmik_progress.php?studentid=<?= htmlspecialchars($student['studentid']) ?>"
                                                    class="btn btn-primary btn-round btn-sm" data-toggle="tooltip" title="View Details">
                                                    <i class="fa fa-external-link-alt mr-1" style="margin-right: 5px;"></i> View Details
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
    </div>
</div>

<style>
    .avatar {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        font-size: 14px;
        font-weight: 600;
    }

    .avatar-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .avatar-text {
        display: flex;
        width: 100%;
        height: 100%;
        align-items: center;
        justify-content: center;
        color: #fff;
    }

    .shadow-sm {
        box-shadow: 0 .125rem .25rem rgba(0, 0, 0, .075) !important;
    }

    .fw-bold {
        font-weight: 600;
    }

    .w-15 {
        width: 15%;
    }

    /* Custom search styling for better alignment */
    .dataTables_filter {
        display: flex;
        align-items: center;
    }

    .dataTables_filter label {
        display: flex;
        align-items: center;
        margin-bottom: 0;
        white-space: nowrap;
    }

    .dataTables_filter input {
        margin-left: 8px;
        height: 35px;
        border-radius: 4px;
        border: 1px solid #ebedf2;
        padding: 0 10px;
        width: 220px;
    }

    #studentTableSearch {
        margin-right: 10px;
    }

    /* Improve responsive behavior */
    @media (max-width: 767px) {
        .dataTables_filter {
            margin-bottom: 10px;
        }
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize DataTable for student table
        var studentTable = $('#studentTable').DataTable({
            responsive: true,
            language: {
                search: "Search students:",
                lengthMenu: "Show _MENU_ students per page",
                info: "Showing _START_ to _END_ of _TOTAL_ students",
                emptyTable: "No students available"
            },
            dom: '<"top"lf>rt<"bottom"ip><"clear">',
            pageLength: 10,
            lengthMenu: [5, 10, 25, 50, 100],
            columnDefs: [{
                orderable: false,
                targets: [5]
            }],
            order: [
                [2, 'desc']
            ],
            initComplete: function() {
                $('#studentTableSearch').html($('#studentTable_filter'));
            }
        });

        // Class progress chart
        var classMonthlyCtx = document.getElementById('classMonthlyProgress').getContext('2d');
        var classProgressChart = new Chart(classMonthlyCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($monthNames) ?>,
                datasets: [{
                    label: 'Pages',
                    data: <?= json_encode(array_values($classMonthlyProgress)) ?>,
                    backgroundColor: '#1572E8',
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
                        text: 'Monthly Progress (Pages Read in <?= date('Y') ?>)'
                    }
                }
            }
        });

        // Student comparison chart
        var studentNames = [];
        var studentKpiData = [];
        var studentColors = [];

        <?php
        // Get top 10 students by KPI percentage (we already sorted them earlier)
        $topStudents = array_slice($students, 0, min(10, count($students)));
        foreach ($topStudents as $index => $student):
            // Generate a color gradient from green (high) to red (low)
            $hue = 120 * ($student['progress']['kpi_percentage'] / 100); // 120 is green, 0 is red
        ?>
            studentNames.push('<?= addslashes(explode(' ', $student['full_name'])[0]) ?>');
            studentKpiData.push(<?= $student['progress']['kpi_percentage'] ?>);
            studentColors.push('hsl(<?= $hue ?>, 70%, 50%)');
        <?php endforeach; ?>

        var studentComparisonCtx = document.getElementById('studentComparisonChart').getContext('2d');
        var studentComparisonChart = new Chart(studentComparisonCtx, {
            type: 'bar',
            data: {
                labels: studentNames,
                datasets: [{
                    label: 'KPI Achievement (%)',
                    data: studentKpiData,
                    backgroundColor: studentColors,
                    borderRadius: 5,
                    borderWidth: 0
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        beginAtZero: true,
                        max: 100
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
    });
</script>

<?php include '../include/footer.php'; ?>