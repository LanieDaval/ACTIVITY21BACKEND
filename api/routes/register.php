<?php
// REGISTER ENDPOINT

$data = getRequestData();

// Validate input
if (empty($data['firstName']) || empty($data['lastName']) || empty($data['email']) || empty($data['password'])) {
    sendResponse(['error' => 'All fields are required'], 400);
}

$firstName = $data['firstName'];
$lastName = $data['lastName'];
$email = $data['email'];
$password = $data['password'];

$conn = getDBConnection();

// Check if email already exists
$stmt = $conn->prepare('SELECT id FROM user WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    sendResponse(['error' => 'Email already registered'], 400);
}

// Hash password
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

// Generate verification token
$verificationToken = bin2hex(random_bytes(32));
$tokenExpiry = date('Y-m-d H:i:s', time() + 24 * 60 * 60);

// Insert user
$username = $email; // Use email as username
$stmt = $conn->prepare('INSERT INTO user (username, firstName, lastName, email, password, verificationToken, tokenExpiry, isVerified) VALUES (?, ?, ?, ?, ?, ?, ?, false)');
$stmt->bind_param('sssssss', $username, $firstName, $lastName, $email, $hashedPassword, $verificationToken, $tokenExpiry);

if (!$stmt->execute()) {
    sendResponse(['error' => 'Registration failed: ' . $stmt->error], 500);
}

$userId = $stmt->insert_id;

// Send verification email
$emailSent = false;
try {
    error_log('[REGISTRATION] Attempting to send verification email to: ' . $email);
    if (sendVerificationEmail($email, $verificationToken, $userId)) {
        $emailSent = true;
        error_log('[REGISTRATION] ✓ Verification email sent successfully to: ' . $email);
    } else {
        error_log('[REGISTRATION] ✗ Verification email send returned false for: ' . $email);
    }
} catch (Exception $e) {
    error_log('[REGISTRATION] ✗ Email exception: ' . $e->getMessage());
    error_log('[REGISTRATION] Exception trace: ' . print_r($e->getTrace(), true));
}

sendResponse([
    'message' => $emailSent 
        ? 'Registration successful! Check your email inbox to verify your account.' 
        : 'Registration successful! Verification email could not be sent. Use the link below to verify manually.',
    'userId' => $userId,
    'emailSent' => $emailSent,
    'verificationToken' => $verificationToken,
    'verificationLink' => BASE_URL . '/verify-email.html?token=' . $verificationToken . '&userId=' . $userId,
    'manualVerificationUrl' => API_BASE_URL . '/verify-email?token=' . $verificationToken . '&userId=' . $userId
], 201);