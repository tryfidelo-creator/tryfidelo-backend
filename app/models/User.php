<?php

namespace App\Models;

class User extends Model {
    protected string $table = 'users';
    protected array $fillable = [
        'email',
        'phone',
        'first_name',
        'last_name',
        'password',
        'profile_photo',
        'bio',
        'role',
        'is_verified',
        'is_active',
        'created_at',
        'updated_at'
    ];

    public function findByEmail(string $email): ?array {
        return $this->where('email', $email)[0] ?? null;
    }

    public function findByPhone(string $phone): ?array {
        return $this->where('phone', $phone)[0] ?? null;
    }

    public function getByRole(string $role): array {
        return $this->where('role', $role);
    }

    public function getUserStats(int $userId): array {
        $stmt = $this->db->prepare("
            SELECT 
                (SELECT COUNT(*) FROM listings WHERE user_id = :user_id) as total_listings,
                (SELECT COUNT(*) FROM orders WHERE user_id = :user_id) as total_orders,
                (SELECT AVG(rating) FROM reviews WHERE user_id = :user_id) as avg_rating
        ");
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetch() ?? [];
    }
}
