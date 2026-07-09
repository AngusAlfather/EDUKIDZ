<?php
// pages/auto_generate_report.php - Auto generate report for a specific pupil

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$pupil_id = isset($_GET['pupil_id']) ? (int)$_GET['pupil_id'] : 0;
$user_role = $_SESSION['role'];

// Check permission (parent can only see their children)
if ($user_role === 'parent') {
    $parent_id = $_SESSION['user_id'];
    $check_query = "SELECT * FROM parent_children WHERE parent_id = $parent_id AND pupil_id = $pupil_id";
    $check_result = mysqli_query($conn, $check_query);
    if (mysqli_num_rows($check_result) == 0) {
        echo "You don't have permission to view this pupil.";
        exit();
    }
}

if ($pupil_id == 0) {
    echo "No pupil selected.";
    exit();
}

$today = date('Y-m-d');
$generated = 0;
$errors = 0;
$report_data = [];

// Get pupil info
$pupil_query = "SELECT fullname FROM users WHERE id = $pupil_id";
$pupil_result = mysqli_query($conn, $pupil_query);
$pupil = mysqli_fetch_assoc($pupil_result);

// Get pupil's courses with progress
$courses_query = "SELECT c.id, c.title, c.icon,
                  e.progress,
                  (SELECT AVG(grade) FROM assignment_submissions s 
                   JOIN assignments a ON s.assignment_id = a.id 
                   WHERE a.course_id = c.id AND s.pupil_id = $pupil_id) as avg_grade,
                  (SELECT COUNT(*) FROM quiz_results qr 
                   JOIN quizzes q ON qr.quiz_id = q.id 
                   JOIN lessons l ON q.lesson_id = l.id 
                   WHERE l.course_id = c.id AND qr.user_id = $pupil_id AND qr.passed = 1) as passed_quizzes,
                  (SELECT COUNT(*) FROM lessons WHERE course_id = c.id) as total_lessons,
                  (SELECT COUNT(*) FROM assignment_submissions s 
                   JOIN assignments a ON s.assignment_id = a.id 
                   WHERE a.course_id = c.id AND s.pupil_id = $pupil_id) as submitted_assignments,
                  (SELECT COUNT(*) FROM assignments WHERE course_id = c.id) as total_assignments
                  FROM courses c 
                  JOIN enrollments e ON c.id = e.course_id 
                  WHERE e.user_id = $pupil_id AND e.status = 'active'";
$courses_result = mysqli_query($conn, $courses_query);

while ($course = mysqli_fetch_assoc($courses_result)) {
    $course_id = $course['id'];
    $progress = $course['progress'] ?? 0;
    $avg_grade = round($course['avg_grade'] ?? 0);
    $passed_quizzes = $course['passed_quizzes'] ?? 0;
    $total_lessons = $course['total_lessons'] ?? 0;
    $submitted_assignments = $course['submitted_assignments'] ?? 0;
    $total_assignments = $course['total_assignments'] ?? 0;
    
    $report_data[] = $course;
    
    // Check if report already exists for today
    $check_query = "SELECT * FROM progress_reports 
                    WHERE pupil_id = $pupil_id 
                    AND course_id = $course_id 
                    AND report_date = '$today'";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) == 0) {
        // Insert new report
        $insert_query = "INSERT INTO progress_reports 
                        (pupil_id, course_id, overall_progress, assignment_score, quiz_score, report_date) 
                        VALUES ($pupil_id, $course_id, $progress, $avg_grade, $passed_quizzes, '$today')";
        
        if (mysqli_query($conn, $insert_query)) {
            $generated++;
        } else {
            $errors++;
        }
    }
}

