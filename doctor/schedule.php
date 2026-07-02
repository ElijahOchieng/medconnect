<?php
/**
 * MedConnect - Configure Clinician Weekly Working Hours
 */
require_once '../config.php';
require_once '../includes/functions.php';

requireRole('doctor');

$db = getDBConnection();
$error = '';
$success = '';

// Get doctor details
$docStmt = $db->prepare("SELECT id FROM doctors WHERE user_id = ?");
$docStmt->execute([$_SESSION['user_id']]);
$doctor = $docStmt->fetch();
$doctorId = $doctor['id'];

// Days list helper
$daysOfWeek = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

// Fetch current active schedules
$schedStmt = $db->prepare("SELECT * FROM schedules WHERE doctor_id = ?");
$schedStmt->execute([$doctorId]);
$existingSchedules = [];
while ($row = $schedStmt->fetch()) {
    $existingSchedules[$row['day_of_week']] = [
        'start' => substr($row['start_time'], 0, 5),
        'end' => substr($row['end_time'], 0, 5)
    ];
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['schedule_submit'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = 'CSRF validation failed. Please refresh.';
    } else {
        try {
            $db->beginTransaction();
            
            // Delete existing schedules to reset
            $delStmt = $db->prepare("DELETE FROM schedules WHERE doctor_id = ?");
            $delStmt->execute([$doctorId]);
            
            // Insert active schedule days
            $insStmt = $db->prepare("
                INSERT INTO schedules (doctor_id, day_of_week, start_time, end_time) 
                VALUES (?, ?, ?, ?)
            ");
            
            $addedCount = 0;
            foreach ($daysOfWeek as $day) {
                if (isset($_POST['days'][$day]['active'])) {
                    $start = sanitizeInput($_POST['days'][$day]['start']);
                    $end = sanitizeInput($_POST['days'][$day]['end']);
                    
                    if (empty($start) || empty($end)) {
                        throw new Exception("Please specify start and end times for active days.");
                    }
                    
                    if ($start >= $end) {
                        throw new Exception("End time must be after start time on $day.");
                    }
                    
                    $insStmt->execute([$doctorId, $day, $start . ':00', $end . ':00']);
                    $addedCount++;
                }
            }
            
            $db->commit();
            setToast('Schedule configuration updated successfully.', 'success');
            header('Location: schedule.php');
            exit;
            
        } catch (Exception $e) {
            $db->rollBack();
            $error = $e->getMessage();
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
            <li><a href="index.php"><i class="fa-solid fa-chart-line"></i> Summary Stats</a></li>
            <li><a href="schedule.php" class="active"><i class="fa-solid fa-calendar-days"></i> Configure Schedule</a></li>
            <li><a href="patients.php"><i class="fa-solid fa-hospital-user"></i> My Patients Chart</a></li>
            <li><a href="../telemessage.php"><i class="fa-solid fa-comments"></i> Virtual Clinic Chat</a></li>
        </ul>
    </aside>

    <!-- Content -->
    <section class="dashboard-content">
        <div style="margin-bottom: 30px;">
            <h1 style="font-size: 2rem;">Weekly Calendar Scheduler</h1>
            <p style="color: var(--text-secondary);">Configure active working hours and availability slots. Patients will book appointments in hourly intervals based on this schedule.</p>
        </div>

        <?php if ($error): ?>
            <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid var(--danger); border-radius: 12px; padding: 12px; margin-bottom: 25px; color: var(--danger); font-size: 0.9rem;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="glass-panel" style="padding: 30px;">
            <h3 style="font-size: 1.15rem; margin-bottom: 25px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                <i class="fa-solid fa-business-time" style="color: var(--accent);"></i> Configure Hours per Weekday
            </h3>

            <form method="POST" action="schedule.php">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                
                <div style="display: flex; flex-direction: column; gap: 20px; margin-bottom: 30px;">
                    <?php foreach ($daysOfWeek as $day): 
                        $isActive = isset($existingSchedules[$day]);
                        $startVal = $isActive ? $existingSchedules[$day]['start'] : '09:00';
                        $endVal = $isActive ? $existingSchedules[$day]['end'] : '17:00';
                    ?>
                        <div style="display: grid; grid-template-columns: 180px 1fr 1fr; align-items: center; gap: 20px; background: rgba(0,0,0,0.15); border: 1px solid var(--border-color); padding: 15px 25px; border-radius: 14px;">
                            <!-- Active Checkbox -->
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <input type="checkbox" name="days[<?php echo $day; ?>][active]" id="active_<?php echo $day; ?>" value="1" <?php echo $isActive ? 'checked' : ''; ?> style="width: 18px; height: 18px; cursor: pointer;">
                                <label for="active_<?php echo $day; ?>" style="font-weight: 600; font-size: 1rem; cursor: pointer; text-transform: none; color: var(--text-primary); margin: 0;"><?php echo $day; ?></label>
                            </div>
                            
                            <!-- Start Time Input -->
                            <div class="form-group" style="margin: 0;">
                                <label style="font-size: 0.75rem; margin-bottom: 5px;">Shift Starts</label>
                                <input type="time" name="days[<?php echo $day; ?>][start]" value="<?php echo $startVal; ?>" class="form-control" style="padding: 8px 12px;">
                            </div>

                            <!-- End Time Input -->
                            <div class="form-group" style="margin: 0;">
                                <label style="font-size: 0.75rem; margin-bottom: 5px;">Shift Ends</label>
                                <input type="time" name="days[<?php echo $day; ?>][end]" value="<?php echo $endVal; ?>" class="form-control" style="padding: 8px 12px;">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <button type="submit" name="schedule_submit" class="btn btn-primary" style="padding: 12px 35px;">
                    <i class="fa-solid fa-save"></i> Save Schedule Configuration
                </button>
            </form>
        </div>
    </section>
</div>

<?php require_once '../includes/footer.php'; ?>
