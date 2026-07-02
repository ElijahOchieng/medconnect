<?php
/**
 * MedConnect - Registration Portal
 * Dedicated Patient & Doctor registration workflows with tabbed views
 */
require_once 'config.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';

// Load specializations for doctor registration form
$db = getDBConnection();
$specStmt = $db->query("SELECT id, name FROM specializations ORDER BY name ASC");
$specializations = $specStmt->fetchAll();

// Process Register Request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_submit'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = 'CSRF validation failed. Please refresh the page.';
    } else {
        $role = sanitizeInput($_POST['role']); // 'patient' or 'doctor'
        $email = sanitizeInput($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        // Basic Validations
        if (empty($email) || empty($password) || empty($confirm_password)) {
            $error = 'Please fill in all core fields.';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } else {
            // Check if user email is unique
            $checkStmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $checkStmt->execute([$email]);
            if ($checkStmt->fetch()) {
                $error = 'Email address is already registered.';
            } else {
                // Initialize transactional database write
                try {
                    $db->beginTransaction();

                    // 1. Create entry in users table
                    // Doctor registrations start as 'pending'
                    $status = ($role === 'doctor') ? 'pending' : 'approved';
                    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                    
                    $userInsert = $db->prepare("INSERT INTO users (email, password, role, status) VALUES (?, ?, ?, ?)");
                    $userInsert->execute([$email, $hashedPassword, $role, $status]);
                    $userId = $db->lastInsertId();

                    if ($role === 'patient') {
                        // 2. Capture Patient Profile
                        $fullName = sanitizeInput($_POST['p_full_name']);
                        $dob = sanitizeInput($_POST['p_dob']);
                        $gender = sanitizeInput($_POST['p_gender']);
                        $phone = sanitizeInput($_POST['p_phone']);
                        $address = sanitizeInput($_POST['p_address']);
                        $emergency = sanitizeInput($_POST['p_emergency']);
                        $blood = sanitizeInput($_POST['p_blood_group']);
                        $allergies = sanitizeInput($_POST['p_allergies']);
                        $history = sanitizeInput($_POST['p_medical_history']);

                        $patientInsert = $db->prepare("
                            INSERT INTO patients (user_id, full_name, dob, gender, phone, address, emergency_contact, blood_group, allergies, medical_history) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        $patientInsert->execute([$userId, $fullName, $dob, $gender, $phone, $address, $emergency, $blood, $allergies, $history]);
                        
                        $db->commit();
                        setToast('Registration successful! You can now log in.', 'success');
                        header('Location: login.php');
                        exit;

                    } elseif ($role === 'doctor') {
                        // 3. Capture Doctor Profile
                        $fullName = sanitizeInput($_POST['d_full_name']);
                        $phone = sanitizeInput($_POST['d_phone']);
                        $specId = (int)$_POST['d_specialization'];
                        $license = sanitizeInput($_POST['d_license']);
                        $quals = sanitizeInput($_POST['d_qualifications']);
                        $exp = (int)$_POST['d_experience'];
                        $fee = (float)$_POST['d_fee'];
                        $bio = sanitizeInput($_POST['d_bio']);

                        // Validate unique license
                        $licStmt = $db->prepare("SELECT id FROM doctors WHERE license_number = ?");
                        $licStmt->execute([$license]);
                        if ($licStmt->fetch()) {
                            $db->rollBack();
                            $error = 'Medical license number already exists.';
                        } else {
                            $doctorInsert = $db->prepare("
                                INSERT INTO doctors (user_id, full_name, phone, specialization_id, license_number, qualifications, experience, consultation_fee, bio) 
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                            ");
                            $doctorInsert->execute([$userId, $fullName, $phone, $specId, $license, $quals, $exp, $fee, $bio]);
                            
                            $db->commit();
                            setToast('Registration successful! Your profile is pending Admin approval.', 'success');
                            header('Location: login.php');
                            exit;
                        }
                    }
                } catch (Exception $e) {
                    $db->rollBack();
                    $error = 'Registration failed: ' . $e->getMessage();
                }
            }
        }
    }
}

$csrf_token = generateCSRFToken();
require_once 'includes/header.php';
?>

<div class="container" style="min-height: 85vh; padding: 60px 0; display: flex; justify-content: center; align-items: center;">
    <div class="glass-panel" style="width: 100%; max-width: 650px;">
        <div style="text-align: center; margin-bottom: 30px;">
            <div style="font-size: 2.2rem; color: var(--accent); margin-bottom: 10px;">
                <i class="fa-solid fa-user-plus"></i>
            </div>
            <h2>Create an Account</h2>
            <p style="color: var(--text-secondary); font-size: 0.95rem;">Join MedConnect to consult with top-rated medical specialists</p>
        </div>

        <?php if ($error): ?>
            <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid var(--danger); border-radius: 12px; padding: 12px; margin-bottom: 25px; color: var(--danger); font-size: 0.9rem;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Tabs Toggle -->
        <div style="display: flex; background: rgba(0,0,0,0.2); padding: 5px; border-radius: 12px; margin-bottom: 30px; border: 1px solid var(--border-color);">
            <button type="button" id="tab-patient-btn" class="btn" style="flex: 1; border-radius: 8px; font-size: 0.9rem;" onclick="toggleRegTab('patient')">
                <i class="fa-solid fa-hospital-user"></i> Register as Patient
            </button>
            <button type="button" id="tab-doctor-btn" class="btn" style="flex: 1; border-radius: 8px; font-size: 0.9rem;" onclick="toggleRegTab('doctor')">
                <i class="fa-solid fa-user-doctor"></i> Register as Doctor
            </button>
        </div>

        <form method="POST" action="register.php">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="role" id="selected-role" value="patient">

            <!-- Shared Account Fields -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" name="email" id="email" class="form-control" placeholder="john.doe@example.com" required>
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number *</label>
                    <input type="text" name="phone_shared" id="phone_shared" class="form-control" placeholder="+1234567890">
                </div>
            </div>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" name="password" id="password" class="form-control" placeholder="Min. 6 characters" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Repeat password" required>
                </div>
            </div>

            <!-- Patient Specific Fields -->
            <div id="patient-fields-section">
                <h3 style="font-size: 1.1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 10px; margin: 20px 0;">Patient Demographic Information</h3>
                
                <div style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 20px;">
                    <div class="form-group">
                        <label for="p_full_name">Full Name *</label>
                        <input type="text" name="p_full_name" id="p_full_name" class="form-control" placeholder="John Doe">
                    </div>
                    <div class="form-group">
                        <label for="p_gender">Gender *</label>
                        <select name="p_gender" id="p_gender" class="form-control">
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 20px;">
                    <div class="form-group">
                        <label for="p_dob">Date of Birth *</label>
                        <input type="date" name="p_dob" id="p_dob" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="p_blood_group">Blood Group</label>
                        <select name="p_blood_group" id="p_blood_group" class="form-control">
                            <option value="">Choose...</option>
                            <option value="A+">A+</option>
                            <option value="A-">A-</option>
                            <option value="B+">B+</option>
                            <option value="B-">B-</option>
                            <option value="O+">O+</option>
                            <option value="O-">O-</option>
                            <option value="AB+">AB+</option>
                            <option value="AB-">AB-</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="p_address">Home Address</label>
                    <textarea name="p_address" id="p_address" class="form-control" rows="2" placeholder="123 Health Ave, SF"></textarea>
                </div>

                <div class="form-group">
                    <label for="p_emergency">Emergency Contact Details</label>
                    <input type="text" name="p_emergency" id="p_emergency" class="form-control" placeholder="Name (Relationship) - Phone">
                </div>

                <div class="form-group">
                    <label for="p_allergies">Allergies (If any)</label>
                    <textarea name="p_allergies" id="p_allergies" class="form-control" rows="2" placeholder="e.g. Penicillin, Peanuts, Pollen"></textarea>
                </div>

                <div class="form-group">
                    <label for="p_medical_history">Brief Medical History</label>
                    <textarea name="p_medical_history" id="p_medical_history" class="form-control" rows="2" placeholder="e.g. Chronic mild asthma, past surgeries, active treatments"></textarea>
                </div>
            </div>

            <!-- Doctor Specific Fields -->
            <div id="doctor-fields-section" style="display: none;">
                <h3 style="font-size: 1.1rem; border-bottom: 1px solid var(--border-color); padding-bottom: 10px; margin: 20px 0;">Doctor Professional Credentials</h3>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label for="d_full_name">Full Name *</label>
                        <input type="text" name="d_full_name" id="d_full_name" class="form-control" placeholder="Dr. Jane Smith">
                    </div>
                    <div class="form-group">
                        <label for="d_specialization">Specialization *</label>
                        <select name="d_specialization" id="d_specialization" class="form-control">
                            <?php foreach ($specializations as $spec): ?>
                                <option value="<?php echo $spec['id']; ?>"><?php echo htmlspecialchars($spec['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label for="d_license">Medical License Number *</label>
                        <input type="text" name="d_license" id="d_license" class="form-control" placeholder="LIC-MED-XXXXX">
                    </div>
                    <div class="form-group">
                        <label for="d_qualifications">Qualifications *</label>
                        <input type="text" name="d_qualifications" id="d_qualifications" class="form-control" placeholder="e.g. MD from Stanford University">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label for="d_experience">Years of Experience *</label>
                        <input type="number" name="d_experience" id="d_experience" class="form-control" placeholder="e.g. 8" min="0">
                    </div>
                    <div class="form-group">
                        <label for="d_fee">Consultation Fee ($) *</label>
                        <input type="number" name="d_fee" id="d_fee" class="form-control" placeholder="e.g. 75.00" step="0.01" min="0">
                    </div>
                </div>

                <div class="form-group">
                    <label for="d_bio">Professional Bio Summary</label>
                    <textarea name="d_bio" id="d_bio" class="form-control" rows="3" placeholder="Brief paragraph introducing yourself, your approach, and specialty."></textarea>
                </div>
            </div>

            <button type="submit" name="register_submit" class="btn btn-primary" style="width: 100%; margin-top: 20px;">
                <i class="fa-solid fa-user-plus"></i> Finalize Registration
            </button>
        </form>

        <p style="margin-top: 30px; text-align: center; font-size: 0.9rem; color: var(--text-secondary);">
            Already have an account? <a href="login.php" style="color: var(--accent); font-weight: 600;">Login</a>
        </p>
    </div>
</div>

<script>
    // Tab toggler between patient and doctor registration modes
    function toggleRegTab(role) {
        const patientBtn = document.getElementById('tab-patient-btn');
        const doctorBtn = document.getElementById('tab-doctor-btn');
        const patientSec = document.getElementById('patient-fields-section');
        const doctorSec = document.getElementById('doctor-fields-section');
        const roleInput = document.getElementById('selected-role');
        const phoneShared = document.getElementById('phone_shared');

        roleInput.value = role;

        if (role === 'patient') {
            patientBtn.className = 'btn btn-primary';
            doctorBtn.className = 'btn btn-secondary';
            patientSec.style.display = 'block';
            doctorSec.style.display = 'none';

            // Set validation attributes dynamically
            document.getElementById('p_full_name').required = true;
            document.getElementById('p_dob').required = true;
            document.getElementById('p_gender').required = true;
            
            document.getElementById('d_full_name').required = false;
            document.getElementById('d_license').required = false;
            document.getElementById('d_qualifications').required = false;
            document.getElementById('d_experience').required = false;
            document.getElementById('d_fee').required = false;
        } else {
            patientBtn.className = 'btn btn-secondary';
            doctorBtn.className = 'btn btn-primary';
            patientSec.style.display = 'none';
            doctorSec.style.display = 'block';

            // Set validation attributes dynamically
            document.getElementById('p_full_name').required = false;
            document.getElementById('p_dob').required = false;
            document.getElementById('p_gender').required = false;

            document.getElementById('d_full_name').required = true;
            document.getElementById('d_license').required = true;
            document.getElementById('d_qualifications').required = true;
            document.getElementById('d_experience').required = true;
            document.getElementById('d_fee').required = true;
        }
    }

    // Set defaults
    toggleRegTab('patient');

    // Link shared phone changes to specialized fields automatically
    document.getElementById('phone_shared').addEventListener('input', function() {
        const phoneVal = this.value;
        const patientPhone = document.createElement('input');
        patientPhone.type = 'hidden';
        patientPhone.name = 'p_phone';
        patientPhone.value = phoneVal;
        
        const doctorPhone = document.createElement('input');
        doctorPhone.type = 'hidden';
        doctorPhone.name = 'd_phone';
        doctorPhone.value = phoneVal;

        const existingPatientPhone = document.getElementById('p_phone_hidden');
        if(existingPatientPhone) existingPatientPhone.remove();
        patientPhone.id = 'p_phone_hidden';
        document.forms[0].appendChild(patientPhone);

        const existingDoctorPhone = document.getElementById('d_phone_hidden');
        if(existingDoctorPhone) existingDoctorPhone.remove();
        doctorPhone.id = 'd_phone_hidden';
        document.forms[0].appendChild(doctorPhone);
    });
</script>

<?php require_once 'includes/footer.php'; ?>
