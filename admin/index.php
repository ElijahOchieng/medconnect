<?php
/**
 * MedConnect - Admin Dashboard Panel
 * Supports Doctor Approvals, User Suspensions, Specialization Controls, System Analytics Reports
 */
require_once '../config.php';
require_once '../includes/functions.php';

requireRole('admin');

$db = getDBConnection();
$error = '';
$success = '';

// Handle Doctor Approvals
if (isset($_POST['approve_doctor'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = 'CSRF validation check failed.';
    } else {
        $docUserId = (int)$_POST['doc_user_id'];
        $upd = $db->prepare("UPDATE users SET status = 'approved' WHERE id = ?");
        $upd->execute([$docUserId]);
        
        // Notify doctor user
        addNotification($docUserId, "Your doctor profile was approved by Administration! You can now access your clinician console.", 'admin', 'doctor/index.php');
        
        setToast('Clinician account successfully approved.', 'success');
        header('Location: index.php?tab=approvals');
        exit;
    }
}

// Handle User Suspensions
if (isset($_POST['toggle_suspension'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = 'CSRF validation check failed.';
    } else {
        $targetUserId = (int)$_POST['target_user_id'];
        $newStatus = sanitizeInput($_POST['status_value']);
        
        if (in_array($newStatus, ['approved', 'suspended'])) {
            // Check to prevent self suspension
            if ($targetUserId === $_SESSION['user_id']) {
                setToast('You cannot suspend your own admin account.', 'error');
            } else {
                $upd = $db->prepare("UPDATE users SET status = ? WHERE id = ?");
                $upd->execute([$newStatus, $targetUserId]);
                setToast("User account status set to " . strtoupper($newStatus), 'success');
            }
        }
        header('Location: index.php?tab=users');
        exit;
    }
}

// Handle Adding New Specialization
if (isset($_POST['add_specialization'])) {
    if (!validateCSRFToken($_POST['csrf_token'])) {
        $error = 'CSRF check failed.';
    } else {
        $name = sanitizeInput($_POST['spec_name']);
        $icon = sanitizeInput($_POST['spec_icon']);
        $desc = sanitizeInput($_POST['spec_desc']);

        if (empty($name) || empty($icon)) {
            $error = 'Please fill in Specialization name and icon code.';
        } else {
            try {
                $ins = $db->prepare("INSERT INTO specializations (name, icon, description) VALUES (?, ?, ?)");
                $ins->execute([$name, $icon, $desc]);
                setToast("Specialization category '$name' added.", 'success');
            } catch (PDOException $e) {
                $error = 'Specialization already exists.';
            }
        }
        header('Location: index.php?tab=specs');
        exit;
    }
}

// --- Fetch Reports & Analytic Statistics ---
// User Role counts
$userStats = $db->query("SELECT role, status, COUNT(*) as count FROM users GROUP BY role, status")->fetchAll();
$totalPatients = 0;
$totalApprovedDoctors = 0;
$totalPendingDoctors = 0;
foreach ($userStats as $stat) {
    if ($stat['role'] === 'patient') $totalPatients += $stat['count'];
    if ($stat['role'] === 'doctor' && $stat['status'] === 'approved') $totalApprovedDoctors += $stat['count'];
    if ($stat['role'] === 'doctor' && $stat['status'] === 'pending') $totalPendingDoctors += $stat['count'];
}

// Appointments stats
$bookingStats = $db->query("
    SELECT
        COUNT(*) as total,
        SUM(status = 'pending') as pending,
        SUM(status = 'completed') as completed,
        SUM(status = 'cancelled') as cancelled
    FROM appointments
")->fetch();
$totalBookings = (int)$bookingStats['total'];
$pendingBookings = (int)$bookingStats['pending'];
$completedBookings = (int)$bookingStats['completed'];
$cancelledBookings = (int)$bookingStats['cancelled'];

// Fetch Pending Doctors list
$pendingStmt = $db->query("
    SELECT d.*, u.email, u.id as user_id, s.name as spec_name 
    FROM doctors d
    JOIN users u ON d.user_id = u.id
    JOIN specializations s ON d.specialization_id = s.id
    WHERE u.status = 'pending'
");
$pendingDoctors = $pendingStmt->fetchAll();

// Fetch all registered users directory
$usersStmt = $db->query("
    SELECT u.id, u.email, u.role, u.status, u.created_at,
           COALESCE(p.full_name, d.full_name) as name
    FROM users u
    LEFT JOIN patients p ON p.user_id = u.id
    LEFT JOIN doctors d ON d.user_id = u.id
    ORDER BY u.role ASC, u.created_at DESC
");
$systemUsers = $usersStmt->fetchAll();

// Fetch all Specializations
$specList = $db->query("SELECT * FROM specializations ORDER BY name ASC")->fetchAll();

$csrf_token = generateCSRFToken();
require_once '../includes/header.php';
?>

<div class="dashboard-layout">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-profile">
            <div style="font-size: 2.8rem; color: var(--accent);">
                <i class="fa-solid fa-laptop-medical"></i>
            </div>
            <div>
                <h3>Admin Terminal</h3>
                <p>ROOT CONTROLLER</p>
            </div>
        </div>
        <ul class="sidebar-menu">
            <li><a href="#" class="admin-tab-trigger active" onclick="switchAdminTab('analytics', this)"><i class="fa-solid fa-chart-pie"></i> System Analytics</a></li>
            <li><a href="#" class="admin-tab-trigger" onclick="switchAdminTab('approvals', this)"><i class="fa-solid fa-circle-check"></i> Doctor Approvals (<?php echo count($pendingDoctors); ?>)</a></li>
            <li><a href="#" class="admin-tab-trigger" onclick="switchAdminTab('users', this)"><i class="fa-solid fa-users-gear"></i> User Directory</a></li>
            <li><a href="#" class="admin-tab-trigger" onclick="switchAdminTab('specs', this)"><i class="fa-solid fa-list-check"></i> Specializations</a></li>
        </ul>
    </aside>

    <!-- Content -->
    <section class="dashboard-content">
        <div style="margin-bottom: 30px;">
            <h1 style="font-size: 2rem;">System Control Console</h1>
            <p style="color: var(--text-secondary);">Manage hospital applications, approve clinician profiles, block users, and inspect analytical reports.</p>
        </div>

        <?php if ($error): ?>
            <div style="background: rgba(239, 68, 68, 0.15); border: 1px solid var(--danger); border-radius: 12px; padding: 12px; margin-bottom: 25px; color: var(--danger); font-size: 0.9rem;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- ================= TAB 1: ANALYTICS ================= -->
        <div class="admin-tab-panel" id="panel-analytics">
            <div class="dashboard-stats-grid">
                <div class="stat-widget">
                    <div class="stat-widget-info">
                        <h4>Total Patients</h4>
                        <p><?php echo $totalPatients; ?></p>
                    </div>
                    <div class="stat-widget-icon"><i class="fa-solid fa-hospital-user"></i></div>
                </div>

                <div class="stat-widget">
                    <div class="stat-widget-info">
                        <h4>Approved Doctors</h4>
                        <p><?php echo $totalApprovedDoctors; ?></p>
                    </div>
                    <div class="stat-widget-icon"><i class="fa-solid fa-user-md"></i></div>
                </div>

                <div class="stat-widget">
                    <div class="stat-widget-info">
                        <h4>Pending Approvals</h4>
                        <p style="color: var(--warning);"><?php echo $totalPendingDoctors; ?></p>
                    </div>
                    <div class="stat-widget-icon"><i class="fa-solid fa-user-clock"></i></div>
                </div>

                <div class="stat-widget">
                    <div class="stat-widget-info">
                        <h4>Total Bookings</h4>
                        <p><?php echo $totalBookings; ?></p>
                    </div>
                    <div class="stat-widget-icon"><i class="fa-solid fa-calendar-check"></i></div>
                </div>
            </div>

            <!-- Booking analytics chart representation -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 30px;">
                <div class="glass-panel" style="padding: 24px;">
                    <h3 style="font-size: 1.15rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                        <i class="fa-solid fa-chart-column" style="color: var(--accent);"></i> Booking Statistics
                    </h3>
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <div>
                            <div style="display: flex; justify-content: space-between; font-size: 0.9rem; margin-bottom: 5px;">
                                <span>Completed Consultations (<?php echo $completedBookings; ?>)</span>
                                <strong><?php echo $totalBookings ? round(($completedBookings/$totalBookings)*100) : 0; ?>%</strong>
                            </div>
                            <div style="width: 100%; height: 8px; background: rgba(255,255,255,0.05); border-radius: 4px; overflow: hidden;">
                                <div style="height: 100%; background: var(--success); width: <?php echo $totalBookings ? ($completedBookings/$totalBookings)*100 : 0; ?>%;"></div>
                            </div>
                        </div>

                        <div>
                            <div style="display: flex; justify-content: space-between; font-size: 0.9rem; margin-bottom: 5px;">
                                <span>Pending Schedules (<?php echo $pendingBookings; ?>)</span>
                                <strong><?php echo $totalBookings ? round(($pendingBookings/$totalBookings)*100) : 0; ?>%</strong>
                            </div>
                            <div style="width: 100%; height: 8px; background: rgba(255,255,255,0.05); border-radius: 4px; overflow: hidden;">
                                <div style="height: 100%; background: var(--warning); width: <?php echo $totalBookings ? ($pendingBookings/$totalBookings)*100 : 0; ?>%;"></div>
                            </div>
                        </div>

                        <div>
                            <div style="display: flex; justify-content: space-between; font-size: 0.9rem; margin-bottom: 5px;">
                                <span>Cancelled Appointments (<?php echo $cancelledBookings; ?>)</span>
                                <strong><?php echo $totalBookings ? round(($cancelledBookings/$totalBookings)*100) : 0; ?>%</strong>
                            </div>
                            <div style="width: 100%; height: 8px; background: rgba(255,255,255,0.05); border-radius: 4px; overflow: hidden;">
                                <div style="height: 100%; background: var(--danger); width: <?php echo $totalBookings ? ($cancelledBookings/$totalBookings)*100 : 0; ?>%;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="glass-panel" style="padding: 24px;">
                    <h3 style="font-size: 1.15rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                        <i class="fa-solid fa-circle-nodes" style="color: var(--accent);"></i> Quick System Status
                    </h3>
                    <ul style="list-style: none; display: flex; flex-direction: column; gap: 15px; font-size: 0.95rem;">
                        <li style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-secondary);">Database Connection:</span>
                            <strong style="color: var(--success);"><i class="fa-solid fa-circle-check"></i> ONLINE (PDO)</strong>
                        </li>
                        <li style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-secondary);">Google OAuth Redirects:</span>
                            <strong style="color: var(--accent);"><i class="fa-solid fa-code"></i> INTEGRATION MOCKED</strong>
                        </li>
                        <li style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-secondary);">E-Prescriptions:</span>
                            <strong style="color: var(--success);"><i class="fa-solid fa-check"></i> ENABLED (Print direct)</strong>
                        </li>
                        <li style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-secondary);">WampServer Configs:</span>
                            <strong style="color: var(--text-primary);">MySQL 5.7+ / UTF-8 mb4</strong>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- ================= TAB 2: DOCTOR APPROVALS ================= -->
        <div class="admin-tab-panel" id="panel-approvals" style="display: none;">
            <div class="glass-panel" style="padding: 24px;">
                <h3 style="font-size: 1.15rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                    <i class="fa-solid fa-user-clock" style="color: var(--warning);"></i> Pending Doctor Registrations
                </h3>
                
                <?php if (empty($pendingDoctors)): ?>
                    <p style="color: var(--text-secondary); text-align: center; padding: 40px 0;">No clinicians currently pending verification.</p>
                <?php else: ?>
                    <div class="table-panel" style="padding: 0; border: none; background: transparent;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Doctor Name</th>
                                    <th>Credentials</th>
                                    <th>License Number</th>
                                    <th>Cons. Fee</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pendingDoctors as $doc): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($doc['full_name']); ?></strong><br>
                                            <span style="font-size: 0.8rem; color: var(--text-secondary);"><?php echo htmlspecialchars($doc['email']); ?></span>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($doc['spec_name']); ?></strong><br>
                                            <span style="font-size: 0.8rem; color: var(--text-secondary);"><?php echo htmlspecialchars($doc['qualifications']); ?> • <?php echo $doc['experience']; ?> Yr Exp.</span>
                                        </td>
                                        <td><code><?php echo htmlspecialchars($doc['license_number']); ?></code></td>
                                        <td><strong>$<?php echo number_format($doc['consultation_fee'], 2); ?></strong></td>
                                        <td>
                                            <form method="POST" action="index.php" style="margin: 0;">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                <input type="hidden" name="doc_user_id" value="<?php echo $doc['user_id']; ?>">
                                                <button type="submit" name="approve_doctor" class="btn btn-primary" style="padding: 6px 12px; font-size: 0.8rem; border-radius: 6px;">
                                                    Approve Profile
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ================= TAB 3: USER DIRECTORY ================= -->
        <div class="admin-tab-panel" id="panel-users" style="display: none;">
            <div class="glass-panel" style="padding: 24px;">
                <h3 style="font-size: 1.15rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                    <i class="fa-solid fa-users" style="color: var(--accent);"></i> Registered System Users Directory
                </h3>
                
                <div class="table-panel" style="padding: 0; border: none; background: transparent;">
                    <table>
                        <thead>
                            <tr>
                                <th>Name / Email</th>
                                <th>System Role</th>
                                <th>Account Status</th>
                                <th>Registration Date</th>
                                <th>Access Controls</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($systemUsers as $user): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($user['name'] ?: 'Admin User'); ?></strong><br>
                                        <span style="font-size: 0.8rem; color: var(--text-secondary);"><?php echo htmlspecialchars($user['email']); ?></span>
                                    </td>
                                    <td>
                                        <span class="status-pill" style="background: rgba(255,255,255,0.05); color: var(--text-primary);">
                                            <?php echo strtoupper($user['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-pill <?php echo ($user['status'] === 'approved') ? 'confirmed' : (($user['status'] === 'pending') ? 'pending' : 'cancelled'); ?>">
                                            <?php echo $user['status']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                            <form method="POST" action="index.php" style="margin: 0;">
                                                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                                <input type="hidden" name="target_user_id" value="<?php echo $user['id']; ?>">
                                                
                                                <?php if ($user['status'] === 'suspended'): ?>
                                                    <input type="hidden" name="status_value" value="approved">
                                                    <button type="submit" name="toggle_suspension" class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.75rem; border-radius: 6px; border-color: var(--success); color: var(--success);">
                                                        Activate
                                                    </button>
                                                <?php else: ?>
                                                    <input type="hidden" name="status_value" value="suspended">
                                                    <button type="submit" name="toggle_suspension" class="btn btn-secondary" style="padding: 6px 12px; font-size: 0.75rem; border-radius: 6px; border-color: var(--danger); color: var(--danger);" onclick="return confirm('Are you sure you want to suspend this user account?')">
                                                        Suspend
                                                    </button>
                                                <?php endif; ?>
                                            </form>
                                        <?php else: ?>
                                            <span style="font-size: 0.8rem; color: var(--text-secondary);">Self (Active)</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ================= TAB 4: SPECIALIZATIONS ================= -->
        <div class="admin-tab-panel" id="panel-specs" style="display: none;">
            <div style="display: grid; grid-template-columns: 1fr 1.2fr; gap: 30px;">
                <!-- Add Form -->
                <div class="glass-panel" style="padding: 24px;">
                    <h3 style="font-size: 1.15rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                        <i class="fa-solid fa-plus-circle" style="color: var(--accent);"></i> New Specialization
                    </h3>
                    <form method="POST" action="index.php">
                        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                        
                        <div class="form-group">
                            <label for="spec_name">Specialization Name *</label>
                            <input type="text" name="spec_name" id="spec_name" class="form-control" placeholder="e.g. Cardiologist" required>
                        </div>
                        <div class="form-group">
                            <label for="spec_icon">FontAwesome Icon code *</label>
                            <input type="text" name="spec_icon" id="spec_icon" class="form-control" placeholder="e.g. heart" required>
                            <small style="color: var(--text-secondary); display: block; margin-top: 5px;">Must match standard FontAwesome class codes (e.g. 'heart', 'tooth', 'brain').</small>
                        </div>
                        <div class="form-group">
                            <label for="spec_desc">Specialty Description</label>
                            <textarea name="spec_desc" id="spec_desc" class="form-control" rows="3" placeholder="Briefly describe what clinical illnesses are addressed by this category..."></textarea>
                        </div>
                        
                        <button type="submit" name="add_specialization" class="btn btn-primary" style="width: 100%;">
                            <i class="fa-solid fa-plus"></i> Save Specialization
                        </button>
                    </form>
                </div>

                <!-- Specs List -->
                <div class="glass-panel" style="padding: 24px;">
                    <h3 style="font-size: 1.15rem; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                        <i class="fa-solid fa-stethoscope" style="color: var(--accent);"></i> Configured Specializations
                    </h3>
                    <div style="max-height: 480px; overflow-y: auto; display: flex; flex-direction: column; gap: 12px; padding-right: 5px;">
                        <?php foreach ($specList as $spec): ?>
                            <div style="background: rgba(0,0,0,0.15); border: 1px solid var(--border-color); border-radius: 12px; padding: 15px; display: flex; align-items: center; gap: 15px;">
                                <div style="width: 40px; height: 40px; border-radius: 50%; background: rgba(6, 182, 212, 0.1); display: flex; align-items: center; justify-content: center; color: var(--accent); font-size: 1.15rem;">
                                    <i class="fa-solid fa-<?php echo htmlspecialchars($spec['icon']); ?>"></i>
                                </div>
                                <div style="flex: 1;">
                                    <strong style="font-size: 1rem;"><?php echo htmlspecialchars($spec['name']); ?></strong>
                                    <p style="color: var(--text-secondary); font-size: 0.8rem; line-height: 1.4; margin-top: 3px;"><?php echo htmlspecialchars($spec['description'] ?: 'No description provided.'); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
    // Tab switching algorithm
    function switchAdminTab(tabName, linkElement) {
        // Hide all panels
        document.querySelectorAll('.admin-tab-panel').forEach(panel => {
            panel.style.display = 'none';
        });
        
        // Show active panel
        document.getElementById(`panel-${tabName}`).style.display = 'block';
        
        // Remove active class from buttons
        document.querySelectorAll('.admin-tab-trigger').forEach(trigger => {
            trigger.classList.remove('active');
        });
        
        // Add active class to clicked button
        linkElement.classList.add('active');
        
        // Update URL hash without reload for browser consistency
        history.replaceState(null, null, `?tab=${tabName}`);
        
        showToast(`Opened ${linkElement.textContent.trim()} Section`, 'info');
    }

    // Auto load tab from query string parameter
    window.addEventListener('load', () => {
        const params = new URLSearchParams(window.location.search);
        const activeTab = params.get('tab');
        
        if (activeTab) {
            const matches = document.querySelectorAll('.admin-tab-trigger');
            matches.forEach(m => {
                const clickAttr = m.getAttribute('onclick');
                if (clickAttr && clickAttr.includes(activeTab)) {
                    m.click();
                }
            });
        }
    });
</script>

<?php require_once '../includes/footer.php'; ?>
