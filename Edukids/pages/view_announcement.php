<?php
// pages/view_announcement.php - View announcement

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$announcement_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];

if ($announcement_id == 0) {
    header("Location: dashboard.php");
    exit();
}

// Mark as viewed
$view_query = "INSERT IGNORE INTO announcement_recipients (announcement_id, user_id, is_viewed, viewed_at) 
               VALUES ($announcement_id, $user_id, 1, NOW())";
mysqli_query($conn, $view_query);

// Get announcement
$ann_query = "SELECT a.*, u.fullname as teacher_name 
              FROM announcements a 
              JOIN users u ON a.teacher_id = u.id 
              WHERE a.id = $announcement_id";
$ann_result = mysqli_query($conn, $ann_query);

if (mysqli_num_rows($ann_result) == 0) {
    echo "Announcement not found.";
    exit();
}

$announcement = mysqli_fetch_assoc($ann_result);

// Mark notification as read
$notify_query = "UPDATE notifications SET is_read = 1 WHERE user_id = $user_id AND link LIKE '%$announcement_id%'";
mysqli_query($conn, $notify_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcement - EduKids</title>
    <link rel="stylesheet" href="../main.css">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f8ff; min-height: 100vh; display: flex; flex-direction: column; margin: 0; }
        .header { background: linear-gradient(135deg, #4CAF50, #2196F3); color: white; padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        .header .logo h1 { font-size: 28px; }
        .header .logo a { text-decoration: none; color: white; }
        nav { display: flex; gap: 10px; flex-wrap: wrap; }
        nav a { color: white; text-decoration: none; padding: 10px 20px; border-radius: 25px; background: rgba(255,255,255,0.15); transition: all 0.3s ease; }
        nav a:hover { background: rgba(255,255,255,0.35); }
        main { flex: 1; max-width: 900px; margin: 0 auto; padding: 40px 20px; width: 100%; }
        .container { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .announcement-header { border-bottom: 2px solid #eee; padding-bottom: 15px; margin-bottom: 20px; }
        .announcement-header h2 { color: #1a237e; }
        .announcement-header .meta { color: #666; font-size: 14px; margin-top: 5px; }
        .announcement-content { line-height: 1.8; font-size: 16px; }
        .btn { display: inline-block; padding: 8px 20px; border-radius: 20px; text-decoration: none; font-weight: bold; font-size: 13px; border: none; cursor: pointer; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #555; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: 40px; }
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
            <a href="../pages/messages.php">💬 Messages</a>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <div class="container">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 15px;">
                <h2 style="color: #1a237e;">📢 Announcement</h2>
                <a href="dashboard.php" class="btn btn-back">⬅️ Back</a>
            </div>

            <div class="announcement-header">
                <h2><?php echo htmlspecialchars($announcement['title']); ?></h2>
                <div class="meta">
                    👤 <?php echo htmlspecialchars($announcement['teacher_name']); ?> &nbsp;|&nbsp;
                    📅 <?php echo date('F d, Y h:i A', strtotime($announcement['created_at'])); ?>
                </div>
            </div>

            <div class="announcement-content">
                <?php echo nl2br(htmlspecialchars($announcement['content'])); ?>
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