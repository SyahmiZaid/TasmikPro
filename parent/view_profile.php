<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$pageTitle = "Profile";
$breadcrumb = "Pages / <a href='../parent/view_profile.php' class='no-link-style'>Profile</a>";
include '../include/header.php';

// Debug info
echo "<!-- Debug: Headers included -->";

// Check if user is logged in
if (!isset($_SESSION['userid'])) {
    echo '<div class="alert alert-danger">You are not logged in. Please <a href="../authentication/index1.php">login</a> to view your profile.</div>';
    include '../include/footer.php';
    exit();
}

// Debug session info
echo "<!-- Debug: User ID from session: " . $_SESSION['userid'] . " -->";

// Make sure we have a database connection
if (!isset($conn) || $conn === false) {
    echo '<div class="alert alert-danger">Database connection error. Please contact administrator.</div>';
    include '../include/footer.php';
    exit();
}

try {
    // Get user data from database
    $userid = $_SESSION['userid'];
    $userData = null;
    $studentData = null;
    $parentData = null;
    $halaqahName = null;
    $parentName = null;
    $children = [];

    // Get user information
    $stmt = $conn->prepare("SELECT * FROM users WHERE userid = ?");
    $stmt->bind_param("s", $userid);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $userData = $result->fetch_assoc();
        echo "<!-- Debug: User data found -->";
    } else {
        echo "<!-- Debug: No user data found for ID: $userid -->";
    }
    $stmt->close();

    // Determine the role and get the appropriate data
    $role = $_SESSION['role'] ?? '';
    
    if ($role === 'student') {
        // Get student information
        $stmt = $conn->prepare("SELECT s.*, h.halaqahname 
                            FROM student s 
                            LEFT JOIN halaqah h ON s.halaqahid = h.halaqahid
                            WHERE s.userid = ?");
        $stmt->bind_param("s", $userid);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $studentData = $result->fetch_assoc();
            $halaqahName = $studentData['halaqahname'];
            echo "<!-- Debug: Student data found -->";
            
            // Get parent information if parentid exists
            if (!empty($studentData['parentid'])) {
                $stmt2 = $conn->prepare("SELECT p.*, u.firstname, u.lastname 
                                        FROM parent p 
                                        JOIN users u ON p.userid = u.userid
                                        WHERE p.parentid = ?");
                $stmt2->bind_param("s", $studentData['parentid']);
                $stmt2->execute();
                $result2 = $stmt2->get_result();
                
                if ($result2 && $result2->num_rows > 0) {
                    $parentData = $result2->fetch_assoc();
                    $parentName = $parentData['firstname'] . ' ' . $parentData['lastname'];
                    echo "<!-- Debug: Parent data found -->";
                }
                $stmt2->close();
            }
        } else {
            echo "<!-- Debug: No student data found for user ID: $userid -->";
        }
        $stmt->close();
    } elseif ($role === 'parent') {
        // Get parent information
        $stmt = $conn->prepare("SELECT * FROM parent WHERE userid = ?");
        $stmt->bind_param("s", $userid);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result && $result->num_rows > 0) {
            $parentData = $result->fetch_assoc();
            echo "<!-- Debug: Parent data found -->";
            
            // Get children information
            $stmt2 = $conn->prepare("SELECT s.studentid, s.form, s.class, s.ic, s.gender, u.firstname, u.lastname 
                                    FROM student s 
                                    JOIN users u ON s.userid = u.userid 
                                    WHERE s.parentid = ?");
            $stmt2->bind_param("s", $parentData['parentid']);
            $stmt2->execute();
            $result2 = $stmt2->get_result();
            
            while ($row = $result2->fetch_assoc()) {
                $children[] = $row;
            }
            $stmt2->close();
        } else {
            echo "<!-- Debug: No parent data found for user ID: $userid -->";
        }
        $stmt->close();
    }

    // Format membership date if we have user data
    $memberSince = $userData ? date('F Y', strtotime($userData['createdat'])) : 'Unknown';
} catch (Exception $e) {
    echo '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
    include '../include/footer.php';
    exit();
}
?>

