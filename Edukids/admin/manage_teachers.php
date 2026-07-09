<?php
// admin/manage_teachers.php - Manage Teachers

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}
include '../config/database.php';

// Get all teachers
$teachers_query = "SELECT * FROM users WHERE role = 'teacher' ORDER BY created_at DESC";
$teachers_result = mysqli_query($conn, $teachers_query);
$total_teachers = mysqli_num_rows($teachers_result);

// Delete teacher
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM users WHERE id = $delete_id AND role = 'teacher'");
    header("Location: manage_teachers.php?msg=deleted");
    exit();
}

// Get success message
$msg = isset($_GET['msg']) ? $_GET['msg'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Teachers - EduKids</title>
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
        .header-section { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 20px; }
        .header-section h2 { color: #1a237e; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #1a237e; color: white; }
        tr:hover { background: #f5f5f5; }
        .btn { display: inline-block; padding: 8px 20px; border-radius: 20px; text-decoration: none; font-weight: bold; font-size: 13px; border: none; cursor: pointer; }
        .btn-primary { background: #2196F3; color: white; }
        .btn-primary:hover { background: #1976D2; }
        .btn-danger { background: #f44336; color: white; }
        .btn-danger:hover { background: #d32f2f; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #555; }
        .btn-sm { padding: 4px 12px; font-size: 12px; }
        .btn-success { background: #4CAF50; color: white; }
        .btn-success:hover { background: #388E3C; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: bold; background: #e3f2fd; color: #1a237e; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: 40px; }
        .actions { display: flex; gap: 5px; flex-wrap: wrap; }
        .stat-box { display: inline-block; background: #f5f5f5; padding: 10px 20px; border-radius: 8px; margin-right: 10px; }
        .stat-box strong { color: #1a237e; font-size: 20px; }
        @media (max-width: 768px) { table { font-size: 12px; } th, td { padding: 6px 8px; } }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo"><a href="../home.php"><h1>📚 EduKids</h1></a></div>
        <nav>
            <a href="../home.php">🏠 Home</a>
            <a href="dashboard.php">⚙️ Admin</a>
            <a href="../pages/messages.php">💬 Messages</a>
            <a href="../pages/logout.php">🚪 Logout</a>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="header-section">
                <div>
                    <h2>👨‍🏫 Teacher Management</h2>
                    <p style="color: #666; margin-top: 5px;">
                        <span class="stat-box">👨‍🏫 Total Teachers: <strong><?php echo $total_teachers; ?></strong></span>
                    </p>
                </div>
                <div>
                    <a href="../pages/register.php" class="btn btn-success" target="_blank">➕ Add Teacher</a>
                    <a href="dashboard.php" class="btn btn-back">⬅️ Back</a>
                </div>
            </div>

            <?php if ($msg === 'deleted'): ?>
                <div class="alert alert-success">✅ Teacher deleted successfully!</div>
            <?php endif; ?>

            <?php if ($total_teachers > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($teacher = mysqli_fetch_assoc($teachers_result)): ?>
                            <tr>
                                <td><?php echo $teacher['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($teacher['fullname']); ?></strong></td>
                                <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                <td><?php echo $teacher['phone'] ? htmlspecialchars($teacher['phone']) : '-'; ?></td>
                                <td><?php echo date('M d, Y', strtotime($teacher['created_at'])); ?></td>
                                <td>
                                    <div class="actions">
                                        <a href="view_teacher.php?id=<?php echo $teacher['id']; ?>" class="btn btn-primary btn-sm">👁️ View</a>
                                        <a href="manage_teachers.php?delete=<?php echo $teacher['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this teacher?')">🗑️ Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No teachers found. <a href="../pages/register.php" class="btn btn-success" target="_blank">Add a teacher</a></p>
            <?php endif; ?>
        </div>
    </main>
    <footer><p>&copy; 2026 EduKids. All rights reserved.</p></footer>
</body>
</html>