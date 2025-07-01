<?php
// filepath: c:\Users\Asus\OneDrive\Desktop\FYP\(4) Development\TasmikPro\authentication\index.php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
// Include the database connection file
require_once '../database/db_connection.php';
$error_message = "";
$success_message = "";
$show_child_linking = false;
$parent_data = null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['signin'])) {
        // Sign-in form submission
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);

        // Prepare and execute MySQLi query
        $stmt = $conn->prepare("SELECT u.userid, u.email, u.password, u.role, s.halaqahid AS student_halaqahid, t.halaqahid AS teacher_halaqahid 
                                FROM users u 
                                LEFT JOIN student s ON u.userid = s.userid 
                                LEFT JOIN teacher t ON u.userid = t.userid 
                                WHERE u.email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        // Verify password and set session if successful
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['userid'] = $user['userid'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            // Store halaqahid in session if the user is a student or teacher
            if ($user['role'] == 'student') {
                $_SESSION['halaqahid'] = $user['student_halaqahid'];
            } elseif ($user['role'] == 'teacher') {
                $_SESSION['halaqahid'] = $user['teacher_halaqahid'];
            }

            // Redirect to respective index.php based on role
            switch ($user['role']) {
                case 'admin':
                    header("Location: ../admin/index.php");
                    break;
                case 'teacher':
                    header("Location: ../teacher/index.php");
                    break;
                case 'student':
                    header("Location: ../student/index.php");
                    break;
                case 'parent':
                    header("Location: ../parent/index.php");
                    break;
                default:
                    header("Location: ../index.php");
                    break;
            }
            exit();
        } else {
            $error_message = "Invalid email or password.";
        }

        $stmt->close();
    } elseif (isset($_POST['signup'])) {
        // Sign-up form submission
        $firstname = trim($_POST['firstname']);
        $lastname = trim($_POST['lastname']);
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);
        $confirm_password = trim($_POST['confirm_password']);
        $contact = trim($_POST['contact']);

        // Validate input
        if (empty($firstname) || empty($lastname) || empty($email) || empty($password) || empty($confirm_password) || empty($contact)) {
            $error_message = "All fields are required.";
        } elseif ($password !== $confirm_password) {
            $error_message = "Passwords do not match.";
        } else {
            // Check if email already exists
            $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $error_message = "Email already exists.";
            } else {
                // Hash the password
                $password_hash = password_hash($password, PASSWORD_BCRYPT);

                // Generate unique user ID
                $prefix = "USR";
                $date = date("ymd");
                $stmt = $conn->prepare("SELECT COUNT(*) AS user_count FROM users");
                $stmt->execute();
                $stmt->bind_result($user_count);
                $stmt->fetch();
                $stmt->close();
                $user_count++;
                $userid = $prefix . str_pad($user_count, 2, '0', STR_PAD_LEFT) . $date;

                // Set role and created_at
                $role = "parent";
                $created_at = date("Y-m-d H:i:s");

                // Prepare SQL to insert data into users table
                $stmt = $conn->prepare("INSERT INTO users (userid, email, password, role, firstname, lastname, createdat) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssssss", $userid, $email, $password_hash, $role, $firstname, $lastname, $created_at);

                if ($stmt->execute()) {
                    // Generate unique parent ID
                    $parent_prefix = "PAR";
                    $stmt = $conn->prepare("SELECT COUNT(*) AS parent_count FROM parent");
                    $stmt->execute();
                    $stmt->bind_result($parent_count);
                    $stmt->fetch();
                    $stmt->close();
                    $parent_count++;
                    $parent_id = $parent_prefix . str_pad($parent_count, 2, '0', STR_PAD_LEFT) . $date;

                    // Prepare SQL to insert data into parent table
                    $stmt_parent = $conn->prepare("INSERT INTO parent (parentid, userid, contact) VALUES (?, ?, ?)");
                    $stmt_parent->bind_param("sss", $parent_id, $userid, $contact);

                    if ($stmt_parent->execute()) {
                        // Set flag to show child linking modal
                        $show_child_linking = true;
                        $parent_data = [
                            'parentid' => $parent_id,
                            'userid' => $userid,
                            'firstname' => $firstname,
                            'lastname' => $lastname,
                            'email' => $email
                        ];
                    } else {
                        $error_message = "Error: " . $stmt_parent->error;
                    }

                    $stmt_parent->close();
                } else {
                    $error_message = "Error: " . $stmt->error;
                }
            }
        }
    }
}

