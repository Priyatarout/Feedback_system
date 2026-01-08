<?php
require_once 'config.php';
require_once 'User.php';
require_once 'Feedback.php';

requireLogin();

$user = new User();
$feedback = new Feedback();
$currentUser = getCurrentUser();
$flashMessage = getFlashMessage();

// Handle profile updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $fullName = sanitizeInput($_POST['full_name']);
        $email = sanitizeInput($_POST['email']);
        
        if (!empty($fullName) && !empty($email) && validateEmail($email)) {
            $result = $user->updateProfile($_SESSION['user_id'], $fullName, $email);
            setMessage($result['message'], $result['success'] ? 'success' : 'error');
        } else {
            setMessage('Please provide valid information', 'error');
        }
        header('Location: profile.php');
        exit();
    }
    
    if (isset($_POST['change_password'])) {
        $currentPassword = $_POST['current_password'];
        $newPassword = $_POST['new_password'];
        $confirmPassword = $_POST['confirm_password'];
        
        if ($newPassword !== $confirmPassword) {
            setMessage('New passwords do not match', 'error');
        } elseif (strlen($newPassword) < 6) {
            setMessage('New password must be at least 6 characters long', 'error');
        } else {
            $result = $user->changePassword($_SESSION['user_id'], $currentPassword, $newPassword);
            setMessage($result['message'], $result['success'] ? 'success' : 'error');
        }
        header('Location: profile.php');
        exit();
    }
}

