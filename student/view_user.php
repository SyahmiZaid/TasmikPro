<?php
$pageTitle = "View User";
$breadcrumb = "Pages / <a href='../admin/manage_student.php' class='no-link-style'>Manage Student</a> / View User";
include '../include/header.php';
require_once '../database/db_connection.php';

// Get the user ID and role from the query parameters
$userId = isset($_GET['id']) ? htmlspecialchars($_GET['id']) : 0;
$role = isset($_GET['role']) ? htmlspecialchars($_GET['role']) : '';

// Validate role
$validRoles = ['student', 'parent', 'teacher']; // Add more roles as needed
if (!in_array($role, $validRoles)) {
    echo "<div class='container'><div class='alert alert-danger'>Invalid role specified.</div></div>";
    include '../include/footer.php';
    exit;
}

// Fetch user details based on the role
if ($role === 'student') {
    $stmt = $conn->prepare("
        SELECT 
            student.studentid, 
            users.firstname,
            users.lastname,
            CONCAT(users.firstname, ' ', users.lastname) AS name, 
            users.email,
            users.createdat, 
            users.profile_image,
            student.halaqahid,
            student.parentid,
            student.form,
            student.class,
            student.ic,
            student.gender
        FROM 
            student
        JOIN 
            users 
        ON 
            student.userid = users.userid
        WHERE 
            student.studentid = ?
    ");
    $stmt->bind_param("s", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    // If student has a parent ID, fetch parent details
    $parentDetails = null;
    if ($user && !empty($user['parentid'])) {
        $parentStmt = $conn->prepare("
            SELECT 
                parent.parentid, 
                users.firstname,
                users.lastname,
                CONCAT(users.firstname, ' ', users.lastname) AS name, 
                users.email, 
                parent.contact
            FROM 
                parent
            JOIN 
                users 
            ON 
                parent.userid = users.userid
            WHERE 
                parent.parentid = ?
        ");
        $parentStmt->bind_param("s", $user['parentid']);
        $parentStmt->execute();
        $parentResult = $parentStmt->get_result();
        $parentDetails = $parentResult->fetch_assoc();
    }

    // Fetch halaqah name if halaqahid exists
    $halaqahName = null;
    if ($user && !empty($user['halaqahid'])) {
        $halaqahStmt = $conn->prepare("
            SELECT halaqahname FROM halaqah WHERE halaqahid = ?
        ");
        $halaqahStmt->bind_param("s", $user['halaqahid']);
        $halaqahStmt->execute();
        $halaqahResult = $halaqahStmt->get_result();
        $halaqahData = $halaqahResult->fetch_assoc();
        $halaqahName = $halaqahData ? $halaqahData['halaqahname'] : 'Not Assigned';
    }
} elseif ($role === 'parent') {
    $stmt = $conn->prepare("
        SELECT 
            parent.parentid, 
            users.firstname,
            users.lastname,
            CONCAT(users.firstname, ' ', users.lastname) AS name, 
            users.email,
            users.createdat, 
            users.profile_image,
            parent.contact
        FROM 
            parent
        JOIN 
            users 
        ON 
            parent.userid = users.userid
        WHERE 
            parent.parentid = ?
    ");
    $stmt->bind_param("s", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    // Get this parent's children (students)
    $childrenStmt = $conn->prepare("
        SELECT 
            student.studentid,
            CONCAT(users.firstname, ' ', users.lastname) AS name,
            student.form,
            student.class
        FROM 
            student
        JOIN 
            users 
        ON 
            student.userid = users.userid
        WHERE 
            student.parentid = ?
    ");
    $childrenStmt->bind_param("s", $userId);
    $childrenStmt->execute();
    $childrenResult = $childrenStmt->get_result();
    $children = [];
    while ($child = $childrenResult->fetch_assoc()) {
        $children[] = $child;
    }
} elseif ($role === 'teacher') {
    $stmt = $conn->prepare("
        SELECT 
            teacher.teacherid, 
            users.firstname,
            users.lastname,
            CONCAT(users.firstname, ' ', users.lastname) AS name, 
            users.email,
            users.createdat, 
            users.profile_image,
            teacher.halaqahid,
            teacher.gender
        FROM 
            teacher
        JOIN 
            users 
        ON 
            teacher.userid = users.userid
        WHERE 
            teacher.teacherid = ?
    ");
    $stmt->bind_param("s", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    // Fetch halaqah name if halaqahid exists
    $halaqahName = null;
    if ($user && !empty($user['halaqahid'])) {
        $halaqahStmt = $conn->prepare("
            SELECT halaqahname FROM halaqah WHERE halaqahid = ?
        ");
        $halaqahStmt->bind_param("s", $user['halaqahid']);
        $halaqahStmt->execute();
        $halaqahResult = $halaqahStmt->get_result();
        $halaqahData = $halaqahResult->fetch_assoc();
        $halaqahName = $halaqahData ? $halaqahData['halaqahname'] : 'Not Assigned';
    }
}

if (!$user) {
    echo "<div class='container'><div class='alert alert-danger'>User not found.</div></div>";
    include '../include/footer.php';
    exit;
}

// Get role icon
$roleIcon = '';
if ($role === 'student') {
    $roleIcon = 'fas fa-user-graduate';
} elseif ($role === 'parent') {
    $roleIcon = 'fas fa-user-friends';
} elseif ($role === 'teacher') {
    $roleIcon = 'fas fa-chalkboard-teacher';
}
?>

<link rel="stylesheet" href="header-container.css" />
<style>
    /* Custom styles for the view user page */
    .page-inner {
        padding-left: 0 !important;
        padding-right: 0 !important;
        padding-top: 0 !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
    }

    .profile-container {
        padding: 0 20px;
        margin-top: -80px;
        position: relative;
        z-index: 1;
    }

    .user-profile-header {
        background-color: #fff;
        border-radius: 12px;
        box-shadow: 0 4px 25px rgba(0, 0, 0, 0.1);
        padding: 25px 30px;
        margin-bottom: 25px;
        display: flex;
        align-items: center;
    }

    .user-avatar {
        width: 90px;
        height: 90px;
        border-radius: 50%;
        background-color: #f0f0f0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        color: #6c757d;
        margin-right: 25px;
        flex-shrink: 0;
    }

    .user-info {
        flex-grow: 1;
    }

    .user-name {
        font-size: 1.6rem;
        font-weight: 600;
        color: #333;
        margin-bottom: 8px;
        word-break: break-word;
    }

    .user-id {
        font-size: 1.1rem;
        color: #6c757d;
    }

    .info-section {
        background-color: #fff;
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        margin-bottom: 30px;
        overflow: hidden;
        height: 100%;
    }

    .info-section-header {
        padding: 15px 20px;
        border-bottom: 1px solid #f0f0f0;
        display: flex;
        align-items: center;
    }

    .info-section-header i {
        margin-right: 10px;
        color: #6c757d;
    }

    .info-section-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: #333;
        margin-bottom: 0;
    }

    .info-section-content {
        padding: 20px;
    }

    .info-item {
        margin-bottom: 18px;
        display: flex;
        align-items: flex-start;
    }

    .info-item:last-child {
        margin-bottom: 0;
    }

    .info-label {
        width: 150px;
        font-weight: 500;
        color: #6c757d;
    }

    .info-value {
        flex-grow: 1;
        color: #333;
        word-break: break-word;
    }

    .badge-custom {
        padding: 5px 10px;
        border-radius: 20px;
        font-weight: 500;
        font-size: 0.8rem;
    }

    .action-buttons {
        display: flex;
        justify-content: flex-end;
        margin-top: 30px;
        padding: 0 20px 20px;
    }

    .action-buttons .btn {
        margin-left: 10px;
        border-radius: 8px;
        padding: 8px 20px;
    }

    .children-list {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .children-list li {
        padding: 10px 15px;
        border-bottom: 1px solid #f0f0f0;
    }

    .children-list li:last-child {
        border-bottom: none;
    }

    .children-list li .student-name {
        font-weight: 500;
        display: block;
    }

    .children-list li .student-class {
        color: #6c757d;
        font-size: 0.9rem;
    }

    @media (max-width: 991px) {
        .profile-container {
            margin-top: -60px;
        }
    }

    @media (max-width: 768px) {
        .user-profile-header {
            flex-direction: column;
            text-align: center;
            padding: 20px;
        }

        .user-avatar {
            margin-right: 0;
            margin-bottom: 15px;
        }

        .info-item {
            flex-direction: column;
        }

        .info-label {
            width: 100%;
            margin-bottom: 5px;
        }

        .action-buttons {
            flex-direction: column;
            padding: 0 10px 20px;
        }

        .action-buttons .btn {
            margin-left: 0;
            margin-bottom: 10px;
            width: 100%;
        }

        .info-section {
            margin-bottom: 20px;
        }
    }

    .profile-image {
        width: 100%;
        height: 100%;
        border-radius: 50%;
        object-fit: cover;
    }
</style>

<div class="container">
    <div class="page-inner">
        <!-- Custom header section with animation -->
        <div class="custom-header-container">
            <div class="custom-header-bg"></div>
            <div class="custom-header-overlay"></div>
            <div class="custom-header-content">
                <h1 class="custom-header-title">User Profile</h1>
                <p class="custom-header-subtitle" style="color: #d4edda; margin-top: -10px">View and manage user information</p>
            </div>
        </div>

        <!-- Container for the rest of the content -->
        <div class="content-container">
            <div class="profile-container">
                <div class="user-profile-header">
                    <div class="user-avatar">
                        <?php if (!empty($user['profile_image'])): ?>
                            <img src="<?php echo htmlspecialchars($user['profile_image']); ?>" alt="Profile Image" class="profile-image">
                        <?php else: ?>
                            <i class="<?php echo $roleIcon; ?>"></i>
                        <?php endif; ?>
                    </div>
                    <div class="user-info">
                        <h1 class="user-name"><?php echo strtoupper(htmlspecialchars($user['firstname'] . ' ' . $user['lastname'])); ?></h1>
                        <p class="user-id">
                            <?php
                            if ($role === 'student') {
                                echo 'Student ID: ' . htmlspecialchars($user['studentid']);
                            } elseif ($role === 'parent') {
                                echo 'Parent ID: ' . htmlspecialchars($user['parentid']);
                            } elseif ($role === 'teacher') {
                                echo 'Teacher ID: ' . htmlspecialchars($user['teacherid']);
                            }
                            ?>
                        </p>
                    </div>
                </div>

                <div class="row">
                    <?php if ($role === 'student'): ?>
                        <div class="col-md-4">
                            <div class="info-section">
                                <div class="info-section-header">
                                    <i class="fas fa-user"></i>
                                    <h3 class="info-section-title">Personal Details</h3>
                                </div>
                                <div class="info-section-content">
                                    <div class="info-item">
                                        <div class="info-label">Student ID</div>
                                        <div class="info-value"><?php echo htmlspecialchars($user['studentid']); ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Email</div>
                                        <div class="info-value"><?php echo htmlspecialchars($user['email']); ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Registered Date</div>
                                        <div class="info-value"><?php echo date('d M Y', strtotime($user['createdat'])); ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Gender</div>
                                        <div class="info-value">
                                            <?php if (strtolower($user['gender']) === 'male'): ?>
                                                <span class="badge badge-primary badge-custom">Male</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger badge-custom">Female</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">IC</div>
                                        <div class="info-value"><?php echo htmlspecialchars($user['ic']); ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="info-section">
                                <div class="info-section-header">
                                    <i class="fas fa-school"></i>
                                    <h3 class="info-section-title">School Information</h3>
                                </div>
                                <div class="info-section-content">
                                    <div class="info-item">
                                        <div class="info-label">Form</div>
                                        <div class="info-value"><?php echo htmlspecialchars($user['form']); ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Class</div>
                                        <div class="info-value"><?php echo htmlspecialchars($user['class']); ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Halaqah ID</div>
                                        <div class="info-value"><?php echo htmlspecialchars($user['halaqahid']); ?></div>
                                    </div>
                                    <?php if (isset($halaqahName)): ?>
                                        <div class="info-item">
                                            <div class="info-label">Halaqah Name</div>
                                            <div class="info-value"><?php echo htmlspecialchars($halaqahName); ?></div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="info-section">
                                <div class="info-section-header">
                                    <i class="fas fa-user-friends"></i>
                                    <h3 class="info-section-title">Parent Information</h3>
                                </div>
                                <div class="info-section-content">
                                    <?php if ($parentDetails): ?>
                                        <div class="info-item">
                                            <div class="info-label">Parent ID</div>
                                            <div class="info-value"><?php echo htmlspecialchars($parentDetails['parentid']); ?></div>
                                        </div>
                                        <div class="info-item">
                                            <div class="info-label">Parent Name</div>
                                            <div class="info-value"><?php echo htmlspecialchars($parentDetails['name']); ?></div>
                                        </div>
                                        <div class="info-item">
                                            <div class="info-label">Email</div>
                                            <div class="info-value"><?php echo htmlspecialchars($parentDetails['email']); ?></div>
                                        </div>
                                        <div class="info-item">
                                            <div class="info-label">Contact</div>
                                            <div class="info-value">
                                                <?php if (!empty($parentDetails['contact'])): ?>
                                                    <a href="tel:<?php echo htmlspecialchars($parentDetails['contact']); ?>" class="text-decoration-none">
                                                        <i class="fas fa-phone-alt mr-2 text-muted"></i><?php echo htmlspecialchars($parentDetails['contact']); ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">Not provided</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-info">No parent information available</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php elseif ($role === 'parent'): ?>
                        <div class="col-md-6">
                            <div class="info-section">
                                <div class="info-section-header">
                                    <i class="fas fa-user"></i>
                                    <h3 class="info-section-title">Personal Details</h3>
                                </div>
                                <div class="info-section-content">
                                    <div class="info-item">
                                        <div class="info-label">Parent ID</div>
                                        <div class="info-value"><?php echo htmlspecialchars($user['parentid']); ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Email</div>
                                        <div class="info-value"><?php echo htmlspecialchars($user['email']); ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Registered Date</div>
                                        <div class="info-value"><?php echo date('d M Y', strtotime($user['createdat'])); ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Contact</div>
                                        <div class="info-value">
                                            <?php if (!empty($user['contact'])): ?>
                                                <a href="tel:<?php echo htmlspecialchars($user['contact']); ?>" class="text-decoration-none">
                                                    <i class="fas fa-phone-alt mr-2 text-muted"></i><?php echo htmlspecialchars($user['contact']); ?>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">Not provided</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-section">
                                <div class="info-section-header">
                                    <i class="fas fa-child"></i>
                                    <h3 class="info-section-title">Children Information</h3>
                                </div>
                                <div class="info-section-content">
                                    <?php if (!empty($children)): ?>
                                        <ul class="children-list">
                                            <?php foreach ($children as $child): ?>
                                                <li>
                                                    <a href="view_user.php?id=<?php echo htmlspecialchars($child['studentid']); ?>&role=student" class="text-decoration-none">
                                                        <span class="student-name"><?php echo htmlspecialchars($child['name']); ?></span>
                                                        <span class="student-class">Form <?php echo htmlspecialchars($child['form']); ?>, Class <?php echo htmlspecialchars($child['class']); ?></span>
                                                    </a>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <div class="alert alert-info">No children registered</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php elseif ($role === 'teacher'): ?>
                        <div class="col-md-6">
                            <div class="info-section">
                                <div class="info-section-header">
                                    <i class="fas fa-user"></i>
                                    <h3 class="info-section-title">Personal Details</h3>
                                </div>
                                <div class="info-section-content">
                                    <div class="info-item">
                                        <div class="info-label">Teacher ID</div>
                                        <div class="info-value"><?php echo htmlspecialchars($user['teacherid']); ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Email</div>
                                        <div class="info-value"><?php echo htmlspecialchars($user['email']); ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Registered Date</div>
                                        <div class="info-value"><?php echo date('d M Y', strtotime($user['createdat'])); ?></div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Gender</div>
                                        <div class="info-value">
                                            <?php if (strtolower($user['gender']) === 'male'): ?>
                                                <span class="badge badge-primary badge-custom">Male</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger badge-custom">Female</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-section">
                                <div class="info-section-header">
                                    <i class="fas fa-book"></i>
                                    <h3 class="info-section-title">Teaching Information</h3>
                                </div>
                                <div class="info-section-content">
                                    <div class="info-item">
                                        <div class="info-label">Halaqah ID</div>
                                        <div class="info-value"><?php echo !empty($user['halaqahid']) ? htmlspecialchars($user['halaqahid']) : '<span class="text-muted">Not assigned</span>'; ?></div>
                                    </div>
                                    <?php if (isset($halaqahName)): ?>
                                        <div class="info-item">
                                            <div class="info-label">Halaqah Name</div>
                                            <div class="info-value"><?php echo htmlspecialchars($halaqahName); ?></div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Back Button Path -->
                <div class="action-buttons">
                    <?php
                    // Determine which page to go back to based on the current user's role (from session)
                    $backPage = '../admin/manage_student.php'; // Default to admin page

                    // Check if the current user is a teacher (from session)
                    if (isset($_SESSION['role']) && $_SESSION['role'] === 'teacher') {
                        $backPage = '../teacher/manage_student.php';
                    }

                    // Override with 'from' parameter if it exists
                    if (isset($_GET['from']) && !empty($_GET['from'])) {
                        $backPage = htmlspecialchars($_GET['from']);
                    }
                    ?>
                    <a href="<?php echo $backPage; ?>" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left mr-2" style="margin-right: 5px;"></i>Back to List
                    </a>
                    <a href="../teacher/edit_student.php?id=<?php echo $userId; ?>" class="btn btn-primary">
                        <i class="fas fa-edit mr-2" style="margin-right: 5px;"></i>Edit
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../include/footer.php'; ?>