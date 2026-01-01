<?php

namespace App\Controllers;

use App\Config\Database;
use App\Utils\Request;
use App\Utils\Response;
use App\Utils\JWT;

class UserController {
    private string $jwtSecret;

    public function __construct() {
        $this->jwtSecret = $_ENV['JWT_SECRET'] ?? 'your_jwt_secret_key_here';
    }

    /**
     * Get authenticated user's profile
     * GET /api/user/profile
     */
    public function getProfile(): void {
        $token = Request::bearerToken();

        if (!$token) {
            Response::unauthorized('Token required');
            return;
        }

        try {
            $payload = JWT::decode($token, $this->jwtSecret);

            if (!$payload || !isset($payload['user_id'])) {
                Response::unauthorized('Invalid token');
                return;
            }

            $user = Database::fetchOne(
                "SELECT id, email, first_name, last_name, phone_number, role, profile_image_url, bio, address, city, state, country, postal_code, email_verified, created_at FROM users WHERE id = ?",
                [$payload['user_id']]
            );

            if (!$user) {
                Response::error('User not found', 404);
                return;
            }

            Response::success($user, 200, 'Profile retrieved successfully');
        } catch (\Exception $e) {
            Response::unauthorized('Invalid token');
        }
    }

    /**
     * Update user profile
     * PATCH /api/user/profile
     */
    public function updateProfile(): void {
        $token = Request::bearerToken();

        if (!$token) {
            Response::unauthorized('Token required');
            return;
        }

        try {
            $payload = JWT::decode($token, $this->jwtSecret);

            if (!$payload || !isset($payload['user_id'])) {
                Response::unauthorized('Invalid token');
                return;
            }

            $data = Request::all();
            $allowedFields = ['first_name', 'last_name', 'phone_number', 'profile_image_url', 'bio', 'address', 'city', 'state', 'country', 'postal_code'];
            
            $updateData = [];
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $updateData[$field] = $data[$field];
                }
            }

            if (empty($updateData)) {
                Response::error('No fields to update', 400);
                return;
            }

            $updateData['updated_at'] = date('Y-m-d H:i:s', time());

            Database::update('users', $updateData, "id = ?", [$payload['user_id']]);

            $user = Database::fetchOne(
                "SELECT id, email, first_name, last_name, phone_number, role, profile_image_url, bio, address, city, state, country, postal_code, email_verified FROM users WHERE id = ?",
                [$payload['user_id']]
            );

            Response::success($user, 200, 'Profile updated successfully');
        } catch (\Exception $e) {
            Response::unauthorized('Invalid token');
        }
    }

    /**
     * Change user password
     * PATCH /api/user/password
     */
    public function changePassword(): void {
        $token = Request::bearerToken();

        if (!$token) {
            Response::unauthorized('Token required');
            return;
        }

        try {
            $payload = JWT::decode($token, $this->jwtSecret);

            if (!$payload || !isset($payload['user_id'])) {
                Response::unauthorized('Invalid token');
                return;
            }

            $data = Request::all();

            if (!Request::has('old_password') || !Request::has('new_password')) {
                Response::error('Old and new password required', 400);
                return;
            }

            // Get user
            $user = Database::fetchOne(
                "SELECT password_hash FROM users WHERE id = ?",
                [$payload['user_id']]
            );

            if (!$user) {
                Response::error('User not found', 404);
                return;
            }

            // Verify old password
            if (!password_verify($data['old_password'], $user['password_hash'])) {
                Response::error('Old password is incorrect', 401);
                return;
            }

            // Validate new password
            if (strlen($data['new_password']) < 8) {
                Response::error('New password must be at least 8 characters', 422);
                return;
            }

            // Hash and update
            $newPasswordHash = password_hash($data['new_password'], PASSWORD_BCRYPT, ['cost' => 12]);
            Database::update('users', [
                'password_hash' => $newPasswordHash,
                'password_changed_at' => date('Y-m-d H:i:s', time()),
                'updated_at' => date('Y-m-d H:i:s', time())
            ], "id = ?", [$payload['user_id']]);

            Response::success([], 200, 'Password changed successfully');
        } catch (\Exception $e) {
            Response::unauthorized('Invalid token');
        }
    }

    /**
     * Get user statistics
     * GET /api/user/stats
     */
    public function getStats(): void {
        $token = Request::bearerToken();

        if (!$token) {
            Response::unauthorized('Token required');
            return;
        }

        try {
            $payload = JWT::decode($token, $this->jwtSecret);

            if (!$payload || !isset($payload['user_id'])) {
                Response::unauthorized('Invalid token');
                return;
            }

            $stats = [
                'total_listings' => Database::fetchOne(
                    "SELECT COUNT(*) as count FROM listings WHERE user_id = ? AND deleted_at IS NULL",
                    [$payload['user_id']]
                )['count'] ?? 0,
                'total_bookings' => Database::fetchOne(
                    "SELECT COUNT(*) as count FROM bookings WHERE customer_id = ?",
                    [$payload['user_id']]
                )['count'] ?? 0,
                'total_reviews' => Database::fetchOne(
                    "SELECT COUNT(*) as count FROM reviews WHERE reviewer_id = ?",
                    [$payload['user_id']]
                )['count'] ?? 0,
                'wallet_balance' => Database::fetchOne(
                    "SELECT COALESCE(balance, 0) as balance FROM wallet_accounts WHERE user_id = ?",
                    [$payload['user_id']]
                )['balance'] ?? 0
            ];

            Response::success($stats, 200, 'Statistics retrieved');
        } catch (\Exception $e) {
            Response::unauthorized('Invalid token');
        }
    }

    /**
     * Get user by ID
     * GET /api/users/{id}
     */
    public function getUserById(): void {
        $userId = Request::param('id');

        if (!$userId) {
            Response::error('User ID required', 400);
            return;
        }

        $user = Database::fetchOne(
            "SELECT id, email, first_name, last_name, profile_image_url, bio, role, created_at FROM users WHERE id = ?",
            [$userId]
        );

        if (!$user) {
            Response::error('User not found', 404);
            return;
        }

        Response::success($user, 200, 'User retrieved');
    }
}
