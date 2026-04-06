<?php
// GET PROFILE ENDPOINT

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

$userId = $payload['userId'];
$conn = getDBConnection();

// Get user profile
$stmt = $conn->prepare('SELECT id, firstName, lastName, email, phone, country, profilePicture, isVerified, created_at as createdAt FROM user WHERE id = ?');
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendResponse(['error' => 'User not found'], 404);
}

$user = $result->fetch_assoc();

sendResponse(['user' => $user], 200);