// Handle AJAX requests for child linking
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    if ($_GET['action'] == 'search_students') {
        $search_term = trim($_GET['search']);
        $search_type = $_GET['type']; // 'ic' or 'studentid'
        
        if ($search_type == 'ic') {
            $stmt = $conn->prepare("SELECT s.studentid, s.ic, u.firstname, u.lastname, s.form, s.class 
                                   FROM student s 
                                   JOIN users u ON s.userid = u.userid 
                                   WHERE s.ic LIKE ? AND s.parentid IS NULL");
            $search_param = "%$search_term%";
        } else {
            $stmt = $conn->prepare("SELECT s.studentid, s.ic, u.firstname, u.lastname, s.form, s.class 
                                   FROM student s 
                                   JOIN users u ON s.userid = u.userid 
                                   WHERE s.studentid LIKE ? AND s.parentid IS NULL");
            $search_param = "%$search_term%";
        }
        
        $stmt->bind_param("s", $search_param);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $students = [];
        while ($row = $result->fetch_assoc()) {
            $students[] = $row;
        }
        
        echo json_encode(['success' => true, 'students' => $students]);
        exit();
    }

    if ($_GET['action'] == 'link_child') {
        $studentid = $_GET['studentid'];
        $parentid = $_GET['parentid'];
        
        $stmt = $conn->prepare("UPDATE student SET parentid = ? WHERE studentid = ? AND parentid IS NULL");
        $stmt->bind_param("ss", $parentid, $studentid);
        
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Child linked successfully!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to link child or child already has a parent.']);
        }
        exit();
    }

    if ($_GET['action'] == 'get_linked_children') {
        $parentid = $_GET['parentid'];
        
        $stmt = $conn->prepare("SELECT s.studentid, s.ic, u.firstname, u.lastname, s.form, s.class 
                               FROM student s 
                               JOIN users u ON s.userid = u.userid 
                               WHERE s.parentid = ?");
        $stmt->bind_param("s", $parentid);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $children = [];
        while ($row = $result->fetch_assoc()) {
            $children[] = $row;
        }
        
        echo json_encode(['success' => true, 'children' => $children]);
        exit();
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Sign in & Sign up Form</title>
    <link rel="stylesheet" href="style.css" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Floating Header -->
    <header class="floating-header">
        <div class="header-container">
            <a href="/index.php" class="logo-container">
                <div class="tasmikpro-logo-icon">
                    <i class="fas fa-book-open"></i>
                    <i class="fas fa-chevron-up"></i>
                </div>
                <h4>TasmikPro</h4>
            </a>
            <nav class="header-nav">
                <a href="/index.php">Home</a>
                <a href="#" class="active">Sign In</a>
                <a href="#">Help</a>
            </nav>
        </div>
    </header>
<!-- Child Linking Modal -->
<?php if ($show_child_linking && $parent_data): ?>
<div id="childLinkingModal" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <div class="modal-icon">
                <i class="fas fa-link"></i>
            </div>
            <h2>Link Your Child</h2>
            <p>Welcome, <?php echo htmlspecialchars($parent_data['firstname']); ?>! Please link at least one child to continue.</p>
        </div>
        
        <div class="modal-body">
            <div class="search-section">
                <div class="search-type-selector">
                    <!-- <label class="radio-option">
                        <input type="radio" name="searchType" value="ic" checked>
                        <span>Search by IC Number</span>
                    </label> -->
                    <!-- <label class="radio-option">
                        <input type="radio" name="searchType" value="studentid">
                        <span>Search by Student ID</span>
                    </label> -->
                </div>
                
                <div class="search-input-group">
                    <input type="text" id="studentSearch" placeholder="Enter IC Number or Student ID..." />
                    <button id="searchBtn" class="search-btn">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>
            
            <div id="searchResults" class="search-results"></div>
            
            <div class="linked-children-section">
                <h3>Linked Children</h3>
                <div id="linkedChildren" class="linked-children-list">
                    <p class="no-children">No children linked yet. Please link at least one child to continue.</p>
                </div>
            </div>
        </div>
        
        <div class="modal-footer">
            <button id="finishLinking" class="finish-btn" disabled>
                <i class="fas fa-check"></i>
                Continue to Login
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="skeleton-loader">
    <div class="skeleton-content">
        <div class="skeleton-logo">
            <div class="book-icon-skeleton">
                <i class="fas fa-book-open"></i>
                <i class="fas fa-chevron-up"></i>
            </div>
            <h2>TasmikPro</h2>
        </div>
        <div class="skeleton-form">
            <div class="skeleton-input"></div>
            <div class="skeleton-input"></div>
            <div class="skeleton-button"></div>
        </div>
        <div class="skeleton-text"></div>
    </div>
    <div class="loader-spinner"></div>
</div>

<style>
    /* Root Variables to Match Landing Page */
    :root {
        --islamic-primary: #048060;
        --islamic-secondary: #0ea974;
        --islamic-dark: #036747;
        --islamic-light: #27bb85;
        --accent-green: #57d4a7;
        --accent-emerald: #90e0be;
        --text-dark: #0f172a;
        --text-light: #64748b;
        --text-muted: #94a3b8;
        --bg-light: #f0fdf4;
        --bg-white: #ffffff;
        --gradient-primary: linear-gradient(135deg, #048060 0%, #0ea974 50%, #27bb85 100%);
        --gradient-accent: linear-gradient(135deg, #57d4a7 0%, #90e0be 100%);
        --gradient-dark: linear-gradient(135deg, #0f172a 0%, #036747 100%);
        --shadow-sm: 0 4px 20px rgba(4, 128, 96, 0.08);
        --shadow-md: 0 10px 40px rgba(4, 128, 96, 0.12);
        --shadow-lg: 0 25px 60px rgba(4, 128, 96, 0.16);
        --border-radius: 16px;
        --border-radius-lg: 24px;

        /* For backward compatibility */
        --primary-color: var(--islamic-primary);
        --text-color: var(--text-dark);
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Inter', sans-serif;
        line-height: 1.7;
        color: var(--text-dark);
        overflow-x: hidden;
        background-color: var(--bg-white);
    }

    .font-poppins {
        font-family: 'Poppins', sans-serif;
    }

    /* Modal Styles */
    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.8);
        backdrop-filter: blur(10px);
        z-index: 10000;
        display: flex;
        justify-content: center;
        align-items: center;
        animation: fadeIn 0.3s ease-out;
    }

    .modal-content {
        background: var(--bg-white);
        border-radius: var(--border-radius-lg);
        width: 90%;
        max-width: 600px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: var(--shadow-lg);
        animation: slideUp 0.3s ease-out;
    }

    .modal-header {
        text-align: center;
        padding: 2rem 2rem 1rem 2rem;
        border-bottom: 1px solid #e5e7eb;
    }

    .modal-icon {
        width: 80px;
        height: 80px;
        margin: 0 auto 1rem auto;
        background: var(--gradient-primary);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 2rem;
    }

    .modal-header h2 {
        color: var(--text-dark);
        margin-bottom: 0.5rem;
        font-size: 1.8rem;
        font-weight: 600;
    }

    .modal-header p {
        color: var(--text-light);
        font-size: 1rem;
    }

    .modal-body {
        padding: 2rem;
    }

    .search-section {
        margin-bottom: 2rem;
    }

    .search-type-selector {
        display: flex;
        gap: 1rem;
        margin-bottom: 1rem;
    }

    .radio-option {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        cursor: pointer;
        font-size: 0.9rem;
        color: var(--text-light);
    }

    .radio-option input[type="radio"] {
        accent-color: var(--islamic-primary);
    }

    .search-input-group {
        display: flex;
        gap: 0.5rem;
    }

    .search-input-group input {
        flex: 1;
        padding: 0.75rem 1rem;
        border: 2px solid #e5e7eb;
        border-radius: var(--border-radius);
        font-size: 1rem;
        transition: border-color 0.3s;
    }

    .search-input-group input:focus {
        outline: none;
        border-color: var(--islamic-primary);
    }

    .search-btn {
        padding: 0.75rem 1.5rem;
        background: var(--gradient-primary);
        color: white;
        border: none;
        border-radius: var(--border-radius);
        cursor: pointer;
        transition: transform 0.2s;
    }

    .search-btn:hover {
        transform: translateY(-2px);
    }

    .search-results {
        margin-top: 1rem;
        max-height: 200px;
        overflow-y: auto;
    }

    .student-card {
        background: #f8fafc;
        border: 1px solid #e5e7eb;
        border-radius: var(--border-radius);
        padding: 1rem;
        margin-bottom: 0.5rem;
        display: flex;
        justify-content: between;
        align-items: center;
    }

    .student-info {
        flex: 1;
    }

    .student-name {
        font-weight: 600;
        color: var(--text-dark);
        margin-bottom: 0.25rem;
    }

    .student-details {
        font-size: 0.85rem;
        color: var(--text-light);
    }

    .link-btn {
        padding: 0.5rem 1rem;
        background: var(--islamic-primary);
        color: white;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 0.85rem;
        transition: background-color 0.3s;
    }

    .link-btn:hover {
        background: var(--islamic-dark);
    }

    .linked-children-section {
        margin-top: 2rem;
        padding-top: 2rem;
        border-top: 1px solid #e5e7eb;
    }

    .linked-children-section h3 {
        color: var(--text-dark);
        margin-bottom: 1rem;
        font-size: 1.2rem;
    }

    .linked-child-card {
        background: #ecfdf5;
        border: 1px solid #d1fae5;
        border-radius: var(--border-radius);
        padding: 1rem;
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .child-icon {
        width: 40px;
        height: 40px;
        background: var(--islamic-primary);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.2rem;
    }

    .no-children {
        text-align: center;
        color: var(--text-muted);
        font-style: italic;
        padding: 2rem;
    }

    .modal-footer {
        padding: 1rem 2rem 2rem 2rem;
        text-align: center;
    }

    .finish-btn {
        padding: 0.75rem 2rem;
        background: var(--gradient-primary);
        color: white;
        border: none;
        border-radius: var(--border-radius);
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .finish-btn:disabled {
        background: #d1d5db;
        cursor: not-allowed;
    }

    .finish-btn:not(:disabled):hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    @keyframes slideUp {
        from { 
            opacity: 0;
            transform: translateY(30px);
        }
        to { 
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Floating Header Styles */
    .floating-header {
        position: fixed;
        top: 20px;
        left: 50%;
        transform: translateX(-50%);
        width: 90%;
        max-width: 1200px;
        z-index: 1000;
        background-color: rgba(255, 255, 255, 0.7);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        padding: 0.8rem 2rem;
        border-radius: 50px;
        transition: all 0.3s ease;
    }

    .header-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .logo-container {
        display: flex;
        align-items: center;
        font-family: 'Poppins', sans-serif;
        font-weight: 700;
        text-decoration: none;
        border-bottom: none;
    }

    /* TasmikPro Logo Styling */
    .tasmikpro-logo-icon {
        position: relative;
        display: inline-block;
        margin-right: 0.5rem;
    }

    .tasmikpro-logo-icon .fa-book-open {
        font-size: 1.5rem;
        background: var(--gradient-primary);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .tasmikpro-logo-icon .fa-chevron-up {
        position: absolute;
        bottom: 0px;
        left: 50%;
        transform: translateX(-50%);
        font-size: 0.6rem;
        background: var(--gradient-primary);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .logo-container h4 {
        margin-bottom: 0;
        font-family: 'Poppins', sans-serif;
        font-weight: 500;
        background: var(--gradient-primary);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        font-size: 1.6rem;
        border-bottom: none;
        text-decoration: none;
        letter-spacing: -0.01em;
    }

    .header-nav {
        display: flex;
        align-items: center;
        gap: 1.5rem;
    }

    .header-nav a {
        color: var(--text-dark);
        text-decoration: none;
        font-size: 1.05rem;
        font-weight: 500;
        position: relative;
        transition: color 0.3s;
        padding: 0.2rem 0;
    }

    .header-nav a:hover {
        color: var(--islamic-primary);
    }

    .header-nav a.active {
        color: var(--islamic-primary);
    }

    .header-nav a.active::after {
        content: '';
        position: absolute;
        bottom: -5px;
        left: 0;
        width: 100%;
        height: 3px;
        background-color: var(--islamic-primary);
        border-radius: 3px;
    }

    /* Add padding to main for floating header */
    main {
        padding-top: 6rem;
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .floating-header {
            top: 10px;
            width: 94%;
            padding: 0.8rem 1.5rem;
        }

        .header-nav {
            gap: 1rem;
        }

        .logo-container span {
            display: none;
        }

        .modal-content {
            width: 95%;
            margin: 1rem;
        }

        .modal-body {
            padding: 1.5rem;
        }

        .search-type-selector {
            flex-direction: column;
            gap: 0.5rem;
        }
    }

    /* Additional responsive adjustments for smaller screens */
    @media (max-width: 480px) {
        .floating-header {
            padding: 0.8rem 1rem;
        }

        .header-nav {
            gap: 0.8rem;
        }

        .header-nav a {
            font-size: 0.85rem;
        }
    }

    /* Skeleton Loader Styles */
    .skeleton-loader {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: #ffffff;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        z-index: 9999;
        transition: opacity 0.5s ease-in-out, visibility 0.5s ease-in-out;
    }

    .skeleton-content {
        width: 80%;
        max-width: 500px;
        text-align: center;
    }

    .book-icon-skeleton {
        position: relative;
        display: inline-block;
        margin-bottom: 0.5rem;
    }

    .book-icon-skeleton .fa-book-open {
        font-size: 4rem;
        color: var(--islamic-primary);
    }

    .book-icon-skeleton .fa-chevron-up {
        position: absolute;
        bottom: -5px;
        left: 50%;
        transform: translateX(-50%);
        font-size: 1.2rem;
        color: var(--islamic-primary);
    }

    .skeleton-logo {
        margin-bottom: 2rem;
        color: var(--islamic-primary);
        animation: pulse 1.5s infinite;
        text-align: center;
    }

    .skeleton-logo i {
        font-size: 4rem;
        margin-bottom: 1rem;
    }

    .skeleton-logo h2 {
        font-size: 2rem;
        font-weight: bold;
        margin-top: 0.5rem;
    }

    .skeleton-form {
        width: 100%;
        margin: 0 auto;
    }

    .skeleton-input {
        height: 50px;
        background: linear-gradient(90deg, #f0f0f0, #e0e0e0, #f0f0f0);
        background-size: 200% 100%;
        animation: shimmer 2s infinite;
        border-radius: 10px;
        margin-bottom: 1rem;
    }

    .skeleton-button {
        height: 50px;
        width: 100%;
        background: linear-gradient(90deg, #e9f5f0, #d5eae0, #e9f5f0);
        background-size: 200% 100%;
        animation: shimmer 2s infinite;
        border-radius: 10px;
        margin-top: 1.5rem;
        margin-bottom: 1.5rem;
    }

    .skeleton-text {
        height: 20px;
        width: 70%;
        margin: 0 auto;
        background: linear-gradient(90deg, #f0f0f0, #e0e0e0, #f0f0f0);
        background-size: 200% 100%;
        animation: shimmer 2s infinite;
        border-radius: 5px;
    }

    .loader-spinner {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        border: 3px solid transparent;
        border-top-color: var(--islamic-primary);
        border-bottom-color: var(--islamic-primary);
        animation: spin 1s linear infinite;
        margin-top: 2rem;
    }

    @keyframes shimmer {
        0% {
            background-position: -200% 0;
        }

        100% {
            background-position: 200% 0;
        }
    }

    @keyframes pulse {
        0%,
        100% {
            opacity: 1;
        }

        50% {
            opacity: 0.7;
        }
    }

    @keyframes spin {
        0% {
            transform: rotate(0deg);
        }

        100% {
            transform: rotate(360deg);
        }
    }

    /* Hide skeleton when page is loaded */
    body.loaded .skeleton-loader {
        opacity: 0;
        visibility: hidden;
    }
</style>

<main>
    <div class="box">
        <div class="inner-box">
            <div class="forms-wrap">
                <form action="index.php" method="POST" autocomplete="off" class="sign-in-form">
                    <div class="heading">
                        <div class="arabic-text">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
                        <h2>Welcome Back</h2>
                        <h6>Not registered yet?</h6>
                        <a href="#" class="toggle">Sign up</a>
                    </div>

                    <div class="actual-form">
                        <?php if (!empty($error_message)) {
                            echo "<p style='color: red;'>$error_message</p>";
                        } ?>
                        <div class="input-wrap">
                            <input type="email" name="email" class="input-field" autocomplete="off" required />
                            <label>Email</label>
                        </div>

                        <div class="input-wrap">
                            <input type="password" name="password" class="input-field" autocomplete="off" required />
                            <label>Password</label>
                        </div>

                        <input type="submit" name="signin" value="Sign In" class="sign-btn" />

                        <p class="text">
                            Forgotten your password or your login details?
                            <a href="#">Get help</a> signing in
                        </p>
                    </div>
                </form>

                <form action="index.php" method="POST" autocomplete="off" class="sign-up-form">
                    <div class="heading">
                        <h2>Get Started</h2>
                        <h6>Already have an account?</h6>
                        <a href="#" class="toggle">Sign in</a>
                    </div>

                    <div class="actual-form">
                        <?php if (!empty($error_message)) {
                            echo "<p style='color: red;'>$error_message</p>";
                        } ?>
                        <?php if (!empty($success_message)) {
                            echo "<p style='color: green;'>$success_message</p>";
                        } ?>
                        <div class="input-wrap-container">
                            <div class="input-wrap">
                                <input type="text" name="firstname" class="input-field" autocomplete="off" required />
                                <label>First Name</label>
                            </div>

                            <div class="input-wrap">
                                <input type="text" name="lastname" class="input-field" autocomplete="off" required />
                                <label>Last Name</label>
                            </div>
                        </div>

                        <div class="input-wrap">
                            <input type="email" name="email" class="input-field" autocomplete="off" required />
                            <label>Email</label>
                        </div>

                        <div class="input-wrap">
                            <input type="text" name="contact" class="input-field" autocomplete="off" required />
                            <label>Contact</label>
                        </div>

                        <div class="input-wrap">
                            <input type="password" name="password" class="input-field" autocomplete="off" required />
                            <label>Password</label>
                        </div>

                        <div class="input-wrap">
                            <input type="password" name="confirm_password" class="input-field" autocomplete="off" required />
                            <label>Confirm Password</label>
                        </div>

                        <input type="submit" name="signup" value="Sign Up" class="sign-btn" />

                        <p class="text">
                            By signing up, I agree to the
                            <a href="#">Terms of Services</a> and
                            <a href="#">Privacy Policy</a>
                        </p>
                    </div>
                </form>
            </div>

            <div class="carousel">
                <div class="images-wrapper">
                    <img src="../assets/img/carousel1.jpg" class="image img-1 show" alt="" />
                    <img src="../assets/img/carousel2.jpg" class="image img-2" alt="" />
                    <img src="../assets/img/carousel3.jpg" class="image img-3" alt="" />
                </div>

                <div class="text-slider">
                    <div class="text-wrap">
                        <div class="text-group">
                            <h2><span>Learn</span> the Quran with tajweed</h2>
                            <h2><span>Memorize</span> Surah systematically</h2>
                            <h2><span>Master</span> the art of recitation</h2>
                        </div>
                    </div>

                    <div class="bullets">
                        <span class="active" data-value="1"></span>
                        <span data-value="2"></span>
                        <span data-value="3"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Javascript file -->
<script src="app.js"></script>
<script>
    // Hide skeleton loader when page is fully loaded
    window.addEventListener('load', function() {
        setTimeout(function() {
            document.body.classList.add('loaded');
        }, 500);
    });

    // Also hide if it's taking too long (fallback)
    setTimeout(function() {
        document.body.classList.add('loaded');
    }, 5000);

    // Enhanced floating header behavior
    window.addEventListener('scroll', function() {
        const floatingHeader = document.querySelector('.floating-header');

        if (window.scrollY > 100) {
            floatingHeader.style.top = '10px';
            floatingHeader.style.background = 'rgba(255, 255, 255, 0.95)';
            floatingHeader.style.boxShadow = '0 10px 30px rgba(4, 128, 96, 0.15)';
        } else {
            floatingHeader.style.top = '20px';
            floatingHeader.style.background = 'rgba(255, 255, 255, 0.7)';
            floatingHeader.style.boxShadow = '0 10px 30px rgba(0, 0, 0, 0.05)';
        }
    });

    // Child Linking Modal Functionality
    <?php if ($show_child_linking && $parent_data): ?>
    const parentData = <?php echo json_encode($parent_data); ?>;
    let linkedChildrenCount = 0;

    // Search functionality
    document.getElementById('searchBtn').addEventListener('click', searchStudents);
    document.getElementById('studentSearch').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            searchStudents();
        }
    });

    async function searchStudents() {
        const searchTerm = document.getElementById('studentSearch').value.trim();
        const searchType = document.querySelector('input[name="searchType"]:checked').value;
        
        if (!searchTerm) {
            alert('Please enter a search term');
            return;
        }

        try {
            const response = await fetch(`?action=search_students&search=${encodeURIComponent(searchTerm)}&type=${searchType}`);
            const data = await response.json();
            
            if (data.success) {
                displaySearchResults(data.students);
            } else {
                alert('Search failed');
            }
        } catch (error) {
            console.error('Search error:', error);
            alert('Search failed. Please try again.');
        }
    }

    function displaySearchResults(students) {
        const resultsContainer = document.getElementById('searchResults');
        
        if (students.length === 0) {
            resultsContainer.innerHTML = '<p style="text-align: center; color: #9ca3af; padding: 1rem;">No available students found. Make sure the student exists and doesn\'t already have a parent linked.</p>';
            return;
        }

        const resultsHTML = students.map(student => `
            <div class="student-card">
                <div class="student-info">
                    <div class="student-name">${student.firstname} ${student.lastname}</div>
                    <div class="student-details">
                        Student ID: ${student.studentid} | IC: ${student.ic}<br>
                        Form: ${student.form} | Class: ${student.class}
                    </div>
                </div>
                <button class="link-btn" onclick="linkChild('${student.studentid}', '${student.firstname} ${student.lastname}')">
                    <i class="fas fa-link"></i> Link
                </button>
            </div>
        `).join('');

        resultsContainer.innerHTML = resultsHTML;
    }

    async function linkChild(studentId, studentName) {
        try {
            const response = await fetch(`?action=link_child&studentid=${studentId}&parentid=${parentData.parentid}`);
            const data = await response.json();
            
            if (data.success) {
                alert(`Successfully linked ${studentName}!`);
                // Clear search results and refresh linked children
                document.getElementById('searchResults').innerHTML = '';
                document.getElementById('studentSearch').value = '';
                await loadLinkedChildren();
            } else {
                alert(data.message || 'Failed to link child');
            }
        } catch (error) {
            console.error('Link error:', error);
            alert('Failed to link child. Please try again.');
        }
    }

    async function loadLinkedChildren() {
        try {
            const response = await fetch(`?action=get_linked_children&parentid=${parentData.parentid}`);
            const data = await response.json();
            
            if (data.success) {
                displayLinkedChildren(data.children);
                linkedChildrenCount = data.children.length;
                updateFinishButton();
            }
        } catch (error) {
            console.error('Load children error:', error);
        }
    }

    function displayLinkedChildren(children) {
        const container = document.getElementById('linkedChildren');
        
        if (children.length === 0) {
            container.innerHTML = '<p class="no-children">No children linked yet. Please link at least one child to continue.</p>';
            return;
        }

        const childrenHTML = children.map(child => `
            <div class="linked-child-card">
                <div class="child-icon">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <div class="student-info">
                    <div class="student-name">${child.firstname} ${child.lastname}</div>
                    <div class="student-details">
                        Student ID: ${child.studentid} | IC: ${child.ic}<br>
                        Form: ${child.form} | Class: ${child.class}
                    </div>
                </div>
            </div>
        `).join('');

        container.innerHTML = childrenHTML;
    }

    function updateFinishButton() {
        const finishBtn = document.getElementById('finishLinking');
        if (linkedChildrenCount > 0) {
            finishBtn.disabled = false;
            finishBtn.innerHTML = '<i class="fas fa-check"></i> Continue to Login';
        } else {
            finishBtn.disabled = true;
            finishBtn.innerHTML = '<i class="fas fa-check"></i> Link at least one child to continue';
        }
    }

    // Finish linking handler
    document.getElementById('finishLinking').addEventListener('click', function() {
        if (linkedChildrenCount > 0) {
            // Hide the modal and show success message
            document.getElementById('childLinkingModal').style.display = 'none';
            alert('Registration completed successfully! You can now sign in.');
            // Optionally switch to sign-in form
            document.querySelector('.toggle').click();
        }
    });

    // Load linked children on modal open
    loadLinkedChildren();
    <?php endif; ?>
</script>
</body>
</html>