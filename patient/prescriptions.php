<?php
/**
 * MedConnect - Patient Prescription History
 * Shows prescriptions and handles layout print overlays
 */
require_once '../config.php';
require_once '../includes/functions.php';

requireRole('patient');

$db = getDBConnection();
$patientId = null;

// Get patient details
$stmt = $db->prepare("SELECT * FROM patients WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$patient = $stmt->fetch();

if (!$patient) {
    setToast('Patient profile not found.', 'error');
    header('Location: ../logout.php');
    exit;
}

$patientId = $patient['id'];

// Get all prescriptions
$presStmt = $db->prepare("
    SELECT p.*, d.full_name as doctor_name, d.qualifications, d.license_number, s.name as spec_name, a.appointment_date,
           COALESCE(med_counts.med_count, 0) as med_count
    FROM prescriptions p
    JOIN doctors d ON p.doctor_id = d.id
    JOIN specializations s ON d.specialization_id = s.id
    JOIN appointments a ON p.appointment_id = a.id
    LEFT JOIN (
        SELECT prescription_id, COUNT(*) as med_count
        FROM prescription_items
        GROUP BY prescription_id
    ) med_counts ON med_counts.prescription_id = p.id
    WHERE p.patient_id = ?
    ORDER BY p.created_at DESC
");
$presStmt->execute([$patientId]);
$prescriptions = $presStmt->fetchAll();

// Handle AJAX Request to load prescription items details
if (isset($_GET['action']) && $_GET['action'] === 'get_details') {
    header('Content-Type: application/json');
    $presId = (int)($_GET['pres_id'] ?? 0);
    
    if (!$presId) {
        echo json_encode([]);
        exit;
    }
    
    // Check ownership
    $checkStmt = $db->prepare("SELECT patient_id FROM prescriptions WHERE id = ?");
    $checkStmt->execute([$presId]);
    $ownerId = $checkStmt->fetchColumn();
    
    if ($ownerId != $patientId) {
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    
    $itemStmt = $db->prepare("SELECT * FROM prescription_items WHERE prescription_id = ?");
    $itemStmt->execute([$presId]);
    $items = $itemStmt->fetchAll();
    
    echo json_encode($items);
    exit;
}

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
            <li><a href="medical-records.php"><i class="fa-solid fa-notes-medical"></i> Health Records</a></li>
            <li><a href="prescriptions.php" class="active"><i class="fa-solid fa-prescription"></i> Prescriptions</a></li>
            <li><a href="../telemessage.php"><i class="fa-solid fa-comments"></i> Virtual Clinic Chat</a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <section class="dashboard-content">
        <div style="margin-bottom: 30px;">
            <h1 style="font-size: 2rem;">Digital E-Prescriptions</h1>
            <p style="color: var(--text-secondary);">View, print, or download official medical prescriptions issued by your consulting doctors.</p>
        </div>

        <div style="display: grid; grid-template-columns: 1fr; gap: 30px;">
            <div class="glass-panel" style="padding: 24px;">
                <h3 style="font-size: 1.15rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                    <i class="fa-solid fa-file-invoice" style="color: var(--accent);"></i> Prescription History
                </h3>
                
                <?php if (empty($prescriptions)): ?>
                    <p style="color: var(--text-secondary); text-align: center; padding: 40px 0;">No prescription documents issued yet.</p>
                <?php else: ?>
                    <div class="table-panel" style="padding: 0; border: none; background: transparent;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date Issued</th>
                                    <th>Doctor</th>
                                    <th>Diagnosis Summary</th>
                                    <th>Medications Count</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($prescriptions as $pres): ?>
                                    <tr>
                                        <td><strong><?php echo date('M j, Y', strtotime($pres['created_at'])); ?></strong></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($pres['doctor_name']); ?></strong><br>
                                            <span style="font-size: 0.8rem; color: var(--text-secondary);"><?php echo htmlspecialchars($pres['spec_name']); ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars(strlen($pres['diagnosis']) > 45 ? substr($pres['diagnosis'], 0, 45) . '...' : $pres['diagnosis']); ?></td>
                                        <td><?php echo $pres['med_count']; ?> item(s)</td>
                                        <td>
                                            <button type="button" class="btn btn-primary" style="padding: 6px 12px; font-size: 0.8rem; border-radius: 6px;" 
                                                    onclick="loadPrescriptionModal(<?php echo $pres['id']; ?>, '<?php echo htmlspecialchars($pres['doctor_name']); ?>', '<?php echo htmlspecialchars($pres['qualifications']); ?>', '<?php echo htmlspecialchars($pres['license_number']); ?>', '<?php echo htmlspecialchars($pres['diagnosis']); ?>', '<?php echo htmlspecialchars($pres['advice']); ?>', '<?php echo date('M j, Y', strtotime($pres['created_at'])); ?>')">
                                                <i class="fa-solid fa-eye"></i> View & Print
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<!-- Lightbox Modal container for printing -->
<div id="pres-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.85); z-index: 10005; overflow-y: auto; padding: 40px 20px;">
    <div style="max-width: 800px; margin: 0 auto; background: none; text-align: right; margin-bottom: 15px;">
        <button type="button" class="btn btn-primary" onclick="window.print()" style="margin-right: 10px;"><i class="fa-solid fa-print"></i> Print Document</button>
        <button type="button" class="btn btn-secondary" onclick="closePrescriptionModal()"><i class="fa-solid fa-times"></i> Close</button>
    </div>

    <!-- Official Prescription Sheet Card -->
    <div class="prescription-sheet" id="pres-sheet-target">
        <div class="prescription-header">
            <div>
                <h2 class="prescription-logo"><i class="fa-solid fa-heart-pulse"></i> MedConnect</h2>
                <p style="font-size: 0.85rem; color: #555; margin-top: 5px;">Futuristic Healthcare Platform</p>
            </div>
            <div style="text-align: right;">
                <h3 style="color: #0b132b;" id="m-doc-name">Dr. Sarah Smith</h3>
                <p style="font-size: 0.8rem; color: #555;" id="m-doc-quals">DDS, Harvard Medicine</p>
                <p style="font-size: 0.8rem; color: #555;" id="m-doc-lic">License: LIC-DENT-88392</p>
            </div>
        </div>

        <div class="prescription-meta">
            <div>
                <strong>Patient Name:</strong> <span id="m-pat-name"><?php echo htmlspecialchars($patient['full_name']); ?></span><br>
                <strong>Date of Birth:</strong> <?php echo date('M j, Y', strtotime($patient['dob'])); ?><br>
                <strong>Gender:</strong> <?php echo htmlspecialchars($patient['gender']); ?>
            </div>
            <div style="text-align: right;">
                <strong>Prescription ID:</strong> MC-RX-<span id="m-rx-id">0000</span><br>
                <strong>Issue Date:</strong> <span id="m-rx-date">Jun 29, 2026</span><br>
                <strong>Blood Type:</strong> <?php echo htmlspecialchars($patient['blood_group'] ?: 'N/A'); ?>
            </div>
        </div>

        <div class="prescription-body">
            <div style="margin-bottom: 25px;">
                <strong style="color: #0b132b;">Primary Diagnosis:</strong>
                <p style="margin-top: 5px; color: #444; font-size: 0.95rem; line-height: 1.5;" id="m-diagnosis"></p>
            </div>

            <div class="prescription-rx">R<sub>x</sub></div>
            <table class="prescription-meds-table">
                <thead>
                    <tr>
                        <th style="text-align: left;">Medicine Details</th>
                        <th>Dosage</th>
                        <th>Frequency</th>
                        <th>Duration</th>
                        <th style="text-align: right;">Instructions</th>
                    </tr>
                </thead>
                <tbody id="m-meds-list">
                    <!-- Dynamic injection -->
                </tbody>
            </table>
        </div>

        <div style="margin-top: 50px;">
            <strong style="color: #0b132b;">Physician Advice / Remarks:</strong>
            <p style="margin-top: 5px; color: #444; font-size: 0.95rem; line-height: 1.5;" id="m-advice"></p>
        </div>

        <div style="margin-top: 70px; border-top: 1px dashed #ccc; padding-top: 20px; display: flex; justify-content: space-between; align-items: flex-end;">
            <div style="font-size: 0.75rem; color: #777;">
                * This document is generated electronically on MedConnect and is verified.<br>
                Consulting signature matches registration license credentials.
            </div>
            <div style="text-align: center; width: 180px;">
                <div style="font-family: 'Outfit'; font-style: italic; color: #3b82f6; font-size: 1.15rem;" id="m-signature-sig">Dr. Smith</div>
                <div style="border-top: 1px solid #333; margin-top: 5px; font-size: 0.8rem; color: #333; font-weight: 600;">Authorized Clinician</div>
            </div>
        </div>
    </div>
</div>

<script>
    function loadPrescriptionModal(id, docName, quals, license, diagnosis, advice, date) {
        document.getElementById('m-doc-name').textContent = docName;
        document.getElementById('m-doc-quals').textContent = quals;
        document.getElementById('m-doc-lic').textContent = "License: " + license;
        document.getElementById('m-rx-id').textContent = id;
        document.getElementById('m-rx-date').textContent = date;
        document.getElementById('m-diagnosis').textContent = diagnosis;
        document.getElementById('m-advice').textContent = advice || 'No special advice recorded.';
        document.getElementById('m-signature-sig').textContent = docName;

        // Fetch medicines dynamically
        const listContainer = document.getElementById('m-meds-list');
        listContainer.innerHTML = '<tr><td colspan="5" style="text-align: center;">Loading medicines...</td></tr>';

        fetch(`prescriptions.php?action=get_details&pres_id=${id}`)
            .then(res => res.json())
            .then(data => {
                listContainer.innerHTML = '';
                if (data.length === 0) {
                    listContainer.innerHTML = '<tr><td colspan="5" style="text-align: center; color: #777;">No medicines listed on this sheet.</td></tr>';
                    return;
                }
                
                data.forEach(med => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td style="font-weight: 700; color: #333;">${med.medicine_name}</td>
                        <td style="text-align: center;">${med.dosage}</td>
                        <td style="text-align: center;">${med.frequency}</td>
                        <td style="text-align: center;">${med.duration}</td>
                        <td style="text-align: right; font-style: italic;">${med.instructions || 'None'}</td>
                    `;
                    listContainer.appendChild(row);
                });
            });

        document.getElementById('pres-modal').style.display = 'block';
        document.body.style.overflow = 'hidden';
    }

    function closePrescriptionModal() {
        document.getElementById('pres-modal').style.display = 'none';
        document.body.style.overflow = 'auto';
    }
</script>

<?php require_once '../includes/footer.php'; ?>
