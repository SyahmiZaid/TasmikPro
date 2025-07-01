<?php
$pageTitle = "Schedule Live Conference";
$breadcrumb = "Pages / Schedule Live Conference";
include '../include/header.php';

// Database connection
require_once '../database/db_connection.php';

// Check if the teacher is logged in
if (!isset($_SESSION['userid'])) {
    // Redirect to login page if not logged in
    header("Location: ../index.php");
    exit();
}

// Fetch the teacherid and halaqahid based on the userid stored in the session
$userid = $_SESSION['userid'];
$teacherID = null;
$halaqahID = null;

$query = "SELECT teacherid, halaqahid FROM teacher WHERE userid = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $userid);
$stmt->execute();
$stmt->bind_result($teacherID, $halaqahID);
$stmt->fetch();
$stmt->close();

if (!$teacherID) {
    die("Error: Your account is not registered as a teacher. Please contact the administrator.");
}

// Handle form submission for scheduling a new conference
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get student ID from the form
    $studentid = $_POST['studentid'];

    // Get scheduled date and time
    $scheduledDate = $_POST['date'];
    $scheduledTime = $_POST['time'];
    $scheduled_at = $scheduledDate . ' ' . $scheduledTime . ':00';

    // Generate the meeting room name
    $meetingRoom = "tasmik_room_" . $teacherID;
    
    // Fix: Define $tasmikid and generate meeting_id and meeting_link
    $tasmikid = $_POST['tasmikid'];  // Get from form data
    $meeting_id = "MEET_" . uniqid();  // Generate unique ID
    $meeting_link = "https://zoom.us/j/" . rand(10000000000, 99999999999);  // Example link generation

    // Insert into database
    $query = "INSERT INTO zoom_meetings (tasmikid, studentid, teacherid, meeting_id, meeting_link, scheduled_at) 
          VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssssss", $tasmikid, $studentid, $teacherID, $meeting_id, $meeting_link, $scheduled_at);

    if ($stmt->execute()) {
        $success = "Live conference scheduled successfully!";
    } else {
        $error = "Error: " . $stmt->error;
    }
    $stmt->close();
}

// Fetch all students for the dropdown - ONLY FROM TEACHER'S HALAQAH
$studentQuery = "SELECT s.studentid, CONCAT(u.firstname, ' ', u.lastname) AS fullname 
                 FROM student s 
                 LEFT JOIN users u ON s.userid = u.userid 
                 WHERE s.halaqahid = ?
                 ORDER BY fullname";
$stmt = $conn->prepare($studentQuery);
$stmt->bind_param("s", $halaqahID);
$stmt->execute();
$studentResult = $stmt->get_result();
$stmt->close();

// Fetch tasmik records where live_conference is 'yes' - ONLY FROM TEACHER'S HALAQAH
$tasmikQuery = "SELECT t.*, CONCAT(u.firstname, ' ', u.lastname) AS student_name 
                FROM tasmik t
                LEFT JOIN student s ON t.studentid = s.studentid
                LEFT JOIN users u ON s.userid = u.userid
                WHERE t.live_conference = 'yes' 
                  AND t.tasmikid NOT IN (SELECT tasmikid FROM zoom_meetings)
                  AND s.halaqahid = ?
                ORDER BY t.tasmik_date DESC";
$stmt = $conn->prepare($tasmikQuery);
$stmt->bind_param("s", $halaqahID);
$stmt->execute();
$tasmikResult = $stmt->get_result();
$stmt->close();
?>

<!-- Font Awesome for icons if missing -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- Add responsive DataTables CSS -->
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/responsive/2.4.1/css/responsive.bootstrap5.min.css">
<script src="https://cdn.datatables.net/responsive/2.4.1/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.4.1/js/responsive.bootstrap5.min.js"></script>

