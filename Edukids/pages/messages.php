<?php
// messages.php - Send and receive messages

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle sending message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send') {
    $receiver_id = (int)$_POST['receiver_id'];
    $subject = mysqli_real_escape_string($conn, $_POST['subject']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    
    $query = "INSERT INTO messages (sender_id, receiver_id, subject, message) 
              VALUES ($user_id, $receiver_id, '$subject', '$message')";
    
    if (mysqli_query($conn, $query)) {
        $success = "✅ Message sent successfully!";
    } else {
        $error = "❌ Error: " . mysqli_error($conn);
    }
}

// Handle marking message as read
if (isset($_GET['read']) && is_numeric($_GET['read'])) {
    $msg_id = (int)$_GET['read'];
    $update_query = "UPDATE messages SET is_read = 1 WHERE id = $msg_id AND receiver_id = $user_id";
    mysqli_query($conn, $update_query);
}

// Get received messages
$received_query = "SELECT m.*, u.fullname as sender_name, u.role as sender_role 
                   FROM messages m 
                   JOIN users u ON m.sender_id = u.id 
                   WHERE m.receiver_id = $user_id 
                   ORDER BY m.created_at DESC";
$received_result = mysqli_query($conn, $received_query);

// Get unread count
$unread_query = "SELECT COUNT(*) as unread FROM messages WHERE receiver_id = $user_id AND is_read = 0";
$unread_result = mysqli_query($conn, $unread_query);
$unread_count = mysqli_fetch_assoc($unread_result)['unread'];

// Get sent messages
$sent_query = "SELECT m.*, u.fullname as receiver_name, u.role as receiver_role 
               FROM messages m 
               JOIN users u ON m.receiver_id = u.id 
               WHERE m.sender_id = $user_id 
               ORDER BY m.created_at DESC";
$sent_result = mysqli_query($conn, $sent_query);

