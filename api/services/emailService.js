const nodemailer = require('nodemailer');
const dotenv = require('dotenv');

dotenv.config();

const transporter = nodemailer.createTransport({
  service: process.env.SMTP_SERVICE,
  host: process.env.SMTP_HOST,
  port: process.env.SMTP_PORT,
  secure: true,
  auth: {
    user: process.env.EMAIL_USER,
    pass: process.env.EMAIL_PASS
  }
});

// Send Verification Email
const sendVerificationEmail = async (email, token, userId) => {
  const verificationLink = `http://localhost/ACTIVITY17/verify-email.html?token=${token}&userId=${userId}`;
  
  const mailOptions = {
    from: process.env.EMAIL_FROM,
    to: email,
    subject: 'Email Verification - LHANZ Software Shop',
    html: `
      <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
        <h2 style="color: #8B0000;">Welcome to LHANZ Software Shop!</h2>
        <p>Thank you for registering with us. Please verify your email address by clicking the button below:</p>
        <p style="text-align: center; margin: 2rem 0;">
          <a href="${verificationLink}" style="background-color: #8B0000; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;">Verify Email Address</a>
        </p>
        <p>Or copy and paste this link in your browser:</p>
        <p style="word-break: break-all; background: #f0f0f0; padding: 10px; border-radius: 5px; font-family: monospace;">${verificationLink}</p>
        <p>This link will expire in 24 hours.</p>
        <hr style="border: none; border-top: 1px solid #ddd; margin: 2rem 0;">
        <p style="color: #999; font-size: 0.9rem;">If you didn't create this account, please ignore this email.</p>
        <p style="color: #999; font-size: 0.9rem;">Best regards,<br>LHANZ Software Shop Team</p>
      </div>
    `
  };

  try {
    await transporter.sendMail(mailOptions);
    console.log('✓ Verification email sent to:', email);
    return true;
  } catch (error) {
    console.error('❌ Error sending verification email:', error.message);
    throw error;
  }
};

// Send Password Reset Email
const sendPasswordResetEmail = async (email, token, userId) => {
  const resetLink = `http://localhost/ACTIVITY17/reset-password.html?token=${token}&userId=${userId}`;
  
  const mailOptions = {
    from: process.env.EMAIL_FROM,
    to: email,
    subject: 'Password Reset - LHANZ Software Shop',
    html: `
      <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
        <h2 style="color: #8B0000;">Password Reset Request</h2>
        <p>We received a request to reset your password. Click the button below to reset it:</p>
        <p style="text-align: center; margin: 2rem 0;">
          <a href="${resetLink}" style="background-color: #8B0000; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;">Reset Password</a>
        </p>
        <p>Or copy and paste this link in your browser:</p>
        <p style="word-break: break-all; background: #f0f0f0; padding: 10px; border-radius: 5px; font-family: monospace;">${resetLink}</p>
        <p><strong>⏰ This link will expire in 1 hour.</strong></p>
        <hr style="border: none; border-top: 1px solid #ddd; margin: 2rem 0;">
        <p style="color: #999; font-size: 0.9rem;">If you didn't request this, please ignore this email and your password will remain unchanged.</p>
        <p style="color: #999; font-size: 0.9rem;">Best regards,<br>LHANZ Software Shop Team</p>
      </div>
    `
  };

  try {
    await transporter.sendMail(mailOptions);
    console.log('✓ Password reset email sent to:', email);
    return true;
  } catch (error) {
    console.error('❌ Error sending password reset email:', error.message);
    throw error;
  }
};

module.exports = {
  sendVerificationEmail,
  sendPasswordResetEmail
};
