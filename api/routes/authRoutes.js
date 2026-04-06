const express = require('express');
const bcrypt = require('bcryptjs');
const jwt = require('jsonwebtoken');
const crypto = require('crypto');
const dotenv = require('dotenv');
const pool = require('../config/database');
const { sendVerificationEmail, sendPasswordResetEmail } = require('../services/emailService');
const authenticateToken = require('../middleware/authMiddleware');

dotenv.config();
const router = express.Router();

// Helper function to generate tokens
const generateToken = (userId) => {
  return jwt.sign({ userId }, process.env.JWT_SECRET, { expiresIn: process.env.JWT_EXPIRE });
};

// REGISTER - Create new user account
router.post('/register', async (req, res) => {
  try {
    console.log('\n📨 REGISTRATION REQUEST:', req.body);
    
    const { firstName, lastName, email, password } = req.body;

    // Validate input
    if (!email || !password || !firstName || !lastName) {
      console.log('❌ Missing required fields');
      return res.status(400).json({ error: 'All fields are required' });
    }

    console.log('✓ Validation passed');
    const connection = await pool.getConnection();

    // Check if user already exists
    const [existingUser] = await connection.query(
      'SELECT id FROM user WHERE email = ?',
      [email]
    );

    if (existingUser.length > 0) {
      console.log('❌ Email already exists');
      connection.release();
      return res.status(400).json({ error: 'Email already registered' });
    }

    console.log('✓ Email is unique');

    // Hash password
    const hashedPassword = await bcrypt.hash(password, 10);
    console.log('✓ Password hashed');

    // Generate verification token
    const verificationToken = crypto.randomBytes(32).toString('hex');
    const tokenExpiry = new Date(Date.now() + 24 * 60 * 60 * 1000); // 24 hours

    // Insert user into database
    const [result] = await connection.query(
      'INSERT INTO user (firstName, lastName, email, password, phone, country, verificationToken, tokenExpiry, isVerified) VALUES (?, ?, ?, ?, NULL, NULL, ?, ?, ?)',
      [firstName, lastName, email, hashedPassword, verificationToken, tokenExpiry, false]
    );

    const userId = result.insertId;
    console.log('✓ User inserted, ID:', userId);

    // Send verification email
    let emailSent = false;
    try {
      await sendVerificationEmail(email, verificationToken, userId);
      emailSent = true;
      console.log('✓ Verification email sent successfully to:', email);
    } catch (emailError) {
      console.error('❌ Email sending failed:', emailError.message);
      console.log('⚠️  User registered but email delivery failed.');
      console.log('📋 Verification Token:', verificationToken);
      console.log('👤 User ID:', userId);
    }

    connection.release();

    res.status(201).json({
      message: emailSent 
        ? 'Registration successful! Please check your email to verify your account.' 
        : 'Registration successful! Verification email could not be sent. Please contact support.',
      userId,
      emailSent,
      verificationToken: !emailSent ? verificationToken : undefined
    });

  } catch (error) {
    console.error('\n❌ REGISTRATION ERROR:', error.message);
    console.error('Stack:', error.stack);
    
    res.status(500).json({ 
      error: error.message || 'Registration failed',
      code: error.code
    });
  }
});

// LOGIN
router.post('/login', async (req, res) => {
  try {
    console.log('\n🔐 LOGIN REQUEST:', { email: req.body.email, password: '***' });
    
    const { email, password } = req.body;

    if (!email || !password) {
      console.log('❌ Missing email or password');
      return res.status(400).json({ error: 'Email and password are required' });
    }

    const connection = await pool.getConnection();

    // Get user from database
    const [users] = await connection.query(
      'SELECT id, firstName, lastName, email, password, isVerified FROM user WHERE email = ?',
      [email]
    );

    console.log(`✓ Query executed, found ${users.length} user(s) with email: ${email}`);

    if (users.length === 0) {
      console.log('❌ No user found with this email');
      connection.release();
      return res.status(401).json({ error: 'Invalid email or password' });
    }

    const user = users[0];
    console.log(`✓ User found: ${user.firstName} ${user.lastName}`);

    // Compare passwords
    console.log('🔍 Comparing passwords...');
    const passwordMatch = await bcrypt.compare(password, user.password);

    if (!passwordMatch) {
      console.log('❌ Password does not match');
      connection.release();
      return res.status(401).json({ error: 'Invalid email or password' });
    }

    console.log('✓ Password matched');

    // Generate JWT token
    const token = generateToken(user.id);

    connection.release();

    console.log('✓ Login successful, token generated');

    res.json({
      message: 'Login successful',
      token,
      userId: user.id,
      user: {
        id: user.id,
        firstName: user.firstName,
        lastName: user.lastName,
        email: user.email,
        isVerified: user.isVerified
      }
    });

  } catch (error) {
    console.error('Login error:', error);
    res.status(500).json({ error: 'Login failed' });
  }
});

