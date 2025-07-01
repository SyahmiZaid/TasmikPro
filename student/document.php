<?php
$pageTitle = "Document";
$breadcrumb = "Pages / Document";
include '../include/header.php';
require_once __DIR__ . '/../database/db_connection.php';

// Check if user is logged in
if (!isset($_SESSION['userid'])) {
    header("Location: ../login.php");
    exit;
}

// Get user information
$userId = $_SESSION['userid'];
$userRole = $_SESSION['role'] ?? 'student'; // Default to student if not set
$halaqahId = $_SESSION['halaqahid'] ?? null;

// Check if it's an AJAX request for filtered documents
$isAjaxRequest = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest' &&
    isset($_GET['filter']);

// Apply visibility filter if provided
$visibilityFilter = isset($_GET['filter']) && !empty($_GET['filter']) ? $_GET['filter'] : null;

// Fetch documents based on visibility and user role
$baseQuery = "SELECT d.*, CONCAT(u.firstname, ' ', u.lastname) as uploader_name, u.role as uploader_role 
              FROM document d 
              LEFT JOIN users u ON d.userid = u.userid 
              WHERE ";

// Apply specific visibility filter if provided
if ($visibilityFilter) {
    if ($visibilityFilter === 'public') {
        $query = $baseQuery . "d.visibility = 'public'";
        $params = [];
        $types = "";
    } elseif ($visibilityFilter === 'role') {
        $query = $baseQuery . "(d.visibility = 'role' AND d.shared_with LIKE ?)";
        $params = ['%"' . $userRole . '"%'];
        $types = "s";
    } elseif ($visibilityFilter === 'halaqah' && !empty($halaqahId)) {
        $query = $baseQuery . "(d.visibility = 'halaqah' AND d.shared_with LIKE ?)";
        $params = ['%"' . $halaqahId . '"%'];
        $types = "s";

        // For parents, include their children's halaqahs
        if ($userRole === 'parent') {
            $childrenQuery = "SELECT s.studentid, s.halaqahid FROM student s WHERE s.parentid = ?";
            $childrenStmt = $conn->prepare($childrenQuery);
            $childrenStmt->bind_param("s", $userId);
            $childrenStmt->execute();
            $childrenResult = $childrenStmt->get_result();

            while ($child = $childrenResult->fetch_assoc()) {
                if (!empty($child['halaqahid'])) {
                    $query .= " OR (d.visibility = 'halaqah' AND d.shared_with LIKE ?)";
                    $params[] = '%"' . $child['halaqahid'] . '"%';
                    $types .= "s";
                }
            }
            $childrenStmt->close();
        }
    } else {
        // Default to showing all accessible documents
        $query = $baseQuery . "d.visibility = 'public'"; // Public documents
        $params = [];
        $types = "";

        // For role-based visibility
        $query .= " OR (d.visibility = 'role' AND d.shared_with LIKE ?)";
        $params[] = '%"' . $userRole . '"%';
        $types .= "s";

        // For halaqah-based visibility
        if (isset($halaqahId) && !empty($halaqahId)) {
            $query .= " OR (d.visibility = 'halaqah' AND d.shared_with LIKE ?)";
            $params[] = '%"' . $halaqahId . '"%';
            $types .= "s";
        }

        // For parents' children's halaqahs
        if ($userRole === 'parent') {
            $childrenQuery = "SELECT s.studentid, s.halaqahid FROM student s WHERE s.parentid = ?";
            $childrenStmt = $conn->prepare($childrenQuery);
            $childrenStmt->bind_param("s", $userId);
            $childrenStmt->execute();
            $childrenResult = $childrenStmt->get_result();

            while ($child = $childrenResult->fetch_assoc()) {
                if (!empty($child['halaqahid'])) {
                    $query .= " OR (d.visibility = 'halaqah' AND d.shared_with LIKE ?)";
                    $params[] = '%"' . $child['halaqahid'] . '"%';
                    $types .= "s";
                }
            }
            $childrenStmt->close();
        }
    }
} else {
    // Default query if no filter
    $query = $baseQuery . "d.visibility = 'public'"; // Public documents
    $params = [];
    $types = "";

    // For role-based visibility
    $query .= " OR (d.visibility = 'role' AND d.shared_with LIKE ?)";
    $params[] = '%"' . $userRole . '"%';
    $types .= "s";

    // For halaqah-based visibility
    if (isset($halaqahId) && !empty($halaqahId)) {
        $query .= " OR (d.visibility = 'halaqah' AND d.shared_with LIKE ?)";
        $params[] = '%"' . $halaqahId . '"%';
        $types .= "s";
    }

    // For parents' children's halaqahs
    if ($userRole === 'parent') {
        $childrenQuery = "SELECT s.studentid, s.halaqahid FROM student s WHERE s.parentid = ?";
        $childrenStmt = $conn->prepare($childrenQuery);
        $childrenStmt->bind_param("s", $userId);
        $childrenStmt->execute();
        $childrenResult = $childrenStmt->get_result();

        while ($child = $childrenResult->fetch_assoc()) {
            if (!empty($child['halaqahid'])) {
                $query .= " OR (d.visibility = 'halaqah' AND d.shared_with LIKE ?)";
                $params[] = '%"' . $child['halaqahid'] . '"%';
                $types .= "s";
            }
        }
        $childrenStmt->close();
    }
}

