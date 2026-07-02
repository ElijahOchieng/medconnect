<?php
/**
 * MedConnect - User Login Interface
 * Supporting Standard Sign-In & Mock Google OAuth Integration
 */
require_once 'config.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';

// Handle Standard Email/Password Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_submit'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = 'CSRF validation failed. Please refresh the page.';
    } else {
        $email = sanitizeInput($_POST['email']);
        $password = $_POST['password'];

        if (empty($email) || empty($password)) {
            $error = 'Please fill in all fields.';
        } else {
            $db = getDBConnection();
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] === 'suspended') {
                    $error = 'Your account has been suspended. Please contact administration.';
                } else {
                    // Start Session and store details
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['user_email'] = $user['email'];

                    setToast('Welcome back, ' . $user['email'] . '!', 'success');
                    header('Location: dashboard.php');
                    exit;
                }
            } else {
                $error = 'Invalid email or password.';
            }
        }
    }
}

// Handle Mock Google OAuth Login Trigger
if (isset($_GET['google_oauth_mock'])) {
    // Determine target mock login role ('patient', 'doctor', or 'admin')
    $mockRole = sanitizeInput($_GET['google_oauth_mock']);
    $db = getDBConnection();
    
    $email = '';
    if ($mockRole === 'patient') {
        $email = 'john.doe@gmail.com';
    } elseif ($mockRole === 'doctor') {
        $email = 'dentist.smith@medconnect.com';
    } else {
        $email = 'admin@medconnect.com';
    }

    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_email'] = $user['email'];

        setToast('Successfully signed in with Google (Mock Auth)', 'success');
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Mock user could not be found. Please reset database schema.';
    }
}

$csrf_token = generateCSRFToken();
require_once 'includes/header.php';
?>

<div class="container" style="min-height: 80vh; display: flex; justify-content: center; align-items: center; padding: 60px 0;">
    <div class="glass-panel" style="width: 100%; max-width: 480px; text-align: center; position: relative; overflow: hidden;">
        <div style="font-size: 2.5rem; color: var(--accent); margin-bottom: 10px;">
            <i class="fa-solid fa-user-shield"></i>
        </div>
        <h2 style="font-size: 1.8rem; margin-bottom: 5px;">Access Portal</h2>
        <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 30px;">Sign in to your MedConnect clinical profile</p>

        <?php if ($error): ?>
            <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid var(--danger); border-radius: 12px; padding: 12px; margin-bottom: 20px; color: var(--danger); font-size: 0.9rem;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['error']) && $_GET['error'] === 'suspended'): ?>
            <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid var(--danger); border-radius: 12px; padding: 12px; margin-bottom: 20px; color: var(--danger); font-size: 0.9rem;">
                <i class="fas fa-exclamation-circle"></i> Your account has been suspended.
            </div>
        <?php endif; ?>

        <!-- Standard Login Form -->
        <form method="POST" action="login.php">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            
            <div class="form-group" style="text-align: left;">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="name@example.com" required autocomplete="email">
            </div>

            <div class="form-group" style="text-align: left;">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required autocomplete="current-password">
            </div>

            <button type="submit" name="login_submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">
                <i class="fa-solid fa-sign-in-alt"></i> Login
            </button>
        </form>

        <!-- Divider -->
        <div style="display: flex; align-items: center; justify-content: center; gap: 15px; margin: 30px 0 20px 0;">
            <div style="flex: 1; height: 1px; background: var(--border-color);"></div>
            <span style="font-size: 0.8rem; color: var(--text-secondary); text-transform: uppercase;">or sign in with</span>
            <div style="flex: 1; height: 1px; background: var(--border-color);"></div>
        </div>

        <!-- Google OAuth Mock Interface -->
        <div style="display: flex; flex-direction: column; gap: 10px;">
            <a href="login.php?google_oauth_mock=patient" class="btn btn-secondary" style="font-size: 0.85rem;">
                <i class="fab fa-google" style="color: #ea4335;"></i> Google Sign-In (Mock Patient)
            </a>
            <a href="login.php?google_oauth_mock=doctor" class="btn btn-secondary" style="font-size: 0.85rem;">
                <i class="fab fa-google" style="color: #ea4335;"></i> Google Sign-In (Mock Doctor)
            </a>
        </div>

        <p style="margin-top: 30px; font-size: 0.9rem; color: var(--text-secondary);">
            Don't have an account? <a href="register.php" style="color: var(--accent); font-weight: 600;">Sign Up</a>
        </p>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
