<?php
/**
 * MedConnect - Patient Dashboard
 * Shows statistics widgets, upcoming appointments, prescriptions, and health indicators
 */
require_once '../config.php';
require_once '../includes/functions.php';

// Authorize patient
requireRole('patient');

$db = getDBConnection();
$patientId = null;

// Get patient details
$stmt = $db->prepare("SELECT * FROM patients WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$patient = $stmt->fetch();

if ($patient) {
    $patientId = $patient['id'];
} else {
    setToast('Profile not found. Please re-register.', 'error');
    header('Location: ../logout.php');
    exit;
}

// Fetch upcoming appointments
$upcomingStmt = $db->prepare("
    SELECT a.*, d.full_name as doctor_name, s.name as spec_name 
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    JOIN specializations s ON d.specialization_id = s.id
    WHERE a.patient_id = ? AND a.appointment_date >= CURDATE() AND a.status IN ('pending', 'confirmed')
    ORDER BY a.appointment_date ASC, a.appointment_time ASC
");
$upcomingStmt->execute([$patientId]);
$upcomingAppointments = $upcomingStmt->fetchAll();

// Fetch appointment history
$historyStmt = $db->prepare("
    SELECT a.*, d.full_name as doctor_name, s.name as spec_name, r.rating
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    JOIN specializations s ON d.specialization_id = s.id
    LEFT JOIN reviews r ON r.appointment_id = a.id
    WHERE a.patient_id = ? AND (a.appointment_date < CURDATE() OR a.status IN ('completed', 'cancelled'))
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT 5
");
$historyStmt->execute([$patientId]);
$historyAppointments = $historyStmt->fetchAll();

// Fetch digital prescription count for summary widget
$presStmt = $db->prepare("SELECT COUNT(*) FROM prescriptions WHERE patient_id = ?");
$presStmt->execute([$patientId]);
$prescriptionCount = (int)$presStmt->fetchColumn();

require_once '../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar Navigation -->
    <aside class="sidebar">
        <div class="sidebar-profile">
            <div style="position: relative;">
                <img src="<?php echo BASE_URL; ?>/uploads/<?php echo $patient['profile_photo']; ?>" onerror="this.src='../assets/images/default.png'" alt="Patient Avatar">
                <span style="position: absolute; bottom: 5px; right: 5px; width: 14px; height: 14px; background: var(--success); border: 2.5px solid var(--bg-sidebar); border-radius: 50%;"></span>
            </div>
            <div>
                <h3><?php echo htmlspecialchars($patient['full_name']); ?></h3>
                <p>PATIENT PROFILE</p>
            </div>
        </div>
        
        <ul class="sidebar-menu">
            <li><a href="index.php" class="active"><i class="fa-solid fa-chart-line"></i> Summary Stats</a></li>
            <li><a href="book.php"><i class="fa-solid fa-calendar-plus"></i> Smart Booking</a></li>
            <li><a href="medical-records.php"><i class="fa-solid fa-notes-medical"></i> Health Records</a></li>
            <li><a href="prescriptions.php"><i class="fa-solid fa-prescription"></i> Prescriptions</a></li>
            <li><a href="../telemessage.php"><i class="fa-solid fa-comments"></i> Virtual Clinic Chat</a></li>
        </ul>
    </aside>

    <!-- Main Content Area -->
    <section class="dashboard-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <div>
                <h1 style="font-size: 2rem;">Welcome back, <?php echo htmlspecialchars(explode(' ', $patient['full_name'])[0]); ?></h1>
                <p style="color: var(--text-secondary); font-size: 0.95rem;">Here is a summary of your digital health records and visits.</p>
            </div>
            <a href="book.php" class="btn btn-primary"><i class="fa-solid fa-calendar-check"></i> Book Doctor</a>
        </div>

        <!-- Health Statistic Widgets -->
        <div class="dashboard-stats-grid">
            <div class="stat-widget">
                <div class="stat-widget-info">
                    <h4>Blood Group</h4>
                    <p style="color: var(--accent);"><?php echo htmlspecialchars($patient['blood_group'] ?: 'N/A'); ?></p>
                </div>
                <div class="stat-widget-icon"><i class="fa-solid fa-droplet"></i></div>
            </div>
            
            <div class="stat-widget">
                <div class="stat-widget-info">
                    <h4>Active Allergies</h4>
                    <p style="font-size: 1.1rem; font-weight: 600; color: var(--warning); margin-top: 10px;">
                        <?php 
                        $allergies = explode(',', $patient['allergies']);
                        echo htmlspecialchars(empty($patient['allergies']) ? 'None Recorded' : $allergies[0] . (count($allergies) > 1 ? ' + ' . (count($allergies)-1) : ''));
                        ?>
                    </p>
                </div>
                <div class="stat-widget-icon"><i class="fa-solid fa-shield-halved"></i></div>
            </div>

            <div class="stat-widget">
                <div class="stat-widget-info">
                    <h4>Booked Visits</h4>
                    <p><?php echo count($upcomingAppointments); ?></p>
                </div>
                <div class="stat-widget-icon"><i class="fa-solid fa-calendar-days"></i></div>
            </div>

            <div class="stat-widget">
                <div class="stat-widget-info">
                    <h4>E-Prescriptions</h4>
                    <p><?php echo $prescriptionCount; ?></p>
                </div>
                <div class="stat-widget-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 30px;">
            <!-- Upcoming Consultations Panel -->
            <div class="glass-panel" style="padding: 24px;">
                <h3 style="font-size: 1.2rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                    <i class="fa-solid fa-calendar-check" style="color: var(--accent);"></i> Upcoming Appointments
                </h3>
                
                <?php if (empty($upcomingAppointments)): ?>
                    <div style="text-align: center; padding: 40px 0; color: var(--text-secondary);">
                        <i class="fa-solid fa-calendar-xmark" style="font-size: 2.5rem; opacity: 0.3; margin-bottom: 15px; display: block;"></i>
                        No scheduled clinical visits found. Book an appointment above!
                    </div>
                <?php else: ?>
                    <div class="table-panel" style="padding: 0; border: none; background: transparent;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Doctor</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($upcomingAppointments as $appt): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($appt['doctor_name']); ?></strong><br>
                                            <span style="font-size: 0.8rem; color: var(--text-secondary);"><?php echo htmlspecialchars($appt['spec_name']); ?></span>
                                        </td>
                                        <td><?php echo date('M j, Y', strtotime($appt['appointment_date'])); ?></td>
                                        <td><?php echo date('g:i A', strtotime($appt['appointment_time'])); ?></td>
                                        <td><span class="status-pill <?php echo $appt['status']; ?>"><?php echo $appt['status']; ?></span></td>
                                        <td>
                                            <a href="../telemessage.php?appt_id=<?php echo $appt['id']; ?>" class="btn btn-primary" style="padding: 6px 12px; font-size: 0.8rem; border-radius: 6px;">
                                                <i class="fa-solid fa-video"></i> Connect
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Health Profile Info Quick Widget -->
            <div class="glass-panel" style="padding: 24px;">
                <h3 style="font-size: 1.2rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                    <i class="fa-solid fa-address-card" style="color: var(--accent);"></i> Medical Metadata
                </h3>
                <ul style="list-style: none; display: flex; flex-direction: column; gap: 15px;">
                    <li style="display: flex; justify-content: space-between;">
                        <span style="color: var(--text-secondary);">Date of Birth</span>
                        <strong><?php echo date('M j, Y', strtotime($patient['dob'])); ?></strong>
                    </li>
                    <li style="display: flex; justify-content: space-between;">
                        <span style="color: var(--text-secondary);">Gender</span>
                        <strong><?php echo htmlspecialchars($patient['gender']); ?></strong>
                    </li>
                    <li style="display: flex; justify-content: space-between;">
                        <span style="color: var(--text-secondary);">Emergency Contact</span>
                        <strong><?php echo htmlspecialchars($patient['emergency_contact'] ?: 'None Set'); ?></strong>
                    </li>
                    <li style="display: flex; flex-direction: column; gap: 5px; border-top: 1px solid var(--border-color); padding-top: 12px;">
                        <span style="color: var(--text-secondary); font-size: 0.85rem;">Active Medical Records</span>
                        <div style="background: rgba(0,0,0,0.2); border: 1px solid var(--border-color); border-radius: 8px; padding: 10px; font-size: 0.85rem;">
                            <?php echo htmlspecialchars($patient['medical_history'] ?: 'No primary history entries.'); ?>
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Appointment History Grid -->
        <div class="glass-panel" style="margin-top: 30px; padding: 24px;">
            <h3 style="font-size: 1.2rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                <i class="fa-solid fa-history" style="color: var(--accent);"></i> Past Consultation Summary
            </h3>
            
            <?php if (empty($historyAppointments)): ?>
                <p style="color: var(--text-secondary); text-align: center; padding: 20px 0;">No completed consultation records found.</p>
            <?php else: ?>
                <div class="table-panel" style="padding: 0; border: none; background: transparent;">
                    <table>
                        <thead>
                            <tr>
                                <th>Doctor</th>
                                <th>Date</th>
                                <th>Notes/Diagnosis</th>
                                <th>Rating Given</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historyAppointments as $appt): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($appt['doctor_name']); ?></strong><br>
                                        <span style="font-size: 0.8rem; color: var(--text-secondary);"><?php echo htmlspecialchars($appt['spec_name']); ?></span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($appt['appointment_date'])); ?></td>
                                    <td><span style="font-size: 0.85rem; color: var(--text-secondary);"><?php echo htmlspecialchars($appt['notes'] ?: 'No physician notes.'); ?></span></td>
                                    <td>
                                        <?php if ($appt['status'] === 'completed'): ?>
                                            <?php if ($appt['rating']): ?>
                                                <div style="color: var(--warning); font-size: 0.85rem;">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <i class="fa-<?php echo $i <= $appt['rating'] ? 'solid' : 'regular'; ?> fa-star"></i>
                                                    <?php endfor; ?>
                                                </div>
                                            <?php else: ?>
                                                <a href="reviews.php?appt_id=<?php echo $appt['id']; ?>" class="btn btn-secondary" style="padding: 4px 10px; font-size: 0.75rem; border-radius: 6px;">
                                                    Rate Visit
                                                </a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span style="color: var(--text-secondary); font-size: 0.8rem;">Cancelled</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="../telemessage.php?appt_id=<?php echo $appt['id']; ?>" class="btn btn-secondary" style="padding: 4px 10px; font-size: 0.75rem; border-radius: 6px;">
                                            View Chat
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php require_once '../includes/footer.php'; ?>