$query .= " ORDER BY d.uploaded_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$documents = $stmt->get_result();

// If it's an AJAX request, return JSON data
if ($isAjaxRequest) {
    $documentsArray = [];
    while ($document = $documents->fetch_assoc()) {
        // Generate visibility badge HTML
        $visibilityText = ucfirst($document['visibility'] ?? 'Private');
        $visibilityBadge = 'secondary';

        switch ($document['visibility'] ?? 'private') {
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

        $visibilityBadgeHtml = '<span class="badge badge-' . $visibilityBadge . '">' . $visibilityText . '</span>';

        // Format document for JSON response
        $documentsArray[] = [
            'name' => $document['name'],
            'uploader' => $document['uploader_name'] ?? 'Unknown',
            'uploader_role' => ucfirst($document['uploader_role'] ?? 'user'),
            'visibility_html' => $visibilityBadgeHtml,
            'visibility_text' => $visibilityText,
            'visibility_type' => $document['visibility'],
            'upload_date' => date('M d, Y', strtotime($document['uploaded_at'])),
            'view_url' => '..' . $document['path'],
            'download_url' => '../teacher/download_document.php?id=' . $document['documentid'],
            'document_id' => $document['documentid']
        ];
    }

    header('Content-Type: application/json');
    echo json_encode($documentsArray);
    exit;
}
?>

<div class="container">
    <div class="page-inner">
        <div class="page-header">
            <h4 class="page-title"><?php echo $pageTitle; ?></h4>
        </div>

        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex align-items-center">
                            <h4 class="card-title">Available Documents</h4>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Filter options -->
                        <div class="mb-4">
                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <select id="categoryFilter" class="form-control" title="Filter documents by visibility type">
                                        <option value="">All Documents</option>
                                        <option value="public">Public Documents</option>
                                        <option value="role">My Role Documents</option>
                                        <?php if (!empty($halaqahId) || $userRole === 'parent'): ?>
                                            <option value="halaqah">My Halaqah Documents</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <!-- Search box removed as requested -->
                                <div class="col-md-3">
                                    <div id="loading" style="display: none;">
                                        <div class="spinner-border text-primary" role="status">
                                            <span class="sr-only">Loading...</span>
                                        </div>
                                        <span class="ml-2">Loading documents...</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table id="documentsTable" class="display table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th style="background-color: #343a40; color: white;">Document Name</th>
                                        <th style="background-color: #343a40; color: white;">Uploaded By</th>
                                        <th style="background-color: #343a40; color: white;">Visibility</th>
                                        <th style="background-color: #343a40; color: white;">Upload Date</th>
                                        <th style="background-color: #343a40; color: white; width: 10%;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($documents->num_rows > 0): ?>
                                        <?php while ($document = $documents->fetch_assoc()): ?>
                                            <tr data-category="<?php echo htmlspecialchars($document['visibility']); ?>">
                                                <td><?php echo htmlspecialchars($document['name']); ?></td>
                                                <td><?php echo htmlspecialchars($document['uploader_name'] ?? 'Unknown'); ?>
                                                    <span class="badge badge-secondary"><?php echo ucfirst($document['uploader_role'] ?? 'user'); ?></span>
                                                </td>
                                                <td>
                                                    <?php
                                                    $visibilityText = ucfirst($document['visibility'] ?? 'Private');
                                                    $visibilityBadge = 'secondary';

                                                    switch ($document['visibility'] ?? 'private') {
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
                                                <td><?php echo date('M d, Y', strtotime($document['uploaded_at'])); ?></td>
                                                <td>
                                                    <div class="form-button-action">
                                                        <a href="..<?php echo htmlspecialchars($document['path']); ?>" class="btn-link" style="margin-right: 25px;" title="View this document" target="_blank" data-toggle="tooltip">
                                                            <i class="fa fa-eye text-info"></i>
                                                        </a>
                                                        <a href="../teacher/download_document.php?id=<?php echo htmlspecialchars($document['documentid']); ?>" class="btn-link" title="Download this document" data-toggle="tooltip">
                                                            <i class="fa fa-download text-success"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr id="no-documents-row">
                                            <td colspan="5" class="text-center">No documents available.</td>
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

<?php include '../include/footer.php'; ?>

<script>
    $(document).ready(function() {
        // DataTables language configuration with tooltips
        const dtLanguage = {
            "emptyTable": "No documents available",
            "info": "<span title='Showing page statistics'>Showing _START_ to _END_ of _TOTAL_ documents</span>",
            "infoEmpty": "<span title='No records available'>No documents found</span>",
            "infoFiltered": "<span title='Filtered from total records'>(filtered from _MAX_ total documents)</span>",
            "lengthMenu": "<span title='Change number of visible documents'>Show _MENU_ documents per page</span>",
            "search": "<span title='Search across all displayed documents'>Search:</span>",
            "zeroRecords": "<span title='No matching records'>No matching documents found</span>",
            "paginate": {
                "first": "<span title='Go to first page'>First</span>",
                "last": "<span title='Go to last page'>Last</span>",
                "next": "<span title='Go to next page'>Next</span>",
                "previous": "<span title='Go to previous page'>Previous</span>"
            },
            "aria": {
                "sortAscending": ": activate to sort column ascending",
                "sortDescending": ": activate to sort column descending"
            }
        };

        // Initialize tooltips for all elements with title attributes
        $('[data-toggle="tooltip"]').tooltip();

        // Initialize DataTable
        let docTable = $('#documentsTable').DataTable({
            "ordering": true,
            "paging": true,
            "searching": true,
            "info": true,
            "responsive": true,
            "language": dtLanguage,
            "searchDelay": 500,
            "drawCallback": function() {
                // Initialize tooltips after each draw
                $('#documentsTable_wrapper [title]').tooltip();
                $('[data-toggle="tooltip"]').tooltip();
            }
        });

        // Server-side filter functionality
        $('#categoryFilter').on('change', function() {
            const category = $(this).val();

            // Show loading indicator
            $('#loading').show();

            // Destroy current DataTable
            if ($.fn.DataTable.isDataTable('#documentsTable')) {
                docTable.destroy();
            }

            // Fetch filtered documents from server
            $.ajax({
                url: 'document.php',
                type: 'GET',
                data: {
                    filter: category
                },
                dataType: 'json',
                success: function(data) {
                    // Clear existing table rows
                    $('#documentsTable tbody').empty();

                    if (data.length > 0) {
                        // Add new rows with the filtered data
                        data.forEach(function(doc) {
                            $('#documentsTable tbody').append(`
                            <tr data-category="${doc.visibility_type}">
                                <td>${doc.name}</td>
                                <td>${doc.uploader} 
                                    <span class="badge badge-secondary">${doc.uploader_role}</span>
                                </td>
                                <td>${doc.visibility_html}</td>
                                <td>${doc.upload_date}</td>
                                <td>
                                    <div class="form-button-action">
                                        <a href="${doc.view_url}" class="btn-link" style="margin-right: 25px;" title="View this document" target="_blank" data-toggle="tooltip">
                                            <i class="fa fa-eye text-info"></i>
                                        </a>
                                        <a href="${doc.download_url}" class="btn-link" title="Download this document" data-toggle="tooltip">
                                            <i class="fa fa-download text-success"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        `);
                        });

                        // Remove no-documents row if it exists
                        $('#no-documents-row').remove();
                    } else {
                        // Show no documents message
                        $('#documentsTable tbody').html(`
                        <tr id="no-documents-row">
                            <td colspan="5" class="text-center">No documents available.</td>
                        </tr>
                    `);
                    }

                    // Reinitialize DataTable with the same language settings for tooltips
                    docTable = $('#documentsTable').DataTable({
                        "ordering": true,
                        "paging": true,
                        "searching": true,
                        "info": true,
                        "responsive": true,
                        "language": dtLanguage,
                        "searchDelay": 500,
                        "drawCallback": function() {
                            // Initialize tooltips after each draw
                            $('#documentsTable_wrapper [title]').tooltip();
                            $('[data-toggle="tooltip"]').tooltip();
                        }
                    });

                    // Hide loading indicator
                    $('#loading').hide();
                },
                error: function(xhr, status, error) {
                    console.error("Error fetching documents:", error);
                    $('#loading').hide();
                    alert("Error loading documents. Please try again.");
                }
            });
        });
        
        // Search functionality removed as requested
    });
</script>