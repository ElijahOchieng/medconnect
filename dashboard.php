<?php
/**
 * MedConnect - Dashboard Gateway Router
 * Resolves active user session roles and routes them to their specific views
 */
require_once 'config.php';
require_once 'includes/functions.php';

// Force authentication
requireLogin();

// Route based on role
switch ($_SESSION['user_role']) {
    case 'admin':
        header('Location: admin/index.php');
        exit;
    case 'doctor':
        header('Location: doctor/index.php');
        exit;
    case 'patient':
        header('Location: patient/index.php');
        exit;
    default:
        // Invalid or corrupt session fallback
        session_destroy();
        header('Location: login.php?error=corrupt_session');
        exit;
}
