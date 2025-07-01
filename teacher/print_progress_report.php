<?php
// Database connection
require_once '../database/db_connection.php';

// Get halaqah ID from URL parameter
$halaqahId = isset($_GET['halaqah']) ? $_GET['halaqah'] : null;

if (!$halaqahId) {
    echo "Error: No halaqah specified.";
    exit;
}

// Juzuk page ranges
$juzukPageRanges = [
    1 => ['start' => 1, 'end' => 21],
    2 => ['start' => 22, 'end' => 41],
    // ...remaining ranges (as in the original file)
    30 => ['start' => 582, 'end' => 604]
];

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
$halaqahName = "";
$students = [];
$classKpiAchievement = 0;
$classAveragePages = 0;
$formDistribution = [];

try {
    // Get halaqah name
    $stmt = $conn->prepare("SELECT halaqahname FROM halaqah WHERE halaqahid = ?");
    $stmt->bind_param("s", $halaqahId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $halaqahData = $result->fetch_assoc();
        $halaqahName = $halaqahData['halaqahname'];
    } else {
        echo "Error: Halaqah not found.";
        exit;
    }
    
    // Get teacher name
    $teacherName = "";
    $stmt = $conn->prepare("
        SELECT CONCAT(u.firstname, ' ', u.lastname) AS teacher_name 
        FROM teacher t
        JOIN users u ON t.userid = u.userid
        WHERE t.halaqahid = ?
        LIMIT 1
    ");
    $stmt->bind_param("s", $halaqahId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $teacherData = $result->fetch_assoc();
        $teacherName = $teacherData['teacher_name'];
    }

    // Get all students in the halaqah
    $stmt = $conn->prepare("
        SELECT s.studentid, CONCAT(u.firstname, ' ', u.lastname) AS full_name, 
               s.form, s.class, s.gender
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
                    COUNT(DISTINCT juzuk) as juzuk_count,
                    MAX(juzuk) as current_juzuk
                FROM tasmik
                WHERE studentid = ? AND status = 'accepted'
            ");
            $stmt->bind_param("s", $studentId);
            $stmt->execute();
            $result = $stmt->get_result();
            $progressData = $result->fetch_assoc();

            $totalPages = $progressData['total_pages'] ?: 0;
            $juzukCount = $progressData['juzuk_count'] ?: 0;
            $currentJuzuk = $progressData['current_juzuk'] ?: 0;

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
                'current_juzuk' => $currentJuzuk,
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
    }

    // Sort students by form, then class, then name
    usort($students, function ($a, $b) {
        if ($a['form'] !== $b['form']) {
            return strcmp($a['form'], $b['form']);
        }
        if ($a['class'] !== $b['class']) {
            return strcmp($a['class'], $b['class']);
        }
        return strcmp($a['full_name'], $b['full_name']);
    });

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
    <title>Student Progress Report - <?= htmlspecialchars($halaqahName) ?></title>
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
            background-color: #4caf50;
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
        
        .class-heading {
            display: flex;
            align-items: center;
            margin: 15px 0 10px;
        }
        
        .class-heading::before {
            content: "»";
            margin-right: 8px;
            color: #1976D2;
            font-weight: bold;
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
            
            /* Add page breaks before each form section */
            .section-title {
                page-break-before: always;
            }
            
            /* But avoid page break before the first form section */
            .section-title:first-of-type {
                page-break-before: avoid;
            }
            
            /* Ensure that tables don't get split across pages */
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
                <h1>Student Tasmik Progress Report</h1>
                <h2><?= htmlspecialchars($halaqahName) ?></h2>
            </div>
            <div class="school-logo" style="visibility: hidden;">
                <!-- This is just a placeholder for alignment -->
            </div>
        </div>
        
        <!-- Meta Information -->
        <div class="meta-info">
            <div class="item">
                <strong>Teacher:</strong> <?= htmlspecialchars(ucwords($teacherName)) ?>
            </div>
            <div class="item">
                <strong>Academic Year:</strong> <?= date('Y') ?>
            </div>
            <div class="item">
                <strong>Date Generated:</strong> <?= date('d F Y') ?>
            </div>
            <div class="item">
                <strong>Total Students:</strong> <?= count($students) ?>
            </div>
        </div>
        
        <!-- Performance Summary -->
        <div class="summary-box">
            <h3>Class Performance Summary</h3>
            <div class="summary-grid">
                <div class="summary-item">
                    <span class="summary-value"><?= $classKpiAchievement ?>%</span>
                    <span class="summary-label">Average KPI Achievement</span>
                </div>
                <div class="summary-item">
                    <span class="summary-value"><?= $classAveragePages ?></span>
                    <span class="summary-label">Average Pages Read</span>
                </div>
                <div class="summary-item">
                    <span class="summary-value"><?= array_sum($formDistribution) ?></span>
                    <span class="summary-label">Total Students</span>
                </div>
            </div>
        </div>
        
        <!-- Form Distribution -->
        <h3>Class Distribution</h3>
        <table class="distribution-table">
            <tr>
                <th>Form</th>
                <th>Number of Students</th>
            </tr>
            <?php foreach ($formDistribution as $form => $count): ?>
            <tr>
                <td><span class="badge"><?= htmlspecialchars($form) ?></span></td>
                <td><?= $count ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
        
        <!-- Student Progress Table -->
        <h3>Individual Student Progress</h3>
        
        <?php
        $currentForm = null;
        $currentClass = null;
        
        foreach ($students as $index => $student):
            // Add form heading if form changes
            if ($student['form'] !== $currentForm):
                $currentForm = $student['form'];
                $currentClass = null;
        ?>
            <div class="section-title">Form <?= htmlspecialchars($currentForm) ?></div>
        <?php endif; ?>
        
        <?php 
            // Add class subheading if class changes within the same form
            if ($student['class'] !== $currentClass):
                $currentClass = $student['class'];
        ?>
            <div class="class-heading">
                <h4>Class <?= htmlspecialchars($currentClass) ?></h4>
            </div>
            <table>
                <tr>
                    <th style="width: 30%;">Student</th>
                    <th style="width: 15%;">KPI Target</th>
                    <th style="width: 15%;">Current Juzuk</th>
                    <th style="width: 25%;">Progress</th>
                    <th style="width: 15%;">Pages Read</th>
                </tr>
        <?php endif; ?>
                
                <tr>
                    <td><?= htmlspecialchars(ucwords($student['full_name'])) ?></td>
                    <td><?= $student['progress']['kpi_target'] ?> Juzuk</td>
                    <td>
                        <?php if ($student['progress']['current_juzuk'] > 0): ?>
                            <span class="badge">Juzuk <?= $student['progress']['current_juzuk'] ?></span>
                            <!-- <small>(<?= $student['progress']['juzuk_count'] ?> completed)</small> -->
                        <?php else: ?>
                            Not started
                        <?php endif; ?>
                    </td>
                    <td>
                        <div>
                            <?= $student['progress']['kpi_percentage'] ?>% Complete
                        </div>
                        <div class="progress-container">
                            <div class="progress-bar progress-<?= progressColorClass($student['progress']['kpi_percentage']) ?>" 
                                 style="width: <?= $student['progress']['kpi_percentage'] ?>%"></div>
                        </div>
                    </td>
                    <td><?= $student['progress']['total_pages'] ?></td>
                </tr>
                
        <?php 
            // Close the table if this is the last student in this class
            // or if the next student is in a different class/form
            $isLastStudent = ($index === count($students) - 1);
            $nextStudentDifferentClass = !$isLastStudent && 
                                        ($students[$index + 1]['form'] !== $currentForm || 
                                         $students[$index + 1]['class'] !== $currentClass);
            
            if ($isLastStudent || $nextStudentDifferentClass):
        ?>
            </table>
        <?php endif; ?>
        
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