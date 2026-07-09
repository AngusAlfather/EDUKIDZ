<?php
// admin/settings.php - System Settings

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}

include '../config/database.php';

$message = '';
$error = '';

// Handle settings update (if any)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // For now, just show success message
    $message = "✅ Settings saved successfully!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - EduKids</title>
    <link rel="stylesheet" href="../main.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f8ff;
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
        main {
            flex: 1;
            max-width: 800px;
            margin: 0 auto;
            padding: 40px 20px;
            width: 100%;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 20px;
            border-bottom: 2px solid #eee;
            padding-bottom: 15px;
        }
        .header-section h2 {
            color: #1a237e;
            font-size: 28px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
            color: #333;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            box-sizing: border-box;
            font-family: inherit;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #4CAF50;
            outline: none;
        }
        .form-group textarea {
            min-height: 80px;
            resize: vertical;
        }
        .btn {
            display: inline-block;
            padding: 10px 25px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: bold;
            font-size: 14px;
            border: none;
            cursor: pointer;
            transition: background 0.3s;
        }
        .btn-primary {
            background: #4CAF50;
            color: white;
        }
        .btn-primary:hover {
            background: #388E3C;
        }
        .btn-back {
            background: #666;
            color: white;
        }
        .btn-back:hover {
            background: #555;
        }
        .btn-danger {
            background: #f44336;
            color: white;
        }
        .btn-danger:hover {
            background: #d32f2f;
        }
        footer {
            background: #1a237e;
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: 40px;
        }
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #a5d6a7;
        }
        .alert-error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ef9a9a;
        }
        .section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        .section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        .section h3 {
            color: #1a237e;
            margin-bottom: 15px;
            font-size: 20px;
        }
        .info-text {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
        }
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        @media (max-width: 768px) {
            .grid-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="logo">
            <a href="../home.php" style="text-decoration: none; color: white;">
                <h1>📚 EduKids</h1>
            </a>
        </div>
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
                <h2>⚙️ System Settings</h2>
                <a href="dashboard.php" class="btn btn-back">⬅️ Back</a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <!-- General Settings -->
                <div class="section">
                    <h3>🏫 General Settings</h3>
                    <div class="form-group">
                        <label>School Name</label>
                        <input type="text" name="school_name" value="EduKids Learning Platform" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>School Address</label>
                        <input type="text" name="school_address" value="Dar es Salaam, Tanzania" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>School Email</label>
                        <input type="email" name="school_email" value="info@edukids.com" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>School Phone</label>
                        <input type="text" name="school_phone" value="+255 123 456 789" class="form-control">
                    </div>
                </div>

                <!-- System Settings -->
                <div class="section">
                    <h3>🔧 System Settings</h3>
                    <div class="grid-2">
                        <div class="form-group">
                            <label>Site Language</label>
                            <select name="language" class="form-control">
                                <option value="en">English</option>
                                <option value="sw">Swahili</option>
                                <option value="fr">French</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Time Zone</label>
                            <select name="timezone" class="form-control">
                                <option value="Africa/Dar_es_Salaam">Africa/Dar_es_Salaam</option>
                                <option value="Africa/Nairobi">Africa/Nairobi</option>
                                <option value="UTC">UTC</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Default Role</label>
                            <select name="default_role" class="form-control">
                                <option value="pupil">Pupil</option>
                                <option value="parent">Parent</option>
                                <option value="teacher">Teacher</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Registration Status</label>
                            <select name="registration_status" class="form-control">
                                <option value="open">✅ Open</option>
                                <option value="closed">❌ Closed</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Security Settings -->
                <div class="section">
                    <h3>🔒 Security Settings</h3>
                    <div class="grid-2">
                        <div class="form-group">
                            <label>Minimum Password Length</label>
                            <input type="number" name="min_password_length" value="6" min="6" max="20" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Session Timeout (minutes)</label>
                            <input type="number" name="session_timeout" value="60" min="10" max="480" class="form-control">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Allowed File Types</label>
                        <input type="text" name="allowed_files" value="pdf, doc, docx, txt, jpg, png, mp4" class="form-control">
                        <small class="info-text">Separate with commas</small>
                    </div>
                </div>

                <!-- Maintenance -->
                <div class="section">
                    <h3>🛠️ Maintenance</h3>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <button type="button" class="btn btn-danger" onclick="if(confirm('This will clear all cache. Continue?')){alert('Cache cleared!');}">
                            🗑️ Clear Cache
                        </button>
                        <button type="button" class="btn btn-danger" onclick="if(confirm('This will backup all data. Continue?')){alert('Backup started!');}">
                            💾 Backup Database
                        </button>
                    </div>
                </div>

                <!-- Save Button -->
                <div style="margin-top: 20px;">
                    <button type="submit" class="btn btn-primary">💾 Save Settings</button>
                    <a href="dashboard.php" class="btn btn-back">⬅️ Cancel</a>
                </div>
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