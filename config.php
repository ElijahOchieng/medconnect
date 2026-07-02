<?php
/**
 * MedConnect - Smart Appointment & Telemedicine System
 * Configuration and Session Initialization
 */

// Error reporting settings
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Define Base Directory and application root URL
define('BASE_PATH', __DIR__);
$serverPort = $_SERVER['SERVER_PORT'] ?? null;
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $serverPort === 443;
$protocol = $https ? 'https://' : 'http://';
$domainName = $_SERVER['HTTP_HOST'] ?? 'localhost';

$documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$appRoot = realpath(BASE_PATH);
$basePath = '';

if ($documentRoot && $appRoot) {
    $documentRoot = rtrim(str_replace('\\', '/', $documentRoot), '/');
    $appRoot = str_replace('\\', '/', $appRoot);

    if (strpos($appRoot, $documentRoot) === 0) {
        $basePath = substr($appRoot, strlen($documentRoot));
    }
}

// CLI and unusual server setups may not expose DOCUMENT_ROOT; fall back to SCRIPT_NAME.
if ($basePath === '') {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $basePath = preg_replace('#/(admin|doctor|patient)$#', '', $scriptDir);
}

$basePath = '/' . trim($basePath, '/');
$basePath = $basePath === '/' ? '' : $basePath;
$baseUrl = $protocol . $domainName . $basePath;
define('BASE_URL', rtrim($baseUrl, '/'));

// Database Credentials (Default WampServer settings)
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_SOCKET', '');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'medconnect');

// Session configuration for security
if (session_status() === PHP_SESSION_NONE) {
    if (!headers_sent()) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        // Secure cookies if using HTTPS
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            ini_set('session.cookie_secure', 1);
        }
        session_start();
    }
}

// Regenerate session ID periodically to prevent session fixation
if (session_status() === PHP_SESSION_ACTIVE && !isset($_SESSION['last_regeneration'])) {
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
} elseif (session_status() === PHP_SESSION_ACTIVE && time() - $_SESSION['last_regeneration'] > 1800) { // 30 minutes
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}

// Database Connection Helper
function getDBConnection() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4';
            if (!empty(DB_SOCKET)) {
                $dsn .= ';unix_socket=' . DB_SOCKET;
            }

            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 3,
                PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4',
            ];
            
            // Connect to specific database
            $pdo = new PDO($dsn . ';dbname=' . DB_NAME, DB_USER, DB_PASS, $options);
            
        } catch (PDOException $e) {
            error_log('MedConnect DB connection failed: ' . $e->getMessage());
            // Render a beautiful, premium error screen if database connection completely fails
            header('Content-Type: text/html; charset=utf-8');
            ?>
            <!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Database Setup - MedConnect</title>
                <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
                <style>
                    :root {
                        --bg-color: #0b132b;
                        --text-color: #f8fafc;
                        --accent-color: #06b6d4;
                        --card-bg: rgba(255, 255, 255, 0.03);
                        --card-border: rgba(255, 255, 255, 0.08);
                    }
                    body {
                        margin: 0;
                        padding: 0;
                        background: var(--bg-color);
                        color: var(--text-color);
                        font-family: 'Outfit', sans-serif;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        min-height: 100vh;
                        overflow: hidden;
                    }
                    .background {
                        position: absolute;
                        top: 0; left: 0; width: 100%; height: 100%;
                        background: radial-gradient(circle at 30% 20%, #1e1b4b 0%, transparent 40%),
                                    radial-gradient(circle at 70% 80%, #030712 0%, transparent 50%),
                                    linear-gradient(135deg, #0b132b 0%, #030712 100%);
                        z-index: -1;
                    }
                    .container {
                        max-width: 600px;
                        width: 90%;
                        background: var(--card-bg);
                        backdrop-filter: blur(20px);
                        border: 1px solid var(--card-border);
                        border-radius: 24px;
                        padding: 40px;
                        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
                        text-align: center;
                        animation: fadeInUp 0.8s ease-out;
                    }
                    h1 {
                        font-weight: 800;
                        font-size: 2.5rem;
                        margin-bottom: 10px;
                        background: linear-gradient(135deg, #f3f4f6 0%, var(--accent-color) 100%);
                        -webkit-background-clip: text;
                        -webkit-text-fill-color: transparent;
                    }
                    p {
                        color: #94a3b8;
                        line-height: 1.6;
                        margin-bottom: 30px;
                    }
                    .details {
                        background: rgba(0, 0, 0, 0.3);
                        border: 1px solid rgba(255, 255, 255, 0.05);
                        padding: 20px;
                        border-radius: 12px;
                        font-family: monospace;
                        text-align: left;
                        word-break: break-all;
                        color: #f43f5e;
                        font-size: 0.9rem;
                        margin-bottom: 30px;
                    }
                    .btn {
                        display: inline-block;
                        padding: 12px 30px;
                        background: linear-gradient(135deg, #06b6d4 0%, #0284c7 100%);
                        color: #fff;
                        text-decoration: none;
                        border-radius: 50px;
                        font-weight: 600;
                        box-shadow: 0 4px 15px rgba(6, 182, 212, 0.4);
                        transition: transform 0.3s, box-shadow 0.3s;
                    }
                    .btn:hover {
                        transform: translateY(-2px);
                        box-shadow: 0 8px 25px rgba(6, 182, 212, 0.6);
                    }
                    @keyframes fadeInUp {
                        from { opacity: 0; transform: translateY(20px); }
                        to { opacity: 1; transform: translateY(0); }
                    }
                </style>
            </head>
            <body>
                <div class="background"></div>
                <div class="container">
                    <h1>Database Connection Required</h1>
                    <p>
                        Welcome to MedConnect! We couldn't establish a database connection. Please ensure WampServer's MySQL service is running, and that the database <code>medconnect</code> exists, or check your configuration credentials.
                    </p>
                    <div class="details">
                        Error Code: <?php echo htmlspecialchars($e->getCode()); ?><br>
                        Message: <?php echo htmlspecialchars($e->getMessage()); ?>
                    </div>
                    <p>
                        <strong>Note for installation:</strong> Ensure MySQL is running on port 3306 with user 'root' and no password, or edit <code>config.php</code> to match your custom settings.
                    </p>
                    <a href="index.php" class="btn">Retry Connection</a>
                </div>
            </body>
            </html>
            <?php
            exit;
        }
    }
    return $pdo;
}

// Generate CSRF Token for Forms
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Validate CSRF Token
function validateCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        return false;
    }
    return true;
}
