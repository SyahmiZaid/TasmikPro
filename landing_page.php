<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TasmikPro - Innovation Digital Solution for Quran Tasmik Monitoring</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Arabic+Typesetting&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2563EB;
            --secondary-color: #1E40AF;
            --accent-color: #3B82F6;
            --text-dark: #1E293B;
            --text-light: #64748B;
            --gradient-primary: linear-gradient(135deg, #2563EB 0%, #1E40AF 100%);
            --gradient-accent: linear-gradient(135deg, #3B82F6 0%, #60A5FA 100%);
            --shadow-soft: 0 10px 40px rgba(37, 99, 235, 0.1);
            --shadow-hover: 0 20px 60px rgba(37, 99, 235, 0.2);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
            color: var(--text-dark);
            overflow-x: hidden;
        }

        .arabic-text {
            font-family: 'Arabic Typesetting', serif;
            font-size: 1.2em;
        }

        /* Navigation */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .nav-link {
            font-weight: 500;
            color: var(--text-dark) !important;
            transition: color 0.3s ease;
            position: relative;
        }

        .nav-link:hover {
            color: var(--primary-color) !important;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 50%;
            width: 0;
            height: 2px;
            background: var(--gradient-primary);
            transition: all 0.3s ease;
            transform: translateX(-50%);
        }

        .nav-link:hover::after {
            width: 80%;
        }

        /* Hero Section */
        .hero {
            background: var(--gradient-primary);
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,138.7C960,139,1056,117,1152,106.7C1248,96,1344,96,1392,96L1440,96L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom;
            background-size: cover;
        }

        .hero-content {
            position: relative;
            z-index: 2;
        }

        .hero h1 {
            font-size: 3.5rem;
            font-weight: 700;
            color: white;
            margin-bottom: 1.5rem;
            line-height: 1.2;
            text-shadow: 0 2px 10px rgba(0,0,0,0.3);
        }

        .hero .lead {
            font-size: 1.3rem;
            color: rgba(255,255,255,0.9);
            margin-bottom: 2rem;
            max-width: 600px;
        }

        .btn-primary-custom {
            background: var(--gradient-accent);
            border: none;
            padding: 15px 35px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 50px;
            color: white;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-soft);
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary-custom:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
            color: white;
        }

        .btn-outline-custom {
            border: 2px solid white;
            color: white;
            padding: 15px 35px;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 50px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            margin-left: 1rem;
        }

        .btn-outline-custom:hover {
            background: white;
            color: var(--primary-color);
            transform: translateY(-3px);
        }

        /* Hero Animation */
        .hero-image {
            position: relative;
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }

        /* Features Section */
        .features {
            padding: 100px 0;
            background: #f8f9fa;
        }

        .section-title {
            text-align: center;
            margin-bottom: 4rem;
        }

        .section-title h2 {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 1rem;
        }

        .section-title p {
            font-size: 1.2rem;
            color: var(--text-light);
            max-width: 600px;
            margin: 0 auto;
        }

        .feature-card {
            background: white;
            padding: 3rem 2rem;
            border-radius: 20px;
            box-shadow: var(--shadow-soft);
            transition: all 0.3s ease;
            height: 100%;
            border: none;
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-hover);
        }

        .feature-icon {
            width: 80px;
            height: 80px;
            background: var(--gradient-primary);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            color: white;
            font-size: 2rem;
        }

        .feature-card h4 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 1rem;
            text-align: center;
        }

        .feature-card p {
            color: var(--text-light);
            text-align: center;
            line-height: 1.7;
        }

        /* Technology Stack */
        .tech-stack {
            padding: 100px 0;
            background: white;
        }

        .tech-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
        }

        .tech-item {
            text-align: center;
            padding: 2rem 1rem;
            border-radius: 15px;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }

        .tech-item:hover {
            background: var(--gradient-primary);
            color: white;
            transform: translateY(-5px);
        }

        .tech-item i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--primary-color);
        }

        .tech-item:hover i {
            color: white;
        }

        .tech-item h5 {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        /* User Roles */
        .user-roles {
            padding: 100px 0;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }

        .role-card {
            background: white;
            padding: 2.5rem;
            border-radius: 20px;
            box-shadow: var(--shadow-soft);
            transition: all 0.3s ease;
            text-align: center;
            height: 100%;
        }

        .role-card:hover {
            transform: translateY(-10px);
        }

        .role-avatar {
            width: 100px;
            height: 100px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            font-size: 2.5rem;
            color: white;
        }

        /* Statistics */
        .stats {
            padding: 80px 0;
            background: var(--gradient-primary);
            color: white;
        }

        .stat-item {
            text-align: center;
            padding: 2rem 1rem;
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 700;
            display: block;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        /* CTA Section */
        .cta {
            padding: 100px 0;
            background: linear-gradient(135deg, #1E40AF 0%, #2563EB 100%);
            color: white;
            text-align: center;
        }

        .cta h2 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
        }

        .cta p {
            font-size: 1.2rem;
            margin-bottom: 2.5rem;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Footer */
        .footer {
            background: #1a1a1a;
            color: white;
            padding: 50px 0 20px;
        }

        .footer h5 {
            color: var(--accent-color);
            font-weight: 600;
            margin-bottom: 1.5rem;
        }

        .footer a {
            color: #ccc;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .footer a:hover {
            color: var(--accent-color);
        }

        .footer-bottom {
            border-top: 1px solid #333;
            margin-top: 3rem;
            padding-top: 2rem;
            text-align: center;
            color: #999;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2.5rem;
            }
            
            .hero .lead {
                font-size: 1.1rem;
            }
            
            .btn-outline-custom {
                margin-left: 0;
                margin-top: 1rem;
            }
            
            .section-title h2 {
                font-size: 2rem;
            }
            
            .tech-grid {
                grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
                gap: 1rem;
            }
        }

        /* Animations */
        .fade-in {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.6s ease;
        }

        .fade-in.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* Loading Animation */
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="#home">
                <i class="fas fa-mosque me-2"></i>TasmikPro
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#home">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#features">Features</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#technology">Technology</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#users">Users</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#contact">Contact</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <div class="hero-content fade-in">
                        <h1>TasmikPro</h1>
                        <p class="lead">Innovation Digital Solution for Efficient Quran Tasmik Monitoring System</p>
                        <p class="text-white-50 mb-4">
                            <span class="arabic-text">بسم الله الرحمن الرحيم</span><br>
                            Streamline Quran recitation monitoring with our comprehensive digital platform designed for Islamic educational institutions.
                        </p>
                        <div class="hero-buttons">
                            <a href="#demo" class="btn-primary-custom">
                                <i class="fas fa-play me-2"></i>View Demo
                            </a>
                            <a href="#features" class="btn-outline-custom">
                                <i class="fas fa-info-circle me-2"></i>Learn More
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="hero-image text-center">
                        <div class="d-inline-block p-4 bg-white bg-opacity-10 rounded-4">
                            <i class="fas fa-quran-quran text-white" style="font-size: 8rem;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section class="stats">
        <div class="container">
            <div class="row">
                <div class="col-md-3">
                    <div class="stat-item fade-in">
                        <span class="stat-number">4</span>
                        <span class="stat-label">User Roles</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-item fade-in">
                        <span class="stat-number">18+</span>
                        <span class="stat-label">Core Features</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-item fade-in">
                        <span class="stat-number">100%</span>
                        <span class="stat-label">Digital Tracking</span>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-item fade-in">
                        <span class="stat-number">24/7</span>
                        <span class="stat-label">Accessibility</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="features">
        <div class="container">
            <div class="section-title fade-in">
                <h2>Comprehensive Features</h2>
                <p>Discover the powerful capabilities that make TasmikPro the ideal solution for Quran recitation monitoring</p>
            </div>
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card fade-in">
                        <div class="feature-icon">
                            <i class="fas fa-upload"></i>
                        </div>
                        <h4>Tasmik Submission</h4>
                        <p>Students can easily submit their daily Quran recitation records with detailed progress tracking and instant verification status.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card fade-in">
                        <div class="feature-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h4>Teacher Verification</h4>
                        <p>Teachers can efficiently review, verify, and provide constructive feedback on student submissions with comprehensive monitoring tools.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card fade-in">
                        <div class="feature-icon">
                            <i class="fas fa-video"></i>
                        </div>
                        <h4>Live Conference</h4>
                        <p>Conduct real-time recitation verification sessions with integrated Zoom API for remote learning and assessment.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card fade-in">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h4>Progress Analytics</h4>
                        <p>Comprehensive analytics dashboard showing detailed progress reports, achievements, and performance insights for all users.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card fade-in">
                        <div class="feature-icon">
                            <i class="fas fa-folder-open"></i>
                        </div>
                        <h4>Document Management</h4>
                        <p>Centralized document repository for study materials, notes, past papers, and educational resources with secure access control.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card fade-in">
                        <div class="feature-icon">
                            <i class="fas fa-bell"></i>
                        </div>
                        <h4>Smart Notifications</h4>
                        <p>Automated notification system for submission reminders, feedback updates, announcements, and important deadlines.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Technology Stack -->
    <section id="technology" class="tech-stack">
        <div class="container">
            <div class="section-title fade-in">
                <h2>Built with Modern Technology</h2>
                <p>Leveraging cutting-edge technologies to deliver a robust, scalable, and user-friendly platform</p>
            </div>
            <div class="tech-grid">
                <div class="tech-item fade-in">
                    <i class="fab fa-php"></i>
                    <h5>PHP</h5>
                    <p>Backend Logic</p>
                </div>
                <div class="tech-item fade-in">
                    <i class="fas fa-database"></i>
                    <h5>MySQL</h5>
                    <p>Database</p>
                </div>
                <div class="tech-item fade-in">
                    <i class="fab fa-js-square"></i>
                    <h5>JavaScript</h5>
                    <p>Frontend</p>
                </div>
                <div class="tech-item fade-in">
                    <i class="fab fa-bootstrap"></i>
                    <h5>Bootstrap</h5>
                    <p>UI Framework</p>
                </div>
                <div class="tech-item fade-in">
                    <i class="fas fa-video"></i>
                    <h5>Zoom API</h5>
                    <p>Live Conference</p>
                </div>
                <div class="tech-item fade-in">
                    <i class="fas fa-mobile-alt"></i>
                    <h5>Responsive</h5>
                    <p>Mobile Ready</p>
                </div>
            </div>
        </div>
    </section>

    <!-- User Roles -->
    <section id="users" class="user-roles">
        <div class="container">
            <div class="section-title fade-in">
                <h2>Designed for Every User</h2>
                <p>Tailored interfaces and features for students, teachers, parents, and administrators</p>
            </div>
            <div class="row g-4">
                <div class="col-lg-3 col-md-6">
                    <div class="role-card fade-in">
                        <div class="role-avatar">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <h4>Students</h4>
                        <p>Submit recitations, track progress, access materials, and receive feedback in real-time.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="role-card fade-in">
                        <div class="role-avatar">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <h4>Teachers</h4>
                        <p>Verify submissions, conduct live sessions, provide feedback, and monitor student progress.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="role-card fade-in">
                        <div class="role-avatar">
                            <i class="fas fa-users"></i>
                        </div>
                        <h4>Parents</h4>
                        <p>Monitor children's progress, view feedback, and stay updated with their learning journey.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="role-card fade-in">
                        <div class="role-avatar">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <h4>Administrators</h4>
                        <p>Manage users, oversee system operations, generate reports, and configure settings.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section id="contact" class="cta">
        <div class="container">
            <div class="fade-in">
                <h2>Ready to Transform Your Institution?</h2>
                <p>Join the digital revolution in Islamic education with TasmikPro. Experience seamless Quran recitation monitoring and enhance your educational processes.</p>
                <div class="mb-4">
                    <p class="lead text-white-50">
                        <i class="fas fa-university me-2"></i>
                        Developed for Sekolah Menengah Kebangsaan Agama Maahad Muar<br>
                        <i class="fas fa-user me-2"></i>
                        By Muhammad Syahmi bin Mohamad Zaid
                    </p>
                </div>
                <a href="mailto:syahmi@tasmikpro.com" class="btn-primary-custom me-3">
                    <i class="fas fa-envelope me-2"></i>Contact Us
                </a>
                <a href="#demo" class="btn-outline-custom">
                    <i class="fas fa-play me-2"></i>Request Demo
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4">
                    <h5><i class="fas fa-mosque me-2"></i>TasmikPro</h5>
                    <p>Innovation Digital Solution for Efficient Quran Tasmik Monitoring System, designed to modernize Islamic education through technology.</p>
                    <div class="social-links">
                        <a href="#" class="me-3"><i class="fab fa-facebook"></i></a>
                        <a href="#" class="me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="me-3"><i class="fab fa-linkedin"></i></a>
                        <a href="#"><i class="fab fa-github"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6">
                    <h5>Features</h5>
                    <ul class="list-unstyled">
                        <li><a href="#features">Tasmik Submission</a></li>
                        <li><a href="#features">Teacher Verification</a></li>
                        <li><a href="#features">Live Conference</a></li>
                        <li><a href="#features">Progress Tracking</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-6">
                    <h5>Technology</h5>
                    <ul class="list-unstyled">
                        <li><a href="#technology">PHP & MySQL</a></li>
                        <li><a href="#technology">JavaScript</a></li>
                        <li><a href="#technology">Bootstrap</a></li>
                        <li><a href="#technology">Zoom API</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-6">
                    <h5>Users</h5>
                    <ul class="list-unstyled">
                        <li><a href="#users">Students</a></li>
                        <li><a href="#users">Teachers</a></li>
                        <li><a href="#users">Parents</a></li>
                        <li><a href="#users">Administrators</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 col-md-6">
                    <h5>Contact</h5>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-envelope me-2"></i>info@tasmikpro.com</li>
                        <li><i class="fas fa-phone me-2"></i>+60 19-997 8170</li>
                        <li><i class="fas fa-map-marker-alt me-2"></i>Muar, Johor</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2025 TasmikPro. All rights reserved. | Developed by Muhammad Syahmi bin Mohamad Zaid</p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Fade in animation on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                }
            });
        }, observerOptions);

        document.querySelectorAll('.fade-in').forEach(el => {
            observer.observe(el);
        });

        // Navbar background on scroll
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.style.background = 'rgba(255, 255, 255, 0.98)';
            } else {
                navbar.style.background = 'rgba(255, 255, 255, 0.95)';
            }
        });

        // Counter animation for statistics
        function animateCounters() {
            const counters = document.querySelectorAll('.stat-number');
            counters.forEach(counter => {
                const target = counter.textContent;
                const isPercent = target.includes('%');
                const isPlus = target.includes('+');
                const isSlash = target.includes('/');
                
                let finalValue = parseInt(target);
                if (isNaN(finalValue)) return;
                
                let current = 0;
                const increment = finalValue / 50;
                
                const timer = setInterval(() => {
                    current += increment;
                    if (current >= finalValue) {
                        current = finalValue;
                        clearInterval(timer);
                    }
                    
                    let displayValue = Math.floor(current);
                    if (isPercent) displayValue += '%';
                    if (isPlus) displayValue += '+';
                    if (isSlash) displayValue = current.toFixed(0) + '/7';
                    
                    counter.textContent = displayValue;
                }, 50);
            });
        }

        // Trigger counter animation when stats section is visible
        const statsObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animateCounters();
                    statsObserver.unobserve(entry.target);
                }
            });
        });

        const statsSection = document.querySelector('.stats');
        if (statsSection) {
            statsObserver.observe(statsSection);
        }

        // Add loading states to buttons
        document.querySelectorAll('.btn-primary-custom, .btn-outline-custom').forEach(btn => {
            btn.addEventListener('click', function(e) {
                if (this.getAttribute('href') === '#demo') {
                    e.preventDefault();
                    const originalText = this.innerHTML;
                    this.innerHTML = '<span class="loading-spinner me-2"></span>Loading Demo...';
                    this.style.pointerEvents = 'none';
                    
                    setTimeout(() => {
                        this.innerHTML = originalText;
                        this.style.pointerEvents = 'auto';
                        alert('Demo functionality will be available soon. Please contact us for a live demonstration.');
                    }, 2000);
                }
            });
        });
    </script>
</body>
</html>