<?php
$pageTitle = "Add Recorded Session";
$breadcrumb = "Admin / Add Recorded Session";
include '../include/header.php';

// Create uploads directory if it doesn't exist
$upload_dir = "../uploads/videos/";
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Connect to database
    include_once '../database/db_connection.php';
    
    // Get form data with basic validation
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $category = mysqli_real_escape_string($conn, $_POST['category']);
    $tags = mysqli_real_escape_string($conn, $_POST['tags']);
    $duration = mysqli_real_escape_string($conn, $_POST['duration']);
    $thumbnail_type = mysqli_real_escape_string($conn, $_POST['thumbnail_type']);
    $thumbnail_url = mysqli_real_escape_string($conn, $_POST['thumbnail_url']);
    $thumbnail_icon = mysqli_real_escape_string($conn, $_POST['thumbnail_icon']);
    $teacher_name = mysqli_real_escape_string($conn, $_POST['teacher_name']);
    $teacher_avatar = mysqli_real_escape_string($conn, $_POST['teacher_avatar']);
    $date_recorded = mysqli_real_escape_string($conn, $_POST['date_recorded']);
    
    // Handle video file upload
    $video_url = '';
    $upload_error = '';
    
    if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] == 0) {
        $allowed_types = array('video/mp4', 'video/webm', 'video/ogg');
        $max_size = 500 * 1024 * 1024; // 500MB
        
        if (in_array($_FILES['video_file']['type'], $allowed_types)) {
            if ($_FILES['video_file']['size'] <= $max_size) {
                // Generate unique filename
                $file_name = uniqid() . '_' . basename($_FILES['video_file']['name']);
                $upload_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['video_file']['tmp_name'], $upload_path)) {
                    $video_url = 'uploads/videos/' . $file_name;
                } else {
                    $upload_error = "Failed to upload video file.";
                }
            } else {
                $upload_error = "Video file is too large. Maximum size is 500MB.";
            }
        } else {
            $upload_error = "Invalid file type. Allowed types: MP4, WebM, OGG.";
        }
    }
    
    if (empty($upload_error)) {
        // Insert the data
        $sql = "INSERT INTO recorded_sessions (title, category, tags, duration, thumbnail_type, thumbnail_url, thumbnail_icon, 
                teacher_name, teacher_avatar, date_recorded, video_url) 
                VALUES ('$title', '$category', '$tags', '$duration', '$thumbnail_type', '$thumbnail_url', '$thumbnail_icon', 
                '$teacher_name', '$teacher_avatar', '$date_recorded', '$video_url')";
        
        if (mysqli_query($conn, $sql)) {
            $success_message = "New recorded session added successfully!";
        } else {
            $error_message = "Error: " . mysqli_error($conn);
        }
    } else {
        $error_message = $upload_error;
    }
    
    mysqli_close($conn);
}

// Fetch existing recorded sessions for display
include_once '../database/db_connection.php';
$sessions_sql = "SELECT * FROM recorded_sessions ORDER BY date_recorded DESC";
$sessions_result = mysqli_query($conn, $sessions_sql);
?>

