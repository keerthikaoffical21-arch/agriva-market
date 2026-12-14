<?php
namespace Agriva\Models;

use Agriva\Core\Database;
use Agriva\Core\Auth;
use PDO;

class Review {
    public static function getByProduct(int $productId): array {
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT r.*, u.full_name as customer_name, u.avatar_url
            FROM reviews r
            JOIN customers c ON r.customer_id = c.id
            JOIN users u ON c.user_id = u.id
            WHERE r.product_id = :pid
            ORDER BY r.id DESC
        ");
        $stmt->execute([':pid' => $productId]);
        return $stmt->fetchAll();
    }

    public static function getByFarmer(int $farmerId): array {
        $db = Database::getConnection();

        $stmt = $db->prepare("
            SELECT r.*, u.full_name as customer_name, p.title_en as product_title_en, p.title_ta as product_title_ta
            FROM reviews r
            JOIN customers c ON r.customer_id = c.id
            JOIN users u ON c.user_id = u.id
            LEFT JOIN products p ON r.product_id = p.id
            WHERE r.farmer_id = :fid
            ORDER BY r.id DESC
        ");
        $stmt->execute([':fid' => $farmerId]);
        return $stmt->fetchAll();
    }

    public static function create(int $orderId, int $customerId, int $farmerId, ?int $productId, int $rating, string $commentEn, string $commentTa = ''): array {
        $db = Database::getConnection();

        $stmt = $db->prepare("
            INSERT INTO reviews (order_id, customer_id, farmer_id, product_id, rating, comment_en, comment_ta, is_verified_purchase)
            VALUES (:oid, :cid, :fid, :pid, :rat, :cen, :cta, 1)
        ");
        $stmt->execute([
            ':oid' => $orderId,
            ':cid' => $customerId,
            ':fid' => $farmerId,
            ':pid' => $productId,
            ':rat' => max(1, min(5, $rating)),
            ':cen' => $commentEn,
            ':cta' => $commentTa ?: $commentEn
        ]);

        $reviewId = (int)$db->lastInsertId();

        // Recalculate average farmer rating
        $db->prepare("
            UPDATE farmers 
            SET rating = (SELECT AVG(rating) FROM reviews WHERE farmer_id = :fid_1),
                reviews_count = (SELECT COUNT(*) FROM reviews WHERE farmer_id = :fid_2)
            WHERE id = :fid_3
        ")->execute([':fid_1' => $farmerId, ':fid_2' => $farmerId, ':fid_3' => $farmerId]);

        // Recalculate product rating if applicable
        if ($productId) {
            $db->prepare("
                UPDATE products 
                SET rating = (SELECT AVG(rating) FROM reviews WHERE product_id = :pid_1),
                    reviews_count = (SELECT COUNT(*) FROM reviews WHERE product_id = :pid_2)
                WHERE id = :pid_3
            ")->execute([':pid_1' => $productId, ':pid_2' => $productId, ':pid_3' => $productId]);
        }

        Auth::logAudit(Auth::id(), 'SUBMIT_REVIEW', 'reviews', $reviewId, ['rating' => $rating]);

        return ['success' => true, 'message_en' => 'Thank you for your rating & review!', 'message_ta' => 'உங்கள் மதிப்புரைக்கு மிக்க நன்றி!'];
    }
}
