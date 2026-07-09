<?php
// pages/forgot_password.php - Forgot password page

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    
    // Check if email exists
    $check_query = "SELECT * FROM users WHERE email = '$email'";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        // Generate unique token
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Save token to database
        $insert_query = "INSERT INTO password_resets (email, token, expires_at) 
                         VALUES ('$email', '$token', '$expires_at')";
        
        if (mysqli_query($conn, $insert_query)) {
            // In production, send email with reset link
            // For demo, we'll show the reset link
            $reset_link = "http://localhost/Edukids/pages/reset_password.php?token=" . $token;
            $success = "✅ Password reset link generated! <br><br>";
            $success .= "<strong>For testing purposes, click the link below:</strong><br>";
            $success .= "<a href='$reset_link' class='reset-link'>$reset_link</a><br><br>";
            $success .= "<small>Note: In production, this link would be sent to your email.</small>";
        } else {
            $error = "❌ Error generating reset link. Please try again.";
        }
    } else {
        $error = "❌ Email address not found in our system.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - EduKids</title>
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
        .btn:hover { background: #388E3C; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .reset-link { color: #4CAF50; font-weight: bold; word-break: break-all; }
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
            <h2>🔑 Forgot Password</h2>
            <p class="subtitle">Enter your email to reset your password.</p>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <?php if (!$success): ?>
                <form action="" method="POST">
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" placeholder="Enter your registered email" required>
                    </div>
                    <button type="submit" class="btn">📧 Send Reset Link</button>
                </form>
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