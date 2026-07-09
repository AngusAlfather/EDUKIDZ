<?php
// pages/teacher_assignments.php - Teachers manage assignments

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

// Handle assignment creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $course_id = (int)$_POST['course_id'];
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $total_marks = (int)$_POST['total_marks'];
    $due_date = mysqli_real_escape_string($conn, $_POST['due_date']);
    
    $query = "INSERT INTO assignments (course_id, teacher_id, title, description, total_marks, due_date) 
              VALUES ($course_id, $teacher_id, '$title', '$description', $total_marks, '$due_date')";
    
    if (mysqli_query($conn, $query)) {
        $success = "✅ Assignment created successfully!";
    } else {
        $error = "❌ Error: " . mysqli_error($conn);
    }
}

// Get teacher's courses
$courses_query = "SELECT c.* FROM courses c 
                  JOIN enrollments e ON c.id = e.course_id 
                  WHERE e.user_id = $teacher_id AND e.status = 'active'
                  GROUP BY c.id";
$courses_result = mysqli_query($conn, $courses_query);

// Get assignments
$assignments_query = "SELECT a.*, c.title as course_title, 
                      (SELECT COUNT(*) FROM assignment_submissions WHERE assignment_id = a.id) as submission_count
                      FROM assignments a 
                      JOIN courses c ON a.course_id = c.id 
                      WHERE a.teacher_id = $teacher_id 
                      ORDER BY a.created_at DESC";
$assignments_result = mysqli_query($conn, $assignments_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Assignments - EduKids</title>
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
        main { flex: 1; max-width: 1000px; margin: 0 auto; padding: 40px 20px; width: 100%; }
        .container { max-width: 1000px; margin: 0 auto; }
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            margin-bottom: 30px;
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
        .assignment-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            border-left: 4px solid #4CAF50;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .assignment-card .meta {
            color: #666;
            font-size: 14px;
            margin-top: 10px;
        }
        .assignment-card .actions {
            margin-top: 10px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn {
            display: inline-block;
            padding: 10px 25px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: bold;
            border: none;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
        }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        .btn-danger { background: #f44336; color: white; }
        .btn-danger:hover { background: #d32f2f; }
        .btn-sm {
            padding: 6px 15px;
            font-size: 12px;
            border-radius: 20px;
        }
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-submissions { background: #e3f2fd; color: #1a237e; }
        footer {
            background: #1a237e;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
        }
        .no-assignments { text-align: center; padding: 30px; color: #999; }
        @media (max-width: 768px) { 
            .form-container { padding: 20px; }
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
            <a href="../pages/view_materials.php">📚 Materials</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="../pages/dashboard.php">📊 Dashboard</a>
                <?php if ($_SESSION['role'] === 'teacher' || $_SESSION['role'] === 'admin'): ?>
                    <a href="../pages/teacher_materials.php">📤 Upload</a>
                    <a href="../pages/teacher_create_quiz.php">📝 Create Quiz</a>
                    <a href="../pages/teacher_assignments.php">📋 Manage Assignments</a>
                <?php endif; ?>
                <a href="../pages/messages.php">💬 Messages</a>
                <a href="../pages/logout.php">🚪 Logout</a>
            <?php else: ?>
                <a href="../pages/login.php">🔑 Login</a>
                <a href="../pages/register.php">📝 Register</a>
            <?php endif; ?>
        </nav>
    </header>

    <main>
        <div class="container">
            <h2>📋 Assignment Management</h2>
            <p>Upload and manage assignments for your students.</p>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <!-- Create Assignment Form -->
            <div class="form-container">
                <h3>➕ Upload New Assignment</h3>
                <form action="" method="POST">
                    <input type="hidden" name="action" value="create">
                    
                    <div class="form-group">
                        <label>Course</label>
                        <select name="course_id" required>
                            <option value="">Select Course</option>
                            <?php while ($course = mysqli_fetch_assoc($courses_result)): ?>
                                <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['title']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="title" placeholder="e.g., Math Homework Week 1" required>
                    </div>

                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" rows="4" placeholder="Describe the assignment..." required></textarea>
                    </div>

                    <div class="form-group">
                        <label>Total Marks</label>
                        <input type="number" name="total_marks" placeholder="100" value="100" required>
                    </div>

                    <div class="form-group">
                        <label>Due Date</label>
                        <input type="date" name="due_date" required>
                    </div>

                    <button type="submit" class="btn btn-primary">📤 Create Assignment</button>
                </form>
            </div>

            <!-- My Assignments -->
            <h3>📋 My Assignments</h3>
            <?php if (mysqli_num_rows($assignments_result) > 0): ?>
                <?php while ($assignment = mysqli_fetch_assoc($assignments_result)): ?>
                    <div class="assignment-card">
                        <h4><?php echo htmlspecialchars($assignment['title']); ?></h4>
                        <p><?php echo htmlspecialchars(substr($assignment['description'], 0, 150)) . '...'; ?></p>
                        <div class="meta">
                            📚 <?php echo htmlspecialchars($assignment['course_title']); ?> &nbsp;|&nbsp;
                            📅 Due: <?php echo date('M d, Y', strtotime($assignment['due_date'])); ?> &nbsp;|&nbsp;
                            📝 <?php echo $assignment['total_marks']; ?> marks &nbsp;|&nbsp;
                            <span class="badge badge-submissions">📄 <?php echo $assignment['submission_count']; ?> submissions</span>
                        </div>
                        <div class="actions">
                            <a href="view_assignment.php?id=<?php echo $assignment['id']; ?>" class="btn btn-secondary btn-sm">📄 View</a>
                            <a href="view_submissions.php?id=<?php echo $assignment['id']; ?>" class="btn btn-primary btn-sm">📄 View Submissions</a>
                            <a href="delete_assignment.php?id=<?php echo $assignment['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this assignment?')">🗑️ Delete</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-assignments">
                    <p>No assignments uploaded yet.</p>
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