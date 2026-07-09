<?php
// pages/teacher_announcements.php - Teacher Announcements

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'teacher' && $_SESSION['role'] !== 'admin')) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$teacher_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Create announcements table if not exists
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'announcements'");
if (mysqli_num_rows($table_check) == 0) {
    $create_table = "CREATE TABLE IF NOT EXISTS announcements (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        teacher_id INT(11) NOT NULL,
        title VARCHAR(200) NOT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    mysqli_query($conn, $create_table);
}

// Handle announcement creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_announcement'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    
    $query = "INSERT INTO announcements (teacher_id, title, message) 
              VALUES ($teacher_id, '$title', '$message')";
    
    if (mysqli_query($conn, $query)) {
        $success = "✅ Announcement created successfully!";
    } else {
        $error = "❌ Error: " . mysqli_error($conn);
    }
}

// Delete announcement
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $check_query = "SELECT * FROM announcements WHERE id = $delete_id AND teacher_id = $teacher_id";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        mysqli_query($conn, "DELETE FROM announcements WHERE id = $delete_id");
        header("Location: teacher_announcements.php?msg=deleted");
        exit();
    }
}

// Get announcements
$announcements_query = "SELECT * FROM announcements WHERE teacher_id = $teacher_id ORDER BY created_at DESC";
$announcements_result = mysqli_query($conn, $announcements_query);
$total_announcements = mysqli_num_rows($announcements_result);

$msg = isset($_GET['msg']) ? $_GET['msg'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Announcements - EduKids</title>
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
        main { flex: 1; max-width: 1000px; margin: 0 auto; padding: 40px 20px; width: 100%; }
        .container { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .top-bar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 20px; }
        .top-bar h2 { color: #1a237e; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 5px; }
        .form-group input, .form-group textarea { width: 100%; padding: 10px; border: 2px solid #ddd; border-radius: 8px; font-size: 14px; box-sizing: border-box; font-family: inherit; }
        .form-group input:focus, .form-group textarea:focus { border-color: #4CAF50; outline: none; }
        .btn { display: inline-block; padding: 8px 20px; border-radius: 20px; text-decoration: none; font-weight: bold; font-size: 13px; border: none; cursor: pointer; }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        .btn-danger { background: #f44336; color: white; }
        .btn-danger:hover { background: #d32f2f; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #555; }
        .btn-sm { padding: 4px 12px; font-size: 11px; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        .announcement-card { background: #f9f9f9; padding: 15px; border-radius: 8px; margin-bottom: 10px; border-left: 4px solid #FF9800; }
        .announcement-card .title { font-weight: bold; color: #1a237e; font-size: 16px; }
        .announcement-card .message { color: #555; margin-top: 5px; }
        .announcement-card .meta { color: #999; font-size: 12px; margin-top: 8px; }
        .announcement-card .actions { margin-top: 10px; }
        .empty-state { text-align: center; padding: 40px; color: #999; }
        .empty-state .icon { font-size: 60px; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: 40px; }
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
            <a href="../pages/teacher_announcements.php">📢 Announcements</a>
            <a href="../pages/messages.php">💬 Messages</a>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="top-bar">
                <h2>📢 Teacher Announcements</h2>
                <a href="dashboard.php" class="btn btn-back">⬅️ Back</a>
            </div>

            <?php if ($msg === 'deleted'): ?>
                <div class="alert alert-success">✅ Announcement deleted successfully!</div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <div class="grid-2">
                <!-- Create Announcement -->
                <div>
                    <h3>➕ Create New Announcement</h3>
                    <form action="" method="POST">
                        <div class="form-group">
                            <label>Title</label>
                            <input type="text" name="title" placeholder="Announcement title" required>
                        </div>
                        <div class="form-group">
                            <label>Message</label>
                            <textarea name="message" rows="5" placeholder="Type your announcement message..." required></textarea>
                        </div>
                        <button type="submit" name="create_announcement" class="btn btn-primary">📤 Post Announcement</button>
                    </form>
                </div>

                <!-- Announcements List -->
                <div>
                    <h3>📋 My Announcements (<?php echo $total_announcements; ?>)</h3>
                    <?php if ($total_announcements > 0): ?>
                        <?php while ($announcement = mysqli_fetch_assoc($announcements_result)): ?>
                            <div class="announcement-card">
                                <div class="title">📢 <?php echo htmlspecialchars($announcement['title']); ?></div>
                                <div class="message"><?php echo nl2br(htmlspecialchars($announcement['message'])); ?></div>
                                <div class="meta">
                                    📅 <?php echo date('M d, Y h:i A', strtotime($announcement['created_at'])); ?>
                                    <?php if ($announcement['created_at'] != $announcement['updated_at']): ?>
                                        | ✏️ Updated
                                    <?php endif; ?>
                                </div>
                                <div class="actions">
                                    <a href="view_announcement.php?id=<?php echo $announcement['id']; ?>" class="btn btn-primary btn-sm">👁️ View</a>
                                    <a href="teacher_announcements.php?delete=<?php echo $announcement['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this announcement?')">🗑️ Delete</a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="icon">📢</div>
                            <h3>No Announcements</h3>
                            <p>Create your first announcement to share with students and parents.</p>
                        </div>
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