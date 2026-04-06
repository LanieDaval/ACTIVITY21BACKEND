<?php
// LOGIN ENDPOINT

$data = getRequestData();

if (empty($data['email']) || empty($data['password'])) {
    sendResponse(['error' => 'Email and password are required'], 400);
}

$email = $data['email'];
$password = $data['password'];

$conn = getDBConnection();

// Get user from database
$stmt = $conn->prepare('SELECT id, firstName, lastName, email, password, isVerified FROM user WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    sendResponse(['error' => 'Invalid email or password'], 401);
}

$user = $result->fetch_assoc();

// Compare passwords
if (!password_verify($password, $user['password'])) {
    sendResponse(['error' => 'Invalid email or password'], 401);
}

// Generate JWT token
$token = generateJWT($user['id']);

sendResponse([
    'message' => 'Login successful',
    'token' => $token,
    'userId' => $user['id'],
    'user' => [
        'id' => $user['id'],
        'firstName' => $user['firstName'],
        'lastName' => $user['lastName'],
        'email' => $user['email'],
        'isVerified' => $user['isVerified']
    ]
], 200);