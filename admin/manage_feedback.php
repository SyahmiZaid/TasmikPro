<?php
$pageTitle = "Manage Feedback";
$breadcrumb = "Pages / <a href='../admin/manage_feedback.php' class='no-link-style'>Manage Feedback</a>";
include '../include/header.php';

// Initialize message variables
$success_message = '';
$error_message = '';

// Process admin responses
if (isset($_POST['submit_response'])) {
    $feedback_id = $_POST['feedback_id'];
    $response = $_POST['response'];
    $admin_id = $_SESSION['userid'];
    $new_status = $_POST['new_status']; 

    // Start a transaction for related operations
    $conn->begin_transaction();
    try {
        // Verify the admin user exists in the users table
        $check_admin = $conn->prepare("SELECT 1 FROM users WHERE userid = ?");
        $check_admin->bind_param("s", $admin_id);
        $check_admin->execute();
        $admin_exists = $check_admin->get_result()->num_rows > 0;
        $check_admin->close();
        
        if (!$admin_exists) {
            throw new Exception("Admin user ID not found. Please log out and log in again.");
        }

        // 1. Insert the response - USE CORRECT PARAMETER TYPES!
        $response_sql = "INSERT INTO feedback_responses (feedback_id, admin_id, response) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($response_sql);
        
        // feedback_id is INT, admin_id is VARCHAR, response is TEXT
        $stmt->bind_param("iss", $feedback_id, $admin_id, $response);
        
        if (!$stmt->execute()) {
            throw new Exception("Failed to insert response: " . $stmt->error);
        }
        $stmt->close();

        // 2. Update the feedback status
        $update_sql = "UPDATE feedback SET status = ? WHERE feedback_id = ?";
        $stmt_update = $conn->prepare($update_sql);
        $stmt_update->bind_param("si", $new_status, $feedback_id);
        
        if (!$stmt_update->execute()) {
            throw new Exception("Failed to update status: " . $stmt_update->error);
        }
        $stmt_update->close();

        // Commit all changes
        $conn->commit();
        $success_message = "Response submitted successfully and status updated to " . ucfirst(str_replace('_', ' ', $new_status));
    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();
        $error_message = "Error processing response: " . $e->getMessage();
    }
}

// Process status updates if submitted separately (for backward compatibility)
if (isset($_POST['update_status']) && !isset($_POST['submit_response'])) {
    $feedback_id = $_POST['feedback_id'];
    $new_status = $_POST['new_status'];
    $update_sql = "UPDATE feedback SET status = ? WHERE feedback_id = ?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("si", $new_status, $feedback_id);

    if ($stmt->execute()) {
        $success_message = "Feedback status updated successfully.";
    } else {
        $error_message = "Error updating status: " . $conn->error;
    }
    $stmt->close();
}

// Get feedback statistics
$stats = array();
$stats_query = "SELECT status, COUNT(*) as count FROM feedback GROUP BY status";
$stats_result = $conn->query($stats_query);
while ($row = $stats_result->fetch_assoc()) {
    $stats[$row['status']] = $row['count'];
}

$total_feedback = array_sum($stats);
$pending_count = isset($stats['pending']) ? $stats['pending'] : 0;
$in_review_count = isset($stats['in_review']) ? $stats['in_review'] : 0;
$resolved_count = isset($stats['resolved']) ? $stats['resolved'] : 0;

// Default filter settings
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$type_filter = isset($_GET['type']) ? $_GET['type'] : 'all';

// Build the query based on filters
$query = "
    SELECT f.*, u.firstname, u.lastname, u.role,
    (SELECT COUNT(*) FROM feedback_responses WHERE feedback_id = f.feedback_id) AS response_count
    FROM feedback f
    JOIN users u ON f.user_id = u.userid
    WHERE 1=1
";

if ($status_filter !== 'all') {
    $query .= " AND f.status = '$status_filter'";
}

if ($type_filter !== 'all') {
    $query .= " AND f.feedback_type = '$type_filter'";
}

$query .= " ORDER BY f.created_at DESC";
$result = $conn->query($query);
?>

