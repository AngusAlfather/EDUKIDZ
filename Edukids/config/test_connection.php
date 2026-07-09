<?php
// test_connection.php - Test Database Connection

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include the database connection file
include 'database.php';

echo "<h1>🔍 Database Connection Test</h1>";
echo "<p>PHP Version: " . phpversion() . "</p>";

// Test 1: Check if connection works
if (isset($conn) && $conn) {
    echo "<p style='color: green; font-size: 18px;'>✅ Database connection successful!</p>";
    echo "<p>Database Name: <strong>" . htmlspecialchars($database) . "</strong></p>";
    echo "<p>Host: <strong>" . htmlspecialchars($host) . "</strong></p>";
    echo "<p>Username: <strong>" . htmlspecialchars($username) . "</strong></p>";

    // ✅ FIXED: Using mysqli_ instead of mysql_
    $mysql_version = mysqli_get_server_info($conn);
    if ($mysql_version) {
        echo "<p>MySQL Version: <strong>" . $mysql_version . "</strong></p>";
    }

    // ✅ FIXED: Using mysqli_ instead of mysql_
    if (function_exists('mysqli_ping')) {
        $ping_status = mysqli_ping($conn) ? "✅ Active" : "❌ Inactive";
        echo "<p>Connection Status: <strong>" . $ping_status . "</strong></p>";
    }
} else {
    echo "<p style='color: red; font-size: 18px;'>❌ Database connection failed!</p>";
    echo "<p>Error: " . mysqli_connect_error() . "</p>";
    exit();
}

echo "<hr>";

// Test 2: Check if tables exist
echo "<h2>📊 Checking Tables</h2>";

$tables = ['users', 'courses', 'lessons', 'enrollments'];

foreach ($tables as $table) {
    $result = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
    if ($result && mysqli_num_rows($result) > 0) {
        echo "<p style='color: green;'>✅ Table '<strong>$table</strong>' exists</p>";
    } else {
        echo "<p style='color: red;'>❌ Table '<strong>$table</strong>' does NOT exist</p>";
    }
}

echo "<hr>";

// Test 3: Check sample data
echo "<h2>📝 Sample Data</h2>";

// Check users
$user_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM users");
if ($user_result) {
    $user_count = mysqli_fetch_assoc($user_result);
    echo "<p>👤 Total Users: <strong>" . $user_count['total'] . "</strong></p>";
}

// Check courses
$course_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM courses");
if ($course_result) {
    $course_count = mysqli_fetch_assoc($course_result);
    echo "<p>📚 Total Courses: <strong>" . $course_count['total'] . "</strong></p>";
}

echo "<hr>";

// Show users
echo "<h2>👤 Users List</h2>";
$users_query = "SELECT id, fullname, email, role FROM users";
$users_result = mysqli_query($conn, $users_query);

if ($users_result && mysqli_num_rows($users_result) > 0) {
    echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>";
    echo "<tr style='background: #2196F3; color: white;'>";
    echo "<th>ID</th><th>Full Name</th><th>Email</th><th>Role</th>";
    echo "</tr>";
    
    while ($user = mysqli_fetch_assoc($users_result)) {
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . $user['fullname'] . "</td>";
        echo "<td>" . $user['email'] . "</td>";
        echo "<td>" . $user['role'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No users found in database.</p>";
}

// Show courses
echo "<h2>📚 Courses List</h2>";
$courses_query = "SELECT id, title, level, icon FROM courses";
$courses_result = mysqli_query($conn, $courses_query);

if ($courses_result && mysqli_num_rows($courses_result) > 0) {
    echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>";
    echo "<tr style='background: #4CAF50; color: white;'>";
    echo "<th>ID</th><th>Icon</th><th>Title</th><th>Level</th>";
    echo "</tr>";
    
    while ($course = mysqli_fetch_assoc($courses_result)) {
        echo "<tr>";
        echo "<td>" . $course['id'] . "</td>";
        echo "<td>" . $course['icon'] . "</td>";
        echo "<td>" . $course['title'] . "</td>";
        echo "<td>" . $course['level'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>No courses found in database.</p>";
}

// Close connection
mysqli_close($conn);

echo "<hr>";
echo "<h2>✅ Test Complete!</h2>";
echo "<p><a href='../home.php'>🔙 Go to Homepage</a></p>";
?>