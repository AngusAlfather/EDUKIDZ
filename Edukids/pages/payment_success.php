<?php
// pages/payment_success.php - Payment Success Page

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$payment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($payment_id == 0) {
    header("Location: payment.php");
    exit();
}

$query = "SELECT p.*, c.title as course_title, 
          (SELECT receipt_number FROM payment_receipts WHERE payment_id = p.id) as receipt_number
          FROM payments p 
          LEFT JOIN courses c ON p.course_id = c.id 
          WHERE p.id = $payment_id AND p.user_id = {$_SESSION['user_id']}";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    header("Location: payment.php");
    exit();
}

$payment = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Success - EduKids</title>
    <link rel="stylesheet" href="../main.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f8ff; min-height: 100vh; display: flex; flex-direction: column; }
        .header { background: linear-gradient(135deg, #4CAF50, #2196F3); color: white; padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        .header .logo h1 { font-size: 28px; }
        .header .logo a { text-decoration: none; color: white; }
        nav { display: flex; gap: 10px; flex-wrap: wrap; }
        nav a { color: white; text-decoration: none; padding: 10px 20px; border-radius: 25px; background: rgba(255,255,255,0.15); transition: all 0.3s ease; }
        nav a:hover { background: rgba(255,255,255,0.35); }
        main { flex: 1; max-width: 600px; margin: 0 auto; padding: 40px 20px; width: 100%; display: flex; align-items: center; justify-content: center; }
        .container { background: white; padding: 40px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); text-align: center; }
        .icon { font-size: 80px; color: #4CAF50; }
        h2 { color: #1a237e; margin: 20px 0; }
        .details { background: #f9f9f9; padding: 20px; border-radius: 8px; margin: 20px 0; text-align: left; }
        .details p { margin: 8px 0; }
        .btn { display: inline-block; padding: 10px 25px; border-radius: 25px; text-decoration: none; font-weight: bold; font-size: 14px; border: none; cursor: pointer; }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #555; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: 40px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 10px; font-size: 12px; font-weight: bold; background: #e8f5e9; color: #2e7d32; }
        @media (max-width: 768px) { .container { padding: 20px; } }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo"><a href="../home.php"><h1>📚 EduKids</h1></a></div>
        <nav>
            <a href="../home.php">🏠 Home</a>
            <a href="../pages/courses.php">📖 Courses</a>
            <a href="../pages/view_materials.php">📚 Materials</a>
            <a href="../pages/dashboard.php">📊 Dashboard</a>
            <a href="../pages/payment.php">💳 Payments</a>
            <a href="../pages/messages.php">💬 Messages</a>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="icon">✅</div>
            <h2>Payment Successful!</h2>
            <p>Your payment has been processed successfully.</p>

            <div class="details">
                <p><strong>Transaction ID:</strong> <?php echo htmlspecialchars($payment['transaction_id']); ?></p>
                <p><strong>Receipt Number:</strong> <?php echo htmlspecialchars($payment['receipt_number'] ?? 'N/A'); ?></p>
                <p><strong>Amount:</strong> <?php echo number_format($payment['amount'], 0); ?> TZS</p>
                <p><strong>Payment Method:</strong> <?php echo ucfirst($payment['payment_method']); ?></p>
                <p><strong>Course:</strong> <?php echo htmlspecialchars($payment['course_title'] ?? 'N/A'); ?></p>
                <p><strong>Status:</strong> <span class="badge"><?php echo ucfirst($payment['status']); ?></span></p>
                <p><strong>Date:</strong> <?php echo date('F d, Y h:i A', strtotime($payment['paid_at'] ?? $payment['created_at'])); ?></p>
            </div>

            <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                <a href="payment.php" class="btn btn-primary">💳 Make Another Payment</a>
                <a href="dashboard.php" class="btn btn-back">📊 Dashboard</a>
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