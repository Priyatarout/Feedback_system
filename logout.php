<?php
require_once 'config.php';
require_once 'User.php';

$user = new User();
$result = $user->logout();

// Set success message for login page
setMessage($result['message'], 'success');

// Redirect to login page
header('Location: login.php');
exit();
?>