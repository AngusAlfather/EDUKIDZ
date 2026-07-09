<?php
// admin/auto_generate_reports.php - Auto generate progress reports

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Allow running without login (for cron jobs)
$cron_mode = isset($_GET['cron']) && $_GET['cron'] == '1';

if (!$cron_mode && (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin')) {
    header("Location: ../pages/login.php");
    exit();
}

include '../config/database.php';

$today = date('Y-m-d');
$generated = 0;
$errors = 0;

// Get all active pupils
$pupils_query = "SELECT DISTINCT u.id, u.fullname 
                 FROM users u 
                 JOIN enrollments e ON u.id = e.user_id 
                 WHERE u.role = 'pupil' AND e.status = 'active'";
$pupils_result = mysqli_query($conn, $pupils_query);

while ($pupil = mysqli_fetch_assoc($pupils_result)) {
    $pupil_id = $pupil['id'];
    
    // Get pupil's courses
    $courses_query = "SELECT c.id, c.title,
                      e.progress,
                      (SELECT AVG(grade) FROM assignment_submissions s 
                       JOIN assignments a ON s.assignment_id = a.id 
                       WHERE a.course_id = c.id AND s.pupil_id = $pupil_id) as avg_grade,
                      (SELECT COUNT(*) FROM quiz_results qr 
                       JOIN quizzes q ON qr.quiz_id = q.id 
                       JOIN lessons l ON q.lesson_id = l.id 
                       WHERE l.course_id = c.id AND qr.user_id = $pupil_id AND qr.passed = 1) as passed_quizzes
                      FROM courses c 
                      JOIN enrollments e ON c.id = e.course_id 
                      WHERE e.user_id = $pupil_id AND e.status = 'active'";
    $courses_result = mysqli_query($conn, $courses_query);
    
    while ($course = mysqli_fetch_assoc($courses_result)) {
        $course_id = $course['id'];
        $progress = $course['progress'] ?? 0;
        $avg_grade = round($course['avg_grade'] ?? 0);
        $passed_quizzes = $course['passed_quizzes'] ?? 0;
        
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
}

// If running in cron mode, just output text
if ($cron_mode) {
    echo "✅ Auto-generated $generated reports. Errors: $errors\n";
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Auto Generate Reports - EduKids</title>
    <link rel="stylesheet" href="../main.css">
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f8ff; padding: 40px; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .container { background: white; padding: 40px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); max-width: 600px; text-align: center; }
        h1 { color: #1a237e; }
        .number { font-size: 48px; font-weight: bold; color: #4CAF50; }
        .errors { color: #f44336; }
        .btn { display: inline-block; padding: 10px 25px; border-radius: 25px; text-decoration: none; font-weight: bold; margin-top: 20px; }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #555; }
    </style>
</head>
<body>
    <div class="container">
        <h1>📊 Auto-Generate Reports</h1>
        <p>Reports are automatically generated for all active pupils.</p>
        
        <div style="margin: 30px 0;">
            <div class="number"><?php echo $generated; ?></div>
            <p>Reports Generated</p>
        </div>
        
        <?php if ($errors > 0): ?>
            <div style="color: #f44336; margin: 10px 0;">
                ⚠️ <?php echo $errors; ?> errors encountered
            </div>
        <?php endif; ?>
        
        <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
            <a href="auto_generate_reports.php" class="btn btn-primary">🔄 Run Again</a>
            <a href="dashboard.php" class="btn btn-back">⬅️ Back to Admin</a>
        </div>
        
        <div style="margin-top: 20px; padding: 15px; background: #f5f5f5; border-radius: 8px; text-align: left;">
            <h4>📋 How to Schedule Automatic Reports:</h4>
            <p style="font-size: 13px; color: #666; margin-top: 10px;">
                <strong>For Windows (Task Scheduler):</strong><br>
                Create a task to run: <code>php C:\xampp\htdocs\Edukids\admin\auto_generate_reports.php?cron=1</code>
            </p>
            <p style="font-size: 13px; color: #666; margin-top: 10px;">
                <strong>For Linux (Cron Job):</strong><br>
                <code>0 0 * * * php /var/www/html/Edukids/admin/auto_generate_reports.php?cron=1</code>
            </p>
        </div>
    </div>
</body>
</html>

<?php
if (isset($conn)) {
    mysqli_close($conn);
}
?>