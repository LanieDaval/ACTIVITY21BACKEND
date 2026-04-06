<?php
// LOGOUT ENDPOINT

// Get Authorization header
$authHeader = '';
if (function_exists('getallheaders')) {
    $headers = getallheaders();
    $authHeader = isset($headers['Authorization']) ? $headers['Authorization'] : '';
} else {
    $authHeader = isset($_SERVER['HTTP_AUTHORIZATION']) ? $_SERVER['HTTP_AUTHORIZATION'] : '';
}

$token = null;
if (preg_match('/Bearer\s+(.+)/', $authHeader, $matches)) {
    $token = $matches[1];
}

if (empty($token)) {
    sendResponse(['error' => 'Access token required'], 401);
}

// Verify token
$payload = verifyJWT($token);
if ($payload === null) {
    sendResponse(['error' => 'Invalid or expired token'], 403);
}

// JWT is stateless, logout is handled on client side
sendResponse(['message' => 'Logged out successfully'], 200);