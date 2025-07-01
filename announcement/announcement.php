<?php
$pageTitle = "Announcement";
$breadcrumb = "Pages / <a href='../announcement/announcement.php' class='no-link-style'>Announcement</a>";
include '../include/header.php';

// Check if the user is logged in
if (!isset($_SESSION['userid'])) {
    header("Location: ../authentication/signin.php");
    exit();
}

// Get the user's role and userid
$role = $_SESSION['role'];
$currentUserId = $_SESSION['userid'];

// Fetch announcements from the database - UPDATED to include creator's userid
if ($role == 'admin') {
    $stmt = $conn->prepare("SELECT a.announcementid, a.title, a.message, a.created_at, a.target_audience, a.userid as creator_userid, u.firstname, u.role FROM announcement a JOIN users u ON a.userid = u.userid ORDER BY a.created_at DESC");
    $stmt->execute();
} else if ($role == 'teacher') {
    // FIXED: Include announcements created by this teacher regardless of target audience
    $stmt = $conn->prepare("SELECT a.announcementid, a.title, a.message, a.created_at, a.target_audience, a.userid as creator_userid, u.firstname, u.role 
                          FROM announcement a 
                          JOIN users u ON a.userid = u.userid 
                          WHERE a.userid = ? OR FIND_IN_SET('All', a.target_audience) OR FIND_IN_SET('Teachers', a.target_audience) 
                          ORDER BY a.created_at DESC");
    $stmt->bind_param("s", $currentUserId);
    $stmt->execute();
} else if ($role == 'student') {
    $stmt = $conn->prepare("SELECT a.announcementid, a.title, a.message, a.created_at, a.target_audience, a.userid as creator_userid, u.firstname, u.role FROM announcement a JOIN users u ON a.userid = u.userid WHERE FIND_IN_SET('All', a.target_audience) OR FIND_IN_SET('Students', a.target_audience) ORDER BY a.created_at DESC");
    $stmt->execute();
} else if ($role == 'parent') {
    $stmt = $conn->prepare("SELECT a.announcementid, a.title, a.message, a.created_at, a.target_audience, a.userid as creator_userid, u.firstname, u.role FROM announcement a JOIN users u ON a.userid = u.userid WHERE FIND_IN_SET('All', a.target_audience) OR FIND_IN_SET('Parents', a.target_audience) ORDER BY a.created_at DESC");
    $stmt->execute();
}

$result = $stmt->get_result();
?>

<style>
    .announcement-card {
        border: none;
        border-radius: 15px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
        margin-bottom: 25px;
        overflow: hidden;
    }

    .announcement-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    }

    .announcement-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 20px;
        position: relative;
    }

    .announcement-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0) 100%);
    }

    .announcement-title {
        font-size: 1.5rem;
        font-weight: 600;
        margin-bottom: 10px;
        color: white;
    }

    .announcement-author {
        display: flex;
        align-items: center;
        margin-bottom: 0;
        font-size: 0.9rem;
        opacity: 0.9;
    }

    .author-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 12px;
        font-size: 1.2rem;
    }

    .announcement-body {
        padding: 25px;
        background: white;
    }

    .announcement-message {
        font-size: 1rem;
        line-height: 1.6;
        color: #555;
        margin-bottom: 20px;
    }

    .announcement-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 15px;
        border-top: 1px solid #eee;
    }

    .announcement-date {
        color: #888;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
    }

    .announcement-date i {
        margin-right: 8px;
    }

    .announcement-actions {
        display: flex;
        gap: 8px;
    }

    .action-btn {
        padding: 8px 12px;
        border-radius: 8px;
        border: none;
        font-size: 0.85rem;
        font-weight: 500;
        transition: all 0.3s ease;
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 5px;
        cursor: pointer;
        position: relative;
        z-index: 10;
    }

    .action-btn:hover {
        transform: translateY(-2px);
        text-decoration: none;
    }

    .btn-edit {
        background: #ffeaa7;
        color: #fdcb6e;
        border: 1px solid #fdcb6e;
    }

    .btn-edit:hover {
        background: #fdcb6e;
        color: white;
        box-shadow: 0 4px 15px rgba(253, 203, 110, 0.3);
    }

    .btn-delete {
        background: #fab1a0;
        color: #e17055;
        border: 1px solid #e17055;
    }

    .btn-delete:hover {
        background: #e17055;
        color: white;
        box-shadow: 0 4px 15px rgba(225, 112, 85, 0.3);
    }

    .page-header-enhanced {
        background: linear-gradient(135deg, #74b9ff 0%, #0984e3 100%);
        color: white;
        padding: 30px;
        border-radius: 15px;
        margin-bottom: 30px;
        position: relative;
        overflow: hidden;
    }

    .page-header-enhanced::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 100%;
        height: 200%;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
        transform: rotate(45deg);
    }

    .page-title-enhanced {
        font-size: 2.5rem;
        font-weight: 700;
        margin-bottom: 10px;
        position: relative;
    }

    .page-subtitle {
        font-size: 1.1rem;
        opacity: 0.9;
        margin-bottom: 0;
        position: relative;
    }

    .add-announcement-btn {
        background: linear-gradient(135deg, #00b894 0%, #00a085 100%);
        color: white;
        border: none;
        padding: 12px 25px;
        border-radius: 25px;
        font-weight: 600;
        transition: all 0.3s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        position: relative;
        z-index: 1;
        cursor: pointer;
    }

    .add-announcement-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0, 184, 148, 0.3);
        color: white;
        text-decoration: none;
    }

    .no-announcements {
        text-align: center;
        padding: 60px 20px;
        color: #888;
    }

    .no-announcements i {
        font-size: 4rem;
        margin-bottom: 20px;
        color: #ddd;
    }

    .target-badge {
        display: inline-block;
        background: rgba(255, 255, 255, 0.2);
        color: white;
        padding: 4px 10px;
        border-radius: 15px;
        font-size: 0.75rem;
        font-weight: 500;
        margin-top: 5px;
    }

    @media (max-width: 768px) {
        .page-title-enhanced {
            font-size: 2rem;
        }

        .announcement-footer {
            flex-direction: column;
            gap: 15px;
            align-items: flex-start;
        }

        .announcement-actions {
            align-self: flex-end;
        }

        /* Fix for oval avatar issue */
        .author-avatar {
            min-width: 40px;
            aspect-ratio: 1/1;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Fix for buttons in mobile view */
        .action-btn {
            padding: 8px 15px;
            min-width: 85px;
            text-align: center;
            justify-content: center;
        }

        /* Better organization of header elements */
        .announcement-header .d-flex {
            flex-direction: column;
        }

        .announcement-actions {
            margin-top: 15px;
            align-self: flex-start;
            width: 100%;
            display: flex;
            justify-content: space-between;
        }

        /* Improve Create New button */
        .add-announcement-btn {
            padding: 10px 18px;
            font-size: 0.9rem;
        }
    }
</style>

<div class="container">
    <div class="page-inner">
        <!-- Enhanced Page Header -->
        <div class="page-header-enhanced">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="page-title-enhanced">📢 Announcements</h1>
                    <p class="page-subtitle">Stay updated with the latest news and updates</p>
                </div>
                <?php if ($role == 'admin' || $role == 'teacher'): ?>
                    <a href="add_announcement.php" class="add-announcement-btn">
                        <i class="fas fa-plus"></i> Create New
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Announcements List -->
        <div class="row">
            <div class="col-12">
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <div class="announcement-card" id="announcement-<?php echo htmlspecialchars($row['announcementid']); ?>">
                            <div class="announcement-header">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h2 class="announcement-title"><?php echo htmlspecialchars($row['title']); ?></h2>
                                        <div class="announcement-author">
                                            <div class="author-avatar">
                                                <i class="fas fa-user"></i>
                                            </div>
                                            <div>
                                                <strong><?php echo ($row['role'] == 'admin' ? 'Admin' : 'Teacher') . ' ' . ucwords(htmlspecialchars($row['firstname'])); ?></strong>
                                                <div class="target-badge">
                                                    For: <?php echo htmlspecialchars($row['target_audience']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php
                                    // Show edit/remove buttons based on user permissions
                                    $canEdit = false;

                                    if ($role == 'admin') {
                                        // Admin can edit/remove all announcements
                                        $canEdit = true;
                                    } else if ($role == 'teacher' && $row['creator_userid'] == $currentUserId) {
                                        // Teacher can only edit/remove their own announcements
                                        $canEdit = true;
                                    }

                                    if ($canEdit): ?>
                                        <div class="announcement-actions">
                                            <a href="edit_announcement.php?id=<?php echo htmlspecialchars($row['announcementid']); ?>" class="action-btn btn-edit">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                            <button type="button"
                                                class="action-btn btn-delete"
                                                data-announcement-id="<?php echo htmlspecialchars($row['announcementid']); ?>"
                                                data-announcement-title="<?php echo htmlspecialchars($row['title']); ?>">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="announcement-body">
                                <div class="announcement-message">
                                    <?php echo nl2br(htmlspecialchars($row['message'])); ?>
                                </div>
                                <div class="announcement-footer">
                                    <div class="announcement-date">
                                        <i class="fas fa-calendar-alt"></i>
                                        <span><?php echo date('F j, Y \a\t g:i A', strtotime($row['created_at'])); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="announcement-card">
                        <div class="no-announcements">
                            <i class="fas fa-bullhorn"></i>
                            <h3>No Announcements Yet</h3>
                            <p class="text-muted">There are no announcements to display at the moment.</p>
                            <?php if ($role == 'admin' || $role == 'teacher'): ?>
                                <a href="add_announcement.php" class="add-announcement-btn mt-3">
                                    <i class="fas fa-plus"></i> Create First Announcement
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Include SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Script for SweetAlert2 confirmation -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        console.log('DOM loaded, SweetAlert2 available:', typeof Swal !== 'undefined');

        // Add event listeners to all delete buttons
        const deleteButtons = document.querySelectorAll('.btn-delete');

        deleteButtons.forEach(button => {
            button.addEventListener('click', function() {
                const announcementId = this.getAttribute('data-announcement-id');
                const announcementTitle = this.getAttribute('data-announcement-title');

                console.log('Delete button clicked:', announcementId, announcementTitle);
                confirmDelete(announcementId, announcementTitle);
            });
        });

        // Get URL parameters
        const urlParams = new URLSearchParams(window.location.search);

        // Check for delete success
        if (urlParams.get('delete') === 'success') {
            Swal.fire({
                title: 'Deleted!',
                text: 'The announcement has been deleted successfully.',
                icon: 'success',
                confirmButtonColor: '#3085d6'
            });
        }

        // Check for errors
        const error = urlParams.get('error');
        if (error) {
            let message = 'An error occurred.';

            if (error === 'unauthorized') {
                message = 'You are not authorized to delete this announcement.';
            } else if (error === 'not_found') {
                message = 'Announcement not found.';
            } else if (error === 'delete_failed') {
                message = 'Failed to delete the announcement.';
            }

            Swal.fire({
                title: 'Error',
                text: message,
                icon: 'error',
                confirmButtonColor: '#3085d6'
            });
        }

        // Clean up URL after showing alerts
        if (urlParams.has('delete') || urlParams.has('error')) {
            window.history.replaceState({}, document.title, window.location.pathname);
        }
    });

    function confirmDelete(announcementId, title) {
        console.log('confirmDelete called with:', announcementId, title);

        // Check if SweetAlert2 is loaded
        if (typeof Swal === 'undefined') {
            console.error('SweetAlert2 is not loaded!');
            if (confirm('Are you sure you want to delete the announcement "' + title + '"?')) {
                window.location.href = 'remove_announcement.php?id=' + announcementId;
            }
            return;
        }

        Swal.fire({
            title: 'Are you sure?',
            text: 'You are about to delete the announcement "' + title + '"',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e17055',
            cancelButtonColor: '#7f8c8d',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                // Show loading state
                Swal.fire({
                    title: 'Deleting...',
                    text: 'Please wait while we delete the announcement.',
                    icon: 'info',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                // Use AJAX instead of direct navigation
                fetch('remove_announcement.php?id=' + announcementId, {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(response => {
                        if (!response.ok) {
                            throw new Error('Network response was not ok');
                        }
                        return response.text();
                    })
                    .then(data => {
                        console.log('Delete response:', data);

                        // Remove the announcement from DOM
                        const element = document.getElementById('announcement-' + announcementId);
                        if (element) {
                            element.style.transition = 'all 0.3s ease';
                            element.style.opacity = '0';
                            element.style.height = '0';
                            element.style.overflow = 'hidden';

                            setTimeout(() => {
                                element.remove();

                                // Check if there are no announcements left
                                const remainingAnnouncements = document.querySelectorAll('.announcement-card');
                                if (remainingAnnouncements.length === 0) {
                                    // Add "no announcements" message
                                    const container = document.querySelector('.col-12');
                                    if (container) {
                                        const noAnnouncementsHtml = `
                                        <div class="announcement-card">
                                            <div class="no-announcements">
                                                <i class="fas fa-bullhorn"></i>
                                                <h3>No Announcements Yet</h3>
                                                <p class="text-muted">There are no announcements to display at the moment.</p>
                                                <?php if ($role == 'admin' || $role == 'teacher'): ?>
                                                    <a href="add_announcement.php" class="add-announcement-btn mt-3">
                                                        <i class="fas fa-plus"></i> Create First Announcement
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    `;
                                        container.innerHTML = noAnnouncementsHtml;
                                    }
                                }
                            }, 300);
                        }

                        // Show success message
                        Swal.fire({
                            title: 'Deleted!',
                            text: 'The announcement has been deleted successfully.',
                            icon: 'success',
                            confirmButtonColor: '#3085d6'
                        });
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            title: 'Error!',
                            text: 'Failed to delete the announcement.',
                            icon: 'error',
                            confirmButtonColor: '#3085d6'
                        });
                    });
            }
        }).catch((error) => {
            console.error('SweetAlert2 error:', error);
            // Fallback to regular confirm dialog
            if (confirm('Are you sure you want to delete the announcement "' + title + '"?')) {
                window.location.href = 'remove_announcement.php?id=' + announcementId;
            }
        });
    }
</script>

<?php include '../include/footer.php'; ?>

<?php
$conn->close();
?>