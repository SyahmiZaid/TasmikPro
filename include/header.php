<?php
// filepath: c:\Users\Asus\OneDrive\Desktop\FYP\(4) Development\TasmikPro\include\header.php
session_start();
include '../database/db_connection.php'; // Include the database connection file

// Check if the user's ID is stored in the session
if (!isset($_SESSION['userid'])) {
    echo "<div class='alert alert-danger text-center'>User not logged in. <a href='../index.php' class='btn btn-primary btn-round mt-3'>Back to Dashboard</a></div>";
    exit;
}

// Assuming the user's ID and user's role are stored in the session
$userid = $_SESSION['userid'];
$role = $_SESSION['role'];

// Fetch user details and role name from the database
$query = "SELECT u.userid, u.email, u.firstname, u.lastname, u.role, u.profile_image 
          FROM users u 
          WHERE u.userid = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $userid);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "<div class='alert alert-danger text-center'>User not found. <a href='../index.php' class='btn btn-primary btn-round mt-3'>Back to Dashboard</a></div>";
    exit;
}

$indexPage = '';
$currentPage = $_SERVER['PHP_SELF'];

switch ($role) {
    case 'admin':
        $indexPage = '../admin/index.php';
        break;
    case 'teacher':
        $indexPage = '../teacher/index.php';
        break;
    case 'student':
        $indexPage = '../student/index.php';
        break;
    case 'parent':
        $indexPage = '../parent/index.php';
        break;
    default:
        $indexPage = './index.php'; // Default to a general index page if role is not recognized
        break;
}

// Define paths for all menu items
$announcementPath = '../announcement/announcement.php';

// Admin paths
$adminStudentProgressPath = '../admin/student_progress.php';
$adminManageStudentPath = '../admin/manage_student.php';
$adminManageTeacherPath = '../admin/manage_teacher.php';
$adminManageHalaqahPath = '../admin/manage_halaqah.php';
$adminManageDocumentPath = '../teacher/manage_document.php';
$adminManageFeedbackPath = '../admin/manage_feedback.php';

// Teacher paths
$teacherStudentProgressPath = '../teacher/student_progress.php';
$teacherManageTasmikPath = '../teacher/manage_tasmik.php';
$teacherManageStudentPath = '../teacher/manage_student.php';
$teacherVlePath = '../vle-portal/vle_teacher.php';
$teacherLiveConferencePath = '../live-conference/live_conference_schedule.php';
$teacherManageDocumentPath = '../teacher/manage_document.php';
$teacherMyFeedbackPath = '../parent/my_feedback.php';

// Student paths
$studentTasmikFormPath = '../student/tasmik_form.php';
$studentVlePath = '../vle-portal/vle_student.php';
$studentLiveConferencePath = '../student/live_conference.php';
$studentTasmikProgressPath = '../student/tasmik_progress.php';
$studentRecordedSessionPath = '../student/recorded_session.php';
$studentDocumentPath = '../student/document.php';
$studentMyFeedbackPath = '../parent/my_feedback.php';

// Parent paths
$parentStudentProgressPath = '../parent/student_progress.php';
$parentDocumentPath = '../student/document.php';
$parentMyFeedbackPath = '../parent/my_feedback.php';
$parentLinkCildPath = '../parent/link_child.php';

