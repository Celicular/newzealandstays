<?php


// ========================
// CORS CONFIGURATION
// ========================

// Define allowed CORS origins
// Add your domain(s) here, or use '*' to allow all origins
$ALLOWED_CORS_ORIGINS = [
    'http://localhost',
    'http://localhost:3000',
    'http://localhost:5173',
    'http://127.0.0.1',
    'https://bhrnew-891z.onrender.com'
];

function getAllowedCorsOrigins() {
    global $ALLOWED_CORS_ORIGINS;
    return $ALLOWED_CORS_ORIGINS;
}

// ========================
// AUTO-APPLY CORS HEADERS
// ========================

// Set JSON content type
header('Content-Type: application/json');

// Apply CORS headers automatically
$allowedOrigins = getAllowedCorsOrigins();
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if (in_array($origin, $allowedOrigins) || in_array('*', $allowedOrigins)) {
    header("Access-Control-Allow-Origin: " . ($origin ?: '*'));
    header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
    header("Access-Control-Allow-Headers: Content-Type, Authorization");
    header("Access-Control-Allow-Credentials: true");
    header("Access-Control-Max-Age: 3600");
}

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}
// ========================
// DATABASE CONFIGURATION
// ========================


define('DB_HOST', 'localhost');
define('DB_USER', 'qpcsnexh_wp522');
define('DB_PASS', '4u.2@KWS4Up.(2q.');
define('DB_NAME', 'qpcsnexh_bhr');
define('UPLOADS_DIR', __DIR__ . '/../uploads/properties/');
define('UPLOADS_URL', 'uploads/properties/');
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'webp', 'avif', 'svg', 'gif', 'bmp', 'tiff', 'tif', 'ico', 'heic', 'heif', 'jfif']);

// Enable error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Initialize global connection variable (will be set by lazy loading)
global $conn, $dbConn;
$conn = null;
$dbConn = null;

// ========================
// CONNECTION POOLING CLASS
// ========================

// Connection monitoring - enabled always for now to test
define('ENABLE_CONNECTION_LOGGING', true);

class DatabaseConnection {
    private static $instances = [];
    private $conn;
    private $connected = false;
    private $connectionStartTime;
    private static $connectionCount = 0;
    
    private function __construct() {
        $this->connectionStartTime = microtime(true);
        self::$connectionCount++;
        $this->createConnection();
        $this->logConnection('open');
    }
    
    private function createConnection() {
        // Create non-persistent connection
        // Avoid 'p:' prefix which can cause excessive connection creation
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($this->conn->connect_error) {
            throw new Exception('Database connection failed: ' . $this->conn->connect_error);
        }
        
        // Configure connection
        $this->conn->set_charset("utf8mb4");
        $this->conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
        
        $this->connected = true;
    }
    
    public static function getInstance() {
        // Check if instance exists AND is still connected
        $key = 'default';
        
        if (isset(self::$instances[$key])) {
            $instance = self::$instances[$key];
            // Verify the connection is still alive
            if ($instance->isConnected()) {
                return $instance;
            } else {
                // Connection died, remove it
                unset(self::$instances[$key]);
            }
        }
        
        // Create new instance only if one doesn't exist
        self::$instances[$key] = new self();
        return self::$instances[$key];
    }
    
    private function isConnected() {
        if (!$this->connected || !$this->conn) {
            return false;
        }
        // Check if connection is still alive
        return @$this->conn->ping();
    }
    
    public function getConnection() {
        if (!$this->isConnected()) {
            $this->createConnection();
        }
        return $this->conn;
    }
    
    public function close() {
        if ($this->connected && $this->conn) {
            $this->logConnection('close');
            try {
                if ($this->conn instanceof mysqli) {
                    @$this->conn->close();
                }
            } catch (Exception $e) {
                // Connection already closed, ignore
            } catch (Error $e) {
                // PHP 7+ Error handling - connection already closed
            }
            $this->connected = false;
            $this->conn = null;
        }
    }
    
