<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StockSync | Change Password</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&display=swap" rel="stylesheet">
</head>
<body class="login-body">
    <div class="login-container glass-panel">
        <div class="login-header">
            <h2>Account Security</h2>
            <p>Change your password</p>
        </div>
        <form id="changePasswordForm" class="login-form">
            <div class="input-group">
                <input type="password" id="current_password" name="current_password" required placeholder=" ">
                <label for="current_password">Current Password</label>
            </div>
            <div class="input-group">
                <input type="password" id="new_password" name="new_password" required placeholder=" ">
                <label for="new_password">New Password</label>
            </div>
            <button type="submit" class="btn btn-primary login-btn">Update Password</button>
            <div id="changeError" class="error-msg" style="display: none;"></div>
            
            <p style="text-align: center; margin-top: 15px; font-size: 14px;">
                <a href="dashboard.php" style="color: var(--text-secondary); text-decoration: none;">&larr; Back to Dashboard</a>
            </p>
        </form>
    </div>
    <script src="assets/js/change_password.js"></script>
</body>
</html>
