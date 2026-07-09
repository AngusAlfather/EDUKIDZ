<?php
// pages/view_submissions.php - Teacher views pupil submissions

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'teacher' && $_SESSION['role'] !== 'admin')) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$assignment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($assignment_id == 0) {
    echo "No assignment specified.";
    exit();
}

// Get assignment details
$assignment_query = "SELECT a.*, c.title as course_title 
                     FROM assignments a 
                     JOIN courses c ON a.course_id = c.id 
                     WHERE a.id = $assignment_id";
$assignment_result = mysqli_query($conn, $assignment_query);

if (mysqli_num_rows($assignment_result) == 0) {
    echo "Assignment not found.";
    exit();
}

$assignment = mysqli_fetch_assoc($assignment_result);

// Get submissions for this assignment
$submissions_query = "SELECT s.*, u.fullname as pupil_name, u.email as pupil_email 
                      FROM assignment_submissions s 
                      JOIN users u ON s.pupil_id = u.id 
                      WHERE s.assignment_id = $assignment_id 
                      ORDER BY s.submitted_at DESC";
$submissions_result = mysqli_query($conn, $submissions_query);

// Handle grading
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grade_submission'])) {
    $submission_id = (int)$_POST['submission_id'];
    $grade = (int)$_POST['grade'];
    $feedback = mysqli_real_escape_string($conn, $_POST['feedback']);
    
    $update_query = "UPDATE assignment_submissions 
                     SET grade = $grade, feedback = '$feedback', graded_at = NOW() 
                     WHERE id = $submission_id";
    
    if (mysqli_query($conn, $update_query)) {
        $success = "✅ Grade saved successfully!";
    } else {
        $error = "❌ Error saving grade: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Submissions - EduKids</title>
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
        .submission-card { border: 1px solid #eee; padding: 20px; border-radius: 8px; margin-bottom: 15px; }
        .submission-card .header-info { display: flex; justify-content: space-between; flex-wrap: wrap; margin-bottom: 10px; }
        .submission-card .submitted-file { margin: 10px 0; }
        .btn { display: inline-block; padding: 8px 20px; border-radius: 20px; text-decoration: none; font-weight: bold; font-size: 13px; border: none; cursor: pointer; }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #555; }
        .btn-sm { padding: 5px 12px; font-size: 12px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 10px; font-size: 12px; font-weight: bold; }
        .badge-graded { background: #e8f5e9; color: #2e7d32; }
        .badge-pending { background: #fff3e0; color: #e65100; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 5px; }
        .form-group input, .form-group textarea { width: 100%; padding: 10px; border: 2px solid #ddd; border-radius: 8px; font-size: 14px; box-sizing: border-box; }
        .form-group input:focus, .form-group textarea:focus { border-color: #4CAF50; outline: none; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        .grade-form { display: none; margin-top: 15px; padding: 15px; background: #f5f5f5; border-radius: 8px; }
        .grade-form.open { display: block; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: 40px; }
        .no-submissions { text-align: center; padding: 40px; color: #999; }
        .no-submissions .icon { font-size: 60px; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 20px; }
        .top-bar h2 { color: #1a237e; }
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
            <a href="../pages/messages.php">💬 Messages</a>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="top-bar">
                <div>
                    <h2>📋 Submissions for: <?php echo htmlspecialchars($assignment['title']); ?></h2>
                    <p>📚 <?php echo htmlspecialchars($assignment['course_title']); ?> | 📅 Due: <?php echo date('M d, Y', strtotime($assignment['due_date'])); ?></p>
                </div>
                <a href="teacher_assignments.php" class="btn btn-back">⬅️ Back</a>
            </div>

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if (mysqli_num_rows($submissions_result) > 0): ?>
                <?php while ($submission = mysqli_fetch_assoc($submissions_result)): ?>
                    <div class="submission-card">
                        <div class="header-info">
                            <div>
                                <h4>👤 <?php echo htmlspecialchars($submission['pupil_name']); ?></h4>
                                <p style="color: #666; font-size: 14px;">
                                    📧 <?php echo htmlspecialchars($submission['pupil_email']); ?>
                                </p>
                            </div>
                            <div style="text-align: right;">
                                <span class="badge <?php echo $submission['grade'] !== null ? 'badge-graded' : 'badge-pending'; ?>">
                                    <?php echo $submission['grade'] !== null ? '✅ Graded: ' . $submission['grade'] . '/100' : '⏳ Pending'; ?>
                                </span>
                                <p style="color: #999; font-size: 12px; margin-top: 5px;">
                                    Submitted: <?php echo date('M d, Y h:i A', strtotime($submission['submitted_at'])); ?>
                                </p>
                            </div>
                        </div>

                        <div class="submitted-file">
                            <p><strong>📄 File:</strong> <?php echo basename($submission['file_path']); ?></p>
                            <a href="download_submission.php?id=<?php echo $submission['id']; ?>" class="btn btn-secondary btn-sm">⬇️ Download</a>
                        </div>

                        <?php if ($submission['feedback']): ?>
                            <div style="margin-top: 10px; background: #f5f5f5; padding: 10px; border-radius: 5px;">
                                <p><strong>💬 Feedback:</strong> <?php echo htmlspecialchars($submission['feedback']); ?></p>
                            </div>
                        <?php endif; ?>

                        <button onclick="toggleGradeForm(<?php echo $submission['id']; ?>)" class="btn btn-primary btn-sm" style="margin-top: 10px;">
                            <?php echo $submission['grade'] !== null ? '✏️ Update Grade' : '✏️ Grade'; ?>
                        </button>

                        <div class="grade-form" id="grade-form-<?php echo $submission['id']; ?>">
                            <form action="" method="POST">
                                <input type="hidden" name="submission_id" value="<?php echo $submission['id']; ?>">
                                <div class="form-group">
                                    <label>Grade /100</label>
                                    <input type="number" name="grade" min="0" max="100" value="<?php echo $submission['grade'] ?? ''; ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Feedback</label>
                                    <textarea name="feedback" rows="3" placeholder="Provide feedback..."><?php echo htmlspecialchars($submission['feedback'] ?? ''); ?></textarea>
                                </div>
                                <button type="submit" name="grade_submission" class="btn btn-primary">💾 Save Grade</button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-submissions">
                    <div class="icon">📭</div>
                    <h3>No submissions yet</h3>
                    <p>Pupils haven't submitted this assignment yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <p>&copy; 2026 EduKids. All rights reserved.</p>
    </footer>

    <script>
        function toggleGradeForm(id) {
            const form = document.getElementById('grade-form-' + id);
            if (form.classList.contains('open')) {
                form.classList.remove('open');
            } else {
                form.classList.add('open');
            }
        }
    </script>
</body>
</html>

<?php
if (isset($conn)) {
    mysqli_close($conn);
}
?>