<div class="container">
    <div class="page-inner">
        <div class="page-header">
            <h4 class="page-title"><?php echo $pageTitle; ?></h4>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Tabs for Tasmik Records and Scheduled Conferences -->
        <div class="row mt-4">
            <div class="col-md-12">
                <div class="card-header">
                    <ul class="nav nav-pills nav-secondary" id="conferenceTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="tasmik-tab" data-bs-toggle="pill" href="#tasmik" role="tab" 
                               aria-controls="tasmik" aria-selected="true">Tasmik Records</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="scheduled-tab" data-bs-toggle="pill" href="#scheduled" role="tab" 
                               aria-controls="scheduled" aria-selected="false">Scheduled Conferences</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="evaluated-tab" data-bs-toggle="pill" href="#evaluated" role="tab" 
                               aria-controls="evaluated" aria-selected="false">Past Evaluations</a>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content mt-3" id="conferenceTabsContent">
                        <!-- Tasmik Records Tab -->
                        <div class="tab-pane fade show active" id="tasmik" role="tabpanel" aria-labelledby="tasmik-tab">
                            <div class="card" style="background-color: transparent; border: none;">
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table id="tasmik-table" class="table table-striped table-hover" width="100%">
                                            <thead>
                                                <tr>
                                                    <th>Tasmik ID</th>
                                                    <th>Student</th>
                                                    <th>Date</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if ($tasmikResult->num_rows > 0): ?>
                                                    <?php while ($row = $tasmikResult->fetch_assoc()): ?>
                                                        <tr>
                                                            <td><?php echo $row['tasmikid']; ?></td>
                                                            <td><?php echo $row['student_name']; ?> (<?php echo $row['studentid']; ?>)</td>
                                                            <td><?php echo date('M d, Y', strtotime($row['tasmik_date'])); ?></td>
                                                            <td>
                                                                <button class="btn btn-primary btn-sm schedule-meeting"
                                                                    title="Schedule a live conference"
                                                                    data-tasmikid="<?php echo $row['tasmikid']; ?>"
                                                                    data-studentid="<?php echo $row['studentid']; ?>"
                                                                    data-studentname="<?php echo $row['student_name']; ?>"
                                                                    data-tasmikdate="<?php echo date('M d, Y', strtotime($row['tasmik_date'])); ?>">
                                                                    <i class="fas fa-calendar-plus me-1"></i> Schedule Meeting
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    <?php endwhile; ?>
                                                <?php else: ?>
                                                    <tr>
                                                        <td colspan="4" class="text-center">No records available for live conference.</td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Scheduled Conferences Tab -->
                        <div class="tab-pane fade" id="scheduled" role="tabpanel" aria-labelledby="scheduled-tab">
                            <div class="card" style="background-color: transparent; border: none;">
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table id="scheduled-table" class="table table-striped table-hover" width="100%">
                                            <thead>
                                                <tr>
                                                    <th>Meeting ID</th>
                                                    <th>Student</th>
                                                    <th>Scheduled At</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                // Fetch scheduled conferences - ONLY FROM TEACHER'S HALAQAH
                                                $scheduledQuery = "SELECT z.id, z.tasmikid, z.meeting_id, z.scheduled_at, 
                                                                      z.meeting_link, z.meeting_status, z.studentid,
                                                                      CONCAT(u.firstname, ' ', u.lastname) AS student_name 
                                                                FROM zoom_meetings z
                                                                LEFT JOIN student s ON z.studentid = s.studentid
                                                                LEFT JOIN users u ON s.userid = u.userid
                                                                WHERE z.teacherid = ? AND s.halaqahid = ?
                                                                AND (z.meeting_status IS NULL OR z.meeting_status != 'graded')
                                                                ORDER BY z.scheduled_at DESC";
                                                $stmt = $conn->prepare($scheduledQuery);
                                                $stmt->bind_param("ss", $teacherID, $halaqahID);
                                                $stmt->execute();
                                                $scheduledResult = $stmt->get_result();

                                                if ($scheduledResult->num_rows > 0): ?>
                                                    <?php while ($row = $scheduledResult->fetch_assoc()): 
                                                        // Determine if the meeting is in the future
                                                        $isUpcoming = strtotime($row['scheduled_at']) > time();
                                                        $rowClass = $isUpcoming ? 'upcoming-meeting' : '';
                                                        $statusClass = 'meeting-' . ($row['meeting_status'] ?? 'scheduled');
                                                    ?>
                                                        <tr class="<?php echo $rowClass; ?>">
                                                            <td><?php echo $row['meeting_id']; ?></td>
                                                            <td><?php echo $row['student_name']; ?></td>
                                                            <td><?php echo date('M d, Y H:i', strtotime($row['scheduled_at'])); ?></td>
                                                            <td>
                                                                <span class="<?php echo $statusClass; ?>">
                                                                    <?php echo ucfirst($row['meeting_status'] ?? 'scheduled'); ?>
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <a href="<?php echo $row['meeting_link']; ?>" class="btn btn-success btn-sm start-meeting" 
                                                                   title="Start the scheduled meeting"
                                                                   target="_blank">
                                                                    <i class="fas fa-video me-1"></i> Start Meeting
                                                                </a>
                                                                
                                                                <?php if ($row['meeting_status'] !== 'graded'): ?>
                                                                <button class="btn btn-primary btn-sm grade-tasmik ms-1" 
                                                                        title="Grade this tasmik session"
                                                                        data-meeting-id="<?php echo $row['id']; ?>"
                                                                        data-tasmik-id="<?php echo $row['tasmikid']; ?>"
                                                                        data-student-id="<?php echo $row['studentid']; ?>"
                                                                        data-student-name="<?php echo $row['student_name']; ?>">
                                                                    <i class="fas fa-check-circle me-1"></i> Grade Tasmik
                                                                </button>
                                                                <?php endif; ?>
                                                            </td>
                                                        </tr>
                                                    <?php endwhile; ?>
                                                <?php else: ?>
                                                    <tr>
                                                        <td colspan="5" class="text-center">No scheduled conferences available.</td>
                                                    </tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Past Evaluations Tab -->
                        <div class="tab-pane fade" id="evaluated" role="tabpanel" aria-labelledby="evaluated-tab">
                            <div class="card" style="background-color: transparent; border: none;">
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table id="evaluated-table" class="table table-striped table-hover" width="100%">
                                            <thead>
                                                <tr>
                                                    <th>Tasmik ID</th>
                                                    <th>Student</th>
                                                    <th>Date Evaluated</th>
                                                    <th>Status</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                // Fetch evaluated tasmiks - ONLY FROM TEACHER'S HALAQAH
                                                $evaluatedQuery = "SELECT t.tasmikid, t.status, t.feedback, 
                                                                  z.scheduled_at, z.meeting_status, z.id as meeting_id,
                                                                  CONCAT(u.firstname, ' ', u.lastname) AS student_name 
                                                                  FROM tasmik t
                                                                  JOIN zoom_meetings z ON t.tasmikid = z.tasmikid
                                                                  LEFT JOIN student s ON t.studentid = s.studentid
                                                                  LEFT JOIN users u ON s.userid = u.userid
                                                                  WHERE z.teacherid = ? 
                                                                  AND t.status IN ('accepted', 'repeated')
                                                                  AND s.halaqahid = ?
                                                                  ORDER BY z.scheduled_at DESC";
                                                          
                                                $stmt = $conn->prepare($evaluatedQuery);
                                                $stmt->bind_param("ss", $teacherID, $halaqahID);
                                                $stmt->execute();
                                                $evaluatedResult = $stmt->get_result();
                                                
                                                if ($evaluatedResult->num_rows > 0): ?>
                                                    <?php while ($row = $evaluatedResult->fetch_assoc()): ?>
                                                        <tr>
                                                            <td><?php echo $row['tasmikid']; ?></td>
                                                            <td><?php echo $row['student_name']; ?></td>
                                                            <td><?php echo date('M d, Y H:i', strtotime($row['scheduled_at'])); ?></td>
                                                            <td>
                                                                <?php if ($row['status'] == 'accepted'): ?>
                                                                    <span class="badge bg-success">Accepted</span>
                                                                <?php else: ?>
                                                                    <span class="badge bg-warning">Repeated</span>
                                                                <?php endif; ?>
                                                            </td>
                                                            <td>
                                                                <button class="btn btn-info btn-sm view-evaluation"
                                                                        title="View evaluation details"
                                                                        data-tasmik-id="<?php echo $row['tasmikid']; ?>" 
                                                                        data-student="<?php echo $row['student_name']; ?>"
                                                                        data-status="<?php echo $row['status']; ?>"
                                                                        data-feedback="<?php echo htmlspecialchars($row['feedback']); ?>">
                                                                    <i class="fas fa-eye me-1"></i> View
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    <?php endwhile; ?>
                                                <?php else: ?>
                                                    <tr>
                                                        <td colspan="5" class="text-center">No evaluated tasmik sessions available.</td>
                                                    </tr>
                                                <?php endif; ?>
                                                <?php $stmt->close(); ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Custom Styles -->
        <style>
            .nav-pills .nav-link {
                border-radius: 0.25rem;
                color: #007bff;
                background-color: #f8f9fa;
                border: 1px solid #dee2e6;
                margin-right: 5px;
            }

            .nav-pills .nav-link.active {
                color: #fff;
                background-color: #007bff;
                border-color: #007bff;
            }

            .card {
                background-color: transparent !important;
                border: none !important;
            }

            .tab-content .table {
                margin-bottom: 0;
            }
            
            /* Status badges */
            .badge {
                padding: 0.5em 0.75em;
            }

            .badge.bg-success {
                background-color: #28a745 !important;
            }

            .badge.bg-warning {
                background-color: #ffc107 !important;
                color: #212529 !important;
            }
            
            /* Meeting status indicators */
            .meeting-scheduled { color: #6c757d; }
            .meeting-completed { color: #17a2b8; }
            .meeting-graded { color: #28a745; }
            .meeting-cancelled { color: #dc3545; }
            
            /* Highlight upcoming meetings */
            tr.upcoming-meeting {
                background-color: rgba(25, 135, 84, 0.1) !important;
            }
            
            /* DataTables custom styling */
            .dataTables_wrapper .dataTables_length, 
            .dataTables_wrapper .dataTables_filter, 
            .dataTables_wrapper .dataTables_info, 
            .dataTables_wrapper .dataTables_processing, 
            .dataTables_wrapper .dataTables_paginate {
                margin-bottom: 10px;
            }

            .dataTables_wrapper .dataTables_filter input {
                margin-left: 0.5em;
                padding: 0.25rem;
                border: 1px solid #dee2e6;
                border-radius: 0.25rem;
            }

            .dataTables_wrapper .dataTables_length select {
                padding: 0.25rem 0.5rem;
                border: 1px solid #dee2e6;
                border-radius: 0.25rem;
            }

            /* Fix tooltip artifacts */
            .tooltip {
                pointer-events: none;
            }
        </style>
    </div>
</div>

<script>
    $(document).ready(function() {
        // Initialize DataTables
        try {
            $('#tasmik-table').DataTable({
                responsive: true,
                language: {
                    search: "Search records:",
                    lengthMenu: "Show _MENU_ records per page",
                    info: "Showing _START_ to _END_ of _TOTAL_ records",
                    paginate: {
                        first: "First",
                        last: "Last", 
                        next: "Next",
                        previous: "Previous"
                    }
                }
            });
            
            $('#scheduled-table').DataTable({
                responsive: true,
                language: {
                    search: "Search meetings:",
                    lengthMenu: "Show _MENU_ meetings per page",
                    info: "Showing _START_ to _END_ of _TOTAL_ meetings",
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Previous"
                    }
                }
            });
            
            $('#evaluated-table').DataTable({
                responsive: true,
                language: {
                    search: "Search evaluations:",
                    lengthMenu: "Show _MENU_ evaluations per page",
                    info: "Showing _START_ to _END_ of _TOTAL_ evaluations",
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Previous"
                    }
                }
            });
        } catch(e) {
            console.error("DataTables initialization error:", e);
        }
        
        // Initialize tooltips properly based on available Bootstrap version
        setTimeout(function() {
            try {
                // For Bootstrap 4 tooltip initialization
                if ($.fn.tooltip) {
                    $('[title]').tooltip();
                    console.log("Bootstrap 4 tooltips initialized");
                }
                // For Bootstrap 5 tooltip initialization
                else if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
                    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
                    tooltipTriggerList.forEach(function(tooltipTriggerEl) {
                        new bootstrap.Tooltip(tooltipTriggerEl);
                    });
                    console.log("Bootstrap 5 tooltips initialized");
                } else {
                    console.warn("No tooltip library detected");
                }
            } catch(e) {
                console.error("Tooltip initialization error:", e);
            }
        }, 500);
        
        // Schedule meeting functionality
        $('.schedule-meeting').click(function() {
            var tasmikid = $(this).data('tasmikid');
            var studentid = $(this).data('studentid');
            var studentname = $(this).data('studentname');
            var tasmikdate = $(this).data('tasmikdate');

            Swal.fire({
                title: 'Schedule Meeting',
                html: `
                <div class="form-group">
                    <label><strong>Tasmik ID:</strong> ${tasmikid}</label><br>
                    <label><strong>Student Name:</strong> ${studentname}</label><br>
                    <label><strong>Tasmik Date:</strong> ${tasmikdate}</label><br><br>
                    <label for="swal-date">Date</label>
                    <input type="date" id="swal-date" class="form-control" required min="${new Date().toISOString().split('T')[0]}">
                </div>
                <div class="form-group">
                    <label for="swal-time">Time</label>
                    <input type="time" id="swal-time" class="form-control" required>
                </div>
            `,
                showCancelButton: true,
                confirmButtonText: 'Schedule',
                cancelButtonText: 'Cancel',
                preConfirm: () => {
                    const date = document.getElementById('swal-date').value;
                    const time = document.getElementById('swal-time').value;

                    if (!date || !time) {
                        Swal.showValidationMessage('Please fill out both date and time.');
                        return false;
                    }

                    return {
                        date,
                        time
                    };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    const {
                        date,
                        time
                    } = result.value;

                    // Show loading indicator
                    Swal.fire({
                        title: 'Scheduling...',
                        text: 'Please wait',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Make AJAX request to schedule the meeting
                    $.ajax({
                        url: 'schedule_meeting.php',
                        method: 'POST',
                        data: {
                            tasmikid: tasmikid,
                            studentid: studentid,
                            date: date,
                            time: time
                        },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                Swal.fire(
                                    'Scheduled!',
                                    response.message,
                                    'success'
                                ).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire(
                                    'Error!',
                                    response.message || 'An error occurred while scheduling the meeting.',
                                    'error'
                                );
                            }
                        },
                        error: function(xhr, status, error) {
                            console.error('AJAX Error:', status, error);

                            let errorMessage = 'An error occurred while scheduling the meeting.';
                            try {
                                const errorResponse = JSON.parse(xhr.responseText);
                                if (errorResponse && errorResponse.message) {
                                    errorMessage = errorResponse.message;
                                }
                            } catch (e) {
                                console.error('Failed to parse error response:', xhr.responseText);
                            }

                            Swal.fire(
                                'Error!',
                                errorMessage,
                                'error'
                            );
                        }
                    });
                }
            });
        });
        
        // Grade tasmik functionality
        $('.grade-tasmik').click(function() {
            const meetingId = $(this).data('meeting-id');
            const tasmikId = $(this).data('tasmik-id');
            const studentName = $(this).data('student-name');
            
            Swal.fire({
                title: 'Grade Tasmik Session',
                html: `
                    <div class="text-start">
                        <p><strong>Student:</strong> ${studentName}</p>
                        <p><strong>Tasmik ID:</strong> ${tasmikId}</p>
                        
                        <div class="form-group mb-3">
                            <label for="tasmik-status" class="form-label">Status:</label>
                            <select id="tasmik-status" class="form-select">
                                <option value="accepted">Accepted (Pass)</option>
                                <option value="repeated">Repeated (Need to repeat)</option>
                            </select>
                        </div>
                        
                        <div class="form-group mb-3">
                            <label for="tasmik-feedback" class="form-label">Feedback:</label>
                            <textarea id="tasmik-feedback" class="form-control" rows="5" 
                                placeholder="Provide detailed feedback about the recitation..."></textarea>
                        </div>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'Submit Evaluation',
                cancelButtonText: 'Cancel',
                customClass: {
                    confirmButton: 'btn btn-success',
                    cancelButton: 'btn btn-secondary'
                },
                preConfirm: () => {
                    const status = document.getElementById('tasmik-status').value;
                    const feedback = document.getElementById('tasmik-feedback').value;
                    
                    if (!feedback.trim()) {
                        Swal.showValidationMessage('Please provide feedback');
                        return false;
                    }
                    
                    return { status, feedback };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading indicator
                    Swal.fire({
                        title: 'Saving evaluation...',
                        text: 'Please wait',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    // Submit evaluation via AJAX
                    $.ajax({
                        url: 'grade_tasmik_live.php',
                        method: 'POST',
                        data: {
                            meeting_id: meetingId,
                            tasmik_id: tasmikId,
                            status: result.value.status,
                            feedback: result.value.feedback
                        },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                Swal.fire({
                                    title: 'Success!',
                                    text: 'Tasmik evaluation saved successfully',
                                    icon: 'success',
                                    confirmButtonText: 'OK'
                                }).then(() => {
                                    location.reload();
                                });
                            } else {
                                Swal.fire({
                                    title: 'Error',
                                    text: response.message || 'An error occurred while saving the evaluation',
                                    icon: 'error',
                                    confirmButtonText: 'OK'
                                });
                            }
                        },
                        error: function() {
                            Swal.fire({
                                title: 'Error',
                                text: 'Failed to connect to the server',
                                icon: 'error',
                                confirmButtonText: 'OK'
                            });
                        }
                    });
                }
            });
        });

        // View evaluation functionality 
        $('.view-evaluation').click(function() {
            const tasmikId = $(this).data('tasmik-id');
            const student = $(this).data('student');
            const status = $(this).data('status');
            const feedback = $(this).data('feedback');
            
            Swal.fire({
                title: 'Tasmik Evaluation',
                html: `
                    <div class="text-start">
                        <p><strong>Student:</strong> ${student}</p>
                        <p><strong>Tasmik ID:</strong> ${tasmikId}</p>
                        <p>
                            <strong>Status:</strong> 
                            ${status === 'accepted' 
                                ? '<span class="badge bg-success">Accepted</span>' 
                                : '<span class="badge bg-warning">Repeated</span>'}
                        </p>
                        <hr>
                        <h6>Feedback:</h6>
                        <div class="border p-3 bg-light">
                            ${feedback.replace(/\n/g, '<br>')}
                        </div>
                    </div>
                `,
                confirmButtonText: 'Close',
                width: '600px'
            });
        });
        
        // Fix for table redrawing when changing tabs
        $('a[data-bs-toggle="pill"]').on('shown.bs.tab', function (e) {
            $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
        });
    });
</script>

<?php include '../include/footer.php'; ?>