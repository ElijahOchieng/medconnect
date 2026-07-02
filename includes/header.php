<?php
/**
 * MedConnect - Global Application Header
 * Loads stylesheets, establishes themes, renders particle BG & loader
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/functions.php';

$currentRole = isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'guest';
$isLoggedIn = isLoggedIn();
?>
<!DOCTYPE html>
<html lang="en" data-theme="midnight">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MedConnect - Smart Appointment & Telemedicine</title>
    
    <!-- Fonts and Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
</head>
<body>
    <!-- Premium Loading Screen -->
    <div id="loader-wrapper">
        <div class="loader"></div>
    </div>
    <script>
        (function () {
            function hideLoader() {
                var loader = document.getElementById('loader-wrapper');
                if (!loader) return;
                loader.style.opacity = '0';
                loader.style.visibility = 'hidden';
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', function () {
                    window.setTimeout(hideLoader, 400);
                });
            } else {
                window.setTimeout(hideLoader, 400);
            }

            window.setTimeout(hideLoader, 5000);
        }());
    </script>

    <!-- Interactive Particle Background Canvas -->
    <canvas id="particle-canvas"></canvas>
    
    <!-- Mesh gradient backup for Glass theme -->
    <div class="mesh-gradient-bg"></div>

    <!-- Navigation Header -->
    <header class="main-header">
        <div class="container nav-container">
            <a href="<?php echo BASE_URL; ?>/index.php" class="logo">
                <i class="fa-solid fa-heart-pulse"></i> Med<span>Connect</span>
            </a>
            
            <nav style="display: flex; align-items: center; gap: 30px;">
                <ul class="nav-links">
                    <li><a href="<?php echo BASE_URL; ?>/index.php">Home</a></li>
                    <?php if ($isLoggedIn): ?>
                        <li><a href="<?php echo BASE_URL; ?>/dashboard.php">Dashboard</a></li>
                        <?php if ($currentRole === 'patient'): ?>
                            <li><a href="<?php echo BASE_URL; ?>/patient/book.php">Book Appointment</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/patient/medical-records.php">Medical Timeline</a></li>
                        <?php elseif ($currentRole === 'doctor'): ?>
                            <li><a href="<?php echo BASE_URL; ?>/doctor/schedule.php">My Schedule</a></li>
                            <li><a href="<?php echo BASE_URL; ?>/doctor/patients.php">Patients list</a></li>
                        <?php elseif ($currentRole === 'admin'): ?>
                            <li><a href="<?php echo BASE_URL; ?>/admin/index.php?tab=approvals">Approvals</a></li>
                        <?php endif; ?>
                    <?php else: ?>
                        <li><a href="<?php echo BASE_URL; ?>/index.php#how-it-works">How It Works</a></li>
                        <li><a href="<?php echo BASE_URL; ?>/index.php#faq">FAQs</a></li>
                    <?php endif; ?>
                </ul>
                
                <!-- Theme Switcher -->
                <div class="theme-dropdown">
                    <button class="theme-btn" id="theme-toggle-btn">
                        <i class="fa-solid fa-palette"></i> Themes
                    </button>
                    <div class="theme-menu" id="theme-dropdown-menu">
                        <button data-set-theme="midnight"><i class="fa-solid fa-moon"></i> Midnight Blue</button>
                        <button data-set-theme="purple"><i class="fa-solid fa-wand-magic-sparkles"></i> Neon Purple</button>
                        <button data-set-theme="green"><i class="fa-solid fa-seedling"></i> Emerald Green</button>
                        <button data-set-theme="cyberpunk"><i class="fa-solid fa-bolt"></i> Cyberpunk</button>
                        <button data-set-theme="glass"><i class="fa-solid fa-cubes"></i> Glassmorphism</button>
                        <button data-set-theme="light"><i class="fa-solid fa-sun"></i> Pure Light</button>
                    </div>
                </div>

                <!-- Session Auth Actions -->
                <div style="display: flex; gap: 12px; align-items: center;">
                    <?php if ($isLoggedIn): ?>
                        <a href="<?php echo BASE_URL; ?>/logout.php" class="btn btn-secondary" style="padding: 8px 18px; font-size: 0.85rem;">
                            <i class="fa-solid fa-sign-out-alt"></i> Logout
                        </a>
                    <?php else: ?>
                        <a href="<?php echo BASE_URL; ?>/login.php" class="btn btn-secondary" style="padding: 8px 18px; font-size: 0.85rem;">Login</a>
                        <a href="<?php echo BASE_URL; ?>/register.php" class="btn btn-primary" style="padding: 8px 18px; font-size: 0.85rem;">Sign Up</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <!-- Content Area Starts -->
    <main>
