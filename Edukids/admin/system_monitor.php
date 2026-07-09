<?php
// admin/system_monitor.php - System Performance & Security Monitor

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}

include '../config/database.php';

// Get system stats
$total_logs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM system_logs"))['total'];
$total_alerts = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM security_alerts"))['total'];
$unresolved_alerts = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM security_alerts WHERE is_resolved = 0"))['total'];
$total_failed_logins = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM failed_logins"))['total'];

// Get recent logs
$recent_logs = mysqli_query($conn, "SELECT * FROM system_logs ORDER BY created_at DESC LIMIT 20");

// Get security alerts
$alerts = mysqli_query($conn, "SELECT * FROM security_alerts ORDER BY created_at DESC LIMIT 10");

// Get performance metrics
$performance = mysqli_query($conn, "SELECT * FROM system_performance");

// Get failed login attempts
$failed_logins = mysqli_query($conn, "SELECT * FROM failed_logins ORDER BY attempted_at DESC LIMIT 10");

// Resolve alert
if (isset($_GET['resolve']) && is_numeric($_GET['resolve'])) {
    $alert_id = (int)$_GET['resolve'];
    mysqli_query($conn, "UPDATE security_alerts SET is_resolved = 1, resolved_at = NOW() WHERE id = $alert_id");
    header("Location: system_monitor.php?msg=resolved");
    exit();
}

