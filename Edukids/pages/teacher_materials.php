<?php
// teacher_materials.php - Teachers upload learning materials

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'teacher' && $_SESSION['role'] !== 'admin')) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$teacher_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload') {
    $subject_id = (int)$_POST['subject_id'];
    $class_id = (int)$_POST['class_id'];
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $file_type = mysqli_real_escape_string($conn, $_POST['file_type']);
    
    // Handle file upload
    if (isset($_FILES['material_file']) && $_FILES['material_file']['error'] === 0) {
        $file = $_FILES['material_file'];
        $file_name = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file['name']);
        $file_size = $file['size'];
        $file_tmp = $file['tmp_name'];
        
        // Create upload directory if it doesn't exist
        $upload_dir = '../uploads/materials/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_path = $upload_dir . $file_name;
        
        // Move uploaded file
        if (move_uploaded_file($file_tmp, $file_path)) {
            // Save to database
            $query = "INSERT INTO learning_materials (teacher_id, subject_id, class_id, title, description, file_path, file_type, file_size) 
                      VALUES ($teacher_id, $subject_id, $class_id, '$title', '$description', '$file_path', '$file_type', '$file_size')";
            
            if (mysqli_query($conn, $query)) {
                $success = "✅ Material uploaded successfully!";
            } else {
                $error = "❌ Database error: " . mysqli_error($conn);
            }
        } else {
            $error = "❌ Failed to upload file.";
        }
    } else {
        $error = "❌ Please select a file to upload.";
    }
}

// Get subjects and classes for dropdowns
$subjects_result = mysqli_query($conn, "SELECT * FROM subjects ORDER BY name");
$classes_result = mysqli_query($conn, "SELECT * FROM classes ORDER BY name");

// Get teacher's uploaded materials
$materials_query = "SELECT m.*, s.name as subject_name, c.name as class_name 
                    FROM learning_materials m 
                    JOIN subjects s ON m.subject_id = s.id 
                    JOIN classes c ON m.class_id = c.id 
                    WHERE m.teacher_id = $teacher_id 
                    ORDER BY m.created_at DESC";
$materials_result = mysqli_query($conn, $materials_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learning Materials - EduKids</title>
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
        .form-group input[type="file"] { padding: 10px; border: 2px dashed #ddd; }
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
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        
        .material-card {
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
        .material-card .info { flex: 1; }
        .material-card .info h4 { color: #1a237e; margin-bottom: 5px; }
        .material-card .info p { color: #666; font-size: 14px; }
        .material-card .info .meta {
            font-size: 12px;
            color: #999;
            margin-top: 5px;
        }
        .material-card .actions { display: flex; gap: 10px; }
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
        }
        .badge-note { background: #e3f2fd; color: #1a237e; }
        .badge-video { background: #fce4ec; color: #c62828; }
        .badge-assignment { background: #e8f5e9; color: #2e7d32; }
        .badge-other { background: #fff3e0; color: #e65100; }
        .file-icon { font-size: 30px; margin-right: 15px; }
        footer {
            background: #1a237e;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
        }
        .section-title { margin: 30px 0 20px; color: #1a237e; }
        @media (max-width: 768px) {
            .grid-2 { grid-template-columns: 1fr; }
            .material-card { flex-direction: column; align-items: flex-start; }
            .material-card .actions { margin-top: 10px; width: 100%; }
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
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <div class="container">
            <h2>📚 Learning Materials Management</h2>
            <p>Upload and manage learning materials for your students.</p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <div class="grid-2">
                <!-- Upload Form -->
                <div class="form-container">
                    <h3>📤 Upload New Material</h3>
                    <form action="" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="upload">
                        
                        <div class="form-group">
                            <label>Subject</label>
                            <select name="subject_id" required>
                                <option value="">Select Subject</option>
                                <?php while ($subject = mysqli_fetch_assoc($subjects_result)): ?>
                                    <option value="<?php echo $subject['id']; ?>"><?php echo htmlspecialchars($subject['name']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Class</label>
                            <select name="class_id" required>
                                <option value="">Select Class</option>
                                <?php while ($class = mysqli_fetch_assoc($classes_result)): ?>
                                    <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['name']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Title</label>
                            <input type="text" name="title" placeholder="Material title" required>
                        </div>

                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" rows="3" placeholder="Describe the material..." required></textarea>
                        </div>

                        <div class="form-group">
                            <label>File Type</label>
                            <select name="file_type" required>
                                <option value="note">📝 Note</option>
                                <option value="video">🎬 Video</option>
                                <option value="assignment">📋 Assignment</option>
                                <option value="other">📁 Other</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>Upload File</label>
                            <input type="file" name="material_file" required>
                            <p style="font-size:12px; color:#999; margin-top:5px;">Supported: PDF, DOCX, MP4, JPG, PNG</p>
                        </div>

                        <button type="submit" class="btn btn-primary">📤 Upload Material</button>
                    </form>
                </div>

                <!-- Materials List -->
                <div>
                    <h3>📋 My Uploaded Materials</h3>
                    <?php if (mysqli_num_rows($materials_result) > 0): ?>
                        <?php while ($material = mysqli_fetch_assoc($materials_result)): ?>
                            <div class="material-card">
                                <div class="info">
                                    <?php 
                                    $icons = ['note' => '📝', 'video' => '🎬', 'assignment' => '📋', 'other' => '📁'];
                                    $badges = ['note' => 'badge-note', 'video' => 'badge-video', 'assignment' => 'badge-assignment', 'other' => 'badge-other'];
                                    ?>
                                    <span class="file-icon"><?php echo $icons[$material['file_type']] ?? '📁'; ?></span>
                                    <h4><?php echo htmlspecialchars($material['title']); ?></h4>
                                    <p><?php echo htmlspecialchars(substr($material['description'], 0, 100)) . '...'; ?></p>
                                    <div class="meta">
                                        📚 <?php echo htmlspecialchars($material['subject_name']); ?> &nbsp;|&nbsp;
                                        📖 <?php echo htmlspecialchars($material['class_name']); ?> &nbsp;|&nbsp;
                                        <span class="badge <?php echo $badges[$material['file_type']] ?? 'badge-other'; ?>">
                                            <?php echo ucfirst($material['file_type']); ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="actions">
                                    <a href="download_material.php?id=<?php echo $material['id']; ?>" class="btn btn-secondary" style="font-size:12px; padding:6px 15px;">⬇️ Download</a>
                                    <a href="delete_material.php?id=<?php echo $material['id']; ?>" class="btn btn-danger" style="font-size:12px; padding:6px 15px;" onclick="return confirm('Delete this material?')">🗑️ Delete</a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p>No materials uploaded yet.</p>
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