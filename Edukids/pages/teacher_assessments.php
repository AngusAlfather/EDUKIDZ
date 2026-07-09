<?php
// teacher_assessments.php - Teachers create and manage assessments

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'teacher' && $_SESSION['role'] !== 'admin')) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$teacher_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle assessment creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $course_id = (int)$_POST['course_id'];
    $assessment_type = mysqli_real_escape_string($conn, $_POST['assessment_type']);
    $total_marks = (int)$_POST['total_marks'];
    $duration = (int)$_POST['duration'];
    $due_date = mysqli_real_escape_string($conn, $_POST['due_date']);
    
    $query = "INSERT INTO assessments (teacher_id, course_id, title, description, assessment_type, total_marks, duration, due_date) 
              VALUES ($teacher_id, $course_id, '$title', '$description', '$assessment_type', $total_marks, $duration, '$due_date')";
    
    if (mysqli_query($conn, $query)) {
        $assessment_id = mysqli_insert_id($conn);
        $success = "✅ Assessment created successfully!";
        
        // If assessment has questions, redirect to add questions
        if ($assessment_type === 'quiz' || $assessment_type === 'exam') {
            header("Location: add_assessment_questions.php?id=$assessment_id");
            exit();
        }
    } else {
        $error = "❌ Error: " . mysqli_error($conn);
    }
}

// Get courses for dropdown
$courses_query = "SELECT * FROM courses ORDER BY title";
$courses_result = mysqli_query($conn, $courses_query);

// Get teacher's assessments
$assessments_query = "SELECT a.*, c.title as course_title 
                      FROM assessments a 
                      JOIN courses c ON a.course_id = c.id 
                      WHERE a.teacher_id = $teacher_id 
                      ORDER BY a.created_at DESC";
