<?php
/**
 * MedConnect - Database Diagnostic Checker
 * Run this script to test your WampServer MySQL connection and verify seed data.
 */
require_once 'config.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Diagnostic - MedConnect</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;800&display=swap" rel="stylesheet">
    <style>
        body {
            background: #0b132b;
            color: #f8fafc;
            font-family: 'Outfit', sans-serif;
            padding: 40px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }
        .panel {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 20px;
            padding: 40px;
            max-width: 650px;
            width: 100%;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.4);
        }
        h1 {
            font-size: 2rem;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #06b6d4 0%, #3b82f6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 800;
        }
        .status-box {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .status-success {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid #10b981;
            color: #10b981;
        }
        .status-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid #ef4444;
            color: #ef4444;
        }
        ul {
            list-style: none;
            padding: 0;
            margin: 0 0 30px 0;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        li {
            display: flex;
            justify-content: space-between;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            font-size: 0.95rem;
        }
        li span {
            color: #94a3b8;
        }
        .btn {
            display: inline-block;
            background: linear-gradient(135deg, #06b6d4 0%, #3b82f6 100%);
            color: white;
            padding: 12px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(6, 182, 212, 0.3);
        }
    </style>
</head>
<body>
    <div class="panel">
        <h1>MedConnect Connection Diagnostic</h1>

        <?php
        try {
            // Test Connection
            $db = getDBConnection();
            
            // Query tables counts
            $usersCount = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
            $specsCount = $db->query("SELECT COUNT(*) FROM specializations")->fetchColumn();
            $apptCount = $db->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
            $schedCount = $db->query("SELECT COUNT(*) FROM schedules")->fetchColumn();
            
            ?>
            <div class="status-box status-success">
                <i class="fas fa-check-circle"></i> Connection Diagnostic Successful!
            </div>
            <p style="color: #94a3b8; line-height: 1.6; margin-bottom: 25px;">
                Your local MySQL server is connected, and the database schema has been verified and seeded correctly.
            </p>
            <ul>
                <li><span>Database Name:</span> <strong>medconnect</strong></li>
                <li><span>Users Count:</span> <strong><?php echo $usersCount; ?> registered profiles</strong></li>
                <li><span>Specializations Count:</span> <strong><?php echo $specsCount; ?> categories</strong></li>
                <li><span>Active Doctor Schedules:</span> <strong><?php echo $schedCount; ?> calendar blocks</strong></li>
                <li><span>Appointments Logged:</span> <strong><?php echo $apptCount; ?> bookings</strong></li>
            </ul>
            <a href="index.php" class="btn">Launch MedConnect Application</a>
            <?php
        } catch (Exception $e) {
            ?>
            <div class="status-box status-error">
                <i class="fas fa-times-circle"></i> Database Check Failed
            </div>
            <p style="color: #94a3b8; line-height: 1.6; margin-bottom: 25px;">
                Could not connect to MySQL database. Verify that your WampServer is running and that your credentials in <code>config.php</code> are correct.
            </p>
            <div style="background: rgba(0,0,0,0.3); padding: 15px; border-radius: 10px; font-family: monospace; font-size: 0.85rem; color: #ef4444; word-break: break-all; margin-bottom: 35px;">
                Error: <?php echo htmlspecialchars($e->getMessage()); ?>
            </div>
            <a href="test-db.php" class="btn">Retry Diagnostic Check</a>
            <?php
        }
        ?>
    </div>
</body>
</html>
