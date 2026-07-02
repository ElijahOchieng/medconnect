<?php
/**
 * MedConnect - Doctor Dashboard
 * Covers Today's Appointments, Earnings counter, calendar visits list, and ratings.
 * Shows pending verification screen if account is not approved.
 */
require_once '../config.php';
require_once '../includes/functions.php';

// Authorize doctor (requires login check + handles pending routing internally)
requireRole('doctor');

$db = getDBConnection();
$doctorId = null;
$status = '';

// Get doctor details
$stmt = $db->prepare("
    SELECT d.*, u.status 
    FROM doctors d 
    JOIN users u ON d.user_id = u.id 
    WHERE d.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$doctor = $stmt->fetch();

if ($doctor) {
    $doctorId = $doctor['id'];
    $status = $doctor['status'];
} else {
    setToast('Profile records not found.', 'error');
    header('Location: ../logout.php');
    exit;
}

// Handle Appointment Status Changes (AJAX or standard POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        setToast('CSRF check failed.', 'error');
    } else {
        $apptId = (int)$_POST['appt_id'];
        $newStatus = sanitizeInput($_POST['status_value']);
        
        if (in_array($newStatus, ['confirmed', 'completed', 'cancelled'])) {
            // Verify ownership
            $chk = $db->prepare("SELECT doctor_id, patient_id FROM appointments WHERE id = ?");
            $chk->execute([$apptId]);
            $apptData = $chk->fetch();
            
            if ($apptData && $apptData['doctor_id'] == $doctorId) {
                $upd = $db->prepare("UPDATE appointments SET status = ? WHERE id = ?");
                $upd->execute([$newStatus, $apptId]);
                
                // Fetch patient user ID
                $patUser = $db->prepare("SELECT user_id FROM patients WHERE id = ?");
                $patUser->execute([$apptData['patient_id']]);
                $patUserId = $patUser->fetchColumn();
                
                $notif = "Your appointment status was updated to " . strtoupper($newStatus) . " by " . $doctor['full_name'];
                addNotification($patUserId, $notif, 'appointment', 'patient/index.php');
                
                setToast("Appointment status changed to " . $newStatus, 'success');
            } else {
                setToast("Unauthorized appointment action.", 'error');
            }
        }
    }
    header('Location: index.php');
    exit;
}

// ----------------- PENDING VERIFICATION SCREEN -----------------
if ($status === 'pending') {
    require_once '../includes/header.php';
    ?>
    <div class="container" style="min-height: 80vh; display: flex; justify-content: center; align-items: center; padding: 60px 0;">
        <div class="glass-panel" style="width: 100%; max-width: 580px; text-align: center; border-color: rgba(245, 158, 11, 0.3);">
            <div style="font-size: 3.5rem; color: var(--warning); margin-bottom: 20px; animation: pulse 2s infinite;">
                <i class="fa-solid fa-user-clock"></i>
            </div>
            <h2 style="font-size: 1.8rem; margin-bottom: 10px;">Verification Underway</h2>
            <p style="color: var(--text-secondary); line-height: 1.6; font-size: 1rem; margin-bottom: 30px;">
                Welcome, <strong><?php echo htmlspecialchars($doctor['full_name']); ?></strong>! Your professional medical credentials, license numbers, and qualifications are currently undergoing regulatory checks by hospital administration.
            </p>
            <div style="background: rgba(245, 158, 11, 0.08); border: 1px dashed var(--warning); border-radius: 12px; padding: 15px; margin-bottom: 30px; text-align: left; font-size: 0.9rem; color: var(--text-secondary);">
                <strong>Credentials under review:</strong><br>
                • Medical License: <code><?php echo htmlspecialchars($doctor['license_number']); ?></code><br>
                • Certification: <?php echo htmlspecialchars($doctor['qualifications']); ?><br>
                • Assigned Specialization ID: <?php echo $doctor['specialization_id']; ?>
            </div>
            <p style="color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 20px;">
                You will receive full access to scheduling portals, patient charts, and video clinics once your profile status transitions to "Approved".
            </p>
            <a href="../logout.php" class="btn btn-secondary"><i class="fa-solid fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    <style>
        @keyframes pulse {
            0% { transform: scale(1); opacity: 0.8; }
            50% { transform: scale(1.05); opacity: 1; }
            100% { transform: scale(1); opacity: 0.8; }
        }
    </style>
    <?php
    require_once '../includes/footer.php';
    exit;
}

