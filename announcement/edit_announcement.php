<?php
$pageTitle = "Edit Announcement";
$breadcrumb = "Pages / <a href='../announcement/announcement.php' class='no-link-style'>Announcement</a> / <a href='../announcement/edit_announcement.php' class='no-link-style'>Edit Announcement</a>";
include '../include/header.php';

// Check if the user is logged in
if (!isset($_SESSION['userid'])) {
    header("Location: ../authentication/signin.php");
    exit();
}

// Get the user's role and ID
$role = $_SESSION['role'];
$currentUserId = $_SESSION['userid'];

// Only allow admin and teacher to access this page
if ($role != 'admin' && $role != 'teacher') {
    header("Location: announcement.php");
    exit();
}

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: announcement.php?error=invalid_id");
    exit();
}

$announcement_id = $_GET['id'];
$error_message = "";
$success_message = "";

// Fetch the existing announcement data
$stmt = $conn->prepare("SELECT a.title, a.message, a.target_audience, a.userid FROM announcement a WHERE a.announcementid = ?");
$stmt->bind_param("s", $announcement_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: announcement.php?error=not_found");
    exit();
}

$row = $result->fetch_assoc();
$title = $row['title'];
$message = $row['message'];
$target_audience = $row['target_audience'];
$creator_id = $row['userid'];
$stmt->close();

// Check authorization
if ($role == 'teacher' && $creator_id != $currentUserId) {
    header("Location: announcement.php?error=unauthorized");
    exit();
}

// Handle form submission for editing announcements
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $message = trim($_POST['message']);
    
    // Validate inputs
    if (empty($title)) {
        $error_message = "Title cannot be empty.";
    } elseif (empty($message)) {
        $error_message = "Message cannot be empty.";
    } elseif (!isset($_POST['target_audience']) || empty($_POST['target_audience'])) {
        $error_message = "Please select at least one target audience.";
    } else {
        // Ensure teachers can only select "Students" and "Parents"
        if ($role == 'teacher') {
            $target_audience = array_intersect($_POST['target_audience'], ['Students', 'Parents']);
        } else {
            $target_audience = $_POST['target_audience'];
        }
        
        $target_audience = implode(', ', $target_audience); // Combine selected values into a string

        // Update the announcement in the database
        $stmt = $conn->prepare("UPDATE announcement SET title = ?, message = ?, target_audience = ? WHERE announcementid = ?");
        $stmt->bind_param("ssss", $title, $message, $target_audience, $announcement_id);

        if ($stmt->execute()) {
            $success_message = "Announcement updated successfully.";
            // Redirection will be handled by SweetAlert
        } else {
            $error_message = "Error: " . $stmt->error;
        }

        $stmt->close();
    }
}
?>

<!-- Include SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Client-side validation script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('edit-announcement-form');
    
    if (form) {
        form.addEventListener('submit', function(event) {
            const title = document.getElementById('title').value.trim();
            const message = document.getElementById('message').value.trim();
            const checkboxes = document.querySelectorAll('input[name="target_audience[]"]:checked');
            
            if (title === '') {
                event.preventDefault();
                Swal.fire({
                    title: 'Error!',
                    text: 'Please enter an announcement title',
                    icon: 'error',
                    confirmButtonColor: '#3085d6'
                });
                return false;
            }
            
            if (message === '') {
                event.preventDefault();
                Swal.fire({
                    title: 'Error!',
                    text: 'Please enter an announcement message',
                    icon: 'error',
                    confirmButtonColor: '#3085d6'
                });
                return false;
            }
            
            if (checkboxes.length === 0) {
                event.preventDefault();
                Swal.fire({
                    title: 'Error!',
                    text: 'Please select at least one target audience',
                    icon: 'error',
                    confirmButtonColor: '#3085d6'
                });
                return false;
            }
        });
    }
});
</script>

<!-- SweetAlert for server-side messages -->
<?php if (!empty($error_message) || !empty($success_message)): ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        <?php if (!empty($success_message)): ?>
        Swal.fire({
            title: 'Success!',
            text: '<?php echo $success_message; ?>',
            icon: 'success',
            confirmButtonColor: '#3085d6'
        }).then((result) => {
            window.location.href = 'announcement.php';
        });
        <?php elseif (!empty($error_message)): ?>
        Swal.fire({
            title: 'Error!',
            text: '<?php echo $error_message; ?>',
            icon: 'error',
            confirmButtonColor: '#3085d6'
        });
        <?php endif; ?>
    });
</script>
<?php endif; ?>

<div class="container">
    <div class="page-inner">
        <div class="page-header">
            <h4 class="page-title"><?php echo $pageTitle; ?></h4>
        </div>
        <!-- Announcement Form -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Edit Announcement</h4>
                    </div>
                    <div class="card-body">
                        <form action="edit_announcement.php?id=<?php echo $announcement_id; ?>" method="POST" id="edit-announcement-form">
                            <div class="form-group">
                                <label for="title">Title:</label>
                                <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($title); ?>">
                            </div>
                            <div class="form-group">
                                <label for="message">Message:</label>
                                <textarea class="form-control" id="message" name="message" rows="5"><?php echo htmlspecialchars($message); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label for="target_audience">Target Audience:</label>
                                <div class="selectgroup selectgroup-pills">
                                    <?php if ($role == 'admin'): ?>
                                        <label class="selectgroup-item">
                                            <input type="checkbox" name="target_audience[]" value="All" class="selectgroup-input" <?php echo (strpos($target_audience, 'All') !== false) ? 'checked' : ''; ?> />
                                            <span class="selectgroup-button">All</span>
                                        </label>
                                        <label class="selectgroup-item">
                                            <input type="checkbox" name="target_audience[]" value="Teachers" class="selectgroup-input" <?php echo (strpos($target_audience, 'Teachers') !== false) ? 'checked' : ''; ?> />
                                            <span class="selectgroup-button">Teachers</span>
                                        </label>
                                    <?php endif; ?>
                                    <label class="selectgroup-item">
                                        <input type="checkbox" name="target_audience[]" value="Students" class="selectgroup-input" <?php echo (strpos($target_audience, 'Students') !== false) ? 'checked' : ''; ?> />
                                        <span class="selectgroup-button">Students</span>
                                    </label>
                                    <label class="selectgroup-item">
                                        <input type="checkbox" name="target_audience[]" value="Parents" class="selectgroup-input" <?php echo (strpos($target_audience, 'Parents') !== false) ? 'checked' : ''; ?> />
                                        <span class="selectgroup-button">Parents</span>
                                    </label>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">Update</button>
                            <a href="announcement.php" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../include/footer.php'; ?>

<?php
$conn->close();
?>