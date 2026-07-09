<?php
// teacher_create_quiz.php - Teachers can create tests

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is a teacher or admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'teacher' && $_SESSION['role'] !== 'admin')) {
    header("Location: login.php");
    exit();
}

// Include database connection
include '../config/database.php';

// Initialize variables
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quiz_title = mysqli_real_escape_string($conn, $_POST['quiz_title']);
    $passing_score = (int)$_POST['passing_score'];
    $questions = $_POST['questions'];

    // Insert quiz
    $query = "INSERT INTO quizzes (lesson_id, title, passing_score)
              VALUES (0, '$quiz_title', $passing_score)";

    if (mysqli_query($conn, $query)) {
        $quiz_id = mysqli_insert_id($conn);
        
        // Insert questions
        $question_count = 0;
        foreach ($questions as $q) {
            $question = mysqli_real_escape_string($conn, $q['question']);
            $option_a = mysqli_real_escape_string($conn, $q['option_a']);
            $option_b = mysqli_real_escape_string($conn, $q['option_b']);
            $option_c = mysqli_real_escape_string($conn, $q['option_c']);
            $option_d = mysqli_real_escape_string($conn, $q['option_d']);
            $correct = mysqli_real_escape_string($conn, $q['correct']);

            $q_query = "INSERT INTO quiz_questions (quiz_id, question, option_a, option_b, option_c, option_d, correct_answer)
                        VALUES ($quiz_id, '$question', '$option_a', '$option_b', '$option_c', '$option_d', '$correct')";

            if (mysqli_query($conn, $q_query)) {
                $question_count++;
            }
        }
        
        $success = "✅ Quiz created successfully with $question_count questions!";
    } else {
        $error = "❌ Error creating quiz: " . mysqli_error($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Quiz - EduKids</title>
    <link rel="stylesheet" href="../main.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f0f8ff;
            color: #333;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        header {
            background: linear-gradient(135deg, #4CAF50, #2196F3);
            color: white;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        header .logo h1 { font-size: 28px; }
        header .logo p { font-size: 14px; opacity: 0.9; }
        header .logo a { text-decoration: none; color: white; }
        nav { display: flex; gap: 10px; flex-wrap: wrap; }
        nav a {
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 25px;
            background: rgba(255,255,255,0.15);
            transition: all 0.3s ease;
        }
        nav a:hover { background: rgba(255,255,255,0.35); }
        main { flex: 1; max-width: 900px; margin: 0 auto; padding: 40px 20px; width: 100%; }
        .form-container {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .form-container h2 { color: #1a237e; margin-bottom: 10px; text-align: center; }
        .form-container > p { text-align: center; color: #666; margin-bottom: 25px; }
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
            color: #333;
        }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #ddd;
            border-radius: 10px;
            font-size: 16px;
            font-family: inherit;
            box-sizing: border-box;
        }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
            border-color: #4CAF50;
            outline: none;
        }
        .options-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .question-block {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 1px solid #eee;
        }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: bold;
            border: none;
            cursor: pointer;
            font-size: 16px;
        }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        .btn-danger {
            background: #f44336;
            color: white;
            padding: 5px 15px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            margin-top: 10px;
        }
        .btn-danger:hover { background: #d32f2f; }
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        footer {
            background: #1a237e;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
        }
        hr { margin: 20px 0; border: none; border-top: 1px solid #eee; }
        h3 { color: #1a237e; margin-bottom: 20px; }
    </style>
</head>
<body>
    <header>
        <div class="logo">
            <a href="../home.php" style="text-decoration: none; color: white;">
                <h1>📚 EduKids</h1>
                <p>Interactive Learning for Primary Pupils</p>
            </a>
        </div>
        <nav>
            <a href="../home.php">🏠 Home</a>
            <a href="../pages/courses.php">📖 Courses</a>
            <a href="../pages/dashboard.php">📊 Dashboard</a>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a href="../admin/dashboard.php">⚙️ Admin</a>
            <?php endif; ?>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <section class="form-container">
            <h2>📝 Create New Test</h2>
            <p>Create a test/quiz for your students.</p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="form-group">
                    <label>Quiz Title</label>
                    <input type="text" name="quiz_title" placeholder="e.g., Mathematics Quiz 1" required>
                </div>

                <div class="form-group">
                    <label>Passing Score (%)</label>
                    <input type="number" name="passing_score" value="70" min="0" max="100" required>
                </div>

                <h3>📝 Questions</h3>
                <div id="questions-container">
                    <div class="question-block">
                        <div class="form-group">
                            <label>Question 1</label>
                            <textarea name="questions[0][question]" rows="2" placeholder="Enter question" required></textarea>
                        </div>
                        <div class="options-grid">
                            <div class="form-group">
                                <label>Option A</label>
                                <input type="text" name="questions[0][option_a]" placeholder="Option A" required>
                            </div>
                            <div class="form-group">
                                <label>Option B</label>
                                <input type="text" name="questions[0][option_b]" placeholder="Option B" required>
                            </div>
                            <div class="form-group">
                                <label>Option C</label>
                                <input type="text" name="questions[0][option_c]" placeholder="Option C" required>
                            </div>
                            <div class="form-group">
                                <label>Option D</label>
                                <input type="text" name="questions[0][option_d]" placeholder="Option D" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Correct Answer</label>
                            <select name="questions[0][correct]" required>
                                <option value="a">A</option>
                                <option value="b">B</option>
                                <option value="c">C</option>
                                <option value="d">D</option>
                            </select>
                        </div>
                    </div>
                </div>

                <button type="button" onclick="addQuestion()" class="btn btn-secondary">➕ Add Question</button>
                <br><br>
                <button type="submit" class="btn btn-primary">📤 Create Quiz</button>
            </form>
        </section>
    </main>

    <footer>
        <p>&copy; 2026 EduKids. All rights reserved. | Built with ❤️ for primary education</p>
    </footer>

    <script>
        let questionCount = 1;

        function addQuestion() {
            const container = document.getElementById('questions-container');
            const block = document.createElement('div');
            block.className = 'question-block';
            block.innerHTML = `
                <div class="form-group">
                    <label>Question ${questionCount + 1}</label>
                    <textarea name="questions[${questionCount}][question]" rows="2" placeholder="Enter question" required></textarea>
                </div>
                <div class="options-grid">
                    <div class="form-group">
                        <label>Option A</label>
                        <input type="text" name="questions[${questionCount}][option_a]" placeholder="Option A" required>
                    </div>
                    <div class="form-group">
                        <label>Option B</label>
                        <input type="text" name="questions[${questionCount}][option_b]" placeholder="Option B" required>
                    </div>
                    <div class="form-group">
                        <label>Option C</label>
                        <input type="text" name="questions[${questionCount}][option_c]" placeholder="Option C" required>
                    </div>
                    <div class="form-group">
                        <label>Option D</label>
                        <input type="text" name="questions[${questionCount}][option_d]" placeholder="Option D" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Correct Answer</label>
                    <select name="questions[${questionCount}][correct]" required>
                        <option value="a">A</option>
                        <option value="b">B</option>
                        <option value="c">C</option>
                        <option value="d">D</option>
                    </select>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="btn-danger">🗑️ Remove Question</button>
                <hr>
            `;
            container.appendChild(block);
            questionCount++;
        }
    </script>
</body>
</html>

<?php
// Close database connection
if (isset($conn)) {
    mysqli_close($conn);
}
?>