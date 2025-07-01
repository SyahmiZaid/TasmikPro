<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include the database connection file
require_once '../database/db_connection.php';

$error_message = "";
$success_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Existing PHP code remains unchanged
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
    <title>TasmikPro - Quran Learning Management System</title>
    <link rel="stylesheet" href="style.css" />
    <!-- Add Google Fonts for Arabic text -->
    <link href="https://fonts.googleapis.com/css2?family=Amiri&family=Scheherazade+New&display=swap" rel="stylesheet">
    <!-- Add Font Awesome for Islamic icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Add custom Islamic style -->
    <style>
        :root {
            --primary-color: #0a6e31; /* Islamic green */
            --secondary-color: #076924;
            --accent-color: #c59d5f; /* Gold accent */
            --bg-color: #f8f5ee;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--bg-color);
            background-image: url('../assets/img/islamic-pattern-bg.png');
            background-blend-mode: overlay;
        }

        .box {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }

        .inner-box {
            background-color: white;
        }

        .logo {
            display: flex;
            align-items: center;
        }

        .logo img {
            width: 40px;
            margin-right: 10px;
        }

        .heading h2 {
            color: var(--primary-color);
            font-weight: 600;
        }

        .arabic-text {
            font-family: 'Scheherazade New', serif;
            font-size: 1.5em;
            color: var(--accent-color);
            text-align: center;
            margin-bottom: 20px;
        }

        .arabic-quote {
            font-family: 'Amiri', serif;
            font-size: 1.1em;
            color: #555;
            text-align: center;
            margin: 15px 0;
            padding: 10px;
            border-left: 3px solid var(--accent-color);
            background-color: #f9f9f9;
        }

        .sign-btn {
            background-color: var(--primary-color);
            color: #fff;
            border: none;
            padding: 12px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }

        .sign-btn:hover {
            background-color: var(--secondary-color);
            transform: translateY(-3px);
        }

        .carousel {
            background: linear-gradient(to right, #0a6e31, #144e38);
        }

        .text-group h2 {
            color: #fff;
            font-size: 1.8rem;
            font-weight: 600;
        }

        .text-group h2 span {
            color: var(--accent-color);
        }

        .islamic-card {
            position: relative;
            overflow: hidden;
            border-radius: 10px;
            padding: 20px;
            background-color: rgba(255, 255, 255, 0.9);
            margin-bottom: 20px;
        }

        .islamic-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('../assets/img/islamic-pattern-subtle.png');
            background-size: cover;
            opacity: 0.1;
            z-index: -1;
        }

        .greeting {
            font-weight: 500;
            color: var(--primary-color);
            text-align: center;
            margin-bottom: 15px;
        }

        .input-wrap {
            position: relative;
            margin-bottom: 20px;
        }

        .input-field {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 12px 15px;
            background-color: #f9f9f9;
            transition: all 0.3s;
        }

        .input-field:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(10, 110, 49, 0.2);
        }
    </style>
</head>
<body>
    <main>
        <div class="box">
            <div class="inner-box">
                <div class="forms-wrap">
                    <form action="index.php" method="POST" autocomplete="off" class="sign-in-form">
                        <div class="logo">
                            <img src="../assets/img/quran-icon.png" alt="TasmikPro" />
                            <h4>TasmikPro</h4>
                        </div>

                        <div class="heading">
                            <h5 class="greeting">Assalamu Alaikum (Peace be upon you)</h5>
                            <div class="arabic-text">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
                            <h2>Welcome Back</h2>
                            <h6>Not registered yet?</h6>
                            <a href="#" class="toggle">Sign up</a>
                        </div>

                        <div class="actual-form islamic-card">
                            <?php if (!empty($error_message)) { echo "<p style='color: red;'>$error_message</p>"; } ?>
                            <div class="input-wrap">
                                <input type="email" name="email" class="input-field" autocomplete="off" required />
                                <label>Email</label>
                            </div>

                            <div class="input-wrap">
                                <input type="password" name="password" class="input-field" autocomplete="off" required />
                                <label>Password</label>
                            </div>

                            <input type="submit" name="signin" value="Sign In" class="sign-btn" />

                            <div class="arabic-quote">
                                "Seeking knowledge is an obligation upon every Muslim." - Prophet Muhammad ﷺ
                            </div>

                            <p class="text">
                                Forgotten your password or your login details?
                                <a href="#">Get help</a> signing in
                            </p>
                        </div>
                    </form>

                    <form action="index.php" method="POST" autocomplete="off" class="sign-up-form">
                        <div class="logo">
                            <img src="../assets/img/quran-icon.png" alt="TasmikPro" />
                            <h4>TasmikPro</h4>
                        </div>

                        <div class="heading">
                            <h5 class="greeting">Assalamu Alaikum (Peace be upon you)</h5>
                            <div class="arabic-text">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
                            <h2>Join Our Quran Community</h2>
                            <h6>Already have an account?</h6>
                            <a href="#" class="toggle">Sign in</a>
                        </div>

                        <div class="actual-form islamic-card">
                            <?php if (!empty($error_message)) { echo "<p style='color: red;'>$error_message</p>"; } ?>
                            <?php if (!empty($success_message)) { echo "<p style='color: green;'>$success_message</p>"; } ?>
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

                            <div class="arabic-quote">
                                "The best among you are those who learn the Quran and teach it." - Prophet Muhammad ﷺ
                            </div>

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
                        <img src="../assets/img/quran-study.jpg" class="image img-1 show" alt="Quran Study" />
                        <img src="../assets/img/mosque-education.jpg" class="image img-2" alt="Islamic Education" />
                        <img src="../assets/img/quran-memorization.jpg" class="image img-3" alt="Quran Memorization" />
                    </div>

                    <div class="text-slider">
                        <div class="text-wrap">
                            <div class="text-group">
                                <h2><span>Learn</span> the Quran with tajweed</h2>
                                <h2><span>Memorize</span> surahs systematically</h2>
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
</body>
</html>