<?php
// admin/reports.php - System Reports

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}
include '../config/database.php';

// Get all stats
$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users"))['total'];
$total_teachers = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'teacher'"))['total'];
$total_pupils = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'pupil'"))['total'];
$total_courses = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM courses"))['total'];
$total_lessons = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM lessons"))['total'];
$total_enrollments = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM enrollments"))['total'];
$total_quizzes = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM quizzes"))['total'];
$total_materials = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM learning_materials"))['total'];
$total_assignments = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM assignments"))['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - EduKids</title>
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
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0; }
        .stat-box { background: #f5f5f5; padding: 20px; border-radius: 10px; text-align: center; }
        .stat-box h3 { color: #1a237e; font-size: 32px; }
        .stat-box p { color: #666; font-size: 14px; }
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
            <a href="dashboard.php">⚙️ Admin</a>
            <a href="../pages/messages.php">💬 Messages</a>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="header-section">
                <h2>📊 System Reports</h2>
                <a href="dashboard.php" class="btn btn-back">⬅️ Back</a>
            </div>

            <div class="stats-grid">
                <div class="stat-box"><h3><?php echo $total_users; ?></h3><p>👤 Total Users</p></div>
                <div class="stat-box"><h3><?php echo $total_teachers; ?></h3><p>👨‍🏫 Teachers</p></div>
                <div class="stat-box"><h3><?php echo $total_pupils; ?></h3><p>👨‍🎓 Pupils</p></div>
                <div class="stat-box"><h3><?php echo $total_courses; ?></h3><p>📚 Courses</p></div>
                <div class="stat-box"><h3><?php echo $total_lessons; ?></h3><p>📖 Lessons</p></div>
                <div class="stat-box"><h3><?php echo $total_enrollments; ?></h3><p>📊 Enrollments</p></div>
                <div class="stat-box"><h3><?php echo $total_quizzes; ?></h3><p>📝 Quizzes</p></div>
                <div class="stat-box"><h3><?php echo $total_materials; ?></h3><p>📁 Materials</p></div>
                <div class="stat-box"><h3><?php echo $total_assignments; ?></h3><p>📋 Assignments</p></div>
            </div>
        </div>
    </main>
    <footer><p>&copy; 2026 EduKids. All rights reserved.</p></footer>
</body>
</html>