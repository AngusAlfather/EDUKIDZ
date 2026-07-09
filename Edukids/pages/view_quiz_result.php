<?php
// pages/view_quiz_result.php - View quiz results

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pupil') {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$pupil_id = $_SESSION['user_id'];
$quiz_id = isset($_GET['quiz_id']) ? (int)$_GET['quiz_id'] : 0;

// Get quiz results
if ($quiz_id > 0) {
    $results_query = "SELECT r.*, q.title as quiz_title, q.passing_score,
                      (SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = q.id) as total_questions
                      FROM quiz_results r
                      JOIN quizzes q ON r.quiz_id = q.id
                      WHERE r.user_id = $pupil_id AND r.quiz_id = $quiz_id
                      ORDER BY r.taken_at DESC";
} else {
    $results_query = "SELECT r.*, q.title as quiz_title, q.passing_score,
                      (SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = q.id) as total_questions
                      FROM quiz_results r
                      JOIN quizzes q ON r.quiz_id = q.id
                      WHERE r.user_id = $pupil_id
                      ORDER BY r.taken_at DESC";
}

$results_result = mysqli_query($conn, $results_query);
$total_results = mysqli_num_rows($results_result);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Results - EduKids</title>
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
        .result-card { background: #f9f9f9; padding: 20px; border-radius: 10px; margin-bottom: 15px; border-left: 4px solid #4CAF50; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        .result-card .info h3 { color: #1a237e; }
        .result-card .info p { color: #666; font-size: 14px; }
        .result-card .info .meta { color: #999; font-size: 12px; margin-top: 5px; }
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
        .no-results { text-align: center; padding: 40px; color: #999; }
        .no-results .icon { font-size: 60px; }
        @media (max-width: 768px) { .result-card { flex-direction: column; align-items: flex-start; gap: 10px; } }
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
            <a href="../pages/view_quizzes.php">📝 Quizzes</a>
            <a href="../pages/view_quiz_result.php">📊 Quiz Results</a>
            <a href="../pages/messages.php">💬 Messages</a>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="top-bar">
                <h2>📊 My Quiz Results</h2>
                <a href="dashboard.php" class="btn btn-back">⬅️ Back</a>
            </div>

            <?php if ($total_results > 0): ?>
                <?php while ($result = mysqli_fetch_assoc($results_result)): 
                    $percentage = $result['total_questions'] > 0 ? round(($result['score'] / $result['total_questions']) * 100) : 0;
                    $passed = $percentage >= $result['passing_score'];
                ?>
                    <div class="result-card">
                        <div class="info">
                            <h3>📝 <?php echo htmlspecialchars($result['quiz_title']); ?></h3>
                            <p>Score: <strong><?php echo $result['score']; ?>/<?php echo $result['total_questions']; ?></strong> (<?php echo $percentage; ?>%)</p>
                            <div class="meta">
                                Passing Score: <?php echo $result['passing_score']; ?>%
                                | Taken: <?php echo date('M d, Y h:i A', strtotime($result['taken_at'])); ?>
                            </div>
                            <span class="badge <?php echo $passed ? 'badge-passed' : 'badge-failed'; ?>">
                                <?php echo $passed ? '✅ Passed' : '❌ Failed'; ?>
                            </span>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-results">
                    <div class="icon">📊</div>
                    <h3>No Quiz Results</h3>
                    <p>You haven't taken any quizzes yet.</p>
                    <p style="margin-top: 10px;">Go to the <a href="view_quizzes.php" style="color: #4CAF50;">Quizzes</a> page to start a quiz.</p>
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