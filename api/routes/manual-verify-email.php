<?php
// MANUAL VERIFY EMAIL ENDPOINT (for testing without email)

$data = getRequestData();

if (empty($data['token']) || empty($data['userId'])) {
    sendResponse(['error' => 'Token and userId are required'], 400);
}

$token = $data['token'];
$userId = $data['userId'];

$conn = getDBConnection();

// Get user and check token
$stmt = $conn->prepare('SELECT verificationToken, tokenExpiry FROM user WHERE id = ?');
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendResponse(['error' => 'User not found'], 404);
}

$user = $result->fetch_assoc();

// Check if token is valid (no expiry check for manual verification)
if ($user['verificationToken'] !== $token) {
    sendResponse(['error' => 'Invalid token'], 400);
}

// Update user as verified
$stmt = $conn->prepare('UPDATE user SET isVerified = true, verificationToken = NULL, tokenExpiry = NULL WHERE id = ?');
$stmt->bind_param('i', $userId);
$stmt->execute();

sendResponse(['message' => 'Email verified successfully! You can now log in.'], 200);