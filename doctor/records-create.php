<?php
/**
 * MedConnect - Create Clinical Medical Record
 * Supports adding diagnoses, treatment protocols, and uploading lab reports
 */
require_once '../config.php';
require_once '../includes/functions.php';

requireRole('doctor');

$db = getDBConnection();
$error = '';
$success = '';

$patientId = (int)($_GET['patient_id'] ?? 0);

if (!$patientId) {
    setToast('Invalid patient reference.', 'error');
    header('Location: patients.php');
    exit;
}

// Get doctor details
$docStmt = $db->prepare("SELECT id, full_name FROM doctors WHERE user_id = ?");
$docStmt->execute([$_SESSION['user_id']]);
$doctor = $docStmt->fetch();
$doctorId = $doctor['id'];

// Get patient details and verify they have connected previously
$patStmt = $db->prepare("
    SELECT p.*, u.email, u.id as patient_user_id
    FROM patients p
    JOIN users u ON p.user_id = u.id
    JOIN appointments a ON a.patient_id = p.id
    WHERE p.id = ? AND a.doctor_id = ?
");
$patStmt->execute([$patientId, $doctorId]);
$patient = $patStmt->fetch();

if (!$patient) {
    setToast('Patient record access denied or not linked.', 'error');
    header('Location: patients.php');
    exit;
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['record_submit'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = 'CSRF validation failed. Please refresh.';
    } else {
        $diagnosis = sanitizeInput($_POST['diagnosis'] ?? '');
        $treatment = sanitizeInput($_POST['treatment'] ?? '');
        $notes = sanitizeInput($_POST['notes'] ?? '');
        $recordDate = sanitizeInput($_POST['record_date'] ?? date('Y-m-d'));
        
        $labFileName = null;

        // Process File Attachment Upload (Lab Results)
        if (isset($_FILES['lab_results']) && $_FILES['lab_results']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['lab_results']['tmp_name'];
            $fileName = $_FILES['lab_results']['name'];
            $fileSize = $_FILES['lab_results']['size'];
            $fileType = $_FILES['lab_results']['type'];
            
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExtensions = ['pdf', 'png', 'jpg', 'jpeg'];
            
            if (!in_array($fileExtension, $allowedExtensions)) {
                $error = 'File upload failed. Only PDF, PNG, JPG, and JPEG files are allowed.';
            } elseif ($fileSize > 5 * 1024 * 1024) { // 5MB limit
                $error = 'File size exceeds the 5MB limit.';
            } else {
                // Ensure upload folder exists
                $uploadDir = BASE_PATH . '/uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                // Generate secure filename
                $newFileName = 'lab_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $fileExtension;
                $destPath = $uploadDir . $newFileName;
                
                if (move_uploaded_file($fileTmpPath, $destPath)) {
                    $labFileName = $newFileName;
                } else {
                    $error = 'Failed to move file to the uploads directory.';
                }
            }
        }

        if (empty($diagnosis) || empty($treatment)) {
            $error = 'Please fill in both the Diagnosis and Treatment fields.';
        } elseif (!$error) {
            try {
                $db->beginTransaction();

                $insStmt = $db->prepare("
                    INSERT INTO medical_records (patient_id, doctor_id, record_date, diagnosis, treatment, notes, lab_results) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $insStmt->execute([$patientId, $doctorId, $recordDate, $diagnosis, $treatment, $notes, $labFileName]);

                // Send patient notification
                $notifMsg = "Dr. " . $doctor['full_name'] . " updated your clinical chart with a new diagnosis record.";
                addNotification($patient['patient_user_id'], $notifMsg, 'general', 'patient/medical-records.php');

                $db->commit();
                setToast('Medical record entry added successfully.', 'success');
                header('Location: patients.php');
                exit;

            } catch (Exception $e) {
                $db->rollBack();
                $error = 'Failed to save medical records: ' . $e->getMessage();
            }
        }
    }
}

$csrf_token = generateCSRFToken();
require_once '../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-profile">
            <img src="<?php echo BASE_URL; ?>/uploads/<?php echo $_SESSION['user_id'] . '.png'; ?>" onerror="this.src='../assets/images/default-doctor.png'" alt="Avatar">
            <div>
                <h3>Clinician Portal</h3>
                <p>PORTAL ACCESSED</p>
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
        <div style="margin-bottom: 30px;">
            <h1 style="font-size: 2rem;">Add Medical Record</h1>
            <p style="color: var(--text-secondary);">Log diagnostic summaries, prescriptions, treatment rules, and diagnostic files into <strong><?php echo htmlspecialchars($patient['full_name']); ?></strong>'s profile history.</p>
        </div>

        <?php if ($error): ?>
            <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid var(--danger); border-radius: 12px; padding: 12px; margin-bottom: 25px; color: var(--danger); font-size: 0.9rem;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="glass-panel" style="padding: 30px;">
            <form method="POST" action="records-create.php?patient_id=<?php echo $patientId; ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                <div style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 25px; margin-bottom: 20px;">
                    <div class="form-group">
                        <label for="diagnosis">Diagnosis Title *</label>
                        <input type="text" name="diagnosis" id="diagnosis" class="form-control" placeholder="e.g. Acute Bacterial Bronchitis" required>
                    </div>
                    <div class="form-group">
                        <label for="record_date">Date of Record</label>
                        <input type="date" name="record_date" id="record_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="treatment">Treatment Protocol / Action Plan *</label>
                    <textarea name="treatment" id="treatment" class="form-control" rows="4" placeholder="Outline treatment protocols, prescribed drugs, recommended exercise, or surgery requirements..." required></textarea>
                </div>

                <div class="form-group">
                    <label for="notes">Additional Follow-up Notes</label>
                    <textarea name="notes" id="notes" class="form-control" rows="3" placeholder="Enter follow-up dates, dietary conditions, or referral notes (if applicable)..."></textarea>
                </div>

                <div class="form-group" style="margin-bottom: 30px;">
                    <label for="lab_results">Attach Lab Results / Diagnostic Reports (PDF, PNG, JPG)</label>
                    <input type="file" name="lab_results" id="lab_results" class="form-control" style="background: rgba(0,0,0,0.1); border: 1px dashed var(--border-color); padding: 15px;">
                    <small style="color: var(--text-secondary); margin-top: 5px; display: block;">Maximum file size: 5MB.</small>
                </div>

                <button type="submit" name="record_submit" class="btn btn-primary" style="padding: 12px 35px;">
                    <i class="fa-solid fa-file-medical-alt"></i> Save Timeline Entry
                </button>
                <a href="patients.php" class="btn btn-secondary">Cancel</a>
            </form>
        </div>
    </section>
</div>

<?php require_once '../includes/footer.php'; ?>
