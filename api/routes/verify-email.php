<?php
// VERIFY EMAIL ENDPOINT

$token = $_GET['token'] ?? null;
$userId = $_GET['userId'] ?? null;

if (empty($token) || empty($userId)) {
    sendResponse(['error' => 'Invalid verification link'], 400);
}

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

// Check if token is valid and not expired
if ($user['verificationToken'] !== $token || strtotime($user['tokenExpiry']) < time()) {
    sendResponse(['error' => 'Verification token is invalid or expired'], 400);
}

// Update user as verified
$stmt = $conn->prepare('UPDATE user SET isVerified = true, verificationToken = NULL, tokenExpiry = NULL WHERE id = ?');
$stmt->bind_param('i', $userId);
$stmt->execute();

sendResponse(['message' => 'Email verified successfully! You can now log in.'], 200);