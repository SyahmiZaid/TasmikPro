<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include the database connection file
require_once '../database/db_connection.php';

$error_message = "";
$success_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['signin'])) {
        // Sign-in form submission
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);

        // Prepare and execute MySQLi query
        $stmt = $conn->prepare("SELECT u.userid, u.email, u.password, u.role, s.halaqahid AS student_halaqahid, t.halaqahid AS teacher_halaqahid 
                                FROM users u 
                                LEFT JOIN student s ON u.userid = s.userid 
                                LEFT JOIN teacher t ON u.userid = t.userid 
                                WHERE u.email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        // Verify password and set session if successful
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['userid'] = $user['userid'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            // Store halaqahid in session if the user is a student or teacher
            if ($user['role'] == 'student') {
                $_SESSION['halaqahid'] = $user['student_halaqahid'];
            } elseif ($user['role'] == 'teacher') {
                $_SESSION['halaqahid'] = $user['teacher_halaqahid'];
            }

            // Redirect to respective index.php based on role
            switch ($user['role']) {
                case 'admin':
                    header("Location: ../admin/index.php");
                    break;
                case 'teacher':
                    header("Location: ../teacher/index.php");
                    break;
                case 'student':
                    header("Location: ../student/index.php");
                    break;
                case 'parent':
                    header("Location: ../parent/index.php");
                    break;
                default:
                    header("Location: ../index.php");
                    break;
            }
            exit();
        } else {
            $error_message = "Invalid email or password.";
        }

        $stmt->close();
    } elseif (isset($_POST['signup'])) {
        // Sign-up form submission
        $firstname = trim($_POST['firstname']);
        $lastname = trim($_POST['lastname']);
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);
        $confirm_password = trim($_POST['confirm_password']);
        $contact = trim($_POST['contact']);

        // Validate input
        if (empty($firstname) || empty($lastname) || empty($email) || empty($password) || empty($confirm_password) || empty($contact)) {
            $error_message = "All fields are required.";
        } elseif ($password !== $confirm_password) {
            $error_message = "Passwords do not match.";
        } else {
            // Check if email already exists
            $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $error_message = "Email already exists.";
            } else {
                // Hash the password
                $password_hash = password_hash($password, PASSWORD_BCRYPT);

                // Generate unique user ID
                $prefix = "USR";
                $date = date("ymd"); // Use 'ymd' to get last two digits of the year
                $stmt = $conn->prepare("SELECT COUNT(*) AS user_count FROM users");
                $stmt->execute();
                $stmt->bind_result($user_count);
                $stmt->fetch();
                $stmt->close();
                $user_count++;
                $userid = $prefix . str_pad($user_count, 2, '0', STR_PAD_LEFT) . $date;

                // Set role and created_at
                $role = "Parent";
                $created_at = date("Y-m-d H:i:s");

                // Prepare SQL to insert data into users table
                $stmt = $conn->prepare("INSERT INTO users (userid, email, password, role, firstname, lastname, createdat) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssssss", $userid, $email, $password_hash, $role, $firstname, $lastname, $created_at);

                if ($stmt->execute()) {
                    // Generate unique parent ID
                    $parent_prefix = "PAR";
                    $stmt = $conn->prepare("SELECT COUNT(*) AS parent_count FROM parent");
                    $stmt->execute();
                    $stmt->bind_result($parent_count);
                    $stmt->fetch();
                    $stmt->close();
                    $parent_count++;
                    $parent_id = $parent_prefix . str_pad($parent_count, 2, '0', STR_PAD_LEFT) . $date;

                    // Prepare SQL to insert data into parent table
                    $stmt_parent = $conn->prepare("INSERT INTO parent (parentid, userid, contact) VALUES (?, ?, ?)");
                    $stmt_parent->bind_param("sss", $parent_id, $userid, $contact);

                    if ($stmt_parent->execute()) {
                        $success_message = "Registration successful. <a href='signin.php'>Login here</a>.";
                    } else {
                        $error_message = "Error: " . $stmt_parent->error;
                    }

                    $stmt_parent->close();
                } else {
                    $error_message = "Error: " . $stmt->error;
                }
            }
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Sign in & Sign up Form</title>
    <link rel="stylesheet" href="style.css" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>