<div class="container">
    <div class="page-inner">
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle mr-2"></i> <?= $success_message ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle mr-2"></i> <?= $error_message ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        <?php endif; ?>

        <div class="page-header">
            <h4 class="page-title">Manage Feedback</h4>
        </div>

        <!-- Feedback Summary Cards (with In Review added) -->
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
                    <div class="card-header">
                        <div class="d-flex align-items-center">
                            <h4 class="card-title mb-0">Feedback Management</h4>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="feedback-table" class="display table table-striped table-hover">
                                <thead style="background-color: #343a40; color: white;">
                                    <tr>
                                        <th style="width: 5%; background-color: #343a40; color: white;">ID</th>
                                        <th style="width: 8%; background-color: #343a40; color: white;">Date</th>
                                        <th style="width: 15%; background-color: #343a40; color: white;">User</th>
                                        <th style="width: 30%; background-color: #343a40; color: white;">Subject</th>
                                        <th style="width: 12%; background-color: #343a40; color: white;">Type</th>
                                        <th style="width: 10%; background-color: #343a40; color: white;">Responses</th>
                                        <th style="width: 10%; background-color: #343a40; color: white;">Status</th>
                                        <th style="width: 10%; background-color: #343a40; color: white;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($result && $result->num_rows > 0): ?>
                                        <?php while ($row = $result->fetch_assoc()): ?>
                                            <tr data-id="<?= $row['feedback_id'] ?>">
                                                <td><?= $row['feedback_id'] ?></td>
                                                <td data-sort="<?= strtotime($row['created_at']) ?>"><?= date('Y-m-d', strtotime($row['created_at'])) ?></td>
                                                <td>
                                                    <?php if (isset($row['is_anonymous']) && $row['is_anonymous']): ?>
                                                        <span class="text-muted">Anonymous (<?= $row['role'] ?>)</span>
                                                    <?php else: ?>
                                                        <?= $row['firstname'] . ' ' . $row['lastname'] ?> <span class="badge badge-secondary"><?= $row['role'] ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td title="<?= htmlspecialchars($row['subject']) ?>">
                                                    <span class="truncate-text"><?= htmlspecialchars($row['subject']) ?></span>
                                                </td>
                                                <td>
                                                    <span class="badge 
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
                                                <td class="text-center">
                                                    <span class="badge badge-<?= $row['response_count'] > 0 ? 'info' : 'light' ?> badge-pill">
                                                        <?= $row['response_count'] ?>
                                                    </span>
                                                </td>
                                                <td>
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
                                                            default:
                                                                echo 'badge-secondary';
                                                        }
                                                        ?>">
                                                        <?= ucfirst(str_replace('_', ' ', $row['status'])) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="form-button-action">
                                                        <button type="button" class="btn btn-link btn-info btn-lg" data-toggle="modal" data-target="#viewFeedbackModal<?= $row['feedback_id'] ?>" data-bs-toggle="tooltip" title="View">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>

                                            <!-- Modal For Response -->
                                            <div class="modal fade" id="viewFeedbackModal<?= $row['feedback_id'] ?>" tabindex="-1" role="dialog" aria-hidden="true">
                                                <div class="modal-dialog modal-lg" role="document">
                                                    <div class="modal-content border-0 shadow-lg">
                                                        <div class="modal-header bg-gradient-primary text-white py-3">
                                                            <h5 class="modal-title font-weight-bold">
                                                                <i class="fas fa-comment-alt mr-2"></i>Feedback #<?= $row['feedback_id'] ?>
                                                            </h5>
                                                            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                                                <span aria-hidden="true">&times;</span>
                                                            </button>
                                                        </div>
                                                        <div class="modal-body p-0">
                                                            <!-- User Info & Status Card -->
                                                            <div class="bg-light border-bottom p-3">
                                                                <div class="row align-items-center">
                                                                    <div class="col-md-7">
                                                                        <div class="d-flex align-items-center">
                                                                            <div class="avatar-circle mr-3">
                                                                                <span class="initials"><?= isset($row['is_anonymous']) && $row['is_anonymous'] ? 'A' : substr($row['firstname'], 0, 1) . substr($row['lastname'], 0, 1) ?></span>
                                                                            </div>
                                                                            <div>
                                                                                <h6 class="mb-1 font-weight-bold"><?= isset($row['is_anonymous']) && $row['is_anonymous'] ? 'Anonymous' : htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) ?></h6>
                                                                                <div><span class="badge badge-pill badge-secondary px-2"><?= ucfirst($row['role']) ?></span>
                                                                                    <small class="text-muted ml-2"><i class="far fa-clock mr-1"></i><?= date('M j, Y g:i A', strtotime($row['created_at'])) ?></small>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                    <div class="col-md-5 text-md-right mt-2 mt-md-0">
                                                                        <span class="badge py-2 px-3 badge-pill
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
                                                                                default:
                                                                                    echo 'badge-secondary';
                                                                            }
                                                                            ?>">
                                                                            <i class="fas <?php
                                                                                            switch ($row['status']) {
                                                                                                case 'pending':
                                                                                                    echo 'fa-clock';
                                                                                                    break;
                                                                                                case 'in_review':
                                                                                                    echo 'fa-spinner fa-spin';
                                                                                                    break;
                                                                                                case 'resolved':
                                                                                                    echo 'fa-check-circle';
                                                                                                    break;
                                                                                                default:
                                                                                                    echo 'fa-question-circle';
                                                                                            }
                                                                                            ?> mr-1"></i>
                                                                            <?= ucfirst(str_replace('_', ' ', $row['status'])) ?>
                                                                        </span>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            <!-- Feedback Content Card -->
                                                            <div class="p-4">
                                                                <h5 class="text-primary font-weight-bold"><?= htmlspecialchars($row['subject']) ?></h5>
                                                                <div class="py-3 px-4 bg-light rounded border-left border-primary border-4"><?= nl2br(htmlspecialchars($row['message'])) ?></div>
                                                            </div>

                                                            <!-- Admin Responses Section -->
                                                            <div class="px-4 pb-2">
                                                                <div class="d-flex justify-content-between align-items-center mb-3">
                                                                    <h6 class="font-weight-bold text-primary m-0"><i class="fas fa-reply-all mr-1"></i> Response History</h6>
                                                                    <span class="badge badge-primary badge-pill px-3 py-2"><?= $row['response_count'] ?> <?= $row['response_count'] == 1 ? 'response' : 'responses' ?></span>
                                                                </div>

                                                                <div class="responses-container">
                                                                    <?php
                                                                    $responses_query = "SELECT r.*, u.firstname, u.lastname
                                                                                      FROM feedback_responses r 
                                                                                      JOIN users u ON r.admin_id = u.userid
                                                                                      WHERE r.feedback_id = ? ORDER BY r.created_at DESC";
                                                                    $stmt = $conn->prepare($responses_query);
                                                                    $stmt->bind_param("i", $row['feedback_id']);
                                                                    $stmt->execute();
                                                                    $responses = $stmt->get_result();
                                                                    ?>

                                                                    <?php if ($responses && $responses->num_rows > 0): ?>
                                                                        <div class="timeline">
                                                                            <?php while ($response = $responses->fetch_assoc()): ?>
                                                                                <div class="timeline-item">
                                                                                    <div class="timeline-marker bg-primary"></div>
                                                                                    <div class="timeline-content card shadow-sm mb-3">
                                                                                        <div class="card-header bg-light py-2 px-3">
                                                                                            <div class="d-flex justify-content-between align-items-center">
                                                                                                <div>
                                                                                                    <span class="font-weight-bold"><?= htmlspecialchars($response['firstname'] . ' ' . $response['lastname']) ?></span>
                                                                                                    <span class="badge badge-primary badge-pill ml-2">Admin</span>
                                                                                                </div>
                                                                                                <small class="text-muted"><i class="far fa-calendar-alt mr-1"></i><?= date('M j, Y g:i A', strtotime($response['created_at'])) ?></small>
                                                                                            </div>
                                                                                        </div>
                                                                                        <div class="card-body py-3">
                                                                                            <p class="card-text mb-0"><?= nl2br(htmlspecialchars($response['response'])) ?></p>
                                                                                        </div>
                                                                                    </div>
                                                                                </div>
                                                                            <?php endwhile; ?>
                                                                        </div>
                                                                    <?php else: ?>
                                                                        <div class="text-center py-4 bg-light rounded">
                                                                            <i class="fas fa-comment-slash fa-4x text-muted mb-3" style="opacity: 0.5;"></i>
                                                                            <p class="text-muted mb-0">No responses yet. Be the first to respond!</p>
                                                                        </div>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </div>

                                                            <!-- Quick Response Form (with improved styling) -->
                                                            <div class="p-4 bg-light border-top">
                                                                <form method="POST" onsubmit="return validateResponseForm(this)" id="responseForm<?= $row['feedback_id'] ?>" class="response-form">
                                                                    <input type="hidden" name="feedback_id" value="<?= $row['feedback_id'] ?>">

                                                                    <label for="response<?= $row['feedback_id'] ?>" class="font-weight-bold text-primary">
                                                                        <i class="fas fa-reply mr-1"></i> Your Response
                                                                    </label>

                                                                    <!-- Template Buttons -->
                                                                    <div class="template-buttons mb-2">
                                                                        <button type="button" class="btn btn-sm btn-outline-primary template-btn" data-template="Thank you for your feedback. We're looking into this issue and will get back to you shortly.">
                                                                            <i class="fas fa-paper-plane mr-1"></i> Acknowledge
                                                                        </button>
                                                                        <button type="button" class="btn btn-sm btn-outline-info template-btn" data-template="We're currently investigating this issue and will provide updates as we make progress.">
                                                                            <i class="fas fa-search mr-1"></i> In Review
                                                                        </button>
                                                                        <button type="button" class="btn btn-sm btn-outline-success template-btn" data-template="We've resolved the issue you reported. Thank you for bringing this to our attention.">
                                                                            <i class="fas fa-check-circle mr-1"></i> Resolved
                                                                        </button>
                                                                    </div>

                                                                    <div class="form-group">
                                                                        <textarea name="response" id="response<?= $row['feedback_id'] ?>" class="form-control" rows="4" placeholder="Type your response here..." required></textarea>
                                                                    </div>

                                                                    <div class="row">
                                                                        <div class="col-md-6">
                                                                            <div class="form-group">
                                                                                <label for="new_status<?= $row['feedback_id'] ?>" class="font-weight-bold text-primary">
                                                                                    <i class="fas fa-tag mr-1"></i> Update Status
                                                                                </label>
                                                                                <select name="new_status" id="new_status<?= $row['feedback_id'] ?>" class="form-control custom-select">
                                                                                    <option value="pending" <?= $row['status'] === 'pending' ? 'selected' : '' ?>>🟠 Pending</option>
                                                                                    <option value="in_review" <?= $row['status'] === 'in_review' ? 'selected' : '' ?>>🔵 In Review</option>
                                                                                    <option value="resolved" <?= $row['status'] === 'resolved' ? 'selected' : '' ?>>🟢 Resolved</option>
                                                                                </select>
                                                                            </div>
                                                                        </div>
                                                                        <div class="col-md-6 text-right mt-md-4">
                                                                            <button type="button" class="btn btn-light border" data-dismiss="modal">
                                                                                <i class="fas fa-times mr-1"></i> Cancel
                                                                            </button>
                                                                            <button type="submit" name="submit_response" class="btn btn-primary">
                                                                                <i class="fas fa-paper-plane mr-1"></i> Send Response
                                                                            </button>
                                                                        </div>
                                                                    </div>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <!-- END IMPROVED MODAL DESIGN -->
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center">No feedback entries found</td>
                                        </tr>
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

