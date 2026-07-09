<?php
// pages/take_quiz.php - Pupils take a quiz

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pupil') {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$quiz_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Debug: If no quiz ID, show error and redirect
if ($quiz_id == 0) {
    echo "<h2>Error: No quiz selected.</h2>";
    echo "<p>Please go back and select a quiz.</p>";
    echo "<a href='view_quizzes.php'>← Back to Quizzes</a>";
    exit();
}

$pupil_id = $_SESSION['user_id'];

// Check if quiz exists
$quiz_query = "SELECT * FROM quizzes WHERE id = $quiz_id";
$quiz_result = mysqli_query($conn, $quiz_query);

if (!$quiz_result || mysqli_num_rows($quiz_result) == 0) {
    echo "<h2>Error: Quiz not found.</h2>";
    echo "<p>The quiz you're looking for doesn't exist.</p>";
    echo "<a href='view_quizzes.php'>← Back to Quizzes</a>";
    exit();
}

$quiz = mysqli_fetch_assoc($quiz_result);

// Check if already taken
$check_query = "SELECT * FROM quiz_results WHERE quiz_id = $quiz_id AND user_id = $pupil_id";
$check_result = mysqli_query($conn, $check_query);
$already_taken = mysqli_num_rows($check_result) > 0;

if ($already_taken) {
    header("Location: view_quiz_result.php?quiz_id=$quiz_id");
    exit();
}

// Get questions
$questions_query = "SELECT * FROM quiz_questions WHERE quiz_id = $quiz_id ORDER BY order_number";
$questions_result = mysqli_query($conn, $questions_query);
$total_questions = mysqli_num_rows($questions_result);

if ($total_questions == 0) {
    echo "<h2>Error: No questions found for this quiz.</h2>";
    echo "<a href='view_quizzes.php'>← Back to Quizzes</a>";
    exit();
}

// Handle submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_quiz'])) {
    $answers = $_POST['answers'] ?? [];
    $score = 0;
    $total = 0;
    
    // Reset the result pointer
    mysqli_data_seek($questions_result, 0);
    
    while ($question = mysqli_fetch_assoc($questions_result)) {
        $total++;
        $q_id = $question['id'];
        $correct = $question['correct_answer'];
        
        if (isset($answers[$q_id]) && $answers[$q_id] === $correct) {
            $score++;
        }
    }
    
    $percentage = ($total > 0) ? round(($score / $total) * 100) : 0;
    $passed = $percentage >= $quiz['passing_score'];
    
    // Save result
    $insert_query = "INSERT INTO quiz_results (user_id, quiz_id, score, total_questions, passed) 
                     VALUES ($pupil_id, $quiz_id, $score, $total, " . ($passed ? 1 : 0) . ")";
    mysqli_query($conn, $insert_query);
    
    header("Location: view_quiz_result.php?quiz_id=$quiz_id");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Take Quiz - EduKids</title>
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
        main { flex: 1; max-width: 800px; margin: 0 auto; padding: 40px 20px; width: 100%; }
        .container { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        .top-bar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 20px; }
        .top-bar h2 { color: #1a237e; }
        .question-box { background: #f9f9f9; padding: 20px; border-radius: 10px; margin-bottom: 20px; border-left: 4px solid #2196F3; }
        .question-box h3 { color: #1a237e; margin-bottom: 10px; }
        .question-box .options { display: flex; flex-direction: column; gap: 8px; }
        .question-box .options label { padding: 10px 15px; background: white; border-radius: 8px; border: 2px solid #eee; cursor: pointer; transition: all 0.3s; }
        .question-box .options label:hover { border-color: #4CAF50; background: #f5f5f5; }
        .question-box .options input[type="radio"] { margin-right: 10px; }
        .btn { display: inline-block; padding: 10px 25px; border-radius: 25px; text-decoration: none; font-weight: bold; font-size: 14px; border: none; cursor: pointer; }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #555; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: 40px; }
        .progress-bar { width: 100%; height: 8px; background: #eee; border-radius: 10px; overflow: hidden; margin: 15px 0; }
        .progress-fill { height: 100%; background: #4CAF50; border-radius: 10px; transition: width 0.5s; }
        @media (max-width: 768px) { .question-box { padding: 15px; } }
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
            <a href="../pages/messages.php">💬 Messages</a>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="top-bar">
                <h2>📝 <?php echo htmlspecialchars($quiz['title']); ?></h2>
                <a href="view_quizzes.php" class="btn btn-back">⬅️ Back</a>
            </div>

            <p><strong>Passing Score:</strong> <?php echo $quiz['passing_score']; ?>%</p>
            <p><strong>Total Questions:</strong> <?php echo $total_questions; ?></p>

            <div class="progress-bar">
                <div class="progress-fill" style="width: 0%;"></div>
            </div>

            <form action="" method="POST">
                <?php $q_num = 1; ?>
                <?php while ($question = mysqli_fetch_assoc($questions_result)): ?>
                    <div class="question-box">
                        <h3>Question <?php echo $q_num; ?></h3>
                        <p><?php echo htmlspecialchars($question['question']); ?></p>
                        <div class="options">
                            <label>
                                <input type="radio" name="answers[<?php echo $question['id']; ?>]" value="a" required>
                                <?php echo htmlspecialchars($question['option_a']); ?>
                            </label>
                            <label>
                                <input type="radio" name="answers[<?php echo $question['id']; ?>]" value="b" required>
                                <?php echo htmlspecialchars($question['option_b']); ?>
                            </label>
                            <label>
                                <input type="radio" name="answers[<?php echo $question['id']; ?>]" value="c" required>
                                <?php echo htmlspecialchars($question['option_c']); ?>
                            </label>
                            <label>
                                <input type="radio" name="answers[<?php echo $question['id']; ?>]" value="d" required>
                                <?php echo htmlspecialchars($question['option_d']); ?>
                            </label>
                        </div>
                    </div>
                    <?php $q_num++; ?>
                <?php endwhile; ?>

                <button type="submit" name="submit_quiz" class="btn btn-primary">📤 Submit Quiz</button>
            </form>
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