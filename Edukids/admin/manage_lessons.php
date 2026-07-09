<?php
// admin/manage_lessons.php - Manage Lessons

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}
include '../config/database.php';

$lessons_query = "SELECT l.*, c.title as course_title FROM lessons l JOIN courses c ON l.course_id = c.id ORDER BY l.created_at DESC";
$lessons_result = mysqli_query($conn, $lessons_query);
$total_lessons = mysqli_num_rows($lessons_result);

if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM lessons WHERE id = $delete_id");
    header("Location: manage_lessons.php?msg=deleted");
    exit();
}

$msg = isset($_GET['msg']) ? $_GET['msg'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Lessons - EduKids</title>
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
        .header-section { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 20px; }
        .header-section h2 { color: #1a237e; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #1a237e; color: white; }
        tr:hover { background: #f5f5f5; }
        .btn { display: inline-block; padding: 8px 20px; border-radius: 20px; text-decoration: none; font-weight: bold; font-size: 13px; border: none; cursor: pointer; }
        .btn-primary { background: #2196F3; color: white; }
        .btn-primary:hover { background: #1976D2; }
        .btn-danger { background: #f44336; color: white; }
        .btn-danger:hover { background: #d32f2f; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #555; }
        .btn-sm { padding: 4px 12px; font-size: 12px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: bold; background: #e3f2fd; color: #1a237e; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: 40px; }
        .actions { display: flex; gap: 5px; flex-wrap: wrap; }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo"><a href="../home.php"><h1>📚 EduKids</h1></a></div>
        <nav>
            <a href="../home.php">🏠 Home</a>
            <a href="dashboard.php">⚙️ Admin</a>
            <a href="../pages/messages.php">💬 Messages</a>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="header-section">
                <h2>📖 Lesson Management</h2>
                <div>
                    <a href="add_lesson.php" class="btn btn-primary">➕ Add Lesson</a>
                    <a href="dashboard.php" class="btn btn-back">⬅️ Back</a>
                </div>
            </div>

            <?php if ($msg === 'deleted'): ?>
                <div class="alert alert-success">✅ Lesson deleted successfully!</div>
            <?php endif; ?>

            <?php if ($total_lessons > 0): ?>
                <table>
                    <thead><tr><th>ID</th><th>Title</th><th>Course</th><th>Created</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php while ($lesson = mysqli_fetch_assoc($lessons_result)): ?>
                            <tr>
                                <td><?php echo $lesson['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($lesson['title']); ?></strong></td>
                                <td><span class="badge"><?php echo htmlspecialchars($lesson['course_title']); ?></span></td>
                                <td><?php echo date('M d, Y', strtotime($lesson['created_at'])); ?></td>
                                <td>
                                    <div class="actions">
                                        <a href="edit_lesson.php?id=<?php echo $lesson['id']; ?>" class="btn btn-primary btn-sm">Edit</a>
                                        <a href="manage_lessons.php?delete=<?php echo $lesson['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this lesson?')">Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No lessons found.</p>
            <?php endif; ?>
        </div>
    </main>
    <footer><p>&copy; 2026 EduKids. All rights reserved.</p></footer>
</body>
</html>