<?php
// pages/notifications.php - View all notifications

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$user_id = $_SESSION['user_id'];

// Mark all as read
if (isset($_GET['mark_all_read'])) {
    $update_query = "UPDATE notifications SET is_read = 1 WHERE user_id = $user_id";
    mysqli_query($conn, $update_query);
    header("Location: notifications.php");
    exit();
}

// Mark single as read
if (isset($_GET['read']) && is_numeric($_GET['read'])) {
    $notify_id = (int)$_GET['read'];
    $update_query = "UPDATE notifications SET is_read = 1 WHERE id = $notify_id AND user_id = $user_id";
    mysqli_query($conn, $update_query);
    header("Location: notifications.php");
    exit();
}

// Get notifications
$notifications_query = "SELECT * FROM notifications WHERE user_id = $user_id ORDER BY created_at DESC";
$notifications_result = mysqli_query($conn, $notifications_query);
$unread_count = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM notifications WHERE user_id = $user_id AND is_read = 0"));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - EduKids</title>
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
        .btn { display: inline-block; padding: 8px 20px; border-radius: 20px; text-decoration: none; font-weight: bold; font-size: 13px; border: none; cursor: pointer; }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #555; }
        .notification-card { border: 1px solid #eee; padding: 15px; border-radius: 8px; margin-bottom: 12px; border-left: 4px solid #4CAF50; }
        .notification-card.unread { background: #f0f8ff; border-left-color: #2196F3; }
        .notification-card .title { font-weight: bold; color: #1a237e; }
        .notification-card .message { color: #555; margin: 5px 0; }
        .notification-card .meta { color: #999; font-size: 12px; }
        .notification-card .badge { display: inline-block; padding: 2px 8px; border-radius: 8px; font-size: 10px; font-weight: bold; }
        .badge-message { background: #e3f2fd; color: #1a237e; }
        .badge-assignment { background: #e8f5e9; color: #2e7d32; }
        .badge-quiz { background: #fff3e0; color: #e65100; }
        .badge-announcement { background: #fce4ec; color: #c62828; }
        .badge-grade { background: #e8eaf6; color: #283593; }
        .btn-sm { padding: 4px 12px; font-size: 11px; }
        .no-notifications { text-align: center; padding: 40px; color: #999; }
        .no-notifications .icon { font-size: 60px; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: 40px; }
        .unread-count { background: #f44336; color: white; padding: 2px 8px; border-radius: 10px; font-size: 11px; margin-left: 5px; }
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
            <a href="../pages/notifications.php">🔔 Notifications</a>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="top-bar">
                <h2>
                    🔔 Notifications
                    <?php if ($unread_count > 0): ?>
                        <span class="unread-count"><?php echo $unread_count; ?> new</span>
                    <?php endif; ?>
                </h2>
                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <?php if ($unread_count > 0): ?>
                        <a href="?mark_all_read=1" class="btn btn-secondary btn-sm">✅ Mark All Read</a>
                    <?php endif; ?>
                    <a href="dashboard.php" class="btn btn-back btn-sm">⬅️ Back</a>
                </div>
            </div>

            <?php if (mysqli_num_rows($notifications_result) > 0): ?>
                <?php while ($notif = mysqli_fetch_assoc($notifications_result)): ?>
                    <div class="notification-card <?php echo $notif['is_read'] ? '' : 'unread'; ?>">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap;">
                            <div class="title">
                                <?php echo htmlspecialchars($notif['title']); ?>
                                <span class="badge badge-<?php echo $notif['type']; ?>">
                                    <?php echo ucfirst($notif['type']); ?>
                                </span>
                            </div>
                            <?php if (!$notif['is_read']): ?>
                                <a href="?read=<?php echo $notif['id']; ?>" class="btn btn-secondary btn-sm">Mark Read</a>
                            <?php endif; ?>
                        </div>
                        <div class="message"><?php echo htmlspecialchars($notif['message']); ?></div>
                        <div class="meta">
                            <?php if ($notif['link']): ?>
                                <a href="<?php echo htmlspecialchars($notif['link']); ?>" class="btn btn-primary btn-sm">View</a>
                            <?php endif; ?>
                            <?php echo date('M d, Y h:i A', strtotime($notif['created_at'])); ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-notifications">
                    <div class="icon">🔔</div>
                    <h3>No Notifications</h3>
                    <p>You have no notifications at this time.</p>
                </div>
            <?php endif; ?>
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