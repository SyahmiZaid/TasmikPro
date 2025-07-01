<?php
$pageTitle = "My Feedback";
$breadcrumb = "Pages / <a href='../parent/my_feedback.php' class='no-link-style'>My Feedback</a>";
include '../include/header.php';

// Check if user is logged in
if (!isset($_SESSION['userid'])) {
    header("Location: ../login.php");
    exit();
}

$userid = $_SESSION['userid'];

// Handle new feedback submission
$success_message = '';
$error_message = '';

if (isset($_POST['submit_feedback'])) {
    $subject = $_POST['subject'];
    $message = $_POST['message'];
    $feedback_type = $_POST['feedback_type'];

    $sql = "INSERT INTO feedback (user_id, subject, message, feedback_type) 
            VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $userid, $subject, $message, $feedback_type);

    if ($stmt->execute()) {
        $success_message = "Your feedback has been submitted successfully.";
    } else {
        $error_message = "Error submitting feedback: " . $conn->error;
    }
    $stmt->close();
}

// Get statistics for current user's feedback
$stats = array();
$stats_query = "SELECT status, COUNT(*) as count FROM feedback WHERE user_id = ? GROUP BY status";
$stmt = $conn->prepare($stats_query);
$stmt->bind_param("s", $userid);
$stmt->execute();
$stats_result = $stmt->get_result();

while ($row = $stats_result->fetch_assoc()) {
    $stats[$row['status']] = $row['count'];
}
$stmt->close();

$total_feedback = array_sum($stats);
$pending_count = isset($stats['pending']) ? $stats['pending'] : 0;
$in_review_count = isset($stats['in_review']) ? $stats['in_review'] : 0;
$resolved_count = isset($stats['resolved']) ? $stats['resolved'] : 0;
$rejected_count = isset($stats['rejected']) ? $stats['rejected'] : 0;

// Default filter settings
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$type_filter = isset($_GET['type']) ? $_GET['type'] : 'all';

// Build the query based on filters
$query = "
    SELECT f.*, 
    (SELECT COUNT(*) FROM feedback_responses WHERE feedback_id = f.feedback_id) AS response_count
    FROM feedback f
    WHERE f.user_id = ?
";

if ($status_filter !== 'all') {
    $query .= " AND f.status = ?";
}

if ($type_filter !== 'all') {
    $query .= " AND f.feedback_type = ?";
}

$query .= " ORDER BY f.created_at DESC";

$stmt = $conn->prepare($query);

if ($status_filter !== 'all' && $type_filter !== 'all') {
    $stmt->bind_param("sss", $userid, $status_filter, $type_filter);
} else if ($status_filter !== 'all') {
    $stmt->bind_param("ss", $userid, $status_filter);
} else if ($type_filter !== 'all') {
    $stmt->bind_param("ss", $userid, $type_filter);
} else {
    $stmt->bind_param("s", $userid);
}

$stmt->execute();
$result = $stmt->get_result();
?>