<!-- DataTables CSS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap4.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.bootstrap4.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.2.9/css/responsive.bootstrap4.min.css">

<!-- SweetAlert2 CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

<!-- Custom CSS for Feedback Management -->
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

    /* DataTables custom styling */
    .dataTables_wrapper .dataTables_filter input {
        border-radius: 50px;
        padding-right: 30px;
        padding-left: 15px;
        margin-left: 5px;
        border: 1px solid #d1d3e2;
        font-size: 0.875rem;
        height: calc(1.5em + 0.75rem + 2px);
        width: 250px;
    }

    .dt-buttons {
        display: flex;
        gap: 5px;
        align-items: center;
    }

    .dataTables_length select {
        border-radius: 4px;
        border: 1px solid #d1d3e2;
        height: 35px;
    }

    .dataTables_paginate .paginate_button {
        border-radius: 50px !important;
        margin: 0 3px;
        border: none !important;
        background-color: transparent !important;
    }

    .dataTables_paginate .paginate_button:hover {
        background-color: #f1f3f9 !important;
        border: none !important;
    }

    .dataTables_paginate .paginate_button.current {
        background: linear-gradient(135deg, #4e73df 0%, #224abe 100%) !important;
        color: white !important;
        border: none !important;
        box-shadow: 0 2px 5px rgba(78, 115, 223, 0.2);
    }

    .dataTables_paginate .paginate_button.current:hover {
        color: white !important;
    }

    /* Enhanced Modal Styling */
    .modal-content {
        border-radius: 0.5rem;
        overflow: hidden;
    }

    .bg-gradient-primary {
        background: linear-gradient(135deg, #4e73df 0%, #224abe 100%);
    }

    /* Timeline for responses */
    .timeline {
        position: relative;
        padding-left: 30px;
    }

    .timeline:before {
        content: '';
        position: absolute;
        left: 5px;
        top: 0;
        height: 100%;
        width: 2px;
        background-color: #e3e6f0;
    }

    .timeline-item {
        position: relative;
        margin-bottom: 15px;
    }

    .timeline-marker {
        position: absolute;
        left: -30px;
        top: 15px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        border: 2px solid #fff;
    }

    /* Avatar styles */
    .avatar-circle {
        width: 45px;
        height: 45px;
        background-color: #4e73df;
        text-align: center;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }

    .initials {
        font-size: 18px;
        line-height: 1;
        color: white;
        font-weight: bold;
    }

    /* Template buttons */
    .template-buttons {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 10px;
    }

    .template-btn {
        border-radius: 20px;
        font-size: 0.8rem;
        transition: all 0.2s;
    }

    .template-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 3px 5px rgba(0, 0, 0, 0.1);
    }

    /* Form styling */
    .response-form textarea {
        border-radius: 8px;
        resize: none;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05) inset;
        transition: all 0.3s;
    }

    .response-form textarea:focus {
        box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
        border-color: #bac8f3;
    }

    .custom-select {
        border-radius: 8px;
        height: 45px;
        background-color: #fff;
        border: 1px solid #d1d3e2;
    }

    /* Border utility */
    .border-4 {
        border-width: 4px !important;
    }

    /* Text truncation for long text */
    .truncate-text {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        max-width: 250px;
        display: block;
    }

    /* Form button action styling like student table */
    .form-button-action {
        display: flex;
        gap: 8px;
        justify-content: center;
    }

    .btn-link {
        margin: 0 2px;
        padding: 5px;
        font-size: 1rem;
    }

    .btn-link.btn-info {
        color: #36b9cc;
    }

    .btn-link.btn-primary {
        color: #4e73df;
    }

    .btn-link.btn-danger {
        color: #e74a3b;
    }

    .btn-link:hover {
        transform: scale(1.2);
        transition: transform 0.2s;
    }

    /* Improved row hover */
    .table-hover tbody tr:hover {
        background-color: rgba(78, 115, 223, 0.05);
        transition: background-color 0.2s ease;
    }

    /* Mobile responsive fixes */
    @media (max-width: 767.98px) {
        .dt-buttons {
            margin-bottom: 10px;
            justify-content: center;
        }

        .truncate-text {
            max-width: 150px;
        }

        .template-buttons {
            justify-content: center;
        }

        .timeline {
            padding-left: 20px;
        }

        .timeline-marker {
            left: -20px;
        }
    }
