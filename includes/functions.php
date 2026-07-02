<?php
/**
 * MedConnect - Shared Helper Functions
 * Includes security sanitization, notifications, and smart matching logic
 */

require_once __DIR__ . '/../config.php';

// Sanitize user inputs to prevent XSS
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

// Restrict access to logged-in users
function requireLogin() {
    if (!isLoggedIn()) {
        setToast('Please login to access this page.', 'warning');
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

// Restrict access to specific roles
function requireRole($allowedRoles) {
    requireLogin();
    if (is_string($allowedRoles)) {
        $allowedRoles = [$allowedRoles];
    }
    
    if (!in_array($_SESSION['user_role'], $allowedRoles)) {
        setToast('You are not authorized to view this page.', 'error');
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
    
    // Check if account status is active
    $db = getDBConnection();
    $stmt = $db->prepare("SELECT status FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    if (!$user || $user['status'] === 'suspended') {
        session_destroy();
        header('Location: ' . BASE_URL . '/login.php?error=suspended');
        exit;
    }
    
    if ($_SESSION['user_role'] === 'doctor' && $user['status'] === 'pending') {
        // Allow doctor to see their pending state but block other dashboard features
        $currentScript = basename($_SERVER['SCRIPT_NAME']);
        if ($currentScript !== 'index.php' && dirname($_SERVER['SCRIPT_NAME']) === '/doctor') {
            header('Location: ' . BASE_URL . '/doctor/index.php');
            exit;
        }
    }
}

// Set global system notification toasts
function setToast($message, $type = 'success') {
    $_SESSION['toast'] = [
        'message' => $message,
        'type' => $type
    ];
}

// Retrieve toast notifications
function getToast() {
    if (isset($_SESSION['toast'])) {
        $toast = $_SESSION['toast'];
        unset($_SESSION['toast']);
        return $toast;
    }
    return null;
}

// Create inside-app notification banner
function addNotification($userId, $message, $type = 'general', $link = null) {
    try {
        $db = getDBConnection();
        $stmt = $db->prepare("INSERT INTO notifications (user_id, message, type, link) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$userId, $message, $type, $link]);
    } catch (PDOException $e) {
        return false;
    }
}

// Get doctor aggregate rating summary
function getDoctorRatingSummary($doctorId) {
    $db = getDBConnection();
    $stmt = $db->prepare("SELECT COUNT(*) as count, COALESCE(AVG(rating), 0) as avg_rating FROM reviews WHERE doctor_id = ?");
    $stmt->execute([$doctorId]);
    return $stmt->fetch();
}

// Smart Matching Algorithm: Match symptoms to available doctors
function findDoctorsBySymptom($symptomQuery) {
    $db = getDBConnection();
    
    // Match specialization via symptoms
    $stmt = $db->prepare("
        SELECT s.id as spec_id, s.name as spec_name 
        FROM specializations s
        JOIN symptom_specialization ss ON ss.specialization_id = s.id
        WHERE ss.symptom_name LIKE ?
    ");
    $stmt->execute(["%$symptomQuery%"]);
    $specialization = $stmt->fetch();
    
    if (!$specialization) {
        return [];
    }
    
    // Find all approved doctors under this specialization
    $docStmt = $db->prepare("
        SELECT d.*, u.email, s.name as spec_name
        FROM doctors d
        JOIN users u ON d.user_id = u.id
        JOIN specializations s ON d.specialization_id = s.id
        WHERE d.specialization_id = ? AND u.status = 'approved'
    ");
    $docStmt->execute([$specialization['spec_id']]);
    $doctors = $docStmt->fetchAll();
    
    $results = [];
    foreach ($doctors as $doctor) {
        $rating = getDoctorRatingSummary($doctor['id']);
        $nextSlot = getDoctorNextAvailableSlot($doctor['id']);
        
        $results[] = [
            'id' => $doctor['id'],
            'full_name' => $doctor['full_name'],
            'qualifications' => $doctor['qualifications'],
            'experience' => $doctor['experience'],
            'consultation_fee' => $doctor['consultation_fee'],
            'profile_photo' => $doctor['profile_photo'],
            'specialization' => $doctor['spec_name'],
            'rating' => round($rating['avg_rating'], 1),
            'rating_count' => $rating['count'],
            'next_available_slot' => $nextSlot
        ];
    }
    
    return $results;
}

// Compute the next available schedule slot for a doctor
function getDoctorNextAvailableSlot($doctorId) {
    $db = getDBConnection();
    
    // 1. Get doctor schedules
    $stmt = $db->prepare("SELECT day_of_week, start_time, end_time FROM schedules WHERE doctor_id = ?");
    $stmt->execute([$doctorId]);
    $schedules = $stmt->fetchAll();
    
    if (empty($schedules)) {
        return 'No scheduled working hours.';
    }
    
    // Search within the next 7 days starting today
    $today = new DateTime();
    
    for ($i = 0; $i < 7; $i++) {
        $checkDate = clone $today;
        $checkDate->modify("+$i day");
        $dayName = $checkDate->format('l'); // e.g. Monday
        
        foreach ($schedules as $sched) {
            if ($sched['day_of_week'] === $dayName) {
                // Generate slots hourly between start_time and end_time
                $start = new DateTime($checkDate->format('Y-m-d') . ' ' . $sched['start_time']);
                $end = new DateTime($checkDate->format('Y-m-d') . ' ' . $sched['end_time']);
                
                while ($start < $end) {
                    $timeStr = $start->format('H:i:s');
                    $dateStr = $start->format('Y-m-d');
                    
                    // Check if this slot is already booked in appointments table
                    $bookCheck = $db->prepare("
                        SELECT COUNT(*) FROM appointments 
                        WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status != 'cancelled'
                    ");
                    $bookCheck->execute([$doctorId, $dateStr, $timeStr]);
                    $isBooked = $bookCheck->fetchColumn();
                    
                    // Also make sure it's in the future if booking for today
                    if (!$isBooked && ($start > $today)) {
                        return $start->format('l, M j \a\t g:i A');
                    }
                    
                    $start->modify('+1 hour'); // 1-hour slots
                }
            }
        }
    }
    
    return 'Fully booked this week.';
}