// Calculate overall progress
$total_progress = 0;
$course_count = count($report_data);
foreach ($report_data as $course) {
    $total_progress += $course['progress'];
}
$overall_avg = $course_count > 0 ? round($total_progress / $course_count) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auto Generate Report - EduKids</title>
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
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #555; }
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0; }
        .stat-box { background: #f5f5f5; padding: 20px; border-radius: 8px; text-align: center; }
        .stat-box .number { font-size: 32px; font-weight: bold; color: #1a237e; }
        .stat-box .label { color: #666; font-size: 14px; }
        .course-report { border: 1px solid #eee; padding: 15px; border-radius: 8px; margin-bottom: 10px; }
        .course-report .course-title { font-weight: bold; color: #1a237e; }
        .progress-bar { width: 100%; height: 8px; background: #eee; border-radius: 10px; overflow: hidden; margin: 5px 0; }
        .progress-fill { height: 100%; background: #4CAF50; border-radius: 10px; }
        .badge { display: inline-block; padding: 2px 10px; border-radius: 10px; font-size: 11px; font-weight: bold; }
        .badge-high { background: #e8f5e9; color: #2e7d32; }
        .badge-medium { background: #fff3e0; color: #e65100; }
        .badge-low { background: #ffebee; color: #c62828; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: 40px; }
        .actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 20px; }
        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: 1fr 1fr; }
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
            <?php if ($_SESSION['role'] === 'parent'): ?>
                <a href="../pages/parent_progress.php">📊 Progress</a>
            <?php endif; ?>
            <a href="../pages/messages.php">💬 Messages</a>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="top-bar">
                <h2>📊 Progress Report for <?php echo htmlspecialchars($pupil['fullname']); ?></h2>
                <?php if ($_SESSION['role'] === 'parent'): ?>
                    <a href="parent_progress.php" class="btn btn-back">⬅️ Back</a>
                <?php else: ?>
                    <a href="progress_monitor.php" class="btn btn-back">⬅️ Back</a>
                <?php endif; ?>
            </div>

            <?php if ($generated > 0): ?>
                <div class="alert alert-success">
                    ✅ Auto-generated <?php echo $generated; ?> report(s) for today!
                </div>
            <?php else: ?>
                <div class="alert alert-success">
                    ✅ Reports already exist for today. No new reports generated.
                </div>
            <?php endif; ?>

            <?php if ($errors > 0): ?>
                <div class="alert alert-error">
                    ⚠️ <?php echo $errors; ?> error(s) encountered.
                </div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-box">
                    <div class="number"><?php echo $course_count; ?></div>
                    <div class="label">📚 Courses</div>
                </div>
                <div class="stat-box">
                    <div class="number"><?php echo $overall_avg; ?>%</div>
                    <div class="label">📈 Overall Progress</div>
                </div>
                <div class="stat-box">
                    <div class="number"><?php echo $generated; ?></div>
                    <div class="label">📊 Reports Generated</div>
                </div>
            </div>

            <h3>📚 Course Details</h3>
            <?php foreach ($report_data as $course): 
                $progress = $course['progress'] ?? 0;
                $badge_class = $progress >= 70 ? 'badge-high' : ($progress >= 40 ? 'badge-medium' : 'badge-low');
                $avg_grade = round($course['avg_grade'] ?? 0);
            ?>
                <div class="course-report">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                        <span class="course-title"><?php echo $course['icon'] ?? '📚'; ?> <?php echo htmlspecialchars($course['title']); ?></span>
                        <span class="badge <?php echo $badge_class; ?>"><?php echo $progress; ?>%</span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $progress; ?>%;"></div>
                    </div>
                    <div style="display: flex; gap: 15px; flex-wrap: wrap; margin-top: 10px; font-size: 13px; color: #666;">
                        <span>📋 Assignments: <?php echo $course['submitted_assignments'] ?? 0; ?>/<?php echo $course['total_assignments'] ?? 0; ?></span>
                        <span>📝 Avg Grade: <?php echo $avg_grade; ?>%</span>
                        <span>🏆 Quizzes Passed: <?php echo $course['passed_quizzes'] ?? 0; ?></span>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="actions">
                <a href="generate_report.php?pupil_id=<?php echo $pupil_id; ?>" class="btn btn-primary">📄 View Full Report</a>
                <a href="auto_generate_report.php?pupil_id=<?php echo $pupil_id; ?>" class="btn btn-secondary">🔄 Regenerate Reports</a>
                <?php if ($_SESSION['role'] === 'parent'): ?>
                    <a href="parent_progress.php" class="btn btn-back">⬅️ Back</a>
                <?php else: ?>
                    <a href="progress_monitor.php" class="btn btn-back">⬅️ Back</a>
                <?php endif; ?>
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