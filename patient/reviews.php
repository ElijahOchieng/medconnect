<?php
/**
 * MedConnect - Leave Doctor Reviews & Ratings
 */
require_once '../config.php';
require_once '../includes/functions.php';

requireRole('patient');

$db = getDBConnection();
$error = '';
$success = '';

// Get patient details
$patStmt = $db->prepare("SELECT id FROM patients WHERE user_id = ?");
$patStmt->execute([$_SESSION['user_id']]);
$patient = $patStmt->fetch();
$patientId = $patient['id'];

$apptId = (int)($_GET['appt_id'] ?? 0);

if (!$apptId) {
    setToast('Invalid appointment details.', 'error');
    header('Location: index.php');
    exit;
}

// Check if appointment is valid, completed, owned, and not already reviewed
$apptStmt = $db->prepare("
    SELECT a.*, d.full_name as doctor_name, d.id as doctor_id, d.user_id as doctor_user_id
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    WHERE a.id = ? AND a.patient_id = ?
");
$apptStmt->execute([$apptId, $patientId]);
$appt = $apptStmt->fetch();

if (!$appt) {
    setToast('Appointment records not found.', 'error');
    header('Location: index.php');
    exit;
}

if ($appt['status'] !== 'completed') {
    setToast('You can only review completed appointments.', 'error');
    header('Location: index.php');
    exit;
}

// Check if review already exists
$revStmt = $db->prepare("SELECT id FROM reviews WHERE appointment_id = ?");
$revStmt->execute([$apptId]);
if ($revStmt->fetch()) {
    setToast('You have already submitted a review for this clinical visit.', 'warning');
    header('Location: index.php');
    exit;
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_submit'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = 'CSRF validation failed. Please refresh.';
    } else {
        $rating = (int)($_POST['rating'] ?? 0);
        $review_text = sanitizeInput($_POST['review_text'] ?? '');

        if ($rating < 1 || $rating > 5) {
            $error = 'Please select a rating between 1 and 5 stars.';
        } else {
            try {
                $db->beginTransaction();
                
                $insStmt = $db->prepare("
                    INSERT INTO reviews (appointment_id, patient_id, doctor_id, rating, review_text) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $insStmt->execute([$apptId, $patientId, $appt['doctor_id'], $rating, $review_text]);
                
                // Add notification for doctor
                $msg = "Patient John Doe left you a " . $rating . "-star review.";
                addNotification($appt['doctor_user_id'], $msg, 'general', 'doctor/index.php');
                
                $db->commit();
                setToast('Thank you for rating your visit!', 'success');
                header('Location: index.php');
                exit;
            } catch (Exception $e) {
                $db->rollBack();
                $error = 'Failed to submit review: ' . $e->getMessage();
            }
        }
    }
}

$csrf_token = generateCSRFToken();
require_once '../includes/header.php';
?>

<div class="container" style="min-height: 80vh; display: flex; justify-content: center; align-items: center; padding: 60px 0;">
    <div class="glass-panel" style="width: 100%; max-width: 500px; text-align: center;">
        <div style="font-size: 2.5rem; color: var(--warning); margin-bottom: 15px;">
            <i class="fa-solid fa-star-half-stroke"></i>
        </div>
        <h2>Submit Clinical Review</h2>
        <p style="color: var(--text-secondary); font-size: 0.95rem; margin-bottom: 25px;">
            Rate your consultation visit with <strong><?php echo htmlspecialchars($appt['doctor_name']); ?></strong> on <?php echo date('M j, Y', strtotime($appt['appointment_date'])); ?>.
        </p>

        <?php if ($error): ?>
            <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid var(--danger); border-radius: 12px; padding: 12px; margin-bottom: 20px; color: var(--danger); font-size: 0.9rem; text-align: left;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="reviews.php?appt_id=<?php echo $apptId; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            
            <div class="form-group" style="margin-bottom: 30px;">
                <label>Select Rating Stars *</label>
                <div style="display: flex; justify-content: center; gap: 15px; font-size: 2rem; margin-top: 10px;">
                    <div class="star-rating">
                        <!-- Custom star layout using standard inputs -->
                        <select name="rating" id="rating" class="form-control" style="width: 150px; text-align: center; font-size: 1.1rem; font-weight: 600;">
                            <option value="5">★★★★★ (5/5)</option>
                            <option value="4">★★★★☆ (4/5)</option>
                            <option value="3">★★★☆☆ (3/5)</option>
                            <option value="2">★★☆☆☆ (2/5)</option>
                            <option value="1">★☆☆☆☆ (1/5)</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-group" style="text-align: left;">
                <label for="review_text">Review Description / Feedback</label>
                <textarea name="review_text" id="review_text" class="form-control" rows="4" placeholder="Briefly describe your experience during the video consultation or clinic checkup..."></textarea>
            </div>

            <button type="submit" name="review_submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">
                <i class="fa-solid fa-paper-plane"></i> Submit Feedback
            </button>
            <a href="index.php" class="btn btn-secondary" style="width: 100%; margin-top: 10px;">Cancel</a>
        </form>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
