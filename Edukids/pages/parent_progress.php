<?php
// pages/parent_progress.php - Parents view children's progress

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$parent_id = $_SESSION['user_id'];

// Get parent's children
$children_query = "SELECT pc.*, u.fullname, u.email, u.id as pupil_id 
                   FROM parent_children pc 
                   JOIN users u ON pc.pupil_id = u.id 
                   WHERE pc.parent_id = $parent_id";
$children_result = mysqli_query($conn, $children_query);

// Get selected child
$selected_child = isset($_GET['child_id']) ? (int)$_GET['child_id'] : 0;

// Get child progress
$child_progress = [];
$child_name = '';
if ($selected_child > 0) {
    $name_query = "SELECT fullname FROM users WHERE id = $selected_child";
    $name_result = mysqli_query($conn, $name_query);
    if ($name_result && mysqli_num_rows($name_result) > 0) {
        $child_name = mysqli_fetch_assoc($name_result)['fullname'];
    }
    
    $progress_query = "SELECT c.id as course_id, c.title, c.icon,
                       e.progress as enrollment_progress,
                       (SELECT COUNT(*) FROM lessons WHERE course_id = c.id) as total_lessons,
                       (SELECT COUNT(*) FROM assignment_submissions s 
                        JOIN assignments a ON s.assignment_id = a.id 
                        WHERE a.course_id = c.id AND s.pupil_id = $selected_child) as submitted_assignments,
                       (SELECT COUNT(*) FROM assignments WHERE course_id = c.id) as total_assignments,
                       (SELECT AVG(grade) FROM assignment_submissions s 
                        JOIN assignments a ON s.assignment_id = a.id 
                        WHERE a.course_id = c.id AND s.pupil_id = $selected_child) as avg_assignment_grade,
                       (SELECT COUNT(*) FROM quiz_results qr 
                        JOIN quizzes q ON qr.quiz_id = q.id 
                        JOIN lessons l ON q.lesson_id = l.id 
                        WHERE l.course_id = c.id AND qr.user_id = $selected_child AND qr.passed = 1) as passed_quizzes
                       FROM courses c 
                       JOIN enrollments e ON c.id = e.course_id 
                       WHERE e.user_id = $selected_child AND e.status = 'active'";
    $progress_result = mysqli_query($conn, $progress_query);
    
    while ($row = mysqli_fetch_assoc($progress_result)) {
        $child_progress[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Child Progress - EduKids</title>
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
        .btn { display: inline-block; padding: 8px 20px; border-radius: 20px; text-decoration: none; font-weight: bold; font-size: 13px; border: none; cursor: pointer; }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #555; }
        .btn-success { background: #4CAF50; color: white; }
        .btn-success:hover { background: #388E3C; }
        .children-list { display: flex; gap: 15px; flex-wrap: wrap; margin-bottom: 30px; }
        .child-btn { padding: 10px 25px; border-radius: 25px; border: 2px solid #ddd; background: white; cursor: pointer; font-size: 14px; font-weight: bold; transition: all 0.3s; text-decoration: none; color: #333; display: inline-block; }
        .child-btn:hover { border-color: #4CAF50; }
        .child-btn.active { background: #4CAF50; color: white; border-color: #4CAF50; }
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
        .no-children { text-align: center; padding: 40px; color: #999; }
        .no-children .icon { font-size: 60px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 10px; font-size: 12px; font-weight: bold; }
        .badge-high { background: #e8f5e9; color: #2e7d32; }
        .badge-medium { background: #fff3e0; color: #e65100; }
        .badge-low { background: #ffebee; color: #c62828; }
        .report-actions { display: flex; gap: 10px; flex-wrap: wrap; margin: 15px 0; }
        .header-section { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 15px; }
        .header-section h3 { color: #1a237e; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: 40px; }
        .info-box { background: #e3f2fd; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        @media (max-width: 768px) {
            .progress-grid { grid-template-columns: 1fr; }
            .children-list { flex-direction: column; }
            .report-actions { flex-direction: column; width: 100%; }
            .report-actions .btn { text-align: center; width: 100%; }
            .header-section { flex-direction: column; align-items: stretch; gap: 10px; }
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
            <a href="../pages/parent_progress.php">📊 Progress</a>
            <a href="../pages/messages.php">💬 Messages</a>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="top-bar">
                <h2>📊 My Children's Progress</h2>
                <a href="dashboard.php" class="btn btn-back">⬅️ Back</a>
            </div>

            <?php if (mysqli_num_rows($children_result) > 0): ?>
                <!-- Children List -->
                <div class="children-list">
                    <?php while ($child = mysqli_fetch_assoc($children_result)): ?>
                        <a href="?child_id=<?php echo $child['pupil_id']; ?>" class="child-btn <?php echo ($selected_child == $child['pupil_id']) ? 'active' : ''; ?>">
                            👤 <?php echo htmlspecialchars($child['fullname']); ?>
                        </a>
                    <?php endwhile; ?>
                </div>

                <?php if ($selected_child > 0 && !empty($child_progress)): ?>
                    
                    <!-- ===== HEADER WITH REPORT BUTTONS ===== -->
                    <div class="header-section">
                        <h3>📚 <?php echo htmlspecialchars($child_name); ?>'s Progress</h3>
                        <div class="report-actions">
                            <a href="generate_report.php?pupil_id=<?php echo $selected_child; ?>" class="btn btn-primary">📄 Full Report</a>
                            <a href="auto_generate_report.php?pupil_id=<?php echo $selected_child; ?>" class="btn btn-secondary">⚡ Auto Report</a>
                        </div>
                    </div>

                    <div class="progress-grid">
                        <?php foreach ($child_progress as $course): ?>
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
                                        <div class="number"><?php echo $course['submitted_assignments'] ?? 0; ?>/<?php echo $course['total_assignments'] ?? 0; ?></div>
                                        <div class="label">📋 Assignments</div>
                                    </div>
                                    <div class="stat">
                                        <div class="number"><?php echo $avg_grade; ?>%</div>
                                        <div class="label">📝 Avg Grade</div>
                                    </div>
                                    <div class="stat">
                                        <div class="number"><?php echo $course['passed_quizzes'] ?? 0; ?></div>
                                        <div class="label">🏆 Quizzes Passed</div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php elseif ($selected_child > 0): ?>
                    <p>No courses found for this child.</p>
                <?php else: ?>
                    <p>Select a child above to view their progress.</p>
                <?php endif; ?>
            <?php else: ?>
                <div class="no-children">
                    <div class="icon">👶</div>
                    <h3>No Children Linked</h3>
                    <p>You haven't linked any children to your account yet.</p>
                    <p style="margin-top:10px;">Contact the school administrator to link your children.</p>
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