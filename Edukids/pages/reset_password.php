<?php
// pages/reset_password.php - Reset password page

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../config/database.php';

$error = '';
$success = '';
$token = isset($_GET['token']) ? $_GET['token'] : '';
$email = '';

// Verify token
if (!empty($token)) {
    $token_query = "SELECT * FROM password_resets 
                    WHERE token = '$token' 
                    AND expires_at > NOW() 
                    AND used = 0";
    $token_result = mysqli_query($conn, $token_query);
    
    if (mysqli_num_rows($token_result) > 0) {
        $reset = mysqli_fetch_assoc($token_result);
        $email = $reset['email'];
    } else {
        $error = "❌ Invalid or expired reset link. Please request a new one.";
    }
}

// Handle password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($token)) {
    $new_password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if ($new_password !== $confirm_password) {
        $error = "❌ Passwords do not match!";
    } elseif (strlen($new_password) < 6) {
        $error = "❌ Password must be at least 6 characters!";
    } else {
        // Check token again
        $token_query = "SELECT * FROM password_resets 
                        WHERE token = '$token' 
                        AND expires_at > NOW() 
                        AND used = 0";
        $token_result = mysqli_query($conn, $token_query);
        
        if (mysqli_num_rows($token_result) > 0) {
            $reset = mysqli_fetch_assoc($token_result);
            $email = $reset['email'];
            
            // Hash new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update user password
            $update_query = "UPDATE users SET password = '$hashed_password' WHERE email = '$email'";
            
            if (mysqli_query($conn, $update_query)) {
                // Mark token as used
                $update_token = "UPDATE password_resets SET used = 1 WHERE token = '$token'";
                mysqli_query($conn, $update_token);
                
                $success = "✅ Password reset successfully!";
                $success .= "<p style='margin-top: 15px;'><a href='login.php' class='btn btn-primary'>Login Now</a></p>";
            } else {
                $error = "❌ Error resetting password. Please try again.";
            }
        } else {
            $error = "❌ Invalid or expired reset link.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - EduKids</title>
    <link rel="stylesheet" href="../main.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #e8f5e9, #e3f2fd);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .header {
            background: linear-gradient(135deg, #4CAF50, #2196F3);
            color: white;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .header .logo h1 { font-size: 28px; }
        .header .logo p { font-size: 14px; opacity: 0.9; }
        .header .logo a { text-decoration: none; color: white; }
        nav { display: flex; gap: 10px; flex-wrap: wrap; }
        nav a {
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 25px;
            background: rgba(255,255,255,0.15);
            transition: all 0.3s ease;
        }
        nav a:hover { background: rgba(255,255,255,0.35); }
        main { flex: 1; max-width: 500px; margin: 0 auto; padding: 60px 20px; width: 100%; display: flex; align-items: center; justify-content: center; }
        .container { background: white; padding: 40px; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); width: 100%; }
        .container h2 { color: #1a237e; text-align: center; font-size: 28px; margin-bottom: 10px; }
        .container .subtitle { text-align: center; color: #666; margin-bottom: 25px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 5px; }
        .form-group input { width: 100%; padding: 12px 15px; border: 2px solid #ddd; border-radius: 10px; font-size: 16px; box-sizing: border-box; }
        .form-group input:focus { border-color: #4CAF50; outline: none; }
        .btn { display: block; width: 100%; padding: 14px; background: #4CAF50; color: white; border: none; border-radius: 30px; font-size: 18px; font-weight: bold; cursor: pointer; transition: background 0.3s; }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        .btn-secondary { background: #666; color: white; }
        .btn-secondary:hover { background: #555; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .form-footer { text-align: center; margin-top: 20px; }
        .form-footer a { color: #4CAF50; text-decoration: none; }
        .form-footer a:hover { text-decoration: underline; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: auto; }
        .back-link { display: inline-block; margin-top: 15px; color: #2196F3; text-decoration: none; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo">
            <a href="../home.php" style="text-decoration: none; color: white;">
                <h1>📚 EduKids</h1>
                <p>Interactive Learning for Primary Pupils</p>
            </a>
        </div>
        <nav>
            <a href="../home.php">🏠 Home</a>
            <a href="../pages/courses.php">📖 Courses</a>
            <a href="../pages/login.php">🔑 Login</a>
            <a href="../pages/register.php">📝 Register</a>
        </nav>
    </header>

    <main>
        <div class="container">
            <h2>🔐 Reset Password</h2>
            <p class="subtitle">Create a new password for your account.</p>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <?php if (!empty($token) && !$success): ?>
                <form action="" method="POST">
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="password" placeholder="Enter new password" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" name="confirm_password" placeholder="Confirm new password" required>
                    </div>
                    <button type="submit" class="btn">🔒 Reset Password</button>
                </form>
            <?php elseif (empty($token) && !$success): ?>
                <div class="alert alert-error">
                    <p>❌ No reset token provided.</p>
                    <p style="margin-top: 10px;"><a href="forgot_password.php" class="back-link">Request a new reset link</a></p>
                </div>
            <?php endif; ?>

            <div class="form-footer">
                <a href="login.php">← Back to Login</a>
            </div>
        </div>
    </main>

    <footer>
        <p>&copy; 2026 EduKids. All rights reserved. | Built with ❤️ for primary education</p>
    </footer>
</body>
</html>

<?php
if (isset($conn)) {
    mysqli_close($conn);
}
?>