<div class="container">
    <div class="page-inner">
        <!-- Page Header -->
        <div class="page-header d-flex align-items-center mb-3">
            <h4 class="page-title">My Feedback</h4>
        </div>

        <!-- Feedback Summary Cards -->
        <div class="row">
            <div class="col-sm-6 col-md-3 mb-3">
                <div class="card card-stats card-round shadow-sm">
                    <div class="card-body px-3 py-3">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-primary bubble-shadow-small">
                                    <i class="fas fa-comments"></i>
                                </div>
                            </div>
                            <div class="col col-stats ml-2">
                                <div class="numbers">
                                    <p class="card-category mb-1 small">Total Feedback</p>
                                    <h4 class="card-title mb-0"><?= $total_feedback ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3 mb-3">
                <div class="card card-stats card-round shadow-sm">
                    <div class="card-body px-3 py-3">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-warning bubble-shadow-small">
                                    <i class="fas fa-clock"></i>
                                </div>
                            </div>
                            <div class="col col-stats ml-2">
                                <div class="numbers">
                                    <p class="card-category mb-1 small">Pending</p>
                                    <h4 class="card-title mb-0"><?= $pending_count ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3 mb-3">
                <div class="card card-stats card-round shadow-sm">
                    <div class="card-body px-3 py-3">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-info bubble-shadow-small">
                                    <i class="fas fa-spinner"></i>
                                </div>
                            </div>
                            <div class="col col-stats ml-2">
                                <div class="numbers">
                                    <p class="card-category mb-1 small">In Review</p>
                                    <h4 class="card-title mb-0"><?= $in_review_count ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-md-3 mb-3">
                <div class="card card-stats card-round shadow-sm">
                    <div class="card-body px-3 py-3">
                        <div class="row align-items-center">
                            <div class="col-icon">
                                <div class="icon-big text-center icon-success bubble-shadow-small">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                            </div>
                            <div class="col col-stats ml-2">
                                <div class="numbers">
                                    <p class="card-category mb-1 small">Resolved</p>
                                    <h4 class="card-title mb-0"><?= $resolved_count ?></h4>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="card shadow">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h4 class="card-title m-0">Feedback History</h4>
                        <div class="dt-buttons">
                            <button type="button" class="btn btn-gradient" data-toggle="modal" data-target="#newFeedbackModal">
                                <i class="fa fa-plus mr-2"></i> New Feedback
                            </button>
                        </div>
                        <!-- Compact filter controls -->
                        <!-- <div class="d-flex align-items-center">
                            <div class="mr-2">
                                <label class="mb-0 mr-2 small"><i class="fas fa-filter text-muted"></i> Status:</label>
                                <select class="form-control form-control-sm d-inline-block" style="width: auto;" id="status-filter" name="status">
                                    <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>All</option>
                                    <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="in_review" <?= $status_filter === 'in_review' ? 'selected' : '' ?>>In Review</option>
                                    <option value="resolved" <?= $status_filter === 'resolved' ? 'selected' : '' ?>>Resolved</option>
                                    <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-0 mr-2 small">Type:</label>
                                <select class="form-control form-control-sm d-inline-block" style="width: auto;" id="type-filter" name="type">
                                    <option value="all" <?= $type_filter === 'all' ? 'selected' : '' ?>>All</option>
                                    <option value="general" <?= $type_filter === 'general' ? 'selected' : '' ?>>General</option>
                                    <option value="feature_request" <?= $type_filter === 'feature_request' ? 'selected' : '' ?>>Feature Request</option>
                                    <option value="bug_report" <?= $type_filter === 'bug_report' ? 'selected' : '' ?>>Bug Report</option>
                                    <option value="curriculum" <?= $type_filter === 'curriculum' ? 'selected' : '' ?>>Curriculum</option>
                                    <option value="teacher" <?= $type_filter === 'teacher' ? 'selected' : '' ?>>Teacher</option>
                                </select>
                            </div>
                        </div> -->
                    </div>
                    <div class="card-body">
                        <!-- DataTable controls wrapper -->
                        <div class="d-flex justify-content-between mb-3">
                            <div class="dt-entries-wrapper">
                                <!-- Will be populated by DataTables -->
                            </div>
                            <!-- <div class="dt-buttons">
                                <button type="button" class="btn btn-gradient" data-toggle="modal" data-target="#newFeedbackModal">
                                    <i class="fa fa-plus mr-2"></i> New Feedback
                                </button>
                            </div> -->
                        </div>

                        <div class="table-responsive">
                            <table id="feedback-table" class="display table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th class="id-column">ID</th>
                                        <th class="date-column">Date</th>
                                        <th class="subject-column">Subject</th>
                                        <th class="type-column">Type</th>
                                        <th class="responses-column">Responses</th>
                                        <th class="status-column">Status</th>
                                        <th class="actions-column text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($result && $result->num_rows > 0): ?>
                                        <?php while ($row = $result->fetch_assoc()): ?>
                                            <?php
                                            // Get responses for this feedback
                                            $responses_query = "SELECT fr.*, u.firstname, u.lastname 
                                                              FROM feedback_responses fr 
                                                              JOIN users u ON fr.admin_id = u.userid 
                                                              WHERE fr.feedback_id = ? 
                                                              ORDER BY fr.created_at ASC";
                                            $responses_stmt = $conn->prepare($responses_query);
                                            $responses_stmt->bind_param("i", $row['feedback_id']);
                                            $responses_stmt->execute();
                                            $responses_result = $responses_stmt->get_result();
                                            $responses = $responses_result->fetch_all(MYSQLI_ASSOC);
                                            $responses_stmt->close();
                                            ?>
                                            <tr class="feedback-row" data-feedback-id="<?= $row['feedback_id'] ?>">
                                                <td class="id-column"><?= $row['feedback_id'] ?></td>
                                                <td class="date-column" data-sort="<?= strtotime($row['created_at']) ?>"><?= date('Y-m-d', strtotime($row['created_at'])) ?></td>
                                                <td class="subject-column" title="<?= htmlspecialchars($row['subject']) ?>">
                                                    <span class="truncate-text"><?= htmlspecialchars($row['subject']) ?></span>
                                                </td>
                                                <td class="type-column">
                                                    <span class="badge badge-sm
                                                        <?php
                                                        switch ($row['feedback_type']) {
                                                            case 'general':
                                                                echo 'badge-primary';
                                                                break;
                                                            case 'feature_request':
                                                                echo 'badge-info';
                                                                break;
                                                            case 'bug_report':
                                                                echo 'badge-danger';
                                                                break;
                                                            case 'curriculum':
                                                                echo 'badge-warning';
                                                                break;
                                                            case 'teacher':
                                                                echo 'badge-secondary';
                                                                break;
                                                        }
                                                        ?>">
                                                        <?= ucfirst(str_replace('_', ' ', $row['feedback_type'])) ?>
                                                    </span>
                                                </td>
                                                <td class="responses-column text-center">
                                                    <span class="badge badge-<?= $row['response_count'] > 0 ? 'info' : 'light' ?>">
                                                        <?= $row['response_count'] ?>
                                                    </span>
                                                </td>
                                                <td class="status-column text-center">
                                                    <span class="badge 
                                                        <?php
                                                        switch ($row['status']) {
                                                            case 'pending':
                                                                echo 'badge-warning';
                                                                break;
                                                            case 'in_review':
                                                                echo 'badge-info';
                                                                break;
                                                            case 'resolved':
                                                                echo 'badge-success';
                                                                break;
                                                            case 'rejected':
                                                                echo 'badge-danger';
                                                                break;
                                                        }
                                                        ?>">
                                                        <?= ucfirst(str_replace('_', ' ', $row['status'])) ?>
                                                    </span>
                                                </td>
                                                <td class="actions-column text-center">
                                                    <div class="btn-group">
                                                        <button type="button" class="btn btn-xs btn-primary" data-toggle="modal" data-target="#viewFeedbackModal<?= $row['feedback_id'] ?>">
                                                            <i class="fas fa-eye"></i>View
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>

                                            <!-- View Modal -->
                                            <div class="modal fade" id="viewFeedbackModal<?= $row['feedback_id'] ?>" tabindex="-1" role="dialog" aria-hidden="true">
                                                <div class="modal-dialog modal-xl" role="document">
                                                    <div class="modal-content">
                                                        <div class="modal-header bg-info text-white">
                                                            <h5 class="modal-title">
                                                                <i class="fas fa-eye mr-2"></i>Feedback Details - #<?= $row['feedback_id'] ?>
                                                            </h5>
                                                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                                                <span aria-hidden="true">&times;</span>
                                                            </button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="row">
                                                                <!-- Feedback Details Column -->
                                                                <div class="col-md-12 mb-4">
                                                                    <div class="card border-left-info shadow h-100">
                                                                        <div class="card-header bg-light">
                                                                            <h6 class="m-0 font-weight-bold text-info">
                                                                                <i class="fas fa-info-circle mr-2"></i>Feedback Information
                                                                            </h6>
                                                                        </div>
                                                                        <div class="card-body">
                                                                            <div class="row">
                                                                                <div class="col-md-6">
                                                                                    <div class="mb-3">
                                                                                        <label class="font-weight-bold text-muted small">Subject:</label>
                                                                                        <p class="mb-1"><?= htmlspecialchars($row['subject']) ?></p>
                                                                                    </div>
                                                                                    <div class="mb-3">
                                                                                        <label class="font-weight-bold text-muted small">Type:</label>
                                                                                        <br>
                                                                                        <span class="badge badge-lg
                                                                                            <?php
                                                                                            switch ($row['feedback_type']) {
                                                                                                case 'general':
                                                                                                    echo 'badge-primary';
                                                                                                    break;
                                                                                                case 'feature_request':
                                                                                                    echo 'badge-info';
                                                                                                    break;
                                                                                                case 'bug_report':
                                                                                                    echo 'badge-danger';
                                                                                                    break;
                                                                                                case 'curriculum':
                                                                                                    echo 'badge-warning';
                                                                                                    break;
                                                                                                case 'teacher':
                                                                                                    echo 'badge-secondary';
                                                                                                    break;
                                                                                            }
                                                                                            ?>">
                                                                                            <?= ucfirst(str_replace('_', ' ', $row['feedback_type'])) ?>
                                                                                        </span>
                                                                                    </div>
                                                                                </div>
                                                                                <div class="col-md-6">
                                                                                    <div class="mb-3">
                                                                                        <label class="font-weight-bold text-muted small">Status:</label>
                                                                                        <br>
                                                                                        <span class="badge badge-lg
                                                                                            <?php
                                                                                            switch ($row['status']) {
                                                                                                case 'pending':
                                                                                                    echo 'badge-warning';
                                                                                                    break;
                                                                                                case 'in_review':
                                                                                                    echo 'badge-info';
                                                                                                    break;
                                                                                                case 'resolved':
                                                                                                    echo 'badge-success';
                                                                                                    break;
                                                                                                case 'rejected':
                                                                                                    echo 'badge-danger';
                                                                                                    break;
                                                                                            }
                                                                                            ?>">
                                                                                            <i class="fas fa-
                                                                                                <?php
                                                                                                switch ($row['status']) {
                                                                                                    case 'pending':
                                                                                                        echo 'clock';
                                                                                                        break;
                                                                                                    case 'in_review':
                                                                                                        echo 'spinner fa-spin';
                                                                                                        break;
                                                                                                    case 'resolved':
                                                                                                        echo 'check';
                                                                                                        break;
                                                                                                    case 'rejected':
                                                                                                        echo 'times';
                                                                                                        break;
                                                                                                }
                                                                                                ?> mr-1"></i>
                                                                                            <?= ucfirst(str_replace('_', ' ', $row['status'])) ?>
                                                                                        </span>
                                                                                    </div>
                                                                                    <div class="mb-3">
                                                                                        <label class="font-weight-bold text-muted small">Submitted:</label>
                                                                                        <p class="mb-1">
                                                                                            <i class="fas fa-calendar-alt text-muted mr-1"></i>
                                                                                            <?= date('F j, Y', strtotime($row['created_at'])) ?>
                                                                                        </p>
                                                                                        <p class="text-muted small mb-0">
                                                                                            <i class="fas fa-clock text-muted mr-1"></i>
                                                                                            <?= date('g:i A', strtotime($row['created_at'])) ?>
                                                                                        </p>
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                            <div class="row">
                                                                                <div class="col-12">
                                                                                    <div class="mb-3">
                                                                                        <label class="font-weight-bold text-muted small">Message:</label>
                                                                                        <div class="p-3 bg-light rounded">
                                                                                            <p class="mb-0"><?= nl2br(htmlspecialchars($row['message'])) ?></p>
                                                                                        </div>
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                            <?php if ($row['rating']): ?>
                                                                                <div class="row">
                                                                                    <div class="col-12">
                                                                                        <div class="mb-3">
                                                                                            <label class="font-weight-bold text-muted small">Rating:</label>
                                                                                            <div>
                                                                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                                                                    <i class="fas fa-star <?= $i <= $row['rating'] ? 'text-warning' : 'text-muted' ?>"></i>
                                                                                                <?php endfor; ?>
                                                                                                <span class="ml-2 text-muted">(<?= $row['rating'] ?>/5)</span>
                                                                                            </div>
                                                                                        </div>
                                                                                    </div>
                                                                                </div>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            <!-- Responses Section -->
                                                            <div class="row">
                                                                <div class="col-md-12">
                                                                    <div class="card border-left-success shadow h-100">
                                                                        <div class="card-header bg-light d-flex justify-content-between align-items-center">
                                                                            <h6 class="m-0 font-weight-bold text-success">
                                                                                <i class="fas fa-reply mr-2"></i>Admin Responses
                                                                                <span class="badge badge-success badge-sm ml-2"><?= count($responses) ?></span>
                                                                            </h6>
                                                                        </div>
                                                                        <div class="card-body">
                                                                            <?php if (empty($responses)): ?>
                                                                                <div class="text-center py-4">
                                                                                    <i class="fas fa-comment-slash fa-3x text-muted mb-3"></i>
                                                                                    <p class="text-muted mb-0">No responses yet</p>
                                                                                    <?php if ($row['status'] == 'pending'): ?>
                                                                                        <small class="text-muted">Your feedback is pending review</small>
                                                                                    <?php elseif ($row['status'] == 'in_review'): ?>
                                                                                        <small class="text-muted">Your feedback is currently being reviewed</small>
                                                                                    <?php endif; ?>
                                                                                </div>
                                                                            <?php else: ?>
                                                                                <div class="timeline">
                                                                                    <?php foreach ($responses as $index => $response): ?>
                                                                                        <div class="timeline-item <?= $index == count($responses) - 1 ? 'timeline-item-last' : '' ?>">
                                                                                            <div class="timeline-marker bg-success"></div>
                                                                                            <div class="timeline-content">
                                                                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                                                                    <h6 class="mb-0 font-weight-bold">
                                                                                                        <i class="fas fa-user-shield text-success mr-1"></i>
                                                                                                        <?= htmlspecialchars($response['firstname'] . ' ' . $response['lastname']) ?>
                                                                                                        <small class="text-muted font-weight-normal">(Admin)</small>
                                                                                                    </h6>
                                                                                                    <small class="text-muted">
                                                                                                        <i class="fas fa-clock mr-1"></i>
                                                                                                        <?= date('M j, Y g:i A', strtotime($response['created_at'])) ?>
                                                                                                    </small>
                                                                                                </div>
                                                                                                <div class="bg-light p-3 rounded">
                                                                                                    <p class="mb-0"><?= nl2br(htmlspecialchars($response['response'])) ?></p>
                                                                                                </div>
                                                                                            </div>
                                                                                        </div>
                                                                                    <?php endforeach; ?>
                                                                                </div>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer bg-light">
                                                            <button type="button" class="btn btn-secondary" data-dismiss="modal">
                                                                <i class="fas fa-times mr-2"></i>Close
                                                            </button>
                                                            <?php if ($row['status'] == 'resolved' && count($responses) > 0): ?>
                                                                <button type="button" class="btn btn-success" disabled>
                                                                    <i class="fas fa-check mr-2"></i>Resolved
                                                                </button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endwhile; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Submit New Feedback Modal -->
