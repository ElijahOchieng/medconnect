<?php
/**
 * MedConnect - Doctor Patients List
 * Lists all patients connected via appointments, with action items to add prescriptions or clinical records
 */
require_once '../config.php';
require_once '../includes/functions.php';

requireRole('doctor');

$db = getDBConnection();

// Get doctor details
$docStmt = $db->prepare("SELECT id FROM doctors WHERE user_id = ?");
$docStmt->execute([$_SESSION['user_id']]);
$doctor = $docStmt->fetch();
$doctorId = $doctor['id'];

// Get distinct patients who have booked with this doctor
$stmt = $db->prepare("
    SELECT DISTINCT p.*, u.email
    FROM patients p
    JOIN users u ON p.user_id = u.id
    JOIN appointments a ON a.patient_id = p.id
    WHERE a.doctor_id = ?
    ORDER BY p.full_name ASC
");
$stmt->execute([$doctorId]);
$patientsList = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-profile">
            <img src="<?php echo BASE_URL; ?>/uploads/<?php echo $_SESSION['user_id'] . '.png'; ?>" onerror="this.src='../assets/images/default-doctor.png'" alt="Avatar">
            <div>
                <h3>Clinician Patients</h3>
                <p>PORTAL ACCESSED</p>
            </div>
        </div>
        <ul class="sidebar-menu">
            <li><a href="index.php"><i class="fa-solid fa-chart-line"></i> Summary Stats</a></li>
            <li><a href="schedule.php"><i class="fa-solid fa-calendar-days"></i> Configure Schedule</a></li>
            <li><a href="patients.php" class="active"><i class="fa-solid fa-hospital-user"></i> My Patients Chart</a></li>
            <li><a href="../telemessage.php"><i class="fa-solid fa-comments"></i> Virtual Clinic Chat</a></li>
        </ul>
    </aside>

    <!-- Content -->
    <section class="dashboard-content">
        <div style="margin-bottom: 30px;">
            <h1 style="font-size: 2rem;">Connected Patients Directory</h1>
            <p style="color: var(--text-secondary);">Manage professional patient charts, review medical histories, issue prescriptions, and update diagnoses files.</p>
        </div>

        <div class="glass-panel" style="padding: 24px;">
            <h3 style="font-size: 1.15rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                <i class="fa-solid fa-users" style="color: var(--accent);"></i> Clinical Patients List
            </h3>

            <?php if (empty($patientsList)): ?>
                <div style="text-align: center; padding: 40px 0; color: var(--text-secondary);">
                    <i class="fa-solid fa-user-slash" style="font-size: 2.5rem; opacity: 0.3; margin-bottom: 15px; display: block;"></i>
                    No patient records currently linked to your clinic account.
                </div>
            <?php else: ?>
                <div class="table-panel" style="padding: 0; border: none; background: transparent;">
                    <table>
                        <thead>
                            <tr>
                                <th>Name / Email</th>
                                <th>Age / Gender</th>
                                <th>Blood Type</th>
                                <th>Known Allergies</th>
                                <th>Primary Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($patientsList as $p): 
                                // Calculate age from dob
                                $birthDate = new DateTime($p['dob']);
                                $today = new DateTime();
                                $age = $today->diff($birthDate)->y;
                            ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($p['full_name']); ?></strong><br>
                                        <span style="font-size: 0.8rem; color: var(--text-secondary);"><?php echo htmlspecialchars($p['email']); ?></span>
                                    </td>
                                    <td>
                                        <strong><?php echo $age; ?> Years</strong><br>
                                        <span style="font-size: 0.8rem; color: var(--text-secondary);"><?php echo htmlspecialchars($p['gender']); ?></span>
                                    </td>
                                    <td><span style="color: var(--accent); font-weight: 700;"><?php echo htmlspecialchars($p['blood_group'] ?: 'N/A'); ?></span></td>
                                    <td>
                                        <span style="font-size: 0.85rem; color: var(--text-secondary);">
                                            <?php echo htmlspecialchars($p['allergies'] ?: 'No recorded allergies'); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 8px;">
                                            <a href="records-create.php?patient_id=<?php echo $p['id']; ?>" class="btn btn-primary" style="padding: 6px 12px; font-size: 0.75rem; border-radius: 6px;">
                                                + Add Health Record
                                            </a>
                                            <a href="../patient/medical-records.php?view_patient=<?php echo $p['id']; ?>" class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.75rem; border-radius: 6px;" target="_blank">
                                                View Timeline
                                            </a>
                                        </div>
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
