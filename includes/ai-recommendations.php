<?php
/**
 * AI Recommendation Engine v1.0
 * Part of the Ambiance Edge "100 Year Expertise" System
 */

class RecommendationEngine {
    private $pdo;
    private $userId;

    public function __construct($pdo, $userId = null) {
        $this->pdo = $pdo;
        $this->userId = $userId;
    }

    /**
     * Get tailored recommendations using category affinity
     */
    public function getRecommendations($limit = 4) {
        if ($this->userId) {
            return $this->getUserSpecificRecommendations($limit);
        }
        return $this->getGlobalTrending($limit);
    }

    private function getUserSpecificRecommendations($limit) {
        // 1. Analyze user's last orders/views to find preferred category
        $stmt = $this->pdo->prepare("
            SELECT p.category_id, COUNT(*) as weight 
            FROM order_items oi 
            JOIN orders o ON oi.order_id = o.id 
            JOIN products p ON oi.product_id = p.id
            WHERE o.user_id = ?
            GROUP BY p.category_id
            ORDER BY weight DESC LIMIT 1
        ");
        $stmt->execute([$this->userId]);
        $pref = $stmt->fetch();

        if ($pref) {
            // Recommend featured products from the favorite category
            $stmt = $this->pdo->prepare("
                SELECT * FROM products 
                WHERE category_id = ? AND is_available = 1 
                ORDER BY is_featured DESC, created_at DESC LIMIT ?
            ");
            $stmt->execute([$pref['category_id'], $limit]);
            return $stmt->fetchAll();
        }

        return $this->getGlobalTrending($limit);
    }

    private function getGlobalTrending($limit) {
        // Sophisticated fallback: high-rated featured products
        $stmt = $this->pdo->prepare("
            SELECT p.*, COALESCE(AVG(r.rating), 5) as avg_rating 
            FROM products p 
            LEFT JOIN product_reviews r ON p.id = r.product_id 
            WHERE p.is_available = 1 AND p.is_featured = 1
            GROUP BY p.id
            ORDER BY avg_rating DESC, p.created_at DESC LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
}