// Clear logs
if (isset($_GET['clear_logs'])) {
    mysqli_query($conn, "DELETE FROM system_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    header("Location: system_monitor.php?msg=cleared");
    exit();
}

$msg = isset($_GET['msg']) ? $_GET['msg'] : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Monitor - EduKids</title>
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
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 30px; }
        .stat-card { background: #f9f9f9; padding: 20px; border-radius: 10px; text-align: center; }
        .stat-card .number { font-size: 32px; font-weight: bold; color: #1a237e; }
        .stat-card .label { color: #666; font-size: 14px; }
        .stat-card .number.danger { color: #f44336; }
        .stat-card .number.warning { color: #FF9800; }
        .stat-card .number.success { color: #4CAF50; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        .section-title { color: #1a237e; margin: 20px 0 10px 0; }
        .log-entry { padding: 8px 12px; border-bottom: 1px solid #eee; font-size: 13px; display: flex; justify-content: space-between; flex-wrap: wrap; }
        .log-entry:hover { background: #f5f5f5; }
        .log-entry .badge { padding: 2px 10px; border-radius: 10px; font-size: 11px; font-weight: bold; }
        .badge-success { background: #e8f5e9; color: #2e7d32; }
        .badge-failed { background: #ffebee; color: #c62828; }
        .badge-warning { background: #fff3e0; color: #e65100; }
        .alert-card { padding: 12px 15px; border-radius: 8px; margin-bottom: 10px; border-left: 4px solid #4CAF50; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        .alert-card.critical { border-left-color: #f44336; background: #ffebee; }
        .alert-card.high { border-left-color: #FF9800; background: #fff3e0; }
        .alert-card.medium { border-left-color: #2196F3; background: #e3f2fd; }
        .alert-card.low { border-left-color: #4CAF50; background: #e8f5e9; }
        .btn { display: inline-block; padding: 6px 15px; border-radius: 20px; text-decoration: none; font-weight: bold; font-size: 12px; border: none; cursor: pointer; }
        .btn-primary { background: #4CAF50; color: white; }
        .btn-primary:hover { background: #388E3C; }
        .btn-danger { background: #f44336; color: white; }
        .btn-danger:hover { background: #d32f2f; }
        .btn-back { background: #666; color: white; }
        .btn-back:hover { background: #555; }
        .btn-sm { padding: 4px 10px; font-size: 11px; }
        .btn-warning { background: #FF9800; color: white; }
        .btn-warning:hover { background: #F57C00; }
        footer { background: #1a237e; color: white; text-align: center; padding: 20px; margin-top: 40px; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .table-container { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { padding: 8px 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #1a237e; color: white; }
        tr:hover { background: #f5f5f5; }
        .severity-critical { color: #f44336; font-weight: bold; }
        .severity-high { color: #FF9800; font-weight: bold; }
        .severity-medium { color: #2196F3; font-weight: bold; }
        .severity-low { color: #4CAF50; font-weight: bold; }
        @media (max-width: 768px) {
            .grid-2 { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr 1fr; }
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
                <h2>📊 System Performance & Security Monitor</h2>
                <a href="dashboard.php" class="btn btn-back">⬅️ Back</a>
            </div>

            <?php if ($msg === 'resolved'): ?>
                <div class="alert alert-success">✅ Alert resolved successfully!</div>
            <?php endif; ?>
            <?php if ($msg === 'cleared'): ?>
                <div class="alert alert-success">✅ Old logs cleared successfully!</div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="number"><?php echo $total_logs; ?></div>
                    <div class="label">📋 Total Logs</div>
                </div>
                <div class="stat-card">
                    <div class="number <?php echo $unresolved_alerts > 0 ? 'danger' : 'success'; ?>"><?php echo $unresolved_alerts; ?></div>
                    <div class="label">🔔 Unresolved Alerts</div>
                </div>
                <div class="stat-card">
                    <div class="number <?php echo $total_failed_logins > 5 ? 'warning' : 'success'; ?>"><?php echo $total_failed_logins; ?></div>
                    <div class="label">❌ Failed Logins</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?php echo $total_alerts; ?></div>
                    <div class="label">🛡️ Total Alerts</div>
                </div>
            </div>

            <div class="grid-2">
                <!-- Security Alerts -->
                <div>
                    <h3 class="section-title">🛡️ Security Alerts</h3>
                    <?php if (mysqli_num_rows($alerts) > 0): ?>
                        <?php while ($alert = mysqli_fetch_assoc($alerts)): ?>
                            <div class="alert-card <?php echo $alert['severity']; ?>">
                                <div>
                                    <strong><?php echo htmlspecialchars($alert['alert_type']); ?></strong>
                                    <p style="font-size: 13px; color: #555;"><?php echo htmlspecialchars($alert['message']); ?></p>
                                    <span class="severity-<?php echo $alert['severity']; ?>"><?php echo strtoupper($alert['severity']); ?></span>
                                    <span style="font-size: 12px; color: #999; margin-left: 10px;">
                                        <?php echo $alert['ip_address'] ? 'IP: ' . $alert['ip_address'] : ''; ?>
                                    </span>
                                    <span style="font-size: 12px; color: #999; margin-left: 10px;">
                                        <?php echo date('M d, Y H:i', strtotime($alert['created_at'])); ?>
                                    </span>
                                </div>
                                <div>
                                    <?php if (!$alert['is_resolved']): ?>
                                        <a href="system_monitor.php?resolve=<?php echo $alert['id']; ?>" class="btn btn-primary btn-sm">Resolve</a>
                                    <?php else: ?>
                                        <span style="color: #4CAF50;">✅ Resolved</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p>No security alerts found.</p>
                    <?php endif; ?>
                </div>

                <!-- Failed Logins -->
                <div>
                    <h3 class="section-title">❌ Failed Login Attempts</h3>
                    <?php if (mysqli_num_rows($failed_logins) > 0): ?>
                        <div class="table-container">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Email</th>
                                        <th>IP Address</th>
                                        <th>Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($log = mysqli_fetch_assoc($failed_logins)): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($log['email']); ?></td>
                                            <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                            <td><?php echo date('M d, Y H:i', strtotime($log['attempted_at'])); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p>No failed login attempts.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Activity Logs -->
            <div style="margin-top: 30px;">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                    <h3 class="section-title">📋 Recent System Activity</h3>
                    <a href="system_monitor.php?clear_logs=1" class="btn btn-danger btn-sm" onclick="return confirm('Clear logs older than 30 days?')">🗑️ Clear Old Logs</a>
                </div>
                <?php if (mysqli_num_rows($recent_logs) > 0): ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Action</th>
                                    <th>Details</th>
                                    <th>IP</th>
                                    <th>Status</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($log = mysqli_fetch_assoc($recent_logs)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($log['username'] ?? 'System'); ?></td>
                                        <td><?php echo htmlspecialchars($log['action']); ?></td>
                                        <td><?php echo htmlspecialchars(substr($log['details'] ?? '', 0, 50)); ?></td>
                                        <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $log['status']; ?>">
                                                <?php echo ucfirst($log['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y H:i', strtotime($log['created_at'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>No logs found.</p>
                <?php endif; ?>
            </div>

            <!-- Performance Metrics -->
            <div style="margin-top: 30px;">
                <h3 class="section-title">⚡ Performance Metrics</h3>
                <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));">
                    <?php while ($metric = mysqli_fetch_assoc($performance)): ?>
                        <div class="stat-card">
                            <div class="number" style="font-size: 24px;"><?php echo htmlspecialchars($metric['metric_value']); ?></div>
                            <div class="label"><?php echo str_replace('_', ' ', ucfirst($metric['metric_name'])); ?></div>
                        </div>
                    <?php endwhile; ?>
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