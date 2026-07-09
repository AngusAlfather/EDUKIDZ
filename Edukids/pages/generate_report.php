<?php
// pages/generate_report.php - Generate progress report

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'teacher' && $_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'parent')) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$pupil_id = isset($_GET['pupil_id']) ? (int)$_GET['pupil_id'] : 0;

if ($pupil_id == 0) {
    echo "No pupil selected.";
    exit();
}

// Get pupil info
$pupil_query = "SELECT fullname, email FROM users WHERE id = $pupil_id";
$pupil_result = mysqli_query($conn, $pupil_query);
$pupil = mysqli_fetch_assoc($pupil_result);

// Get progress data
$progress_query = "SELECT c.id, c.title, c.icon,
                   e.progress as enrollment_progress,
                   (SELECT COUNT(*) FROM lessons WHERE course_id = c.id) as total_lessons,
                   (SELECT COUNT(*) FROM assignment_submissions s 
                    JOIN assignments a ON s.assignment_id = a.id 
                    WHERE a.course_id = c.id AND s.pupil_id = $pupil_id) as submitted_assignments,
                   (SELECT COUNT(*) FROM assignments WHERE course_id = c.id) as total_assignments,
                   (SELECT AVG(grade) FROM assignment_submissions s 
                    JOIN assignments a ON s.assignment_id = a.id 
                    WHERE a.course_id = c.id AND s.pupil_id = $pupil_id) as avg_assignment_grade,
                   (SELECT COUNT(*) FROM quiz_results qr 
                    JOIN quizzes q ON qr.quiz_id = q.id 
                    JOIN lessons l ON q.lesson_id = l.id 
                    WHERE l.course_id = c.id AND qr.user_id = $pupil_id AND qr.passed = 1) as passed_quizzes
                   FROM courses c 
                   JOIN enrollments e ON c.id = e.course_id 
                   WHERE e.user_id = $pupil_id AND e.status = 'active'";
$progress_result = mysqli_query($conn, $progress_query);

// Calculate overall progress
$total_progress = 0;
$course_count = 0;
$courses = [];
while ($row = mysqli_fetch_assoc($progress_result)) {
    $total_progress += $row['enrollment_progress'];
    $course_count++;
    $courses[] = $row;
}
$overall_avg = $course_count > 0 ? round($total_progress / $course_count) : 0;
$report_date = date('F d, Y');

