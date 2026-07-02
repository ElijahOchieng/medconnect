<?php
/**
 * MedConnect - Patient Medical Records Timeline
 */
require_once '../config.php';
require_once '../includes/functions.php';

requireRole('patient');

$db = getDBConnection();
$patientId = null;

// Get patient details
$stmt = $db->prepare("SELECT id FROM patients WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$patient = $stmt->fetch();
$patientId = $patient['id'];

// Get all medical records
$recStmt = $db->prepare("
    SELECT r.*, d.full_name as doctor_name, s.name as spec_name 
    FROM medical_records r
    JOIN doctors d ON r.doctor_id = d.id
    JOIN specializations s ON d.specialization_id = s.id
    WHERE r.patient_id = ?
    ORDER BY r.record_date DESC, r.created_at DESC
");
$recStmt->execute([$patientId]);
$records = $recStmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-profile">
            <img src="<?php echo BASE_URL; ?>/uploads/<?php echo $_SESSION['user_id'] . '.png'; ?>" onerror="this.src='../assets/images/default.png'" alt="Avatar">
            <div>
                <h3>Patient Profile</h3>
                <p>PORTAL ACCESSED</p>
            </div>
        </div>
        <ul class="sidebar-menu">
            <li><a href="index.php"><i class="fa-solid fa-chart-line"></i> Summary Stats</a></li>
            <li><a href="book.php"><i class="fa-solid fa-calendar-plus"></i> Smart Booking</a></li>
            <li><a href="medical-records.php" class="active"><i class="fa-solid fa-notes-medical"></i> Health Records</a></li>
            <li><a href="prescriptions.php"><i class="fa-solid fa-prescription"></i> Prescriptions</a></li>
            <li><a href="../telemessage.php"><i class="fa-solid fa-comments"></i> Virtual Clinic Chat</a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <section class="dashboard-content">
        <div style="margin-bottom: 30px;">
            <h1 style="font-size: 2rem;">Medical Record Timeline</h1>
            <p style="color: var(--text-secondary);">Access all official clinical records, diagnoses, and medical test results logged by your doctors.</p>
        </div>

        <div class="glass-panel" style="padding: 30px;">
            <h3 style="font-size: 1.2rem; margin-bottom: 30px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                <i class="fa-solid fa-file-medical" style="color: var(--accent);"></i> Clinical Diagnostic History
            </h3>

            <?php if (empty($records)): ?>
                <div style="text-align: center; padding: 50px 0; color: var(--text-secondary);">
                    <i class="fa-solid fa-folder-open" style="font-size: 3rem; opacity: 0.2; margin-bottom: 15px; display: block;"></i>
                    No medical timeline entries found in your file.
                </div>
            <?php else: ?>
                <div class="timeline">
                    <?php foreach ($records as $rec): ?>
                        <div class="timeline-item">
                            <div class="timeline-date"><?php echo date('F j, Y', strtotime($rec['record_date'])); ?></div>
                            <div class="glass-panel" style="background: rgba(0,0,0,0.15); margin-top: 10px; padding: 20px;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; flex-wrap: wrap; gap: 10px;">
                                    <div>
                                        <h4 style="font-size: 1.1rem; color: var(--accent);"><?php echo htmlspecialchars($rec['diagnosis']); ?></h4>
                                        <span style="font-size: 0.8rem; color: var(--text-secondary);">Diagnosed by: <strong><?php echo htmlspecialchars($rec['doctor_name']); ?></strong> (<?php echo htmlspecialchars($rec['spec_name']); ?>)</span>
                                    </div>
                                    <?php if ($rec['lab_results']): ?>
                                        <a href="<?php echo BASE_URL; ?>/uploads/<?php echo $rec['lab_results']; ?>" target="_blank" class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.75rem; border-radius: 6px;">
                                            <i class="fa-solid fa-paperclip"></i> Lab Results Attachment
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <div style="color: var(--text-secondary); line-height: 1.6; font-size: 0.95rem;">
                                    <strong>Treatment Protocol:</strong>
                                    <p style="margin: 5px 0 15px 0; color: var(--text-primary);"><?php echo nl2br(htmlspecialchars($rec['treatment'])); ?></p>
                                    
                                    <?php if ($rec['notes']): ?>
                                        <strong>Physician follow-up notes:</strong>
                                        <p style="margin-top: 5px; color: var(--text-primary); font-style: italic; background: rgba(255,255,255,0.02); border-left: 3px solid var(--accent); padding-left: 10px;"><?php echo nl2br(htmlspecialchars($rec['notes'])); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php require_once '../includes/footer.php'; ?>