    private function logConnection($action) {
        if (!ENABLE_CONNECTION_LOGGING) {
            return;
        }

        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        // Use only HOUR as key (don't include :00:00) to keep it cleaner
        $hour = date('Y-m-d H:00:00');
        $hourKey = date('Y-m-d-H'); // Simpler key format
        $statsFile = $logDir . '/hourly_stats.json';
        
        // Update hourly stats with file locking to prevent concurrent writes
        $stats = [];
        if (file_exists($statsFile)) {
            $content = file_get_contents($statsFile);
            if ($content) {
                $stats = json_decode($content, true) ?: [];
            }
        }
        
        // Increment current hour
        $stats[$hour] = ($stats[$hour] ?? 0) + 1;
        
        // Write with proper locking
        $fp = fopen($statsFile, 'w');
        if ($fp) {
            flock($fp, LOCK_EX);
            fwrite($fp, json_encode($stats, JSON_PRETTY_PRINT));
            flock($fp, LOCK_UN);
            fclose($fp);
        }

        // Log individual connection
        $logFile = $logDir . '/connections.log';
        $entry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'action' => $action,
            'endpoint' => $_SERVER['REQUEST_URI'] ?? 'unknown',
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'unknown',
            'user_id' => $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 'guest',
            'hour_total' => $stats[$hour] ?? 0
        ];
        
        $fp = fopen($logFile, 'a');
        if ($fp) {
            flock($fp, LOCK_EX);
            fwrite($fp, json_encode($entry) . "\n");
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }
    
    public function __destruct() {
        $this->close();
    }
}

// Initialize connection singleton - reused across all queries
// BUT DON'T CONNECT YET - Make it lazy to allow JSON-first strategy
try {
    // Use global to ensure connection persists across includes
    global $dbConn;
    $dbConn = null; // Start as null
    $conn = null; // Start as null
    
    // Connection will be established ONLY when getConnection() is called
    // This allows JSON-first APIs to work even if database is down
} catch (Exception $e) {
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database initialization failed',
        'error' => $e->getMessage()
    ]);
    exit;
}

/**
 * Get database connection - Lazy loading
 * Only connects to database when actually needed
 * Returns null if connection fails, allowing fallback to JSON
 * 
 * @return mysqli|null Connection object or null if failed
 */
function getDBConnection() {
    global $dbConn, $conn;
    
    // If already connected, verify and return it
    if (isset($conn) && $conn instanceof mysqli && @$conn->ping()) {
        return $conn;
    }
    
    // Try to establish new connection
    try {
        $dbConn = DatabaseConnection::getInstance();
        $newConn = $dbConn->getConnection();
        
        // Verify the connection object
        if ($newConn instanceof mysqli) {
            $conn = $newConn;
            return $conn;
        }
        
        return null;
    } catch (Exception $e) {
        // Database connection failed, return null
        // This allows APIs to fall back to JSON cache
        error_log('Database connection error in getDBConnection(): ' . $e->getMessage());
        return null;
    } catch (Error $e) {
        // Catch PHP errors as well (TypeError, etc.)
        error_log('Database connection error in getDBConnection(): ' . $e->getMessage());
        return null;
    }
}

// Session configuration
session_start();
if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])) {
    if (isset($_COOKIE['auth_token'])) {
        // Validate auth token - optional implementation
    }
}

// ========================
// IMPROVED CONNECTION CLEANUP
// ========================

// DON'T close the connection at script end - keep it alive for connection pooling
// Connections will naturally close after inactivity timeout or server restart
// This allows true connection reuse across multiple requests
// Only close explicitly if script encounters a fatal error
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        global $dbConn;
        if ($dbConn) {
            $dbConn->close();
        }
    }
});

// ========================
// HELPER FUNCTIONS
// ========================