// ----------------- FULL APPROVED DASHBOARD -----------------

// Fetch analytics summaries
$todayDate = date('Y-m-d');

// Today's appointments count
$todayCountStmt = $db->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND status != 'cancelled'");
$todayCountStmt->execute([$doctorId, $todayDate]);
$todayCount = $todayCountStmt->fetchColumn();

// Earnings Calculation
$earningsStmt = $db->prepare("
    SELECT COUNT(*) * ? as total 
    FROM appointments 
    WHERE doctor_id = ? AND status = 'completed'
");
$earningsStmt->execute([$doctor['consultation_fee'], $doctorId]);
$earnings = $earningsStmt->fetchColumn() ?: 0.00;

// Unique patients count
$patCountStmt = $db->prepare("SELECT COUNT(DISTINCT patient_id) FROM appointments WHERE doctor_id = ?");
$patCountStmt->execute([$doctorId]);
$patientCount = $patCountStmt->fetchColumn();

// Today's appointments list
$todayListStmt = $db->prepare("
    SELECT a.*, p.full_name as patient_name, p.dob, p.gender, p.blood_group, pr.id as prescription_id
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    LEFT JOIN prescriptions pr ON pr.appointment_id = a.id
    WHERE a.doctor_id = ? AND a.appointment_date = ?
    ORDER BY a.appointment_time ASC
");
$todayListStmt->execute([$doctorId, $todayDate]);
$todayAppointments = $todayListStmt->fetchAll();

// Upcoming appointments (next 14 days)
$upcomingStmt = $db->prepare("
    SELECT a.*, p.full_name as patient_name
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    WHERE a.doctor_id = ? AND a.appointment_date > ? AND a.status IN ('pending', 'confirmed')
    ORDER BY a.appointment_date ASC, a.appointment_time ASC
    LIMIT 5
");
$upcomingStmt->execute([$doctorId, $todayDate]);
$upcomingAppointments = $upcomingStmt->fetchAll();

// Rating average
$ratingData = getDoctorRatingSummary($doctorId);

// Fetch recent reviews
$revStmt = $db->prepare("
    SELECT r.*, p.full_name as patient_name 
    FROM reviews r
    JOIN patients p ON r.patient_id = p.id
    WHERE r.doctor_id = ?
    ORDER BY r.created_at DESC
    LIMIT 3
");
$revStmt->execute([$doctorId]);
$reviews = $revStmt->fetchAll();

$csrf_token = generateCSRFToken();
require_once '../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-profile">
            <div style="position: relative;">
                <img src="<?php echo BASE_URL; ?>/uploads/<?php echo $doctor['profile_photo']; ?>" onerror="this.src='../assets/images/default-doctor.png'" alt="Doctor Avatar">
                <span style="position: absolute; bottom: 5px; right: 5px; width: 14px; height: 14px; background: var(--success); border: 2.5px solid var(--bg-sidebar); border-radius: 50%;"></span>
            </div>
            <div>
                <h3><?php echo htmlspecialchars($doctor['full_name']); ?></h3>
                <p>APPROVED CLINICIAN</p>
            </div>
        </div>
        <ul class="sidebar-menu">
            <li><a href="index.php" class="active"><i class="fa-solid fa-chart-line"></i> Summary Stats</a></li>
            <li><a href="schedule.php"><i class="fa-solid fa-calendar-days"></i> Configure Schedule</a></li>
            <li><a href="patients.php"><i class="fa-solid fa-hospital-user"></i> My Patients Chart</a></li>
            <li><a href="../telemessage.php"><i class="fa-solid fa-comments"></i> Virtual Clinic Chat</a></li>
        </ul>
    </aside>

    <!-- Content -->
    <section class="dashboard-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <div>
                <h1 style="font-size: 2rem;">Clinician Dashboard</h1>
                <p style="color: var(--text-secondary); font-size: 0.95rem;">Manage appointments, evaluate charts, write prescriptions, and chat with patients.</p>
            </div>
            <a href="schedule.php" class="btn btn-secondary"><i class="fa-solid fa-cog"></i> Calendar Settings</a>
        </div>

        <!-- Dashboard Stats Grid -->
        <div class="dashboard-stats-grid">
            <div class="stat-widget">
                <div class="stat-widget-info">
                    <h4>Today's Visits</h4>
                    <p><?php echo $todayCount; ?></p>
                </div>
                <div class="stat-widget-icon"><i class="fa-solid fa-user-check"></i></div>
            </div>

            <div class="stat-widget">
                <div class="stat-widget-info">
                    <h4>Total Patients</h4>
                    <p><?php echo $patientCount; ?></p>
                </div>
                <div class="stat-widget-icon"><i class="fa-solid fa-users"></i></div>
            </div>

            <div class="stat-widget">
                <div class="stat-widget-info">
                    <h4>Earnings Summary</h4>
                    <p style="color: var(--success); font-size: 1.6rem;">$<?php echo number_format($earnings, 2); ?></p>
                </div>
                <div class="stat-widget-icon"><i class="fa-solid fa-hand-holding-dollar"></i></div>
            </div>

            <div class="stat-widget">
                <div class="stat-widget-info">
                    <h4>Rating Stats</h4>
                    <div style="color: var(--warning); font-size: 0.85rem; margin-top: 5px;">
                        <i class="fa-solid fa-star"></i> <?php echo round($ratingData['avg_rating'], 1); ?> 
                        <span style="color: var(--text-secondary); font-size: 0.75rem;">(<?php echo $ratingData['count']; ?> reviews)</span>
                    </div>
                </div>
                <div class="stat-widget-icon"><i class="fa-solid fa-star-half-stroke"></i></div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1.25fr 0.75fr; gap: 30px;">
            <!-- Today's Visits Board -->
            <div class="glass-panel" style="padding: 24px;">
                <h3 style="font-size: 1.2rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                    <i class="fa-solid fa-calendar-day" style="color: var(--accent);"></i> Today's Schedule (<?php echo date('M j, Y'); ?>)
                </h3>
                
                <?php if (empty($todayAppointments)): ?>
                    <div style="text-align: center; padding: 40px 0; color: var(--text-secondary);">
                        <i class="fa-solid fa-calendar-xmark" style="font-size: 2.5rem; opacity: 0.3; margin-bottom: 15px; display: block;"></i>
                        No appointments booked for today.
                    </div>
                <?php else: ?>
                    <div class="table-panel" style="padding: 0; border: none; background: transparent;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Patient</th>
                                    <th>Time Slot</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($todayAppointments as $appt): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($appt['patient_name']); ?></strong><br>
                                            <span style="font-size: 0.8rem; color: var(--text-secondary);">Blood: <?php echo htmlspecialchars($appt['blood_group'] ?: 'U'); ?> • Gender: <?php echo htmlspecialchars($appt['gender']); ?></span>
                                        </td>
                                        <td><strong><?php echo date('g:i A', strtotime($appt['appointment_time'])); ?></strong></td>
                                        <td><span class="status-pill <?php echo $appt['status']; ?>"><?php echo $appt['status']; ?></span></td>
                                        <td>
                                            <div style="display: flex; gap: 8px;">
                                                <?php if ($appt['status'] === 'pending'): ?>
                                                    <form method="POST" action="index.php" style="margin: 0;">
                                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                        <input type="hidden" name="appt_id" value="<?php echo $appt['id']; ?>">
                                                        <input type="hidden" name="status_value" value="confirmed">
                                                        <button type="submit" name="update_status" class="btn btn-primary" style="padding: 6px 12px; font-size: 0.75rem; border-radius: 6px;">
                                                            Confirm
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                
                                                <?php if ($appt['status'] !== 'completed' && $appt['status'] !== 'cancelled'): ?>
                                                    <a href="../telemessage.php?appt_id=<?php echo $appt['id']; ?>" class="btn btn-primary" style="padding: 6px 12px; font-size: 0.75rem; border-radius: 6px; background: var(--accent-grad);">
                                                        <i class="fa-solid fa-video"></i> Connect
                                                    </a>
                                                    
                                                    <!-- Actions dropdown or quick Complete trigger -->
                                                    <form method="POST" action="index.php" style="margin: 0;">
                                                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                        <input type="hidden" name="appt_id" value="<?php echo $appt['id']; ?>">
                                                        <input type="hidden" name="status_value" value="completed">
                                                        <button type="submit" name="update_status" class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.75rem; border-radius: 6px; border-color: var(--success); color: var(--success);" onclick="return confirm('Mark appointment as completed?')">
                                                            Complete
                                                        </button>
                                                    </form>
                                                <?php endif; ?>

                                                <?php if ($appt['status'] === 'completed'): ?>
                                                    <?php if (empty($appt['prescription_id'])): ?>
                                                        <a href="prescription-create.php?appt_id=<?php echo $appt['id']; ?>" class="btn btn-primary" style="padding: 6px 12px; font-size: 0.75rem; border-radius: 6px;">
                                                            + Prescription
                                                        </a>
                                                    <?php else: ?>
                                                        <span style="font-size: 0.8rem; color: var(--success); font-weight: 600;"><i class="fa-solid fa-file-circle-check"></i> Issued</span>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Side Widgets Panel (Recent Reviews + Upcoming Visits) -->
            <div style="display: flex; flex-direction: column; gap: 30px;">
                <!-- Upcoming visits -->
                <div class="glass-panel" style="padding: 24px;">
                    <h3 style="font-size: 1.15rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                        <i class="fa-solid fa-calendar-alt" style="color: var(--accent);"></i> Upcoming Schedule
                    </h3>
                    
                    <?php if (empty($upcomingAppointments)): ?>
                        <p style="color: var(--text-secondary); text-align: center; font-size: 0.85rem;">No bookings this week.</p>
                    <?php else: ?>
                        <ul style="list-style: none; display: flex; flex-direction: column; gap: 15px;">
                            <?php foreach ($upcomingAppointments as $appt): ?>
                                <li style="display: flex; justify-content: space-between; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                                    <div>
                                        <strong style="font-size: 0.95rem;"><?php echo htmlspecialchars($appt['patient_name']); ?></strong><br>
                                        <span style="font-size: 0.8rem; color: var(--text-secondary);"><?php echo date('l, M j', strtotime($appt['appointment_date'])); ?></span>
                                    </div>
                                    <div style="text-align: right;">
                                        <strong style="color: var(--accent); font-size: 0.9rem;"><?php echo date('g:i A', strtotime($appt['appointment_time'])); ?></strong><br>
                                        <span class="status-pill <?php echo $appt['status']; ?>" style="font-size: 0.65rem; padding: 2px 6px;"><?php echo $appt['status']; ?></span>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <!-- Patient Reviews -->
                <div class="glass-panel" style="padding: 24px;">
                    <h3 style="font-size: 1.15rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                        <i class="fa-solid fa-star" style="color: var(--accent);"></i> Recent Patient Evaluations
                    </h3>
                    
                    <?php if (empty($reviews)): ?>
                        <p style="color: var(--text-secondary); text-align: center; font-size: 0.85rem;">No reviews submitted yet.</p>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 15px;">
                            <?php foreach ($reviews as $rev): ?>
                                <div style="background: rgba(0,0,0,0.15); border: 1px solid var(--border-color); border-radius: 12px; padding: 12px;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                                        <strong style="font-size: 0.85rem;"><?php echo htmlspecialchars($rev['patient_name']); ?></strong>
                                        <span style="color: var(--warning); font-size: 0.75rem;">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fa-<?php echo $i <= $rev['rating'] ? 'solid' : 'regular'; ?> fa-star"></i>
                                            <?php endfor; ?>
                                        </span>
                                    </div>
                                    <p style="color: var(--text-secondary); font-size: 0.8rem; line-height: 1.4; font-style: italic;">
                                        "<?php echo htmlspecialchars($rev['review_text']); ?>"
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</div>

<?php require_once '../includes/footer.php'; ?>