</style>

<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap4.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.bootstrap4.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.colVis.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.2.9/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.2.9/js/responsive.bootstrap4.min.js"></script>

<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>

<!-- Initialize DataTable and Form Handling -->
<script>
    $(document).ready(function() {
        // Initialize DataTable with simpler options like student table
        $('#feedback-table').DataTable({
            "paging": true,
            "searching": true,
            "ordering": true,
            "info": true,
            "lengthMenu": [
                [10, 25, 50, -1],
                [10, 25, 50, "All"]
            ],
            "order": [
                [0, "desc"]
            ],
            "columnDefs": [{
                "orderable": false,
                "targets": [7]
            }],
            dom: 'Blfrtip',
            buttons: [
                'copy', 'csv', 'excel', 'pdf', 'print'
            ]
        });

        // Status change button handler
        $('.status-change-btn').click(function() {
            const feedbackId = $(this).data('feedback-id');
            Swal.fire({
                title: 'Update Status',
                html: `
                    <select id="status-select" class="form-control">
                        <option value="pending">Pending</option>
                        <option value="in_review">In Review</option>
                        <option value="resolved">Resolved</option>
                    </select>
                `,
                showCancelButton: true,
                confirmButtonText: 'Update',
                confirmButtonColor: '#4e73df',
                preConfirm: () => {
                    return {
                        status: document.getElementById('status-select').value
                    };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Update status via AJAX
                    $.post('update_feedback_status.php', {
                        feedback_id: feedbackId,
                        new_status: result.value.status
                    }, function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Status Updated',
                            text: 'The feedback status has been updated.',
                            confirmButtonColor: '#4e73df'
                        }).then(() => {
                            location.reload();
                        });
                    }).fail(function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Failed to update status. Please try again.',
                            confirmButtonColor: '#e74a3b'
                        });
                    });
                }
            });
        });

        // Template buttons handling
        $('.template-btn').on('click', function() {
            const template = $(this).data('template');
            const modalId = $(this).closest('.modal').attr('id');
            const feedbackId = modalId.replace('viewFeedbackModal', '');
            $(`#response${feedbackId}`).val(template);
        });

        // Response validation
        window.validateResponseForm = function(form) {
            const response = form.response.value.trim();
            const newStatus = form.new_status.value;

            if (response.length < 10) {
                Swal.fire({
                    icon: 'error',
                    title: 'Response Too Short',
                    text: 'Please provide a more detailed response (minimum 10 characters).',
                    confirmButtonColor: '#4e73df'
                });
                return false;
            }

            // Status change confirmation
            if (form.getAttribute('data-submitted') !== 'true') {
                let statusText;
                switch (newStatus) {
                    case 'pending':
                        statusText = 'Pending';
                        break;
                    case 'in_review':
                        statusText = 'In Review';
                        break;
                    case 'resolved':
                        statusText = 'Resolved';
                        break;
                    default:
                        statusText = newStatus;
                }

                Swal.fire({
                    icon: 'info',
                    title: 'Confirm Response',
                    html: `You are about to respond and update status to <strong>${statusText}</strong>.<br>Do you want to continue?`,
                    showCancelButton: true,
                    confirmButtonColor: '#4e73df',
                    confirmButtonText: 'Yes, Submit',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.setAttribute('data-submitted', 'true');
                        form.submit();
                    }
                });
                return false;
            }

            return true;
        };

        // Initialize tooltips
        $('[data-bs-toggle="tooltip"]').tooltip();

        // Success/error messages
        <?php if (!empty($success_message)): ?>
            Swal.fire({
                icon: 'success',
                title: 'Success',
                text: '<?= $success_message ?>',
                confirmButtonColor: '#4e73df'
            });
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: '<?= $error_message ?>',
                confirmButtonColor: '#e74a3b'
            });
        <?php endif; ?>
    });
</script>

<?php include '../include/footer.php'; ?>