<body>
    <!-- Floating Header -->
    <header class="floating-header">
        <div class="header-container">
            <a href="/index.php" class="logo-container">
                <div class="tasmikpro-logo-icon">
                    <i class="fas fa-book-open"></i>
                    <i class="fas fa-chevron-up"></i>
                </div>
                <h4>TasmikPro</h4>
            </a>
            <nav class="header-nav">
                <a href="/index.php">Home</a>
                <a href="#" class="active">Sign In</a>
                <a href="#">Help</a>
            </nav>
        </div>
    </header>

    <div class="skeleton-loader">
        <div class="skeleton-content">
            <div class="skeleton-logo">
                <div class="book-icon-skeleton">
                    <i class="fas fa-book-open"></i>
                    <i class="fas fa-chevron-up"></i>
                </div>
                <h2>TasmikPro</h2>
            </div>
            <div class="skeleton-form">
                <div class="skeleton-input"></div>
                <div class="skeleton-input"></div>
                <div class="skeleton-button"></div>
            </div>
            <div class="skeleton-text"></div>
        </div>
        <div class="loader-spinner"></div>
    </div>

    <style>
        /* Root Variables to Match Landing Page */
        :root {
            --islamic-primary: #048060;
            --islamic-secondary: #0ea974;
            --islamic-dark: #036747;
            --islamic-light: #27bb85;
            --accent-green: #57d4a7;
            --accent-emerald: #90e0be;
            --text-dark: #0f172a;
            --text-light: #64748b;
            --text-muted: #94a3b8;
            --bg-light: #f0fdf4;
            --bg-white: #ffffff;
            --gradient-primary: linear-gradient(135deg, #048060 0%, #0ea974 50%, #27bb85 100%);
            --gradient-accent: linear-gradient(135deg, #57d4a7 0%, #90e0be 100%);
            --gradient-dark: linear-gradient(135deg, #0f172a 0%, #036747 100%);
            --shadow-sm: 0 4px 20px rgba(4, 128, 96, 0.08);
            --shadow-md: 0 10px 40px rgba(4, 128, 96, 0.12);
            --shadow-lg: 0 25px 60px rgba(4, 128, 96, 0.16);
            --border-radius: 16px;
            --border-radius-lg: 24px;

            /* For backward compatibility */
            --primary-color: var(--islamic-primary);
            --text-color: var(--text-dark);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            line-height: 1.7;
            color: var(--text-dark);
            overflow-x: hidden;
            background-color: var(--bg-white);
        }

        .font-poppins {
            font-family: 'Poppins', sans-serif;
        }

        /* Floating Header Styles */
        .floating-header {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            width: 90%;
            max-width: 1200px;
            z-index: 1000;
            background-color: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
            padding: 0.8rem 2rem;
            border-radius: 50px;
            transition: all 0.3s ease;
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo-container {
            display: flex;
            align-items: center;
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            text-decoration: none;
            border-bottom: none;
        }

        /* TasmikPro Logo Styling */
        .tasmikpro-logo-icon {
            position: relative;
            display: inline-block;
            margin-right: 0.5rem;
        }

        .tasmikpro-logo-icon .fa-book-open {
            font-size: 1.5rem;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .tasmikpro-logo-icon .fa-chevron-up {
            position: absolute;
            bottom: 0px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 0.6rem;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .logo-container h4 {
            margin-bottom: 0;
            font-family: 'Poppins', sans-serif;
            /* Explicitly set font family */
            font-weight: 500;
            /* Ensure proper font weight */
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 1.6rem;
            border-bottom: none;
            text-decoration: none;
            letter-spacing: -0.01em;
            /* Subtle letter spacing adjustment */
        }

        .header-nav {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .header-nav a {
            color: var(--text-dark);
            text-decoration: none;
            font-size: 1.05rem;
            font-weight: 500;
            position: relative;
            transition: color 0.3s;
            padding: 0.2rem 0;
        }

        .header-nav a:hover {
            color: var(--islamic-primary);
        }

        .header-nav a.active {
            color: var(--islamic-primary);
        }

        .header-nav a.active::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 100%;
            height: 3px;
            background-color: var(--islamic-primary);
            border-radius: 3px;
        }

        /* Add padding to main for floating header */
        main {
            padding-top: 6rem;
            /* Increased padding for floating header */
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .floating-header {
                top: 10px;
                width: 94%;
                padding: 0.8rem 1.5rem;
            }

            .header-nav {
                gap: 1rem;
            }

            .logo-container span {
                display: none;
            }
        }

        /* Additional responsive adjustments for smaller screens */
        @media (max-width: 480px) {
            .floating-header {
                padding: 0.8rem 1rem;
            }

            .header-nav {
                gap: 0.8rem;
            }

            .header-nav a {
                font-size: 0.85rem;
            }
        }

        /* Skeleton Loader Styles */
        .skeleton-loader {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            transition: opacity 0.5s ease-in-out, visibility 0.5s ease-in-out;
        }

        .skeleton-content {
            width: 80%;
            max-width: 500px;
            text-align: center;
        }

        .book-icon-skeleton {
            position: relative;
            display: inline-block;
            margin-bottom: 0.5rem;
        }

        .book-icon-skeleton .fa-book-open {
            font-size: 4rem;
            color: var(--islamic-primary);
        }

        .book-icon-skeleton .fa-chevron-up {
            position: absolute;
            bottom: -5px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 1.2rem;
            color: var(--islamic-primary);
        }

        .skeleton-logo {
            margin-bottom: 2rem;
            color: var(--islamic-primary);
            animation: pulse 1.5s infinite;
            text-align: center;
        }

        .skeleton-logo i {
            font-size: 4rem;
            margin-bottom: 1rem;
        }

        .skeleton-logo h2 {
            font-size: 2rem;
            font-weight: bold;
            margin-top: 0.5rem;
        }

        .skeleton-form {
            width: 100%;
            margin: 0 auto;
        }

        .skeleton-input {
            height: 50px;
            background: linear-gradient(90deg, #f0f0f0, #e0e0e0, #f0f0f0);
            background-size: 200% 100%;
            animation: shimmer 2s infinite;
            border-radius: 10px;
            margin-bottom: 1rem;
        }

        .skeleton-button {
            height: 50px;
            width: 100%;
            background: linear-gradient(90deg, #e9f5f0, #d5eae0, #e9f5f0);
            background-size: 200% 100%;
            animation: shimmer 2s infinite;
            border-radius: 10px;
            margin-top: 1.5rem;
            margin-bottom: 1.5rem;
        }

        .skeleton-text {
            height: 20px;
            width: 70%;
            margin: 0 auto;
            background: linear-gradient(90deg, #f0f0f0, #e0e0e0, #f0f0f0);
            background-size: 200% 100%;
            animation: shimmer 2s infinite;
            border-radius: 5px;
        }

        .loader-spinner {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 3px solid transparent;
            border-top-color: var(--islamic-primary);
            border-bottom-color: var(--islamic-primary);
            animation: spin 1s linear infinite;
            margin-top: 2rem;
        }

        @keyframes shimmer {
            0% {
                background-position: -200% 0;
            }

            100% {
                background-position: 200% 0;
            }
        }

        @keyframes pulse {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: 0.7;
            }
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        /* Hide skeleton when page is loaded */
        body.loaded .skeleton-loader {
            opacity: 0;
            visibility: hidden;
        }
    </style>

    <main>
        <div class="box">
            <div class="inner-box">
                <div class="forms-wrap">
                    <form action="index.php" method="POST" autocomplete="off" class="sign-in-form">
                        <div class="heading">
                            <div class="arabic-text">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
                            <h2>Welcome Back</h2>
                            <h6>Not registered yet?</h6>
                            <a href="#" class="toggle">Sign up</a>
                        </div>

                        <div class="actual-form">
                            <?php if (!empty($error_message)) {
                                echo "<p style='color: red;'>$error_message</p>";
                            } ?>
                            <div class="input-wrap">
                                <input type="email" name="email" class="input-field" autocomplete="off" required />
                                <label>Email</label>
                            </div>

                            <div class="input-wrap">
                                <input type="password" name="password" class="input-field" autocomplete="off" required />
                                <label>Password</label>
                            </div>

                            <input type="submit" name="signin" value="Sign In" class="sign-btn" />

                            <p class="text">
                                Forgotten your password or your login details?
                                <a href="#">Get help</a> signing in
                            </p>
                        </div>
                    </form>

                    <form action="index.php" method="POST" autocomplete="off" class="sign-up-form">
                        <div class="heading">
                            <h2>Get Started</h2>
                            <h6>Already have an account?</h6>
                            <a href="#" class="toggle">Sign in</a>
                        </div>

                        <div class="actual-form">
                            <?php if (!empty($error_message)) {
                                echo "<p style='color: red;'>$error_message</p>";
                            } ?>
                            <?php if (!empty($success_message)) {
                                echo "<p style='color: green;'>$success_message</p>";
                            } ?>
                            <div class="input-wrap-container">
                                <div class="input-wrap">
                                    <input type="text" name="firstname" class="input-field" autocomplete="off" required />
                                    <label>First Name</label>
                                </div>

                                <div class="input-wrap">
                                    <input type="text" name="lastname" class="input-field" autocomplete="off" required />
                                    <label>Last Name</label>
                                </div>
                            </div>

                            <div class="input-wrap">
                                <input type="email" name="email" class="input-field" autocomplete="off" required />
                                <label>Email</label>
                            </div>

                            <div class="input-wrap">
                                <input type="text" name="contact" class="input-field" autocomplete="off" required />
                                <label>Contact</label>
                            </div>

                            <div class="input-wrap">
                                <input type="password" name="password" class="input-field" autocomplete="off" required />
                                <label>Password</label>
                            </div>

                            <div class="input-wrap">
                                <input type="password" name="confirm_password" class="input-field" autocomplete="off" required />
                                <label>Confirm Password</label>
                            </div>

                            <input type="submit" name="signup" value="Sign Up" class="sign-btn" />

                            <p class="text">
                                By signing up, I agree to the
                                <a href="#">Terms of Services</a> and
                                <a href="#">Privacy Policy</a>
                            </p>
                        </div>
                    </form>
                </div>

                <div class="carousel">
                    <div class="images-wrapper">
                        <img src="../assets/img/carousel1.jpg" class="image img-1 show" alt="" />
                        <img src="../assets/img/carousel2.jpg" class="image img-2" alt="" />
                        <img src="../assets/img/carousel3.jpg" class="image img-3" alt="" />
                    </div>

                    <div class="text-slider">
                        <div class="text-wrap">
                            <div class="text-group">
                                <h2><span>Learn</span> the Quran with tajweed</h2>
                                <h2><span>Memorize</span> Surah systematically</h2>
                                <h2><span>Master</span> the art of recitation</h2>
                            </div>
                        </div>

                        <div class="bullets">
                            <span class="active" data-value="1"></span>
                            <span data-value="2"></span>
                            <span data-value="3"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Javascript file -->
    <script src="app.js"></script>
    <script>
        // Hide skeleton loader when page is fully loaded
        window.addEventListener('load', function() {
            setTimeout(function() {
                document.body.classList.add('loaded');
            }, 500); // Short delay for smoother transition
        });

        // Also hide if it's taking too long (fallback)
        setTimeout(function() {
            document.body.classList.add('loaded');
        }, 5000);

        // Enhanced floating header behavior (matching landing page)
        window.addEventListener('scroll', function() {
            const floatingHeader = document.querySelector('.floating-header');

            if (window.scrollY > 100) {
                floatingHeader.style.top = '10px';
                floatingHeader.style.background = 'rgba(255, 255, 255, 0.95)';
                floatingHeader.style.boxShadow = '0 10px 30px rgba(4, 128, 96, 0.15)';
            } else {
                floatingHeader.style.top = '20px';
                floatingHeader.style.background = 'rgba(255, 255, 255, 0.7)';
                floatingHeader.style.boxShadow = '0 10px 30px rgba(0, 0, 0, 0.05)';
            }
        });
    </script>
</body>

</html>