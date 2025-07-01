<?php
$pageTitle = "Make Announcement";
$breadcrumb = "Pages / <a href='../announcement/announcement.php' class='no-link-style'>Announcement</a> / <a href='../announcement/add_announcement.php' class='no-link-style'>Add Announcement</a>";
include '../include/header.php';

// Check if the user is logged in
if (!isset($_SESSION['userid'])) {
    header("Location: ../authentication/signin.php");
    exit();
}

// Get the user's role and ID
$role = $_SESSION['role'];
$userid = $_SESSION['userid'];

// Only allow admin and teacher to access this page
if ($role != 'admin' && $role != 'teacher') {
    header("Location: announcement.php");
    exit();
}

// We'll handle form submission via AJAX, so we don't need server-side processing here
?>

<!-- Include SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Client-side validation and AJAX submission script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('announcement-form');
    
    if (form) {
        form.addEventListener('submit', function(event) {
            event.preventDefault(); // Prevent the default form submission
            
            const title = document.getElementById('title').value.trim();
            const message = document.getElementById('message').value.trim();
            const checkboxes = document.querySelectorAll('input[name="target_audience[]"]:checked');
            
            // Validate form fields
            if (title === '') {
                Swal.fire({
                    title: 'Error!',
                    text: 'Please enter an announcement title',
                    icon: 'error',
                    confirmButtonColor: '#3085d6'
                });
                return false;
            }
            
            if (message === '') {
                Swal.fire({
                    title: 'Error!',
                    text: 'Please enter an announcement message',
                    icon: 'error',
                    confirmButtonColor: '#3085d6'
                });
                return false;
            }
            
            if (checkboxes.length === 0) {
                Swal.fire({
                    title: 'Error!',
                    text: 'Please select at least one target audience',
                    icon: 'error',
                    confirmButtonColor: '#3085d6'
                });
                return false;
            }
            
            // Show loading state
            Swal.fire({
                title: 'Creating announcement...',
                text: 'Please wait',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
            
            // Get form data and submit via AJAX
            const formData = new FormData(form);
            
            fetch('add_announcement_ajax.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: 'Success!',
                        text: data.message,
                        icon: 'success',
                        confirmButtonColor: '#3085d6'
                    }).then(() => {
                        window.location.href = 'announcement.php';
                    });
                } else {
                    Swal.fire({
                        title: 'Error!',
                        text: data.message,
                        icon: 'error',
                        confirmButtonColor: '#3085d6'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    title: 'Error!',
                    text: 'An unexpected error occurred',
                    icon: 'error',
                    confirmButtonColor: '#3085d6'
                });
            });
        });
    }
});
</script>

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
                        <h4 class="card-title">Announcement Form</h4>
                    </div>
                    <div class="card-body">
                        <form action="add_announcement.php" method="POST" id="announcement-form">
                            <div class="form-group">
                                <label for="title">Title:</label>
                                <input type="text" class="form-control" id="title" name="title">
                            </div>
                            <div class="form-group">
                                <label for="message">Message:</label>
                                <textarea class="form-control" id="message" name="message" rows="5"></textarea>
                            </div>
                            <div class="form-group">
                                <label for="target_audience">Target Audience:</label>
                                <div class="selectgroup selectgroup-pills">
                                    <?php if ($role == 'admin'): ?>
                                        <label class="selectgroup-item">
                                            <input type="checkbox" name="target_audience[]" value="All" class="selectgroup-input" />
                                            <span class="selectgroup-button">All</span>
                                        </label>
                                        <label class="selectgroup-item">
                                            <input type="checkbox" name="target_audience[]" value="Teachers" class="selectgroup-input" />
                                            <span class="selectgroup-button">Teachers</span>
                                        </label>
                                    <?php endif; ?>
                                    <label class="selectgroup-item">
                                        <input type="checkbox" name="target_audience[]" value="Students" class="selectgroup-input" />
                                        <span class="selectgroup-button">Students</span>
                                    </label>
                                    <label class="selectgroup-item">
                                        <input type="checkbox" name="target_audience[]" value="Parents" class="selectgroup-input" />
                                        <span class="selectgroup-button">Parents</span>
                                    </label>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">Submit</button>
                            <button type="button" class="btn btn-secondary" onclick="history.back()">Cancel</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../include/footer.php'; ?>