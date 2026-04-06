<?php

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class EmailService {
    
    private static $mailer = null;

    private static function getMailer() {
        if (self::$mailer === null) {
            self::$mailer = new PHPMailer(true);
            self::$mailer->isSMTP();
            self::$mailer->Host = SMTP_HOST;
            self::$mailer->SMTPAuth = true;
            self::$mailer->Username = EMAIL_USER;
            self::$mailer->Password = EMAIL_PASS;
            self::$mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            self::$mailer->Port = SMTP_PORT;
            self::$mailer->setFrom(EMAIL_FROM, 'LHANZ Software Shop');
        }

        return self::$mailer;
    }

    public static function sendVerificationEmail($email, $token, $userId) {
        try {
            $mailer = self::getMailer();
            
            $verificationLink = BASE_URL . '/verify-email.html?token=' . $token . '&userId=' . $userId;
            
            $mailer->addAddress($email);
            $mailer->isHTML(true);
            $mailer->Subject = 'Email Verification - LHANZ Software Shop';
            $mailer->Body = self::getVerificationEmailHTML($verificationLink);
            
            $mailer->send();
            $mailer->clearAddresses();
            
            error_log('✓ Verification email sent via PHPMailer to: ' . $email);
            return true;
        } catch (Exception $e) {
            error_log('✗ Email send failed: ' . $e->getMessage());
            throw new Exception('Email sending failed: ' . $e->getMessage());
        }
    }

    public static function sendPasswordResetEmail($email, $token, $userId) {
        try {
            $mailer = self::getMailer();
            
            $resetLink = BASE_URL . '/reset-password.html?token=' . $token . '&userId=' . $userId;
            
            $mailer->addAddress($email);
            $mailer->isHTML(true);
            $mailer->Subject = 'Password Reset - LHANZ Software Shop';
            $mailer->Body = self::getPasswordResetEmailHTML($resetLink);
            
            $mailer->send();
            $mailer->clearAddresses();
            
            error_log('Password reset email sent to: ' . $email);
            return true;
        } catch (Exception $e) {
            error_log('Email send failed: ' . $e->getMessage());
            throw new Exception('Email sending failed: ' . $e->getMessage());
        }
    }

    private static function getVerificationEmailHTML($verificationLink) {
        return '
            <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
                <h2 style="color: #8B0000;">Welcome to LHANZ Software Shop!</h2>
                <p>Thank you for registering with us. Please verify your email address by clicking the button below:</p>
                <p style="text-align: center; margin: 2rem 0;">
                    <a href="' . $verificationLink . '" style="background-color: #8B0000; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;">Verify Email Address</a>
                </p>
                <p>Or copy and paste this link in your browser:</p>
                <p style="word-break: break-all; background: #f0f0f0; padding: 10px; border-radius: 5px; font-family: monospace;">' . $verificationLink . '</p>
                <p>This link will expire in 24 hours.</p>
                <hr style="border: none; border-top: 1px solid #ddd; margin: 2rem 0;">
                <p style="color: #999; font-size: 0.9rem;">If you didn\'t create this account, please ignore this email.</p>
                <p style="color: #999; font-size: 0.9rem;">Best regards,<br>LHANZ Software Shop Team</p>
            </div>
        ';
    }

    private static function getPasswordResetEmailHTML($resetLink) {
        return '
            <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
                <h2 style="color: #8B0000;">Password Reset Request</h2>
                <p>We received a request to reset your password. Click the button below to reset it:</p>
                <p style="text-align: center; margin: 2rem 0;">
                    <a href="' . $resetLink . '" style="background-color: #8B0000; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;">Reset Password</a>
                </p>
                <p>Or copy and paste this link in your browser:</p>
                <p style="word-break: break-all; background: #f0f0f0; padding: 10px; border-radius: 5px; font-family: monospace;">' . $resetLink . '</p>
                <p><strong>⏰ This link will expire in 1 hour.</strong></p>
                <hr style="border: none; border-top: 1px solid #ddd; margin: 2rem 0;">
                <p style="color: #999; font-size: 0.9rem;">If you didn\'t request this, please ignore this email and your password will remain unchanged.</p>
                <p style="color: #999; font-size: 0.9rem;">Best regards,<br>LHANZ Software Shop Team</p>
            </div>
        ';
    }
}
