<?php
$pageTitle = "Recorded Sessions";
$breadcrumb = "Pages / Recorded Sessions";
include '../include/header.php';
include_once '../database/db_connection.php';

// Get filter values
$category = isset($_GET['category']) ? $_GET['category'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 8; // Number of videos per page
$offset = ($page - 1) * $per_page;

// Build the query
$sql = "SELECT * FROM recorded_sessions WHERE 1=1";

// Add category filter
if (!empty($category) && $category != 'All') {
    $sql .= " AND category = '" . mysqli_real_escape_string($conn, $category) . "'";
}

// Add search filter
if (!empty($search)) {
    $sql .= " AND (title LIKE '%" . mysqli_real_escape_string($conn, $search) . "%' OR 
                   tags LIKE '%" . mysqli_real_escape_string($conn, $search) . "%' OR 
                   teacher_name LIKE '%" . mysqli_real_escape_string($conn, $search) . "%')";
}

// Count total records for pagination
$count_sql = str_replace("SELECT *", "SELECT COUNT(*) as total", $sql);
$count_result = mysqli_query($conn, $count_sql);
$count_row = mysqli_fetch_assoc($count_result);
$total_records = $count_row['total'];
$total_pages = ceil($total_records / $per_page);

// Add sorting
switch ($sort) {
    case 'oldest':
        $sql .= " ORDER BY date_recorded ASC";
        break;
    case 'subject':
        $sql .= " ORDER BY category ASC, title ASC";
        break;
    case 'views':
        $sql .= " ORDER BY views DESC";
        break;
    default: // newest
        $sql .= " ORDER BY date_recorded DESC";
}

// Add pagination limits
$sql .= " LIMIT $offset, $per_page";

// Execute the query
$result = mysqli_query($conn, $sql);
?>