// VERIFY EMAIL
router.get('/verify-email', async (req, res) => {
  try {
    const { token, userId } = req.query;

    if (!token || !userId) {
      return res.status(400).json({ error: 'Invalid verification link' });
    }

    const connection = await pool.getConnection();

    // Get user and check token
    const [users] = await connection.query(
      'SELECT verificationToken, tokenExpiry FROM user WHERE id = ?',
      [userId]
    );

    if (users.length === 0) {
      connection.release();
      return res.status(404).json({ error: 'User not found' });
    }

    const user = users[0];

    // Check if token is valid and not expired
    if (user.verificationToken !== token || new Date() > user.tokenExpiry) {
      connection.release();
      return res.status(400).json({ error: 'Verification token is invalid or expired' });
    }

    // Update user as verified
    await connection.query(
      'UPDATE user SET isVerified = true, verificationToken = NULL, tokenExpiry = NULL WHERE id = ?',
      [userId]
    );

    connection.release();

    res.json({ message: 'Email verified successfully! You can now log in.' });

  } catch (error) {
    console.error('Email verification error:', error);
    res.status(500).json({ error: 'Email verification failed' });
  }
});

// FORGOT PASSWORD - Send reset email
router.post('/forgot-password', async (req, res) => {
  try {
    console.log('\n🔐 FORGOT PASSWORD REQUEST for email:', req.body.email);
    
    const { email } = req.body;

    if (!email) {
      return res.status(400).json({ error: 'Email is required' });
    }

    const connection = await pool.getConnection();

    // Get user
    const [users] = await connection.query(
      'SELECT id FROM user WHERE email = ?',
      [email]
    );

    if (users.length === 0) {
      connection.release();
      console.log('❌ User not found');
      return res.status(404).json({ error: 'User not found' });
    }

    const userId = users[0].id;

    // Generate reset token
    const resetToken = crypto.randomBytes(32).toString('hex');
    const tokenExpiry = new Date(Date.now() + 60 * 60 * 1000); // 1 hour

    // Update user with reset token
    await connection.query(
      'UPDATE user SET resetToken = ?, resetTokenExpiry = ? WHERE id = ?',
      [resetToken, tokenExpiry, userId]
    );

    // Create reset link
    const resetLink = `http://localhost/ACTIVITY17/reset-password.html?token=${resetToken}&userId=${userId}`;
    
    console.log('✓ Reset token generated');
    console.log('📋 Reset Link:', resetLink);

    // Try to send email, but don't fail if it doesn't work
    let emailSent = false;
    try {
      await sendPasswordResetEmail(email, resetToken, userId);
      emailSent = true;
    } catch (emailError) {
      console.log('⚠️  Email sending failed (continuing anyway):', emailError.message);
    }

    connection.release();

    res.json({ 
      message: emailSent 
        ? 'Password reset link has been sent to your email' 
        : 'Password reset link generated (copy from response)',
      resetLink,
      emailSent,
      token: resetToken,
      userId
    });

  } catch (error) {
    console.error('\n❌ FORGOT PASSWORD ERROR:', error.message);
    res.status(500).json({ error: 'Forgot password request failed' });
  }
});

