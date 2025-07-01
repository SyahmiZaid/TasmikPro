<?php
$pageTitle = "Manage Document";
$breadcrumb = "Pages / <a href='../teacher/manage_document.php' class='no-link-style'>Manage Document</a>";
include '../include/header.php';
require_once __DIR__ . '/../database/db_connection.php';

// Before we start, ensure the document table has visibility columns
// This will only run once to add new columns if they don't exist
try {
    $checkColumn = $conn->query("SHOW COLUMNS FROM document LIKE 'visibility'");
    if ($checkColumn->num_rows == 0) {
        $conn->query("ALTER TABLE document ADD COLUMN visibility VARCHAR(20) DEFAULT 'private'");
        $conn->query("ALTER TABLE document ADD COLUMN shared_with TEXT NULL");
    }
} catch (Exception $e) {
    // Silently continue if there's any issue (table might not exist yet)
}

// Ensure the uploads directory exists and has the correct permissions
$uploadsDir = __DIR__ . '/../uploads';
if (!is_dir($uploadsDir)) {
    mkdir($uploadsDir, 0777, true);
} else {
    chmod($uploadsDir, 0777); // Ensure the directory has the correct permissions
}

// Handle document upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['document'])) {
    $documentName = $_FILES['document']['name'];
    $documentTmpName = $_FILES['document']['tmp_name'];
    $documentSize = $_FILES['document']['size'];
    $documentError = $_FILES['document']['error'];
    $documentType = $_FILES['document']['type'];

    $documentExt = explode('.', $documentName);
    $documentActualExt = strtolower(end($documentExt));

    $allowed = array('pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx');

    if (in_array($documentActualExt, $allowed)) {
        if ($documentError === 0) {
            if ($documentSize < 10000000) { // 10MB limit
                $documentNewName = uniqid('', true) . "." . $documentActualExt;
                $documentDestination = $uploadsDir . '/' . $documentNewName;
                if (move_uploaded_file($documentTmpName, $documentDestination)) {
                    // Generate unique document ID
                    $document_prefix = "DOC";
                    $stmt = $conn->prepare("SELECT MAX(CAST(SUBSTRING(documentid, 4) AS UNSIGNED)) AS max_id FROM document");
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $row = $result->fetch_assoc();
                    $max_id = $row['max_id'] ? $row['max_id'] : 0;
                    $new_id = $max_id + 1;
                    $document_id = $document_prefix . str_pad($new_id, 3, '0', STR_PAD_LEFT);
                    $stmt->close();

                    // Get relative path for storage in database
                    $relativePath = '/uploads/' . $documentNewName;
                    
                    // Get visibility settings
                    $visibility = isset($_POST['visibility']) ? $_POST['visibility'] : 'private';
                    $sharedWith = '';

                    switch ($visibility) {
                        case 'role':
                            if (isset($_POST['roles']) && is_array($_POST['roles'])) {
                                $sharedWith = json_encode(['roles' => $_POST['roles']]);
                            }
                            break;
                        case 'halaqah':
                            if (isset($_POST['halaqah_id']) && !empty($_POST['halaqah_id'])) {
                                $sharedWith = json_encode(['halaqah' => $_POST['halaqah_id']]);
                            }
                            break;
                        case 'public':
                            $sharedWith = 'all';
                            break;
                        default:
                            $visibility = 'private';
                            break;
                    }

                    // Insert document info into the database
                    $stmt = $conn->prepare("INSERT INTO document (documentid, userid, name, path, visibility, shared_with, uploaded_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
                    $stmt->bind_param("ssssss", $document_id, $_SESSION['userid'], $documentName, $relativePath, $visibility, $sharedWith);
                    
                    if ($stmt->execute()) {
                        $success_message = "Document uploaded successfully.";
                    } else {
                        $error_message = "Error: " . $stmt->error;
                    }
                    $stmt->close();
                } else {
                    $error_message = "Failed to move uploaded file.";
                }
            } else {
                $error_message = "Your file is too big!";
            }
        } else {
            $error_message = "There was an error uploading your file!";
        }
    } else {
        $error_message = "You cannot upload files of this type!";
    }
    
    // If it's an AJAX request, return JSON response
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        $response = [];
        if (isset($success_message)) {
            $response['status'] = 'success';
            $response['message'] = $success_message;
        } else {
            $response['status'] = 'error';
            $response['message'] = $error_message;
        }
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    }
}

