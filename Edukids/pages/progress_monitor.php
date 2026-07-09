<?php
// pages/progress_monitor.php - Teachers monitor pupil progress

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'teacher' && $_SESSION['role'] !== 'admin')) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$teacher_id = $_SESSION['user_id'];

// Get ALL pupils (not just those with assignments)
$pupils_query = "SELECT DISTINCT u.id, u.fullname, u.email 
                 FROM users u 
                 WHERE u.role = 'pupil'
                 ORDER BY u.fullname";
$pupils_result = mysqli_query($conn, $pupils_query);

// Get selected pupil
$selected_pupil = isset($_GET['pupil_id']) ? (int)$_GET['pupil_id'] : 0;

// Get pupil progress details
$pupil_progress = [];
$pupil_name = '';
$has_enrollments = false;

if ($selected_pupil > 0) {
    $name_query = "SELECT fullname FROM users WHERE id = $selected_pupil";
    $name_result = mysqli_query($conn, $name_query);
    if ($name_result && mysqli_num_rows($name_result) > 0) {
        $pupil_name = mysqli_fetch_assoc($name_result)['fullname'];
    }
    
    // Get courses the pupil is enrolled in
    $progress_query = "SELECT c.id as course_id, c.title, c.icon,
                       e.progress as enrollment_progress,
                       (SELECT COUNT(*) FROM lessons WHERE course_id = c.id) as total_lessons,
                       (SELECT COUNT(*) FROM assignment_submissions s 
                        JOIN assignments a ON s.assignment_id = a.id 
                        WHERE a.course_id = c.id AND s.pupil_id = $selected_pupil) as submitted_assignments,
                       (SELECT COUNT(*) FROM assignments WHERE course_id = c.id) as total_assignments,
                       (SELECT AVG(grade) FROM assignment_submissions s 
                        JOIN assignments a ON s.assignment_id = a.id 
                        WHERE a.course_id = c.id AND s.pupil_id = $selected_pupil) as avg_assignment_grade,
                       (SELECT COUNT(*) FROM quiz_results qr 
                        JOIN quizzes q ON qr.quiz_id = q.id 
                        JOIN lessons l ON q.lesson_id = l.id 
                        WHERE l.course_id = c.id AND qr.user_id = $selected_pupil AND qr.passed = 1) as passed_quizzes
                       FROM courses c 
                       JOIN enrollments e ON c.id = e.course_id 
                       WHERE e.user_id = $selected_pupil AND e.status = 'active'";
    $progress_result = mysqli_query($conn, $progress_query);
    
    if (mysqli_num_rows($progress_result) > 0) {
        $has_enrollments = true;
        while ($row = mysqli_fetch_assoc($progress_result)) {
            $pupil_progress[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progress Monitoring - EduKids</title>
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
        .top-bar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 20px; }
        .top-bar h2 { color: #1a237e; }
        .filter-section { display: flex; gap: 20px; flex-wrap: wrap; margin-bottom: 30px; align-items: end; }
        .filter-section .form-group { flex: 1; min-width: 200px; }
        .filter-section .form-group label { display: block; font-weight: 600; margin-bottom: 5px; }
        .filter-section .form-group select { width: 100%; padding: 10px; border: 2px solid #ddd; border-radius: 8px; font-size: 14px; }
        .btn { display: inline-block; padding: 8px 20px; border-radius: 20px; text-decoration: none; font-weight: bold; font-size: 13px; border: none; cursor: pointer; }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #555; }
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        .progress-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-top: 20px; }
        .progress-card { background: #f9f9f9; padding: 20px; border-radius: 10px; border-left: 4px solid #4CAF50; }
        .progress-card .course-icon { font-size: 30px; }
        .progress-card h4 { color: #1a237e; margin-bottom: 10px; }
        .progress-bar { width: 100%; height: 10px; background: #eee; border-radius: 10px; overflow: hidden; margin: 10px 0; }
        .progress-fill { height: 100%; background: #4CAF50; border-radius: 10px; transition: width 0.5s; }
        .progress-card .stats { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 10px; }
        .progress-card .stats .stat { background: white; padding: 10px; border-radius: 5px; text-align: center; }
        .progress-card .stats .stat .number { font-size: 20px; font-weight: bold; color: #1a237e; }
        .progress-card .stats .stat .label { font-size: 12px; color: #666; }
        .no-pupils { text-align: center; padding: 40px; color: #999; }
        .no-pupils .icon { font-size: 60px; }
        .pupil-summary { margin-bottom: 20px; padding: 15px; background: #e3f2fd; border-radius: 8px; }
        .pupil-summary h3 { color: #1a237e; }
        .report-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 20px; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: 40px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 10px; font-size: 12px; font-weight: bold; }
        .badge-high { background: #e8f5e9; color: #2e7d32; }
        .badge-medium { background: #fff3e0; color: #e65100; }
        .badge-low { background: #ffebee; color: #c62828; }
        .no-enrollments { text-align: center; padding: 30px; background: #fff3e0; border-radius: 8px; }
        .no-enrollments .icon { font-size: 40px; }
        @media (max-width: 768px) {
            .filter-section { flex-direction: column; }
            .filter-section .form-group { min-width: auto; }
            .progress-grid { grid-template-columns: 1fr; }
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
            <a href="../pages/teacher_assignments.php">📋 Manage Assignments</a>
            <a href="../pages/progress_monitor.php">📊 Progress</a>
            <a href="../pages/messages.php">💬 Messages</a>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="top-bar">
                <h2>📊 Pupil Progress Monitoring</h2>
                <a href="dashboard.php" class="btn btn-back">⬅️ Back</a>
            </div>

            <!-- Filter Section -->
            <div class="filter-section">
                <form action="" method="GET" style="display: flex; gap: 20px; flex-wrap: wrap; width: 100%; align-items: end;">
                    <div class="form-group">
                        <label>👤 Select Pupil</label>
                        <select name="pupil_id" onchange="this.form.submit()">
                            <option value="0">-- Select Pupil --</option>
                            <?php 
                            // Reset and loop through pupils
                            mysqli_data_seek($pupils_result, 0);
                            while ($pupil = mysqli_fetch_assoc($pupils_result)): 
                            ?>
                                <option value="<?php echo $pupil['id']; ?>" <?php echo ($selected_pupil == $pupil['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($pupil['fullname']); ?> 
                                    (<?php echo htmlspecialchars($pupil['email']); ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <a href="progress_monitor.php" class="btn btn-secondary">🔄 Clear</a>
                    </div>
                </form>
            </div>

            <?php if ($selected_pupil > 0): ?>
                
                <!-- Pupil Summary -->
                <div class="pupil-summary">
                    <h3>👤 <?php echo htmlspecialchars($pupil_name); ?></h3>
                    <p>📚 <?php echo $has_enrollments ? 'Enrolled in ' . count($pupil_progress) . ' courses' : 'Not enrolled in any courses yet'; ?></p>
                </div>

                <?php if ($has_enrollments && count($pupil_progress) > 0): ?>
                    <div class="progress-grid">
                        <?php foreach ($pupil_progress as $course): ?>
                            <?php 
                            $progress = $course['enrollment_progress'] ?? 0;
                            $badge_class = $progress >= 70 ? 'badge-high' : ($progress >= 40 ? 'badge-medium' : 'badge-low');
                            $avg_grade = round($course['avg_assignment_grade'] ?? 0);
                            ?>
                            <div class="progress-card">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <h4><?php echo $course['icon'] ?? '📚'; ?> <?php echo htmlspecialchars($course['title']); ?></h4>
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
                                        <div class="number"><?php echo $course['passed_quizzes'] ?? 0; ?></div>
                                        <div class="label">🏆 Quizzes Passed</div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="report-actions">
                        <a href="generate_report.php?pupil_id=<?php echo $selected_pupil; ?>" class="btn btn-primary">📄 Generate Full Report</a>
                    </div>
                <?php elseif ($has_enrollments && count($pupil_progress) == 0): ?>
                    <div class="no-enrollments">
                        <div class="icon">📭</div>
                        <h3>No Courses Found</h3>
                        <p>This pupil is not enrolled in any courses yet.</p>
                        <p style="margin-top:10px;">Ask the pupil to enroll in courses from the Courses page.</p>
                    </div>
                <?php else: ?>
                    <div class="no-enrollments">
                        <div class="icon">📭</div>
                        <h3>Not Enrolled</h3>
                        <p>This pupil is not enrolled in any courses yet.</p>
                        <p style="margin-top:10px;">Ask the pupil to enroll in courses from the Courses page.</p>
                    </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="no-pupils">
                    <div class="icon">👤</div>
                    <h3>Select a Pupil</h3>
                    <p>Choose a pupil from the dropdown above to view their progress.</p>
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