<style>
    /* Custom styles for recorded sessions page */
    .search-container {
        position: relative;
        margin-bottom: 2rem;
    }

    .search-icon {
        position: absolute;
        left: 15px;
        top: 12px;
        color: #6c757d;
    }

    .search-input {
        padding-left: 40px;
        border-radius: 50px;
        background: #f8f9fa;
        border: 1px solid #eee;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.03);
    }

    .search-input:focus {
        box-shadow: 0 0 0 0.2rem rgba(76, 175, 80, 0.25);
        border-color: #4CAF50;
    }

    .category-filter {
        background: #fff;
        border-radius: 10px;
        padding: 15px;
        margin-bottom: 1.5rem;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    }

    .filter-badge {
        padding: 8px 15px;
        margin-right: 10px;
        margin-bottom: 10px;
        border-radius: 50px;
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s;
        white-space: nowrap;
    }

    .filter-badge:hover,
    .filter-badge.active {
        background: #4CAF50;
        color: white;
        border-color: #4CAF50;
    }

    .video-card {
        border-radius: 15px;
        overflow: hidden;
        transition: transform 0.3s, box-shadow 0.3s;
        margin-bottom: 25px;
        background: #fff;
        border: none;
        box-shadow: 0 3px 15px rgba(0, 0, 0, 0.08);
        cursor: pointer;
    }

    .video-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    }

    .video-thumbnail {
        position: relative;
        padding-bottom: 56.25%;
        /* 16:9 aspect ratio */
        background: #f1f1f1;
    }

    .video-thumbnail img {
        position: absolute;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .video-thumbnail-icon {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3rem;
        color: white;
        background: linear-gradient(135deg, #4CAF50 0%, #2E7D32 100%);
    }

    .play-icon {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 60px;
        height: 60px;
        background: rgba(76, 175, 80, 0.8);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 20px;
        opacity: 0.9;
        transition: all 0.3s;
        z-index: 10;
    }

    .video-card:hover .play-icon {
        background: rgba(76, 175, 80, 1);
        transform: translate(-50%, -50%) scale(1.1);
    }

    .video-duration {
        position: absolute;
        bottom: 10px;
        right: 10px;
        background: rgba(0, 0, 0, 0.7);
        color: white;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 12px;
        z-index: 10;
    }

    .video-card .card-body {
        padding: 15px 20px;
    }

    .video-title {
        font-weight: 600;
        margin-bottom: 5px;
        color: #333;
        display: -webkit-box;
        line-clamp: 2;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
        height: 50px;
    }

    .video-meta {
        display: flex;
        justify-content: space-between;
        color: #6c757d;
        font-size: 13px;
        margin-top: 10px;
    }

    .video-teacher {
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .teacher-avatar {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: #e9ecef;
    }

    .video-date {
        color: #6c757d;
    }

    .tag {
        display: inline-block;
        background: #e9f7ea;
        color: #4CAF50;
        padding: 3px 10px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: 500;
        margin-right: 5px;
    }

    .no-results {
        text-align: center;
        padding: 3rem 1rem;
        background: #f8f9fa;
        border-radius: 10px;
        margin: 2rem 0;
    }

    .no-results i {
        font-size: 3rem;
        color: #d1d1d1;
        margin-bottom: 1rem;
    }

    .no-results h5 {
        font-weight: 600;
        color: #555;
    }

    .no-results p {
        color: #777;
        max-width: 500px;
        margin: 0 auto;
    }
</style>

<div class="container">
    <div class="page-inner">
        <div class="page-header">
            <h4 class="page-title"><?php echo $pageTitle; ?></h4>
        </div>

        <!-- Search Bar -->
        <div class="search-container">
            <i class="fas fa-search search-icon"></i>
            <input type="text" class="form-control search-input" id="searchInput" placeholder="Search for recorded sessions..." value="<?php echo htmlspecialchars($search); ?>">
        </div>

        <!-- Category Filters -->
        <div class="category-filter">
            <div class="d-flex flex-wrap">
                <span class="filter-badge <?php echo ($category == '' || $category == 'All') ? 'active' : ''; ?>" data-category="All">All</span>
                <span class="filter-badge <?php echo ($category == 'Tasmik') ? 'active' : ''; ?>" data-category="Tasmik">Tasmik</span>
                <span class="filter-badge <?php echo ($category == 'Murajaah Al-Quraan') ? 'active' : ''; ?>" data-category="Murajaah Al-Quraan">Murajaah Al-Quraan</span>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3">
                <div>
                    <span class="text-muted">Found <?php echo $total_records; ?> recorded sessions</span>
                </div>
                <div class="d-flex align-items-center">
                    <label for="sort" class="mb-0 mr-2 text-muted">Sort by:</label>
                    <select id="sort" class="form-control form-control-sm" style="width: auto;">
                        <option value="newest" <?php echo ($sort == 'newest') ? 'selected' : ''; ?>>Newest</option>
                        <option value="oldest" <?php echo ($sort == 'oldest') ? 'selected' : ''; ?>>Oldest</option>
                        <option value="views" <?php echo ($sort == 'views') ? 'selected' : ''; ?>>Most Viewed</option>
                        <option value="subject" <?php echo ($sort == 'subject') ? 'selected' : ''; ?>>Subject</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Video Grid -->
        <div class="row">
            <?php
            if (mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
                    // Parse tags into an array
                    $tags = explode(',', $row['tags']);

                    // Format the date
                    $date = date('j M Y', strtotime($row['date_recorded']));
            ?>
                    <div class="col-xl-3 col-lg-4 col-md-6">
                        <div class="video-card" data-video-id="<?php echo $row['id']; ?>">
                            <div class="video-thumbnail">
                                <?php if ($row['thumbnail_type'] == 'image'): ?>
                                    <img src="<?php echo htmlspecialchars($row['thumbnail_url']); ?>" alt="<?php echo htmlspecialchars($row['title']); ?>">
                                <?php else: ?>
                                    <div class="video-thumbnail-icon">
                                        <i class="<?php echo htmlspecialchars($row['thumbnail_icon']); ?>"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="play-icon">
                                    <i class="fas fa-play"></i>
                                </div>
                                <div class="video-duration"><?php echo htmlspecialchars($row['duration']); ?></div>
                            </div>
                            <div class="card-body">
                                <h5 class="video-title"><?php echo htmlspecialchars($row['title']); ?></h5>
                                <div class="d-flex">
                                    <?php foreach ($tags as $tag): ?>
                                        <span class="tag"><?php echo htmlspecialchars(trim($tag)); ?></span>
                                    <?php endforeach; ?>
                                </div>
                                <div class="video-meta mt-2">
                                    <div class="video-teacher">
                                        <img src="<?php echo htmlspecialchars($row['teacher_avatar']); ?>" class="teacher-avatar">
                                        <span><?php echo htmlspecialchars($row['teacher_name']); ?></span>
                                    </div>
                                    <div class="video-date">
                                        <i class="far fa-calendar-alt mr-1"></i><?php echo $date; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php
                }
            } else {
                ?>
                <div class="col-12">
                    <div class="no-results">
                        <i class="fas fa-video-slash"></i>
                        <h5>No recorded sessions found</h5>
                        <p>We couldn't find any recorded sessions matching your search criteria. Please try different filters or check back later.</p>
                    </div>
                </div>
            <?php
            }
            ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <nav aria-label="Page navigation">
                <ul class="pagination justify-content-center mt-4">
                    <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo ($page <= 1) ? '#' : '?page=' . ($page - 1) . '&category=' . urlencode($category) . '&search=' . urlencode($search) . '&sort=' . urlencode($sort); ?>" <?php echo ($page <= 1) ? 'tabindex="-1"' : ''; ?>>Previous</a>
                    </li>

                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo ($page == $i) ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>&sort=<?php echo urlencode($sort); ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>

                    <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="<?php echo ($page >= $total_pages) ? '#' : '?page=' . ($page + 1) . '&category=' . urlencode($category) . '&search=' . urlencode($search) . '&sort=' . urlencode($sort); ?>" <?php echo ($page >= $total_pages) ? 'tabindex="-1"' : ''; ?>>Next</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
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
                <div class="text-center py-5">
                    <i class="fas fa-spinner fa-spin fa-3x mb-3" style="color: #4CAF50;"></i>
                    <h5>This feature is currently in development</h5>
                    <p class="text-muted mb-0">In the final version, recorded video sessions will be played here.</p>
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
        // Filter by category
        $('.filter-badge').click(function() {
            const category = $(this).data('category');
            window.location.href = 'recorded_session.php?category=' + encodeURIComponent(category == 'All' ? '' : category) +
                '&search=' + encodeURIComponent($('#searchInput').val()) +
                '&sort=' + encodeURIComponent($('#sort').val());
        });

        // Search functionality
        $('#searchInput').on('keypress', function(e) {
            if (e.which === 13) { // Enter key pressed
                const search = $(this).val();
                window.location.href = 'recorded_session.php?category=' + encodeURIComponent('<?php echo $category; ?>') +
                    '&search=' + encodeURIComponent(search) +
                    '&sort=' + encodeURIComponent($('#sort').val());
            }
        });

        // Sort functionality
        $('#sort').on('change', function() {
            const sort = $(this).val();
            window.location.href = 'recorded_session.php?category=' + encodeURIComponent('<?php echo $category; ?>') +
                '&search=' + encodeURIComponent($('#searchInput').val()) +
                '&sort=' + encodeURIComponent(sort);
        });

        // Video card click
        $('.video-card').click(function() {
            const videoId = $(this).data('video-id');
            $('#videoPlayerModal').modal('show');

            // In production, this would load the actual video
            console.log("Loading video ID: " + videoId);
        });
    });
</script>

<?php
// Close database connection
mysqli_close($conn);
include '../include/footer.php';
?>