<?php
require_once 'config.php';

class Feedback {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function addFeedback($userId, $rating, $comment) {
        try {
            $stmt = $this->db->prepare("INSERT INTO feedback (user_id, rating, comment, created_at) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$userId, $rating, $comment]);
            
            return ['success' => true, 'message' => 'Feedback submitted successfully'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Failed to submit feedback: ' . $e->getMessage()];
        }
    }
    
    public function getAllFeedback($limit = 10, $offset = 0) {
        try {
            $stmt = $this->db->prepare("
                SELECT f.id, f.user_id, f.rating, f.comment, f.created_at, 
                       u.username, u.full_name, u.profile_image
                FROM feedback f 
                JOIN users u ON f.user_id = u.id 
                WHERE u.is_active = 1
                ORDER BY f.created_at DESC 
                LIMIT ? OFFSET ?
            ");
            $stmt->execute([$limit, $offset]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }
    
    public function getUserFeedback($userId, $limit = 10, $offset = 0) {
        try {
            $stmt = $this->db->prepare("
                SELECT f.id, f.user_id, f.rating, f.comment, f.created_at,
                       u.username, u.full_name, u.profile_image
                FROM feedback f 
                JOIN users u ON f.user_id = u.id 
                WHERE f.user_id = ? AND u.is_active = 1
                ORDER BY f.created_at DESC 
                LIMIT ? OFFSET ?
            ");
            $stmt->execute([$userId, $limit, $offset]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }
    
    public function getFeedbackById($feedbackId) {
        try {
            $stmt = $this->db->prepare("
                SELECT f.id, f.user_id, f.rating, f.comment, f.created_at,
                       u.username, u.full_name, u.profile_image
                FROM feedback f 
                JOIN users u ON f.user_id = u.id 
                WHERE f.id = ? AND u.is_active = 1
            ");
            $stmt->execute([$feedbackId]);
            return $stmt->fetch();
        } catch (Exception $e) {
            return null;
        }
    }
    
    public function updateFeedback($feedbackId, $userId, $rating, $comment) {
        try {
            $stmt = $this->db->prepare("UPDATE feedback SET rating = ?, comment = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$rating, $comment, $feedbackId, $userId]);
            
            if ($stmt->rowCount() > 0) {
                return ['success' => true, 'message' => 'Feedback updated successfully'];
            } else {
                return ['success' => false, 'message' => 'No changes made or unauthorized'];
            }
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Failed to update feedback: ' . $e->getMessage()];
        }
    }
    
    public function deleteFeedback($feedbackId, $userId) {
        try {
            $stmt = $this->db->prepare("DELETE FROM feedback WHERE id = ? AND user_id = ?");
            $stmt->execute([$feedbackId, $userId]);
            
            if ($stmt->rowCount() > 0) {
                return ['success' => true, 'message' => 'Feedback deleted successfully'];
            } else {
                return ['success' => false, 'message' => 'Feedback not found or unauthorized'];
            }
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Failed to delete feedback: ' . $e->getMessage()];
        }
    }
    
    public function getFeedbackStats() {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    COUNT(*) as total_feedback,
                    AVG(rating) as average_rating,
                    SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
                    COUNT(DISTINCT user_id) as total_users
                FROM feedback f
                JOIN users u ON f.user_id = u.id
                WHERE u.is_active = 1
            ");
            $stmt->execute();
            return $stmt->fetch();
        } catch (Exception $e) {
            return null;
        }
    }
    
    public function getTotalFeedbackCount() {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM feedback f JOIN users u ON f.user_id = u.id WHERE u.is_active = 1");
            $stmt->execute();
            $result = $stmt->fetch();
            return $result['total'];
        } catch (Exception $e) {
            return 0;
        }
    }
    
    public function searchFeedback($searchTerm, $limit = 10, $offset = 0) {
        try {
            $searchTerm = '%' . $searchTerm . '%';
            $stmt = $this->db->prepare("
                SELECT f.id, f.user_id, f.rating, f.comment, f.created_at,
                       u.username, u.full_name, u.profile_image
                FROM feedback f 
                JOIN users u ON f.user_id = u.id 
                WHERE (f.comment LIKE ? OR u.username LIKE ? OR u.full_name LIKE ?) 
                AND u.is_active = 1
                ORDER BY f.created_at DESC 
                LIMIT ? OFFSET ?
            ");
            $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $limit, $offset]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }
}
?>