<?php
// pages/pupil_assignments.php - Pupils view and submit assignments

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pupil') {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$pupil_id = $_SESSION['user_id'];

// Get assignments for pupil's enrolled courses with submission details
$assignments_query = "SELECT a.*, c.title as course_title, 
                      s.id as submission_id, s.file_path, s.grade, s.feedback, s.submitted_at,
                      CASE WHEN s.id IS NOT NULL THEN 1 ELSE 0 END as submitted
                      FROM assignments a 
                      JOIN enrollments e ON a.course_id = e.course_id 
                      JOIN courses c ON a.course_id = c.id 
                      LEFT JOIN assignment_submissions s ON a.id = s.assignment_id AND s.pupil_id = $pupil_id
                      WHERE e.user_id = $pupil_id AND e.status = 'active'
                      ORDER BY a.due_date ASC";
$assignments_result = mysqli_query($conn, $assignments_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Assignments - EduKids</title>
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
        .container { max-width: 1000px; margin: 0 auto; }
        
        .assignment-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid #4CAF50;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .assignment-card.graded {
            border-left-color: #FF9800;
        }
        .assignment-card .meta {
            color: #666;
            font-size: 14px;
            margin-top: 10px;
        }
        .assignment-card .feedback-box {
            background: #fff3e0;
            padding: 15px;
            border-radius: 8px;
            margin-top: 10px;
            border-left: 3px solid #FF9800;
        }
        .assignment-card .grade-box {
            background: #e8f5e9;
            padding: 15px;
            border-radius: 8px;
            margin-top: 10px;
            border-left: 3px solid #4CAF50;
        }
        .btn {
            padding: 8px 20px;
            border-radius: 20px;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        .btn-success { background: #4CAF50; color: white; cursor: default; }
        .btn-warning { background: #FF9800; color: white; }
        .btn-warning:hover { background: #F57C00; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: 40px; }
        .badge { display: inline-block; padding: 3px 12px; border-radius: 12px; font-size: 12px; font-weight: bold; }
        .badge-submitted { background: #e8f5e9; color: #2e7d32; }
        .badge-pending { background: #fff3e0; color: #e65100; }
        .badge-graded { background: #e3f2fd; color: #1a237e; }
        .status-icon { font-size: 18px; margin-right: 5px; }
        .actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 10px; }
        @media (max-width: 768px) {
            .assignment-card { padding: 15px; }
            .actions { flex-direction: column; }
            .btn { text-align: center; }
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
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'pupil'): ?>
                <a href="../pages/progress.php">📈 Progress</a>
            <?php endif; ?>
            <a href="../pages/messages.php">💬 Messages</a>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <div class="container">
            <h2>📋 My Assignments</h2>
            <p>View and submit your assignments.</p>

            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'submitted'): ?>
                <div style="background: #e8f5e9; color: #2e7d32; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #a5d6a7;">
                    ✅ Assignment submitted successfully!
                </div>
            <?php endif; ?>

            <?php if (mysqli_num_rows($assignments_result) > 0): ?>
                <?php while ($assignment = mysqli_fetch_assoc($assignments_result)): ?>
                    <div class="assignment-card <?php echo $assignment['grade'] !== null ? 'graded' : ''; ?>">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap;">
                            <h4><?php echo htmlspecialchars($assignment['title']); ?></h4>
                            <div>
                                <?php if ($assignment['submitted']): ?>
                                    <span class="badge badge-submitted">✅ Submitted</span>
                                    <?php if ($assignment['grade'] !== null): ?>
                                        <span class="badge badge-graded">⭐ Graded</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge badge-pending">⏳ Pending</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <p><?php echo htmlspecialchars(substr($assignment['description'], 0, 200)) . '...'; ?></p>
                        
                        <div class="meta">
                            📚 <?php echo htmlspecialchars($assignment['course_title']); ?> &nbsp;|&nbsp;
                            📅 Due: <?php echo date('M d, Y h:i A', strtotime($assignment['due_date'])); ?> &nbsp;|&nbsp;
                            ⭐ <?php echo $assignment['total_marks'] ?? 100; ?> marks
                        </div>

                        <!-- Show Grade and Feedback if submitted and graded -->
                        <?php if ($assignment['submitted'] && $assignment['grade'] !== null): ?>
                            <div class="grade-box">
                                <p><strong>📊 Grade:</strong> <span style="font-size: 20px; color: #1a237e;"><?php echo $assignment['grade']; ?>%</span></p>
                            </div>
                            <?php if ($assignment['feedback']): ?>
                                <div class="feedback-box">
                                    <p><strong>💬 Teacher's Feedback:</strong></p>
                                    <p style="margin-top: 5px;"><?php echo nl2br(htmlspecialchars($assignment['feedback'])); ?></p>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <!-- Show submission details -->
                        <?php if ($assignment['submitted']): ?>
                            <div style="margin-top: 10px; color: #666; font-size: 13px;">
                                📄 File submitted: <?php echo basename($assignment['file_path']); ?>
                                <br>📅 Submitted on: <?php echo date('M d, Y h:i A', strtotime($assignment['submitted_at'])); ?>
                            </div>
                        <?php endif; ?>

                        <!-- Action Buttons -->
                        <div class="actions">
                            <?php if ($assignment['submitted']): ?>
                                <?php if ($assignment['grade'] !== null): ?>
                                    <span style="color: #4CAF50; font-weight: bold;">✅ Completed</span>
                                <?php else: ?>
                                    <span style="color: #FF9800; font-weight: bold;">⏳ Waiting for grading...</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <form action="submit_assignment.php?id=<?php echo $assignment['id']; ?>" method="POST" enctype="multipart/form-data" style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                                    <input type="file" name="submission_file" required style="padding: 5px;">
                                    <button type="submit" class="btn btn-primary">📤 Submit</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No assignments found for your enrolled courses.</p>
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