// Fetch documents based on visibility and user role
$userId = $_SESSION['userid'];
$userRole = $_SESSION['role'] ?? 'teacher'; // Default to teacher if not set

// Base query to get documents uploaded by the current user
$query = "SELECT * FROM document WHERE userid = ?";
$params = [$userId];
$types = "s";

// If user is not an admin, add visibility conditions
if ($userRole != 'admin') {
    // Add OR conditions to show documents shared with user's role or halaqah
    $query .= " OR visibility = 'public'"; // Show public documents
    
    // For role-based visibility
    $query .= " OR (visibility = 'role' AND shared_with LIKE ?)";
    $params[] = '%"' . $userRole . '"%';
    $types .= "s";
    
    // For halaqah-based visibility (if user is in a halaqah)
    if (isset($_SESSION['halaqahid']) && !empty($_SESSION['halaqahid'])) {
        $query .= " OR (visibility = 'halaqah' AND shared_with LIKE ?)";
        $params[] = '%"' . $_SESSION['halaqahid'] . '"%';
        $types .= "s";
    }
}

$query .= " ORDER BY uploaded_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$documents = $stmt->get_result();
?>

<div class="container">
    <div class="page-inner">
        <div class="page-header">
            <h4 class="page-title"><?php echo $pageTitle; ?></h4>
        </div>
        <!-- Document Upload Form -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Upload Document</h4>
                    </div>
                    <div class="card-body">
                        <div id="message">
                            <?php if (!empty($error_message)): ?>
                                <div class="alert alert-danger" role="alert">
                                    <?php echo $error_message; ?>
                                </div>
                            <?php elseif (!empty($success_message)): ?>
                                <div class="alert alert-success" role="alert">
                                    <?php echo $success_message; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <form id="uploadForm" enctype="multipart/form-data">
                            <div class="form-group">
                                <label for="document">Choose Document:</label>
                                <input type="file" class="form-control" id="document" name="document" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="visibility">Document Visibility:</label>
                                <select class="form-control" id="visibility" name="visibility">
                                    <option value="private">Private (Only Me)</option>
                                    <option value="public">Public (All Users)</option>
                                    <option value="role">Role-based</option>
                                    <option value="halaqah">Specific Halaqah</option>
                                </select>
                            </div>
                            
                            <!-- Role-based visibility options (initially hidden) -->
                            <div class="form-group visibility-options" id="role-options" style="display:none;">
                                <label>Share with roles:</label>
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="role-teacher" name="roles[]" value="teacher">
                                    <label class="custom-control-label" for="role-teacher">Teachers</label>
                                </div>
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="role-student" name="roles[]" value="student">
                                    <label class="custom-control-label" for="role-student">Students</label>
                                </div>
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="role-parent" name="roles[]" value="parent">
                                    <label class="custom-control-label" for="role-parent">Parents</label>
                                </div>
                            </div>
                            
                            <!-- Halaqah-based visibility options (initially hidden) -->
                            <div class="form-group visibility-options" id="halaqah-options" style="display:none;">
                                <label for="halaqah-select">Share with specific Halaqah:</label>
                                <select class="form-control" id="halaqah-select" name="halaqah_id">
                                    <option value="">Select Halaqah</option>
                                    <?php
                                    // Fetch halaqah options from database
                                    $halaqah_query = $conn->prepare("SELECT halaqahid, halaqahname FROM halaqah ORDER BY halaqahname");
                                    $halaqah_query->execute();
                                    $halaqahs = $halaqah_query->get_result();
                                    while ($halaqah = $halaqahs->fetch_assoc()) {
                                        echo '<option value="' . htmlspecialchars($halaqah['halaqahid']) . '">' . 
                                             htmlspecialchars($halaqah['halaqahname']) . '</option>';
                                    }
                                    $halaqah_query->close();
                                    ?>
                                </select>
                            </div>
                            
                            <button type="button" class="btn btn-primary" style="margin-top: 10px;" onclick="uploadDocument()">Upload</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <!-- Document List -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h4 class="card-title">Documents List</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="documentsTable" class="table table-striped">
                                <thead>
                                    <tr>
                                        <th style="background-color: #343a40; color: white;">Name</th>
                                        <th style="background-color: #343a40; color: white;">Visibility</th>
                                        <th style="background-color: #343a40; color: white;">Uploaded At</th>
                                        <th style="background-color: #343a40; color: white;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($document = $documents->fetch_assoc()): ?>
                                        <tr data-id="<?php echo htmlspecialchars($document['documentid']); ?>">
                                            <td><?php echo htmlspecialchars($document['name']); ?></td>
                                            <td>
                                                <?php 
                                                $visibilityText = ucfirst($document['visibility'] ?? 'Private');
                                                $visibilityBadge = 'secondary';
                                                
                                                switch($document['visibility'] ?? 'private') {
                                                    case 'private':
                                                        $visibilityBadge = 'danger';
                                                        break;
                                                    case 'public':
                                                        $visibilityBadge = 'success';
                                                        break;
                                                    case 'role':
                                                        $visibilityBadge = 'info';
                                                        $sharedWith = json_decode($document['shared_with'] ?? '{}', true);
                                                        if (isset($sharedWith['roles'])) {
                                                            $visibilityText .= ' (' . implode(', ', array_map('ucfirst', $sharedWith['roles'])) . ')';
                                                        }
                                                        break;
                                                    case 'halaqah':
                                                        $visibilityBadge = 'primary';
                                                        $sharedWith = json_decode($document['shared_with'] ?? '{}', true);
                                                        if (isset($sharedWith['halaqah'])) {
                                                            $halaqahId = $sharedWith['halaqah'];
                                                            // Get halaqah name
                                                            $hq = $conn->prepare("SELECT halaqahname FROM halaqah WHERE halaqahid = ?");
                                                            $hq->bind_param("s", $halaqahId);
                                                            $hq->execute();
                                                            $hr = $hq->get_result();
                                                            if ($hr->num_rows > 0) {
                                                                $halaqahName = $hr->fetch_assoc()['halaqahname'];
                                                                $visibilityText .= ' (' . $halaqahName . ')';
                                                            }
                                                            $hq->close();
                                                        }
                                                        break;
                                                }
                                                ?>
                                                <span class="badge badge-<?php echo $visibilityBadge; ?>">
                                                    <?php echo $visibilityText; ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($document['uploaded_at']); ?></td>
                                            <td>
                                                <div class="form-button-action">
                                                    <a href="..<?php echo htmlspecialchars($document['path']); ?>" class="action-icon text-info mx-3" data-toggle="tooltip" title="View" target="_blank">
                                                        <i class="fa fa-eye"></i>
                                                    </a>
                                                    <a href="download_document.php?id=<?php echo htmlspecialchars($document['documentid']); ?>" class="action-icon text-success mx-3" data-toggle="tooltip" title="Download">
                                                        <i class="fa fa-download"></i>
                                                    </a>
                                                    <a href="javascript:void(0);" class="action-icon text-danger mx-3 delete-document" data-toggle="tooltip" title="Delete">
                                                        <i class="fa fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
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

