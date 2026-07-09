<?php
// pages/payment.php - Payment Processing Page

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';
$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;

// Get course details
$course = null;
if ($course_id > 0) {
    $course_query = "SELECT * FROM courses WHERE id = $course_id";
    $course_result = mysqli_query($conn, $course_query);
    $course = mysqli_fetch_assoc($course_result);
}

// Get course fees (FIXED: course_fees instead of course_foes)
$fee_query = "SELECT * FROM course_fees WHERE course_id = " . ($course_id > 0 ? $course_id : 0) . " AND is_active = 1";
$fee_result = mysqli_query($conn, $fee_query);
$fee = mysqli_fetch_assoc($fee_result);

// Get payment methods
$methods_query = "SELECT * FROM payment_methods WHERE is_active = 1";
$methods_result = mysqli_query($conn, $methods_query);

// Get payment settings
$settings_query = "SELECT * FROM payment_settings";
$settings_result = mysqli_query($conn, $settings_query);
$settings = [];
while ($row = mysqli_fetch_assoc($settings_result)) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Process Payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_payment'])) {
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    $phone_number = mysqli_real_escape_string($conn, $_POST['phone_number']);
    $amount = (float)$_POST['amount'];
    $course_id = (int)$_POST['course_id'];
    $payment_type = mysqli_real_escape_string($conn, $_POST['payment_type'] ?? 'tuition');
    
    // Generate transaction ID
    $transaction_id = 'TXN-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    $reference_number = 'REF-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    // Insert payment record
    $query = "INSERT INTO payments (user_id, course_id, transaction_id, amount, payment_method, payment_type, status, reference_number, phone_number) 
              VALUES ($user_id, $course_id, '$transaction_id', $amount, '$payment_method', '$payment_type', 'pending', '$reference_number', '$phone_number')";
    
    if (mysqli_query($conn, $query)) {
        $payment_id = mysqli_insert_id($conn);
        
        // Log transaction
        $log_query = "INSERT INTO transaction_logs (transaction_id, action, request_data, status, ip_address) 
                      VALUES ('$transaction_id', 'initiate_payment', JSON_OBJECT('user_id', $user_id, 'amount', $amount, 'method', '$payment_method'), 'pending', '{$_SERVER['REMOTE_ADDR']}')";
        mysqli_query($conn, $log_query);
        
        $success = "✅ Payment initiated successfully! Transaction ID: $transaction_id";
        
        // In production, integrate with payment gateway here
        // For demo, we'll simulate payment completion
        $update_query = "UPDATE payments SET status = 'completed', paid_at = NOW() WHERE id = $payment_id";
        mysqli_query($conn, $update_query);
        
        // Generate receipt
        $receipt_number = 'RCP-' . date('Ymd') . '-' . str_pad($payment_id, 4, '0', STR_PAD_LEFT);
        $receipt_query = "INSERT INTO payment_receipts (payment_id, receipt_number) VALUES ($payment_id, '$receipt_number')";
        mysqli_query($conn, $receipt_query);
        
        header("Location: payment_success.php?id=$payment_id");
        exit();
    } else {
        $error = "❌ Error processing payment: " . mysqli_error($conn);
    }
}

// Get user's payment history
$history_query = "SELECT p.*, c.title as course_title, 
                  (SELECT receipt_number FROM payment_receipts WHERE payment_id = p.id) as receipt_number
                  FROM payments p 
                  LEFT JOIN courses c ON p.course_id = c.id 
                  WHERE p.user_id = $user_id 
                  ORDER BY p.created_at DESC LIMIT 10";
$history_result = mysqli_query($conn, $history_query);