function sendJSON($data) {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validatePassword($password) {
    // At least 8 characters, 1 uppercase, 1 lowercase, 1 number
    if (strlen($password) < 8) {
        return false;
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return false;
    }
    if (!preg_match('/[a-z]/', $password)) {
        return false;
    }
    if (!preg_match('/[0-9]/', $password)) {
        return false;
    }
    return true;
}

function sanitizeInput($input) {
    return htmlspecialchars(stripslashes(trim($input)), ENT_QUOTES, 'UTF-8');
}

function generateOTP() {
    return str_pad(mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
}

function isOTPExpired($createdAt) {
    if (!$createdAt) {
        return true; // missing timestamp → expired
    }

    // Force DB time to be treated as UTC
    $createdUTC = strtotime($createdAt . ' UTC');
    if ($createdUTC === false) {
        return true; // invalid timestamp → expired
    }

    // Current UTC time
    $nowUTC = time();

    // Expire after 10 minutes (600 seconds)
    return ($nowUTC - $createdUTC) > 600;
}


function validateImageUpload($file) {
    global $conn;
    
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'message' => 'Invalid file upload'];
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload error: ' . $file['error']];
    }
    
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        return ['success' => false, 'message' => 'File too large. Max: 5MB'];
    }
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_IMAGE_TYPES)) {
        $allowed = implode(', ', ALLOWED_IMAGE_TYPES);
        return ['success' => false, 'message' => "Invalid file type. Allowed: $allowed"];
    }
    
    // Verify it's actually an image
    if (getimagesize($file['tmp_name']) === false) {
        return ['success' => false, 'message' => 'File is not a valid image'];
    }
    
    return ['success' => true];
}

function saveImage($file, $propertyId) {
    if (!is_dir(UPLOADS_DIR)) {
        mkdir(UPLOADS_DIR, 0755, true);
    }
    
    // Generate unique filename
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = 'property_' . $propertyId . '_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
    $filepath = UPLOADS_DIR . $filename;
    
    // Try move_uploaded_file first (for regular file uploads)
    if (move_uploaded_file($file['tmp_name'], $filepath)) {
        return ['success' => true, 'filename' => $filename, 'filepath' => UPLOADS_URL . $filename];
    }
    
    // Fallback to copy for temporary files (remote images)
    if (file_exists($file['tmp_name']) && copy($file['tmp_name'], $filepath)) {
        return ['success' => true, 'filename' => $filename, 'filepath' => UPLOADS_URL . $filename];
    }
    
    return ['success' => false, 'message' => 'Failed to save image'];
}

function requireAuth($type = 'host') {
    if ($type === 'host' && !isset($_SESSION['host_id'])) {
        sendJSON(['success' => false, 'message' => 'Unauthorized: Host authentication required']);
    }
    if ($type === 'admin' && !isset($_SESSION['admin_id'])) {
        sendJSON(['success' => false, 'message' => 'Unauthorized: Admin authentication required']);
    }
}

function getHostId() {
    return $_SESSION['host_id'] ?? null;
}

function getAdminId() {
    return $_SESSION['admin_id'] ?? null;
}

function escapeJSON($data) {
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function sendVerificationEmailOTP($email, $otp) {
    /**
     * PLACEHOLDER: Email OTP Verification
     * 
     * This function should send an OTP verification email to the user.
     * Currently logs to console for development purposes.
     * 
     * For production, implement with one of:
     * - SendGrid API (npm install sendgrid/mail)
     * - PHPMailer (composer require phpmailer/phpmailer)
     * - mail() function with SMTP configuration
     * - AWS SES
     * 
     * Example production implementation:
     * $mail = new PHPMailer(true);
     * $mail->addAddress($email);
     * $mail->Subject = 'Verify Your Email - RelyOnUs';
     * $mail->Body = "Your verification code is: $otp\nValid for 10 minutes.";
     * $mail->send();
     */
    
    // Development: Log to error log
    error_log("ðŸ“§ OTP VERIFICATION EMAIL - TO: $email, OTP: $otp, TIME: " . date('Y-m-d H:i:s'));
    
    // You can also return true/false to indicate success
    return true;
}
function getCurrentSeason(int $timestamp = null): string {
    $timestamp = $timestamp ?? time();
    $month = (int) date('n', $timestamp);

    return match (true) {
        $month >= 3 && $month <= 5  => 'spring',
        $month >= 6 && $month <= 8  => 'summer',
        $month >= 9 && $month <= 11 => 'fall',
        default                     => 'winter',
    };
}


?>

