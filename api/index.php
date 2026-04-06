<?php

require_once __DIR__ . '/config.php';

// Add CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle OPTIONS requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Get the request path
$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Remove both /ACTIVITY21/api and /api prefixes
$path = trim($requestUri, '/');

// Remove ACTIVITY21 prefix if present (Apache)
if (strpos($path, 'ACTIVITY21/api/') === 0) {
    $path = substr($path, 15);  // Remove 'ACTIVITY21/api/' prefix
} 
// Or remove just /api prefix (PHP dev server)
elseif (strpos($path, 'api/') === 0) {
    $path = substr($path, 4);  // Remove 'api/' prefix
}

// Remove query string if present
if (strpos($path, '?') !== false) {
    $path = substr($path, 0, strpos($path, '?'));
}

// Route dispatcher
if ($path === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/routes/register.php';
} 
elseif ($path === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/routes/login.php';
}
elseif ($path === 'verify-email' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    require __DIR__ . '/routes/verify-email.php';
}
elseif ($path === 'manual-verify-email' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/routes/manual-verify-email.php';
}
elseif ($path === 'forgot-password' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/routes/forgot-password.php';
}
elseif ($path === 'reset-password' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/routes/reset-password.php';
}
elseif ($path === 'logout' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/routes/logout.php';
}
elseif ($path === 'profile' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    require __DIR__ . '/routes/profile.php';
}
elseif ($path === 'update-profile' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/routes/update-profile.php';
}
elseif ($path === 'upload-profile-picture' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/routes/upload-profile-picture.php';
}
elseif ($path === 'health' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    sendResponse(['message' => 'API is running']);
}
else {
    http_response_code(404);
    sendResponse(['error' => 'Endpoint not found']);
}