// Get user's feedback
$userFeedback = $feedback->getUserFeedback($_SESSION['user_id'], 10);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Feedback System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }
        
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 15px 0;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 1.5rem;
            font-weight: bold;
            color: #667eea;
        }
        
        .nav-links {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .nav-links a {
            color: #333;
            text-decoration: none;
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .nav-links a:hover {
            background: #667eea;
            color: white;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }
        
        .profile-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .profile-header h1 {
            color: #333;
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .profile-avatar-large {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            font-weight: bold;
            margin: 0 auto 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        
        .profile-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        
        .profile-section {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }
        
        .section-title {
            color: #333;
            font-size: 1.5rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section-icon {
            width: 30px;
            height: 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            color: #333;
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            width: 100%;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .my-feedback {
            grid-column: 1 / -1;
        }
        
        .feedback-item {
            background: #f8f9ff;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
            position: relative;
        }
        
        .feedback-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        
        .feedback-rating {
            display: flex;
            gap: 2px;
        }
        
        .feedback-star {
            color: #ffc107;
            font-size: 1rem;
        }
        
        .feedback-comment {
            color: #555;
            line-height: 1.6;
            margin-bottom: 10px;
        }
        
        .feedback-date {
            color: #888;
            font-size: 0.8rem;
        }
        
        .feedback-controls {
            position: absolute;
            top: 15px;
            right: 15px;
            display: flex;
            gap: 10px;
        }
        
        .btn-edit, .btn-delete {
            padding: 5px 10px;
            border: none;
            border-radius: 5px;
            font-size: 0.8rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-edit {
            background: #17a2b8;
            color: white;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        
        .btn-edit:hover, .btn-delete:hover {
            transform: translateY(-1px);
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.2);
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #666;
        }
        
        .empty-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #ddd;
        }
        
        .password-requirements {
            font-size: 0.8rem;
            color: #666;
            margin-top: 5px;
        }
        
        .tabs {
            display: flex;
            border-bottom: 2px solid #e1e5e9;
            margin-bottom: 20px;
        }
        
        .tab {
            padding: 10px 20px;
            background: none;
            border: none;
            cursor: pointer;
            color: #666;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .tab.active {
            color: #667eea;
            border-bottom: 2px solid #667eea;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        @media (max-width: 768px) {
            .profile-content {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .container {
                padding: 20px 15px;
            }
            
            .profile-header h1 {
                font-size: 2rem;
            }
            
            .profile-avatar-large {
                width: 80px;
                height: 80px;
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">FeedbackHub</div>
            <div class="nav-links">
                <a href="index.php">Dashboard</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="profile-header">
            <div class="profile-avatar-large">
                <?php echo strtoupper(substr($currentUser['full_name'], 0, 1)); ?>
            </div>
            <h1><?php echo htmlspecialchars($currentUser['full_name']); ?></h1>
            <p>Member since <?php echo date('F Y', strtotime($currentUser['created_at'])); ?></p>
        </div>

        <?php if ($flashMessage): ?>
            <div class="alert alert-<?php echo $flashMessage['type']; ?>">
                <?php echo htmlspecialchars($flashMessage['text']); ?>
            </div>
        <?php endif; ?>

        <div class="profile-content">
            <div class="profile-section">
                <h2 class="section-title">
                    <div class="section-icon">👤</div>
                    Profile Information
                </h2>
                
                <div class="tabs">
                    <button class="tab active" data-tab="profile-info">Basic Info</button>
                    <button class="tab" data-tab="change-password">Password</button>
                </div>
                
                <div class="tab-content active" id="profile-info">
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="full_name">Full Name</label>
                            <input type="text" id="full_name" name="full_name" 
                                   value="<?php echo htmlspecialchars($currentUser['full_name']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($currentUser['email']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" 
                                   value="<?php echo htmlspecialchars($currentUser['username']); ?>" readonly>
                        </div>
                        
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            Update Profile
                        </button>
                    </form>
                </div>
                
                <div class="tab-content" id="change-password">
                    <form method="POST" action="">
                        <div class="form-group">
                            <label for="current_password">Current Password</label>
                            <input type="password" id="current_password" name="current_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" required>
                            <div class="password-requirements">
                                Password must be at least 6 characters long
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                        </div>
                        
                        <button type="submit" name="change_password" class="btn btn-primary">
                            Change Password
                        </button>
                    </form>
                </div>
            </div>

            <div class="profile-section">
                <h2 class="section-title">
                    <div class="section-icon">📊</div>
                    Profile Statistics
                </h2>
                
                <div class="stats-list">
                    <div class="stat-item">
                        <strong><?php echo count($userFeedback); ?></strong>
                        <span>Total Reviews</span>
                    </div>
                    
                    <?php if (!empty($userFeedback)): ?>
                        <?php $avgRating = array_sum(array_column($userFeedback, 'rating')) / count($userFeedback); ?>
                        <div class="stat-item">
                            <strong><?php echo number_format($avgRating, 1); ?></strong>
                            <span>Average Rating</span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="stat-item">
                        <strong><?php echo date('M j, Y', strtotime($currentUser['created_at'])); ?></strong>
                        <span>Member Since</span>
                    </div>
                </div>
            </div>

            <div class="profile-section my-feedback">
                <h2 class="section-title">
                    <div class="section-icon">💬</div>
                    My Feedback History
                </h2>
                
                <?php if (empty($userFeedback)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">📝</div>
                        <p>You haven't submitted any feedback yet.</p>
                        <a href="index.php" class="btn btn-primary" style="margin-top: 15px; width: auto;">
                            Submit Your First Feedback
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($userFeedback as $item): ?>
                        <div class="feedback-item" data-id="<?php echo $item['id']; ?>">
                            <div class="feedback-controls">
                                <button class="btn-edit" onclick="editFeedback(<?php echo $item['id']; ?>)">Edit</button>
                                <button class="btn-delete" onclick="deleteFeedback(<?php echo $item['id']; ?>)">Delete</button>
                            </div>
                            
                            <div class="feedback-header">
                                <div class="feedback-rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <span class="feedback-star <?php echo $i <= $item['rating'] ? 'active' : ''; ?>">★</span>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            
                            <div class="feedback-comment">
                                <?php echo htmlspecialchars($item['comment']); ?>
                            </div>
                            
                            <div class="feedback-date">
                                <?php echo date('M j, Y \a\t g:i A', strtotime($item['created_at'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Tab switching
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', function() {
                const targetTab = this.dataset.tab;
                
                // Remove active class from all tabs and content
                document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                
                // Add active class to clicked tab and corresponding content
                this.classList.add('active');
                document.getElementById(targetTab).classList.add('active');
            });
        });

        // Password confirmation validation
        const newPassword = document.getElementById('new_password');
        const confirmPassword = document.getElementById('confirm_password');

        function validatePasswordMatch() {
            if (newPassword.value !== confirmPassword.value) {
                confirmPassword.setCustomValidity('Passwords do not match');
            } else {
                confirmPassword.setCustomValidity('');
            }
        }

        newPassword.addEventListener('input', validatePasswordMatch);
        confirmPassword.addEventListener('input', validatePasswordMatch);

        // Feedback management functions
        function editFeedback(feedbackId) {
            // You can implement a modal or redirect to edit page
            alert('Edit functionality can be implemented with a modal or separate page');
        }

        function deleteFeedback(feedbackId) {
            if (confirm('Are you sure you want to delete this feedback?')) {
                // AJAX request to delete feedback
                fetch('ajax_handler.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=delete_feedback&feedback_id=${feedbackId}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Remove the feedback item from the page
                        const feedbackItem = document.querySelector(`[data-id="${feedbackId}"]`);
                        feedbackItem.style.transition = 'all 0.3s ease';
                        feedbackItem.style.opacity = '0';
                        feedbackItem.style.transform = 'translateX(-100%)';
                        
                        setTimeout(() => {
                            feedbackItem.remove();
                            
                            // Check if no feedback items left
                            const remainingItems = document.querySelectorAll('.feedback-item');
                            if (remainingItems.length === 0) {
                                location.reload(); // Reload to show empty state
                            }
                        }, 300);
                        
                        // Show success message
                        showAlert(data.message, 'success');
                    } else {
                        showAlert(data.message, 'error');
                    }
                })
                .catch(error => {
                    showAlert('An error occurred while deleting feedback', 'error');
                });
            }
        }

        function showAlert(message, type) {
            const alert = document.createElement('div');
            alert.className = `alert alert-${type}`;
            alert.textContent = message;
            
            const container = document.querySelector('.container');
            container.insertBefore(alert, container.firstChild);
            
            // Auto-hide after 3 seconds
            setTimeout(() => {
                alert.style.transition = 'all 0.3s ease';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            }, 3000);
        }

        // Add smooth animations to form inputs
        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('focus', function() {
                this.style.transform = 'scale(1.02)';
            });
            
            input.addEventListener('blur', function() {
                this.style.transform = 'scale(1)';
            });
        });
    </script>
</body>
</html>