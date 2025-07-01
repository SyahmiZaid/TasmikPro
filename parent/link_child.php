<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', 'tasmikpro_errors.log');

// For AJAX requests, ensure clean JSON responses
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    ob_start(); // Start output buffering to prevent unintended output
}

$pageTitle = "Child Enrollment";
$breadcrumb = "Pages / <a href='../parent/link_child.php' class='no-link-style'>Link Child</a>";
include '../include/header.php';

// Check if user is logged in and is a parent
if (!isset($_SESSION['userid']) || $_SESSION['role'] !== 'parent') {
    echo '<div class="alert alert-danger">Access denied. This page is for parents only.</div>';
    include '../include/footer.php';
    exit();
}

// Get parent ID
$userid = $_SESSION['userid'];
$parentid = '';

$stmt = $conn->prepare("SELECT parentid FROM parent WHERE userid = ?");
$stmt->bind_param("s", $userid);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $parent_data = $result->fetch_assoc();
    $parentid = $parent_data['parentid'];
}
$stmt->close();

if (empty($parentid)) {
    echo '<div class="alert alert-danger">Parent profile not found. Please contact administrator.</div>';
    include '../include/footer.php';
    exit();
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    // Clean any output buffer
    if (ob_get_length()) ob_clean();

    header('Content-Type: application/json');

    // Verify session is still active
    if (!isset($_SESSION['userid']) || $_SESSION['role'] !== 'parent') {
        echo json_encode(['success' => false, 'message' => 'Session expired. Please refresh the page.']);
        exit();
    }

    if ($_POST['action'] === 'search_children') {
        $search_term = trim($_POST['search_term']);
        $search_results = [];
        $message = '';

        if (!empty($search_term)) {
            try {
                // Direct approach - get the student with complete info in one query
                $stmt = $conn->prepare("SELECT s.studentid, s.ic, s.form, s.class, s.gender, s.parentid,
                                      u.firstname, u.lastname
                                      FROM student s
                                      JOIN users u ON s.userid = u.userid
                                      WHERE s.ic = ? OR s.studentid = ?");
                $stmt->bind_param("ss", $search_term, $search_term);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    $student = $result->fetch_assoc();
                    error_log("Student found: " . $student['studentid'] . ", ParentID: " . var_export($student['parentid'], true));

                    // Check parentid value explicitly 
                    if ($student['parentid'] === NULL || trim($student['parentid']) === '') {
                        // Remove parentid before adding to results
                        unset($student['parentid']);
                        $search_results[] = $student;
                        error_log("Student added to search results - available to link");
                    } else if ($student['parentid'] == $parentid) {
                        // Note: Using == for loose comparison
                        $message = 'This student is already linked to your account.';
                        error_log("Student already linked to this parent");
                    } else {
                        $message = 'This student is already linked to another parent.';
                        error_log("Student linked to parent: " . $student['parentid']);
                    }
                } else {
                    $message = 'No student found with that IC or Student ID.';
                    error_log("No student found with IC/ID: " . $search_term);
                }
                $stmt->close();
            } catch (Exception $e) {
                error_log("Search error: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
                exit();
            }
        } else {
            $message = 'Please enter a search term.';
        }

        echo json_encode([
            'success' => true,
            'results' => $search_results,
            'message' => $message
        ]);
        exit();
    }

    if ($_POST['action'] === 'debug_student') {
        $search_term = trim($_POST['search_term']);

        if (!empty($search_term)) {
            try {
                // Get simplified data for debugging to avoid serialization issues
                $stmt = $conn->prepare("SELECT s.studentid, s.ic, s.form, s.class, s.gender, s.parentid,
                                      u.firstname, u.lastname 
                                      FROM student s 
                                      JOIN users u ON s.userid = u.userid 
                                      WHERE s.ic = ? OR s.studentid = ?");
                $stmt->bind_param("ss", $search_term, $search_term);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows > 0) {
                    $row = $result->fetch_assoc();
                    // Create safe data for JSON
                    $debug_data = [
                        'studentid' => $row['studentid'],
                        'ic' => $row['ic'],
                        'firstname' => $row['firstname'],
                        'lastname' => $row['lastname'],
                        'parentid' => $row['parentid'],
                        'parentid_type' => gettype($row['parentid']),
                        'parentid_is_null' => is_null($row['parentid']) ? 'true' : 'false',
                        'parentid_empty' => empty($row['parentid']) ? 'true' : 'false',
                        'parentid_length' => is_string($row['parentid']) ? strlen($row['parentid']) : 'N/A'
                    ];

                    echo json_encode(['success' => true, 'student_data' => $debug_data]);
                    error_log("Debug - Student found: " . $debug_data['studentid']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'No student found']);
                    error_log("Debug - No student found with: " . $search_term);
                }
                $stmt->close();
            } catch (Exception $e) {
                error_log("Debug error: " . $e->getMessage());
                echo json_encode(['success' => false, 'message' => 'Debug error: ' . $e->getMessage()]);
            }
            exit();
        } else {
            echo json_encode(['success' => false, 'message' => 'Please enter a search term']);
            exit();
        }
    }

    if ($_POST['action'] === 'link_child') {
        $studentid = $_POST['studentid'];

        try {
            // Update student record to link with parent
            $stmt = $conn->prepare("UPDATE student SET parentid = ? WHERE studentid = ? AND (parentid IS NULL OR parentid = '')");
            $stmt->bind_param("ss", $parentid, $studentid);

            if ($stmt->execute() && $stmt->affected_rows > 0) {
                echo json_encode(['success' => true, 'message' => 'Child linked successfully!']);
                error_log("Child linked successfully: $studentid to parent $parentid");
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to link child. Child may already be linked to another parent.']);
                error_log("Failed to link child $studentid - affected rows: " . $stmt->affected_rows);
            }
            $stmt->close();
        } catch (Exception $e) {
            error_log("Link error: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Error linking child: ' . $e->getMessage()]);
        }
        exit();
    }

    if ($_POST['action'] === 'unlink_child') {
        $studentid = $_POST['studentid'];

        try {
            // Remove parent link from student
            $stmt = $conn->prepare("UPDATE student SET parentid = NULL WHERE studentid = ? AND parentid = ?");
            $stmt->bind_param("ss", $studentid, $parentid);

            if ($stmt->execute() && $stmt->affected_rows > 0) {
                echo json_encode(['success' => true, 'message' => 'Child unlinked successfully!']);
                error_log("Child unlinked successfully: $studentid from parent $parentid");
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to unlink child.']);
                error_log("Failed to unlink child $studentid - affected rows: " . $stmt->affected_rows);
            }
            $stmt->close();
        } catch (Exception $e) {
            error_log("Unlink error: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Error unlinking child: ' . $e->getMessage()]);
        }
        exit();
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit();
}

// Get currently linked children
$linked_children = [];
$stmt = $conn->prepare("SELECT s.studentid, s.ic, s.form, s.class, s.gender, u.firstname, u.lastname, h.halaqahname
                      FROM student s 
                      JOIN users u ON s.userid = u.userid 
                      LEFT JOIN halaqah h ON s.halaqahid = h.halaqahid
                      WHERE s.parentid = ?");
$stmt->bind_param("s", $parentid);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $linked_children[] = $row;
}
$stmt->close();
?>

<style>
    .link-child-container {
        max-width: 1200px;
        margin: 0 auto;
    }

    .card-custom {
        background: #fff;
        border-radius: 15px;
        box-shadow: 0 0 20px rgba(0, 0, 0, 0.05);
        margin-bottom: 1.5rem;
        overflow: hidden;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .card-custom:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    }

    .card-header-custom {
        background: linear-gradient(135deg, rgb(44, 173, 50) 0%, rgb(11, 58, 14) 100%);
        color: white;
        padding: 1.5rem;
        font-weight: 600;
        font-size: 1.2rem;
    }

    .card-header-custom i {
        margin-right: 12px;
    }

    .search-container {
        background: #f8f9fa;
        padding: 2rem;
        border-radius: 10px;
        margin-bottom: 2rem;
        border: 2px dashed #dee2e6;
        transition: border-color 0.3s ease;
    }

    .search-container:hover {
        border-color: #4caf50;
    }

    .search-input {
        border: 2px solid #e9ecef;
        border-radius: 10px;
        padding: 12px 15px;
        font-size: 1rem;
        transition: border-color 0.3s ease, box-shadow 0.3s ease;
    }

    .search-input:focus {
        border-color: #4caf50;
        box-shadow: 0 0 0 0.2rem rgba(76, 175, 80, 0.25);
    }

    .btn-primary {
        background: #4caf50;
        border-color: #4caf50;
        border-radius: 10px;
        padding: 12px 25px;
        font-weight: 500;
        transition: all 0.3s ease;
    }

    .btn-primary:hover {
        background: #388e3c;
        border-color: #388e3c;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }

    .btn-success {
        background: #28a745;
        border-color: #28a745;
        border-radius: 8px;
        padding: 8px 16px;
        font-size: 0.9rem;
        transition: all 0.3s ease;
    }

    .btn-success:hover {
        background: #218838;
        border-color: #218838;
        transform: translateY(-1px);
    }

    .btn-danger {
        background: #dc3545;
        border-color: #dc3545;
        border-radius: 8px;
        padding: 8px 16px;
        font-size: 0.9rem;
        transition: all 0.3s ease;
    }

    .btn-danger:hover {
        background: #c82333;
        border-color: #c82333;
        transform: translateY(-1px);
    }

    .child-card {
        background: #fff;
        border: 1px solid #e9ecef;
        border-radius: 10px;
        padding: 1.5rem;
        margin-bottom: 1rem;
        transition: all 0.3s ease;
    }

    .child-card:hover {
        border-color: #4caf50;
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }

    .child-info {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1.5rem;
    }

    .child-details h6 {
        color: #495057;
        font-weight: 600;
        margin-bottom: 0.5rem;
    }

    .child-details p {
        margin-bottom: 0.25rem;
        color: #6c757d;
        font-size: 0.9rem;
    }

    .badge-custom {
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 500;
    }

    .badge-success {
        background-color: #4caf50;
        color: white;
    }

    .badge-info {
        background-color: #17a2b8;
        color: white;
    }

    .search-results {
        max-height: 400px;
        overflow-y: auto;
    }

    .loading-spinner {
        display: none;
        text-align: center;
        padding: 2rem;
    }

    .alert-custom {
        border-radius: 10px;
        padding: 1rem 1.5rem;
        margin-bottom: 1rem;
    }

    .empty-state {
        text-align: center;
        padding: 3rem 2rem;
        color: #6c757d;
    }

    .empty-state i {
        font-size: 3rem;
        margin-bottom: 1rem;
        color: #dee2e6;
    }
</style>

<div class="container">
    <div class="page-inner">
        <div class="page-header">
            <h4 class="page-title"><?php echo $pageTitle; ?></h4>
        </div>

        <div class="link-child-container mt-4">
            <!-- Search Section -->
            <div class="card-custom">
                <div class="card-header-custom">
                    <i class="fas fa-search"></i>Search for Your Child
                </div>
                <div class="card-body">
                    <div class="search-container">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <input type="text"
                                    id="searchInput"
                                    class="form-control search-input"
                                    placeholder="Enter your child's IC Number or Student ID"
                                    autocomplete="off">
                            </div>
                            <div class="col-md-4">
                                <button type="button" id="searchBtn" class="btn btn-primary w-100">
                                    <i class="fas fa-search me-2"></i>Search
                                </button>
                            </div>
                        </div>
                        <div class="mt-3">
                            <small class="text-muted">
                                <i class="fas fa-info-circle"></i>
                                Enter your child's IC number (e.g., 051234567890) or Student ID to find and link them to your account.
                            </small>
                        </div>
                        <!-- <div class="mt-2">
                            <button type="button" id="debugBtn" class="btn btn-sm btn-secondary">
                                Debug Student Data
                            </button>
                        </div> -->
                    </div>

                    <!-- Loading Spinner -->
                    <div class="loading-spinner">
                        <div class="spinner-border text-success" role="status">
                            <span class="sr-only">Searching...</span>
                        </div>
                        <p class="mt-2 text-muted">Searching for your child...</p>
                    </div>

                    <!-- Search Results -->
                    <div id="searchResults"></div>
                </div>
            </div>

            <!-- Currently Linked Children -->
            <div class="card-custom">
                <div class="card-header-custom">
                    <i class="fas fa-users"></i>Your Children (<?php echo count($linked_children); ?>)
                </div>
                <div class="card-body">
                    <?php if (empty($linked_children)): ?>
                        <div class="empty-state">
                            <i class="fas fa-user-plus"></i>
                            <h5>No Children Linked Yet</h5>
                            <p>Use the search above to find and link your children to your account.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($linked_children as $child): ?>
                            <div class="child-card" data-studentid="<?php echo $child['studentid']; ?>">
                                <div class="child-info">
                                    <div class="child-details">
                                        <h6><?php echo htmlspecialchars($child['firstname'] . ' ' . $child['lastname']); ?></h6>
                                        <p><strong>Student ID:</strong> <?php echo htmlspecialchars($child['studentid']); ?></p>
                                        <p><strong>IC Number:</strong> <?php echo htmlspecialchars($child['ic']); ?></p>
                                        <p><strong>Form/Class:</strong> <?php echo htmlspecialchars($child['form'] . ' / ' . $child['class']); ?></p>
                                        <?php if (!empty($child['halaqahname'])): ?>
                                            <p><strong>Halaqah:</strong> <span class="badge badge-custom badge-info"><?php echo htmlspecialchars($child['halaqahname']); ?></span></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="child-actions">
                                        <span class="badge badge-custom badge-success mb-2">
                                            <i class="fas fa-link"></i> Linked
                                        </span>
                                        <br>
                                        <button type="button"
                                            class="btn btn-danger btn-sm unlink-btn"
                                            data-studentid="<?php echo $child['studentid']; ?>"
                                            data-name="<?php echo htmlspecialchars($child['firstname'] . ' ' . $child['lastname']); ?>">
                                            <i class="fas fa-unlink"></i> Unlink
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Confirmation Modal -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Action</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p id="confirmMessage"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirmAction">Confirm</button>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        let currentAction = null;
        let currentStudentId = null;

        // Search functionality - separate the event handlers
        $('#searchBtn').on('click', function() {
            searchChildren();
        });

        $('#searchInput').on('keypress', function(e) {
            if (e.which === 13) { // Only trigger on Enter key
                searchChildren();
            }
        });

        function searchChildren() {
            const searchTerm = $('#searchInput').val().trim();

            if (searchTerm === '') {
                showAlert('Please enter an IC number or Student ID', 'warning');
                return;
            }

            $('.loading-spinner').show();
            $('#searchResults').empty();

            $.ajax({
                url: window.location.href, // Use full URL instead of empty string
                method: 'POST',
                data: {
                    action: 'search_children',
                    search_term: searchTerm
                },
                dataType: 'json',
                success: function(response) {
                    $('.loading-spinner').hide();

                    if (response.success) {
                        displaySearchResults(response.results, response.message);
                    } else {
                        showAlert('Search failed. Please try again. ' + (response.message || ''), 'danger');
                    }
                },
                error: function(xhr, status, error) {
                    $('.loading-spinner').hide();
                    console.error("AJAX Error:", status, error);
                    console.error("Response Text:", xhr.responseText);
                    showAlert('An error occurred during search. Check console for details.', 'danger');
                }
            });
        }

        function displaySearchResults(results, message) {
            const resultsContainer = $('#searchResults');
            resultsContainer.empty();

            if (results.length === 0) {
                resultsContainer.html(`
                <div class="alert alert-custom alert-info">
                    <i class="fas fa-info-circle"></i>
                    ${message || 'No available children found with that IC number or Student ID.'}
                </div>
            `);
                return;
            }

            resultsContainer.append('<h6 class="mt-3 mb-3 ps-3">Search Results:</h6>');

            results.forEach(function(child) {
                const childCard = $(`
                <div class="child-card">
                    <div class="child-info">
                        <div class="child-details">
                            <h6>${escapeHtml(child.firstname + ' ' + child.lastname)}</h6>
                            <p><strong>Student ID:</strong> ${escapeHtml(child.studentid)}</p>
                            <p><strong>IC Number:</strong> ${escapeHtml(child.ic)}</p>
                            <p><strong>Form/Class:</strong> ${escapeHtml(child.form + ' / ' + child.class)}</p>
                            <p><strong>Gender:</strong> ${escapeHtml(child.gender)}</p>
                        </div>
                        <div class="child-actions">
                            <button type="button" 
                                    class="btn btn-success link-btn" 
                                    data-studentid="${escapeHtml(child.studentid)}"
                                    data-name="${escapeHtml(child.firstname + ' ' + child.lastname)}">
                                <i class="fas fa-link"></i> Link Child
                            </button>
                        </div>
                    </div>
                </div>
            `);
                resultsContainer.append(childCard);
            });
        }

        // Debug functionality
        $(document).on('click', '#debugBtn', function() {
            const searchTerm = $('#searchInput').val().trim();

            if (searchTerm === '') {
                showAlert('Please enter an IC number or Student ID for debugging', 'warning');
                return;
            }

            $('.loading-spinner').show();

            $.ajax({
                url: window.location.href, // Use full URL to current page
                method: 'POST',
                data: {
                    action: 'debug_student',
                    search_term: searchTerm
                },
                dataType: 'json',
                success: function(response) {
                    $('.loading-spinner').hide();
                    if (response && response.success) {
                        console.log("Student data:", response.student_data);
                        let data = response.student_data;
                        let details = `Student found!\n\n` +
                            `StudentID: ${data.studentid}\n` +
                            `IC: ${data.ic}\n` +
                            `Name: ${data.firstname} ${data.lastname}\n` +
                            `ParentID: ${data.parentid || "NULL"}\n` +
                            `Type: ${data.parentid_type}\n` +
                            `Is null: ${data.parentid_is_null}\n` +
                            `Is empty: ${data.parentid_empty}\n` +
                            `Length: ${data.parentid_length}`;

                        alert(details);
                    } else {
                        alert(response && response.message ? response.message : 'Unknown error occurred');
                    }
                },
                error: function(xhr, status, error) {
                    $('.loading-spinner').hide();
                    console.error("Debug Error:", status, error);
                    console.error("Response Text:", xhr.responseText);

                    // Try to parse response if it's JSON
                    try {
                        const errorData = JSON.parse(xhr.responseText);
                        alert("Error: " + (errorData.message || "Unknown error"));
                    } catch (e) {
                        // If response is not JSON, show raw response (likely PHP error)
                        if (xhr.responseText && xhr.responseText.length < 300) {
                            alert("Server error: " + xhr.responseText);
                        } else {
                            alert("Error debugging student. Check browser console for details.");
                        }
                    }
                }
            });
        });

        // Link child functionality
        $(document).on('click', '.link-btn', function() {
            const studentId = $(this).data('studentid');
            const childName = $(this).data('name');

            currentAction = 'link';
            currentStudentId = studentId;

            $('#confirmMessage').text(`Are you sure you want to link ${childName} to your account?`);
            $('#confirmModal').modal('show');
        });

        // Unlink child functionality
        $(document).on('click', '.unlink-btn', function() {
            const studentId = $(this).data('studentid');
            const childName = $(this).data('name');

            currentAction = 'unlink';
            currentStudentId = studentId;

            $('#confirmMessage').text(`Are you sure you want to unlink ${childName} from your account?`);
            $('#confirmModal').modal('show');
        });

        // Confirm action
        $('#confirmAction').on('click', function() {
            if (currentAction && currentStudentId) {
                performAction(currentAction, currentStudentId);
            }
            $('#confirmModal').modal('hide');
        });

        function performAction(action, studentId) {
            const actionType = action === 'link' ? 'link_child' : 'unlink_child';

            $.ajax({
                url: window.location.href, // Use full URL
                method: 'POST',
                data: {
                    action: actionType,
                    studentid: studentId
                },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showAlert(response.message, 'success');
                        // Reload page to update the lists
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    } else {
                        showAlert(response.message, 'danger');
                    }
                },
                error: function(xhr, status, error) {
                    console.error("Action error:", status, error);
                    console.error("Response:", xhr.responseText);
                    showAlert('An error occurred. Please try again.', 'danger');
                }
            });
        }

        function showAlert(message, type) {
            const alertClass = type === 'success' ? 'alert-success' :
                type === 'warning' ? 'alert-warning' : 'alert-danger';

            const alert = $(`
            <div class="alert alert-custom ${alertClass} alert-dismissible fade show" role="alert">
                <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'warning' ? 'exclamation-triangle' : 'exclamation-circle'}"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `);

            $('.page-inner').prepend(alert);

            // Auto dismiss after 5 seconds
            setTimeout(function() {
                alert.fadeOut();
            }, 5000);
        }

        function escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, function(m) {
                return map[m];
            });
        }
    });
</script>

<?php include '../include/footer.php'; ?>