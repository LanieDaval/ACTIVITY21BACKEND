<?php
// UPLOAD PROFILE PICTURE ENDPOINT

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
$data = getRequestData();

if (empty($data['profilePicture'])) {
    sendResponse(['error' => 'Profile picture is required'], 400);
}

$profilePicture = $data['profilePicture'];

$conn = getDBConnection();

// Update profile picture
$stmt = $conn->prepare('UPDATE user SET profilePicture = ? WHERE id = ?');
$stmt->bind_param('si', $profilePicture, $userId);

if (!$stmt->execute()) {
    sendResponse(['error' => 'Upload failed'], 500);
}

sendResponse([
    'message' => 'Profile picture updated successfully!',
    'profilePicture' => $profilePicture
], 200);