// RESET PASSWORD
router.post('/reset-password', async (req, res) => {
  try {
    const { token, userId, newPassword } = req.body;

    if (!token || !userId || !newPassword) {
      return res.status(400).json({ error: 'Token, userId, and new password are required' });
    }

    const connection = await pool.getConnection();

    // Get user and verify token
    const [users] = await connection.query(
      'SELECT resetToken, resetTokenExpiry FROM user WHERE id = ?',
      [userId]
    );

    if (users.length === 0) {
      connection.release();
      return res.status(404).json({ error: 'User not found' });
    }

    const user = users[0];

    // Check if token is valid and not expired
    if (user.resetToken !== token || new Date() > user.resetTokenExpiry) {
      connection.release();
      return res.status(400).json({ error: 'Reset token is invalid or expired' });
    }

    // Hash new password
    const hashedPassword = await bcrypt.hash(newPassword, 10);

    // Update password and clear reset token
    await connection.query(
      'UPDATE user SET password = ?, resetToken = NULL, resetTokenExpiry = NULL WHERE id = ?',
      [hashedPassword, userId]
    );

    connection.release();

    res.json({ message: 'Password reset successful! You can now log in with your new password.' });

  } catch (error) {
    console.error('Reset password error:', error);
    res.status(500).json({ error: 'Password reset failed' });
  }
});

// LOGOUT - Protected route
router.post('/logout', authenticateToken, async (req, res) => {
  try {
    // JWT is stateless, so logout is handled on client side
    // You could add token blacklist functionality here if needed
    res.json({ message: 'Logged out successfully' });
  } catch (error) {
    console.error('Logout error:', error);
    res.status(500).json({ error: 'Logout failed' });
  }
});

// GET USER PROFILE - Protected route
router.get('/profile', authenticateToken, async (req, res) => {
  try {
    const connection = await pool.getConnection();

    const [users] = await connection.query(
      'SELECT id, firstName, lastName, email, phone, country, profilePicture, isVerified, createdAt FROM user WHERE id = ?',
      [req.user.userId]
    );

    connection.release();

    if (users.length === 0) {
      return res.status(404).json({ error: 'User not found' });
    }

    res.json({ user: users[0] });

  } catch (error) {
    console.error('Profile fetch error:', error);
    res.status(500).json({ error: 'Failed to fetch profile' });
  }
});

// UPDATE PROFILE - Update user details (protected)
router.post('/update-profile', authenticateToken, async (req, res) => {
  try {
    console.log('\n✏️  UPDATE PROFILE REQUEST for user:', req.user.userId);

    const { firstName, lastName, phone, country, profilePicture } = req.body;
    const userId = req.user.userId;

    if (!firstName || !lastName) {
      return res.status(400).json({ error: 'First name and last name are required' });
    }

    const connection = await pool.getConnection();

    // Update user profile
    const [result] = await connection.query(
      'UPDATE user SET firstName = ?, lastName = ?, phone = ?, country = ?, profilePicture = ? WHERE id = ?',
      [firstName, lastName, phone, country, profilePicture || null, userId]
    );

    if (result.affectedRows === 0) {
      connection.release();
      return res.status(404).json({ error: 'User not found' });
    }

    // Get updated user data
    const [updatedUser] = await connection.query(
      'SELECT id, firstName, lastName, email, phone, country, profilePicture, isVerified, createdAt FROM user WHERE id = ?',
      [userId]
    );

    connection.release();

    console.log('✓ Profile updated successfully');

    res.json({
      message: 'Profile updated successfully!',
      user: updatedUser[0]
    });

  } catch (error) {
    console.error('\n❌ PROFILE UPDATE ERROR:', error.message);
    res.status(500).json({ 
      error: error.message || 'Profile update failed',
      code: error.code
    });
  }
});

// UPLOAD PROFILE PICTURE - Save profile picture (protected)
router.post('/upload-profile-picture', authenticateToken, async (req, res) => {
  try {
    console.log('\n📷 PROFILE PICTURE UPLOAD for user:', req.user.userId);

    const { profilePicture } = req.body;
    const userId = req.user.userId;

    if (!profilePicture) {
      return res.status(400).json({ error: 'Profile picture is required' });
    }

    const connection = await pool.getConnection();

    // Update profile picture
    await connection.query(
      'UPDATE user SET profilePicture = ? WHERE id = ?',
      [profilePicture, userId]
    );

    connection.release();

    console.log('✓ Profile picture uploaded successfully');

    res.json({
      message: 'Profile picture updated successfully!',
      profilePicture
    });

  } catch (error) {
    console.error('\n❌ UPLOAD ERROR:', error.message);
    res.status(500).json({ 
      error: error.message || 'Upload failed',
      code: error.code
    });
  }
});

module.exports = router;
