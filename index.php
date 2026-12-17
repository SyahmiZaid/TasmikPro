<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TasmikPro - Innovation Digital Solution for Quran Tasmik Monitoring</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Poppins:wght@300;400;500;600;700;800&family=Amiri:wght@400;700&display=swap" rel="stylesheet">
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

        body {
            font-family: 'Inter', sans-serif;
            margin: 0;
            padding: 0;
        }

        .hero {
            min-height: 100vh;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
            padding-top: 20px;
            /* Beautiful Islamic Background */
            background:
                /* Main overlay gradient */
                linear-gradient(135deg,
                    rgba(4, 128, 96, 0.85) 0%,
                    rgba(14, 169, 116, 0.8) 30%,
                    rgba(39, 187, 133, 0.75) 70%,
                    rgba(87, 212, 167, 0.7) 100%),
                /* Mosque silhouette layer */
                radial-gradient(ellipse at bottom,
                    rgba(3, 103, 71, 0.4) 0%,
                    transparent 60%),
                /* Sky gradient */
                linear-gradient(180deg,
                    #1e3a8a 0%,
                    #3b82f6 25%,
                    #60a5fa 50%,
                    #93c5fd 75%,
                    #dbeafe 100%);
            background-size: cover, cover, cover;
            background-position: center, center, center;
            background-attachment: fixed;
        }

        /* Islamic Geometric Pattern Overlay */
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image:
                /* Islamic star pattern */
                url("data:image/svg+xml,%3Csvg width='80' height='80' viewBox='0 0 80 80' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M40 40l20-20v40l-20-20zm-20 20h40l-20-20-20 20zm20-40l20 20h-40l20-20z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E"),
                /* Arabesque pattern */
                url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.02'%3E%3Ccircle cx='30' cy='30' r='4'/%3E%3Ccircle cx='15' cy='15' r='2'/%3E%3Ccircle cx='45' cy='15' r='2'/%3E%3Ccircle cx='15' cy='45' r='2'/%3E%3Ccircle cx='45' cy='45' r='2'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            background-size: 80px 80px, 60px 60px;
            animation: patternFloat 25s linear infinite;
        }

        @keyframes patternFloat {
            0% {
                transform: translate(0, 0);
            }

            100% {
                transform: translate(80px, 80px);
            }
        }

        /* CSS Art - Mosque Silhouette */
        .mosque-silhouette {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 40%;
            background: linear-gradient(to top,
                    rgba(3, 103, 71, 0.3) 0%,
                    rgba(3, 103, 71, 0.2) 50%,
                    transparent 100%);
        }

        .mosque-silhouette::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 20%;
            width: 60%;
            height: 50%;
            background: rgba(3, 103, 71, 0.15);
            border-radius: 50% 50% 0 0;
        }

        .mosque-silhouette::after {
            content: '';
            position: absolute;
            bottom: 25%;
            left: 40%;
            width: 20%;
            height: 30%;
            background: rgba(3, 103, 71, 0.1);
            border-radius: 50% 50% 0 0;
        }

        /* Minaret shapes */
        .minaret-left,
        .minaret-right {
            position: absolute;
            bottom: 0;
            width: 8%;
            height: 35%;
            background: linear-gradient(to top,
                    rgba(3, 103, 71, 0.2) 0%,
                    rgba(3, 103, 71, 0.1) 70%,
                    transparent 100%);
        }

        .minaret-left {
            left: 15%;
            border-radius: 0 0 0 0;
        }

        .minaret-left::before {
            content: '';
            position: absolute;
            top: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 50%;
            height: 20px;
            background: rgba(3, 103, 71, 0.15);
            border-radius: 50%;
        }

        .minaret-right {
            right: 15%;
            border-radius: 0 0 0 0;
        }

        .minaret-right::before {
            content: '';
            position: absolute;
            top: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 50%;
            height: 20px;
            background: rgba(3, 103, 71, 0.15);
            border-radius: 50%;
        }

        /* Floating elements for depth */
        .floating-elements {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            pointer-events: none;
        }

        /* Glowing Particles */
        .particle {
            position: absolute;
            width: 3px;
            height: 3px;
            background: rgba(255, 255, 255, 0.6);
            border-radius: 50%;
            animation: floatParticle 8s ease-in-out infinite;
        }

        .particle:nth-child(1) {
            top: 20%;
            left: 10%;
            animation-delay: 0s;
        }

        .particle:nth-child(2) {
            top: 60%;
            right: 15%;
            animation-delay: 2s;
        }

        .particle:nth-child(3) {
            top: 80%;
            left: 30%;
            animation-delay: 4s;
        }

        .particle:nth-child(4) {
            top: 30%;
            right: 25%;
            animation-delay: 1s;
        }

        .particle:nth-child(5) {
            top: 70%;
            left: 60%;
            animation-delay: 3s;
        }

        @keyframes floatParticle {

            0%,
            100% {
                transform: translateY(0px) scale(1);
                opacity: 0.6;
            }

            50% {
                transform: translateY(-30px) scale(1.2);
                opacity: 1;
            }
        }

        /* Audio Wave Visualizations */
        .audio-wave {
            position: absolute;
            display: flex;
            align-items: end;
            gap: 3px;
            opacity: 0.15;
        }

        .audio-wave-1 {
            top: 25%;
            left: 8%;
            animation: float 4s ease-in-out infinite;
        }

        .audio-wave-2 {
            top: 65%;
            right: 12%;
            animation: float 6s ease-in-out infinite 2s;
        }

        .wave-bar {
            width: 4px;
            background: rgba(255, 255, 255, 0.6);
            border-radius: 2px;
            animation: waveAnimation 1.5s ease-in-out infinite;
        }

        .wave-bar:nth-child(1) {
            height: 20px;
            animation-delay: 0s;
        }

        .wave-bar:nth-child(2) {
            height: 35px;
            animation-delay: 0.1s;
        }

        .wave-bar:nth-child(3) {
            height: 45px;
            animation-delay: 0.2s;
        }

        .wave-bar:nth-child(4) {
            height: 25px;
            animation-delay: 0.3s;
        }

        .wave-bar:nth-child(5) {
            height: 40px;
            animation-delay: 0.4s;
        }

        .wave-bar:nth-child(6) {
            height: 30px;
            animation-delay: 0.5s;
        }

        .wave-bar:nth-child(7) {
            height: 50px;
            animation-delay: 0.6s;
        }

        @keyframes waveAnimation {

            0%,
            100% {
                transform: scaleY(0.5);
            }

            50% {
                transform: scaleY(1);
            }
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-15px);
            }
        }

        /* Verification Icons */
        .verification-icon {
            position: absolute;
            color: rgba(255, 255, 255, 0.12);
            animation: floatUpDown 8s ease-in-out infinite;
        }

        .verification-icon:nth-child(8) {
            top: 15%;
            left: 12%;
            font-size: 2.5rem;
            animation-delay: 0s;
        }

        .verification-icon:nth-child(9) {
            top: 70%;
            right: 18%;
            font-size: 2rem;
            animation-delay: 3s;
        }

        .verification-icon:nth-child(10) {
            top: 40%;
            left: 5%;
            font-size: 1.8rem;
            animation-delay: 1.5s;
        }

        @keyframes floatUpDown {

            0%,
            100% {
                transform: translateY(0px) rotate(0deg);
                opacity: 0.12;
            }

            50% {
                transform: translateY(-25px) rotate(5deg);
                opacity: 0.08;
            }
        }

        /* Arabic Verses Floating */
        .arabic-verse {
            position: absolute;
            font-family: 'Amiri', serif;
            color: rgba(255, 255, 255, 0.1);
            font-size: 1.2rem;
            animation: arabicFloat 12s linear infinite;
        }

        .verse-1 {
            top: 35%;
            right: 8%;
            animation-delay: 0s;
        }

        .verse-2 {
            top: 75%;
            left: 10%;
            animation-delay: 6s;
        }

        @keyframes arabicFloat {
            0% {
                transform: translateX(0) rotate(0deg);
                opacity: 0;
            }

            10% {
                opacity: 0.1;
            }

            90% {
                opacity: 0.1;
            }

            100% {
                transform: translateX(-50px) rotate(2deg);
                opacity: 0;
            }
        }

        /* Content styling */
        .hero-content {
            position: relative;
            z-index: 10;
        }

        .hero h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 4rem;
            font-weight: 800;
            color: white;
            margin-bottom: 1.5rem;
            line-height: 1.1;
            letter-spacing: -2px;
            text-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        .hero .lead {
            font-size: 1.4rem;
            color: rgba(255, 255, 255, 0.95);
            margin-bottom: 2rem;
            max-width: 600px;
            font-weight: 400;
            text-shadow: 0 2px 15px rgba(0, 0, 0, 0.2);
        }

        .hero-subtitle {
            color: rgba(255, 255, 255, 0.9);
            font-size: 1.1rem;
            margin-bottom: 3rem;
            font-weight: 300;
            text-shadow: 0 2px 15px rgba(0, 0, 0, 0.2);
        }

        /* Enhanced buttons */
        .btn-hero-primary {
            background: var(--gradient-accent);
            border: none;
            padding: 1rem 2.5rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 16px;
            color: var(--islamic-dark);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 10px 40px rgba(87, 212, 167, 0.4);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            position: relative;
            overflow: hidden;
        }

        .btn-hero-primary::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s ease;
        }

        .btn-hero-primary:hover::before {
            left: 100%;
        }

        .btn-hero-primary:hover {
            transform: translateY(-4px);
            box-shadow: 0 15px 50px rgba(87, 212, 167, 0.5);
            color: var(--islamic-dark);
        }

        .btn-hero-secondary {
            border: 2px solid rgba(255, 255, 255, 0.5);
            color: white;
            padding: 1rem 2.5rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 16px;
            transition: all 0.4s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-left: 1rem;
            backdrop-filter: blur(20px);
            background: rgba(255, 255, 255, 0.15);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .btn-hero-secondary:hover {
            background: rgba(255, 255, 255, 0.9);
            color: var(--islamic-primary);
            transform: translateY(-4px);
            border-color: white;
            box-shadow: 0 15px 40px rgba(255, 255, 255, 0.3);
        }

        /* Enhanced Tasmik Dashboard Mockup */
        .hero-visual {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 5;
        }

        .dashboard-mockup {
            background: rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(30px);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 24px;
            padding: 2rem;
            width: 100%;
            max-width: 520px;
            position: relative;
            animation: float 6s ease-in-out infinite;
            box-shadow:
                0 25px 60px rgba(0, 0, 0, 0.2),
                0 5px 20px rgba(255, 255, 255, 0.1) inset;
        }

        .dashboard-mockup::before {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            background: linear-gradient(45deg, rgba(255, 255, 255, 0.3), transparent, rgba(255, 255, 255, 0.3));
            border-radius: 24px;
            z-index: -1;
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

        .mockup-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.25);
        }

        .mockup-avatar {
            width: 45px;
            height: 45px;
            background: var(--gradient-accent);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            box-shadow: 0 5px 15px rgba(87, 212, 167, 0.4);
        }

        .student-info {
            flex: 1;
        }

        .status-indicator {
            background: rgba(76, 175, 80, 0.9);
            color: white;
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            box-shadow: 0 2px 8px rgba(76, 175, 80, 0.3);
        }

        .tasmik-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.2);
            padding: 1rem;
            border-radius: 12px;
            text-align: center;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.15);
        }

        .recent-tasmik {
            color: white;
            margin-bottom: 0.8rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .surah-progress {
            margin-bottom: 1rem;
        }

        .surah-name {
            color: rgba(255, 255, 255, 0.95);
            font-size: 0.9rem;
            margin-bottom: 0.3rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .arabic-text {
            font-family: 'Amiri', serif;
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.8);
        }

        .progress-container {
            margin: 0.5rem 0;
        }

        .mockup-progress {
            background: rgba(255, 255, 255, 0.25);
            height: 8px;
            border-radius: 4px;
            overflow: hidden;
            position: relative;
        }

        .progress-fill {
            height: 100%;
            background: var(--gradient-accent);
            border-radius: 4px;
            box-shadow: 0 0 10px rgba(87, 212, 167, 0.6);
            position: relative;
        }

        .progress-fill::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
            animation: shimmer 2s ease-in-out infinite;
        }

        @keyframes shimmer {
            0% {
                transform: translateX(-100%);
            }

            100% {
                transform: translateX(100%);
            }
        }

        .verification-status {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 1rem;
            padding: 0.8rem;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 12px;
            backdrop-filter: blur(10px);
        }

        .teacher-verification {
            display: flex;
            align-items: center;
            gap: 0.3rem;
            color: rgba(255, 255, 255, 0.95);
            font-size: 0.85rem;
        }

        /* Scroll indicator */
        .scroll-indicator {
            position: absolute;
            bottom: 2rem;
            left: 50%;
            transform: translateX(-50%);
            color: rgba(255, 255, 255, 0.9);
            animation: bounce 2s infinite;
            z-index: 15;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
            cursor: pointer;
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

        /* Floating Header Styles */
        .floating-header {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            width: 95%;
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

        .logo-container h4 {
            margin-bottom: 0;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-size: 1.6rem;
            border-bottom: none;
            text-decoration: none;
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
            box-shadow: 0 10px 40px rgba(4, 128, 96, 0.12);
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

        .navbar-brand .tasmikpro-logo-icon i,
        .logo-container .tasmikpro-logo-icon i {
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* For white icons in footer */
        .footer .tasmikpro-logo-icon i {
            color: white !important;
            background: none !important;
            -webkit-background-clip: unset !important;
            -webkit-text-fill-color: unset !important;
            background-clip: unset !important;
        }

        /* Statistics Section */
        .stats {
            padding: 5rem 0;
            background: linear-gradient(135deg, #0f172a 0%, #036747 100%);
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
            border-radius: 16px;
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

        /* Features Section */
        .features {
            padding: 8rem 0;
            background: #f0fdf4;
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
            color: #0f172a;
            margin-bottom: 1.5rem;
            line-height: 1.2;
        }

        .section-description {
            font-size: 1.25rem;
            color: #64748b;
            line-height: 1.6;
        }

        .feature-card-modern {
            background: white;
            padding: 3rem 2.5rem;
            border-radius: 24px;
            box-shadow: 0 4px 20px rgba(4, 128, 96, 0.08);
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
            box-shadow: 0 25px 60px rgba(4, 128, 96, 0.16);
        }

        .feature-card-modern:hover::before {
            transform: scaleX(1);
        }

        .feature-icon-modern {
            width: 80px;
            height: 80px;
            background: var(--gradient-primary);
            border-radius: 16px;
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
            color: #0f172a;
            margin-bottom: 1rem;
        }

        .feature-description {
            color: #64748b;
            line-height: 1.7;
            font-size: 1rem;
        }

        /* Technology Stack */
        .tech-stack {
            padding: 8rem 0;
            background: white;
        }

        .tech-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            margin-top: 4rem;
        }

        .tech-card {
            background: #f0fdf4;
            padding: 3rem 2rem;
            border-radius: 16px;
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
            box-shadow: 0 10px 40px rgba(4, 128, 96, 0.12);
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
            color: #0f172a;
        }

        .tech-role {
            color: #64748b;
            font-size: 0.95rem;
        }

        /* User Roles */
        .user-roles {
            padding: 8rem 0;
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
        }

        .role-card-modern {
            background: white;
            padding: 3rem 2.5rem;
            border-radius: 24px;
            box-shadow: 0 4px 20px rgba(4, 128, 96, 0.08);
            transition: all 0.4s ease;
            text-align: center;
            height: 100%;
            border: 1px solid rgba(5, 150, 105, 0.05);
            position: relative;
        }

        .role-card-modern:hover {
            transform: translateY(-10px);
            box-shadow: 0 25px 60px rgba(4, 128, 96, 0.16);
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
            border: 2px solid #27bb85;
            border-radius: 50%;
            opacity: 0.3;
        }

        .role-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.5rem;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 1rem;
        }

        .role-description {
            color: #64748b;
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
            border-radius: 16px;
            text-decoration: none;
            transition: all 0.4s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 10px 40px rgba(4, 128, 96, 0.12);
        }

        .btn-cta-primary:hover {
            transform: translateY(-4px);
            box-shadow: 0 25px 60px rgba(4, 128, 96, 0.16);
            color: var(--islamic-primary);
        }

        .btn-cta-secondary {
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: white;
            padding: 1rem 2.5rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 16px;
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

        /* Footer */
        .footer {
            background: linear-gradient(135deg, #0f172a 0%, #036747 100%);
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
            color: #57d4a7;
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
            padding: 0;
            margin: 0 0.75rem 0 0;
            transition: all 0.3s ease;
        }

        .footer .footer-item {
            display: block;
            color: rgba(255, 255, 255, 0.7);
            padding: 0.5rem 0;
        }

        /* Keep section headings clear of the fixed header after a menu jump */
        section[id] {
            scroll-margin-top: 80px;
        }

        .social-links a:hover {
            background: #27bb85;
            transform: translateY(-3px);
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

        /* Responsive */
        @media (max-width: 991.98px) {
            .floating-header {
                top: 10px;
                padding: 0.8rem 1.5rem;
                width: 95%;
                z-index: 9999 !important;
                display: flex !important;
                position: fixed !important;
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
                z-index: 9998;
            }

            .header-nav.show {
                display: flex !important;
            }

            .header-container {
                position: relative;
                width: 100%;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .toggle-menu {
                display: block !important;
                z-index: 9999;
            }

            .btn-nav-cta {
                margin-top: 10px;
                width: 100%;
                text-align: center;
            }

            .logo-container {
                display: flex !important;
            }
        }

        @media (max-width: 768px) {
            .hero {
                background-attachment: scroll;
                padding-top: 80px;
                /* Add space for fixed header */
            }

            .floating-header {
                padding: 0.8rem 1rem;
                top: 15px;
                width: 90%;
                position: fixed !important;
                z-index: 9999 !important;
                display: flex !important;
                background-color: rgba(255, 255, 255, 0.95) !important;
                backdrop-filter: blur(15px) !important;
            }

            .header-container {
                width: 100% !important;
                display: flex !important;
                justify-content: space-between !important;
                align-items: center !important;
            }

            .logo-container {
                display: flex !important;
                align-items: center !important;
            }

            .logo-container h4 {
                font-size: 1.3rem;
                margin-bottom: 0 !important;
            }

            .toggle-menu {
                display: block !important;
                background: none;
                border: none;
                font-size: 1.5rem;
                color: var(--islamic-primary);
                cursor: pointer;
                z-index: 10000;
            }

            .hero h1 {
                font-size: 2.5rem;
                margin-top: 2rem;
            }

            .hero .lead {
                font-size: 1.2rem;
            }

            /* Hero buttons: full width, stacked */
            .hero-buttons {
                display: flex;
                flex-direction: column;
                gap: 0.85rem;
            }

            .btn-hero-primary,
            .btn-hero-secondary {
                width: 100%;
                justify-content: center;
                margin-left: 0;
                padding: 0.9rem 1.5rem;
            }

            .hero-subtitle {
                margin-bottom: 2rem;
            }

            /* Stats: 2 x 2 grid of compact cards */
            .stats {
                padding: 3rem 0;
            }

            .stat-card-modern {
                padding: 1.5rem 0.75rem;
                height: 100%;
            }

            .stat-number {
                font-size: 2.25rem;
            }

            .stat-label {
                font-size: 0.9rem;
            }

            /* Shorter sections and cards */
            .features,
            .user-roles,
            section.testimonials {
                padding: 4.5rem 0;
            }

            .section-header {
                margin-bottom: 2.5rem;
            }

            .section-description {
                font-size: 1.05rem;
            }

            .feature-card-modern,
            .role-card-modern,
            .testimonials .testimonial-card {
                padding: 1.75rem 1.5rem;
            }

            .testimonials .testimonial-grid {
                margin-top: 2.5rem;
                gap: 1.25rem;
            }

            .footer {
                padding-top: 4rem;
            }

            .verification-icon {
                font-size: 1.5rem !important;
            }

            .audio-wave {
                display: none;
            }

            .mosque-silhouette {
                height: 25%;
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

            /* Ensure hero content has proper spacing */
            .hero-content {
                margin-top: 2rem;
                padding-top: 1rem;
            }

            /* Mobile dashboard adjustments */
            .dashboard-mockup {
                margin-top: 3rem;
                margin-bottom: 3rem;
                max-width: 100%;
                padding: 1.5rem;
            }

            /* Mobile scroll indicator */
            .scroll-indicator {
                bottom: 1.5rem !important;
                z-index: 20 !important;
                color: rgba(255, 255, 255, 1) !important;
                font-size: 1.5rem !important;
                text-shadow: 0 3px 15px rgba(0, 0, 0, 0.5) !important;
                background: rgba(0, 0, 0, 0.2);
                padding: 0.5rem;
                border-radius: 50%;
                backdrop-filter: blur(10px);
            }
        }

        /* Extra small devices */
        @media (max-width: 480px) {
            .floating-header {
                padding: 0.6rem 0.8rem;
                top: 10px;
                width: 95%;
            }

            .logo-container h4 {
                font-size: 1.1rem;
            }

            .hero h1 {
                font-size: 2rem;
            }

            .hero .lead {
                font-size: 1.1rem;
            }

            .dashboard-mockup {
                padding: 1rem;
            }

            /* Extra emphasis on scroll indicator for very small screens */
            .scroll-indicator {
                bottom: 1rem !important;
                font-size: 1.3rem !important;
                padding: 0.7rem !important;
                background: rgba(0, 0, 0, 0.3) !important;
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
                <a href="#testimonials">Testimonials</a>
                <a href="#users">Users</a>
                <a href="#contact">Contact</a>
                <a href="../authentication/index.php" class="btn-nav-cta">
                    <i class="fas fa-sign-in-alt me-2"></i>Get Started
                </a>
            </nav>
        </div>
    </header>

    <!-- Enhanced Tasmik Hero Section with Background Imagery -->
    <section id="home" class="hero">
        <!-- Mosque Silhouette Background -->
        <div class="mosque-silhouette">
            <div class="minaret-left"></div>
            <div class="minaret-right"></div>
        </div>

        <!-- Floating Tasmik Elements -->
        <div class="floating-elements">
            <!-- Floating Particles -->
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>

            <!-- Audio Wave Visualizations -->
            <div class="audio-wave audio-wave-1">
                <div class="wave-bar"></div>
                <div class="wave-bar"></div>
                <div class="wave-bar"></div>
                <div class="wave-bar"></div>
                <div class="wave-bar"></div>
                <div class="wave-bar"></div>
                <div class="wave-bar"></div>
            </div>
            <div class="audio-wave audio-wave-2">
                <div class="wave-bar"></div>
                <div class="wave-bar"></div>
                <div class="wave-bar"></div>
                <div class="wave-bar"></div>
                <div class="wave-bar"></div>
            </div>

            <!-- Verification Icons -->
            <i class="fas fa-microphone verification-icon"></i>
            <i class="fas fa-check-circle verification-icon"></i>
            <i class="fas fa-headphones verification-icon"></i>

            <!-- Arabic Verses -->
            <div class="arabic-verse verse-1">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
            <div class="arabic-verse verse-2">وَمَا أَرْسَلْنَاكَ إِلَّا رَحْمَةً لِّلْعَالَمِينَ</div>
        </div>

        <div class="container">
            <div class="row align-items-center min-vh-100">
                <div class="col-lg-6">
                    <div class="hero-content">
                        <h1>TasmikPro</h1>
                        <p class="lead">Digital Monitoring System for Quran Tasmik & Recitation Verification</p>
                        <p class="hero-subtitle">
                            Transform traditional Quran memorization monitoring with real-time verification, progress tracking, and seamless teacher-student interaction. Monitor every verse, track every milestone, verify every recitation.
                        </p>
                        <div class="hero-buttons">
                            <a href="authentication/index.php" class="btn-hero-primary">
                                <i class="fas fa-microphone"></i>
                                Start Tasmik
                            </a>
                            <a href="#features" class="btn-hero-secondary">
                                <i class="fas fa-compass"></i>
                                Explore Features
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="hero-visual">
                        <div class="dashboard-mockup">
                            <div class="mockup-header">
                                <div class="mockup-avatar">
                                    <i class="fas fa-user-graduate" style="color: var(--islamic-dark);"></i>
                                </div>
                                <div class="student-info">
                                    <div class="text-white" style="font-weight: 600;">Ahmad bin Hassan</div>
                                    <small style="color: rgba(255,255,255,0.9);">Form 1 Adib</small>
                                </div>
                                <div class="status-indicator">
                                    <i class="fas fa-circle" style="font-size: 0.5rem; margin-right: 0.3rem;"></i>
                                    Online
                                </div>
                            </div>

                            <div class="tasmik-stats">
                                <div class="stat-card">
                                    <div style="color: white; font-weight: 600; font-size: 1.5rem;">127</div>
                                    <small style="color: rgba(255,255,255,0.9);">Verses Verified</small>
                                </div>
                                <div class="stat-card">
                                    <div style="color: white; font-weight: 600; font-size: 1.5rem;">92%</div>
                                    <small style="color: rgba(255,255,255,0.9);">Accuracy Rate</small>
                                </div>
                            </div>

                            <div class="recent-tasmik">
                                <i class="fas fa-history"></i>
                                Recent Tasmik Progress
                            </div>

                            <div class="surah-progress">
                                <div class="surah-name">
                                    <span>Surah Al-Baqarah</span>
                                    <span class="arabic-text">البقرة</span>
                                </div>
                                <div class="progress-container">
                                    <div class="mockup-progress">
                                        <div class="progress-fill" style="width: 78%;"></div>
                                    </div>
                                    <small style="color: rgba(255,255,255,0.9); font-size: 0.8rem;">Verses 1-78 of 286</small>
                                </div>
                            </div>

                            <div class="surah-progress">
                                <div class="surah-name">
                                    <span>Surah Al-Imran</span>
                                    <span class="arabic-text">آل عمران</span>
                                </div>
                                <div class="progress-container">
                                    <div class="mockup-progress">
                                        <div class="progress-fill" style="width: 45%;"></div>
                                    </div>
                                    <small style="color: rgba(255,255,255,0.9); font-size: 0.8rem;">Verses 1-45 of 200</small>
                                </div>
                            </div>

                            <div class="verification-status">
                                <i class="fas fa-user-check" style="color: #4CAF50;"></i>
                                <div class="teacher-verification">
                                    <span>Verified by Ustaz Rahman</span>
                                    <i class="fas fa-check" style="color: #4CAF50; font-size: 0.7rem;"></i>
                                </div>
                            </div>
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
                <div class="col-6 col-lg-3">
                    <div class="stat-card-modern fade-in-up">
                        <span class="stat-number">4</span>
                        <span class="stat-label">User Roles</span>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card-modern fade-in-up stagger-1">
                        <span class="stat-number">18+</span>
                        <span class="stat-label">Core Features</span>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="stat-card-modern fade-in-up stagger-2">
                        <span class="stat-number">100%</span>
                        <span class="stat-label">Digital Tracking</span>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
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
    <!-- <section id="technology" class="tech-stack">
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
    </section> -->

    <!-- Testimonials Section (Replacing Technology Stack) -->
    <section id="testimonials" class="testimonials">
        <div class="container">
            <div class="section-header fade-in-up">
                <div class="section-subtitle">What People Say</div>
                <h2 class="section-title">User Testimonials</h2>
                <p class="section-description">Real feedback from students, teachers, and administrators who use TasmikPro every day</p>
            </div>
            <div class="testimonial-grid">
                <div class="testimonial-card fade-in-up">
                    <div class="testimonial-content">
                        <div class="quote-icon">
                            <i class="fas fa-quote-left"></i>
                        </div>
                        <p class="testimonial-text">TasmikPro transformed how I track my students' Quran memorization progress. The verification system saves hours of administrative work, and the analytics help me identify struggling students immediately.</p>
                        <div class="testimonial-rating">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                    <div class="testimonial-author">
                        <div class="author-avatar">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <div class="author-info">
                            <h5 class="author-name">Ustaz Rahman</h5>
                            <p class="author-role">Senior Quran Teacher</p>
                        </div>
                    </div>
                </div>

                <div class="testimonial-card fade-in-up stagger-1">
                    <div class="testimonial-content">
                        <div class="quote-icon">
                            <i class="fas fa-quote-left"></i>
                        </div>
                        <p class="testimonial-text">The dashboard makes it easy to see how much I've improved! I love getting instant feedback on my recitations and being able to schedule live sessions when I need extra help with difficult verses.</p>
                        <div class="testimonial-rating">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                    <div class="testimonial-author">
                        <div class="author-avatar">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <div class="author-info">
                            <h5 class="author-name">Ahmad Firdaus</h5>
                            <p class="author-role">Student, Darjah 5 Huffaz</p>
                        </div>
                    </div>
                </div>

                <div class="testimonial-card fade-in-up stagger-2">
                    <div class="testimonial-content">
                        <div class="quote-icon">
                            <i class="fas fa-quote-left"></i>
                        </div>
                        <p class="testimonial-text">As a parent, I finally feel connected to my child's Quran education. I can see their daily progress, understand their strengths and weaknesses, and better support their memorization journey.</p>
                        <div class="testimonial-rating">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star-half-alt"></i>
                        </div>
                    </div>
                    <div class="testimonial-author">
                        <div class="author-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="author-info">
                            <h5 class="author-name">Puan Norizan</h5>
                            <p class="author-role">Parent</p>
                        </div>
                    </div>
                </div>

                <div class="testimonial-card fade-in-up stagger-3">
                    <div class="testimonial-content">
                        <div class="quote-icon">
                            <i class="fas fa-quote-left"></i>
                        </div>
                        <p class="testimonial-text">The comprehensive reports generated by TasmikPro have helped us make data-driven decisions about our Tahfiz program. We've seen a 40% increase in student retention since implementing this system.</p>
                        <div class="testimonial-rating">
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                            <i class="fas fa-star"></i>
                        </div>
                    </div>
                    <div class="testimonial-author">
                        <div class="author-avatar">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <div class="author-info">
                            <h5 class="author-name">Tuan Haji Zakir</h5>
                            <p class="author-role">School Administrator</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <style>
        /* Testimonials Section Styling */
        .testimonials {
            padding: 8rem 0;
            background: white;
            position: relative;
        }

        .testimonials::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%2327bb85' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            opacity: 0.5;
            z-index: 0;
        }

        .testimonial-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin-top: 4rem;
            position: relative;
            z-index: 1;
        }

        .testimonial-card {
            background: white;
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 10px 40px rgba(4, 128, 96, 0.08);
            transition: all 0.4s ease;
            position: relative;
            border: 1px solid rgba(5, 150, 105, 0.05);
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .testimonial-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 60px rgba(4, 128, 96, 0.15);
        }

        .quote-icon {
            font-size: 2.5rem;
            color: var(--islamic-primary);
            opacity: 0.2;
            margin-bottom: 1.5rem;
        }

        .testimonial-text {
            color: var(--text-dark);
            font-size: 1.1rem;
            line-height: 1.8;
            margin-bottom: 1.5rem;
            font-style: italic;
            position: relative;
        }

        .testimonial-rating {
            color: #FFB800;
            font-size: 1.1rem;
            margin-bottom: 2rem;
        }

        .testimonial-author {
            display: flex;
            align-items: center;
            margin-top: auto;
        }

        .author-avatar {
            width: 55px;
            height: 55px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            color: white;
            font-size: 1.4rem;
        }

        .author-name {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            margin-bottom: 0.25rem;
            font-size: 1.1rem;
            color: var(--text-dark);
        }

        .author-role {
            font-size: 0.9rem;
            color: var(--islamic-primary);
            margin-bottom: 0;
        }

        @media (max-width: 768px) {
            .testimonial-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>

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
                        <a href="https://github.com/SyahmiZaid/TasmikPro" target="_blank" rel="noopener" aria-label="GitHub"><i class="fab fa-github"></i></a>
                        <a href="mailto:info@tasmikpro.com" aria-label="Email"><i class="fas fa-envelope"></i></a>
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
                    <span class="footer-item">PHP Backend</span>
                    <span class="footer-item">MySQL Database</span>
                    <span class="footer-item">JavaScript</span>
                    <span class="footer-item">Bootstrap UI</span>
                    <span class="footer-item">Jitsi Integration</span>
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
                    <a href="https://www.google.com/maps/search/?api=1&amp;query=Batu+Pahat%2C+Johor" target="_blank" rel="noopener"><i class="fas fa-map-marker-alt me-2"></i>Batu Pahat, Johor</a>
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

            if (toggleMenu && headerNav) {
                const closeMenu = function() {
                    headerNav.classList.remove('show');
                    toggleMenu.innerHTML = '<i class="fas fa-bars"></i>';
                };

                toggleMenu.addEventListener('click', function() {
                    headerNav.classList.toggle('show');
                    this.innerHTML = headerNav.classList.contains('show') ?
                        '<i class="fas fa-times"></i>' : '<i class="fas fa-bars"></i>';
                });

                // Close the menu once a link in it is tapped
                headerNav.querySelectorAll('a').forEach(function(link) {
                    link.addEventListener('click', closeMenu);
                });

                // Close the menu when tapping anywhere outside the header
                document.addEventListener('click', function(e) {
                    if (headerNav.classList.contains('show') && !e.target.closest('.floating-header')) {
                        closeMenu();
                    }
                });
            }
        });

        // Enhanced floating header behavior
        window.addEventListener('scroll', function() {
            const floatingHeader = document.querySelector('.floating-header');

            if (floatingHeader) {
                if (window.scrollY > 100) {
                    floatingHeader.style.top = '10px';
                    floatingHeader.style.background = 'rgba(255, 255, 255, 0.95)';
                    floatingHeader.style.boxShadow = '0 10px 30px rgba(4, 128, 96, 0.15)';
                } else {
                    floatingHeader.style.top = '20px';
                    floatingHeader.style.background = 'rgba(255, 255, 255, 0.7)';
                    floatingHeader.style.boxShadow = '0 10px 30px rgba(0, 0, 0, 0.05)';
                }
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
            const heroPattern = document.querySelector('.hero::before');
            // Note: CSS pseudo-elements can't be directly manipulated, so this effect is subtle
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

        // Scroll indicator click handler
        document.addEventListener('DOMContentLoaded', function() {
            const scrollIndicator = document.querySelector('.scroll-indicator');
            if (scrollIndicator) {
                scrollIndicator.addEventListener('click', function() {
                    const statsSection = document.querySelector('.stats');
                    if (statsSection) {
                        statsSection.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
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
    </script>
</body>

</html>