<?php
// pages/view_quizzes.php - Pupils view available quizzes

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pupil') {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$pupil_id = $_SESSION['user_id'];

// Get ALL quizzes - simplified query
$quizzes_query = "SELECT * FROM quizzes ORDER BY created_at DESC";
$quizzes_result = mysqli_query($conn, $quizzes_query);

// Debug: Check if query worked
if (!$quizzes_result) {
    die("Query failed: " . mysqli_error($conn));
}

$total_quizzes = mysqli_num_rows($quizzes_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quizzes - EduKids</title>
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
        .quiz-card { background: #f9f9f9; padding: 20px; border-radius: 10px; margin-bottom: 15px; border-left: 4px solid #4CAF50; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        .quiz-card .info h3 { color: #1a237e; }
        .quiz-card .info p { color: #666; font-size: 14px; }
        .quiz-card .info .meta { color: #999; font-size: 12px; margin-top: 5px; }
        .btn { display: inline-block; padding: 8px 20px; border-radius: 20px; text-decoration: none; font-weight: bold; font-size: 13px; border: none; cursor: pointer; }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #555; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: 40px; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 10px; font-size: 12px; font-weight: bold; }
        .badge-passed { background: #e8f5e9; color: #2e7d32; }
        .badge-failed { background: #ffebee; color: #c62828; }
        .badge-not-taken { background: #e3f2fd; color: #1a237e; }
        .no-quizzes { text-align: center; padding: 40px; color: #999; }
        .no-quizzes .icon { font-size: 60px; }
        @media (max-width: 768px) {
            .quiz-card { flex-direction: column; align-items: flex-start; gap: 10px; }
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
            <a href="../pages/pupil_assignments.php">📋 Assignments</a>
            <a href="../pages/view_quizzes.php">📝 Quizzes</a>
            <a href="../pages/messages.php">💬 Messages</a>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="top-bar">
                <h2>📝 Available Quizzes</h2>
                <a href="dashboard.php" class="btn btn-back">⬅️ Back</a>
            </div>

            <?php if ($total_quizzes > 0): ?>
                <?php while ($quiz = mysqli_fetch_assoc($quizzes_result)): 
                    // Check if pupil has taken this quiz
                    $check_query = "SELECT * FROM quiz_results WHERE quiz_id = {$quiz['id']} AND user_id = $pupil_id";
                    $check_result = mysqli_query($conn, $check_query);
                    $has_taken = mysqli_num_rows($check_result) > 0;
                    $passed = false;
                    $last_score = 0;
                    
                    if ($has_taken) {
                        $result_row = mysqli_fetch_assoc($check_result);
                        $passed = $result_row['passed'] == 1;
                        $last_score = $result_row['score'];
                    }
                    
                    // Get question count
                    $q_count_query = "SELECT COUNT(*) as total FROM quiz_questions WHERE quiz_id = {$quiz['id']}";
                    $q_count_result = mysqli_query($conn, $q_count_query);
                    $q_count = mysqli_fetch_assoc($q_count_result)['total'];
                    
                    $status_class = $has_taken ? ($passed ? 'badge-passed' : 'badge-failed') : 'badge-not-taken';
                    $status_text = $has_taken ? ($passed ? '✅ Passed' : '❌ Failed') : '⏳ Not Taken';
                ?>
                    <div class="quiz-card">
                        <div class="info">
                            <h3>📝 <?php echo htmlspecialchars($quiz['title']); ?></h3>
                            <p>Passing Score: <?php echo $quiz['passing_score']; ?>%</p>
                            <div class="meta">
                                Questions: <?php echo $q_count; ?>
                                <?php if ($has_taken): ?>
                                    | Last Score: <?php echo $last_score; ?>/<?php echo $q_count; ?>
                                <?php endif; ?>
                            </div>
                            <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                        </div>
                        <div>
                            <?php if ($has_taken): ?>
                                <a href="view_quiz_result.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn btn-secondary">📊 View Results</a>
                            <?php else: ?>
                                <a href="take_quiz.php?id=<?php echo $quiz['id']; ?>" class="btn btn-primary">🚀 Start Quiz</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-quizzes">
                    <div class="icon">📝</div>
                    <h3>No Quizzes Available</h3>
                    <p>No quizzes have been created yet.</p>
                    <p style="margin-top: 10px;">Ask your teacher to create a quiz.</p>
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