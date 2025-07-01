<?php
$pageTitle = "Edit Profile";
$breadcrumb = "Pages / <a href='../parent/view_profile.php' class='no-link-style'>Profile</a> / <a href='edit_profile.php' class='no-link-style'>Edit Profile</a>";
include '../include/header.php';
require_once '../database/db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['userid'])) {
    header("Location: ../login.php");
    exit();
}

$userid = $_SESSION['userid'];
$role = $_SESSION['role'];
$message = '';
$alertClass = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Connect to database
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // Check if this is an image upload form submission
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK && !isset($_POST['firstname'])) {
        // This is just a profile image upload - handle only the image
        $conn->begin_transaction();
        try {
            // Handle profile image upload
            $uploadDir = "../uploads/profile_images/";

            // Create directory if it doesn't exist
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Generate unique filename
            $fileExtension = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
            $newFilename = $userid . '_' . time() . '.' . $fileExtension;
            $targetFile = $uploadDir . $newFilename;

            // Check file type
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $fileType = mime_content_type($_FILES['profile_image']['tmp_name']);

            if (in_array($fileType, $allowedTypes)) {
                if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $targetFile)) {
                    // Update profile image path in database
                    $stmt = $conn->prepare("UPDATE users SET profile_image = ? WHERE userid = ?");
                    $stmt->bind_param("ss", $targetFile, $userid);
                    $stmt->execute();
                    $message = "Profile image updated successfully!";
                    $alertClass = "alert-success";
                } else {
                    throw new Exception("Error uploading image.");
                }
            } else {
                throw new Exception("Invalid file type. Please upload a JPEG, PNG, GIF, or WebP image.");
            }

            // Commit transaction
            $conn->commit();
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $message = "Error: " . $e->getMessage();
            $alertClass = "alert-danger";
        }
    }
    // For the main profile update form
    else if (isset($_POST['firstname'])) {
        $firstname = trim($_POST['firstname']);
        $lastname = trim($_POST['lastname']);
        $email = trim($_POST['email']);

        // Begin transaction
        $conn->begin_transaction();
        try {
            // Update basic user information
            $stmt = $conn->prepare("UPDATE users SET firstname = ?, lastname = ?, email = ? WHERE userid = ?");
            $stmt->bind_param("ssss", $firstname, $lastname, $email, $userid);
            $stmt->execute();

            // Handle role-specific updates
            switch ($role) {
                case 'parent':
                    if (isset($_POST['contact'])) {
                        $contact = trim($_POST['contact']);
                        $stmt = $conn->prepare("UPDATE parent SET contact = ? WHERE userid = ?");
                        $stmt->bind_param("ss", $contact, $userid);
                        $stmt->execute();
                    }
                    break;

                case 'student':
                    if (isset($_POST['ic']) && isset($_POST['gender'])) {
                        $ic = trim($_POST['ic']);
                        $gender = $_POST['gender'];
                        $stmt = $conn->prepare("UPDATE student SET ic = ?, gender = ? WHERE userid = ?");
                        $stmt->bind_param("sss", $ic, $gender, $userid);
                        $stmt->execute();
                    }
                    break;

                case 'teacher':
                    if (isset($_POST['gender'])) {
                        $gender = $_POST['gender'];
                        $stmt = $conn->prepare("UPDATE teacher SET gender = ? WHERE userid = ?");
                        $stmt->bind_param("ss", $gender, $userid);
                        $stmt->execute();
                    }
                    break;
            }

            // Commit transaction
            $conn->commit();
            $message = "Profile updated successfully!";
            $alertClass = "alert-success";
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $message = "Error: " . $e->getMessage();
            $alertClass = "alert-danger";
        }
    }
    // For password update form
    else if (isset($_POST['update_password'])) {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (!empty($currentPassword) && !empty($newPassword) && !empty($confirmPassword)) {
            $conn->begin_transaction();
            try {
                // Verify current password
                $stmt = $conn->prepare("SELECT password FROM users WHERE userid = ?");
                $stmt->bind_param("s", $userid);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();

                if (password_verify($currentPassword, $user['password'])) {
                    if ($newPassword === $confirmPassword) {
                        // Hash the new password
                        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

                        // Update password
                        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE userid = ?");
                        $stmt->bind_param("ss", $hashedPassword, $userid);
                        $stmt->execute();

                        $message = "Password updated successfully!";
                        $alertClass = "alert-success";
                    } else {
                        throw new Exception("New passwords do not match");
                    }
                } else {
                    throw new Exception("Current password is incorrect");
                }

                $conn->commit();
            } catch (Exception $e) {
                $conn->rollback();
                $message = "Error: " . $e->getMessage();
                $alertClass = "alert-danger";
            }
        } else {
            $message = "All password fields are required";
            $alertClass = "alert-warning";
        }
    }
}