// Get users for dropdown (teachers for pupils, pupils for teachers)
$role = $_SESSION['role'];
if ($role === 'teacher' || $role === 'admin') {
    $users_query = "SELECT id, fullname, role FROM users WHERE role = 'pupil' ORDER BY fullname";
} else {
    $users_query = "SELECT id, fullname, role FROM users WHERE role = 'teacher' OR role = 'admin' ORDER BY fullname";
}
$users_result = mysqli_query($conn, $users_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - EduKids</title>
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
        main { flex: 1; max-width: 1200px; margin: 0 auto; padding: 40px 20px; width: 100%; }
        .container { max-width: 1200px; margin: 0 auto; }
        
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .form-container h3 { color: #1a237e; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
        }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            font-family: inherit;
            box-sizing: border-box;
        }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
            border-color: #4CAF50;
            outline: none;
        }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: bold;
            border: none;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        .btn-danger { background: #f44336; color: white; }
        .btn-danger:hover { background: #d32f2f; }
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .tab {
            padding: 10px 25px;
            background: #eee;
            border-radius: 25px;
            cursor: pointer;
            text-decoration: none;
            color: #333;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .tab:hover { background: #ddd; }
        .tab.active {
            background: #4CAF50;
            color: white;
        }
        .tab .badge-count {
            background: #f44336;
            color: white;
            padding: 1px 8px;
            border-radius: 10px;
            font-size: 11px;
            margin-left: 5px;
        }
        
        .message-card {
            background: white;
            padding: 18px;
            border-radius: 10px;
            margin-bottom: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-left: 4px solid #4CAF50;
            transition: all 0.3s ease;
        }
        .message-card:hover { box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .message-card.unread {
            background: #f0f8ff;
            border-left-color: #2196F3;
        }
        .message-card .subject {
            color: #1a237e;
            font-size: 18px;
            font-weight: 600;
        }
        .message-card .preview {
            color: #555;
            font-size: 14px;
            margin: 5px 0;
        }
        .message-card .meta {
            color: #999;
            font-size: 12px;
            margin-top: 8px;
        }
        .message-card .actions {
            margin-top: 10px;
            display: flex;
            gap: 10px;
        }
        .message-card .actions .btn-sm {
            padding: 5px 15px;
            font-size: 12px;
            border-radius: 20px;
        }
        .btn-sm {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            text-decoration: none;
            font-weight: bold;
            border: none;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s ease;
        }
        .btn-sm-primary { background: #4CAF50; color: white; }
        .btn-sm-primary:hover { background: #388E3C; }
        .btn-sm-secondary { background: #2196F3; color: white; }
        .btn-sm-secondary:hover { background: #1976D2; }
        .btn-sm-danger { background: #f44336; color: white; }
        .btn-sm-danger:hover { background: #d32f2f; }
        
        .no-messages {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        .no-messages .icon { font-size: 60px; }
        
        footer {
            background: #1a237e;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
        }
        
        @media (max-width: 768px) {
            .grid-2 { grid-template-columns: 1fr; }
            .tabs { flex-wrap: wrap; }
            .tab { flex: 1; text-align: center; }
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
            <a href="../pages/view_materials.php">📚 Materials</a>
            <a href="../pages/dashboard.php">📊 Dashboard</a>
            <?php if ($_SESSION['role'] === 'teacher' || $_SESSION['role'] === 'admin'): ?>
                <a href="../pages/teacher_materials.php">📤 Upload</a>
                <a href="../pages/teacher_create_quiz.php">📝 Create Quiz</a>
            <?php endif; ?>
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="../admin/dashboard.php">⚙️ Admin</a>
            <?php endif; ?>
            <a href="../pages/messages.php">💬 Messages</a>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <div class="container">
            <h2>💬 Messages</h2>
            <p>Send and receive messages with teachers and pupils.</p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <div class="grid-2">
                <!-- Send Message Form -->
                <div class="form-container">
                    <h3>✉️ Send New Message</h3>
                    <form action="" method="POST">
                        <input type="hidden" name="action" value="send">
                        
                        <div class="form-group">
                            <label>👤 To</label>
                            <select name="receiver_id" required>
                                <option value="">Select Recipient</option>
                                <?php if (mysqli_num_rows($users_result) > 0): ?>
                                    <?php while ($user = mysqli_fetch_assoc($users_result)): ?>
                                        <option value="<?php echo $user['id']; ?>">
                                            <?php echo htmlspecialchars($user['fullname']); ?> 
                                            (<?php echo ucfirst($user['role']); ?>)
                                        </option>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <option value="">No users available</option>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>📝 Subject</label>
                            <input type="text" name="subject" placeholder="Message subject" required>
                        </div>

                        <div class="form-group">
                            <label>💬 Message</label>
                            <textarea name="message" rows="4" placeholder="Type your message..." required></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary">📤 Send Message</button>
                    </form>
                </div>

                <!-- Messages List -->
                <div>
                    <div class="tabs">
                        <a href="?tab=received" class="tab <?php echo (!isset($_GET['tab']) || $_GET['tab'] === 'received') ? 'active' : ''; ?>">
                            📥 Received
                            <?php if ($unread_count > 0): ?>
                                <span class="badge-count"><?php echo $unread_count; ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="?tab=sent" class="tab <?php echo (isset($_GET['tab']) && $_GET['tab'] === 'sent') ? 'active' : ''; ?>">
                            📤 Sent
                        </a>
                    </div>

                    <?php 
                    $tab = isset($_GET['tab']) ? $_GET['tab'] : 'received';
                    
                    if ($tab === 'sent'): 
                    ?>
                        <h3>📤 Sent Messages</h3>
                        <?php if (mysqli_num_rows($sent_result) > 0): ?>
                            <?php while ($msg = mysqli_fetch_assoc($sent_result)): ?>
                                <div class="message-card">
                                    <div class="subject"><?php echo htmlspecialchars($msg['subject']); ?></div>
                                    <div class="preview"><?php echo htmlspecialchars(substr($msg['message'], 0, 120)) . '...'; ?></div>
                                    <div class="meta">
                                        To: <?php echo htmlspecialchars($msg['receiver_name']); ?> 
                                        (<?php echo ucfirst($msg['receiver_role']); ?>) &nbsp;|&nbsp;
                                        <?php echo date('M d, Y h:i A', strtotime($msg['created_at'])); ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="no-messages">
                                <div class="icon">📭</div>
                                <p>No sent messages.</p>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <h3>📥 Received Messages</h3>
                        <?php if (mysqli_num_rows($received_result) > 0): ?>
                            <?php while ($msg = mysqli_fetch_assoc($received_result)): ?>
                                <div class="message-card <?php echo $msg['is_read'] ? '' : 'unread'; ?>">
                                    <div class="subject">
                                        <?php echo htmlspecialchars($msg['subject']); ?>
                                        <?php if (!$msg['is_read']): ?>
                                            <span style="background:#f44336; color:white; font-size:10px; padding:2px 8px; border-radius:10px; margin-left:10px;">NEW</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="preview"><?php echo htmlspecialchars(substr($msg['message'], 0, 120)) . '...'; ?></div>
                                    <div class="meta">
                                        From: <?php echo htmlspecialchars($msg['sender_name']); ?> 
                                        (<?php echo ucfirst($msg['sender_role']); ?>) &nbsp;|&nbsp;
                                        <?php echo date('M d, Y h:i A', strtotime($msg['created_at'])); ?>
                                    </div>
                                    <div class="actions">
                                        <a href="view_message.php?id=<?php echo $msg['id']; ?>" class="btn-sm btn-sm-primary">👁️ View</a>
                                        <?php if (!$msg['is_read']): ?>
                                            <a href="?read=<?php echo $msg['id']; ?>" class="btn-sm btn-sm-secondary">✅ Mark as Read</a>
                                        <?php endif; ?>
                                        <a href="delete_message.php?id=<?php echo $msg['id']; ?>" class="btn-sm btn-sm-danger" onclick="return confirm('Delete this message?')">🗑️ Delete</a>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="no-messages">
                                <div class="icon">📭</div>
                                <p>No messages received yet.</p>
                            </div>
                        <?php endif; ?>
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