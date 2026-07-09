<?php
// admin/dashboard.php - Admin Dashboard

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}

include '../config/database.php';

// Get stats with error handling
$users_count = 0;
$courses_count = 0;
$lessons_count = 0;
$enrollments_count = 0;
$quizzes_count = 0;
$materials_count = 0;
$assignments_count = 0;
$categories_count = 0;
$subcategories_count = 0;
$logs_count = 0;
$alerts_count = 0;

if ($conn) {
    $users_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM users");
    if ($users_result) {
        $users_count = mysqli_fetch_assoc($users_result)['total'];
    }
    
    $courses_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM courses");
    if ($courses_result) {
        $courses_count = mysqli_fetch_assoc($courses_result)['total'];
    }
    
    $lessons_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM lessons");
    if ($lessons_result) {
        $lessons_count = mysqli_fetch_assoc($lessons_result)['total'];
    }
    
    $enrollments_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM enrollments");
    if ($enrollments_result) {
        $enrollments_count = mysqli_fetch_assoc($enrollments_result)['total'];
    }
    
    $quizzes_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM quizzes");
    if ($quizzes_result) {
        $quizzes_count = mysqli_fetch_assoc($quizzes_result)['total'];
    }
    
    $materials_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM learning_materials");
    if ($materials_result) {
        $materials_count = mysqli_fetch_assoc($materials_result)['total'];
    }
    
    $assignments_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM assignments");
    if ($assignments_result) {
        $assignments_count = mysqli_fetch_assoc($assignments_result)['total'];
    }
    
    // Check if categories tables exist
    $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'content_categories'");
    if (mysqli_num_rows($table_check) > 0) {
        $categories_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM content_categories");
        if ($categories_result) {
            $categories_count = mysqli_fetch_assoc($categories_result)['total'];
        }
    }
    
    $table_check2 = mysqli_query($conn, "SHOW TABLES LIKE 'subcategories'");
    if (mysqli_num_rows($table_check2) > 0) {
        $subcategories_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM subcategories");
        if ($subcategories_result) {
            $subcategories_count = mysqli_fetch_assoc($subcategories_result)['total'];
        }
    }
    
    // Check if system_logs table exists
    $table_check3 = mysqli_query($conn, "SHOW TABLES LIKE 'system_logs'");
    if (mysqli_num_rows($table_check3) > 0) {
        $logs_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM system_logs");
        if ($logs_result) {
            $logs_count = mysqli_fetch_assoc($logs_result)['total'];
        }
    }
    
    // Check if security_alerts table exists
    $table_check4 = mysqli_query($conn, "SHOW TABLES LIKE 'security_alerts'");
    if (mysqli_num_rows($table_check4) > 0) {
        $alerts_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM security_alerts WHERE is_resolved = 0");
        if ($alerts_result) {
            $alerts_count = mysqli_fetch_assoc($alerts_result)['total'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - EduKids</title>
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
        .admin-dashboard { max-width: 1200px; margin: 0 auto; }
        .admin-dashboard h2 { color: #1a237e; font-size: 32px; margin-bottom: 10px; }
        .admin-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 30px 0;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        .stat-card h3 { color: #1a237e; font-size: 30px; margin-bottom: 5px; }
        .stat-card p { color: #666; font-size: 13px; }
        .stat-card .alert-badge {
            background: #f44336;
            color: white;
            padding: 2px 10px;
            border-radius: 10px;
            font-size: 12px;
            margin-left: 5px;
        }
        .admin-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        .admin-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }
        .admin-card:hover { transform: translateY(-5px); }
        .admin-card h3 { color: #1a237e; margin-bottom: 10px; }
        .admin-card p { color: #666; font-size: 14px; margin-bottom: 15px; }
        .admin-card .btn {
            display: inline-block;
            background: #4CAF50;
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
            transition: background 0.3s;
            border: none;
            cursor: pointer;
        }
        .admin-card .btn:hover { background: #388E3C; }
        .admin-card .btn-primary { background: #2196F3; }
        .admin-card .btn-primary:hover { background: #1976D2; }
        .admin-card .btn-danger { background: #f44336; }
        .admin-card .btn-danger:hover { background: #d32f2f; }
        .admin-card .btn-warning { background: #FF9800; }
        .admin-card .btn-warning:hover { background: #F57C00; }
        footer {
            background: #1a237e;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
        }
        @media (max-width: 768px) {
            .admin-stats { grid-template-columns: repeat(2, 1fr); }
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
            <a href="../pages/messages.php">💬 Messages</a>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <section class="admin-dashboard">
            <h2>⚙️ Admin Dashboard</h2>
            <p>Welcome, <?php echo htmlspecialchars($_SESSION['fullname']); ?>!</p>

            <div class="admin-stats">
                <div class="stat-card"><h3><?php echo $users_count; ?></h3><p>👤 Users</p></div>
                <div class="stat-card"><h3><?php echo $courses_count; ?></h3><p>📚 Courses</p></div>
                <div class="stat-card"><h3><?php echo $lessons_count; ?></h3><p>📖 Lessons</p></div>
                <div class="stat-card"><h3><?php echo $enrollments_count; ?></h3><p>📊 Enrollments</p></div>
                <div class="stat-card"><h3><?php echo $quizzes_count; ?></h3><p>📝 Quizzes</p></div>
                <div class="stat-card"><h3><?php echo $materials_count; ?></h3><p>📁 Materials</p></div>
                <div class="stat-card"><h3><?php echo $assignments_count; ?></h3><p>📋 Assignments</p></div>
                <div class="stat-card"><h3><?php echo $categories_count; ?></h3><p>📂 Categories</p></div>
                <div class="stat-card"><h3><?php echo $subcategories_count; ?></h3><p>📁 Subcategories</p></div>
                <div class="stat-card"><h3><?php echo $logs_count; ?></h3><p>📋 System Logs</p></div>
                <div class="stat-card">
                    <h3><?php echo $alerts_count; ?></h3>
                    <p>🔔 Unresolved Alerts</p>
                </div>
            </div>

            <div class="admin-grid">
                <div class="admin-card">
                    <h3>👤 User Management</h3>
                    <p>Manage all users, roles, and permissions.</p>
                    <a href="manage_users.php" class="btn">Manage Users →</a>
                </div>
                <div class="admin-card">
                    <h3>📚 Course Management</h3>
                    <p>Create, edit, and delete courses.</p>
                    <a href="manage_courses.php" class="btn btn-primary">Manage Courses →</a>
                </div>
                <div class="admin-card">
                    <h3>📖 Lesson Management</h3>
                    <p>Add and manage lessons for each course.</p>
                    <a href="manage_lessons.php" class="btn btn-primary">Manage Lessons →</a>
                </div>
                <div class="admin-card">
                    <h3>📂 Content Categories</h3>
                    <p>Manage educational content categories and subcategories.</p>
                    <a href="manage_categories.php" class="btn btn-primary">Manage Categories →</a>
                </div>
                <div class="admin-card">
                    <h3>👨‍🏫 Teacher Management</h3>
                    <p>View and manage teacher accounts.</p>
                    <a href="manage_teachers.php" class="btn btn-primary">Manage Teachers →</a>
                </div>
                <div class="admin-card">
                    <h3>📊 System Monitor</h3>
                    <p>Monitor system performance, security, and user activity.</p>
                    <a href="system_monitor.php" class="btn btn-warning">View System Monitor →</a>
                </div>
                <div class="admin-card">
                    <h3>📊 Reports</h3>
                    <p>View system analytics and reports.</p>
                    <a href="reports.php" class="btn btn-primary">View Reports →</a>
                </div>
                <div class="admin-card">
                    <h3>⚙️ Settings</h3>
                    <p>Configure system settings.</p>
                    <a href="settings.php" class="btn btn-primary">Settings →</a>
                </div>
                <div class="admin-card">
                    <h3>📊 Auto Reports</h3>
                    <p>Automatically generate progress reports for all pupils.</p>
                    <a href="auto_generate_reports.php" class="btn btn-primary">Auto Reports →</a>
                </div>
            </div>
        </section>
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