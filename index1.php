<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TasmikPro - Innovation Digital Solution for Quran Tasmik Monitoring</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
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
            /* This will remove the underline from the <a> tag */
            border-bottom: none;
            /* Ensure no border on the link itself */
        }

        .logo-container h4 {
            margin-bottom: 0;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 1.6rem;
            border-bottom: none;
            /* Remove any border if present */
            text-decoration: none;
            /* Remove any text decoration */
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

        .header-nav .btn-nav-cta {
            background: var(--gradient-primary);
            color: white;
            padding: 0.7rem 1.6rem;
            border-radius: 30px;
            font-weight: 600;
            box-shadow: 0 2px 6px rgba(4, 128, 96, 0.2);
            margin-left: 0.5rem;
        }

        .header-nav .btn-nav-cta:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
            color: white;
        }

        .toggle-menu {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--islamic-primary);
            cursor: pointer;
        }

        /* Modern Hero Section */
        .hero {
            background: var(--gradient-primary);
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
            padding-top: 20px;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 30% 20%, rgba(110, 231, 183, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 70% 80%, rgba(167, 243, 208, 0.2) 0%, transparent 50%);
        }

        .hero-pattern {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image:
                radial-gradient(circle at 25% 25%, rgba(255, 255, 255, 0.1) 2px, transparent 2px),
                radial-gradient(circle at 75% 75%, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 100px 100px, 50px 50px;
            animation: patternMove 20s linear infinite;
        }

        @keyframes patternMove {
            0% {
                transform: translate(0, 0);
            }

            100% {
                transform: translate(100px, 100px);
            }
        }

        .hero-content {
            position: relative;
            z-index: 2;
        }

        .hero h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 4rem;
            font-weight: 800;
            color: white;
            margin-bottom: 1.5rem;
            line-height: 1.1;
            letter-spacing: -2px;
        }

        .hero .lead {
            font-size: 1.4rem;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 2rem;
            max-width: 600px;
            font-weight: 400;
        }

        .hero-subtitle {
            color: rgba(255, 255, 255, 0.8);
            font-size: 1.1rem;
            margin-bottom: 3rem;
            font-weight: 300;
        }

        .btn-hero-primary {
            background: var(--gradient-accent);
            border: none;
            padding: 1rem 2.5rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: var(--border-radius);
            color: var(--islamic-dark);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: var(--shadow-md);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-hero-primary:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
            color: var(--islamic-dark);
        }

        .btn-hero-secondary {
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 1rem 2.5rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: var(--border-radius);
            transition: all 0.4s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-left: 1rem;
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.1);
        }

        .btn-hero-secondary:hover {
            background: white;
            color: var(--islamic-primary);
            transform: translateY(-4px);
            border-color: white;
        }

        /* Hero Illustration */
        .hero-visual {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .dashboard-mockup {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: var(--border-radius-lg);
            padding: 2rem;
            width: 100%;
            max-width: 500px;
            position: relative;
            animation: float 6s ease-in-out infinite;
        }

        .mockup-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .mockup-avatar {
            width: 40px;
            height: 40px;
            background: var(--gradient-accent);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
        }

        .mockup-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.1);
            padding: 1rem;
            border-radius: 12px;
            text-align: center;
        }

        .mockup-progress {
            background: rgba(255, 255, 255, 0.1);
            height: 8px;
            border-radius: 4px;
            margin: 0.5rem 0;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--gradient-accent);
            border-radius: 4px;
            animation: progressFill 3s ease-in-out infinite;
        }

        @keyframes progressFill {

            0%,
            100% {
                width: 60%;
            }

            50% {
                width: 85%;
            }
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0px) rotate(0deg);
            }

            50% {
                transform: translateY(-20px) rotate(1deg);
            }
        }

        /* TasmikPro Logo Styling */
        .tasmikpro-logo-icon {
            position: relative;
            display: inline-block;
            margin-right: 0.5rem;
        }

        .tasmikpro-logo-icon .fa-book-open {
            font-size: 1.5rem;
        }

        .tasmikpro-logo-icon .fa-chevron-up {
            position: absolute;
            bottom: 0px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 0.6rem;
        }

        /* For gradient colored text in navbar */
        .navbar-brand .tasmikpro-logo-icon i,
        .logo-container .tasmikpro-logo-icon i {
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* For white icons in footer */
        .footer .tasmikpro-logo-icon i {
            color: white;
        }

        /* Modern Statistics */
        .stats {
            padding: 5rem 0;
            background: var(--gradient-dark);
            color: white;
            position: relative;
        }

        .stats::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 20% 80%, rgba(110, 231, 183, 0.1) 0%, transparent 50%);
        }

        .stat-card-modern {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 2.5rem 2rem;
            border-radius: var(--border-radius);
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--gradient-accent);
        }

        .stat-card-modern:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.08);
        }

        .stat-number {
            font-family: 'Poppins', sans-serif;
            font-size: 3.5rem;
            font-weight: 800;
            display: block;
            margin-bottom: 0.5rem;
            background: var(--gradient-accent);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-label {
            font-size: 1.1rem;
            opacity: 0.9;
            font-weight: 500;
        }

        /* Modern Features Section */
        .features {
            padding: 8rem 0;
            background: var(--bg-light);
            position: relative;
        }

        .section-header {
            text-align: center;
            margin-bottom: 5rem;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }

        .section-subtitle {
            color: var(--islamic-primary);
            font-weight: 600;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 1rem;
        }

        .section-title {
            font-family: 'Poppins', sans-serif;
            font-size: 3rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 1.5rem;
            line-height: 1.2;
        }

        .section-description {
            font-size: 1.25rem;
            color: var(--text-light);
            line-height: 1.6;
        }

        .feature-card-modern {
            background: var(--bg-white);
            padding: 3rem 2.5rem;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-sm);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            height: 100%;
            border: 1px solid rgba(5, 150, 105, 0.05);
            position: relative;
            overflow: hidden;
        }

        .feature-card-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
            transform: scaleX(0);
            transition: transform 0.4s ease;
        }

        .feature-card-modern:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-lg);
        }

        .feature-card-modern:hover::before {
            transform: scaleX(1);
        }

        .feature-icon-modern {
            width: 80px;
            height: 80px;
            background: var(--gradient-primary);
            border-radius: var(--border-radius);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 2rem;
            color: white;
            font-size: 2rem;
            position: relative;
        }

        .feature-icon-modern::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 100px;
            height: 100px;
            background: var(--gradient-primary);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.1;
            z-index: -1;
        }

        .feature-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 1rem;
        }

        .feature-description {
            color: var(--text-light);
            line-height: 1.7;
            font-size: 1rem;
        }

        /* Technology Stack */
        .tech-stack {
            padding: 8rem 0;
            background: var(--bg-white);
        }

        .tech-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            margin-top: 4rem;
        }

        .tech-card {
            background: var(--bg-light);
            padding: 3rem 2rem;
            border-radius: var(--border-radius);
            text-align: center;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .tech-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(5, 150, 105, 0.1), transparent);
            transition: left 0.5s ease;
        }

        .tech-card:hover::before {
            left: 100%;
        }

        .tech-card:hover {
            border-color: var(--islamic-primary);
            transform: translateY(-5px);
            background: white;
            box-shadow: var(--shadow-md);
        }

        .tech-icon {
            font-size: 3.5rem;
            margin-bottom: 1.5rem;
            color: var(--islamic-primary);
            transition: all 0.3s ease;
        }

        .tech-card:hover .tech-icon {
            transform: scale(1.1);
        }

        .tech-name {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
        }

        .tech-role {
            color: var(--text-light);
            font-size: 0.95rem;
        }

        /* User Roles */
        .user-roles {
            padding: 8rem 0;
            background: linear-gradient(135deg, var(--bg-light) 0%, #dcfce7 100%);
        }

        .role-card-modern {
            background: var(--bg-white);
            padding: 3rem 2.5rem;
            border-radius: var(--border-radius-lg);
            box-shadow: var(--shadow-sm);
            transition: all 0.4s ease;
            text-align: center;
            height: 100%;
            border: 1px solid rgba(5, 150, 105, 0.05);
            position: relative;
        }

        .role-card-modern:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-lg);
        }

        .role-avatar-modern {
            width: 120px;
            height: 120px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            font-size: 3rem;
            color: white;
            position: relative;
        }

        .role-avatar-modern::after {
            content: '';
            position: absolute;
            top: -10px;
            left: -10px;
            right: -10px;
            bottom: -10px;
            border: 2px solid var(--islamic-light);
            border-radius: 50%;
            opacity: 0.3;
        }

        .role-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 1rem;
        }

        .role-description {
            color: var(--text-light);
            line-height: 1.7;
        }

        /* CTA Section */
        .cta {
            padding: 8rem 0;
            background: var(--gradient-primary);
            color: white;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .cta::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 50% 50%, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
        }

        .cta-content {
            position: relative;
            z-index: 2;
            max-width: 800px;
            margin: 0 auto;
        }

        .cta h2 {
            font-family: 'Poppins', sans-serif;
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            line-height: 1.2;
        }

        .cta p {
            font-size: 1.3rem;
            margin-bottom: 3rem;
            opacity: 0.9;
            line-height: 1.6;
        }

        .cta-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-cta-primary {
            background: white;
            color: var(--islamic-primary);
            padding: 1rem 2.5rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: var(--border-radius);
            text-decoration: none;
            transition: all 0.4s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: var(--shadow-md);
        }

        .btn-cta-primary:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
            color: var(--islamic-primary);
        }

        .btn-cta-secondary {
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 1rem 2.5rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: var(--border-radius);
            text-decoration: none;
            transition: all 0.4s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.1);
        }

        .btn-cta-secondary:hover {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            transform: translateY(-4px);
        }

        /* Modern Footer */
        .footer {
            background: var(--gradient-dark);
            color: white;
            padding: 6rem 0 2rem;
            position: relative;
        }

        .footer::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
        }

        .footer h5 {
            color: white;
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            margin-bottom: 2rem;
            font-size: 1.25rem;
        }

        .footer a {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            transition: all 0.3s ease;
            display: block;
            padding: 0.5rem 0;
        }

        .footer a:hover {
            color: var(--accent-green);
            transform: translateX(5px);
        }

        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin-top: 4rem;
            padding-top: 2rem;
            text-align: center;
            color: rgba(255, 255, 255, 0.6);
        }

        .social-links a {
            display: inline-block;
            width: 45px;
            height: 45px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            text-align: center;
            line-height: 45px;
            margin: 0 0.5rem;
            transition: all 0.3s ease;
        }

        .social-links a:hover {
            background: var(--islamic-light);
            transform: translateY(-3px);
        }

        /* Responsive Design */
        @media (max-width: 991.98px) {
            .floating-header {
                top: 10px;
                padding: 0.6rem 1.5rem;
                width: 95%;
            }

            .header-nav {
                display: none;
                flex-direction: column;
                position: absolute;
                top: 100%;
                left: 0;
                width: 100%;
                background: white;
                padding: 1rem;
                border-radius: 20px;
                margin-top: 10px;
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
                align-items: flex-start;
            }

            .header-nav.show {
                display: flex;
            }

            .header-container {
                position: relative;
            }

            .toggle-menu {
                display: block;
            }

            .btn-nav-cta {
                margin-top: 10px;
                width: 100%;
                text-align: center;
            }
        }

        @media (max-width: 768px) {
            .floating-header {
                padding: 0.6rem 1rem;
            }

            .logo-container h4 {
                font-size: 1.3rem;
            }

            .hero h1 {
                font-size: 2.5rem;
            }

            .hero .lead {
                font-size: 1.2rem;
            }

            .btn-hero-secondary {
                margin-left: 0;
                margin-top: 1rem;
            }

            .section-title {
                font-size: 2rem;
            }

            .cta h2 {
                font-size: 2rem;
            }

            .tech-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }

            .cta-buttons {
                flex-direction: column;
                align-items: center;
            }
        }

        /* Animations */
        .fade-in-up {
            opacity: 0;
            transform: translateY(50px);
            transition: all 0.8s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .fade-in-up.visible {
            opacity: 1;
            transform: translateY(0);
        }

        .stagger-1 {
            transition-delay: 0.1s;
        }

        .stagger-2 {
            transition-delay: 0.2s;
        }

        .stagger-3 {
            transition-delay: 0.3s;
        }

        .stagger-4 {
            transition-delay: 0.4s;
        }

        /* Loading Animation */
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, .3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* Scroll indicator */
        .scroll-indicator {
            position: absolute;
            bottom: 2rem;
            left: 50%;
            transform: translateX(-50%);
            color: rgba(255, 255, 255, 0.7);
            animation: bounce 2s infinite;
        }

        @keyframes bounce {

            0%,
            20%,
            50%,
            80%,
            100% {
                transform: translateX(-50%) translateY(0);
            }

            40% {
                transform: translateX(-50%) translateY(-10px);
            }

            60% {
                transform: translateX(-50%) translateY(-5px);
            }
        }
    </style>
</head>

<body>
    <!-- Floating Header -->
    <header class="floating-header">
        <div class="header-container">
            <a href="#home" class="logo-container">
                <div class="tasmikpro-logo-icon">
                    <i class="fas fa-book-open"></i>
                    <i class="fas fa-chevron-up"></i>
                </div>
                <h4>TasmikPro</h4>
            </a>
            <button class="toggle-menu d-lg-none">
                <i class="fas fa-bars"></i>
            </button>
            <nav class="header-nav">
                <a href="#home" class="active">Home</a>
                <a href="#features">Features</a>
                <a href="#technology">Technology</a>
                <a href="#users">Users</a>
                <a href="#contact">Contact</a>
                <a href="../authentication/index.php" class="btn-nav-cta">
                    <i class="fas fa-sign-in-alt me-2"></i>Get Started
                </a>
            </nav>
        </div>
    </header>

    <!-- Hero Section -->
    <section id="home" class="hero">
        <div class="hero-pattern"></div>
        <div class="container">
            <div class="row align-items-center min-vh-100">
                <div class="col-lg-6">
                    <div class="hero-content fade-in-up">
                        <h1>TasmikPro</h1>
                        <p class="lead">Innovation Digital Solution for Efficient Quran Tasmik Monitoring System</p>
                        <p class="hero-subtitle">
                            Revolutionize Islamic education with our comprehensive digital platform designed for modern madrasahs and Islamic institutions. Track, monitor, and enhance Quran recitation learning like never before.
                        </p>
                        <div class="hero-buttons">
                            <a href="../authentication/index.php" class="btn-hero-primary">
                                <i class="fas fa-rocket"></i>
                                Get Started
                            </a>
                            <a href="#features" class="btn-hero-secondary">
                                <i class="fas fa-play"></i>
                                Watch Demo
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="hero-visual fade-in-up stagger-2">
                        <div class="dashboard-mockup">
                            <div class="mockup-header">
                                <div class="mockup-avatar">
                                    <i class="fas fa-user" style="color: var(--islamic-dark);"></i>
                                </div>
                                <div class="text-white">
                                    <div style="font-weight: 600;">Muhammad Ahmad</div>
                                    <small style="opacity: 0.8;">Student Dashboard</small>
                                </div>
                            </div>
                            <div class="mockup-stats">
                                <div class="stat-card">
                                    <div style="color: white; font-weight: 600; font-size: 1.5rem;">24</div>
                                    <small style="color: rgba(255,255,255,0.8);">Completed</small>
                                </div>
                                <div class="stat-card">
                                    <div style="color: white; font-weight: 600; font-size: 1.5rem;">85%</div>
                                    <small style="color: rgba(255,255,255,0.8);">Progress</small>
                                </div>
                            </div>
                            <div style="color: white; margin-bottom: 0.5rem; font-weight: 500;">Recent Activity</div>
                            <div class="mockup-progress">
                                <div class="progress-fill" style="width: 75%;"></div>
                            </div>
                            <div style="color: rgba(255,255,255,0.8); font-size: 0.9rem;">Al-Baqarah: Verses 1-25</div>
                            <div class="mockup-progress">
                                <div class="progress-fill" style="width: 60%;"></div>
                            </div>
                            <div style="color: rgba(255,255,255,0.8); font-size: 0.9rem;">Al-Imran: Verses 1-15</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="scroll-indicator">
            <i class="fas fa-chevron-down fa-2x"></i>
        </div>
    </section>

    <!-- Statistics Section -->
    <section class="stats">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card-modern fade-in-up">
                        <span class="stat-number">4</span>
                        <span class="stat-label">User Roles</span>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card-modern fade-in-up stagger-1">
                        <span class="stat-number">18+</span>
                        <span class="stat-label">Core Features</span>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card-modern fade-in-up stagger-2">
                        <span class="stat-number">100%</span>
                        <span class="stat-label">Digital Tracking</span>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="stat-card-modern fade-in-up stagger-3">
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
            <div class="section-header fade-in-up">
                <div class="section-subtitle">Powerful Features</div>
                <h2 class="section-title">Everything You Need for Modern Quran Education</h2>
                <p class="section-description">Discover comprehensive tools designed to transform traditional Quran learning into an engaging digital experience</p>
            </div>
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card-modern fade-in-up">
                        <div class="feature-icon-modern">
                            <i class="fas fa-upload"></i>
                        </div>
                        <h4 class="feature-title">Smart Tasmik Submission</h4>
                        <p class="feature-description">Students can effortlessly submit their daily Quran recitation records with intelligent progress tracking and instant verification status updates.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card-modern fade-in-up stagger-1">
                        <div class="feature-icon-modern">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h4 class="feature-title">Teacher Verification Hub</h4>
                        <p class="feature-description">Comprehensive dashboard for teachers to review, verify, and provide detailed feedback on student submissions with advanced monitoring capabilities.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card-modern fade-in-up stagger-2">
                        <div class="feature-icon-modern">
                            <i class="fas fa-video"></i>
                        </div>
                        <h4 class="feature-title">Live Conference Sessions</h4>
                        <p class="feature-description">Conduct real-time recitation verification with integrated Jitsi video conferencing, enabling remote learning and personalized guidance.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card-modern fade-in-up stagger-3">
                        <div class="feature-icon-modern">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h4 class="feature-title">Advanced Analytics</h4>
                        <p class="feature-description">Comprehensive analytics dashboard with detailed progress reports, performance insights, and achievement tracking for informed decision-making.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card-modern fade-in-up stagger-4">
                        <div class="feature-icon-modern">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <h4 class="feature-title">Document Repository</h4>
                        <p class="feature-description">Centralized local storage for study materials, notes, educational resources, and important documents with organized access and simple file management.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card-modern fade-in-up stagger-4">
                        <div class="feature-icon-modern">
                            <i class="fas fa-users"></i>
                        </div>
                        <h4 class="feature-title">Multi-Role Management</h4>
                        <p class="feature-description">Comprehensive user management system supporting students, teachers, parents, and administrators with role-based access control and permissions.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Technology Stack -->
    <section id="technology" class="tech-stack">
        <div class="container">
            <div class="section-header fade-in-up">
                <div class="section-subtitle">Technology Stack</div>
                <h2 class="section-title">Built with Cutting-Edge Technology</h2>
                <p class="section-description">Leveraging modern technologies to deliver a robust, scalable, and lightning-fast platform</p>
            </div>
            <div class="tech-grid">
                <div class="tech-card fade-in-up">
                    <div class="tech-icon">
                        <i class="fab fa-php"></i>
                    </div>
                    <h5 class="tech-name">PHP</h5>
                    <p class="tech-role">Backend Development</p>
                </div>
                <div class="tech-card fade-in-up stagger-1">
                    <div class="tech-icon">
                        <i class="fas fa-database"></i>
                    </div>
                    <h5 class="tech-name">MySQL</h5>
                    <p class="tech-role">Database Management</p>
                </div>
                <div class="tech-card fade-in-up stagger-2">
                    <div class="tech-icon">
                        <i class="fab fa-js-square"></i>
                    </div>
                    <h5 class="tech-name">JavaScript</h5>
                    <p class="tech-role">Frontend Interactivity</p>
                </div>
                <div class="tech-card fade-in-up stagger-3">
                    <div class="tech-icon">
                        <i class="fab fa-bootstrap"></i>
                    </div>
                    <h5 class="tech-name">Bootstrap</h5>
                    <p class="tech-role">UI Framework</p>
                </div>
                <div class="tech-card fade-in-up stagger-4">
                    <div class="tech-icon">
                        <i class="fas fa-video"></i>
                    </div>
                    <h5 class="tech-name">Jitsi API</h5>
                    <p class="tech-role">Video Conferencing</p>
                </div>
                <div class="tech-card fade-in-up stagger-4">
                    <div class="tech-icon">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <h5 class="tech-name">Responsive</h5>
                    <p class="tech-role">Mobile Optimized</p>
                </div>
            </div>
        </div>
    </section>

    <!-- User Roles -->
    <section id="users" class="user-roles">
        <div class="container">
            <div class="section-header fade-in-up">
                <div class="section-subtitle">User Experience</div>
                <h2 class="section-title">Designed for Every Stakeholder</h2>
                <p class="section-description">Tailored interfaces and personalized experiences for students, teachers, parents, and administrators</p>
            </div>
            <div class="row g-4">
                <div class="col-lg-3 col-md-6">
                    <div class="role-card-modern fade-in-up">
                        <div class="role-avatar-modern">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <h4 class="role-title">Students</h4>
                        <p class="role-description">Submit recitations, track personal progress, access learning materials, and receive real-time feedback from teachers.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="role-card-modern fade-in-up stagger-1">
                        <div class="role-avatar-modern">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <h4 class="role-title">Teachers</h4>
                        <p class="role-description">Verify submissions, conduct live sessions, provide detailed feedback, and monitor student progress with advanced tools.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="role-card-modern fade-in-up stagger-2">
                        <div class="role-avatar-modern">
                            <i class="fas fa-users"></i>
                        </div>
                        <h4 class="role-title">Parents</h4>
                        <p class="role-description">Monitor children's learning journey, view detailed progress reports, and stay connected with their educational development.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="role-card-modern fade-in-up stagger-3">
                        <div class="role-avatar-modern">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <h4 class="role-title">Administrators</h4>
                        <p class="role-description">Manage users, oversee system operations, generate comprehensive reports, and configure institutional settings.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section id="contact" class="cta">
        <div class="container">
            <div class="cta-content fade-in-up">
                <h2>Ready to Transform Islamic Education?</h2>
                <p>Join the digital revolution in Quran learning. Experience seamless monitoring, enhanced engagement, and data-driven insights that make learning more effective and enjoyable.</p>
                <div class="mb-4">
                    <p class="lead" style="opacity: 0.8;">
                        <i class="fas fa-university me-2"></i>
                        Developed for Sekolah Menengah Kebangsaan Agama Maahad Muar<br>
                        <i class="fas fa-user me-2"></i>
                        By Muhammad Syahmi bin Mohamad Zaid
                    </p>
                </div>
                <div class="cta-buttons">
                    <a href="../authentication/index.php" class="btn-cta-primary">
                        <i class="fas fa-rocket"></i>
                        Start Your Journey
                    </a>
                    <a href="mailto:syahmi@tasmikpro.com" class="btn-cta-secondary">
                        <i class="fas fa-envelope"></i>
                        Contact Us
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 col-md-6 mb-4">
                    <h5>
                        <span class="tasmikpro-logo-icon" style="position: relative; display: inline-block; margin-right: 0.5rem;">
                            <i class="fas fa-book-open" style="font-size: 1.5rem; color: white;"></i>
                            <i class="fas fa-chevron-up" style="font-size: 0.6rem; position: absolute; bottom: -3px; left: 50%; transform: translateX(-50%); color: white;"></i>
                        </span>
                        TasmikPro
                    </h5>
                    <p style="color: rgba(255,255,255,0.8); line-height: 1.8;">Innovation Digital Solution for Efficient Quran Tasmik Monitoring System. Empowering Islamic education through modern technology and thoughtful design.</p>
                    <div class="social-links mt-4">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                        <a href="#"><i class="fab fa-github"></i></a>
                        <a href="#"><i class="fas fa-envelope"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5>Features</h5>
                    <a href="#features">Tasmik Submission</a>
                    <a href="#features">Teacher Verification</a>
                    <a href="#features">Live Conference</a>
                    <a href="#features">Progress Analytics</a>
                    <a href="#features">Document Hub</a>
                </div>
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5>Technology</h5>
                    <a href="#technology">PHP Backend</a>
                    <a href="#technology">MySQL Database</a>
                    <a href="#technology">JavaScript</a>
                    <a href="#technology">Bootstrap UI</a>
                    <a href="#technology">Jitsi Integration</a>
                </div>
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5>Users</h5>
                    <a href="#users">Students Portal</a>
                    <a href="#users">Teachers Dashboard</a>
                    <a href="#users">Parents Panel</a>
                    <a href="#users">Admin Console</a>
                </div>
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5>Support</h5>
                    <a href="mailto:info@tasmikpro.com"><i class="fas fa-envelope me-2"></i>info@tasmikpro.com</a>
                    <a href="tel:+601999978170"><i class="fas fa-phone me-2"></i>+60 19-997 8170</a>
                    <a href="#"><i class="fas fa-map-marker-alt me-2"></i>Muar, Johor</a>
                    <a href="../authentication/index.php"><i class="fas fa-sign-in-alt me-2"></i>Login Portal</a>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2025 TasmikPro. All rights reserved. | Crafted with ❤️ by Muhammad Syahmi bin Mohamad Zaid</p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mobile menu toggle
        document.addEventListener('DOMContentLoaded', function() {
            const toggleMenu = document.querySelector('.toggle-menu');
            const headerNav = document.querySelector('.header-nav');

            toggleMenu.addEventListener('click', function() {
                headerNav.classList.toggle('show');
                this.innerHTML = headerNav.classList.contains('show') ?
                    '<i class="fas fa-times"></i>' : '<i class="fas fa-bars"></i>';
            });
        });

        // Enhanced floating header behavior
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

        // Set active menu item based on scroll position
        window.addEventListener('scroll', function() {
            const sections = document.querySelectorAll('section[id]');
            const scrollPosition = window.scrollY + 150;

            sections.forEach(section => {
                const sectionTop = section.offsetTop;
                const sectionHeight = section.offsetHeight;
                const sectionId = section.getAttribute('id');
                const navLink = document.querySelector('.header-nav a[href="#' + sectionId + '"]');

                if (navLink && scrollPosition >= sectionTop && scrollPosition < sectionTop + sectionHeight) {
                    document.querySelectorAll('.header-nav a').forEach(link => {
                        link.classList.remove('active');
                    });
                    navLink.classList.add('active');
                }
            });
        });

        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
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

        // Modern fade in animation on scroll
        const observerOptions = {
            threshold: 0.15,
            rootMargin: '0px 0px -80px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    // Add stagger effect for multiple elements
                    const staggerElements = entry.target.parentElement?.querySelectorAll('.fade-in-up');
                    if (staggerElements && staggerElements.length > 1) {
                        staggerElements.forEach((el, index) => {
                            setTimeout(() => {
                                el.classList.add('visible');
                            }, index * 100);
                        });
                    }
                }
            });
        }, observerOptions);

        document.querySelectorAll('.fade-in-up').forEach(el => {
            observer.observe(el);
        });

        // Enhanced counter animation for statistics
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
                const increment = finalValue / 60;
                const duration = 2000;
                const stepTime = duration / 60;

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
                }, stepTime);
            });
        }

        // Trigger counter animation when stats section is visible
        const statsObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    setTimeout(animateCounters, 300);
                    statsObserver.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.5
        });

        const statsSection = document.querySelector('.stats');
        if (statsSection) {
            statsObserver.observe(statsSection);
        }

        // Enhanced button interactions
        document.querySelectorAll('[class*="btn-"]').forEach(btn => {
            btn.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-2px)';
            });

            btn.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
            });

            btn.addEventListener('click', function(e) {
                // Create ripple effect
                const ripple = document.createElement('span');
                const rect = this.getBoundingClientRect();
                const size = Math.max(rect.width, rect.height);
                const x = e.clientX - rect.left - size / 2;
                const y = e.clientY - rect.top - size / 2;

                ripple.style.cssText = `
                    position: absolute;
                    width: ${size}px;
                    height: ${size}px;
                    left: ${x}px;
                    top: ${y}px;
                    background: rgba(255,255,255,0.3);
                    border-radius: 50%;
                    transform: scale(0);
                    animation: ripple 0.6s ease-out;
                    pointer-events: none;
                `;

                this.style.position = 'relative';
                this.style.overflow = 'hidden';
                this.appendChild(ripple);

                setTimeout(() => ripple.remove(), 600);
            });
        });

        // CSS for ripple animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes ripple {
                to {
                    transform: scale(2);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);

        // Parallax effect for hero section
        window.addEventListener('scroll', () => {
            const scrolled = window.pageYOffset;
            const rate = scrolled * -0.5;
            const heroPattern = document.querySelector('.hero-pattern');
            if (heroPattern) {
                heroPattern.style.transform = `translateY(${rate}px)`;
            }
        });

        // Auto-hide scroll indicator
        window.addEventListener('scroll', () => {
            const scrollIndicator = document.querySelector('.scroll-indicator');
            if (scrollIndicator) {
                if (window.scrollY > 100) {
                    scrollIndicator.style.opacity = '0';
                } else {
                    scrollIndicator.style.opacity = '1';
                }
            }
        });

        // Preloader (optional)
        window.addEventListener('load', () => {
            document.body.classList.add('loaded');

            // Trigger initial animations
            setTimeout(() => {
                document.querySelectorAll('.hero .fade-in-up').forEach((el, index) => {
                    setTimeout(() => {
                        el.classList.add('visible');
                    }, index * 200);
                });
            }, 100);
        });

        // NOTIFICATION FEATURES - COMMENTED OUT (Not implemented due to time constraints)
        /*
        // Smart notification system with automated reminders
        function initNotificationSystem() {
            // Automated reminders for tasmik deadlines
            // Feedback alerts for students and parents
            // Announcement notifications for all users
            // System update notifications
        }
        
        // Real-time notification display
        function displayNotification(message, type = 'info') {
            // Create notification element
            // Show notification with fade-in animation
            // Auto-hide after specified duration
        }
        
        // Initialize notification system when page loads
        // initNotificationSystem();
        */
    </script>
</body>

</html>