$assessments_result = mysqli_query($conn, $assessments_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assessments - EduKids</title>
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
        .header {
            background: linear-gradient(135deg, #4CAF50, #2196F3);
            color: white;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .header .logo h1 { font-size: 28px; }
        .header .logo p { font-size: 14px; opacity: 0.9; }
        .header .logo a { text-decoration: none; color: white; }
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
        main { flex: 1; max-width: 1200px; margin: 0 auto; padding: 40px 20px; width: 100%; }
        .container { max-width: 1200px; margin: 0 auto; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .form-container h3 { color: #1a237e; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
        }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            font-family: inherit;
            box-sizing: border-box;
        }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
            border-color: #4CAF50;
            outline: none;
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
            transition: all 0.3s ease;
        }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        .btn-danger { background: #f44336; color: white; }
        .btn-danger:hover { background: #d32f2f; }
        .btn-sm { padding: 6px 15px; font-size: 12px; }
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        
        .assessment-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-left: 4px solid #4CAF50;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .assessment-card .info { flex: 1; }
        .assessment-card .info h4 { color: #1a237e; margin-bottom: 5px; }
        .assessment-card .info p { color: #666; font-size: 14px; }
        .assessment-card .info .meta {
            font-size: 12px;
            color: #999;
            margin-top: 5px;
        }
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
        }
        .badge-quiz { background: #e3f2fd; color: #1a237e; }
        .badge-exam { background: #fce4ec; color: #c62828; }
        .badge-assignment { background: #e8f5e9; color: #2e7d32; }
        .badge-project { background: #fff3e0; color: #e65100; }
        footer {
            background: #1a237e;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
        }
        @media (max-width: 768px) {
            .grid-2 { grid-template-columns: 1fr; }
            .assessment-card { flex-direction: column; align-items: flex-start; }
            .assessment-card .actions { margin-top: 10px; width: 100%; }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo">
            <a href="../home.php" style="text-decoration: none; color: white;">
                <h1>📚 EduKids</h1>
                <p style="font-size:14px; opacity:0.9;">Interactive Learning Platform</p>
            </a>
        </div>
        <nav>
            <a href="../home.php">🏠 Home</a>
            <a href="../pages/courses.php">📖 Courses</a>
            <a href="../pages/dashboard.php">📊 Dashboard</a>
            <a href="../pages/teacher_materials.php">📤 Upload</a>
            <a href="../pages/teacher_create_quiz.php">📝 Create Quiz</a>
            <a href="../pages/teacher_assessments.php">📋 Assessments</a>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a href="../admin/dashboard.php">⚙️ Admin</a>
            <?php endif; ?>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <div class="container">
            <h2>📋 Assessments Management</h2>
            <p>Create and manage assessments for your students.</p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <div class="grid-2">
                <!-- Create Assessment Form -->
                <div class="form-container">
                    <h3>➕ Create New Assessment</h3>
                    <form action="" method="POST">
                        <input type="hidden" name="action" value="create">
                        
                        <div class="form-group">
                            <label>📚 Course</label>
                            <select name="course_id" required>
                                <option value="">Select Course</option>
                                <?php while ($course = mysqli_fetch_assoc($courses_result)): ?>
                                    <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['title']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>📝 Title</label>
                            <input type="text" name="title" placeholder="e.g., Mathematics Exam 1" required>
                        </div>

                        <div class="form-group">
                            <label>📄 Description</label>
                            <textarea name="description" rows="3" placeholder="Describe the assessment..." required></textarea>
                        </div>

                        <div class="form-group">
                            <label>📊 Assessment Type</label>
                            <select name="assessment_type" required>
                                <option value="quiz">📝 Quiz</option>
                                <option value="exam">📋 Exam</option>
                                <option value="assignment">📄 Assignment</option>
                                <option value="project">📁 Project</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>⭐ Total Marks</label>
                            <input type="number" name="total_marks" value="100" min="1" required>
                        </div>

                        <div class="form-group">
                            <label>⏱️ Duration (minutes)</label>
                            <input type="number" name="duration" value="30" min="5" required>
                        </div>

                        <div class="form-group">
                            <label>📅 Due Date</label>
                            <input type="datetime-local" name="due_date" required>
                        </div>

                        <button type="submit" class="btn btn-primary">📤 Create Assessment</button>
                    </form>
                </div>

                <!-- Assessments List -->
                <div>
                    <h3>📋 My Assessments</h3>
                    <?php if (mysqli_num_rows($assessments_result) > 0): ?>
                        <?php while ($assessment = mysqli_fetch_assoc($assessments_result)): ?>
                            <?php 
                            $badge_classes = [
                                'quiz' => 'badge-quiz',
                                'exam' => 'badge-exam',
                                'assignment' => 'badge-assignment',
                                'project' => 'badge-project'
                            ];
                            $badge_class = $badge_classes[$assessment['assessment_type']] ?? 'badge-quiz';
                            ?>
                            <div class="assessment-card">
                                <div class="info">
                                    <h4><?php echo htmlspecialchars($assessment['title']); ?></h4>
                                    <p><?php echo htmlspecialchars(substr($assessment['description'], 0, 100)) . '...'; ?></p>
                                    <div class="meta">
                                        📚 <?php echo htmlspecialchars($assessment['course_title']); ?> &nbsp;|&nbsp;
                                        <span class="badge <?php echo $badge_class; ?>">
                                            <?php echo ucfirst($assessment['assessment_type']); ?>
                                        </span> &nbsp;|&nbsp;
                                        ⭐ <?php echo $assessment['total_marks']; ?> marks &nbsp;|&nbsp;
                                        ⏱️ <?php echo $assessment['duration']; ?> min
                                    </div>
                                </div>
                                <div class="actions">
                                    <a href="view_assessment.php?id=<?php echo $assessment['id']; ?>" class="btn btn-secondary btn-sm">👁️ View</a>
                                    <a href="add_assessment_questions.php?id=<?php echo $assessment['id']; ?>" class="btn btn-primary btn-sm">📝 Add Questions</a>
                                    <a href="assessment_results.php?id=<?php echo $assessment['id']; ?>" class="btn btn-secondary btn-sm">📊 Results</a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p>No assessments created yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <p>&copy; 2026 EduKids. All rights reserved. | Built with ❤️ for primary education</p>
    </footer>
</body>
</html>

<?php
if (isset($conn)) { mysqli_close($conn); }
?>