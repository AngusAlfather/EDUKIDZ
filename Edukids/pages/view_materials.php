<?php
// view_materials.php - Pupils view and download materials

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pupil') {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$pupil_id = $_SESSION['user_id'];

// Get filters
$subject_filter = isset($_GET['subject']) ? (int)$_GET['subject'] : 0;
$class_filter = isset($_GET['class']) ? (int)$_GET['class'] : 0;

// Get subjects for filter
$subjects_result = mysqli_query($conn, "SELECT * FROM subjects ORDER BY name");

// Get classes for filter
$classes_result = mysqli_query($conn, "SELECT * FROM classes ORDER BY name");

// Build query based on filters
$query = "SELECT m.*, s.name as subject_name, c.name as class_name, u.fullname as teacher_name 
          FROM learning_materials m 
          JOIN subjects s ON m.subject_id = s.id 
          JOIN classes c ON m.class_id = c.id 
          JOIN users u ON m.teacher_id = u.id 
          WHERE 1=1";

if ($subject_filter > 0) {
    $query .= " AND m.subject_id = $subject_filter";
}
if ($class_filter > 0) {
    $query .= " AND m.class_id = $class_filter";
}

$query .= " ORDER BY m.created_at DESC";

$materials_result = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Learning Materials - EduKids</title>
    <link rel="stylesheet" href="../main.css">
    <style>
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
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
        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            align-items: end;
        }
        .filter-section .form-group { margin-bottom: 0; flex: 1; min-width: 150px; }
        .filter-section .form-group label { font-weight: 600; font-size: 14px; display: block; margin-bottom: 5px; }
        .filter-section .form-group select {
            width: 100%;
            padding: 10px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
        }
        .btn {
            padding: 10px 25px;
            border-radius: 25px;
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
        .btn-danger { background: #f44336; color: white; }
        .btn-danger:hover { background: #d32f2f; }
        .btn-sm { padding: 6px 15px; font-size: 12px; }
        
        .material-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        .material-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-left: 4px solid #4CAF50;
            transition: transform 0.3s;
        }
        .material-card:hover { transform: translateY(-3px); box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .material-card .icon { font-size: 40px; margin-bottom: 10px; }
        .material-card h4 { color: #1a237e; margin-bottom: 5px; }
        .material-card p { color: #666; font-size: 14px; margin-bottom: 10px; }
        .material-card .meta {
            font-size: 12px;
            color: #999;
            margin-top: 10px;
        }
        .material-card .actions { margin-top: 15px; display: flex; gap: 10px; flex-wrap: wrap; }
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
        .no-results { text-align: center; padding: 40px; color: #666; }
        .no-results .icon { font-size: 60px; }
        footer {
            background: #1a237e;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
        }
        .stats-row { display: flex; gap: 20px; margin-bottom: 30px; flex-wrap: wrap; }
        .stat-box {
            background: white;
            padding: 15px 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            flex: 1;
            min-width: 120px;
            text-align: center;
        }
        .stat-box h3 { color: #1a237e; font-size: 28px; }
        .stat-box p { color: #666; font-size: 14px; }
        @media (max-width: 768px) {
            .filter-section { flex-direction: column; align-items: stretch; }
            .filter-section .form-group { min-width: auto; }
            .material-grid { grid-template-columns: 1fr; }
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
            <h2>📚 Learning Materials</h2>
            <p>Browse and download learning materials organized by subject and class.</p>

            <!-- Stats -->
            <?php
            $total_materials = mysqli_num_rows($materials_result);
            // Reset the result pointer for later use
            mysqli_data_seek($materials_result, 0);
            ?>
            <div class="stats-row">
                <div class="stat-box">
                    <h3><?php echo $total_materials; ?></h3>
                    <p>📚 Total Materials</p>
                </div>
                <div class="stat-box">
                    <h3><?php 
                        $types_query = "SELECT COUNT(DISTINCT file_type) as count FROM learning_materials";
                        $types_result = mysqli_query($conn, $types_query);
                        echo mysqli_fetch_assoc($types_result)['count'];
                    ?></h3>
                    <p>📁 File Types</p>
                </div>
                <div class="stat-box">
                    <h3><?php 
                        $subjects_count = "SELECT COUNT(DISTINCT subject_id) as count FROM learning_materials";
                        $subj_result = mysqli_query($conn, $subjects_count);
                        echo mysqli_fetch_assoc($subj_result)['count'];
                    ?></h3>
                    <p>📖 Subjects</p>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-section">
                <div class="form-group">
                    <label>📖 Subject</label>
                    <select onchange="window.location.href='?subject='+this.value+'&class='+document.getElementById('class_filter').value">
                        <option value="0">All Subjects</option>
                        <?php 
                        $subjects_result2 = mysqli_query($conn, "SELECT * FROM subjects ORDER BY name");
                        while ($subject = mysqli_fetch_assoc($subjects_result2)): 
                        ?>
                            <option value="<?php echo $subject['id']; ?>" <?php echo ($subject_filter == $subject['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($subject['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>📚 Class</label>
                    <select id="class_filter" onchange="window.location.href='?subject='+document.getElementById('subject_filter')?.value+'&class='+this.value">
                        <option value="0">All Classes</option>
                        <?php 
                        $classes_result2 = mysqli_query($conn, "SELECT * FROM classes ORDER BY name");
                        while ($class = mysqli_fetch_assoc($classes_result2)): 
                        ?>
                            <option value="<?php echo $class['id']; ?>" <?php echo ($class_filter == $class['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($class['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <a href="view_materials.php" class="btn btn-secondary btn-sm">🔄 Clear Filters</a>
                </div>
            </div>

            <!-- Materials Grid -->
            <?php if ($total_materials > 0): ?>
                <div class="material-grid">
                    <?php while ($material = mysqli_fetch_assoc($materials_result)): ?>
                        <?php 
                        $icons = ['note' => '📝', 'video' => '🎬', 'assignment' => '📋', 'other' => '📁'];
                        $badges = ['note' => 'badge-note', 'video' => 'badge-video', 'assignment' => 'badge-assignment', 'other' => 'badge-other'];
                        ?>
                        <div class="material-card">
                            <div class="icon"><?php echo $icons[$material['file_type']] ?? '📁'; ?></div>
                            <h4><?php echo htmlspecialchars($material['title']); ?></h4>
                            <p><?php echo htmlspecialchars(substr($material['description'], 0, 120)) . '...'; ?></p>
                            <div class="meta">
                                📚 <?php echo htmlspecialchars($material['subject_name']); ?> &nbsp;|&nbsp;
                                📖 <?php echo htmlspecialchars($material['class_name']); ?> &nbsp;|&nbsp;
                                👨‍🏫 <?php echo htmlspecialchars($material['teacher_name']); ?>
                            </div>
                            <div style="margin-top:5px;">
                                <span class="badge <?php echo $badges[$material['file_type']] ?? 'badge-other'; ?>">
                                    <?php echo ucfirst($material['file_type']); ?>
                                </span>
                                <span style="font-size:12px; color:#999; margin-left:10px;">
                                    👁️ <?php echo $material['views']; ?> views &nbsp;|&nbsp; ⬇️ <?php echo $material['downloads']; ?> downloads
                                </span>
                            </div>
                            <div class="actions">
                                <a href="view_material.php?id=<?php echo $material['id']; ?>" class="btn btn-secondary btn-sm">👁️ View</a>
                                <a href="download_material.php?id=<?php echo $material['id']; ?>" class="btn btn-primary btn-sm">⬇️ Download</a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="no-results">
                    <div class="icon">📭</div>
                    <h3>No materials found</h3>
                    <p>Try adjusting your filters or check back later for new materials.</p>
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
if (isset($conn)) { mysqli_close($conn); }
?>