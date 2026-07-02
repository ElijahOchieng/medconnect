<?php
/**
 * MedConnect - Smart Doctor Matcher & Appointment Booker
 * Features asynchronous symptom parsing, schedule availability lookups, and double-booking checks
 */
require_once '../config.php';
require_once '../includes/functions.php';

requireRole('patient');

$db = getDBConnection();
$error = '';
$success = '';

// Get patient primary ID
$patStmt = $db->prepare("SELECT id FROM patients WHERE user_id = ?");
$patStmt->execute([$_SESSION['user_id']]);
$patient = $patStmt->fetch();
$patientId = $patient['id'];

// AJAX Handler for Matching Doctor Queries
if (isset($_GET['action']) && $_GET['action'] === 'match_doctors') {
    header('Content-Type: application/json');
    $symptom = sanitizeInput($_GET['symptom'] ?? '');
    
    if (empty($symptom)) {
        echo json_encode([]);
        exit;
    }
    
    $doctors = findDoctorsBySymptom($symptom);
    
    // For each doctor, fetch available schedule blocks for dropdown
    foreach ($doctors as &$doc) {
        $schedStmt = $db->prepare("SELECT day_of_week, start_time, end_time FROM schedules WHERE doctor_id = ?");
        $schedStmt->execute([$doc['id']]);
        $doc['schedules'] = $schedStmt->fetchAll();
    }
    
    echo json_encode($doctors);
    exit;
}

// AJAX Handler for Fetching Doctor Day-Specific Hourly Slots
if (isset($_GET['action']) && $_GET['action'] === 'get_slots') {
    header('Content-Type: application/json');
    $doctorId = (int)($_GET['doctor_id'] ?? 0);
    $dateStr = sanitizeInput($_GET['date'] ?? '');
    
    if (!$doctorId || empty($dateStr)) {
        echo json_encode([]);
        exit;
    }
    
    $dateObj = new DateTime($dateStr);
    $dayName = $dateObj->format('l'); // e.g. Monday
    
    // Check doctor schedule for this day
    $schedStmt = $db->prepare("SELECT start_time, end_time FROM schedules WHERE doctor_id = ? AND day_of_week = ?");
    $schedStmt->execute([$doctorId, $dayName]);
    $schedule = $schedStmt->fetch();
    
    if (!$schedule) {
        echo json_encode(['error' => 'Doctor does not work on ' . $dayName]);
        exit;
    }
    
    $start = new DateTime($dateStr . ' ' . $schedule['start_time']);
    $end = new DateTime($dateStr . ' ' . $schedule['end_time']);
    $slots = [];
    
    $today = new DateTime();
    
    while ($start < $end) {
        $timeStr = $start->format('H:i:s');
        
        // Double booking check:
        $bookCheck = $db->prepare("
            SELECT COUNT(*) FROM appointments 
            WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status != 'cancelled'
        ");
        $bookCheck->execute([$doctorId, $dateStr, $timeStr]);
        $isBooked = $bookCheck->fetchColumn();
        
        // Slot is available if it's in the future and not booked
        if ($start > $today) {
            $slots[] = [
                'time_value' => $start->format('H:i:s'),
                'time_label' => $start->format('g:i A'),
                'status' => $isBooked ? 'booked' : 'available'
            ];
        }
        
        $start->modify('+1 hour');
    }
    
    echo json_encode(['slots' => $slots]);
    exit;
}

// Process Booking Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_submit'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = 'CSRF validation failed. Please refresh the page.';
    } else {
        $doctorId = (int)$_POST['doctor_id'];
        $dateVal = sanitizeInput($_POST['appointment_date']);
        $timeVal = sanitizeInput($_POST['appointment_time']);
        $notes = sanitizeInput($_POST['notes']);

        if (empty($doctorId) || empty($dateVal) || empty($timeVal)) {
            $error = 'Please fill in all booking fields.';
        } else {
            // Verify slot is still open
            $db = getDBConnection();
            
            // 1. Day of week match
            $dateObj = new DateTime($dateVal);
            $dayName = $dateObj->format('l');
            
            $schedCheck = $db->prepare("SELECT COUNT(*) FROM schedules WHERE doctor_id = ? AND day_of_week = ?");
            $schedCheck->execute([$doctorId, $dayName]);
            $worksThatDay = $schedCheck->fetchColumn();
            
            if (!$worksThatDay) {
                $error = 'The doctor does not have working hours configured for ' . $dayName . '.';
            } else {
                // 2. Double booking check
                $doubleCheck = $db->prepare("
                    SELECT COUNT(*) FROM appointments 
                    WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status != 'cancelled'
                ");
                $doubleCheck->execute([$doctorId, $dateVal, $timeVal]);
                $alreadyBooked = $doubleCheck->fetchColumn();
                
                if ($alreadyBooked) {
                    $error = 'This time slot is already reserved. Please select another slot.';
                } else {
                    // Create booking
                    try {
                        $db->beginTransaction();
                        
                        $bookStmt = $db->prepare("
                            INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, status, notes)
                            VALUES (?, ?, ?, ?, 'pending', ?)
                        ");
                        $bookStmt->execute([$patientId, $doctorId, $dateVal, $timeVal, $notes]);
                        $apptId = $db->lastInsertId();
                        
                        // Send notifications
                        // Find doctor user ID
                        $docUserStmt = $db->prepare("SELECT user_id, full_name FROM doctors WHERE id = ?");
                        $docUserStmt->execute([$doctorId]);
                        $doctorInfo = $docUserStmt->fetch();
                        
                        $notifMsgPatient = "Your appointment request with " . $doctorInfo['full_name'] . " has been submitted (Pending approval).";
                        $notifMsgDoctor = "New appointment booking request received from Patient (ID: $patientId).";
                        
                        addNotification($_SESSION['user_id'], $notifMsgPatient, 'appointment', "patient/index.php");
                        addNotification($doctorInfo['user_id'], $notifMsgDoctor, 'appointment', "doctor/index.php");
                        
                        $db->commit();
                        setToast('Appointment booked successfully! Pending Doctor confirmation.', 'success');
                        header('Location: index.php');
                        exit;
                        
                    } catch (Exception $e) {
                        $db->rollBack();
                        $error = 'Booking failed: ' . $e->getMessage();
                    }
                }
            }
        }
    }
}