<style>
    /* Clean Profile Page Styles */
    .profile-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 0;
    }

    /* Profile Cards */
    .profile-card {
        background: #fff;
        border-radius: 15px;
        box-shadow: 0 0 20px rgba(0, 0, 0, 0.05);
        margin-bottom: 1.5rem;
        overflow: hidden;
        position: relative;
    }

    .profile-header {
        /* Green gradient */
        background: linear-gradient(135deg, rgb(44, 173, 50) 0%, rgb(11, 58, 14) 100%);
        padding: 2.5rem 1.5rem 2rem;
        text-align: center;
        position: relative;
    }

    .avatar-container {
        position: relative;
        display: inline-block;
        margin-bottom: 1.5rem;
    }

    .avatar-circle {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        border: 4px solid rgba(255, 255, 255, 0.3);
    }

    .avatar-icon {
        font-size: 3rem;
        color: white;
    }

    .profile-name {
        color: white;
        font-size: 2rem;
        font-weight: 600;
        margin-bottom: 0.5rem;
    }

    .profile-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background: rgba(255, 255, 255, 0.2);
        color: white;
        padding: 0.5rem 1.5rem;
        border-radius: 50px;
        font-weight: 500;
        margin-bottom: 1rem;
    }

    .member-since {
        color: rgba(255, 255, 255, 0.9);
        font-size: 0.9rem;
        margin-bottom: 1.5rem;
    }

    .edit-profile-btn {
        /* Green button */
        background: #4caf50;
        color: white;
        border: none;
        padding: 0.75rem 2rem;
        border-radius: 50px;
        font-weight: 500;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        cursor: pointer;
        position: relative;
        z-index: 5;
        transition: transform 0.3s ease, background 0.3s ease, box-shadow 0.3s ease;
    }

    .edit-profile-btn:hover {
        background: #388e3c;
        color: white;
        text-decoration: none;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }

    /* Info Cards */
    .info-card {
        background: #fff;
        border-radius: 15px;
        box-shadow: 0 0 20px rgba(0, 0, 0, 0.05);
        margin-bottom: 1.5rem;
        overflow: hidden;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .info-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    }

    .card-header {
        /* Green gradient for headers */
        background: linear-gradient(135deg, rgb(44, 173, 50) 0%, rgb(11, 58, 14) 100%);
        color: white;
        padding: 1rem 1.5rem;
        font-weight: 600;
        font-size: 1.1rem;
    }

    .card-header i {
        margin-right: 12px;
    }

    .card-body {
        padding: 1.5rem;
    }

    .info-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem 0;
        border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        transition: background-color 0.2s ease, transform 0.2s ease;
    }

    .info-row:hover {
        background-color: rgba(76, 175, 80, 0.05);
        /* Light green background on hover */
        transform: translateX(5px);
    }

    .info-row:last-child {
        border-bottom: none;
    }

    .info-label {
        font-weight: 600;
        color: #495057;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .info-value {
        color: #212529;
        font-weight: 500;
        text-align: right;
    }

    /* Icon colors */
    .text-primary {
        color: #2196f3 !important;
    }

    .text-success {
        color: #4caf50 !important;
    }

    .text-warning {
        color: #ff9800 !important;
    }

    .text-danger {
        color: #f44336 !important;
    }

    .text-info {
        color: #00bcd4 !important;
    }

    .text-secondary {
        color: #757575 !important;
    }

    .text-purple {
        color: #9c27b0 !important;
    }

    .text-orange {
        color: #ff5722 !important;
    }

    /* Badges and pills */
    .badge-pill {
        padding: 0.4rem 1rem;
        border-radius: 50px;
        font-weight: 500;
        font-size: 0.8rem;
        transition: transform 0.2s ease;
    }

    .badge-pill:hover {
        transform: scale(1.05);
    }

    .badge-success {
        background: #4caf50;
        /* Standard green */
        color: white;
    }

    .badge-info {
        background: #00acc1;
        /* Complementary teal color */
        color: white;
    }

    /* Action buttons */
    .btn-primary {
        background: #2e7d32;
        /* Dark green */
        color: white;
        transition: background 0.3s ease, transform 0.3s ease, box-shadow 0.3s ease;
    }

    .btn-primary:hover {
        background: #1b5e20;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }

    .btn-success {
        background: #4caf50;
        /* Standard green */
        color: white;
        transition: background 0.3s ease, transform 0.3s ease, box-shadow 0.3s ease;
    }

    .btn-success:hover {
        background: #388e3c;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }
</style>

<div class="container">
    <div class="page-inner">
        <div class="page-header">
            <h4 class="page-title"><?php echo $pageTitle; ?></h4>
        </div>

        <?php if (empty($userData)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> 
                Your profile information could not be loaded. Please contact the administrator.
            </div>
        <?php else: ?>
        <!-- Profile content -->
        <div class="profile-container mt-4">
            <div class="row">
                <!-- Left column -->
                <div class="col-lg-4 col-md-5">
                    <!-- Profile Card -->
                    <div class="profile-card">
                        <div class="profile-header">
                            <div class="avatar-container">
                                <div class="avatar-circle">
                                    <?php if (!empty($userData['profile_image'])): ?>
                                        <img src="<?php echo htmlspecialchars($userData['profile_image']); ?>" alt="Profile Image" class="img-fluid rounded-circle" style="width: 100%; height: 100%; object-fit: cover;">
                                    <?php else: ?>
                                        <i class="fas fa-user avatar-icon"></i>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="profile-name">
                                <?php echo htmlspecialchars($userData['firstname'] . ' ' . $userData['lastname']); ?>
                            </div>
                            <div class="profile-badge">
                                <i class="fas fa-graduation-cap"></i>
                                <?php echo ucfirst($userData['role']); ?>
                            </div>
                            <div class="member-since">
                                <i class="fas fa-calendar-alt"></i>
                                Member since <?php echo $memberSince; ?>
                            </div>
                            <a href="edit_profile.php" class="edit-profile-btn">
                                <i class="fas fa-edit"></i> Edit Profile
                            </a>
                        </div>
                    </div>

                    <!-- Contact Information Card -->
                    <div class="info-card">
                        <div class="card-header">
                            <i class="fas fa-address-book mr-2"></i>Contact Information
                        </div>
                        <div class="card-body">
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-envelope text-primary"></i>Email
                                </div>
                                <div class="info-value"><?php echo htmlspecialchars($userData['email']); ?></div>
                            </div>

                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-id-card text-warning"></i>User ID
                                </div>
                                <div class="info-value">
                                    <code class="bg-light px-2 py-1 rounded"><?php echo htmlspecialchars($userData['userid']); ?></code>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right column -->
                <div class="col-lg-8 col-md-7">
                    <?php if ($studentData): ?>
                    <!-- Student Details Card -->
                    <div class="info-card">
                        <div class="card-header">
                            <i class="fas fa-graduation-cap mr-2"></i>Student Details
                        </div>
                        <div class="card-body">
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-graduation-cap text-success"></i>Student ID
                                </div>
                                <div class="info-value">
                                    <code class="bg-light px-2 py-1 rounded"><?php echo htmlspecialchars($studentData['studentid']); ?></code>
                                </div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-school text-purple"></i>Form/Class
                                </div>
                                <div class="info-value">
                                    <span class="badge badge-success badge-pill">
                                        <?php echo htmlspecialchars($studentData['form'] . ' / ' . $studentData['class']); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-id-card text-info"></i>IC Number
                                </div>
                                <div class="info-value">
                                    <code class="bg-light px-2 py-1 rounded"><?php echo htmlspecialchars($studentData['ic']); ?></code>
                                </div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-venus-mars text-secondary"></i>Gender
                                </div>
                                <div class="info-value"><?php echo ucfirst($studentData['gender']); ?></div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-users text-primary"></i>Halaqah
                                </div>
                                <div class="info-value">
                                    <span class="badge badge-info badge-pill">
                                        <?php echo htmlspecialchars($halaqahName ?? 'Not Assigned'); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-user-friends text-orange"></i>Parent
                                </div>
                                <div class="info-value"><?php echo htmlspecialchars($parentName ?? 'Not Assigned'); ?></div>
                            </div>
                        </div>
                    </div>
                    <?php elseif ($role === 'parent'): ?>
                    <!-- Parent Details -->
                    <div class="info-card">
                        <div class="card-header">
                            <i class="fas fa-user-friends mr-2"></i>Parent Details
                        </div>
                        <div class="card-body">
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-id-card text-success"></i>Parent ID
                                </div>
                                <div class="info-value">
                                    <code class="bg-light px-2 py-1 rounded"><?php echo htmlspecialchars($parentData['parentid']); ?></code>
                                </div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-user text-primary"></i>Full Name
                                </div>
                                <div class="info-value"><?php echo htmlspecialchars($userData['firstname'] . ' ' . $userData['lastname']); ?></div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-envelope text-info"></i>Email
                                </div>
                                <div class="info-value"><?php echo htmlspecialchars($userData['email']); ?></div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-calendar-alt text-purple"></i>Account Created
                                </div>
                                <div class="info-value"><?php echo date('F j, Y', strtotime($userData['createdat'])); ?></div>
                            </div>
                            <?php if (isset($parentData['phone']) && !empty($parentData['phone'])): ?>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-phone text-warning"></i>Phone
                                </div>
                                <div class="info-value"><?php echo htmlspecialchars($parentData['phone']); ?></div>
                            </div>
                            <?php endif; ?>
                            <?php if (isset($parentData['address']) && !empty($parentData['address'])): ?>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-home text-secondary"></i>Address
                                </div>
                                <div class="info-value"><?php echo nl2br(htmlspecialchars($parentData['address'])); ?></div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Children Information Card -->
                    <div class="info-card">
                        <div class="card-header">
                            <i class="fas fa-child mr-2"></i>Children Information
                        </div>
                        <div class="card-body">
                            <?php if (count($children) > 0): ?>
                                <?php foreach ($children as $child): ?>
                                <div class="card mb-3">
                                    <div class="card-body">
                                        <h6 class="card-title"><?php echo htmlspecialchars($child['firstname'] . ' ' . $child['lastname']); ?></h6>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <p class="mb-1"><strong>Student ID:</strong> <?php echo htmlspecialchars($child['studentid']); ?></p>
                                                <p class="mb-1"><strong>Form/Class:</strong> <?php echo htmlspecialchars($child['form'] . ' / ' . $child['class']); ?></p>
                                            </div>
                                            <div class="col-md-6">
                                                <p class="mb-1"><strong>IC Number:</strong> <?php echo htmlspecialchars($child['ic']); ?></p>
                                                <p class="mb-1"><strong>Gender:</strong> <?php echo ucfirst($child['gender']); ?></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    No children linked to your account yet. Please contact the administrator if you need to link your children.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php else: ?>
                    <!-- User Details Card for other roles (admin, teacher, etc.) -->
                    <div class="info-card">
                        <div class="card-header">
                            <i class="fas fa-user-circle mr-2"></i><?php echo ucfirst($role); ?> Details
                        </div>
                        <div class="card-body">
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-user text-success"></i>Full Name
                                </div>
                                <div class="info-value"><?php echo htmlspecialchars($userData['firstname'] . ' ' . $userData['lastname']); ?></div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-envelope text-primary"></i>Email
                                </div>
                                <div class="info-value"><?php echo htmlspecialchars($userData['email']); ?></div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-id-badge text-warning"></i>User Role
                                </div>
                                <div class="info-value">
                                    <span class="badge badge-info badge-pill">
                                        <?php echo ucfirst($userData['role']); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-calendar-alt text-purple"></i>Account Created
                                </div>
                                <div class="info-value"><?php echo date('F j, Y', strtotime($userData['createdat'])); ?></div>
                            </div>
                            
                            <?php if ($role === 'teacher'): ?>
                            <!-- Teacher-specific information if available -->
                            <?php
                            // Get teacher information
                            $stmt = $conn->prepare("SELECT * FROM teacher WHERE userid = ?");
                            $stmt->bind_param("s", $userid);
                            $stmt->execute();
                            $teacherResult = $stmt->get_result();
                            if ($teacherResult && $teacherResult->num_rows > 0) {
                                $teacherData = $teacherResult->fetch_assoc();
                            }
                            $stmt->close();
                            
                            if (isset($teacherData) && !empty($teacherData)):
                            ?>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-chalkboard-teacher text-info"></i>Teacher ID
                                </div>
                                <div class="info-value">
                                    <code class="bg-light px-2 py-1 rounded"><?php echo htmlspecialchars($teacherData['teacherid']); ?></code>
                                </div>
                            </div>
                            <!-- Add more teacher-specific fields as needed -->
                            <?php endif; ?>
                            <?php elseif ($role === 'admin'): ?>
                            <!-- Admin-specific information if available -->
                            <?php
                            // Get admin information if you have an admin table
                            $stmt = $conn->prepare("SELECT * FROM admin WHERE userid = ?");
                            $stmt->bind_param("s", $userid);
                            $stmt->execute();
                            $adminResult = $stmt->get_result();
                            if ($adminResult && $adminResult->num_rows > 0) {
                                $adminData = $adminResult->fetch_assoc();
                            }
                            $stmt->close();
                            
                            if (isset($adminData) && !empty($adminData)):
                            ?>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-user-shield text-danger"></i>Admin ID
                                </div>
                                <div class="info-value">
                                    <code class="bg-light px-2 py-1 rounded"><?php echo htmlspecialchars($adminData['adminid']); ?></code>
                                </div>
                            </div>
                            <!-- Add more admin-specific fields as needed -->
                            <?php endif; ?>
                            <?php endif; ?>
                            
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-key text-secondary"></i>Last Password Update
                                </div>
                                <div class="info-value">
                                    <?php echo isset($userData['passwordupdatedat']) ? date('F j, Y', strtotime($userData['passwordupdatedat'])) : 'Never updated'; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
    $(document).ready(function() {
        console.log('Profile page loaded successfully');
        
        // Ensure Edit Profile button works properly
        $('.edit-profile-btn').on('click', function(e) {
            window.location.href = 'edit_profile.php';
        });
    });
</script>

<?php include '../include/footer.php'; ?>