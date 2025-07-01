<?php
$pageTitle = "Dashboard";
$breadcrumb = "Pages / <a href='index.php' class='no-link-style'>Dashboard</a>";
include '../include/header.php';

// Fetch key metrics
$totalUsers = $conn->query("SELECT COUNT(*) AS count FROM users")->fetch_assoc()['count'];
$totalAnnouncements = $conn->query("SELECT COUNT(*) AS count FROM announcement")->fetch_assoc()['count'];
$totalTeachers = $conn->query("SELECT COUNT(*) AS count FROM users WHERE role = 'teacher'")->fetch_assoc()['count'];
$totalStudents = $conn->query("SELECT COUNT(*) AS count FROM users WHERE role = 'student'")->fetch_assoc()['count'];
$totalParents = $conn->query("SELECT COUNT(*) AS count FROM users WHERE role = 'parent'")->fetch_assoc()['count'];
$totalHalaqah = $conn->query("SELECT COUNT(*) AS count FROM halaqah")->fetch_assoc()['count'];

// Get admin details
$adminId = $_SESSION['userid'];
$adminDetails = $conn->query("SELECT firstname, lastname FROM users WHERE userid = '$adminId'")->fetch_assoc();

// Fetch recent announcements
$recentAnnouncements = $conn->query("SELECT title, message, target_audience, created_at FROM announcement ORDER BY created_at DESC LIMIT 5");

// Fetch new users
$newUsers = $conn->query("SELECT firstname, lastname, role, createdat FROM users ORDER BY createdat DESC LIMIT 5");

