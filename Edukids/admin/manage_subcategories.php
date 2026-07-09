<?php
// admin/manage_subcategories.php - Manage Subcategories

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}

include '../config/database.php';

$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

if ($category_id == 0) {
    header("Location: manage_categories.php");
    exit();
}

// Get category info
$cat_query = "SELECT * FROM content_categories WHERE id = $category_id";
$cat_result = mysqli_query($conn, $cat_query);
$category = mysqli_fetch_assoc($cat_result);

if (!$category) {
    header("Location: manage_categories.php");
    exit();
}

$message = '';
$error = '';

// Add Subcategory
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_subcategory'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $icon = mysqli_real_escape_string($conn, $_POST['icon']);
    
    $query = "INSERT INTO subcategories (category_id, name, description, icon) 
              VALUES ($category_id, '$name', '$description', '$icon')";
    if (mysqli_query($conn, $query)) {
        $message = "✅ Subcategory added successfully!";
    } else {
        $error = "❌ Error: " . mysqli_error($conn);
    }
}

// Delete Subcategory
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM subcategories WHERE id = $id AND category_id = $category_id");
    header("Location: manage_subcategories.php?category_id=$category_id&msg=deleted");
    exit();
}

// Get all subcategories
$subcategories_result = mysqli_query($conn, "SELECT * FROM subcategories WHERE category_id = $category_id ORDER BY name");
$msg = isset($_GET['msg']) ? $_GET['msg'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Subcategories - EduKids</title>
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
        .top-bar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 20px; }
        .top-bar h2 { color: #1a237e; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 5px; }
        .form-group input, .form-group textarea { width: 100%; padding: 10px; border: 2px solid #ddd; border-radius: 8px; font-size: 14px; box-sizing: border-box; }
        .form-group input:focus, .form-group textarea:focus { border-color: #4CAF50; outline: none; }
        .btn { display: inline-block; padding: 8px 20px; border-radius: 20px; text-decoration: none; font-weight: bold; font-size: 13px; border: none; cursor: pointer; }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        .btn-danger { background: #f44336; color: white; }
        .btn-danger:hover { background: #d32f2f; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #555; }
        .btn-sm { padding: 4px 12px; font-size: 11px; }
        .card { background: #f9f9f9; padding: 15px; border-radius: 8px; margin-bottom: 10px; border-left: 4px solid #4CAF50; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        .card .info h4 { color: #1a237e; }
        .card .info p { color: #666; font-size: 13px; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        .actions { display: flex; gap: 5px; flex-wrap: wrap; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: 40px; }
        .category-badge { display: inline-block; padding: 3px 12px; border-radius: 15px; background: #e3f2fd; color: #1a237e; font-size: 13px; }
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #1a237e; color: white; }
        tr:hover { background: #f5f5f5; }
        @media (max-width: 768px) {
            .grid-2 { grid-template-columns: 1fr; }
        }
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
            <div class="top-bar">
                <div>
                    <h2>📂 Subcategories: <?php echo htmlspecialchars($category['name']); ?></h2>
                    <p><span class="category-badge"><?php echo $category['icon'] ?? '📚'; ?> <?php echo htmlspecialchars($category['name']); ?></span></p>
                </div>
                <div>
                    <a href="manage_categories.php" class="btn btn-back">⬅️ Back to Categories</a>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if ($msg === 'deleted'): ?>
                <div class="alert alert-success">✅ Subcategory deleted successfully!</div>
            <?php endif; ?>

            <div class="grid-2">
                <!-- Add Subcategory Form -->
                <div>
                    <h3>➕ Add New Subcategory</h3>
                    <form action="" method="POST">
                        <div class="form-group">
                            <label>Subcategory Name</label>
                            <input type="text" name="name" placeholder="e.g., Arithmetic" required>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" rows="3" placeholder="Subcategory description..."></textarea>
                        </div>
                        <div class="form-group">
                            <label>Icon</label>
                            <input type="text" name="icon" placeholder="e.g., math, english, science" value="file">
                        </div>
                        <button type="submit" name="add_subcategory" class="btn btn-primary">➕ Add Subcategory</button>
                    </form>
                </div>

                <!-- Subcategories List -->
                <div>
                    <h3>📋 Subcategories</h3>
                    <?php if (mysqli_num_rows($subcategories_result) > 0): ?>
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Icon</th>
                                        <th>Name</th>
                                        <th>Description</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($sub = mysqli_fetch_assoc($subcategories_result)): ?>
                                        <tr>
                                            <td style="font-size: 24px;"><?php echo $sub['icon'] ?? '📄'; ?></td>
                                            <td><strong><?php echo htmlspecialchars($sub['name']); ?></strong></td>
                                            <td><?php echo htmlspecialchars(substr($sub['description'] ?? '', 0, 40)) . '...'; ?></td>
                                            <td>
                                                <a href="manage_subcategories.php?delete=<?php echo $sub['id']; ?>&category_id=<?php echo $category_id; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this subcategory?')">🗑️</a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p>No subcategories found for <?php echo htmlspecialchars($category['name']); ?>.</p>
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
if (isset($conn)) {
    mysqli_close($conn);
}
?>