<?php include '../include/footer.php'; ?>

<script>
    function uploadDocument() {
        const form = document.getElementById('uploadForm');
        const formData = new FormData(form);
        const messageDiv = document.getElementById('message');
        
        // Show loading message
        messageDiv.innerHTML = '<div class="alert alert-info">Uploading document, please wait...</div>';
        
        fetch('manage_document.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if(data.status === 'success') {
                messageDiv.innerHTML = `<div class="alert alert-success">${data.message}</div>`;
                setTimeout(() => {
                    location.reload();
                }, 1500);
            } else {
                messageDiv.innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            messageDiv.innerHTML = '<div class="alert alert-danger">An unexpected error occurred. Please try again later.</div>';
        });
    }

    $(document).ready(function() {
        // Initialize DataTable
        $('#documentsTable').DataTable({
            "paging": true,
            "searching": true,
            "ordering": true,
            "info": true
        });
        
        // Initialize tooltips
        $('[data-toggle="tooltip"]').tooltip();
        
        // Toggle visibility options based on selection
        $('#visibility').change(function() {
            // Hide all visibility option sections first
            $('.visibility-options').hide();
            
            // Show the appropriate section based on selection
            const visibility = $(this).val();
            if (visibility === 'role') {
                $('#role-options').show();
            } else if (visibility === 'halaqah') {
                $('#halaqah-options').show();
            }
        });
        
        // Delete document functionality
        $('.delete-document').on('click', function() {
            const documentId = $(this).closest('tr').data('id');
            
            if (confirm('Are you sure you want to delete this document?')) {
                fetch('delete_document.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ documentId: documentId })
                })
                .then(response => response.json())
                .then(data => {
                    if(data.status === 'success') {
                        alert(data.message);
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An unexpected error occurred. Please try again.');
                });
            }
        });
    });
</script>