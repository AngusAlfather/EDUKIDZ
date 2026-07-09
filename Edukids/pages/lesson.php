<?php
// pages/lesson.php - View lesson details

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$lesson_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($lesson_id > 0) {
    $query = "SELECT l.*, c.title as course_title, c.id as course_id 
              FROM lessons l 
              JOIN courses c ON l.course_id = c.id 
              WHERE l.id = $lesson_id";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $lesson = mysqli_fetch_assoc($result);
        ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($lesson['title']); ?> - EduKids</title>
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
        main { flex: 1; max-width: 900px; margin: 0 auto; padding: 40px 20px; width: 100%; }
        .container { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .container h2 { color: #1a237e; margin-bottom: 10px; }
        .container .meta { color: #666; margin-bottom: 20px; }
        .container .content { line-height: 1.8; font-size: 16px; }
        .btn { display: inline-block; padding: 10px 25px; border-radius: 25px; text-decoration: none; font-weight: bold; font-size: 14px; border: none; cursor: pointer; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #555; }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: 40px; }
        .video-container { margin: 20px 0; }
        .video-container video { width: 100%; max-width: 600px; border-radius: 10px; }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo"><a href="../home.php"><h1>📚 EduKids</h1></a></div>
        <nav>
            <a href="../home.php">🏠 Home</a>
            <a href="../pages/courses.php">📖 Courses</a>
            <a href="../pages/view_materials.php">📚 Materials</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="../pages/dashboard.php">📊 Dashboard</a>
                <a href="../pages/messages.php">💬 Messages</a>
                <a href="../pages/logout.php">🚪 Logout</a>
            <?php else: ?>
                <a href="../pages/login.php">🔑 Login</a>
                <a href="../pages/register.php">📝 Register</a>
            <?php endif; ?>
        </nav>
    </header>

    <main>
        <div class="container">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 15px;">
                <h2><?php echo htmlspecialchars($lesson['title']); ?></h2>
                <a href="course-detail.php?id=<?php echo $lesson['course_id']; ?>" class="btn btn-back">⬅️ Back to Course</a>
            </div>
            <p class="meta">📚 <?php echo htmlspecialchars($lesson['course_title']); ?> | 📝 Lesson <?php echo $lesson['order_number']; ?></p>

            <?php if ($lesson['video_url']): ?>
                <div class="video-container">
                    <video controls>
                        <source src="<?php echo htmlspecialchars($lesson['video_url']); ?>" type="video/mp4">
                        Your browser does not support the video tag.
                    </video>
                </div>
            <?php endif; ?>

            <div class="content">
                <?php echo nl2br(htmlspecialchars($lesson['content'])); ?>
            </div>
        </div>
    </main>

    <footer>
        <p>&copy; 2026 EduKids. All rights reserved.</p>
    </footer>
</body>
</html>

        <?php
    } else {
        echo "<p>Lesson not found.</p>";
    }
} else {
    echo "<p>Invalid lesson ID.</p>";
}

if (isset($conn)) {
    mysqli_close($conn);
}
?>