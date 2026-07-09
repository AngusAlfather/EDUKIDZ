<?php
// includes/header.php - Reusable Header for EduKids

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$base = '/Edukids';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduKids - Learn with Fun!</title>
    <link rel="stylesheet" href="<?php echo $base; ?>/main.css">
</head>
<body>
    <header>
        <div class="logo">
            <a href="<?php echo $base; ?>/home.php" style="text-decoration: none; color: white;">
                <h1>📚 EduKids</h1>
                <p>Interactive Learning for Primary Pupils</p>
            </a>
        </div>
        
        <!-- Mobile Menu Toggle Button -->
        <button class="menu-toggle" onclick="toggleMenu()" aria-label="Toggle navigation menu">
            ☰
        </button>
        
        <nav>
            <div class="nav-links" id="navLinks">
                <!-- ====== PUBLIC LINKS (Everyone) ====== -->
                <a href="<?php echo $base; ?>/home.php">🏠 Home</a>
                <a href="<?php echo $base; ?>/pages/courses.php">📖 Courses</a>
                <a href="<?php echo $base; ?>/pages/view_materials.php">📚 Materials</a>

                <?php if (isset($_SESSION['user_id'])): ?>
                    
                    <!-- ====== ALL LOGGED IN USERS ====== -->
                    <a href="<?php echo $base; ?>/pages/dashboard.php">📊 Dashboard</a>
                    <a href="<?php echo $base; ?>/pages/pupil_assignments.php">📋 Assignments</a>
                    <a href="<?php echo $base; ?>/pages/payment.php">💳 Payments</a>
                    <a href="<?php echo $base; ?>/pages/messages.php">💬 Messages</a>

                    <!-- ====== PROGRESS LINKS BY ROLE ====== -->
                    <?php if ($_SESSION['role'] === 'teacher' || $_SESSION['role'] === 'admin'): ?>
                        <a href="<?php echo $base; ?>/pages/progress_monitor.php">📊 Monitor Progress</a>
                    <?php endif; ?>

                    <?php if ($_SESSION['role'] === 'parent'): ?>
                        <a href="<?php echo $base; ?>/pages/parent_progress.php">📊 Children's Progress</a>
                    <?php endif; ?>

                    <?php if ($_SESSION['role'] === 'pupil'): ?>
                        <a href="<?php echo $base; ?>/pages/progress.php">📈 My Progress</a>
                        <a href="<?php echo $base; ?>/pages/view_quizzes.php">📝 Quizzes</a>
                        <a href="<?php echo $base; ?>/pages/view_quiz_result.php">📊 Quiz Results</a>
                        <a href="<?php echo $base; ?>/pages/view_announcements.php">📢 Announcements</a>
                    <?php endif; ?>

                    <!-- ====== TEACHER FEATURES ====== -->
                    <?php if ($_SESSION['role'] === 'teacher' || $_SESSION['role'] === 'admin'): ?>
                        <a href="<?php echo $base; ?>/pages/teacher_materials.php">📤 Upload</a>
                        <a href="<?php echo $base; ?>/pages/teacher_create_quiz.php">📝 Create Quiz</a>
                        <a href="<?php echo $base; ?>/pages/teacher_assignments.php">📋 Manage Assignments</a>
                        <a href="<?php echo $base; ?>/pages/teacher_announcements.php">📢 Announcements</a>
                    <?php endif; ?>

                    <!-- ====== ADMIN FEATURES ====== -->
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a href="<?php echo $base; ?>/admin/dashboard.php">⚙️ Admin</a>
                    <?php endif; ?>

                    <!-- ====== LOGOUT ====== -->
                    <a href="<?php echo $base; ?>/pages/logout.php">🚪 Logout</a>

                <?php else: ?>
                    
                    <!-- ====== NOT LOGGED IN ====== -->
                    <a href="<?php echo $base; ?>/pages/login.php">🔑 Login</a>
                    <a href="<?php echo $base; ?>/pages/register.php">📝 Register</a>

                <?php endif; ?>
            </div>
        </nav>
    </header>
    <main></main>