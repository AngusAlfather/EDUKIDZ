<?php
// view_material.php - View learning material details

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$material_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($material_id > 0) {
    // Get material details with joins
    $query = "SELECT m.*, s.name as subject_name, c.name as class_name, u.fullname as teacher_name 
              FROM learning_materials m 
              JOIN subjects s ON m.subject_id = s.id 
              JOIN classes c ON m.class_id = c.id 
              JOIN users u ON m.teacher_id = u.id 
              WHERE m.id = $material_id";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $material = mysqli_fetch_assoc($result);
        
        // Update view count
        $update_query = "UPDATE learning_materials SET views = views + 1 WHERE id = $material_id";
        mysqli_query($conn, $update_query);
        
        // Get file extension
        $file_extension = pathinfo($material['file_path'], PATHINFO_EXTENSION);
        $file_type = $material['file_type'];
        
        // Determine icon
        $icon = '📁';
        if ($file_type == 'video') {
            $icon = '🎬';
        } elseif ($file_type == 'note') {
            $icon = '📝';
        } elseif ($file_type == 'assignment') {
            $icon = '📋';
        }
        ?>
        
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?php echo htmlspecialchars($material['title']); ?> - EduKids</title>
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
                .container { background: white; padding: 40px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.08); }
                .material-header { display: flex; align-items: center; gap: 20px; margin-bottom: 20px; }
                .material-header .icon { font-size: 60px; }
                .material-header h2 { color: #1a237e; font-size: 28px; }
                .badge {
                    display: inline-block;
                    padding: 5px 15px;
                    border-radius: 20px;
                    font-size: 13px;
                    font-weight: bold;
                }
                .badge-note { background: #e3f2fd; color: #1a237e; }
                .badge-video { background: #fce4ec; color: #c62828; }
                .badge-assignment { background: #e8f5e9; color: #2e7d32; }
                .badge-other { background: #fff3e0; color: #e65100; }
                .meta-info { color: #666; margin: 15px 0; padding: 15px 0; border-top: 1px solid #eee; border-bottom: 1px solid #eee; }
                .meta-info p { margin: 5px 0; font-size: 14px; }
                .description { margin: 20px 0; line-height: 1.8; }
                .actions { display: flex; gap: 15px; margin-top: 30px; flex-wrap: wrap; }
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
                .btn-back { background: #666; color: white; }
                .btn-back:hover { background: #555; }
                footer {
                    background: #1a237e;
                    color: white;
                    text-align: center;
                    padding: 20px;
                    margin-top: 40px;
                }
                .file-preview {
                    background: #f9f9f9;
                    padding: 30px;
                    border-radius: 10px;
                    text-align: center;
                    margin: 20px 0;
                    border: 2px dashed #ddd;
                }
                .file-preview .big-icon { font-size: 80px; }
                .file-info { margin-top: 10px; color: #999; font-size: 14px; }
                @media (max-width: 768px) {
                    .container { padding: 20px; }
                    .material-header { flex-direction: column; text-align: center; }
                    .actions { justify-content: center; }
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
                    <a href="../pages/dashboard.php">📊 Dashboard</a>
                    <?php if (isset($_SESSION['role']) && ($_SESSION['role'] === 'teacher' || $_SESSION['role'] === 'admin')): ?>
                        <a href="../pages/teacher_materials.php">📤 Upload</a>
                        <a href="../pages/teacher_create_quiz.php">📝 Create Quiz</a>
                    <?php endif; ?>
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <a href="../admin/dashboard.php">⚙️ Admin</a>
                    <?php endif; ?>
                    <a href="../pages/messages.php">💬 Messages</a>
                    <a href="../pages/logout.php">🚪 Logout</a>
                </nav>
            </header>

            <main>
                <div class="container">
                    <div class="material-header">
                        <div class="icon"><?php echo $icon; ?></div>
                        <div>
                            <h2><?php echo htmlspecialchars($material['title']); ?></h2>
                            <span class="badge <?php echo 'badge-' . $material['file_type']; ?>">
                                <?php echo ucfirst($material['file_type']); ?>
                            </span>
                        </div>
                    </div>

                    <div class="meta-info">
                        <p>📚 Subject: <strong><?php echo htmlspecialchars($material['subject_name']); ?></strong></p>
                        <p>📖 Class: <strong><?php echo htmlspecialchars($material['class_name']); ?></strong></p>
                        <p>👨‍🏫 Uploaded by: <strong><?php echo htmlspecialchars($material['teacher_name']); ?></strong></p>
                        <p>📅 Uploaded: <strong><?php echo date('F d, Y h:i A', strtotime($material['created_at'])); ?></strong></p>
                        <p>👁️ Views: <strong><?php echo $material['views']; ?></strong> &nbsp;|&nbsp; ⬇️ Downloads: <strong><?php echo $material['downloads']; ?></strong></p>
                    </div>

                    <div class="description">
                        <h3>📝 Description</h3>
                        <p><?php echo nl2br(htmlspecialchars($material['description'])); ?></p>
                    </div>

                    <div class="file-preview">
                        <div class="big-icon"><?php echo $icon; ?></div>
                        <p><strong><?php echo basename($material['file_path']); ?></strong></p>
                        <p class="file-info">File Type: <?php echo strtoupper($file_extension); ?></p>
                    </div>

                    <div class="actions">
                        <a href="download_material.php?id=<?php echo $material['id']; ?>" class="btn btn-primary">⬇️ Download</a>
                        <a href="view_materials.php" class="btn btn-back">🔙 Back to Materials</a>
                    </div>
                </div>
            </main>

            <footer>
                <p>&copy; 2026 EduKids. All rights reserved. | Built with ❤️ for primary education</p>
            </footer>
        </body>
        </html>
        
        <?php
    } else {
        echo "<p>Material not found.</p>";
    }
} else {
    echo "<p>Invalid request.</p>";
}

if (isset($conn)) {
    mysqli_close($conn);
}
?>