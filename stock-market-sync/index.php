<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StockSync | Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&display=swap" rel="stylesheet">
</head>
<body class="login-body">
    <div class="login-container glass-panel">
        <div class="login-header">
            <h2>StockSync Panel</h2>
            <p>Access the Real-Time Engine</p>
        </div>
        <form id="loginForm" class="login-form">
            <div class="input-group">
                <input type="text" id="username" name="username" required placeholder=" ">
                <label for="username">Username or Email</label>
            </div>
            <div class="input-group">
                <input type="password" id="password" name="password" required placeholder=" ">
                <label for="password">Password</label>
            </div>
            <button type="submit" class="btn btn-primary login-btn">Sign In</button>
            <div id="loginError" class="error-msg" style="display: none;"></div>
            
            <p style="text-align: center; margin-top: 15px; font-size: 14px; color: var(--text-secondary);">
                Don't have an account? <a href="register.php" style="color: var(--accent); text-decoration: none;">Sign Up</a>
            </p>
        </form>
    </div>
    <script src="assets/js/login.js"></script>
</body>
</html>