$user = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <title>TasmikPro</title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <!-- <link rel="icon" href="../assets/img/kaiadmin/favicon.ico" type="image/x-icon" /> -->
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 512 512'><path fill='%23048060' d='M256 160c16-63.16 76.43-95.41 208-96a15.94 15.94 0 0 1 16 16v288a16 16 0 0 1-16 16c-128 0-177.45 25.81-208 64-30.37-38-80-64-208-64-9.88 0-16-8.05-16-17.93V80a15.94 15.94 0 0 1 16-16c131.57.59 192 32.84 208 96zM538.94 285.32l-112-48a16 16 0 0 0-12.12.72L360 268.8V352h-32V240a16 16 0 0 0-9.6-14.65l-54.4-24A16 16 0 0 0 240 216v189.36c8 10.21 22.72 21.11 43 32.49 7.72 4.34 10.2 9.41 9.61 15.15a16 16 0 0 0 16.39 16c7.2 0 10.61-3.38 15-8.08 32.23-34.36 70.83-51.65 136-52.9V208c-47.17 2.62-80 12.9-80 32 0 13.21 10 27.66 40 32 42.23 6 72-8 72-32 0-2.63-.82-8.22-8-16.29l91-37.39c8.59-3.5 14.6-11.55 16.69-20.9a29 29 0 0 0-12.75-32.1z'></path></svg>" type="image/svg+xml">


    <style>
        /* Islamic theme colors */
        :root {
            --islamic-primary: #048060;
            --islamic-secondary: #0ea974;
            --islamic-dark: #036747;
            --islamic-darkest: #024635;
            --islamic-light: #27bb85;
            --accent-green: #57d4a7;
            --accent-emerald: #90e0be;
        }

        /* Basic utilities */
        .no-link-style {
            color: inherit;
            text-decoration: none;
        }

        /* Make sidebar darker with consistent color */
        .sidebar[data-background-color="dark"],
        .sidebar[data-background-color="green2"] {
            background: var(--islamic-darkest) !important;
        }

        /* FIX: Make ONLY the logo header area match sidebar (not main header) */
        .logo-header[data-background-color="dark"],
        .logo-header[data-background-color="green2"],
        .sidebar-logo .logo-header[data-background-color="green2"] {
            background: var(--islamic-darkest) !important;
        }

        /* Ensure active state is always green gradient with white text */
        .sidebar .sidebar-wrapper .nav-secondary .nav-item.active a:link,
        .sidebar .sidebar-wrapper .nav-secondary .nav-item.active a:visited,
        .sidebar .sidebar-wrapper .nav-secondary .nav-item.active a:hover,
        .sidebar .sidebar-wrapper .nav-secondary .nav-item.active a:active,
        .sidebar .sidebar-wrapper .nav-secondary .nav-item.active a:focus {
            background: linear-gradient(135deg, var(--islamic-dark), var(--islamic-dark)) !important;
            color: white !important;
        }

        /* Icons and text in active state - force white */
        .sidebar .sidebar-wrapper .nav-secondary .nav-item.active a i,
        .sidebar .sidebar-wrapper .nav-secondary .nav-item.active a p {
            color: white !important;
            font-weight: 700 !important;
        }

        /* IMPROVED: Better active navigation state */
        .sidebar .nav-item.active>a {
            background: var(--islamic-dark) !important;
            box-shadow: 0 4px 15px rgba(14, 169, 116, 0.3) !important;
            border-radius: 8px !important;
            margin: 2px 8px !important;
            transform: translateX(4px);
            transition: all 0.3s ease !important;
        }

        /* Super high specificity override for icon colors on hover - add this at the end of your CSS */
        .sidebar .sidebar-wrapper .nav.nav-secondary .nav-item:not(.active) a:hover i,
        .sidebar .sidebar-wrapper .nav.nav-secondary .nav-item:not(.active) a:focus i,
        .sidebar .sidebar-wrapper .nav-secondary .nav-item:not(.active) a:hover i,
        .sidebar .sidebar-wrapper .nav-secondary .nav-item:not(.active) a:focus i,
        .sidebar .nav>.nav-item a:hover i,
        .sidebar .nav>.nav-item a:focus i,
        .sidebar .nav-item:not(.active) a:hover i,
        .sidebar .nav-item:not(.active) a:focus i,
        .sidebar[data-background-color] .nav>.nav-item a:hover i,
        .sidebar[data-background-color] .nav>.nav-item a:focus i {
            color: rgb(0, 255, 136) !important;
            /* Change to your desired color */
            transition: color 0.3s ease;
        }

        /* Super high specificity override for text colors on hover - add this after the icon override */
        .sidebar .sidebar-wrapper .nav.nav-secondary .nav-item:not(.active) a:hover p,
        .sidebar .sidebar-wrapper .nav.nav-secondary .nav-item:not(.active) a:focus p,
        .sidebar .sidebar-wrapper .nav-secondary .nav-item:not(.active) a:hover p,
        .sidebar .sidebar-wrapper .nav-secondary .nav-item:not(.active) a:focus p,
        .sidebar .nav>.nav-item a:hover p,
        .sidebar .nav>.nav-item a:focus p,
        .sidebar .nav-item:not(.active) a:hover p,
        .sidebar .nav-item:not(.active) a:focus p,
        .sidebar[data-background-color] .nav>.nav-item a:hover p,
        .sidebar[data-background-color] .nav>.nav-item a:focus p {
            color: white !important;
            transition: color 0.3s ease;
        }

        /* IMPROVED: Better hover effect for non-active items */
        .sidebar .nav-item:not(.active):hover>a {
            background: rgba(255, 255, 255, 0.15) !important;
            border-radius: 6px !important;
            margin: 1px 6px !important;
            transform: translateX(1px);
            transition: all 0.3s ease !important;
        }

        /* Fix text and icon colors in sidebar */
        .sidebar .nav-item p {
            color: rgba(255, 255, 255, 0.46) !important;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .sidebar .nav-item i {
            color: rgba(255, 255, 255, 0.46) !important;
            transition: all 0.3s ease;
        }

        /* Fix for white text in buttons */
        .btn-primary,
        .btn-secondary,
        .btn-success,
        .btn-info,
        .btn-warning,
        .btn-danger {
            color: white !important;
        }

        /* Specific fix for My Progress button */
        .btn-primary .fa,
        .btn-primary i,
        .btn-primary span,
        .btn-primary svg {
            color: white !important;
        }

        /* Fix for View Profile button */
        .btn-secondary {
            background-color: #6c757d !important;
            border-color: #6c757d !important;
            color: white !important;
        }

        .breadcrumb .nav-item,
        .breadcrumb .nav-item a,
        .breadcrumb .separator {
            color: black !important;
            font-weight: 500;
        }

        .breadcrumb .nav-item.active {
            color: black !important;
            font-weight: 600;
        }

        .breadcrumb a:hover {
            color: var(--islamic-secondary) !important;
        }

        /* Mobile-only header color styles */
        @media (max-width: 994px) {

            /* Main mobile header and logo background */
            .main-header,
            .main-header-logo,
            .main-header .logo-header[data-background-color="green2"] {
                background-color: var(--islamic-darkest) !important;
            }

            /* Mobile header buttons and icons */
            .main-header .btn-toggle,
            .main-header .topbar-toggler {
                background-color: var(--islamic-darkest) !important;
            }

            /* Force buttons in mobile header to have white icons */
            .main-header button i,
            .main-header .btn i {
                color: rgba(255, 255, 255, 0.8) !important;
            }

            /* Fix icon colors in mobile sidebar toggle */
            .nav-toggle button i,
            .topbar-toggler i {
                color: white !important;
            }

            /* Keep navbar area white in mobile */
            .navbar.navbar-header {
                background-color: white !important;
            }
        }

        /* DataTables tooltip styling - for all views */
        .dataTables_wrapper [title],
        .dataTables_paginate [title],
        .dataTables_length [title],
        .dataTables_info [title] {
            position: relative;
            cursor: help;
        }
    </style>

    <!-- Fonts and icons -->
    <script src="../assets/js/plugin/webfont/webfont.min.js"></script>
    <script>
        WebFont.load({
            google: {
                families: ["Public Sans:300,400,500,600,700"]
            },
            custom: {
                families: [
                    "Font Awesome 5 Solid",
                    "Font Awesome 5 Regular",
                    "Font Awesome 5 Brands",
                    "simple-line-icons",
                ],
                urls: ["../assets/css/fonts.min.css"],
            },
            active: function() {
                sessionStorage.fonts = true;
            },
        });
    </script>

    <!-- CSS Files -->
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css" />
    <link rel="stylesheet" href="../assets/css/plugins.min.css" />
    <link rel="stylesheet" href="../assets/css/kaiadmin.min.css" />

    <!-- Add SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.0.19/dist/sweetalert2.min.css">

    <!-- jQuery MUST come first -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- Then Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Add SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.0.19/dist/sweetalert2.all.min.js"></script>

    <!-- Then DataTables JS (in your footer.php or at the end) -->
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap4.min.js"></script>

    <!-- Custom CSS for hover effect -->
    <link rel="stylesheet" href="../assets/css/demo.css" />
</head>

<style>
    /* TasmikPro Logo Styling */
    .tasmikpro-logo-icon {
        position: relative;
        display: inline-block;
        line-height: 1;
    }

    .logo-header .tasmikpro-logo-icon i {
        color: white !important;
    }

    /* Make logo responsive */
    @media (max-width: 768px) {
        .logo-header h4 {
            font-size: 1.2rem !important;
        }

        .tasmikpro-logo-icon .fa-book-open {
            font-size: 1.5rem !important;
        }
    }
</style>

<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <div class="sidebar" data-background-color="green2">
            <div class="sidebar-logo">
                <!-- Logo Header -->
                <div class="logo-header" data-background-color="green2">
                    <a href="<?php echo $indexPage; ?>" class="logo">
                        <!-- Icon-based TasmikPro logo -->
                        <div class="d-flex align-items-center">
                            <div class="tasmikpro-logo-icon me-2" style="position: relative; display: inline-block;">
                                <i class="fas fa-book-open" style="font-size: 1.8rem; color: white;"></i>
                                <i class="fas fa-chevron-up" style="position: absolute; bottom: -4.5px; left: 50%; transform: translateX(-50%); font-size: 0.7rem; color: white;"></i>
                            </div>
                            <h4 style="color: white; margin-bottom: 0; font-size: 1.4rem; font-weight: 700; margin-left: 5px;">TasmikPro</h4>
                        </div>
                        <!-- Original commented logo -->
                        <!-- <img src="../assets/img/TasmiPro/TasmikPro.png" alt="navbar brand" class="navbar-brand" height="50" /> -->
                        <!-- <img src="../assets/img/kaiadmin/logo_light.svg" alt="navbar brand" class="navbar-brand" height="20" /> -->
                    </a>
                    <div class="nav-toggle">
                        <button class="btn btn-toggle toggle-sidebar">
                            <i class="gg-menu-right"></i>
                        </button>
                        <button class="btn btn-toggle sidenav-toggler">
                            <i class="gg-menu-left"></i>
                        </button>
                    </div>
                    <button class="topbar-toggler more">
                        <i class="gg-more-vertical-alt"></i>
                    </button>
                </div>
                <!-- End Logo Header -->
            </div>
            <div class="sidebar-wrapper scrollbar scrollbar-inner">
                <div class="sidebar-content">
                    <ul class="nav nav-secondary">
                        <li class="nav-item <?php echo basename($currentPage) == basename($indexPage) ? 'active' : ''; ?>">
                            <a href="<?php echo $indexPage; ?>">
                                <i class="fas fa-home"></i>
                                <p>Dashboard</p>
                            </a>
                        </li>
                        <li class="nav-item <?php echo basename($currentPage) == basename($announcementPath) ? 'active' : ''; ?>">
                            <a href="<?php echo $announcementPath; ?>">
                                <i class="fas fa-bullhorn"></i>
                                <p>Announcement</p>
                            </a>
                        </li>
                        <li class="nav-section">
                            <span class="sidebar-mini-icon">
                                <i class="fa fa-ellipsis-h"></i>
                            </span>
                            <h4 class="text-section">Components</h4>
                        </li>
                        <?php if ($user['role'] == 'admin') { ?>
                            <li class="nav-item <?php echo basename($currentPage) == basename($adminStudentProgressPath) ? 'active' : ''; ?>">
                                <a href="<?php echo $adminStudentProgressPath; ?>">
                                    <i class="fas fa-chart-line"></i> <!-- Icon for Student Progress -->
                                    <p>Student Progress</p>
                                </a>
                            </li>
                            <li class="nav-item <?php echo basename($currentPage) == basename($adminManageStudentPath) ? 'active' : ''; ?>">
                                <a href="<?php echo $adminManageStudentPath; ?>">
                                    <i class="fas fa-user-graduate"></i> <!-- Icon for Manage Student -->
                                    <p>Manage Student</p>
                                </a>
                            </li>
                            <li class="nav-item <?php echo basename($currentPage) == basename($adminManageTeacherPath) ? 'active' : ''; ?>">
                                <a href="<?php echo $adminManageTeacherPath; ?>">
                                    <i class="fas fa-chalkboard-teacher"></i> <!-- Icon for Manage Teacher -->
                                    <p>Manage Teacher</p>
                                </a>
                            </li>
                            <li class="nav-item <?php echo basename($currentPage) == basename($adminManageHalaqahPath) ? 'active' : ''; ?>">
                                <a href="<?php echo $adminManageHalaqahPath; ?>">
                                    <i class="fas fa-users"></i> <!-- Icon for Manage Halaqah -->
                                    <p>Manage Halaqah</p>
                                </a>
                            </li>
                            <li class="nav-item <?php echo basename($currentPage) == basename($adminManageDocumentPath) ? 'active' : ''; ?>">
                                <a href="<?php echo $adminManageDocumentPath; ?>">
                                    <i class="fas fa-file-alt"></i> <!-- Icon for Manage Document -->
                                    <p>Manage Document</p>
                                </a>
                            </li>
                            <li class="nav-item <?php echo basename($currentPage) == basename($adminManageFeedbackPath) ? 'active' : ''; ?>">
                                <a href="<?php echo $adminManageFeedbackPath; ?>">
                                    <i class="fas fa-comment-alt"></i> <!-- Single comment bubble -->
                                    <p>Manage Feedback</p>
                                </a>
                            </li>
                        <?php } elseif ($user['role'] == 'teacher') { ?>
                            <li class="nav-item <?php echo basename($currentPage) == basename($teacherStudentProgressPath) ? 'active' : ''; ?>">
                                <a href="<?php echo $teacherStudentProgressPath; ?>">
                                    <i class="fas fa-chart-line"></i> <!-- Icon for Student Progress -->
                                    <p>Student Progress</p>
                                </a>
                            </li>
                            <li class="nav-item <?php echo basename($currentPage) == basename($teacherManageTasmikPath) ? 'active' : ''; ?>">
                                <a href="<?php echo $teacherManageTasmikPath; ?>">
                                    <i class="fas fa-tasks"></i> <!-- Icon for Manage Tasmik -->
                                    <p>Manage Tasmik</p>
                                </a>
                            </li>
                            <li class="nav-item <?php echo basename($currentPage) == basename($teacherManageStudentPath) ? 'active' : ''; ?>">
                                <a href="<?php echo $teacherManageStudentPath; ?>">
                                    <i class="fas fa-user-graduate"></i> <!-- Icon for Manage Student -->
                                    <p>Manage Student</p>
                                </a>
                            </li>
                            <li class="nav-item <?php echo basename($currentPage) == basename($teacherVlePath) ? 'active' : ''; ?>">
                                <a href="<?php echo $teacherVlePath; ?>">
                                    <i class="fas fa-chalkboard-teacher"></i> <!-- Icon for Manage VLE -->
                                    <p>Manage Virtual Learning</p>
                                </a>
                            </li>
                            <li class="nav-item <?php echo basename($currentPage) == basename($teacherLiveConferencePath) ? 'active' : ''; ?>">
                                <a href="<?php echo $teacherLiveConferencePath; ?>">
                                    <i class="fas fa-video"></i> <!-- Icon for Live Conference -->
                                    <p>Live Conference</p>
                                </a>
                            </li>
                            <li class="nav-item <?php echo basename($currentPage) == basename($teacherManageDocumentPath) ? 'active' : ''; ?>">
                                <a href="<?php echo $teacherManageDocumentPath; ?>">
                                    <i class="fas fa-file-alt"></i> <!-- Icon for Manage Document -->
                                    <p>Manage Document</p>
                                </a>
                            </li>
                            <li class="nav-item <?php echo basename($currentPage) == basename($teacherMyFeedbackPath) ? 'active' : ''; ?>">
                                <a href="<?php echo $teacherMyFeedbackPath; ?>">
                                    <i class="fas fa-comment-alt"></i> <!-- Single comment bubble -->
                                    <p>My Feedback</p>
                                </a>
                            </li>
                        <?php } elseif ($user['role'] == 'student') { ?>
                            <li class="nav-item <?php echo basename($currentPage) == basename($studentTasmikFormPath) ? 'active' : ''; ?>">
                                <a href="<?php echo $studentTasmikFormPath; ?>">
                                    <i class="fas fa-book"></i> <!-- Icon for Tasmik -->
                                    <p>Tasmik</p>
                                </a>
                            </li>
                            <li class="nav-item <?php echo basename($currentPage) == basename($studentVlePath) ? 'active' : ''; ?>">
                                <a href="<?php echo $studentVlePath; ?>">
                                    <i class="fas fa-chalkboard-teacher"></i> <!-- Icon for VLE -->
                                    <p>Virtual Learning</p>
                                </a>
                            </li>
                            <li class="nav-item <?php echo basename($currentPage) == basename($studentLiveConferencePath) ? 'active' : ''; ?>">
                                <a href="<?php echo $studentLiveConferencePath; ?>">
                                    <i class="fas fa-video"></i> <!-- Icon for Live Conference -->
                                    <p>Live Conference</p>
                                </a>
                            </li>
                            <li class="nav-item <?php echo basename($currentPage) == basename($studentTasmikProgressPath) ? 'active' : ''; ?>">
                                <a href="<?php echo $studentTasmikProgressPath; ?>">
                                    <i class="fas fa-chart-line"></i> <!-- Icon for Tasmik Progress -->
                                    <p>Tasmik Progress</p>
                                </a>
                            </li>
                            <li class="nav-item <?php echo basename($currentPage) == basename($studentRecordedSessionPath) ? 'active' : ''; ?>">
                                <a href="<?php echo $studentRecordedSessionPath; ?>">
                                    <i class="fas fa-video"></i> <!-- Icon for Recorded Session -->
                                    <p>Recorded Session</p>
                                </a>
                            </li>
                            <li class="nav-item <?php echo basename($currentPage) == basename($studentDocumentPath) ? 'active' : ''; ?>">
                                <a href="<?php echo $studentDocumentPath; ?>">
                                    <i class="fas fa-file-alt"></i> <!-- Icon for Document -->
                                    <p>Document</p>
                                </a>
                            </li>
                            <li class="nav-item <?php echo basename($currentPage) == basename($studentMyFeedbackPath) ? 'active' : ''; ?>">
                                <a href="<?php echo $studentMyFeedbackPath; ?>">
                                    <i class="fas fa-comment-alt"></i> <!-- Single comment bubble -->
                                    <p>My Feedback</p>
                                </a>
                            </li>
                        <?php } elseif ($user['role'] == 'parent') { ?>
                            <li class="nav-item <?php echo basename($currentPage) == basename($parentLinkCildPath) ? 'active' : ''; ?>">
                                <a href="<?php echo $parentLinkCildPath; ?>">
                                    <i class="fas fa-user-friends"></i> <!-- Two people representing parent-child relationship -->
                                    <p>My Children</p>
                                </a>
                            </li>
                            <li class="nav-item <?php echo basename($currentPage) == basename($parentStudentProgressPath) ? 'active' : ''; ?>">
                                <a href="<?php echo $parentStudentProgressPath; ?>">
                                    <i class="fas fa-chart-line"></i> <!-- Icon for Student Progress -->
                                    <p>Student Progress</p>
                                </a>
                            </li>
                            <li class="nav-item <?php echo basename($currentPage) == basename($parentDocumentPath) ? 'active' : ''; ?>">
                                <a href="<?php echo $parentDocumentPath; ?>">
                                    <i class="fas fa-file-alt"></i> <!-- Icon for Document -->
                                    <p>Document</p>
                                </a>
                            </li>
                            <li class="nav-item <?php echo basename($currentPage) == basename($parentMyFeedbackPath) ? 'active' : ''; ?>">
                                <a href="<?php echo $parentMyFeedbackPath; ?>">
                                    <i class="fas fa-comment-alt"></i> <!-- Single comment bubble -->
                                    <p>My Feedback</p>
                                </a>
                            </li>
                        <?php } ?>
                    </ul>
                </div>
            </div>
        </div>
        <!-- End Sidebar -->

        <div class="main-panel">
            <div class="main-header">
                <div class="main-header-logo">
                    <!-- Logo Header -->
                    <div class="logo-header" data-background-color="green2">
                        <a href="<?php echo $indexPage; ?>" class="logo">
                            <!-- Icon-based TasmikPro logo for mobile -->
                            <div class="d-flex align-items-center">
                                <div class="tasmikpro-logo-icon me-2" style="position: relative; display: inline-block;">
                                    <i class="fas fa-book-open" style="font-size: 1.8rem; color: white;"></i>
                                    <i class="fas fa-chevron-up" style="position: absolute; bottom: -4.5px; left: 50%; transform: translateX(-50%); font-size: 0.7rem; color: white;"></i>
                                </div>
                                <h4 style="color: white; margin-bottom: 0; font-size: 1.4rem; font-weight: 700; margin-left: 5px;">TasmikPro</h4>
                            </div>
                            <!-- <img src="assets/img/kaiadmin/logo_light.svg" alt="navbar brand" class="navbar-brand" height="20" /> -->
                        </a>
                        <div class="nav-toggle">
                            <button class="btn btn-toggle toggle-sidebar">
                                <i class="gg-menu-right"></i>
                            </button>
                            <button class="btn btn-toggle sidenav-toggler">
                                <i class="gg-menu-left"></i>
                            </button>
                        </div>
                        <button class="topbar-toggler more">
                            <i class="gg-more-vertical-alt"></i>
                        </button>
                    </div>
                    <!-- End Logo Header -->
                </div>
                <!-- Navbar Header -->
                <nav class="navbar navbar-header navbar-header-transparent navbar-expand-lg border-bottom">
                    <div class="container-fluid">
                        <!-- Breadcrumb -->
                        <nav aria-label="breadcrumb" class="d-none d-lg-block">
                            <ol class="breadcrumb" style="display: flex; margin-top: 20px; color: black; text-decoration: none;">
                                <?php
                                $breadcrumbItems = explode(' / ', $breadcrumb);
                                echo "<li class='nav-home'><a href='$indexPage' class='no-link-style' style='color: black;'><i class='icon-home'>&nbsp;&nbsp;</i></a></li>";
                                foreach ($breadcrumbItems as $index => $item) {
                                    echo "<li class='separator' style='color: black;'><i class='icon-arrow-right'>&nbsp;</i></li>";
                                    if ($index == count($breadcrumbItems) - 1) {
                                        echo "<li class='nav-item active' aria-current='page' style='color: black;'>&nbsp;$item&nbsp;&nbsp;</li>";
                                    } else {
                                        echo "<li class='nav-item' style='color: black;'>&nbsp;$item&nbsp;&nbsp;</li>";
                                    }
                                }
                                ?>
                            </ol>
                        </nav>
                        <!-- End Breadcrumb -->
                        <ul class="navbar-nav topbar-nav ms-md-auto align-items-center">
                            <li class="nav-item topbar-icon dropdown hidden-caret">
                                <a class="nav-link dropdown-toggle" href="#" id="notifDropdown" role="button"
                                    data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fa fa-bell"></i>
                                    <span class="notification">1</span>
                                </a>
                                <ul class="dropdown-menu notif-box animated fadeIn" aria-labelledby="notifDropdown">
                                    <li>
                                        <div class="dropdown-title">
                                            You have 4 new notifications
                                        </div>
                                    </li>
                                    <li>
                                        <div class="notif-scroll scrollbar-outer">
                                            <div class="notif-center">
                                                <!-- 

                                                    Notification Item KIV
                                                
                                                -->
                                            </div>
                                        </div>
                                    </li>
                                    <li>
                                        <a class="see-all" href="javascript:void(0);">See all notifications<i
                                                class="fa fa-angle-right"></i>
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <li class="nav-item topbar-user dropdown hidden-caret">
                                <a class="dropdown-toggle profile-pic" data-bs-toggle="dropdown" href="#"
                                    aria-expanded="false">
                                    <div class="avatar-sm">
                                        <img src="../assets/img/profile.jpg" alt="..." class="avatar-img rounded-circle" />
                                    </div>
                                    <span class="profile-username">
                                        <!-- <span class="op-7">Hi,</span> -->
                                        <span class="fw-bold"> <?php echo ucwords($user['role']); ?>, <?php echo ucwords($user['firstname']); ?></span>
                                    </span>
                                </a>
                                <ul class="dropdown-menu dropdown-user animated fadeIn" style="background-color: white;">
                                    <div class="dropdown-user-scroll scrollbar-outer">
                                        <li>
                                            <div class="user-box" style="background-color: white;">
                                                <div class="avatar-lg" style="background-color: white;">
                                                    <img src="../assets/img/profile.jpg" alt="image profile"
                                                        class="avatar-img rounded" />
                                                </div>
                                                <div class="u-text" style="background-color: white;">
                                                    <h4><?php echo ucwords($user['firstname']); ?></h4>
                                                    <p class="text-muted"><?php echo $user['email']; ?></p>
                                                    <a href="../parent/view_profile.php" class="btn btn-xs btn-secondary btn-sm"">View Profile</a>
                                                </div>
                                            </div>
                                        </li>
                                        <li>
                                            <!-- <div class=" dropdown-divider">
                                                </div> -->
                                                <!-- <a class="dropdown-item" href="#">Account Setting</a> -->
                                                <div class="dropdown-divider"></div>
                                                <a class="dropdown-item" href="javascript:void(0);" id="logoutLink">Logout</a>
                                        </li>
                                    </div>
                                </ul>
                            </li>
                        </ul>
                    </div>
                </nav>
                <!-- End Navbar -->
            </div>

            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    // Get the logout link by ID
                    const logoutLink = document.getElementById('logoutLink');

                    // Add click event listener
                    if (logoutLink) {
                        logoutLink.addEventListener('click', function(e) {
                            e.preventDefault();

                            // Show SweetAlert2 confirmation
                            Swal.fire({
                                title: 'Logout Confirmation',
                                text: 'Are you sure you want to logout?',
                                icon: 'question',
                                showCancelButton: true,
                                confirmButtonColor: '#048060',
                                cancelButtonColor: '#6c757d',
                                confirmButtonText: 'Yes, Logout',
                                cancelButtonText: 'Cancel'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    // Redirect to logout page
                                    window.location.href = '../authentication/logout.php';
                                }
                            });
                        });
                    }
                });
            </script>