// Fetch active halaqahs with student counts
$activeHalaqah = $conn->query("
    SELECT h.halaqahname, COUNT(s.studentid) as student_count
    FROM halaqah h
    LEFT JOIN student s ON h.halaqahid = s.halaqahid
    GROUP BY h.halaqahid
    ORDER BY student_count DESC
    LIMIT 5
");

// Get monthly tasmik activity for the chart
$tasmikStats = $conn->query("
    SELECT MONTH(tasmik_date) as month, COUNT(*) AS count, status
    FROM tasmik 
    WHERE YEAR(tasmik_date) = YEAR(CURRENT_DATE())
    GROUP BY MONTH(tasmik_date), status
    ORDER BY month ASC
")->fetch_all(MYSQLI_ASSOC);

// Initialize monthly data with zeros
$acceptedData = array_fill(0, 12, 0);
$pendingData = array_fill(0, 12, 0);
$repeatedData = array_fill(0, 12, 0);

// Fill in the actual counts from database
foreach ($tasmikStats as $stat) {
    $month = $stat['month'] - 1;
    switch ($stat['status']) {
        case 'accepted':
            $acceptedData[$month] = $stat['count'];
            break;
        case 'pending':
            $pendingData[$month] = $stat['count'];
            break;
        case 'repeated':
            $repeatedData[$month] = $stat['count'];
            break;
    }
}

// Get yearly tasmik submissions
$yearlyData = [];
$currentYear = date('Y');

for ($i = 0; $i < 5; $i++) {
    $year = $currentYear - $i;
    $count = $conn->query("
        SELECT COUNT(*) as count FROM tasmik 
        WHERE YEAR(tasmik_date) = $year
    ")->fetch_assoc()['count'];

    $yearlyData[$i] = $count;
}

// Reverse to show oldest to newest
$yearlyData = array_reverse($yearlyData);

// Get recent tasmik submissions 
$recentTasmik = $conn->query("
    SELECT t.tasmik_date, t.status, CONCAT(u.firstname, ' ', u.lastname) as student_name,
           CONCAT(ut.firstname, ' ', ut.lastname) as teacher_name
    FROM tasmik t
    JOIN student s ON t.studentid = s.studentid
    JOIN users u ON s.userid = u.userid
    JOIN halaqah h ON s.halaqahid = h.halaqahid
    JOIN teacher tc ON h.halaqahid = tc.halaqahid
    JOIN users ut ON tc.userid = ut.userid
    ORDER BY t.submitted_at DESC
    LIMIT 5
");
?>

<!-- Required CSS for dashboard components -->
<style>
    /* Custom grid class for 5 equal columns */
    @media (min-width: 992px) {
        .col-lg-custom-5 {
            width: 20%;
            flex: 0 0 20%;
            max-width: 20%;
            padding-left: calc(var(--bs-gutter-x) * .5);
            padding-right: calc(var(--bs-gutter-x) * .5);
            position: relative;
        }
    }

    .card-body.chart-container {
        height: 400px;
        position: relative;
        overflow: hidden;
    }

    .avatar-title {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
    }

    /* Card height adjustment - making it more compact */
    .card-stats .card-body {
        min-height: 100px;
        /* Reduced from 130px */
        padding: 12px 15px;
        /* Slightly smaller padding */
    }

    /* Make card contents more compact */
    .card-stats .numbers p.card-category {
        margin-bottom: 5px;
        font-size: 0.85rem;
    }

    .card-stats .numbers h4.card-title {
        margin-bottom: 0;
        font-size: 1.5rem;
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

    .bg-gradient-danger {
        background: linear-gradient(135deg, #dc3545 0%, #b21f2d 100%);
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

    /* Empty state styling */
    .empty-state {
        background: linear-gradient(135deg, #f8f9fa 0%, #fff 100%);
        border-radius: 12px;
        margin: 10px;
    }

    /* Halaqah Table Styles */
    .halaqah-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }

    .halaqah-table th {
        padding: 12px 15px;
        font-size: 0.85rem;
        font-weight: 600;
        text-transform: uppercase;
        color: #495057;
        background-color: #f8f9fa;
        border-bottom: 1px solid #dee2e6;
    }

    .halaqah-table td {
        padding: 15px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f1f1;
    }

    .halaqah-icon {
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

    /* Icon Fix Styles */
    .icon-big {
        width: 45px;
        /* Reduced from 50px */
        height: 45px;
        /* Reduced from 50px */
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        margin-right: 15px;
    }

    .icon-big i {
        font-size: 20px;
        /* Reduced from 24px */
        color: #fff !important;
        /* Force icon color */
    }

    .icon-primary {
        background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
    }

    .icon-info {
        background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);
    }

    .icon-success {
        background: linear-gradient(135deg, #28a745 0%, #218838 100%);
    }

    .icon-warning {
        background: linear-gradient(135deg, #ffc107 0%, #d39e00 100%);
    }

    .icon-secondary {
        background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
    }

    .bubble-shadow-small {
        box-shadow: 0 2px 6px 0 rgba(0, 0, 0, 0.15);
    }

    /* MOBILE RESPONSIVE STYLES */
    @media (max-width: 991.98px) {
        .container {
            max-width: 100%;
            padding-left: 15px;
            padding-right: 15px;
        }

        .card-stats .card-body {
            min-height: 90px;
            /* Reduced from 120px */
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

        /* Halaqah table */
        .halaqah-table th,
        .halaqah-table td {
            padding: 8px 5px;
            font-size: 0.7rem;
        }

        .halaqah-icon {
            width: 30px;
            height: 30px;
            font-size: 14px;
            margin-right: 5px;
        }

        .halaqah-name {
            max-width: 80px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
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
                <h3 class="fw-bold mb-2">Welcome back, <?php echo ucwords(strtolower($adminDetails['firstname'])); ?>!</h3>
                <h6 class="op-7 mb-2">
                    <i class="fas fa-tachometer-alt me-1"></i> System Admin Dashboard
                </h6>
            </div>
            <div class="ms-md-auto py-2 py-md-0">
                <a href="../announcement/add_announcement.php" class="btn btn-label-info btn-round me-2 mb-2 mb-md-0">
                    <i class="fas fa-bullhorn me-2"></i>Add Announcement
                </a>
                <a href="manage_teacher.php" class="btn btn-primary btn-round">
                    <i class="fas fa-user-plus me-2"></i>Add Teacher
                </a>
            </div>
        </div>

        <!-- Enhanced Summary Cards - Updated for 5 equal width cards -->
        <div class="row">
            <div class="col-sm-6 col-md-4 col-lg-custom-5">
                <div class="card card-stats card-round shadow-sm progress-card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-primary bubble-shadow-small">
                                    <i class="fas fa-user"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Total Users</p>
                                    <h4 class="card-title"><?php echo $totalUsers; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-4 col-lg-custom-5">
                <div class="card card-stats card-round shadow-sm progress-card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-info bubble-shadow-small">
                                    <i class="fas fa-chalkboard-teacher"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Teachers</p>
                                    <h4 class="card-title"><?php echo $totalTeachers; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-4 col-lg-custom-5">
                <div class="card card-stats card-round shadow-sm progress-card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-success bubble-shadow-small">
                                    <i class="fas fa-user-graduate"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Students</p>
                                    <h4 class="card-title"><?php echo $totalStudents; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-4 col-lg-custom-5">
                <div class="card card-stats card-round shadow-sm progress-card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-warning bubble-shadow-small">
                                    <i class="fas fa-user-friends"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Parents</p>
                                    <h4 class="card-title"><?php echo $totalParents; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-4 col-lg-custom-5">
                <div class="card card-stats card-round shadow-sm progress-card">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-secondary bubble-shadow-small">
                                    <i class="fas fa-users"></i>
                                </div>
                            </div>
                            <div class="col col-stats ms-3 ms-sm-0">
                                <div class="numbers">
                                    <p class="card-category">Halaqah</p>
                                    <h4 class="card-title"><?php echo $totalHalaqah; ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tasmik Statistics Chart -->
        <div class="row">
            <div class="col-md-8">
                <div class="card card-round shadow-sm">
                    <div class="card-header bg-gradient-primary text-white">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-chart-line me-2"></i>
                                <h5 class="card-title mb-0">Tasmik Submission Statistics</h5>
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
                        <canvas id="tasmikChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Halaqah List -->
            <div class="col-md-4">
                <div class="card card-round shadow-sm">
                    <div class="card-header bg-gradient-info text-white">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-users me-2"></i>
                            <h5 class="card-title mb-0">Halaqah List</h5>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <table class="halaqah-table">
                            <thead>
                                <tr>
                                    <th style="width: 70%">HALAQAH</th>
                                    <th style="width: 30%; text-align: center">STUDENTS</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($activeHalaqah && $activeHalaqah->num_rows > 0):
                                    while ($halaqah = $activeHalaqah->fetch_assoc()):
                                        $color = "primary";
                                        if ($halaqah['student_count'] >= 15) $color = "success";
                                        else if ($halaqah['student_count'] >= 10) $color = "info";
                                        else if ($halaqah['student_count'] >= 5) $color = "warning";
                                ?>
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="halaqah-icon bg-<?php echo $color; ?>">
                                                        <i class="fas fa-users"></i>
                                                    </div>
                                                    <div class="halaqah-name">
                                                        <?php echo $halaqah['halaqahname']; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-<?php echo $color; ?> rounded-pill">
                                                    <?php echo $halaqah['student_count']; ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endwhile;
                                else: ?>
                                    <tr>
                                        <td colspan="2" class="text-center py-4">
                                            <p class="mb-0">No halaqah data available</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-light text-center py-2">
                        <a href="manage_halaqah.php" class="btn btn-sm btn-info">
                            <i class="fas fa-list me-1"></i> View All Halaqah
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <!-- Quick Admin Tools -->
            <div class="col-md-6">
                <div class="card card-round shadow-sm">
                    <div class="card-header bg-gradient-info text-white">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-tools me-2"></i>
                            <h5 class="card-title mb-0">Quick Admin Tools</h5>
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <div class="row g-3">
                            <div class="col-6">
                                <a href="manage_users.php" class="quick-link-card">
                                    <div class="quick-link-content">
                                        <div class="quick-link-icon bg-primary">
                                            <i class="fas fa-user-cog"></i>
                                        </div>
                                        <h6 class="quick-link-title">Manage Users</h6>
                                        <p class="quick-link-desc">Add, edit and manage users</p>
                                    </div>
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="manage_halaqah.php" class="quick-link-card">
                                    <div class="quick-link-content">
                                        <div class="quick-link-icon bg-success">
                                            <i class="fas fa-users"></i>
                                        </div>
                                        <h6 class="quick-link-title">Manage Halaqah</h6>
                                        <p class="quick-link-desc">Organize classes and teachers</p>
                                    </div>
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="../announcement/announcement.php" class="quick-link-card">
                                    <div class="quick-link-content">
                                        <div class="quick-link-icon bg-info">
                                            <i class="fas fa-bullhorn"></i>
                                        </div>
                                        <h6 class="quick-link-title">Announcements</h6>
                                        <p class="quick-link-desc">Create system announcements</p>
                                    </div>
                                </a>
                            </div>
                            <div class="col-6">
                                <a href="../teacher/manage_document.php" class="quick-link-card">
                                    <div class="quick-link-content">
                                        <div class="quick-link-icon bg-warning">
                                            <i class="fas fa-file-alt"></i>
                                        </div>
                                        <h6 class="quick-link-title">Manage Document Page</h6>
                                        <p class="quick-link-desc">Configure document settings</p>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- New Users -->
            <div class="col-md-6">
                <div class="card card-round shadow-sm">
                    <div class="card-header bg-gradient-primary text-white">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-user-plus me-2"></i>
                            <h5 class="card-title mb-0">Recently Registered Users</h5>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php if ($newUsers && $newUsers->num_rows > 0):
                                while ($user = $newUsers->fetch_assoc()):
                                    $roleClass = 'primary';
                                    switch ($user['role']) {
                                        case 'teacher':
                                            $roleClass = 'info';
                                            break;
                                        case 'student':
                                            $roleClass = 'success';
                                            break;
                                        case 'parent':
                                            $roleClass = 'warning';
                                            break;
                                        case 'admin':
                                            $roleClass = 'danger';
                                            break;
                                    }
                            ?>
                                    <div class="list-group-item border-0 py-3">
                                        <div class="d-flex align-items-center">
                                            <div class="avatar me-3">
                                                <span class="avatar-title rounded-circle border border-white bg-<?php echo $roleClass; ?>">
                                                    <?php echo strtoupper($user['firstname'][0]); ?>
                                                </span>
                                            </div>
                                            <div class="flex-grow-1">
                                                <h6 class="mb-0"><?php echo ucwords(htmlspecialchars($user['firstname'] . ' ' . $user['lastname'])); ?></h6>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <small class="text-<?php echo $roleClass; ?>"><?php echo ucfirst($user['role']); ?></small>
                                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($user['createdat'])); ?></small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile;
                            else: ?>
                                <div class="list-group-item border-0 py-4 text-center">
                                    <p class="mb-0">No recent user registrations</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer bg-light text-center py-2">
                            <!-- <a href="manage_users.php" class="btn btn-sm btn-primary">
                                <i class="fas fa-users me-1"></i> View All Users
                            </a> -->
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <!-- Recent Tasmik Activity -->
            <div class="col-md-6">
                <div class="card card-round shadow-sm">
                    <div class="card-header bg-gradient-success text-white">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-book-open me-2"></i>
                            <h5 class="card-title mb-0">Recent Tasmik Activity</h5>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php if ($recentTasmik && $recentTasmik->num_rows > 0):
                                while ($tasmik = $recentTasmik->fetch_assoc()):
                                    $statusClass = 'primary';
                                    switch ($tasmik['status']) {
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
                            ?>
                                    <div class="list-group-item border-0 py-3">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-1"><?php echo ucwords(htmlspecialchars($tasmik['student_name'])); ?></h6>
                                                <small class="text-muted">Teacher: <?php echo ucwords(htmlspecialchars($tasmik['teacher_name'])); ?></small>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge bg-<?php echo $statusClass; ?> mb-1 d-block">
                                                    <?php echo ucfirst($tasmik['status']); ?>
                                                </span>
                                                <small class="text-muted"><?php echo date('M d, Y', strtotime($tasmik['tasmik_date'])); ?></small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endwhile;
                            else: ?>
                                <div class="list-group-item border-0 py-4 text-center">
                                    <p class="mb-0">No recent tasmik activity</p>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="card-footer bg-light text-center py-2">
                            <!-- <a href="activity_logs.php" class="btn btn-sm btn-success">
                                <i class="fas fa-history me-1"></i> View All Activity
                            </a> -->
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Announcements -->
            <div class="col-md-6">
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
                            <div class="card-footer bg-light text-center py-2">
                                <a href="../announcement/announcement.php" class="btn btn-sm btn-secondary">
                                    <i class="fas fa-list me-1"></i> View All Announcements
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="empty-state py-5 text-center">
                                <div class="mb-3">
                                    <i class="fas fa-bullhorn text-muted" style="font-size: 48px; opacity: 0.5;"></i>
                                </div>
                                <h6 class="text-muted mb-2">No Recent Announcements</h6>
                                <p class="text-muted small mb-3">Create announcements to keep users informed</p>
                                <a href="../announcement/add_announcement.php" class="btn btn-sm btn-primary">
                                    <i class="fas fa-plus-circle me-1"></i> Create Announcement
                                </a>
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
        // Tasmik Statistics Chart Data
        const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const currentMonthIndex = new Date().getMonth();
        const fullMonthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
        const currentYear = <?php echo date('Y'); ?>;

        // Tasmik data
        const acceptedData = <?php echo json_encode($acceptedData); ?>;
        const pendingData = <?php echo json_encode($pendingData); ?>;
        const repeatedData = <?php echo json_encode($repeatedData); ?>;
        const yearlyData = <?php echo json_encode($yearlyData); ?>;

        // Setup chart
        const ctx = document.getElementById('tasmikChart').getContext('2d');
        let currentView = 'monthly';

        let tasmikChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: monthNames,
                datasets: [{
                        label: 'Accepted',
                        data: acceptedData,
                        backgroundColor: 'rgba(40, 167, 69, 0.5)',
                        borderColor: 'rgba(40, 167, 69, 1)',
                        borderWidth: 1,
                        borderRadius: 4
                    },
                    {
                        label: 'Pending',
                        data: pendingData,
                        backgroundColor: 'rgba(255, 193, 7, 0.5)',
                        borderColor: 'rgba(255, 193, 7, 1)',
                        borderWidth: 1,
                        borderRadius: 4
                    },
                    {
                        label: 'Repeated',
                        data: repeatedData,
                        backgroundColor: 'rgba(220, 53, 69, 0.5)',
                        borderColor: 'rgba(220, 53, 69, 1)',
                        borderWidth: 1,
                        borderRadius: 4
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
                            text: 'Number of Submissions'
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
            let datasets;

            if (currentView === 'monthly') {
                labels = monthNames;
                datasets = [{
                        label: 'Accepted',
                        data: acceptedData,
                        backgroundColor: 'rgba(40, 167, 69, 0.5)',
                        borderColor: 'rgba(40, 167, 69, 1)',
                        borderWidth: 1,
                        borderRadius: 4
                    },
                    {
                        label: 'Pending',
                        data: pendingData,
                        backgroundColor: 'rgba(255, 193, 7, 0.5)',
                        borderColor: 'rgba(255, 193, 7, 1)',
                        borderWidth: 1,
                        borderRadius: 4
                    },
                    {
                        label: 'Repeated',
                        data: repeatedData,
                        backgroundColor: 'rgba(220, 53, 69, 0.5)',
                        borderColor: 'rgba(220, 53, 69, 1)',
                        borderWidth: 1,
                        borderRadius: 4
                    }
                ];
                tasmikChart.options.scales.x.title = {
                    display: true,
                    text: 'Month'
                };
                tasmikChart.options.plugins.tooltip.callbacks.title = function(tooltipItems) {
                    const index = tooltipItems[0].dataIndex;
                    return `${fullMonthNames[index]} ${currentYear}`;
                };
            } else {
                const yearLabels = [];
                for (let i = 4; i >= 0; i--) {
                    yearLabels.push((new Date().getFullYear() - i).toString());
                }
                labels = yearLabels;
                datasets = [{
                    label: 'Total Submissions',
                    data: yearlyData,
                    backgroundColor: 'rgba(13, 110, 253, 0.5)',
                    borderColor: 'rgba(13, 110, 253, 1)',
                    borderWidth: 1,
                    borderRadius: 4
                }];
                tasmikChart.options.scales.x.title = {
                    display: true,
                    text: 'Year'
                };
                tasmikChart.options.plugins.tooltip.callbacks.title = function(tooltipItems) {
                    return tooltipItems[0].label;
                };
            }

            tasmikChart.data.labels = labels;
            tasmikChart.data.datasets = datasets;
            tasmikChart.update();
        }

        // Handle window resize for responsiveness
        window.addEventListener('resize', function() {
            // Update chart options for smaller screens
            tasmikChart.options.scales.y.ticks.font.size = window.innerWidth < 768 ? 8 : 12;
            tasmikChart.options.scales.x.ticks = {
                maxRotation: window.innerWidth < 768 ? 90 : 45,
                minRotation: window.innerWidth < 768 ? 90 : 45,
                font: {
                    size: window.innerWidth < 768 ? 8 : 12
                }
            };
            tasmikChart.options.plugins.legend.labels = {
                usePointStyle: true,
                padding: 20,
                boxWidth: window.innerWidth < 768 ? 10 : 40,
                font: {
                    size: window.innerWidth < 768 ? 10 : 12
                }
            };
            tasmikChart.update();
        });
    });
</script>

<?php include '../include/footer.php'; ?>

<?php
$conn->close();
?>