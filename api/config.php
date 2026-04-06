<?php

// Buffer all output so any PHP warnings/notices don't corrupt JSON responses
ob_start();

// Load local environment overrides when present.
$envFile = __DIR__ . '/.env.php';
if (file_exists($envFile)) {
    require_once $envFile;
}

// Database Configuration
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASSWORD')) define('DB_PASSWORD', 'root');
if (!defined('DB_NAME')) define('DB_NAME', 'software');

// Email Configuration - BREVO API (Real emails sent to actual inbox)
// Real credentials must be set in .env.php (not committed to version control)
if (!defined('EMAIL_FROM')) define('EMAIL_FROM', 'noreply@LHANZ.com');
if (!defined('BREVO_API_KEY')) define('BREVO_API_KEY', 'YOUR_BREVO_API_KEY_HERE');
if (!defined('MAIL_DEBUG_MODE')) define('MAIL_DEBUG_MODE', true);
if (!defined('EMAIL_USER')) define('EMAIL_USER', EMAIL_FROM);
if (!defined('EMAIL_PASS')) define('EMAIL_PASS', '');
if (!defined('SMTP_HOST')) define('SMTP_HOST', 'smtp.gmail.com');
if (!defined('SMTP_PORT')) define('SMTP_PORT', 465);

// JWT Configuration
// JWT_SECRET must be set in .env.php — never commit a real secret here
if (!defined('JWT_SECRET')) define('JWT_SECRET', 'CHANGE_THIS_IN_ENV_PHP');
if (!defined('JWT_EXPIRE')) define('JWT_EXPIRE', 7 * 24 * 60 * 60); // 7 days in seconds

// Server Configuration
if (!defined('BASE_URL')) define('BASE_URL', 'http://localhost/ACTIVITY21');
if (!defined('API_BASE_URL')) define('API_BASE_URL', 'http://localhost/ACTIVITY21/api');

// Include email functions (PHP native mail() version - working!)
require_once __DIR__ . '/email-worker.php';

// Database connection
function getDBConnection() {
    static $conn = null;
    
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);
        
        if ($conn->connect_error) {
            http_response_code(500);
            die(json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]));
        }
        
        $conn->set_charset('utf8mb4');
    }
    
    return $conn;
}

// Send JSON response with CORS headers
function sendResponse($data, $statusCode = 200) {
    // Discard any buffered output (PHP warnings, notices etc.) that would break JSON
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    
    http_response_code($statusCode);
    
    $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        http_response_code(500);
        die(json_encode(['error' => 'JSON encoding error: ' . json_last_error_msg()], JSON_UNESCAPED_SLASHES));
    }
    
    echo $json;
    exit;
}

// Get JSON input from request body
function getRequestData() {
    $input = file_get_contents('php://input');
    
    if (empty($input)) {
        return [];
    }
    
    $data = json_decode($input, true);
    
    if ($data === null) {
        sendResponse(['error' => 'Invalid JSON: ' . json_last_error_msg()], 400);
    }
    
    return $data ?? [];
}

// Get Bearer token from Authorization header
function getBearerToken() {
    // Try getallheaders() first
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        $authHeader = isset($headers['Authorization']) ? $headers['Authorization'] : '';
    } else {
        // Fallback for servers where getallheaders() is not available
        $authHeader = isset($_SERVER['HTTP_AUTHORIZATION']) ? $_SERVER['HTTP_AUTHORIZATION'] : '';
    }
    
    if (preg_match('/Bearer\s+(.+)/', $authHeader, $matches)) {
        return $matches[1];
    }
    
    return null;
}

// Simple JWT token generation (no external library needed)
function generateJWT($userId) {
    $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
    $payload = json_encode([
        'userId' => $userId,
        'iat' => time(),
        'exp' => time() + JWT_EXPIRE
    ]);
    
    $headerEncoded = base64_encode($header);
    $payloadEncoded = base64_encode($payload);
    
    // Create signature
    $signature = hash_hmac(
        'sha256',
        $headerEncoded . '.' . $payloadEncoded,
        JWT_SECRET,
        true
    );
    $signatureEncoded = base64_encode($signature);
    
    return $headerEncoded . '.' . $payloadEncoded . '.' . $signatureEncoded;
}

// Verify JWT token
function verifyJWT($token) {
    $parts = explode('.', $token);
    
    if (count($parts) !== 3) {
        return null;
    }
    
    $headerEncoded = $parts[0];
    $payloadEncoded = $parts[1];
    $signatureEncoded = $parts[2];
    
    // Verify signature
    $expectedSignature = hash_hmac(
        'sha256',
        $headerEncoded . '.' . $payloadEncoded,
        JWT_SECRET,
        true
    );
    $expectedSignatureEncoded = base64_encode($expectedSignature);
    
    if ($signatureEncoded !== $expectedSignatureEncoded) {
        return null;
    }
    
    // Decode payload
    $payload = json_decode(base64_decode($payloadEncoded), true);
    
    // Check expiration
    if ($payload['exp'] < time()) {
        return null;
    }
    
    return $payload;
}

// IMPORTANT: Email functions are now defined in email-worker.php (Mailtrap API integration)
// The functions sendVerificationEmail(), sendPasswordResetEmail(), and sendPasswordResetConfirmationEmail()
// are automatically available via the require_once above
