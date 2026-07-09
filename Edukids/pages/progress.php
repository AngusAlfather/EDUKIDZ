<?php
// pages/progress.php - Pupil view their own progress

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pupil') {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$pupil_id = $_SESSION['user_id'];

// Get progress for each course
$progress_query = "SELECT c.id, c.title, c.icon, e.progress, 
                   (SELECT COUNT(*) FROM lessons WHERE course_id = c.id) as total_lessons,
                   (SELECT COUNT(*) FROM quiz_results qr 
                    JOIN quizzes q ON qr.quiz_id = q.id 
                    WHERE q.lesson_id IN (SELECT id FROM lessons WHERE course_id = c.id) 
                    AND qr.user_id = $pupil_id AND qr.passed = 1) as quizzes_passed,
                   (SELECT COUNT(*) FROM assignment_submissions s 
                    JOIN assignments a ON s.assignment_id = a.id 
                    WHERE a.course_id = c.id AND s.pupil_id = $pupil_id) as submitted_assignments,
                   (SELECT COUNT(*) FROM assignments WHERE course_id = c.id) as total_assignments,
                   (SELECT AVG(grade) FROM assignment_submissions s 
                    JOIN assignments a ON s.assignment_id = a.id 
                    WHERE a.course_id = c.id AND s.pupil_id = $pupil_id) as avg_grade
                   FROM courses c 
                   JOIN enrollments e ON c.id = e.course_id 
                   WHERE e.user_id = $pupil_id AND e.status = 'active'
                   ORDER BY e.progress DESC";
$progress_result = mysqli_query($conn, $progress_query);

// Get overall stats
$total_courses = mysqli_num_rows($progress_result);
$total_progress = 0;
$completed_quizzes = 0;
$submitted_assignments = 0;

$courses_data = [];
while ($course = mysqli_fetch_assoc($progress_result)) {
    $total_progress += $course['progress'];
    $completed_quizzes += $course['quizzes_passed'];
    $submitted_assignments += $course['submitted_assignments'];
    $courses_data[] = $course;
}

$avg_progress = $total_courses > 0 ? round($total_progress / $total_courses) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Progress - EduKids</title>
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
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: #f9f9f9; padding: 20px; border-radius: 10px; text-align: center; }
        .stat-card h3 { color: #1a237e; font-size: 32px; margin-bottom: 5px; }
        .stat-card p { color: #666; font-size: 14px; }
        .stat-card .number { font-size: 32px; font-weight: bold; color: #1a237e; }
        .progress-card { background: white; padding: 20px; border-radius: 10px; margin-bottom: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); border-left: 4px solid #4CAF50; }
        .progress-card .course-info { display: flex; align-items: center; gap: 15px; flex-wrap: wrap; }
        .progress-card .course-icon { font-size: 40px; }
        .progress-card .course-details { flex: 1; }
        .progress-card .course-details h3 { color: #1a237e; }
        .progress-card .course-details .meta { color: #666; font-size: 14px; }
        .progress-bar { width: 100%; height: 10px; background: #eee; border-radius: 10px; overflow: hidden; margin: 10px 0; }
        .progress-fill { height: 100%; background: #4CAF50; border-radius: 10px; transition: width 0.5s; }
        .progress-card .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(100px, 1fr)); gap: 10px; margin-top: 10px; }
        .progress-card .stats .stat { text-align: center; padding: 10px; background: #f9f9f9; border-radius: 5px; }
        .progress-card .stats .stat .number { font-size: 18px; font-weight: bold; color: #1a237e; }
        .progress-card .stats .stat .label { font-size: 12px; color: #666; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 10px; font-size: 12px; font-weight: bold; }
        .badge-high { background: #e8f5e9; color: #2e7d32; }
        .badge-medium { background: #fff3e0; color: #e65100; }
        .badge-low { background: #ffebee; color: #c62828; }
        .btn { display: inline-block; padding: 8px 20px; border-radius: 20px; text-decoration: none; font-weight: bold; font-size: 13px; border: none; cursor: pointer; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #555; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: 40px; }
        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .progress-card .course-info { flex-direction: column; text-align: center; }
            .progress-card .stats { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 480px) {
            .stats-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo"><a href="../home.php"><h1>📚 EduKids</h1></a></div>
        <nav>
            <a href="../home.php">🏠 Home</a>
            <a href="../pages/courses.php">📖 Courses</a>
            <a href="../pages/view_materials.php">📚 Materials</a>
            <a href="../pages/pupil_assignments.php">📋 Assignments</a>
            <a href="../pages/dashboard.php">📊 Dashboard</a>
            <a href="../pages/payment.php">💳 Payments</a>
            <a href="../pages/messages.php">💬 Messages</a>
            <a href="../pages/progress.php">📈 My Progress</a>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="top-bar">
                <h2>📈 My Learning Progress</h2>
                <a href="dashboard.php" class="btn btn-back">⬅️ Back</a>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <h3><?php echo $total_courses; ?></h3>
                    <p>📚 Enrolled Courses</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $avg_progress; ?>%</h3>
                    <p>📈 Average Progress</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $completed_quizzes; ?></h3>
                    <p>🏆 Quizzes Passed</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $submitted_assignments; ?></h3>
                    <p>📋 Assignments Submitted</p>
                </div>
            </div>

            <h3 style="margin-bottom: 20px;">📖 Course Progress</h3>

            <?php if (count($courses_data) > 0): ?>
                <?php foreach ($courses_data as $course): 
                    $progress = $course['progress'] ?? 0;
                    $badge_class = $progress >= 70 ? 'badge-high' : ($progress >= 40 ? 'badge-medium' : 'badge-low');
                    $avg_grade = round($course['avg_grade'] ?? 0);
                ?>
                    <div class="progress-card">
                        <div class="course-info">
                            <div class="course-icon"><?php echo $course['icon'] ?? '📚'; ?></div>
                            <div class="course-details">
                                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                                    <h3><?php echo htmlspecialchars($course['title']); ?></h3>
                                    <span class="badge <?php echo $badge_class; ?>"><?php echo $progress; ?>%</span>
                                </div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $progress; ?>%;"></div>
                                </div>
                                <div class="stats">
                                    <div class="stat">
                                        <div class="number"><?php echo $course['total_lessons'] ?? 0; ?></div>
                                        <div class="label">📖 Lessons</div>
                                    </div>
                                    <div class="stat">
                                        <div class="number"><?php echo $avg_grade; ?>%</div>
                                        <div class="label">📝 Avg Grade</div>
                                    </div>
                                    <div class="stat">
                                        <div class="number"><?php echo $course['submitted_assignments'] ?? 0; ?>/<?php echo $course['total_assignments'] ?? 0; ?></div>
                                        <div class="label">📋 Assignments</div>
                                    </div>
                                    <div class="stat">
                                        <div class="number"><?php echo $course['quizzes_passed'] ?? 0; ?></div>
                                        <div class="label">🏆 Quizzes Passed</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 40px;">
                    <p style="font-size: 20px; color: #999;">📭</p>
                    <h3 style="color: #666;">No Courses Enrolled</h3>
                    <p style="color: #999;">You haven't enrolled in any courses yet.</p>
                    <br>
                    <a href="courses.php" class="btn" style="background: #4CAF50; color: white;">Browse Courses</a>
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