<?php
$pageTitle = "Recorded Sessions";
$breadcrumb = "Pages / Recorded Sessions";
include '../include/header.php';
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
        box-shadow: 0 2px 4px rgba(0,0,0,0.03);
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
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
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
    
    .filter-badge:hover, .filter-badge.active {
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
        box-shadow: 0 3px 15px rgba(0,0,0,0.08);
        cursor: pointer;
    }
    
    .video-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    }
    
    .video-thumbnail {
        position: relative;
        padding-bottom: 56.25%; /* 16:9 aspect ratio */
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
        background: rgba(0,0,0,0.7);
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
</style>

<div class="container">
    <div class="page-inner">
        <div class="page-header">
            <h4 class="page-title"><?php echo $pageTitle; ?></h4>
        </div>
        
        <!-- Search Bar -->
        <div class="search-container">
            <i class="fas fa-search search-icon"></i>
            <input type="text" class="form-control search-input" placeholder="Search for recorded sessions...">
        </div>
        
        <!-- Category Filters -->
        <div class="category-filter">
            <div class="d-flex flex-wrap">
                <span class="filter-badge active">All</span>
                <span class="filter-badge">Tasmik</span>
                <span class="filter-badge">Murajaah Al-Quraan</span>
            </div>
            
            <div class="d-flex justify-content-between align-items-center mt-3">
                <div>
                    <span class="text-muted">Found 24 recorded sessions</span>
                </div>
                <div class="d-flex align-items-center">
                    <label for="sort" class="mb-0 mr-2 text-muted">Sort by:</label>
                    <select id="sort" class="form-control form-control-sm" style="width: auto;">
                        <option>Newest</option>
                        <option>Oldest</option>
                        <option>Most Viewed</option>
                        <option>Subject</option>
                    </select>
                </div>
            </div>
        </div>
        
        <!-- Video Grid -->
        <div class="row">
            <!-- Video 1 (With Image) -->
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="video-card">
                    <div class="video-thumbnail">
                        <img src="https://via.placeholder.com/640x360/4CAF50/FFFFFF?text=Tasmik+Session" alt="Tasmik Session">
                        <div class="play-icon">
                            <i class="fas fa-play"></i>
                        </div>
                        <div class="video-duration">24:15</div>
                    </div>
                    <div class="card-body">
                        <h5 class="video-title">Tasmik Session #3: Surah Al-Baqarah Verses 1-5</h5>
                        <div class="d-flex">
                            <span class="tag">Tasmik</span>
                            <span class="tag">Beginner</span>
                        </div>
                        <div class="video-meta mt-2">
                            <div class="video-teacher">
                                <img src="https://via.placeholder.com/50" class="teacher-avatar">
                                <span>Ustaz Ahmad</span>
                            </div>
                            <div class="video-date">
                                <i class="far fa-calendar-alt mr-1"></i>15 May 2025
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Video 2 (With Icon) -->
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="video-card">
                    <div class="video-thumbnail">
                        <div class="video-thumbnail-icon">
                            <i class="fas fa-microphone-alt"></i>
                        </div>
                        <div class="play-icon">
                            <i class="fas fa-play"></i>
                        </div>
                        <div class="video-duration">32:40</div>
                    </div>
                    <div class="card-body">
                        <h5 class="video-title">Your Recitation Review: Pronunciation Corrections with Ustaz Ismail</h5>
                        <div class="d-flex">
                            <span class="tag">Tasmik</span>
                            <span class="tag">Correction</span>
                        </div>
                        <div class="video-meta mt-2">
                            <div class="video-teacher">
                                <img src="https://via.placeholder.com/50" class="teacher-avatar">
                                <span>Ustaz Ismail</span>
                            </div>
                            <div class="video-date">
                                <i class="far fa-calendar-alt mr-1"></i>10 May 2025
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Video 3 (With Image) -->
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="video-card">
                    <div class="video-thumbnail">
                        <img src="https://via.placeholder.com/640x360/3F51B5/FFFFFF?text=Murajaah+Al-Quraan" alt="Murajaah Al-Quraan">
                        <div class="play-icon">
                            <i class="fas fa-play"></i>
                        </div>
                        <div class="video-duration">45:10</div>
                    </div>
                    <div class="card-body">
                        <h5 class="video-title">Your Juz' 29 Murajaah Assessment with Ustaz Hafiz</h5>
                        <div class="d-flex">
                            <span class="tag">Murajaah Al-Quraan</span>
                            <span class="tag">Advanced</span>
                        </div>
                        <div class="video-meta mt-2">
                            <div class="video-teacher">
                                <img src="https://via.placeholder.com/50" class="teacher-avatar">
                                <span>Ustaz Hafiz</span>
                            </div>
                            <div class="video-date">
                                <i class="far fa-calendar-alt mr-1"></i>5 May 2025
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Video 4 (With Icon) -->
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="video-card">
                    <div class="video-thumbnail">
                        <div class="video-thumbnail-icon">
                            <i class="fas fa-quran"></i>
                        </div>
                        <div class="play-icon">
                            <i class="fas fa-play"></i>
                        </div>
                        <div class="video-duration">50:22</div>
                    </div>
                    <div class="card-body">
                        <h5 class="video-title">One-on-One Session: Surah Al-Kahf Memorization Progress</h5>
                        <div class="d-flex">
                            <span class="tag">Murajaah Al-Quraan</span>
                            <span class="tag">Memorization</span>
                        </div>
                        <div class="video-meta mt-2">
                            <div class="video-teacher">
                                <img src="https://via.placeholder.com/50" class="teacher-avatar">
                                <span>Ustaz Ali</span>
                            </div>
                            <div class="video-date">
                                <i class="far fa-calendar-alt mr-1"></i>1 May 2025
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Video 5 (With Image) -->
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="video-card">
                    <div class="video-thumbnail">
                        <img src="https://via.placeholder.com/640x360/009688/FFFFFF?text=Tasmik+Correction" alt="Tasmik Correction">
                        <div class="play-icon">
                            <i class="fas fa-play"></i>
                        </div>
                        <div class="video-duration">38:15</div>
                    </div>
                    <div class="card-body">
                        <h5 class="video-title">Weekly Tasmik: Pronunciation Practice of Heavy Letters</h5>
                        <div class="d-flex">
                            <span class="tag">Tasmik</span>
                            <span class="tag">Pronunciation</span>
                        </div>
                        <div class="video-meta mt-2">
                            <div class="video-teacher">
                                <img src="https://via.placeholder.com/50" class="teacher-avatar">
                                <span>Ustaz Ibrahim</span>
                            </div>
                            <div class="video-date">
                                <i class="far fa-calendar-alt mr-1"></i>28 Apr 2025
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Video 6 (With Icon) -->
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="video-card">
                    <div class="video-thumbnail">
                        <div class="video-thumbnail-icon">
                            <i class="fas fa-book-open"></i>
                        </div>
                        <div class="play-icon">
                            <i class="fas fa-play"></i>
                        </div>
                        <div class="video-duration">42:30</div>
                    </div>
                    <div class="card-body">
                        <h5 class="video-title">Personal Murajaah Guidance: Your Revision of Juz' 28</h5>
                        <div class="d-flex">
                            <span class="tag">Murajaah Al-Quraan</span>
                            <span class="tag">Workshop</span>
                        </div>
                        <div class="video-meta mt-2">
                            <div class="video-teacher">
                                <img src="https://via.placeholder.com/50" class="teacher-avatar">
                                <span>Ustazah Farah</span>
                            </div>
                            <div class="video-date">
                                <i class="far fa-calendar-alt mr-1"></i>25 Apr 2025
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Video 7 (With Icon) -->
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="video-card">
                    <div class="video-thumbnail">
                        <div class="video-thumbnail-icon">
                            <i class="fas fa-volume-up"></i>
                        </div>
                        <div class="play-icon">
                            <i class="fas fa-play"></i>
                        </div>
                        <div class="video-duration">29:45</div>
                    </div>
                    <div class="card-body">
                        <h5 class="video-title">Tasmik Assessment #5: Surah Al-Mulk Recitation</h5>
                        <div class="d-flex">
                            <span class="tag">Tasmik</span>
                            <span class="tag">Rhythm</span>
                        </div>
                        <div class="video-meta mt-2">
                            <div class="video-teacher">
                                <img src="https://via.placeholder.com/50" class="teacher-avatar">
                                <span>Ustaz Hassan</span>
                            </div>
                            <div class="video-date">
                                <i class="far fa-calendar-alt mr-1"></i>20 Apr 2025
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Video 8 (With Image) -->
            <div class="col-xl-3 col-lg-4 col-md-6">
                <div class="video-card">
                    <div class="video-thumbnail">
                        <img src="https://via.placeholder.com/640x360/673AB7/FFFFFF?text=Murajaah+Special" alt="Murajaah Special">
                        <div class="play-icon">
                            <i class="fas fa-play"></i>
                        </div>
                        <div class="video-duration">1:05:15</div>
                    </div>
                    <div class="card-body">
                        <h5 class="video-title">Pre-Ramadan Preparation: Taraweeh Recitation Practice</h5>
                        <div class="d-flex">
                            <span class="tag">Murajaah Al-Quraan</span>
                            <span class="tag">Ramadan</span>
                        </div>
                        <div class="video-meta mt-2">
                            <div class="video-teacher">
                                <img src="https://via.placeholder.com/50" class="teacher-avatar">
                                <span>Ustaz Yusuf</span>
                            </div>
                            <div class="video-date">
                                <i class="far fa-calendar-alt mr-1"></i>15 Apr 2025
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Pagination -->
        <nav aria-label="Page navigation">
            <ul class="pagination justify-content-center mt-4">
                <li class="page-item disabled">
                    <a class="page-link" href="#" tabindex="-1">Previous</a>
                </li>
                <li class="page-item active"><a class="page-link" href="#">1</a></li>
                <li class="page-item"><a class="page-link" href="#">2</a></li>
                <li class="page-item"><a class="page-link" href="#">3</a></li>
                <li class="page-item">
                    <a class="page-link" href="#">Next</a>
                </li>
            </ul>
        </nav>
    </div>
</div>

<script>
    $(document).ready(function() {
        // Filter functionality (just for demonstration)
        $('.filter-badge').click(function() {
            $('.filter-badge').removeClass('active');
            $(this).addClass('active');
        });
        
        // Video card click (just for demonstration)
        $('.video-card').click(function() {
            // In a real implementation, this would open the video player or details page
            alert('This would open the video player in a real implementation.');
        });
    });
</script>

<?php include '../include/footer.php'; ?>