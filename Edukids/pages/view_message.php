<?php
// view_message.php - View a single message

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$user_id = $_SESSION['user_id'];
$message_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($message_id > 0) {
    // Get message details
    $query = "SELECT m.*, u.fullname as sender_name, u.role as sender_role,
              u2.fullname as receiver_name, u2.role as receiver_role
              FROM messages m 
              JOIN users u ON m.sender_id = u.id 
              JOIN users u2 ON m.receiver_id = u2.id 
              WHERE m.id = $message_id AND (m.sender_id = $user_id OR m.receiver_id = $user_id)";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $message = mysqli_fetch_assoc($result);
        
        // Mark as read if user is receiver
        if ($message['receiver_id'] == $user_id && !$message['is_read']) {
            $update_query = "UPDATE messages SET is_read = 1 WHERE id = $message_id";
            mysqli_query($conn, $update_query);
        }
        ?>
        
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>View Message - EduKids</title>
            <link rel="stylesheet" href="../main.css">
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body {
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    background-color: #f0f8ff;
                    color: #333;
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
                main { flex: 1; max-width: 900px; margin: 0 auto; padding: 40px 20px; width: 100%; }
                .container {
                    background: white;
                    padding: 40px;
                    border-radius: 15px;
                    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
                }
                .message-header {
                    border-bottom: 2px solid #eee;
                    padding-bottom: 20px;
                    margin-bottom: 20px;
                }
                .message-header .subject {
                    color: #1a237e;
                    font-size: 24px;
                    font-weight: 700;
                }
                .message-header .meta {
                    color: #999;
                    font-size: 14px;
                    margin-top: 10px;
                }
                .message-body {
                    background: #f9f9f9;
                    padding: 20px;
                    border-radius: 10px;
                    margin: 20px 0;
                    line-height: 1.8;
                    font-size: 16px;
                }
                .btn {
                    display: inline-block;
                    padding: 10px 25px;
                    border-radius: 25px;
                    text-decoration: none;
                    font-weight: bold;
                    border: none;
                    cursor: pointer;
                    font-size: 14px;
                    transition: all 0.3s ease;
                }
                .btn-primary { background: #4CAF50; color: white; }
                .btn-primary:hover { background: #388E3C; }
                .btn-secondary { background: #2196F3; color: white; }
                .btn-secondary:hover { background: #1976D2; }
                .btn-back { background: #666; color: white; }
                .btn-back:hover { background: #555; }
                footer {
                    background: #1a237e;
                    color: white;
                    text-align: center;
                    padding: 20px;
                    margin-top: 40px;
                }
                .badge {
                    display: inline-block;
                    padding: 3px 12px;
                    border-radius: 12px;
                    font-size: 11px;
                    font-weight: bold;
                }
                .badge-sent { background: #e3f2fd; color: #1a237e; }
                .badge-received { background: #e8f5e9; color: #2e7d32; }
                @media (max-width: 768px) {
                    .container { padding: 20px; }
                }
            </style>
        </head>
        <body>
            <header class="header">
                <div class="logo">
                    <a href="../home.php" style="text-decoration: none; color: white;">
                        <h1>📚 EduKids</h1>
                        <p style="font-size:14px; opacity:0.9;">Interactive Learning Platform</p>
                    </a>
                </div>
                <nav>
                    <a href="../home.php">🏠 Home</a>
                    <a href="../pages/courses.php">📖 Courses</a>
                    <a href="../pages/dashboard.php">📊 Dashboard</a>
                    <a href="../pages/messages.php">💬 Messages</a>
                    <a href="../pages/logout.php">🚪 Logout</a>
                </nav>
            </header>

            <main>
                <div class="container">
                    <div class="message-header">
                        <div class="subject">📧 <?php echo htmlspecialchars($message['subject']); ?></div>
                        <div class="meta">
                            <?php if ($message['sender_id'] == $user_id): ?>
                                <span class="badge badge-sent">📤 Sent</span>
                                To: <strong><?php echo htmlspecialchars($message['receiver_name']); ?></strong>
                                (<?php echo ucfirst($message['receiver_role']); ?>)
                            <?php else: ?>
                                <span class="badge badge-received">📥 Received</span>
                                From: <strong><?php echo htmlspecialchars($message['sender_name']); ?></strong>
                                (<?php echo ucfirst($message['sender_role']); ?>)
                            <?php endif; ?>
                            &nbsp;|&nbsp; <?php echo date('F d, Y h:i A', strtotime($message['created_at'])); ?>
                        </div>
                    </div>

                    <div class="message-body">
                        <?php echo nl2br(htmlspecialchars($message['message'])); ?>
                    </div>

                    <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                        <a href="messages.php" class="btn btn-back">🔙 Back to Messages</a>
                        <?php if ($message['sender_id'] == $user_id): ?>
                            <a href="messages.php" class="btn btn-secondary">💬 Reply</a>
                        <?php else: ?>
                            <a href="messages.php?reply=<?php echo $message['sender_id']; ?>" class="btn btn-primary">💬 Reply</a>
                        <?php endif; ?>
                    </div>
                </div>
            </main>

            <footer>
                <p>&copy; 2026 EduKids. All rights reserved. | Built with ❤️ for primary education</p>
            </footer>
        </body>
        </html>
        
        <?php
    } else {
        echo "<p>Message not found or you don't have permission to view it.</p>";
    }
} else {
    echo "<p>Invalid message ID.</p>";
}

if (isset($conn)) {
    mysqli_close($conn);
}
?>