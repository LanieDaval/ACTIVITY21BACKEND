<?php
// FORGOT PASSWORD ENDPOINT

$data = getRequestData();

if (empty($data['email'])) {
    sendResponse(['error' => 'Email is required'], 400);
}

$email = $data['email'];
$conn = getDBConnection();

// Get user
$stmt = $conn->prepare('SELECT id FROM user WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendResponse(['error' => 'User not found'], 404);
}

$user = $result->fetch_assoc();
$userId = $user['id'];

// Generate reset token
$resetToken = bin2hex(random_bytes(32));
$tokenExpiry = date('Y-m-d H:i:s', time() + 60 * 60); // 1 hour

// Update user with reset token
$stmt = $conn->prepare('UPDATE user SET resetToken = ?, resetTokenExpiry = ? WHERE id = ?');
$stmt->bind_param('ssi', $resetToken, $tokenExpiry, $userId);
$stmt->execute();

// Send email
$emailSent = false;
try {
    error_log('[FORGOT-PASSWORD] Attempting to send reset email to: ' . $email);
    if (sendPasswordResetEmail($email, $resetToken, $userId)) {
        $emailSent = true;
        error_log('[FORGOT-PASSWORD] ✓ Reset email sent successfully to: ' . $email);
    } else {
        error_log('[FORGOT-PASSWORD] ✗ Reset email send returned false for: ' . $email);
    }
} catch (Exception $e) {
    error_log('[FORGOT-PASSWORD] ✗ Email exception: ' . $e->getMessage());
    error_log('[FORGOT-PASSWORD] Exception trace: ' . print_r($e->getTrace(), true));
}

sendResponse([
    'message' => $emailSent 
        ? 'Password reset link has been sent to your email' 
        : 'Password reset generated. Email could not be sent. Use the link below to reset your password.',
    'emailSent' => $emailSent,
    'resetLink' => BASE_URL . '/reset-password.html?token=' . $resetToken . '&userId=' . $userId,
    'token' => $resetToken,
    'userId' => $userId
], 200);