// Fetch current user data
// Get user base information
$stmt = $conn->prepare("SELECT u.userid, u.email, u.role, u.firstname, u.lastname, u.profile_image 
                       FROM users u WHERE u.userid = ?");
$stmt->bind_param("s", $userid);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Get role-specific information
$roleSpecificData = [];
switch ($role) {
    case 'parent':
        $stmt = $conn->prepare("SELECT parentid, contact FROM parent WHERE userid = ?");
        $stmt->bind_param("s", $userid);
        $stmt->execute();
        $roleResult = $stmt->get_result();
        $roleSpecificData = $roleResult->fetch_assoc();
        break;

    case 'student':
        $stmt = $conn->prepare("SELECT studentid, ic, gender FROM student WHERE userid = ?");
        $stmt->bind_param("s", $userid);
        $stmt->execute();
        $roleResult = $stmt->get_result();
        $roleSpecificData = $roleResult->fetch_assoc();
        break;

    case 'teacher':
        $stmt = $conn->prepare("SELECT teacherid, gender FROM teacher WHERE userid = ?");
        $stmt->bind_param("s", $userid);
        $stmt->execute();
        $roleResult = $stmt->get_result();
        $roleSpecificData = $roleResult->fetch_assoc();
        break;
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

    .edit-profile-btn, .save-changes-btn, .back-btn {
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

    .edit-profile-btn:hover, .save-changes-btn:hover {
        background: #388e3c;
        color: white;
        text-decoration: none;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }
    
    .back-btn {
        background: #f8f9fa;
        color: #212529;
        border: 1px solid #ddd;
    }
    
    .back-btn:hover {
        background: #e9ecef;
        color: #212529;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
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
    
    .form-control {
        border-radius: 8px;
        padding: 0.65rem 1rem;
        border: 1px solid #e1e1e1;
        transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }
    
    .form-control:focus {
        border-color: #4caf50;
        box-shadow: 0 0 0 0.2rem rgba(76, 175, 80, 0.25);
    }

    .input-group-text {
        cursor: pointer;
        background-color: #f8f9fa;
        border-radius: 0 8px 8px 0;
        transition: background-color 0.2s ease;
    }
    
    .input-group-text:hover {
        background-color: #e9ecef;
    }
    
    .selectgroup-button {
        border: 1px solid #e1e1e1;
        padding: 0.5rem 1rem;
        border-radius: 4px;
        cursor: pointer;
        transition: background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
    }
    
    .selectgroup-input:checked + .selectgroup-button {
        background-color: #4caf50;
        color: white;
        border-color: #388e3c;
    }
    
    .selectgroup-button:hover {
        background-color: #f8f9fa;
    }
    
    .selectgroup-input:checked + .selectgroup-button:hover {
        background-color: #388e3c;
    }
</style>

<div class="container">
    <div class="page-inner">
        <div class="page-header">
            <h4 class="page-title"><?php echo $pageTitle; ?></h4>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="alert <?php echo $alertClass; ?> alert-dismissible fade show" role="alert">
                <?php echo $message; ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        <?php endif; ?>

        <!-- Profile content -->
        <div class="profile-container mt-4">
            <div class="row">
                <!-- Left column -->
                <div class="col-lg-4 col-md-5">
                    <!-- Profile Card -->
                    <div class="profile-card">
                        <div class="profile-header">
                            <div class="avatar-container">
                                <div class="avatar-circle" id="avatar-preview">
                                    <?php if (!empty($user['profile_image']) && file_exists($user['profile_image'])): ?>
                                        <img src="<?php echo $user['profile_image']; ?>" alt="Profile Picture" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                                    <?php else: ?>
                                        <i class="fas fa-user avatar-icon"></i>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="profile-name">
                                <?php echo $user['firstname'] . ' ' . $user['lastname']; ?>
                            </div>
                            <div class="profile-badge">
                                <i class="fas fa-<?php echo $role === 'student' ? 'graduation-cap' : ($role === 'teacher' ? 'chalkboard-teacher' : 'user'); ?>"></i>
                                <?php echo ucfirst($role); ?>
                            </div>
                            <div class="member-since">
                                <i class="fas fa-calendar-alt"></i>
                                Member since January 2025
                            </div>
                            
                            <form id="profile-image-form" enctype="multipart/form-data" method="POST">
                                <input type="file" name="profile_image" id="profile-image-input" class="d-none" accept="image/*">
                                <button type="button" id="change-photo-btn" class="edit-profile-btn">
                                    <i class="fa fa-camera"></i> Change Photo
                                </button>
                                <button type="submit" id="save-photo-btn" class="edit-profile-btn mt-2 d-none">
                                    <i class="fa fa-save"></i> Save Photo
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Password Update Card -->
                    <div class="info-card">
                        <div class="card-header">
                            <i class="fas fa-lock"></i>Password Update
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="form-group">
                                    <label for="current_password">Current Password</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text toggle-password" data-target="current_password">
                                                <i class="fa fa-eye-slash"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="new_password">New Password</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="new_password" name="new_password" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text toggle-password" data-target="new_password">
                                                <i class="fa fa-eye-slash"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="confirm_password">Confirm New Password</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                        <div class="input-group-append">
                                            <span class="input-group-text toggle-password" data-target="confirm_password">
                                                <i class="fa fa-eye-slash"></i>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <button type="submit" name="update_password" class="btn btn-primary">
                                    <i class="fa fa-lock mr-1"></i> Update Password
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Right column -->
                <div class="col-lg-8 col-md-7">
                    <!-- Profile Information Card -->
                    <div class="info-card">
                        <div class="card-header">
                            <i class="fas fa-user-edit"></i>Profile Information
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="info-row">
                                            <div class="info-label">
                                                <i class="fas fa-user text-success"></i>First Name
                                            </div>
                                            <div class="info-value w-100">
                                                <input type="text" class="form-control" id="firstname" name="firstname" value="<?php echo $user['firstname']; ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="info-row">
                                            <div class="info-label">
                                                <i class="fas fa-user text-success"></i>Last Name
                                            </div>
                                            <div class="info-value w-100">
                                                <input type="text" class="form-control" id="lastname" name="lastname" value="<?php echo $user['lastname']; ?>" required>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="info-row">
                                    <div class="info-label">
                                        <i class="fas fa-envelope text-primary"></i>Email Address
                                    </div>
                                    <div class="info-value w-100">
                                        <input type="email" class="form-control" id="email" name="email" value="<?php echo $user['email']; ?>" required>
                                    </div>
                                </div>

                                <?php if ($role === 'parent'): ?>
                                    <div class="info-row">
                                        <div class="info-label">
                                            <i class="fas fa-phone text-info"></i>Contact Number
                                        </div>
                                        <div class="info-value w-100">
                                            <input type="text" class="form-control" id="contact" name="contact" value="<?php echo $roleSpecificData['contact'] ?? ''; ?>">
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if ($role === 'student'): ?>
                                    <div class="info-row">
                                        <div class="info-label">
                                            <i class="fas fa-id-card text-info"></i>IC Number
                                        </div>
                                        <div class="info-value w-100">
                                            <input type="text" class="form-control" id="ic" name="ic" value="<?php echo $roleSpecificData['ic'] ?? ''; ?>">
                                        </div>
                                    </div>
                                    <div class="info-row">
                                        <div class="info-label">
                                            <i class="fas fa-venus-mars text-secondary"></i>Gender
                                        </div>
                                        <div class="info-value w-100">
                                            <div class="selectgroup selectgroup-pills">
                                                <label class="selectgroup-item">
                                                    <input type="radio" name="gender" value="male" class="selectgroup-input" <?php echo (isset($roleSpecificData['gender']) && $roleSpecificData['gender'] === 'male') ? 'checked' : ''; ?>>
                                                    <span class="selectgroup-button">Male</span>
                                                </label>
                                                <label class="selectgroup-item">
                                                    <input type="radio" name="gender" value="female" class="selectgroup-input" <?php echo (isset($roleSpecificData['gender']) && $roleSpecificData['gender'] === 'female') ? 'checked' : ''; ?>>
                                                    <span class="selectgroup-button">Female</span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if ($role === 'teacher'): ?>
                                    <div class="info-row">
                                        <div class="info-label">
                                            <i class="fas fa-venus-mars text-secondary"></i>Gender
                                        </div>
                                        <div class="info-value w-100">
                                            <div class="selectgroup selectgroup-pills">
                                                <label class="selectgroup-item">
                                                    <input type="radio" name="gender" value="male" class="selectgroup-input" <?php echo (isset($roleSpecificData['gender']) && $roleSpecificData['gender'] === 'male') ? 'checked' : ''; ?>>
                                                    <span class="selectgroup-button">Male</span>
                                                </label>
                                                <label class="selectgroup-item">
                                                    <input type="radio" name="gender" value="female" class="selectgroup-input" <?php echo (isset($roleSpecificData['gender']) && $roleSpecificData['gender'] === 'female') ? 'checked' : ''; ?>>
                                                    <span class="selectgroup-button">Female</span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="mt-4 d-flex justify-content-between">
                                    <a href="view_profile.php" class="back-btn">
                                        <i class="fa fa-arrow-left"></i> Back to Profile
                                    </a>
                                    <button type="submit" class="save-changes-btn">
                                        <i class="fa fa-save"></i> Save Changes
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Handle profile image change
        const profileImageInput = document.getElementById('profile-image-input');
        const changePhotoBtn = document.getElementById('change-photo-btn');
        const savePhotoBtn = document.getElementById('save-photo-btn');
        const avatarPreview = document.getElementById('avatar-preview');

        changePhotoBtn.addEventListener('click', function() {
            profileImageInput.click();
        });

        profileImageInput.addEventListener('change', function(event) {
            if (event.target.files.length > 0) {
                const file = event.target.files[0];
                const reader = new FileReader();

                reader.onload = function(e) {
                    // Clear avatar preview
                    avatarPreview.innerHTML = '';
                    
                    // Create image element
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.alt = 'Profile Picture';
                    img.style.width = '100%';
                    img.style.height = '100%';
                    img.style.borderRadius = '50%';
                    img.style.objectFit = 'cover';
                    
                    // Add to preview
                    avatarPreview.appendChild(img);
                    savePhotoBtn.classList.remove('d-none');
                };

                reader.readAsDataURL(file);
            }
        });

        // Password toggle visibility
        const togglePasswordElements = document.querySelectorAll('.toggle-password');

        togglePasswordElements.forEach(function(element) {
            element.addEventListener('click', function() {
                const targetId = this.getAttribute('data-target');
                const passwordInput = document.getElementById(targetId);
                const icon = this.querySelector('i');

                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                } else {
                    passwordInput.type = 'password';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                }
            });
        });

        // Form validation
        const mainForm = document.querySelector('.info-card form');
        const passwordForm = document.querySelector('.info-card:nth-of-type(2) form');

        if (passwordForm) {
            passwordForm.addEventListener('submit', function(event) {
                const newPassword = document.getElementById('new_password')?.value || '';
                const confirmPassword = document.getElementById('confirm_password')?.value || '';

                if (newPassword !== confirmPassword) {
                    event.preventDefault();
                    alert('New passwords do not match!');
                }
            });
        }
    });
</script>

<?php
// Close the connection at the very end
$conn->close();
include '../include/footer.php';
?>