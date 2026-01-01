<?php

namespace App\Controllers;

use App\Config\Database;
use App\Utils\Request;
use App\Utils\Response;
use App\Utils\JWT;
use App\Utils\Email;

class AuthController {
    private string $jwtSecret;
    private int $jwtExpiry;
    private Email $email;

    public function __construct() {
        $this->jwtSecret = $_ENV['JWT_SECRET'] ?? 'your_jwt_secret_key_here';
        $this->jwtExpiry = (int)($_ENV['JWT_EXPIRY'] ?? 86400);
        $this->email = new Email();
    }

    /**
     * Register a new user
     * POST /api/auth/register
     */
    public function register(): void {
        $data = Request::all();

        // Validate required fields
        if (!Request::has('email') || !Request::has('password') || !Request::has('first_name')) {
            Response::error('Missing required fields: email, password, first_name', 400);
            return;
        }

        $email = strtolower(trim($data['email']));
        $password = $data['password'];
        $firstName = $data['first_name'] ?? '';
        $lastName = $data['last_name'] ?? '';

        // Check if email already exists
        $existingUser = Database::fetchOne(
            "SELECT id FROM users WHERE email = ? LIMIT 1",
            [$email]
        );

        if ($existingUser) {
            Response::error('Email already registered', 409);
            return;
        }

        // Validate password strength
        if (strlen($password) < 8) {
            Response::error('Password must be at least 8 characters', 422);
            return;
        }

        // Hash password
        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        // Create user
        try {
            Database::beginTransaction();

            $userId = Database::insert('users', [
                'email' => $email,
                'password_hash' => $passwordHash,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'role' => 'customer',
                'status' => 'active',
                'email_verified' => false,
                'created_at' => date('Y-m-d H:i:s', time()),
                'updated_at' => date('Y-m-d H:i:s', time())
            ]);

            Database::commit();

            // Generate JWT token
            $token = JWT::encode([
                'user_id' => $userId,
                'email' => $email,
                'iat' => time(),
                'exp' => time() + $this->jwtExpiry
            ], $this->jwtSecret);

            // Set HttpOnly secure cookie
            $this->setTokenCookie($token);

            // Send welcome email (non-blocking - if it fails, registration still succeeds)
            try {
                $this->email->sendWelcome($email, $firstName);
            } catch (\Exception $emailErr) {
                // Log email error but don't fail registration
                error_log('Email send failed: ' . $emailErr->getMessage());
            }

            Response::created([
                'user_id' => $userId,
                'email' => $email,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'token' => $token
            ], 'Registration successful');

        } catch (\Exception $e) {
            Database::rollback();
            Response::error('Registration failed: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Login user
     * POST /api/auth/login
     */
    public function login(): void {
        $data = Request::all();

        if (!Request::has('email') || !Request::has('password')) {
            Response::error('Email and password required', 400);
            return;
        }

        $email = strtolower(trim($data['email']));
        $password = $data['password'];

        // Find user by email
        $user = Database::fetchOne(
            "SELECT id, email, password_hash, first_name, last_name, role, status, email_verified, account_locked FROM users WHERE email = ? LIMIT 1",
            [$email]
        );

        if (!$user) {
            Response::error('Invalid email or password', 401);
            return;
        }

        // Check if account is locked
        if ($user['account_locked']) {
            Response::error('Account is locked. Please try again later.', 403);
            return;
        }

        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            // Increment failed login attempts
            Database::update('users', ['failed_login_attempts' => 1], ['id' => $user['id']]);
            Response::error('Invalid email or password', 401);
            return;
        }

        // Check if account is active
        if ($user['status'] !== 'active') {
            Response::error('Account is inactive', 403);
            return;
        }

        // Reset failed login attempts
        Database::update('users', [
            'failed_login_attempts' => 0,
            'last_login_at' => date('Y-m-d H:i:s', time())
        ], ['id' => $user['id']]);

        // Generate JWT token
        $token = JWT::encode([
            'user_id' => $user['id'],
            'email' => $user['email'],
            'role' => $user['role'],
            'iat' => time(),
            'exp' => time() + $this->jwtExpiry
        ], $this->jwtSecret);

        // Set HttpOnly secure cookie
        $this->setTokenCookie($token);

        Response::success([
            'user_id' => $user['id'],
            'email' => $user['email'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'role' => $user['role'],
            'email_verified' => (bool)$user['email_verified'],
            'token' => $token
        ], 200, 'Login successful');
    }

    /**
     * Logout user
     * POST /api/auth/logout
     */
    public function logout(): void {
        $token = Request::bearerToken();
        if (!$token) {
            Response::error('Token required', 401);
            return;
        }

        // Clear HttpOnly cookie
        $this->clearTokenCookie();

        Response::success([], 200, 'Logged out successfully');
    }

    /**
     * Refresh JWT token
     * POST /api/auth/refresh
     */
    public function refresh(): void {
        $token = Request::bearerToken();

        if (!$token) {
            Response::error('Token required', 401);
            return;
        }

        try {
            $payload = JWT::decode($token, $this->jwtSecret);

            if (!$payload) {
                Response::unauthorized('Invalid or expired token');
                return;
            }

            // Generate new token
            $newToken = JWT::encode([
                'user_id' => $payload['user_id'],
                'email' => $payload['email'],
                'iat' => time(),
                'exp' => time() + $this->jwtExpiry
            ], $this->jwtSecret);

            Response::success(['token' => $newToken], 200, 'Token refreshed');
        } catch (\Exception $e) {
            Response::unauthorized('Invalid or expired token');
        }
    }

    /**
     * Verify email
     * POST /api/auth/verify-email
     */
    public function verifyEmail(): void {
        $data = Request::all();

        if (!Request::has('token')) {
            Response::error('Verification token required', 400);
            return;
        }

        $token = $data['token'];

        // Find token
        $tokenRecord = Database::fetchOne(
            "SELECT user_id, expires_at FROM email_verification_tokens WHERE token = ? LIMIT 1",
            [$token]
        );

        if (!$tokenRecord) {
            Response::error('Invalid or expired token', 400);
            return;
        }

        if (strtotime($tokenRecord['expires_at']) < time()) {
            Response::error('Token has expired', 400);
            return;
        }

        // Update user
        Database::update('users', [
            'email_verified' => true,
            'updated_at' => date('Y-m-d H:i:s', time())
        ], "id = ?", [$tokenRecord['user_id']]);

        // Delete token
        Database::delete('email_verification_tokens', "token = ?", [$token]);

        Response::success([], 200, 'Email verified successfully');
    }

    /**
     * Request password reset
     * POST /api/auth/forgot-password
     */
    public function forgotPassword(): void {
        $data = Request::all();

        if (!Request::has('email')) {
            Response::error('Email required', 400);
            return;
        }

        $email = strtolower(trim($data['email']));

        $user = Database::fetchOne(
            "SELECT id, first_name FROM users WHERE email = ? LIMIT 1",
            [$email]
        );

        if (!$user) {
            // Don't reveal if email exists
            Response::success([], 200, 'If email exists, reset link will be sent');
            return;
        }

        try {
            // Create reset token (1 hour expiry)
            $resetToken = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', time() + 3600);

            Database::insert('password_reset_tokens', [
                'user_id' => $user['id'],
                'token' => $resetToken,
                'expires_at' => $expiresAt,
                'created_at' => date('Y-m-d H:i:s', time())
            ]);

            // Send email
            $resetLink = $_ENV['FRONTEND_URL'] . '/auth/reset-password?token=' . $resetToken;
            $this->email->sendPasswordReset($email, $user['first_name'], $resetLink);

            Response::success([], 200, 'If email exists, reset link will be sent');
        } catch (\Exception $e) {
            Response::error('Failed to process request', 500);
        }
    }

    /**
     * Reset password with token
     * POST /api/auth/reset-password
     */
    public function resetPassword(): void {
        $data = Request::all();

        if (!Request::has('token') || !Request::has('password')) {
            Response::error('Token and new password required', 400);
            return;
        }

        $token = $data['token'];
        $newPassword = $data['password'];

        // Validate password
        if (strlen($newPassword) < 8) {
            Response::error('Password must be at least 8 characters', 422);
            return;
        }

        // Find token
        $tokenRecord = Database::fetchOne(
            "SELECT user_id, expires_at FROM password_reset_tokens WHERE token = ? AND used_at IS NULL LIMIT 1",
            [$token]
        );

        if (!$tokenRecord) {
            Response::error('Invalid or expired token', 400);
            return;
        }

        if (strtotime($tokenRecord['expires_at']) < time()) {
            Response::error('Token has expired', 400);
            return;
        }

        try {
            Database::beginTransaction();

            // Update password
            $passwordHash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
            Database::update('users', [
                'password_hash' => $passwordHash,
                'password_changed_at' => date('Y-m-d H:i:s', time()),
                'updated_at' => date('Y-m-d H:i:s', time())
            ], "id = ?", [$tokenRecord['user_id']]);

            // Mark token as used
            Database::update('password_reset_tokens', [
                'used_at' => date('Y-m-d H:i:s', time())
            ], "token = ?", [$token]);

            Database::commit();

            Response::success([], 200, 'Password reset successfully');
        } catch (\Exception $e) {
            Database::rollback();
            Response::error('Failed to reset password', 500);
        }
    }

    /**
     * Seed demo users (for development only)
     * POST /api/auth/seed
     */
    public function seed(): void {
        $demoUsers = [
            [
                'email' => 'customer@demo.com',
                'password' => 'customer123',
                'first_name' => 'Demo',
                'last_name' => 'Customer',
                'role' => 'customer'
            ],
            [
                'email' => 'seller@demo.com',
                'password' => 'seller123',
                'first_name' => 'Demo',
                'last_name' => 'Seller',
                'role' => 'seller'
            ],
            [
                'email' => 'provider@demo.com',
                'password' => 'provider123',
                'first_name' => 'Demo',
                'last_name' => 'Provider',
                'role' => 'service_provider'
            ],
            [
                'email' => 'rider@demo.com',
                'password' => 'rider123',
                'first_name' => 'Demo',
                'last_name' => 'Rider',
                'role' => 'delivery_rider'
            ],
            [
                'email' => 'admin@demo.com',
                'password' => 'admin123',
                'first_name' => 'Demo',
                'last_name' => 'Admin',
                'role' => 'admin'
            ]
        ];

        $created = 0;
        $skipped = 0;

        foreach ($demoUsers as $userData) {
            // Check if user already exists
            $existing = Database::fetchOne(
                "SELECT id FROM users WHERE email = ? LIMIT 1",
                [$userData['email']]
            );

            if ($existing) {
                $skipped++;
                continue;
            }

            // Create user
            try {
                $passwordHash = password_hash($userData['password'], PASSWORD_BCRYPT, ['cost' => 12]);
                
                Database::insert('users', [
                    'email' => $userData['email'],
                    'password_hash' => $passwordHash,
                    'first_name' => $userData['first_name'],
                    'last_name' => $userData['last_name'],
                    'role' => $userData['role'],
                    'status' => 'active',
                    'email_verified' => true,
                    'created_at' => date('Y-m-d H:i:s', time()),
                    'updated_at' => date('Y-m-d H:i:s', time())
                ]);
                
                $created++;
            } catch (\Exception $e) {
                error_log('Failed to create demo user ' . $userData['email'] . ': ' . $e->getMessage());
            }
        }

        Response::success([
            'created' => $created,
            'skipped' => $skipped,
            'total' => count($demoUsers)
        ], 200, 'Demo users seeded successfully');
    }

    /**
     * Set HTTP-only secure cookie with JWT token
     */
    private function setTokenCookie(string $token): void {
        $isSecure = $_SERVER['HTTPS'] ?? false;
        $sameSite = 'Lax';
        
        // For development, allow http://localhost
        if (strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') === 0) {
            $isSecure = false;
        }

        setcookie(
            'auth_token',
            $token,
            [
                'expires' => time() + $this->jwtExpiry,
                'path' => '/',
                'domain' => $_SERVER['HTTP_HOST'] ?? 'localhost',
                'secure' => $isSecure,
                'httponly' => true,
                'samesite' => $sameSite
            ]
        );
    }

    /**
     * Clear HTTP-only secure cookie
     */
    private function clearTokenCookie(): void {
        setcookie(
            'auth_token',
            '',
            [
                'expires' => time() - 3600,
                'path' => '/',
                'domain' => $_SERVER['HTTP_HOST'] ?? 'localhost',
                'secure' => strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') === 0 ? false : true,
                'httponly' => true,
                'samesite' => 'Lax'
            ]
        );
    }
}
