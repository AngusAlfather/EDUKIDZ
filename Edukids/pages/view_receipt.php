<?php
// pages/view_receipt.php - View Payment Receipt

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

$query = "SELECT p.*, c.title as course_title, u.fullname, u.email,
          (SELECT receipt_number FROM payment_receipts WHERE payment_id = p.id) as receipt_number
          FROM payments p 
          LEFT JOIN courses c ON p.course_id = c.id 
          JOIN users u ON p.user_id = u.id 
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
    <title>Payment Receipt - EduKids</title>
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
        .receipt { background: white; padding: 40px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); width: 100%; }
        .receipt-header { text-align: center; border-bottom: 2px solid #1a237e; padding-bottom: 20px; margin-bottom: 20px; }
        .receipt-header h1 { color: #1a237e; }
        .receipt-header p { color: #666; }
        .receipt-details { margin: 20px 0; }
        .receipt-details p { padding: 8px 0; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; }
        .receipt-details .label { color: #666; }
        .receipt-details .value { font-weight: bold; color: #1a237e; }
        .receipt-footer { text-align: center; margin-top: 20px; padding-top: 20px; border-top: 2px solid #1a237e; }
        .btn { display: inline-block; padding: 10px 25px; border-radius: 25px; text-decoration: none; font-weight: bold; font-size: 14px; border: none; cursor: pointer; }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #555; }
        .btn-print { background: #2196F3; color: white; }
        .btn-print:hover { background: #1976D2; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: 40px; }
        .status-badge { display: inline-block; padding: 3px 12px; border-radius: 12px; font-size: 12px; font-weight: bold; }
        .status-completed { background: #e8f5e9; color: #2e7d32; }
        .status-pending { background: #fff3e0; color: #e65100; }
        .status-failed { background: #ffebee; color: #c62828; }
        @media (max-width: 768px) { .receipt { padding: 20px; } }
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
        <div class="receipt">
            <div class="receipt-header">
                <h1>📚 EduKids</h1>
                <p>Payment Receipt</p>
            </div>

            <div class="receipt-details">
                <p><span class="label">Receipt Number</span><span class="value"><?php echo htmlspecialchars($payment['receipt_number'] ?? 'N/A'); ?></span></p>
                <p><span class="label">Transaction ID</span><span class="value"><?php echo htmlspecialchars($payment['transaction_id']); ?></span></p>
                <p><span class="label">Date</span><span class="value"><?php echo date('F d, Y h:i A', strtotime($payment['paid_at'] ?? $payment['created_at'])); ?></span></p>
                <p><span class="label">Student</span><span class="value"><?php echo htmlspecialchars($payment['fullname']); ?></span></p>
                <p><span class="label">Email</span><span class="value"><?php echo htmlspecialchars($payment['email']); ?></span></p>
                <p><span class="label">Course</span><span class="value"><?php echo htmlspecialchars($payment['course_title'] ?? 'General Payment'); ?></span></p>
                <p><span class="label">Amount</span><span class="value"><?php echo number_format($payment['amount'], 0); ?> TZS</span></p>
                <p><span class="label">Payment Method</span><span class="value"><?php echo ucfirst($payment['payment_method']); ?></span></p>
                <p><span class="label">Payment Type</span><span class="value"><?php echo ucfirst($payment['payment_type'] ?? 'Tuition'); ?></span></p>
                <p><span class="label">Reference Number</span><span class="value"><?php echo htmlspecialchars($payment['reference_number'] ?? 'N/A'); ?></span></p>
                <p><span class="label">Phone Number</span><span class="value"><?php echo htmlspecialchars($payment['phone_number'] ?? 'N/A'); ?></span></p>
                <p><span class="label">Status</span>
                    <span class="value">
                        <span class="status-badge status-<?php echo $payment['status']; ?>">
                            <?php echo ucfirst($payment['status']); ?>
                        </span>
                    </span>
                </p>
            </div>

            <div class="receipt-footer">
                <p><strong>Thank you for your payment!</strong></p>
                <p style="font-size: 12px; color: #999; margin-top: 10px;">
                    This is a computer-generated receipt. No signature required.
                </p>
                <div style="margin-top: 20px; display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                    <a href="javascript:window.print()" class="btn btn-print">🖨️ Print</a>
                    <a href="payment.php" class="btn btn-primary">💳 Payments</a>
                    <a href="dashboard.php" class="btn btn-back">📊 Dashboard</a>
                </div>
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