<div class="modal fade" id="newFeedbackModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="fas fa-comment-alt mr-2"></i>Submit New Feedback</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" id="feedbackForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="subject">Subject <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="subject" name="subject" required>
                    </div>

                    <div class="form-group">
                        <label for="feedback_type">Feedback Type <span class="text-danger">*</span></label>
                        <select class="form-control custom-select" id="feedback_type" name="feedback_type" required>
                            <option value="" selected disabled>-- Select Type --</option>
                            <option value="general">General</option>
                            <option value="feature_request">Feature Request</option>
                            <option value="bug_report">Bug Report</option>
                            <option value="curriculum">Curriculum</option>
                            <option value="teacher">Teacher</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="message">Message <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="message" name="message" rows="5" required></textarea>
                        <small class="form-text text-muted">Please provide as much detail as possible.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">
                        <i class="fas fa-times mr-2"></i>Cancel
                    </button>
                    <button type="submit" name="submit_feedback" class="btn btn-gradient">
                        <i class="fas fa-paper-plane mr-2"></i>Submit Feedback
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- CSS for Additional Styles -->
<style>
    /* Card styles */
    .card {
        border-radius: 10px;
        border: none;
        box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
    }

    .card:hover {
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
    }

    .card-header {
        border-top-left-radius: 10px !important;
        border-top-right-radius: 10px !important;
        padding: 0.75rem 1.25rem;
    }

    /* Table Styles */
    #feedback-table {
        font-size: 14px;
        width: 100% !important;
        table-layout: fixed;
    }

    /* Enhanced table styling */
    #feedback-table thead th {
        background-color: #343a40 !important;
        color: white !important;
        font-weight: 600;
        border-color: #454d55;
        position: relative;
        padding-right: 25px;
        padding-left: 10px;
    }

    #feedback-table tbody tr {
        cursor: pointer;
        transition: all 0.2s;
    }

    #feedback-table tbody tr:hover {
        background-color: rgba(78, 115, 223, 0.05) !important;
        transform: translateY(-1px);
    }

    /* Column widths */
    #feedback-table th.id-column,
    #feedback-table td.id-column {
        width: 6%;
    }

    #feedback-table th.date-column,
    #feedback-table td.date-column {
        width: 10%;
    }

    #feedback-table th.subject-column,
    #feedback-table td.subject-column {
        width: 35%;
    }

    #feedback-table th.type-column,
    #feedback-table td.type-column {
        width: 12%;
    }

    #feedback-table th.responses-column,
    #feedback-table td.responses-column {
        width: 20%;
    }

    #feedback-table th.status-column,
    #feedback-table td.status-column {
        width: 12%;
        text-align: center;
    }

    #feedback-table th.actions-column,
    #feedback-table td.actions-column {
        width: 12%;
        text-align: center;
    }

    /* Text truncation for long text */
    .truncate-text {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 100%;
        display: block;
    }

    /* Better action buttons */
    .btn-xs {
        padding: 0.2rem 0.5rem;
        font-size: 0.75rem;
        line-height: 1.5;
        border-radius: 0.2rem;
    }

    /* Button styles */
    .btn {
        border-radius: 50px;
        transition: all 0.2s ease;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }

    .btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }

    /* Add more space between icon and text in buttons */
    .btn i {
        margin-right: 8px;
    }

    /* Modal icon spacing - add space between icons and text in modals */
    .modal-title i,
    .modal-body i,
    .modal-body h6 i,
    .modal-body label i,
    .modal-body p i,
    .timeline-content h6 i,
    .card-category i {
        margin-right: 10px;
    }

    /* Badge styles */
    .badge {
        font-weight: 500;
        padding: 5px 10px;
        border-radius: 50px;
    }

    .badge-lg {
        padding: 8px 16px;
        font-size: 0.875rem;
    }

    /* Empty state */
    .empty-state {
        padding: 30px 0;
        text-align: center;
        color: #6c757d;
    }

    /* Timeline styles */
    .timeline {
        position: relative;
        padding-left: 30px;
    }

    .timeline-item {
        position: relative;
        padding-bottom: 25px;
    }

    .timeline-item:not(.timeline-item-last):before {
        content: '';
        position: absolute;
        left: -22px;
        top: 20px;
        height: calc(100% - 10px);
        width: 2px;
        background-color: #e9ecef;
    }

    .timeline-marker {
        position: absolute;
        left: -26px;
        top: 5px;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        border: 2px solid white;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .timeline-content {
        background: white;
        padding: 15px;
        border-radius: 8px;
        border: 1px solid #e9ecef;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    /* Border left cards */
    .border-left-info {
        border-left: 4px solid #17a2b8 !important;
    }

    .border-left-success {
        border-left: 4px solid #28a745 !important;
    }

    /* Custom switch */
    .custom-switch .custom-control-label::before {
        height: 1.25rem;
        width: 2.5rem;
        border-radius: 1rem;
    }

    .custom-switch .custom-control-label::after {
        width: 1rem;
        height: 1rem;
        border-radius: 50%;
    }

    /* DataTables custom styling */
    .dataTables_wrapper .dataTables_filter {
        position: relative;
        /* Ensure parent has positioning context */
        margin-bottom: 1rem;
    }

    .dataTables_wrapper .dataTables_filter input {
        border-radius: 50px;
        padding-right: 30px;
        padding-left: 15px;
        margin-left: 5px;
        border: 1px solid #d1d3e2;
        font-size: 0.875rem;
    }

    .dataTables_wrapper .dataTables_filter label {
        display: flex;
        align-items: center;
    }

    .dataTables_wrapper .dataTables_filter i {
        position: absolute;
        right: 15px;
        top: 50%;
        /* Center vertically */
        transform: translateY(-50%);
        /* Precise vertical centering */
        color: #858796;
        z-index: 1;
        pointer-events: none;
        /* So clicks pass through to the input */
    }

    /* Pagination styling */
    .dataTables_wrapper .dataTables_paginate {
        margin-top: 1rem;
    }

    .dataTables_paginate .paginate_button {
        border-radius: 50px !important;
        margin: 0 3px;
        padding: 5px 10px;
        border: none !important;
        background-color: transparent !important;
    }

    .dataTables_paginate .paginate_button:hover {
        background-color: #eaecf4 !important;
        border: none !important;
    }

    .dataTables_paginate .paginate_button.current {
        background: var(--primary-color, #4e73df) !important;
        color: white !important;
        border: none !important;
        border-radius: 50px !important;
        box-shadow: 0 2px 5px rgba(78, 115, 223, 0.2);
    }

    .dataTables_paginate .paginate_button.current:hover {
        color: white !important;
    }

    /* Length menu styling */
    .dataTables_wrapper .dataTables_length select {
        border-radius: 4px;
        border: 1px solid #d1d3e2;
        padding: 2px 5px;
        height: 30px;
    }

    /* Table header sorting icons */
    table.dataTable thead th.sorting::after,
    table.dataTable thead th.sorting_asc::after,
    table.dataTable thead th.sorting_desc::after {
        position: absolute;
        right: 8px;
        top: 50%;
        transform: translateY(-50%);
        color: rgba(255, 255, 255, 0.7);
    }

    /* Info section styling */
    .dataTables_wrapper .dataTables_info {
        color: #858796;
        font-size: 0.875rem;
        padding-top: 0.5rem;
    }

    /* Add these new styles for the entries and search controls */
    .dt-entries-wrapper {
        display: flex;
        align-items: center;
    }

    .dt-entries-wrapper select {
        margin: 0 5px;
        width: auto;
        display: inline-block;
    }

    /* Additional styling for top and bottom controls */
    .dt-entries,
    .dt-search,
    .dt-info,
    .dt-pagination {
        margin-top: 0.5rem;
        margin-bottom: 0.5rem;
    }

    .dt-pagination {
        margin-left: auto;
    }

    /* Don't forget to set modern button styles */
    .btn-gradient {
        background: linear-gradient(135deg, #007bff, #0056b3);
        border: none;
        color: white;
        font-weight: 500;
        letter-spacing: 0.5px;
        padding: 10px 20px;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
    }

    .btn-gradient:hover,
    .btn-gradient:focus {
        background: linear-gradient(135deg, #0056b3, #004494);
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(0, 123, 255, 0.4);
        color: white;
    }

    .btn-gradient:active {
        transform: translateY(0);
        box-shadow: 0 2px 8px rgba(0, 123, 255, 0.3);
    }

    /* Cancel button */
    .btn-outline-secondary {
        border-width: 2px;
        font-weight: 500;
        letter-spacing: 0.5px;
    }

    .btn-outline-secondary:hover {
        background-color: #f8f9fa;
        color: #5a6268;
    }

    /* Modal improvements */
    .modal-xl {
        max-width: 1200px;
    }

    @media (max-width: 1200px) {
        .modal-xl {
            max-width: 95%;
        }
    }

    /* Add these to your existing <style> section */

    /* Mobile Responsiveness */
    @media (max-width: 767px) {

        /* Stats cards - stack in 2x2 grid */
        /* .col-sm-6.col-md-3.mb-3 {
            width: 50%;
            float: left;
        } */

        /* Smaller card padding on mobile */
        /* .card-body.px-3.py-3 {
        padding: 0.5rem !important;
    } */

        /* Table adjustments */
        #feedback-table th.responses-column,
        #feedback-table td.responses-column {
            display: none;
        }

        /* Larger touch targets */
        .btn-xs {
            padding: 0.375rem 0.75rem;
            font-size: 0.875rem;
        }

        /* Mobile card header fix */
        /* .mobile-header {
            flex-direction: column;
            align-items: flex-start !important;
        }

        .mobile-header .dt-buttons {
            margin-top: 0.5rem;
            width: 100%;
        }

        .mobile-header .btn-block {
            display: block;
            width: 100%;
        } */

        /* Modal adjustments */
        .modal-dialog.modal-xl {
            margin: 0.5rem;
            max-width: calc(100% - 1rem);
        }

        .modal-header,
        .modal-footer {
            padding: 0.75rem;
        }

        /* DataTables controls on mobile */
        .dataTables_filter,
        .dataTables_length {
            width: 100%;
            text-align: center;
            margin-bottom: 0.5rem;
        }

        .dataTables_length label,
        .dataTables_filter label {
            display: flex;
            justify-content: center;
            align-items: center;
        }
    }
</style>

<!-- Include SweetAlert2 -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>

<!-- Initialize DataTable and Form Handling - THIS IS THE FIX -->
<script>
    // Wait until document is fully loaded
    document.addEventListener('DOMContentLoaded', function() {
        // Check if required libraries are available
        if (typeof jQuery === 'undefined') {
            console.error('jQuery is not loaded!');
            return;
        }

        if (typeof jQuery.fn.DataTable === 'undefined') {
            console.error('DataTables is not loaded!');
            return;
        }

        // Initialize DataTable with responsive settings
        function initializeDataTable() {
            console.log('Initializing DataTable...');

            // Force destroy any existing instance to be safe
            if ($.fn.DataTable.isDataTable('#feedback-table')) {
                $('#feedback-table').DataTable().destroy();
            }

            // Check if mobile or desktop
            var isMobile = window.matchMedia("only screen and (max-width: 760px)").matches;

            // Configure options based on device
            var options = {
                "paging": true,
                "searching": true,
                "ordering": true,
                "responsive": true,
                "pageLength": isMobile ? 5 : 10,
                "lengthMenu": isMobile ? [5, 10, 25] : [10, 25, 50, 100]
            };

            // Apply mobile-specific settings
            if (isMobile) {
                options.dom = '<"top"if>rt<"bottom"lp>';
                options.language = {
                    "search": "",
                    "searchPlaceholder": "Search...",
                    "lengthMenu": "Show _MENU_"
                };

                // Also apply mobile-specific styling
                $('.card-header').addClass('mobile-header');
                $('.dt-buttons .btn').addClass('btn-block');
            } else {
                options.dom = '<"top d-flex justify-content-between"<"dt-entries"l><"dt-search"f>>rt<"bottom d-flex justify-content-between"<"dt-info"i><"dt-pagination"p>>';
            }

            // Initialize the table
            var table = $('#feedback-table').DataTable(options);

            // Add the search icon
            $('.dataTables_filter').addClass('position-relative');
            $('.dataTables_filter input').css('padding-right', '30px');

            // Only append icon if it doesn't already exist
            if ($('.dataTables_filter i.fas.fa-search').length === 0) {
                $('.dataTables_filter').append('<i class="fas fa-search"></i>');
            }

            // Add placeholder
            $('.dataTables_filter input').attr('placeholder', 'Search...');

            // If mobile, adjust search field width
            if (isMobile) {
                $('.dataTables_filter input').css({
                    'width': '100%',
                    'max-width': '100%'
                });
            }

            console.log('DataTable initialized successfully');
            return table;
        }

        // Initialize the table
        var dataTable = initializeDataTable();

        // Set up row click handler
        $('#feedback-table tbody').on('click', 'tr', function(e) {
            if (!$(e.target).is('button, i') && $(e.target).parents('button').length === 0) {
                var id = $(this).find('td:first').text();
                $('#viewFeedbackModal' + id).modal('show');
            }
        });

        // Apply filters
        $('#status-filter, #type-filter').on('change', function() {
            var status = $('#status-filter').val();
            var type = $('#type-filter').val();

            Swal.fire({
                title: 'Applying filters...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            window.location.href = '?status=' + status + '&type=' + type;
        });

        // Handle window resize
        let resizeTimer;
        $(window).on('resize', function() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function() {
                // Reinitialize only if width breakpoint changes
                const wasMobile = $('.dataTables_filter input').css('width') === '100%';
                const isMobile = window.matchMedia("only screen and (max-width: 760px)").matches;

                if ((wasMobile && !isMobile) || (!wasMobile && isMobile)) {
                    dataTable = initializeDataTable();
                }
            }, 250);
        });

        // Show success/error messages
        <?php if (!empty($success_message)): ?>
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: '<?= $success_message ?>',
                confirmButtonColor: '#3085d6'
            });
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: '<?= $error_message ?>',
                confirmButtonColor: '#d33'
            });
        <?php endif; ?>
    });
</script>

<?php include '../include/footer.php'; ?>