// Get user's total payments
$total_query = "SELECT SUM(amount) as total FROM payments WHERE user_id = $user_id AND status = 'completed'";
$total_result = mysqli_query($conn, $total_query);
$total_paid = mysqli_fetch_assoc($total_result)['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - EduKids</title>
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
        main { flex: 1; max-width: 1200px; margin: 0 auto; padding: 40px 20px; width: 100%; }
        .container { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .top-bar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 20px; }
        .top-bar h2 { color: #1a237e; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 5px; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 2px solid #ddd; border-radius: 8px; font-size: 14px; box-sizing: border-box; }
        .form-group input:focus, .form-group select:focus { border-color: #4CAF50; outline: none; }
        .btn { display: inline-block; padding: 10px 25px; border-radius: 25px; text-decoration: none; font-weight: bold; font-size: 14px; border: none; cursor: pointer; transition: all 0.3s; }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #555; }
        .payment-card { background: #f9f9f9; padding: 15px; border-radius: 8px; margin-bottom: 10px; border-left: 4px solid #4CAF50; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        .payment-card .amount { font-size: 18px; font-weight: bold; color: #1a237e; }
        .payment-card .status { padding: 3px 12px; border-radius: 12px; font-size: 12px; font-weight: bold; }
        .status-completed { background: #e8f5e9; color: #2e7d32; }
        .status-pending { background: #fff3e0; color: #e65100; }
        .status-failed { background: #ffebee; color: #c62828; }
        .total-box { background: #1a237e; color: white; padding: 20px; border-radius: 10px; text-align: center; }
        .total-box .amount { font-size: 36px; font-weight: bold; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: 40px; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        .alert-info { background: #e3f2fd; color: #1a237e; border: 1px solid #90caf9; }
        .course-info { background: #e3f2fd; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .receipt-link { color: #2196F3; text-decoration: none; }
        .receipt-link:hover { text-decoration: underline; }
        @media (max-width: 768px) { .grid-2 { grid-template-columns: 1fr; } }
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
            <div class="top-bar">
                <h2>💳 Payments</h2>
                <a href="dashboard.php" class="btn btn-back">⬅️ Back</a>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <div class="grid-2">
                <!-- Payment Form -->
                <div>
                    <h3>📤 Make Payment</h3>
                    
                    <?php if ($course): ?>
                        <div class="course-info">
                            <h4><?php echo htmlspecialchars($course['title']); ?></h4>
                            <p><?php echo htmlspecialchars($course['description']); ?></p>
                            <p><strong>Amount:</strong> <?php echo number_format($fee['fee_amount'] ?? 50000, 0); ?> TZS</p>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST">
                        <?php if ($course): ?>
                            <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                            <input type="hidden" name="amount" value="<?php echo $fee['fee_amount'] ?? 50000; ?>">
                            <input type="hidden" name="payment_type" value="tuition">
                        <?php else: ?>
                            <div class="form-group">
                                <label>Payment Type</label>
                                <select name="payment_type">
                                    <option value="tuition">Tuition Fee</option>
                                    <option value="registration">Registration Fee</option>
                                    <option value="material">Learning Materials</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Amount (TZS)</label>
                                <input type="number" name="amount" placeholder="Enter amount" required>
                            </div>
                            <div class="form-group">
                                <label>Course (Optional)</label>
                                <select name="course_id">
                                    <option value="0">Select Course</option>
                                    <?php 
                                    $courses_query = "SELECT * FROM courses ORDER BY title";
                                    $courses_result = mysqli_query($conn, $courses_query);
                                    while ($c = mysqli_fetch_assoc($courses_result)): 
                                    ?>
                                        <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['title']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="form-group">
                            <label>Payment Method</label>
                            <select name="payment_method" required>
                                <option value="">Select Method</option>
                                <?php while ($method = mysqli_fetch_assoc($methods_result)): ?>
                                    <option value="<?php echo $method['code']; ?>">
                                        <?php echo $method['icon']; ?> <?php echo $method['name']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Phone Number (for mobile money)</label>
                            <input type="text" name="phone_number" placeholder="e.g., 0712345678">
                        </div>

                        <button type="submit" name="process_payment" class="btn btn-primary">💳 Pay Now</button>
                    </form>

                    <div class="alert alert-info" style="margin-top: 15px;">
                        <strong>ℹ️ Demo Mode:</strong> This is a simulation. No actual money will be charged.
                    </div>
                </div>

                <!-- Payment Summary -->
                <div>
                    <div class="total-box">
                        <p>Total Paid</p>
                        <div class="amount"><?php echo number_format($total_paid, 0); ?> TZS</div>
                    </div>

                    <h3 style="margin-top: 20px;">📋 Recent Payments</h3>
                    <?php if (mysqli_num_rows($history_result) > 0): ?>
                        <?php while ($payment = mysqli_fetch_assoc($history_result)): ?>
                            <div class="payment-card">
                                <div>
                                    <p><strong><?php echo htmlspecialchars($payment['payment_method']); ?></strong></p>
                                    <p style="font-size: 13px; color: #666;">
                                        <?php echo $payment['course_title'] ? htmlspecialchars($payment['course_title']) : 'General Payment'; ?>
                                    </p>
                                    <p style="font-size: 12px; color: #999;">
                                        <?php echo date('M d, Y', strtotime($payment['created_at'])); ?>
                                        <?php if ($payment['receipt_number']): ?>
                                            | <a href="view_receipt.php?id=<?php echo $payment['id']; ?>" class="receipt-link">📄 Receipt</a>
                                        <?php endif; ?>
                                    </p>
                                </div>
                                <div style="text-align: right;">
                                    <div class="amount"><?php echo number_format($payment['amount'], 0); ?> TZS</div>
                                    <span class="status status-<?php echo $payment['status']; ?>">
                                        <?php echo ucfirst($payment['status']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p>No payment history found.</p>
                    <?php endif; ?>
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