// Save report to database
if (isset($_GET['save']) && $_GET['save'] == '1') {
    foreach ($courses as $course) {
        $insert_query = "INSERT INTO progress_reports (pupil_id, course_id, total_lessons, completed_lessons, quiz_score, assignment_score, overall_progress, report_date) 
                         VALUES ($pupil_id, {$course['id']}, {$course['total_lessons']}, 0, 0, " . (round($course['avg_assignment_grade'] ?? 0)) . ", {$course['enrollment_progress']}, CURDATE())";
        mysqli_query($conn, $insert_query);
    }
    $saved = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progress Report - EduKids</title>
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
        .report-container { background: white; padding: 40px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .report-header { text-align: center; border-bottom: 2px solid #1a237e; padding-bottom: 20px; margin-bottom: 30px; }
        .report-header h1 { color: #1a237e; font-size: 28px; }
        .report-header .date { color: #666; margin-top: 5px; }
        .student-info { background: #f5f5f5; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .student-info p { margin: 5px 0; }
        .course-report { border: 1px solid #eee; padding: 15px; border-radius: 8px; margin-bottom: 15px; }
        .course-report .course-title { font-weight: bold; color: #1a237e; font-size: 18px; }
        .course-report .stats { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px; margin-top: 10px; }
        .course-report .stats .stat { text-align: center; padding: 10px; background: #f9f9f9; border-radius: 5px; }
        .course-report .stats .stat .number { font-size: 24px; font-weight: bold; color: #1a237e; }
        .course-report .stats .stat .label { font-size: 12px; color: #666; }
        .progress-bar { width: 100%; height: 10px; background: #eee; border-radius: 10px; overflow: hidden; margin: 10px 0; }
        .progress-fill { height: 100%; background: #4CAF50; border-radius: 10px; transition: width 0.5s; }
        .summary-box { background: #e3f2fd; padding: 20px; border-radius: 8px; margin-top: 20px; text-align: center; }
        .summary-box h3 { color: #1a237e; }
        .summary-box .big-number { font-size: 48px; font-weight: bold; color: #1a237e; }
        .btn { display: inline-block; padding: 10px 25px; border-radius: 25px; text-decoration: none; font-weight: bold; font-size: 14px; border: none; cursor: pointer; }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #555; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 20px; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: 40px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 10px; font-size: 12px; font-weight: bold; }
        .badge-high { background: #e8f5e9; color: #2e7d32; }
        .badge-medium { background: #fff3e0; color: #e65100; }
        .badge-low { background: #ffebee; color: #c62828; }
        @media (max-width: 768px) {
            .course-report .stats { grid-template-columns: 1fr; }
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
            <a href="../pages/dashboard.php">📊 Dashboard</a>
            <a href="../pages/messages.php">💬 Messages</a>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <div class="report-container">
            <?php if (isset($saved)): ?>
                <div class="alert alert-success">✅ Report saved successfully to database!</div>
            <?php endif; ?>

            <div class="report-header">
                <h1>📊 Progress Report</h1>
                <p class="date">Generated on: <?php echo $report_date; ?></p>
            </div>

            <div class="student-info">
                <p><strong>👤 Student:</strong> <?php echo htmlspecialchars($pupil['fullname']); ?></p>
                <p><strong>📧 Email:</strong> <?php echo htmlspecialchars($pupil['email']); ?></p>
                <p><strong>📅 Report Date:</strong> <?php echo $report_date; ?></p>
            </div>

            <?php if ($course_count > 0): ?>
                <div class="summary-box">
                    <h3>Overall Progress</h3>
                    <div class="big-number"><?php echo $overall_avg; ?>%</div>
                    <p>Average across <?php echo $course_count; ?> courses</p>
                </div>

                <h3 style="margin: 20px 0 10px 0;">📚 Course Details</h3>

                <?php foreach ($courses as $course): 
                    $progress = $course['enrollment_progress'] ?? 0;
                    $badge_class = $progress >= 70 ? 'badge-high' : ($progress >= 40 ? 'badge-medium' : 'badge-low');
                    $avg_grade = round($course['avg_assignment_grade'] ?? 0);
                ?>
                    <div class="course-report">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                            <span class="course-title"><?php echo $course['icon'] ?? '📚'; ?> <?php echo htmlspecialchars($course['title']); ?></span>
                            <span class="badge <?php echo $badge_class; ?>"><?php echo $progress; ?>% Complete</span>
                        </div>

                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $progress; ?>%;"></div>
                        </div>

                        <div class="stats">
                            <div class="stat">
                                <div class="number"><?php echo $course['submitted_assignments'] ?? 0; ?>/<?php echo $course['total_assignments'] ?? 0; ?></div>
                                <div class="label">📋 Assignments Submitted</div>
                            </div>
                            <div class="stat">
                                <div class="number"><?php echo $avg_grade; ?>%</div>
                                <div class="label">📝 Average Grade</div>
                            </div>
                            <div class="stat">
                                <div class="number"><?php echo $course['passed_quizzes'] ?? 0; ?></div>
                                <div class="label">🏆 Quizzes Passed</div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="actions">
                    <a href="generate_report.php?pupil_id=<?php echo $pupil_id; ?>&save=1" class="btn btn-primary">💾 Save Report</a>
                    <a href="javascript:window.print()" class="btn btn-secondary">🖨️ Print Report</a>
                    <a href="progress_monitor.php" class="btn btn-back">⬅️ Back</a>
                </div>
            <?php else: ?>
                <p>No courses found for this pupil.</p>
                <a href="progress_monitor.php" class="btn btn-back">⬅️ Back</a>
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