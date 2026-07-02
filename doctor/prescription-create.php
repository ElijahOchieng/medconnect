<?php
/**
 * MedConnect - Create E-Prescription
 * Supports adding multiple medicines dynamically via JavaScript UI forms
 */
require_once '../config.php';
require_once '../includes/functions.php';

requireRole('doctor');

$db = getDBConnection();
$error = '';
$success = '';

$apptId = (int)($_GET['appt_id'] ?? 0);

if (!$apptId) {
    setToast('Invalid appointment reference.', 'error');
    header('Location: index.php');
    exit;
}

// Get doctor details
$docStmt = $db->prepare("SELECT id, full_name, user_id FROM doctors WHERE user_id = ?");
$docStmt->execute([$_SESSION['user_id']]);
$doctor = $docStmt->fetch();
$doctorId = $doctor['id'];

// Get appointment details and make sure it belongs to this doctor
$apptStmt = $db->prepare("
    SELECT a.*, p.full_name as patient_name, p.id as patient_id, p.user_id as patient_user_id
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    WHERE a.id = ? AND a.doctor_id = ?
");
$apptStmt->execute([$apptId, $doctorId]);
$appt = $apptStmt->fetch();

if (!$appt) {
    setToast('Appointment details not found or access denied.', 'error');
    header('Location: index.php');
    exit;
}

// Check if prescription already exists
$presChk = $db->prepare("SELECT id FROM prescriptions WHERE appointment_id = ?");
$presChk->execute([$apptId]);
if ($presChk->fetch()) {
    setToast('A prescription sheet already exists for this clinical visit.', 'warning');
    header('Location: index.php');
    exit;
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['prescription_submit'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = 'CSRF validation failed. Please refresh.';
    } else {
        $diagnosis = sanitizeInput($_POST['diagnosis'] ?? '');
        $advice = sanitizeInput($_POST['advice'] ?? '');
        $medicines = $_POST['meds'] ?? [];

        if (empty($diagnosis)) {
            $error = 'Please enter a diagnostic summary.';
        } elseif (empty($medicines)) {
            $error = 'Please add at least one medication details row.';
        } else {
            try {
                $db->beginTransaction();

                // 1. Insert header details
                $headerStmt = $db->prepare("
                    INSERT INTO prescriptions (appointment_id, doctor_id, patient_id, diagnosis, advice) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $headerStmt->execute([$apptId, $doctorId, $appt['patient_id'], $diagnosis, $advice]);
                $presId = $db->lastInsertId();

                // 2. Insert items details
                $itemStmt = $db->prepare("
                    INSERT INTO prescription_items (prescription_id, medicine_name, dosage, frequency, duration, instructions) 
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                foreach ($medicines as $med) {
                    $medName = sanitizeInput($med['name'] ?? '');
                    $dosage = sanitizeInput($med['dosage'] ?? '');
                    $freq = sanitizeInput($med['frequency'] ?? '');
                    $dur = sanitizeInput($med['duration'] ?? '');
                    $inst = sanitizeInput($med['instructions'] ?? '');

                    if (!empty($medName) && !empty($dosage)) {
                        $itemStmt->execute([$presId, $medName, $dosage, $freq, $dur, $inst]);
                    }
                }

                // 3. Mark appointment status as completed automatically if not already
                $updAppt = $db->prepare("UPDATE appointments SET status = 'completed' WHERE id = ?");
                $updAppt->execute([$apptId]);

                // 4. Send Patient notification
                $notif = "Dr. " . $doctor['full_name'] . " issued a new e-prescription for your appointment on " . $appt['appointment_date'];
                addNotification($appt['patient_user_id'], $notif, 'prescription', 'patient/prescriptions.php');

                $db->commit();
                setToast('Prescription issued successfully.', 'success');
                header('Location: index.php');
                exit;

            } catch (Exception $e) {
                $db->rollBack();
                $error = 'Submission failed: ' . $e->getMessage();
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
                <h3>Clinician Settings</h3>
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
            <h1 style="font-size: 2rem;">Issue E-Prescription</h1>
            <p style="color: var(--text-secondary);">Write clinical diagnosis findings and input medication dosage for <strong><?php echo htmlspecialchars($appt['patient_name']); ?></strong>.</p>
        </div>

        <?php if ($error): ?>
            <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid var(--danger); border-radius: 12px; padding: 12px; margin-bottom: 25px; color: var(--danger); font-size: 0.9rem;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="glass-panel" style="padding: 30px;">
            <form method="POST" action="prescription-create.php?appt_id=<?php echo $apptId; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px; margin-bottom: 30px;">
                    <div class="form-group" style="margin: 0;">
                        <label for="diagnosis">Primary Clinical Diagnosis *</label>
                        <textarea name="diagnosis" id="diagnosis" class="form-control" rows="3" placeholder="Specify clinical findings, illnesses, or symptom evaluations..." required></textarea>
                    </div>
                    <div class="form-group" style="margin: 0;">
                        <label for="advice">Advice / Follow-up Instructions</label>
                        <textarea name="advice" id="advice" class="form-control" rows="3" placeholder="Provide dietary rules, activity restrictions, or next visit dates..."></textarea>
                    </div>
                </div>

                <!-- Dynamic Medication Grid -->
                <h3 style="font-size: 1.15rem; margin-bottom: 15px; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                    <i class="fa-solid fa-pills" style="color: var(--accent);"></i> Prescribed Medications
                </h3>

                <div class="table-panel" style="background: rgba(0,0,0,0.15); margin-bottom: 20px; padding: 15px;">
                    <table>
                        <thead>
                            <tr>
                                <th>Medicine Name *</th>
                                <th>Dosage *</th>
                                <th>Frequency</th>
                                <th>Duration</th>
                                <th>Instructions</th>
                                <th style="width: 50px;">Remove</th>
                            </tr>
                        </thead>
                        <tbody id="medication-rows-target">
                            <tr>
                                <td><input type="text" name="meds[0][name]" class="form-control" placeholder="e.g. Paracetamol" required style="padding: 8px 12px;"></td>
                                <td><input type="text" name="meds[0][dosage]" class="form-control" placeholder="e.g. 500mg" required style="padding: 8px 12px;"></td>
                                <td><input type="text" name="meds[0][frequency]" class="form-control" placeholder="e.g. Twice a day" style="padding: 8px 12px;"></td>
                                <td><input type="text" name="meds[0][duration]" class="form-control" placeholder="e.g. 7 Days" style="padding: 8px 12px;"></td>
                                <td><input type="text" name="meds[0][instructions]" class="form-control" placeholder="e.g. After food" style="padding: 8px 12px;"></td>
                                <td style="text-align: center;"><button type="button" class="btn btn-secondary" style="padding: 6px 10px; border-radius: 6px; color: var(--danger); border-color: rgba(239, 68, 68, 0.2);" disabled><i class="fa-solid fa-trash"></i></button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div style="display: flex; gap: 15px; margin-bottom: 30px;">
                    <button type="button" class="btn btn-secondary" onclick="addMedicationRow()"><i class="fa-solid fa-plus"></i> Add Another Drug</button>
                </div>

                <button type="submit" name="prescription_submit" class="btn btn-primary" style="padding: 12px 35px;">
                    <i class="fa-solid fa-file-prescription"></i> Sign & Issue E-Prescription
                </button>
            </form>
        </div>
    </section>
</div>

<script>
    let medIndex = 1;

    function addMedicationRow() {
        const target = document.getElementById('medication-rows-target');
        const tr = document.createElement('tr');
        tr.id = `med_row_${medIndex}`;
        
        tr.innerHTML = `
            <td><input type="text" name="meds[${medIndex}][name]" class="form-control" placeholder="e.g. Amoxicillin" required style="padding: 8px 12px;"></td>
            <td><input type="text" name="meds[${medIndex}][dosage]" class="form-control" placeholder="e.g. 250mg" required style="padding: 8px 12px;"></td>
            <td><input type="text" name="meds[${medIndex}][frequency]" class="form-control" placeholder="e.g. 3 times a day" style="padding: 8px 12px;"></td>
            <td><input type="text" name="meds[${medIndex}][duration]" class="form-control" placeholder="e.g. 5 Days" style="padding: 8px 12px;"></td>
            <td><input type="text" name="meds[${medIndex}][instructions]" class="form-control" placeholder="e.g. Before breakfast" style="padding: 8px 12px;"></td>
            <td style="text-align: center;"><button type="button" class="btn btn-secondary" style="padding: 6px 10px; border-radius: 6px; color: var(--danger); border-color: rgba(239, 68, 68, 0.2);" onclick="removeMedicationRow(${medIndex})"><i class="fa-solid fa-trash"></i></button></td>
        `;
        
        target.appendChild(tr);
        medIndex++;
        showToast('Medication row added.', 'info');
    }

    function removeMedicationRow(idx) {
        const row = document.getElementById(`med_row_${idx}`);
        if (row) {
            row.remove();
            showToast('Medication row removed.', 'warning');
        }
    }
</script>

<?php require_once '../includes/footer.php'; ?>