<div class="container">
    <div class="page-inner">
        <div class="page-header">
            <h4 class="page-title"><?php echo $pageTitle; ?></h4>
        </div>
        
        <?php if (isset($success_message)): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="alert alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Add New Recorded Session</h4>
            </div>
            <div class="card-body">
                <form method="post" action="" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="title">Title</label>
                                <input type="text" class="form-control" id="title" name="title" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="category">Category</label>
                                <select class="form-control" id="category" name="category" required>
                                    <option value="Tasmik">Tasmik</option>
                                    <option value="Murajaah Al-Quraan">Murajaah Al-Quraan</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="tags">Tags (comma separated)</label>
                                <input type="text" class="form-control" id="tags" name="tags" placeholder="Tasmik,Beginner">
                            </div>
                            
                            <div class="form-group">
                                <label for="duration">Duration</label>
                                <input type="text" class="form-control" id="duration" name="duration" placeholder="30:45">
                            </div>
                            
                            <div class="form-group">
                                <label>Thumbnail Type</label>
                                <div class="custom-control custom-radio">
                                    <input type="radio" id="thumbnailTypeImage" name="thumbnail_type" class="custom-control-input" value="image" checked>
                                    <label class="custom-control-label" for="thumbnailTypeImage">Image</label>
                                </div>
                                <div class="custom-control custom-radio">
                                    <input type="radio" id="thumbnailTypeIcon" name="thumbnail_type" class="custom-control-input" value="icon">
                                    <label class="custom-control-label" for="thumbnailTypeIcon">Icon</label>
                                </div>
                            </div>
                            
                            <!-- New video file upload field -->
                            <div class="form-group">
                                <label for="video_file">Video File</label>
                                <input type="file" class="form-control-file" id="video_file" name="video_file" accept="video/*">
                                <small class="form-text text-muted">Supported formats: MP4, WebM, OGG (Max size: 500MB)</small>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group thumbnail-url-group">
                                <label for="thumbnail_url">Thumbnail URL</label>
                                <input type="text" class="form-control" id="thumbnail_url" name="thumbnail_url" placeholder="https://via.placeholder.com/640x360/4CAF50/FFFFFF?text=Tasmik+Session">
                            </div>
                            
                            <div class="form-group thumbnail-icon-group" style="display: none;">
                                <label for="thumbnail_icon">Thumbnail Icon</label>
                                <input type="text" class="form-control" id="thumbnail_icon" name="thumbnail_icon" placeholder="fas fa-microphone-alt">
                                <small class="form-text text-muted">Use FontAwesome classes (e.g., fas fa-quran)</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="teacher_name">Teacher Name</label>
                                <input type="text" class="form-control" id="teacher_name" name="teacher_name" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="teacher_avatar">Teacher Avatar URL</label>
                                <input type="text" class="form-control" id="teacher_avatar" name="teacher_avatar" placeholder="https://via.placeholder.com/50">
                            </div>
                            
                            <div class="form-group">
                                <label for="date_recorded">Date Recorded</label>
                                <input type="date" class="form-control" id="date_recorded" name="date_recorded" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-success">Add Recorded Session</button>
                        <a href="../student/recorded_session.php" class="btn btn-outline-secondary">View All Sessions</a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Display existing sessions -->
        <div class="card mt-4">
            <div class="card-header">
                <h4 class="card-title">Existing Recorded Sessions</h4>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Teacher</th>
                                <th>Date Recorded</th>
                                <th>Video</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if (mysqli_num_rows($sessions_result) > 0) {
                                while ($row = mysqli_fetch_assoc($sessions_result)) {
                                    $has_video = !empty($row['video_url']);
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['title']); ?></td>
                                    <td><span class="badge badge-<?php echo $row['category'] == 'Tasmik' ? 'success' : 'primary'; ?>"><?php echo htmlspecialchars($row['category']); ?></span></td>
                                    <td><?php echo htmlspecialchars($row['teacher_name']); ?></td>
                                    <td><?php echo date('j M Y', strtotime($row['date_recorded'])); ?></td>
                                    <td>
                                        <?php if ($has_video): ?>
                                            <span class="text-success"><i class="fas fa-check-circle"></i> Uploaded</span>
                                        <?php else: ?>
                                            <span class="text-warning"><i class="fas fa-exclamation-triangle"></i> No video</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-info preview-btn" data-id="<?php echo $row['id']; ?>" 
                                            data-title="<?php echo htmlspecialchars($row['title']); ?>" 
                                            data-video="<?php echo htmlspecialchars($row['video_url']); ?>">
                                            <i class="fas fa-play"></i> Preview
                                        </button>
                                    </td>
                                </tr>
                            <?php
                                }
                            } else {
                                echo '<tr><td colspan="6" class="text-center">No recorded sessions found</td></tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Video Player Modal -->
<div class="modal fade" id="videoPlayerModal" tabindex="-1" role="dialog" aria-labelledby="videoPlayerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="videoPlayerModalLabel">Video Session</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="videoPlayer">
                    <video id="recordedVideo" class="w-100" controls>
                        <source src="" type="video/mp4">
                        Your browser does not support the video tag.
                    </video>
                </div>
                <div id="videoLoadingMessage" class="text-center py-5">
                    <i class="fas fa-spinner fa-spin fa-3x mb-3" style="color: #4CAF50;"></i>
                    <h5>Loading video...</h5>
                </div>
                <div id="videoError" class="text-center py-5" style="display: none;">
                    <i class="fas fa-exclamation-circle fa-3x mb-3" style="color: #dc3545;"></i>
                    <h5>No video available</h5>
                    <p class="text-muted mb-0">This session doesn't have a video uploaded yet.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        // Toggle thumbnail fields based on selection
        $('input[name="thumbnail_type"]').change(function() {
            if ($(this).val() === 'image') {
                $('.thumbnail-url-group').show();
                $('.thumbnail-icon-group').hide();
            } else {
                $('.thumbnail-url-group').hide();
                $('.thumbnail-icon-group').show();
            }
        });
        
        // Preview video
        $('.preview-btn').click(function() {
            const videoUrl = $(this).data('video');
            const videoTitle = $(this).data('title');
            
            // Update modal title
            $('#videoPlayerModalLabel').text(videoTitle);
            
            if (videoUrl) {
                // Show video player, hide error
                $('#videoPlayer').show();
                $('#videoError').hide();
                $('#videoLoadingMessage').show();
                
                // Set video source
                $('#recordedVideo source').attr('src', '../' + videoUrl);
                
                // Load and play the video
                const video = document.getElementById('recordedVideo');
                video.load();
                video.oncanplaythrough = function() {
                    $('#videoLoadingMessage').hide();
                };
                video.onerror = function() {
                    $('#videoPlayer').hide();
                    $('#videoLoadingMessage').hide();
                    $('#videoError').show();
                };
            } else {
                // No video available
                $('#videoPlayer').hide();
                $('#videoLoadingMessage').hide();
                $('#videoError').show();
            }
            
            // Show modal
            $('#videoPlayerModal').modal('show');
        });
        
        // Reset video when modal is closed
        $('#videoPlayerModal').on('hidden.bs.modal', function () {
            const video = document.getElementById('recordedVideo');
            video.pause();
            $('#recordedVideo source').attr('src', '');
            video.load();
        });
    });
</script>

<?php 
mysqli_close($conn);
include '../include/footer.php'; 
?>