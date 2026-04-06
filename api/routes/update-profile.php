<?php
// UPDATE PROFILE ENDPOINT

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

if (empty($data['firstName']) || empty($data['lastName'])) {
    sendResponse(['error' => 'First name and last name are required'], 400);
}

$firstName = $data['firstName'];
$lastName = $data['lastName'];
$phone = $data['phone'] ?? null;
$country = $data['country'] ?? null;
$profilePicture = $data['profilePicture'] ?? null;

$conn = getDBConnection();

// Update user profile
$stmt = $conn->prepare('UPDATE user SET firstName = ?, lastName = ?, phone = ?, country = ?, profilePicture = ? WHERE id = ?');
$stmt->bind_param('sssssi', $firstName, $lastName, $phone, $country, $profilePicture, $userId);

if (!$stmt->execute()) {
    sendResponse(['error' => 'Profile update failed'], 500);
}

// Get updated user data
$stmt = $conn->prepare('SELECT id, firstName, lastName, email, phone, country, profilePicture, isVerified, created_at as createdAt FROM user WHERE id = ?');
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

sendResponse([
    'message' => 'Profile updated successfully!',
    'user' => $user
], 200);