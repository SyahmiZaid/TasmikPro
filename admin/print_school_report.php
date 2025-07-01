<?php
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

// Function to get progress color class
function progressColorClass($percentage)
{
    if ($percentage >= 90) return 'success';
    if ($percentage >= 70) return 'info';
    if ($percentage >= 50) return 'primary';
    if ($percentage >= 25) return 'warning';
    return 'danger';
}

// Initialize variables
$currentYear = date('Y');
$monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$schoolMonthlyProgress = array_fill_keys(range(1, 12), 0);

// School-wide statistics
$totalStudents = 0;
$totalTeachers = 0;
$totalHalaqahs = 0;
$totalTasmikSubmissions = 0;
$avgSchoolKpi = 0;
$activeStudentsPercentage = 0;
$formDistribution = [];

// Get all halaqahs with statistics
$halaqahs = [];
try {
    $halaqahsResult = $conn->query("
        SELECT 
            h.halaqahid, 
            h.halaqahname, 
            COUNT(DISTINCT s.studentid) as student_count,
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
        
        // Get the teacher name for this halaqah
        $teacherName = "";
        $stmt = $conn->prepare("
            SELECT CONCAT(u.firstname, ' ', u.lastname) AS teacher_name 
            FROM teacher t
            JOIN users u ON t.userid = u.userid
            WHERE t.halaqahid = ?
            LIMIT 1
        ");
        $stmt->bind_param("s", $row['halaqahid']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $teacherData = $result->fetch_assoc();
            $teacherName = $teacherData['teacher_name'];
        }
        
        // Get KPI achievement for this halaqah
        $halaqahKPI = 0;
        $stmt = $conn->prepare("
            SELECT s.studentid, s.form, COUNT(DISTINCT t.juzuk) as juzuk_count
            FROM student s
            LEFT JOIN tasmik t ON s.studentid = t.studentid AND t.status = 'accepted'
            WHERE s.halaqahid = ?
            GROUP BY s.studentid
        ");
        $stmt->bind_param("s", $row['halaqahid']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $totalKpiForHalaqah = 0;
        $studentCount = 0;
        while ($student = $result->fetch_assoc()) {
            $studentCount++;
            $kpiTarget = getJuzukKPI($student['form']);
            $kpiPercentage = $kpiTarget > 0 ? min(100, round(($student['juzuk_count'] / $kpiTarget) * 100)) : 0;
            $totalKpiForHalaqah += $kpiPercentage;
        }
        
        $halaqahKPI = $studentCount > 0 ? round($totalKpiForHalaqah / $studentCount) : 0;
        
        // Get form distribution for this halaqah
        $formDistributionForHalaqah = [];
        $stmt = $conn->prepare("
            SELECT form, COUNT(*) as count
            FROM student
            WHERE halaqahid = ?
            GROUP BY form
        ");
        $stmt->bind_param("s", $row['halaqahid']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($formRow = $result->fetch_assoc()) {
            $formDistributionForHalaqah[$formRow['form']] = $formRow['count'];
            
            // Add to overall form distribution
            if (!isset($formDistribution[$formRow['form']])) {
                $formDistribution[$formRow['form']] = $formRow['count'];
            } else {
                $formDistribution[$formRow['form']] += $formRow['count'];
            }
        }
        
        $halaqahs[] = [
            'id' => $row['halaqahid'],
            'name' => $row['halaqahname'],
            'teacher' => $teacherName,
            'student_count' => $row['student_count'],
            'tasmik_count' => $row['tasmik_count'],
            'total_pages' => $row['total_pages'],
            'avg_pages' => $avgPages,
            'kpi_percentage' => $halaqahKPI,
            'form_distribution' => $formDistributionForHalaqah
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

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School-wide Tasmik Progress Report</title>
    <style>
        /* Print-friendly styles with enhanced design */
        @page {
            size: A4;
            margin: 1cm;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            font-size: 11pt;
            line-height: 1.5;
            color: #333;
            background: #fff;
            margin: 0;
            padding: 0;
            position: relative;
        }
        
        /* Subtle background watermark */
        body::before {
            content: "TasmikPro";
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 6rem;
            color: rgba(0, 0, 0, 0.03);
            z-index: -1;
            white-space: nowrap;
        }
        
        .container {
            max-width: 100%;
            padding: 15px;
        }
        
        .header {
            text-align: center;
            padding-bottom: 20px;
            border-bottom: 2px solid #1976D2;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .header-content {
            flex: 1;
            text-align: center;
        }
        
        .school-logo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background-color: #f5f5f5;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: #1976D2;
            font-size: 16px;
            border: 2px solid #1976D2;
        }
        
        h1, h2, h3, h4 {
            margin-top: 0;
            color: #1976D2;
        }
        
        h1 {
            font-size: 22pt;
            margin-bottom: 5px;
            color: #0D47A1;
        }
        
        h2 {
            font-size: 16pt;
            color: #1976D2;
        }
        
        h3 {
            font-size: 14pt;
            color: #1976D2;
            border-bottom: 1px solid #e0e0e0;
            padding-bottom: 5px;
            margin-top: 20px;
        }
        
        h4 {
            font-size: 12pt;
            color: #1976D2;
            margin: 15px 0 10px;
        }
        
        .meta-info {
            margin-bottom: 25px;
            background-color: #f9f9f9;
            padding: 12px;
            border-radius: 8px;
            border-left: 4px solid #1976D2;
        }
        
        .meta-info .item {
            display: inline-block;
            margin-right: 30px;
        }
        
        .summary-box {
            border: none;
            padding: 20px;
            margin-bottom: 30px;
            background-color: #f1f8ff;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        .summary-box h3 {
            margin-top: 0;
            border-bottom: 1px solid #cce5ff;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        
        .summary-grid {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
        }
        
        .summary-item {
            width: 30%;
            text-align: center;
            background-color: white;
            padding: 15px 10px;
            border-radius: 8px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            margin-bottom: 15px;
        }
        
        .summary-value {
            font-size: 28pt;
            font-weight: bold;
            display: block;
            color: #1976D2;
            line-height: 1.1;
        }
        
        .summary-label {
            font-size: 10pt;
            color: #666;
            margin-top: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
            page-break-inside: auto;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        
        tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }
        
        th, td {
            border: 1px solid #e0e0e0;
            padding: 8px 12px;
            text-align: left;
        }
        
        th {
            background-color: #f1f8ff;
            font-weight: bold;
            color: #1976D2;
            text-transform: uppercase;
            font-size: 9pt;
            letter-spacing: 0.5px;
        }
        
        tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        
        tbody tr:hover {
            background-color: #f1f8ff;
        }
        
        .section-title {
            background-color: #1976D2;
            color: white;
            padding: 8px 15px;
            margin-top: 25px;
            margin-bottom: 15px;
            font-weight: bold;
            border-radius: 4px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
            page-break-before: always;
        }
        
        .section-title:first-of-type {
            page-break-before: avoid;
        }
        
        .progress-container {
            width: 100%;
            background-color: #e0e0e0;
            height: 12px;
            border-radius: 6px;
            overflow: hidden;
            margin-top: 5px;
        }
        
        .progress-bar {
            height: 100%;
            box-shadow: 0 0 2px rgba(0,0,0,0.1);
        }
        
        .progress-danger { background-color: #f44336; }
        .progress-warning { background-color: #ff9800; }
        .progress-primary { background-color: #2196f3; }
        .progress-info { background-color: #00bcd4; }
        .progress-success { background-color: #4caf50; }
        
        .footer {
            text-align: center;
            margin-top: 40px;
            padding-top: 15px;
            font-size: 9pt;
            color: #666;
            border-top: 1px solid #e0e0e0;
        }
        
        .badge {
            display: inline-block;
            padding: 3px 7px;
            border-radius: 50px;
            font-size: 9pt;
            font-weight: bold;
            background-color: #f1f8ff;
            color: #1976D2;
            margin-right: 5px;
        }
        
        .distribution-table {
            width: auto;
            min-width: 30%;
        }
        
        .distribution-table th:last-child,
        .distribution-table td:last-child {
            text-align: center;
        }
        
        .page-number {
            position: absolute;
            bottom: 5px;
            right: 5px;
            font-size: 8pt;
            color: #aaa;
        }
        
        .month-progress-grid {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -5px;
        }
        
        .month-block {
            width: calc(25% - 10px);
            margin: 5px;
            padding: 10px;
            background-color: #f9f9f9;
            border-radius: 5px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            text-align: center;
        }
        
        .month-title {
            font-weight: bold;
            color: #666;
            margin-bottom: 5px;
        }
        
        .month-value {
            font-size: 18px;
            font-weight: bold;
            color: #1976D2;
        }
        
        /* Print-specific styles */
        @media print {
            .no-print {
                display: none;
            }
            
            a {
                text-decoration: none;
                color: #000;
            }
            
            body {
                font-size: 10pt;
            }
            
            .header {
                margin-bottom: 20px;
            }
            
            h1 {
                font-size: 18pt;
            }
            
            h2 {
                font-size: 14pt;
            }
            
            h3 {
                font-size: 12pt;
            }
            
            .summary-value {
                font-size: 20pt;
            }
            
            .footer {
                margin-top: 20px;
            }
            
            .summary-box {
                padding: 15px;
            }
            
            table {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Report Header -->
        <div class="header">
            <div class="school-logo">
                <!-- Replace this with your actual school logo -->
                LOGO
            </div>
            <div class="header-content">
                <h1>School-wide Tasmik Progress Report</h1>
                <h2>Academic Year <?= date('Y') ?></h2>
            </div>
            <div class="school-logo" style="visibility: hidden;">
                <!-- This is just a placeholder for alignment -->
            </div>
        </div>
        
        <!-- Meta Information -->
        <div class="meta-info">
            <div class="item">
                <strong>Total Halaqahs:</strong> <?= $totalHalaqahs ?>
            </div>
            <div class="item">
                <strong>Total Students:</strong> <?= $totalStudents ?>
            </div>
            <div class="item">
                <strong>Total Teachers:</strong> <?= $totalTeachers ?>
            </div>
            <div class="item">
                <strong>Date Generated:</strong> <?= date('d F Y') ?>
            </div>
        </div>
        
        <!-- Performance Summary -->
        <div class="summary-box">
            <h3>School Performance Summary</h3>
            <div class="summary-grid">
                <div class="summary-item">
                    <span class="summary-value"><?= $avgSchoolKpi ?>%</span>
                    <span class="summary-label">Average KPI Achievement</span>
                </div>
                <div class="summary-item">
                    <span class="summary-value"><?= $totalTasmikSubmissions ?></span>
                    <span class="summary-label">Tasmik Submissions</span>
                </div>
                <div class="summary-item">
                    <span class="summary-value"><?= $activeStudentsPercentage ?>%</span>
                    <span class="summary-label">Active Students</span>
                </div>
            </div>
        </div>
        
        <!-- Form Distribution -->
        <h3>Student Distribution by Form</h3>
        <table class="distribution-table">
            <tr>
                <th>Form</th>
                <th>Number of Students</th>
                <th>Percentage</th>
            </tr>
            <?php foreach ($formDistribution as $form => $count): ?>
            <tr>
                <td><span class="badge"><?= htmlspecialchars($form) ?></span></td>
                <td><?= $count ?></td>
                <td><?= round(($count / $totalStudents) * 100, 1) ?>%</td>
            </tr>
            <?php endforeach; ?>
            <tr style="font-weight:bold; background-color:#f1f8ff;">
                <td>Total</td>
                <td><?= $totalStudents ?></td>
                <td>100%</td>
            </tr>
        </table>
        
        <!-- Monthly Progress Summary -->
        <h3>Monthly Progress (<?= date('Y') ?>)</h3>
        <div class="month-progress-grid">
            <?php foreach ($monthNames as $index => $month): 
                $monthNum = $index + 1;
            ?>
                <div class="month-block">
                    <div class="month-title"><?= $month ?></div>
                    <div class="month-value"><?= $schoolMonthlyProgress[$monthNum] ?></div>
                    <div><small>pages</small></div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Halaqah Performance Table -->
        <div class="section-title">Halaqah Performance Comparison</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 25%;">Halaqah Name</th>
                    <th style="width: 20%;">Teacher</th>
                    <th style="width: 10%;">Students</th>
                    <th style="width: 15%;">KPI Achievement</th>
                    <th style="width: 15%;">Pages Read</th>
                    <th style="width: 15%;">Avg. Pages</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($halaqahs as $halaqah): 
                    $progressClass = '';
                    if ($halaqah['kpi_percentage'] < 30) $progressClass = 'progress-danger';
                    else if ($halaqah['kpi_percentage'] < 50) $progressClass = 'progress-warning';
                    else if ($halaqah['kpi_percentage'] < 70) $progressClass = 'progress-primary';
                    else if ($halaqah['kpi_percentage'] < 90) $progressClass = 'progress-info';
                    else $progressClass = 'progress-success';
                ?>
                <tr>
                    <td><?= htmlspecialchars($halaqah['name']) ?></td>
                    <td><?= htmlspecialchars($halaqah['teacher']) ?></td>
                    <td><?= $halaqah['student_count'] ?></td>
                    <td>
                        <div><?= $halaqah['kpi_percentage'] ?>%</div>
                        <div class="progress-container">
                            <div class="progress-bar <?= $progressClass ?>" style="width: <?= $halaqah['kpi_percentage'] ?>%"></div>
                        </div>
                    </td>
                    <td><?= $halaqah['total_pages'] ?></td>
                    <td><?= $halaqah['avg_pages'] ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Individual Halaqah Details -->
        <div class="section-title">Individual Halaqah Details</div>
        
        <?php foreach ($halaqahs as $halaqah): ?>
            <h4><?= htmlspecialchars($halaqah['name']) ?></h4>
            <table>
                <tr>
                    <th style="width: 30%;">Category</th>
                    <th style="width: 70%;">Details</th>
                </tr>
                <tr>
                    <td>Teacher</td>
                    <td><?= htmlspecialchars($halaqah['teacher']) ?></td>
                </tr>
                <tr>
                    <td>Students</td>
                    <td><?= $halaqah['student_count'] ?></td>
                </tr>
                <tr>
                    <td>KPI Achievement</td>
                    <td>
                        <?= $halaqah['kpi_percentage'] ?>%
                        <div class="progress-container" style="width: 200px;">
                            <div class="progress-bar <?= progressColorClass($halaqah['kpi_percentage']) ?>" style="width: <?= $halaqah['kpi_percentage'] ?>%"></div>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td>Total Pages Read</td>
                    <td><?= $halaqah['total_pages'] ?></td>
                </tr>
                <tr>
                    <td>Average Pages per Student</td>
                    <td><?= $halaqah['avg_pages'] ?></td>
                </tr>
                <tr>
                    <td>Tasmik Submissions</td>
                    <td><?= $halaqah['tasmik_count'] ?></td>
                </tr>
                <tr>
                    <td>Student Distribution</td>
                    <td>
                        <?php foreach ($halaqah['form_distribution'] as $form => $count): ?>
                            <span class="badge"><?= htmlspecialchars($form) ?>: <?= $count ?></span>
                        <?php endforeach; ?>
                    </td>
                </tr>
            </table>
        <?php endforeach; ?>

        <!-- Footer -->
        <div class="footer">
            <p>
                Generated by TasmikPro System on <?= date('d F Y') ?> at <?= date('h:i A') ?>
            </p>
            <div class="page-number">Page 1</div>
        </div>
        
        <!-- Print Button (only visible on screen) -->
        <div class="no-print" style="text-align: center; margin-top: 30px;">
            <button onclick="window.print();" style="padding: 12px 25px; background: #1976D2; color: white; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; box-shadow: 0 2px 5px rgba(0,0,0,0.2);">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16" style="vertical-align: text-bottom; margin-right: 5px;">
                    <path d="M5 1a2 2 0 0 0-2 2v1h10V3a2 2 0 0 0-2-2H5zm6 8H5a1 1 0 0 0-1 1v3a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1v-3a1 1 0 0 0-1-1z"/>
                    <path d="M0 7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2h-1v-2a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v2H2a2 2 0 0 1-2-2V7zm2.5 1a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1z"/>
                </svg>
                Print Report
            </button>
            
            <a href="student_progress.php" style="display: inline-block; margin-left: 10px; padding: 12px 25px; background: #6c757d; color: white; border: none; border-radius: 5px; text-decoration: none; font-size: 14px; box-shadow: 0 2px 5px rgba(0,0,0,0.2);">
                Back to Progress Page
            </a>
        </div>
    </div>

    <script>
        // Auto-trigger print dialog when the page loads
        window.onload = function() {
            // Short delay to ensure page renders completely
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
</body>
</html>