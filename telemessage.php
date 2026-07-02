<?php
/**
 * MedConnect - Virtual Telemedicine Clinic Chat System
 * Acts as AJAX controller for messages/attachments, and renders the frontend telehealth room
 */
require_once 'config.php';
require_once 'includes/functions.php';

// Force authentication
requireLogin();

$db = getDBConnection();
$userId = $_SESSION['user_id'];
$role = $_SESSION['user_role'];

// ==========================================
// 1. AJAX ENDPOINTS (JSON responses)
// ==========================================

// GET MESSAGES ENDPOINT
if (isset($_GET['action']) && $_GET['action'] === 'get_messages') {
    header('Content-Type: application/json');
    $apptId = (int)($_GET['appt_id'] ?? 0);
    $lastId = (int)($_GET['last_id'] ?? 0);

    if (!$apptId) {
        echo json_encode([]);
        exit;
    }

    // Verify user is a participant of the appointment
    $chkStmt = $db->prepare("
        SELECT a.id, p.user_id as patient_user_id, d.user_id as doctor_user_id 
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN doctors d ON a.doctor_id = d.id
        WHERE a.id = ?
    ");
    $chkStmt->execute([$apptId]);
    $participants = $chkStmt->fetch();

    if (!$participants || ($participants['patient_user_id'] != $userId && $participants['doctor_user_id'] != $userId)) {
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }

    // Fetch new messages
    $msgStmt = $db->prepare("
        SELECT * FROM messages 
        WHERE appointment_id = ? AND id > ? 
        ORDER BY id ASC
    ");
    $msgStmt->execute([$apptId, $lastId]);
    $messages = $msgStmt->fetchAll();

    echo json_encode($messages);
    exit;
}

// POST ACTIONS (SEND TEXT / SEND FILE)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $apptId = (int)($_POST['appt_id'] ?? 0);
    $receiverId = (int)($_POST['receiver_id'] ?? 0);
    $action = $_POST['action'];

    if (!$apptId || !$receiverId) {
        echo json_encode(['success' => false, 'error' => 'Invalid parameters.']);
        exit;
    }

    // Verify appointment access
    $chkStmt = $db->prepare("
        SELECT a.id, p.user_id as patient_user_id, d.user_id as doctor_user_id 
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN doctors d ON a.doctor_id = d.id
        WHERE a.id = ?
    ");
    $chkStmt->execute([$apptId]);
    $participants = $chkStmt->fetch();

    if (!$participants || ($participants['patient_user_id'] != $userId && $participants['doctor_user_id'] != $userId)) {
        echo json_encode(['success' => false, 'error' => 'Access denied.']);
        exit;
    }

    if ($action === 'send_message') {
        $text = sanitizeInput($_POST['message_text'] ?? '');
        
        if (empty($text)) {
            echo json_encode(['success' => false, 'error' => 'Empty text.']);
            exit;
        }

        $ins = $db->prepare("
            INSERT INTO messages (sender_id, receiver_id, appointment_id, message_text) 
            VALUES (?, ?, ?, ?)
        ");
        $ins->execute([$userId, $receiverId, $apptId, $text]);

        // Add matching notification
        addNotification($receiverId, "New message received in clinical chat.", 'message', "telemessage.php?appt_id=$apptId");

        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'send_file') {
        if (!isset($_FILES['chat_file']) || $_FILES['chat_file']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'error' => 'File upload error code: ' . ($_FILES['chat_file']['error'] ?? 'No file')]);
            exit;
        }

        $fileTmp = $_FILES['chat_file']['tmp_name'];
        $fileName = $_FILES['chat_file']['name'];
        $fileSize = $_FILES['chat_file']['size'];
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $allowedExts = ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'doc', 'docx'];
        if (!in_array($fileExt, $allowedExts)) {
            echo json_encode(['success' => false, 'error' => 'Unsupported file format.']);
            exit;
        }

        if ($fileSize > 8 * 1024 * 1024) { // 8MB limit
            echo json_encode(['success' => false, 'error' => 'Attachment exceeds 8MB limit.']);
            exit;
        }

        // Upload path check
        $uploadDir = BASE_PATH . '/uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $uniqueName = 'chat_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $fileExt;
        
        if (move_uploaded_file($fileTmp, $uploadDir . $uniqueName)) {
            $ins = $db->prepare("
                INSERT INTO messages (sender_id, receiver_id, appointment_id, file_path, file_type) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $ins->execute([$userId, $receiverId, $apptId, $uniqueName, $fileExt]);
            
            // Add notification
            addNotification($receiverId, "Shared an attachment in clinical chat.", 'message', "telemessage.php?appt_id=$apptId");
            
            echo json_encode(['success' => true]);
            exit;
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to save uploaded file.']);
            exit;
        }
    }
    
    echo json_encode(['success' => false, 'error' => 'Invalid action.']);
    exit;
}

// ==========================================
// 2. CHAT UI RENDERING
// ==========================================

$apptId = (int)($_GET['appt_id'] ?? 0);
$activeAppointment = null;
$peerInfo = null;

if ($apptId) {
    // Load active appointment details
    $apptQuery = $db->prepare("
        SELECT a.*, 
               p.full_name as patient_name, p.profile_photo as patient_photo, p.user_id as patient_user_id,
               d.full_name as doctor_name, d.profile_photo as doctor_photo, d.user_id as doctor_user_id,
               s.name as spec_name
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN doctors d ON a.doctor_id = d.id
        JOIN specializations s ON d.specialization_id = s.id
        WHERE a.id = ?
    ");
    $apptQuery->execute([$apptId]);
    $activeAppointment = $apptQuery->fetch();

    if ($activeAppointment) {
        // Confirm participant
        if ($activeAppointment['patient_user_id'] != $userId && $activeAppointment['doctor_user_id'] != $userId) {
            setToast('Unauthorized access to consultation room.', 'error');
            header('Location: dashboard.php');
            exit;
        }

        // Set up peer info details
        if ($role === 'patient') {
            $peerInfo = [
                'user_id' => $activeAppointment['doctor_user_id'],
                'name' => $activeAppointment['doctor_name'],
                'avatar' => $activeAppointment['doctor_photo'],
                'subtext' => $activeAppointment['spec_name'] . ' (Doctor)',
                'is_doctor' => true
            ];
        } else {
            $peerInfo = [
                'user_id' => $activeAppointment['patient_user_id'],
                'name' => $activeAppointment['patient_name'],
                'avatar' => $activeAppointment['patient_photo'],
                'subtext' => 'Connected Patient',
                'is_doctor' => false
            ];
        }
    }
}

// Fetch list of active appointments to show in the sidebar
$sidebarAppts = [];
if ($role === 'patient') {
    // Get patient primary ID
    $patId = $db->prepare("SELECT id FROM patients WHERE user_id = ?");
    $patId->execute([$userId]);
    $pId = $patId->fetchColumn();

    $stmt = $db->prepare("
        SELECT a.id, a.appointment_date, d.full_name as peer_name, d.profile_photo as peer_avatar, s.name as subtext
        FROM appointments a
        JOIN doctors d ON a.doctor_id = d.id
        JOIN specializations s ON d.specialization_id = s.id
        WHERE a.patient_id = ? AND a.status != 'cancelled'
        ORDER BY a.appointment_date DESC
    ");
    $stmt->execute([$pId]);
    $sidebarAppts = $stmt->fetchAll();
} else {
    // Get doctor primary ID
    $docId = $db->prepare("SELECT id FROM doctors WHERE user_id = ?");
    $docId->execute([$userId]);
    $dId = $docId->fetchColumn();

    $stmt = $db->prepare("
        SELECT a.id, a.appointment_date, p.full_name as peer_name, p.profile_photo as peer_avatar, 'Connected Patient' as subtext
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        WHERE a.doctor_id = ? AND a.status != 'cancelled'
        ORDER BY a.appointment_date DESC
    ");
    $stmt->execute([$dId]);
    $sidebarAppts = $stmt->fetchAll();
}

require_once 'includes/header.php';
?>

<div class="container" style="padding: 40px 0;">
    <div class="chat-container">
        
        <!-- Sidebar: Consultations list -->
        <div class="chat-sidebar">
            <div class="chat-search">
                <h4 style="font-size: 1.1rem;"><i class="fa-solid fa-folder-medical" style="color: var(--accent);"></i> Clinic Consults</h4>
                <p style="color: var(--text-secondary); font-size: 0.8rem; margin-top: 3px;">Select channel to start consult</p>
            </div>
            <div class="chat-users-list">
                <?php if (empty($sidebarAppts)): ?>
                    <p style="color: var(--text-secondary); text-align: center; padding: 25px 10px; font-size: 0.85rem;">No clinic consults scheduled.</p>
                <?php else: ?>
                    <?php foreach ($sidebarAppts as $sa): 
                        $isActiveItem = ($sa['id'] == $apptId);
                        $avatarFolder = ($role === 'patient') ? 'uploads/' : 'uploads/'; // centralized
                        $avatarDefault = ($role === 'patient') ? 'default-doctor.png' : 'default.png';
                    ?>
                        <a href="telemessage.php?appt_id=<?php echo $sa['id']; ?>" class="chat-user-item <?php echo $isActiveItem ? 'active' : ''; ?>" style="text-decoration: none; color: inherit;">
                            <img src="<?php echo BASE_URL; ?>/uploads/<?php echo $sa['peer_avatar']; ?>" onerror="this.src='<?php echo BASE_URL; ?>/assets/images/<?php echo $avatarDefault; ?>'" alt="Avatar">
                            <div class="chat-user-meta">
                                <h5><?php echo htmlspecialchars($sa['peer_name']); ?></h5>
                                <p><?php echo htmlspecialchars($sa['subtext']); ?></p>
                                <span style="font-size: 0.65rem; color: var(--accent);"><?php echo date('M j, Y', strtotime($sa['appointment_date'])); ?></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Chat Area -->
        <?php if (!$activeAppointment): ?>
            <div style="display: flex; flex-direction: column; justify-content: center; align-items: center; background: rgba(0,0,0,0.1); padding: 40px; text-align: center;">
                <i class="fa-solid fa-comments" style="font-size: 4rem; opacity: 0.2; margin-bottom: 20px; color: var(--accent);"></i>
                <h3>Virtual Telemedicine Suite</h3>
                <p style="color: var(--text-secondary); max-width: 400px; margin-top: 10px; font-size: 0.95rem;">Select an appointment card from the sidebar to open the secure medical chat and video console.</p>
            </div>
        <?php else: ?>
            <div class="chat-main">
                <!-- Inputs definitions for JS access -->
                <input type="hidden" id="chat-appt-id" value="<?php echo $apptId; ?>">
                <input type="hidden" id="chat-user-id" value="<?php echo $userId; ?>">
                <input type="hidden" id="chat-target-user-id" value="<?php echo $peerInfo['user_id']; ?>">

                <!-- Chat Header -->
                <div class="chat-header">
                    <div class="chat-header-user">
                        <img src="<?php echo BASE_URL; ?>/uploads/<?php echo $peerInfo['avatar']; ?>" onerror="this.src='<?php echo BASE_URL; ?>/assets/images/<?php echo $peerInfo['is_doctor'] ? 'default-doctor.png' : 'default.png'; ?>'" alt="Peer Avatar">
                        <div>
                            <h4 style="font-size: 1.05rem;"><?php echo htmlspecialchars($peerInfo['name']); ?></h4>
                            <p style="font-size: 0.8rem; color: var(--text-secondary);"><?php echo htmlspecialchars($peerInfo['subtext']); ?></p>
                        </div>
                    </div>
                    
                    <div class="chat-header-actions">
                        <button type="button" class="btn btn-secondary" style="padding: 8px 16px; font-size: 0.85rem; border-radius: 8px;" onclick="triggerSimulatedCall('Voice')">
                            <i class="fa-solid fa-phone"></i> Voice Call
                        </button>
                        <button type="button" class="btn btn-primary" style="padding: 8px 16px; font-size: 0.85rem; border-radius: 8px;" onclick="triggerSimulatedCall('Video')">
                            <i class="fa-solid fa-video"></i> Video Clinic
                        </button>
                    </div>
                </div>

                <!-- Chat Messages Target Container -->
                <div class="chat-body" id="chat-body-target">
                    <!-- Dynamic AJAX insertion inside chat.js -->
                </div>

                <!-- Chat Footer forms -->
                <div class="chat-footer">
                    <button type="button" class="btn btn-secondary" id="chat-attach-btn" style="padding: 10px 14px; border-radius: 50%; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; font-size: 1rem;">
                        <i class="fa-solid fa-paperclip"></i>
                    </button>
                    <input type="file" id="chat-file-input" style="display: none;" accept=".pdf,.png,.jpg,.jpeg,.doc,.docx">
                    
                    <div class="chat-input-wrapper">
                        <form id="chat-send-form" style="display: flex; width: 100%; gap: 10px;">
                            <input type="text" id="chat-msg-input" placeholder="Type clinical message or share reports..." autocomplete="off">
                            <button type="submit" class="btn btn-primary" style="padding: 10px 20px; border-radius: 50px; font-size: 0.95rem;">
                                <i class="fa-solid fa-paper-plane"></i> Send
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </div>
</div>

<!-- Bind chat processing scripts -->
<script src="<?php echo BASE_URL; ?>/assets/js/chat.js"></script>

<?php require_once 'includes/footer.php'; ?>
