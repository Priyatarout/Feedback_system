<?php
require_once 'config.php';
require_once 'User.php';
require_once 'Feedback.php';

header('Content-Type: application/json');

// Require login for all AJAX operations
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit();
}

$action = $_POST['action'] ?? '';
$feedback = new Feedback();
$user = new User();

switch ($action) {
    case 'submit_feedback':
        $rating = (int)($_POST['rating'] ?? 0);
        $comment = sanitizeInput($_POST['comment'] ?? '');
        
        if ($rating >= 1 && $rating <= 5 && !empty($comment)) {
            $result = $feedback->addFeedback($_SESSION['user_id'], $rating, $comment);
            
            if ($result['success']) {
                // Get the newly added feedback with user info
                $userFeedback = $feedback->getUserFeedback($_SESSION['user_id'], 1);
                $currentUser = getCurrentUser();
                
                if (!empty($userFeedback)) {
                    $newFeedback = $userFeedback[0];
                    $result['feedback_html'] = generateFeedbackHTML($newFeedback, $currentUser);
                }
            }
            
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid rating or empty comment']);
        }
        break;
        
    case 'load_more_feedback':
        $page = (int)($_POST['page'] ?? 1);
        $limit = 5;
        $offset = ($page - 1) * $limit;
        
        $feedbackList = $feedback->getAllFeedback($limit, $offset);
        $html = '';
        
        foreach ($feedbackList as $item) {
            $html .= generateFeedbackHTML($item);
        }
        
        echo json_encode([
            'success' => true,
            'html' => $html,
            'has_more' => count($feedbackList) === $limit
        ]);
        break;
        
    case 'delete_feedback':
        $feedbackId = (int)($_POST['feedback_id'] ?? 0);
        $result = $feedback->deleteFeedback($feedbackId, $_SESSION['user_id']);
        echo json_encode($result);
        break;
        
    case 'update_feedback':
        $feedbackId = (int)($_POST['feedback_id'] ?? 0);
        $rating = (int)($_POST['rating'] ?? 0);
        $comment = sanitizeInput($_POST['comment'] ?? '');
        
        if ($rating >= 1 && $rating <= 5 && !empty($comment)) {
            $result = $feedback->updateFeedback($feedbackId, $_SESSION['user_id'], $rating, $comment);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid rating or empty comment']);
        }
        break;
        
    case 'get_feedback_stats':
        $stats = $feedback->getFeedbackStats();
        echo json_encode(['success' => true, 'stats' => $stats]);
        break;
        
    case 'search_feedback':
        $searchTerm = sanitizeInput($_POST['search_term'] ?? '');
        $page = (int)($_POST['page'] ?? 1);
        $limit = 5;
        $offset = ($page - 1) * $limit;
        
        if (!empty($searchTerm)) {
            $results = $feedback->searchFeedback($searchTerm, $limit, $offset);
            $html = '';
            
            foreach ($results as $item) {
                $html .= generateFeedbackHTML($item);
            }
            
            echo json_encode([
                'success' => true,
                'html' => $html,
                'count' => count($results)
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Search term required']);
        }
        break;
        
    case 'update_profile':
        $fullName = sanitizeInput($_POST['full_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        
        if (!empty($fullName) && !empty($email) && validateEmail($email)) {
            $result = $user->updateProfile($_SESSION['user_id'], $fullName, $email);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid input data']);
        }
        break;
        
    case 'change_password':
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        
        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            echo json_encode(['success' => false, 'message' => 'All password fields are required']);
        } elseif ($newPassword !== $confirmPassword) {
            echo json_encode(['success' => false, 'message' => 'New passwords do not match']);
        } elseif (strlen($newPassword) < 6) {
            echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters long']);
        } else {
            $result = $user->changePassword($_SESSION['user_id'], $currentPassword, $newPassword);
            echo json_encode($result);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function generateFeedbackHTML($item, $currentUser = null) {
    $isOwn = $currentUser && $currentUser['id'] == $item['user_id'];
    $editControls = $isOwn ? '<div class="feedback-controls">
        <button class="btn-edit" data-id="' . $item['id'] . '">Edit</button>
        <button class="btn-delete" data-id="' . $item['id'] . '">Delete</button>
    </div>' : '';
    
    $avatar = strtoupper(substr($item['full_name'], 0, 1));
    $stars = '';
    for ($i = 1; $i <= 5; $i++) {
        $stars .= '<span class="feedback-star' . ($i <= $item['rating'] ? ' active' : '') . '">★</span>';
    }
    
    $date = date('M j, Y \a\t g:i A', strtotime($item['created_at']));
    
    return "
    <div class='feedback-item' data-id='{$item['id']}'>
        <div class='feedback-header'>
            <div class='feedback-user'>
                <div class='feedback-avatar'>{$avatar}</div>
                <span class='feedback-username'>" . htmlspecialchars($item['full_name']) . "</span>
            </div>
            <div class='feedback-rating'>{$stars}</div>
        </div>
        <div class='feedback-comment'>" . htmlspecialchars($item['comment']) . "</div>
        <div class='feedback-footer'>
            <div class='feedback-date'>{$date}</div>
            {$editControls}
        </div>
    </div>";
}
?>