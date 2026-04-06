<?php
// RESET PASSWORD ENDPOINT

$data = getRequestData();

if (empty($data['token']) || empty($data['userId']) || empty($data['newPassword'])) {
    sendResponse(['error' => 'Token, userId, and new password are required'], 400);
}

$token = $data['token'];
$userId = $data['userId'];
$newPassword = $data['newPassword'];

$conn = getDBConnection();

// Get user and verify token
$stmt = $conn->prepare('SELECT email, resetToken, resetTokenExpiry FROM user WHERE id = ?');
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendResponse(['error' => 'User not found'], 404);
}

$user = $result->fetch_assoc();
$userEmail = $user['email'];

// Check if token is valid and not expired
if ($user['resetToken'] !== $token || strtotime($user['resetTokenExpiry']) < time()) {
    sendResponse(['error' => 'Reset token is invalid or expired'], 400);
}

// Hash new password
$hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

// Update password and clear reset token
$stmt = $conn->prepare('UPDATE user SET password = ?, resetToken = NULL, resetTokenExpiry = NULL WHERE id = ?');
$stmt->bind_param('si', $hashedPassword, $userId);
$stmt->execute();

// Send password reset confirmation email
$emailSent = false;
try {
    if (sendPasswordResetConfirmationEmail($userEmail)) {
        $emailSent = true;
    }
} catch (Exception $e) {
    error_log('Confirmation email sending failed: ' . $e->getMessage());
}

sendResponse([
    'message' => $emailSent 
        ? 'Password reset successful! A confirmation email has been sent to your email address.' 
        : 'Password reset successful! You can now log in with your new password.',
    'emailSent' => $emailSent
], 200);