// Fetch all symptom tags for patient click selection
$symptomStmt = $db->query("SELECT DISTINCT symptom_name FROM symptom_specialization ORDER BY symptom_name ASC");
$symptomTags = $symptomStmt->fetchAll();

$csrf_token = generateCSRFToken();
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
            <li><a href="book.php" class="active"><i class="fa-solid fa-calendar-plus"></i> Smart Booking</a></li>
            <li><a href="medical-records.php"><i class="fa-solid fa-notes-medical"></i> Health Records</a></li>
            <li><a href="prescriptions.php"><i class="fa-solid fa-prescription"></i> Prescriptions</a></li>
            <li><a href="../telemessage.php"><i class="fa-solid fa-comments"></i> Virtual Clinic Chat</a></li>
        </ul>
    </aside>

    <!-- Content -->
    <section class="dashboard-content">
        <div style="margin-bottom: 30px;">
            <h1 style="font-size: 2rem;">Smart Appointment Booking</h1>
            <p style="color: var(--text-secondary);">Select symptoms to match with specialized physicians and reserve hours.</p>
        </div>

        <?php if ($error): ?>
            <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid var(--danger); border-radius: 12px; padding: 12px; margin-bottom: 25px; color: var(--danger); font-size: 0.9rem;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Phase 1: Symptom Matcher -->
        <div class="glass-panel" style="margin-bottom: 30px; padding: 24px;">
            <h3 style="font-size: 1.15rem; margin-bottom: 15px;"><i class="fa-solid fa-brain" style="color: var(--accent);"></i> Symptom Checklist</h3>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 15px;">Click all symptoms you are experiencing to automatically filter specialists:</p>
            
            <div style="display: flex; flex-wrap: wrap;">
                <?php foreach ($symptomTags as $tag): ?>
                    <span class="symptom-tag" onclick="selectSymptom(this)"><?php echo htmlspecialchars($tag['symptom_name']); ?></span>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Phase 2: Booking Card Grid (Initially hidden till symptom selected) -->
        <div id="booking-wizard" style="display: none;">
            <div style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 30px;">
                
                <!-- Matching Doctors List -->
                <div class="glass-panel" style="padding: 24px;">
                    <h3 style="font-size: 1.15rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                        <i class="fa-solid fa-user-md" style="color: var(--accent);"></i> Matched Clinical Experts
                    </h3>
                    <div id="doctors-list-target" class="matching-results">
                        <!-- Dynamic JS Injection -->
                    </div>
                </div>

                <!-- Scheduling Grid Form -->
                <div class="glass-panel" style="padding: 24px;" id="scheduling-panel">
                    <h3 style="font-size: 1.15rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                        <i class="fa-solid fa-clock" style="color: var(--accent);"></i> Reserve Calendar Slot
                    </h3>
                    
                    <form method="POST" action="book.php" id="actual-booking-form" onsubmit="return validateBookingForm();">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        <input type="hidden" name="doctor_id" id="form-doctor-id">

                        <div style="background: rgba(255,255,255,0.02); padding: 15px; border-radius: 12px; border: 1px dashed var(--border-color); margin-bottom: 20px; text-align: center;">
                            <span style="font-size: 0.85rem; color: var(--text-secondary);">Selected Doctor:</span><br>
                            <strong id="selected-doctor-display" style="font-size: 1.1rem; color: var(--accent);">Choose a physician first</strong>
                        </div>

                        <div class="form-group">
                            <label for="appointment_date">Consultation Date</label>
                            <input type="date" name="appointment_date" id="appointment_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" required onchange="fetchTimeSlots()">
                        </div>

                        <div class="form-group">
                            <label for="appointment_time">Available Hours</label>
                            <select name="appointment_time" id="appointment_time" class="form-control" required disabled>
                                <option value="">Choose date first...</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="notes">Symptom details / Physician Notes</label>
                            <textarea name="notes" id="notes" class="form-control" rows="3" placeholder="Briefly describe what you're feeling..."></textarea>
                        </div>

                        <button type="submit" name="book_submit" class="btn btn-primary" style="width: 100%;" id="booking-submit-btn" disabled>
                            <i class="fa-solid fa-calendar-check"></i> Submit Booking
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Page Specific JS Helper Logic -->
<script>
    let activeDoctorId = null;

    function selectSymptom(element) {
        // Toggle active selection state
        document.querySelectorAll('.symptom-tag').forEach(tag => {
            tag.classList.remove('active');
        });
        element.classList.add('active');

        const symptom = element.textContent.trim();
        showToast(`Searching for symptom: "${symptom}"`, 'info');

        // Fetch matched doctors via AJAX
        fetch(`book.php?action=match_doctors&symptom=${encodeURIComponent(symptom)}`)
            .then(res => res.json())
            .then(data => {
                const target = document.getElementById('doctors-list-target');
                target.innerHTML = '';
                
                if (data.length === 0) {
                    target.innerHTML = '<div style="text-align: center; color: var(--text-secondary); padding: 30px;">No specialists currently available for this symptom.</div>';
                    document.getElementById('booking-wizard').style.display = 'block';
                    return;
                }

                data.forEach(doc => {
                    // Compose schedule string representation
                    let scheds = doc.schedules.map(s => `${s.day_of_week}: ${s.start_time.substring(0,5)}-${s.end_time.substring(0,5)}`).join('<br>');
                    if (!scheds) scheds = 'No hours configured';

                    const card = document.createElement('div');
                    card.className = 'doctor-match-card';
                    card.innerHTML = `
                        <div class="doctor-match-info">
                            <img src="../uploads/${doc.profile_photo}" onerror="this.src='../assets/images/default-doctor.png'" alt="Doctor">
                            <div class="doctor-match-details">
                                <h4>${doc.full_name}</h4>
                                <p style="color: var(--accent); font-weight: 600; font-size: 0.85rem;">${doc.specialization} • ${doc.experience} Years Exp.</p>
                                <p style="font-size: 0.8rem; margin: 4px 0;">${doc.qualifications}</p>
                                <div class="rating">
                                    <i class="fa-solid fa-star"></i> ${doc.rating} (${doc.rating_count} reviews)
                                </div>
                            </div>
                        </div>
                        <div style="text-align: right; display: flex; flex-direction: column; gap: 8px;">
                            <div style="font-size: 0.8rem; color: var(--text-secondary); line-height: 1.4;">${scheds}</div>
                            <span style="font-weight: 700; color: var(--text-primary);">$${parseFloat(doc.consultation_fee).toFixed(2)} Fee</span>
                            <button type="button" class="btn btn-primary" style="padding: 6px 12px; font-size: 0.8rem; border-radius: 8px;" onclick="chooseDoctor(${doc.id}, '${doc.full_name}')">Select</button>
                        </div>
                    `;
                    target.appendChild(card);
                });

                document.getElementById('booking-wizard').style.display = 'block';
            });
    }

    function chooseDoctor(id, name) {
        activeDoctorId = id;
        document.getElementById('form-doctor-id').value = id;
        document.getElementById('selected-doctor-display').textContent = name;
        
        // Reset and focus day selections
        document.getElementById('appointment_date').value = '';
        const timeSelect = document.getElementById('appointment_time');
        timeSelect.innerHTML = '<option value="">Select date first...</option>';
        timeSelect.disabled = true;
        document.getElementById('booking-submit-btn').disabled = true;
        
        showToast(`Physician: ${name} Selected`, 'success');
        document.getElementById('scheduling-panel').scrollIntoView({ behavior: 'smooth' });
    }

    function fetchTimeSlots() {
        if (!activeDoctorId) return;

        const dateVal = document.getElementById('appointment_date').value;
        if (!dateVal) return;

        const timeSelect = document.getElementById('appointment_time');
        timeSelect.innerHTML = '<option value="">Checking slots...</option>';
        timeSelect.disabled = true;

        fetch(`book.php?action=get_slots&doctor_id=${activeDoctorId}&date=${dateVal}`)
            .then(res => res.json())
            .then(data => {
                timeSelect.innerHTML = '';
                
                if (data.error) {
                    timeSelect.innerHTML = `<option value="">${data.error}</option>`;
                    document.getElementById('booking-submit-btn').disabled = true;
                    return;
                }

                if (!data.slots || data.slots.length === 0) {
                    timeSelect.innerHTML = '<option value="">No open times for today</option>';
                    document.getElementById('booking-submit-btn').disabled = true;
                    return;
                }

                let availableCount = 0;
                data.slots.forEach(slot => {
                    const opt = document.createElement('option');
                    opt.value = slot.time_value;
                    opt.textContent = slot.time_label + (slot.status === 'booked' ? ' (Reserved)' : '');
                    if (slot.status === 'booked') {
                        opt.disabled = true;
                    } else {
                        availableCount++;
                    }
                    timeSelect.appendChild(opt);
                });

                if (availableCount > 0) {
                    timeSelect.disabled = false;
                    document.getElementById('booking-submit-btn').disabled = false;
                } else {
                    timeSelect.innerHTML = '<option value="">Fully booked this date</option>';
                }
            });
    }

    function validateBookingForm() {
        const docId = document.getElementById('form-doctor-id').value;
        const date = document.getElementById('appointment_date').value;
        const time = document.getElementById('appointment_time').value;

        if (!docId) {
            showToast('Please select a doctor from the list first.', 'error');
            return false;
        }
        if (!date || !time) {
            showToast('Please fill in both Date and Time slots.', 'error');
            return false;
        }
        return true;
    }
</script>

<?php require_once '../includes/footer.php'; ?>
