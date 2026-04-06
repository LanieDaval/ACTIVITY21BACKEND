<?php
// EMAIL WORKER - Handles all email sending for authentication

// Safely check if PHPMailer/Composer vendor is available (no fatal error if missing)
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

/**
 * Send Verification Email for Registration
 */
function sendVerificationEmail($email, $token, $userId) {
    $verificationLink = BASE_URL . '/verify-email.html?token=' . urlencode($token) . '&userId=' . $userId;
    
    $subject = 'Verify Your LHANZ Software Account';
    $htmlMessage = <<<HTML
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <style>
            body {
                font-family: Arial, sans-serif;
                background-color: #f4f4f4;
                padding: 20px;
            }
            .container {
                max-width: 600px;
                margin: 0 auto;
                background-color: #ffffff;
                padding: 30px;
                border-radius: 8px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            }
            .header {
                border-bottom: 2px solid #007bff;
                padding-bottom: 20px;
                margin-bottom: 20px;
            }
            .header h1 {
                color: #007bff;
                margin: 0;
            }
            .content {
                line-height: 1.6;
                color: #333;
            }
            .verification-box {
                background-color: #e7f3ff;
                padding: 20px;
                border-left: 4px solid #007bff;
                margin: 20px 0;
            }
            .btn {
                display: inline-block;
                background-color: #007bff;
                color: white;
                padding: 12px 30px;
                text-decoration: none;
                border-radius: 5px;
                margin: 20px 0;
                font-weight: bold;
            }
            .btn:hover {
                background-color: #0056b3;
            }
            .footer {
                border-top: 1px solid #ddd;
                margin-top: 20px;
                padding-top: 20px;
                font-size: 12px;
                color: #666;
            }
            .token-box {
                background-color: #f9f9f9;
                padding: 15px;
                margin: 15px 0;
                border-radius: 5px;
                font-family: monospace;
                word-break: break-all;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>Welcome to LHANZ Software Shop!</h1>
                <p>Your account has been created successfully.</p>
            </div>
            
            <div class="content">
                <p>Hi,</p>
                
                <p>Thank you for registering with LHANZ Software Shop. To complete your registration and verify your email address, please click the button below:</p>
                
                <div class="verification-box">
                    <p><strong>📧 Email Verification Required</strong></p>
                    <p>Click the button below to verify your account:</p>
                    <a href="{$verificationLink}" class="btn">✓ Verify My Email</a>
                </div>
                
                <p>Or copy and paste this link in your browser:</p>
                <div class="token-box">{$verificationLink}</div>
                
                <p><strong>Verification Token:</strong></p>
                <div class="token-box">{$token}</div>
                
                <p><strong>⏱️ Important:</strong> This verification link will expire in 24 hours.</p>
                
                <p>If you did not create this account, please ignore this email.</p>
                
                <p>Best regards,<br><strong>LHANZ Software Shop Team</strong></p>
            </div>
            
            <div class="footer">
                <p>© 2026 LHANZ Software Shop. All rights reserved.</p>
                <p>This is an automated email. Please do not reply to this message.</p>
            </div>
        </div>
    </body>
    </html>
    HTML;

    return sendEmailViaBrevo($email, $subject, $htmlMessage);
}

/**
 * Send Password Reset Email
 */
function sendPasswordResetEmail($email, $token, $userId) {
    $resetLink = BASE_URL . '/reset-password.html?token=' . urlencode($token) . '&userId=' . $userId;
    
    $subject = 'Reset Your LHANZ Software Password';
    $htmlMessage = <<<HTML
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <style>
            body {
                font-family: Arial, sans-serif;
                background-color: #f4f4f4;
                padding: 20px;
            }
            .container {
                max-width: 600px;
                margin: 0 auto;
                background-color: #ffffff;
                padding: 30px;
                border-radius: 8px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            }
            .header {
                border-bottom: 2px solid #ff6b6b;
                padding-bottom: 20px;
                margin-bottom: 20px;
            }
            .header h1 {
                color: #ff6b6b;
                margin: 0;
            }
            .content {
                line-height: 1.6;
                color: #333;
            }
            .warning-box {
                background-color: #fff3cd;
                padding: 20px;
                border-left: 4px solid #ff6b6b;
                margin: 20px 0;
            }
            .btn {
                display: inline-block;
                background-color: #ff6b6b;
                color: white;
                padding: 12px 30px;
                text-decoration: none;
                border-radius: 5px;
                margin: 20px 0;
                font-weight: bold;
            }
            .btn:hover {
                background-color: #e63946;
            }
            .footer {
                border-top: 1px solid #ddd;
                margin-top: 20px;
                padding-top: 20px;
                font-size: 12px;
                color: #666;
            }
            .token-box {
                background-color: #f9f9f9;
                padding: 15px;
                margin: 15px 0;
                border-radius: 5px;
                font-family: monospace;
                word-break: break-all;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>Password Reset Request</h1>
                <p>We received a request to reset your password.</p>
            </div>
            
            <div class="content">
                <p>Hi,</p>
                
                <p>You recently requested to reset your password for your LHANZ Software Shop account. Click the button below to create a new password:</p>
                
                <div class="warning-box">
                    <p><strong>🔐 Reset Your Password</strong></p>
                    <p>Click the button below to continue:</p>
                    <a href="{$resetLink}" class="btn">🔑 Reset Password</a>
                </div>
                
                <p>Or copy and paste this link in your browser:</p>
                <div class="token-box">{$resetLink}</div>
                
                <p><strong>Reset Token:</strong></p>
                <div class="token-box">{$token}</div>
                
                <p><strong>⏱️ Important:</strong> This password reset link will expire in 1 hour.</p>
                
                <p><strong>⚠️ Security:</strong> If you did not request a password reset, please ignore this email and your password will remain unchanged.</p>
                
                <p>If you have any questions, please contact our support team.</p>
                
                <p>Best regards,<br><strong>LHANZ Software Shop Team</strong></p>
            </div>
            
            <div class="footer">
                <p>© 2026 LHANZ Software Shop. All rights reserved.</p>
                <p>This is an automated email. Please do not reply to this message.</p>
            </div>
        </div>
    </body>
    </html>
    HTML;

    return sendEmailViaBrevo($email, $subject, $htmlMessage);
}

/**
 * Send Password Reset Confirmation Email
 */
function sendPasswordResetConfirmationEmail($email) {
    $subject = 'Your LHANZ Software Password Has Been Changed';
    $htmlMessage = <<<HTML
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <style>
            body {
                font-family: Arial, sans-serif;
                background-color: #f4f4f4;
                padding: 20px;
            }
            .container {
                max-width: 600px;
                margin: 0 auto;
                background-color: #ffffff;
                padding: 30px;
                border-radius: 8px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            }
            .header {
                border-bottom: 2px solid #28a745;
                padding-bottom: 20px;
                margin-bottom: 20px;
            }
            .header h1 {
                color: #28a745;
                margin: 0;
            }
            .success-box {
                background-color: #d4edda;
                padding: 20px;
                border-left: 4px solid #28a745;
                margin: 20px 0;
                border-radius: 5px;
            }
            .content {
                line-height: 1.6;
                color: #333;
            }
            .footer {
                border-top: 1px solid #ddd;
                margin-top: 20px;
                padding-top: 20px;
                font-size: 12px;
                color: #666;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>✓ Password Changed Successfully</h1>
                <p>Your password has been updated.</p>
            </div>
            
            <div class="content">
                <p>Hi,</p>
                
                <p>This is a confirmation that your LHANZ Software Shop account password has been successfully changed.</p>
                
                <div class="success-box">
                    <p><strong>✓ Password Update Confirmed</strong></p>
                    <p>Your account is now secure with your new password.</p>
                </div>
                
                <p>If you did not make this change or if you believe your account has been compromised, please contact our support team immediately.</p>
                
                <p>You can now log in with your new password.</p>
                
                <p>Best regards,<br><strong>LHANZ Software Shop Team</strong></p>
            </div>
            
            <div class="footer">
                <p>© 2026 LHANZ Software Shop. All rights reserved.</p>
                <p>This is an automated email. Please do not reply to this message.</p>
            </div>
        </div>
    </body>
    </html>
    HTML;

    return sendEmailViaBrevo($email, $subject, $htmlMessage);
}

/**
 * Primary email transport entry point.
 */
function sendEmailViaBrevo($to, $subject, $htmlMessage) {
    try {
        error_log('[EMAIL] Attempting to send email to: ' . $to);
        if (sendEmailViaGmailSmtp($to, $subject, $htmlMessage)) {
            error_log('[EMAIL] ✓ Email sent via Gmail SMTP to: ' . $to);
            return true;
        }

        error_log('[EMAIL] Gmail SMTP failed. Trying Brevo API fallback.');
        return sendEmailViaBrevoApi($to, $subject, $htmlMessage);
    } catch (Throwable $e) {
        error_log('[EMAIL] Transport exception: ' . $e->getMessage());
    }

    return false;
}

/**
 * Send email via Gmail SMTP using app password credentials.
 */
function sendEmailViaGmailSmtp($to, $subject, $htmlMessage) {
    try {
        if (empty(EMAIL_USER) || empty(EMAIL_PASS)) {
            error_log('[SMTP] Gmail credentials are not configured.');
            return false;
        }

        $host = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.gmail.com';
        $portsToTry = array_values(array_unique([
            defined('SMTP_PORT') ? (int) SMTP_PORT : 587,
            587,
            465,
        ]));

        foreach ($portsToTry as $port) {
            $useImplicitSsl = $port === 465;
            $context = stream_context_create([
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                    'allow_self_signed' => false,
                ],
            ]);
            $remote = $useImplicitSsl ? 'ssl://' . $host . ':' . $port : 'tcp://' . $host . ':' . $port;

            error_log('[SMTP] Connecting to ' . $host . ':' . $port);
            $smtp = @stream_socket_client($remote, $errno, $errstr, 30, STREAM_CLIENT_CONNECT, $context);

            if (!$smtp) {
                error_log('[SMTP] Connection failed on port ' . $port . ': ' . $errstr . ' (' . $errno . ')');
                continue;
            }

            try {
                smtpExpect($smtp, 220, 'initial greeting');
                smtpWrite($smtp, 'EHLO localhost');
                smtpExpect($smtp, 250, 'EHLO');

                if (!$useImplicitSsl) {
                    smtpWrite($smtp, 'STARTTLS');
                    smtpExpect($smtp, 220, 'STARTTLS');
                    if (!@stream_socket_enable_crypto($smtp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                        throw new RuntimeException('[SMTP] Failed to enable TLS on port ' . $port . '.');
                    }
                    smtpWrite($smtp, 'EHLO localhost');
                    smtpExpect($smtp, 250, 'EHLO after TLS');
                }

                smtpWrite($smtp, 'AUTH LOGIN');
                smtpExpect($smtp, 334, 'AUTH LOGIN');
                smtpWrite($smtp, base64_encode(EMAIL_USER));
                smtpExpect($smtp, 334, 'SMTP username');
                smtpWrite($smtp, base64_encode(str_replace(' ', '', EMAIL_PASS)));
                $response = smtpRead($smtp);

                if (strpos($response, '235') !== 0) {
                    throw new RuntimeException('[SMTP] Authentication failed on port ' . $port . ': ' . trim($response));
                }

                smtpWrite($smtp, 'MAIL FROM: <' . EMAIL_FROM . '>');
                smtpExpect($smtp, 250, 'MAIL FROM');
                smtpWrite($smtp, 'RCPT TO: <' . $to . '>');
                smtpExpect($smtp, 250, 'RCPT TO');
                smtpWrite($smtp, 'DATA');
                smtpExpect($smtp, 354, 'DATA');

                $headers = [];
                $headers[] = 'From: LHANZ Software Shop <' . EMAIL_FROM . '>';
                $headers[] = 'To: <' . $to . '>';
                $headers[] = 'Subject: ' . encodeSmtpHeader($subject);
                $headers[] = 'MIME-Version: 1.0';
                $headers[] = 'Content-Type: text/html; charset=UTF-8';
                $headers[] = 'Content-Transfer-Encoding: 8bit';
                $headers[] = 'Date: ' . date('r');

                $body = preg_replace("/(?:\r\n|\r|\n)/", "\r\n", $htmlMessage);
                $body = preg_replace('/^\./m', '..', $body);
                fwrite($smtp, implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.\r\n");
                smtpExpect($smtp, 250, 'message body');

                smtpWrite($smtp, 'QUIT');
                fclose($smtp);

                error_log('[SMTP] ✓ Email sent successfully to: ' . $to . ' using port ' . $port);
                return true;
            } catch (Throwable $transportError) {
                error_log($transportError->getMessage());
                fclose($smtp);
            }
        }

        return false;
    } catch (Throwable $e) {
        error_log('[SMTP] Exception: ' . $e->getMessage());
        return false;
    }
}

/**
 * Fallback: send via Brevo transactional email API.
 */
function sendEmailViaBrevoApi($to, $subject, $htmlMessage) {
    if (empty(BREVO_API_KEY)) {
        error_log('[BREVO] API key is not configured.');
        return false;
    }

    $payload = [
        'sender' => [
            'name' => 'LHANZ Software Shop',
            'email' => EMAIL_FROM,
        ],
        'to' => [
            ['email' => $to],
        ],
        'subject' => $subject,
        'htmlContent' => $htmlMessage,
    ];

    $headers = [
        'accept: application/json',
        'api-key: ' . BREVO_API_KEY,
        'content-type: application/json',
    ];

    if (function_exists('curl_init')) {
        $ch = curl_init('https://api.brevo.com/v3/smtp/email');
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

        $response = curl_exec($ch);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response !== false && $statusCode >= 200 && $statusCode < 300) {
            error_log('[BREVO] ✓ Email accepted for delivery to: ' . $to);
            return true;
        }

        error_log('[BREVO] API request failed: ' . $statusCode . ' ' . $error . ' ' . (string) $response);
        return false;
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => implode("\r\n", $headers),
            'content' => json_encode($payload),
            'timeout' => 30,
            'ignore_errors' => true,
        ],
    ]);

    $response = @file_get_contents('https://api.brevo.com/v3/smtp/email', false, $context);
    if ($response === false) {
        error_log('[BREVO] HTTP fallback request failed.');
        return false;
    }

    $statusLine = isset($http_response_header[0]) ? $http_response_header[0] : '';
    if (strpos($statusLine, '200') !== false || strpos($statusLine, '201') !== false || strpos($statusLine, '202') !== false) {
        error_log('[BREVO] ✓ Email accepted for delivery to: ' . $to);
        return true;
    }

    error_log('[BREVO] HTTP fallback failed: ' . $statusLine . ' ' . $response);
    return false;
}

function smtpWrite($socket, $command) {
    fwrite($socket, $command . "\r\n");
}

function smtpRead($socket) {
    $response = '';
    while ($line = fgets($socket, 1024)) {
        $response .= $line;
        if (strlen($line) >= 4 && substr($line, 3, 1) === ' ') {
            break;
        }
    }
    return $response;
}

function smtpExpect($socket, $expectedCode, $step) {
    $response = smtpRead($socket);
    if (strpos($response, (string) $expectedCode) !== 0) {
        throw new RuntimeException('[SMTP] Unexpected response during ' . $step . ': ' . trim($response));
    }
    return $response;
}

function encodeSmtpHeader($value) {
    return preg_match('/[\x80-\xFF]/', $value)
        ? '=?UTF-8?B?' . base64_encode($value) . '?='
        : $value;
}

/**
 * Verify email token and mark user as verified
 */
function verifyEmailToken($token, $userId) {
    try {
        $conn = getDBConnection();
        
        // Get user with token
        $stmt = $conn->prepare('SELECT verificationToken, tokenExpiry, isVerified FROM user WHERE id = ?');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            return ['success' => false, 'message' => 'User not found'];
        }
        
        $user = $result->fetch_assoc();
        
        // Check if already verified
        if ($user['isVerified']) {
            return ['success' => false, 'message' => 'Email already verified'];
        }
        
        // Check token match
        if ($user['verificationToken'] !== $token) {
            return ['success' => false, 'message' => 'Invalid verification token'];
        }
        
        // Check token expiry
        if (strtotime($user['tokenExpiry']) < time()) {
            return ['success' => false, 'message' => 'Verification token has expired'];
        }
        
        // Mark as verified
        $stmt = $conn->prepare('UPDATE user SET isVerified = true, verificationToken = NULL, tokenExpiry = NULL WHERE id = ?');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        
        error_log('[VERIFICATION] ✓ User ' . $userId . ' email verified');
        return ['success' => true, 'message' => 'Email verified successfully!'];
    } catch (Exception $e) {
        error_log('[VERIFICATION] Exception: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Verification failed'];
    }
}
