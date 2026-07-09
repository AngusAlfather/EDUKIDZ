<?php
// pages/dashboard.php - User Dashboard for EduKids
include '../includes/header.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

// Check if connection exists
if (!isset($conn) || !$conn) {
    $error = "Database connection failed!";
    $enrollment_count = 0;
    $enrollments = [];
} else {
    $error = '';
    $user_id = (int)$_SESSION['user_id'];
    $role = $_SESSION['role'] ?? 'student';

    // Fetch user's enrollments
    $enrollments_query = "SELECT e.*, c.title, c.icon, c.id as course_id FROM enrollments e 
                          JOIN courses c ON e.course_id = c.id 
                          WHERE e.user_id = $user_id AND e.status = 'active'";
    $enrollments_result = mysqli_query($conn, $enrollments_query);
    
    if ($enrollments_result) {
        $enrollment_count = mysqli_num_rows($enrollments_result);
        $enrollments = [];
        while ($enrollment = mysqli_fetch_assoc($enrollments_result)) {
            $enrollments[] = $enrollment;
        }
        mysqli_free_result($enrollments_result);
    } else {
        $enrollment_count = 0;
        $enrollments = [];
    }
}

// Close connection
if (isset($conn) && $conn) {
    @mysqli_close($conn);
}
?>

<section class="dashboard">
    <h2>📊 Welcome, <?php echo htmlspecialchars($_SESSION['fullname'] ?? 'User'); ?>!</h2>
    <p>Role: <?php echo ucfirst(htmlspecialchars($_SESSION['role'] ?? 'student')); ?></p>

    <?php if (!empty($error)): ?>
        <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="dashboard-stats">
        <div class="stat-card">
            <h3><?php echo number_format($enrollment_count); ?></h3>
            <p>Enrolled Courses</p>
        </div>
        <div class="stat-card">
            <h3>0</h3>
            <p>Completed Lessons</p>
        </div>
        <div class="stat-card">
            <h3>0</h3>
            <p>Badges Earned</p>
        </div>
        <div class="stat-card">
            <h3>0%</h3>
            <p>Overall Progress</p>
        </div>
    </div>

    <div class="dashboard-section">
        <h3>📚 My Enrolled Courses</h3>
        <?php if ($enrollment_count > 0 && !empty($enrollments)): ?>
            <div class="enrolled-courses">
                <?php foreach ($enrollments as $enrollment): ?>
                    <div class="enrolled-card">
                        <div class="enrolled-icon">
                            <?php 
                            $icon = $enrollment['icon'] ?? 'book';
                            $icon_map = [
                                'math' => '🔢',
                                'english' => '📝',
                                'science' => '🔬',
                                'social' => '🌍',
                                'art' => '🎨',
                                'ict' => '💻',
                                'book' => '📚'
                            ];
                            echo isset($icon_map[$icon]) ? $icon_map[$icon] : '📚';
                            ?>
                        </div>
                        <div class="enrolled-info">
                            <h4><?php echo htmlspecialchars($enrollment['title'] ?? 'Untitled Course'); ?></h4>
                            <p>Progress: <?php echo isset($enrollment['progress']) ? (int)$enrollment['progress'] : 0; ?>%</p>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo isset($enrollment['progress']) ? (int)$enrollment['progress'] : 0; ?>%"></div>
                            </div>
                            <a href="course-detail.php?id=<?php echo $enrollment['course_id']; ?>" class="btn-small">Continue Learning →</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="text-align: center; color: #666;">You are not enrolled in any courses yet.</p>
            <p style="text-align: center; margin-top: 15px;">
                <a href="courses.php" class="btn btn-primary" style="display: inline-block; background: #4CAF50; color: white; padding: 12px 30px; border-radius: 25px; text-decoration: none; font-weight: 500;">Browse Courses</a>
            </p>
        <?php endif; ?>
    </div>

    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'teacher'): ?>
    <div class="dashboard-section">
        <h3>👨‍🏫 Teacher Tools</h3>
        <div class="teacher-tools">
            <a href="create-course.php" class="tool-card">➕ Create Course</a>
            <a href="manage-lessons.php" class="tool-card">📖 Manage Lessons</a>
            <a href="students.php" class="tool-card">👨‍🎓 View Students</a>
            <a href="reports.php" class="tool-card">📊 View Reports</a>
        </div>
    </div>
    <?php endif; ?>
</section>

<style>
.dashboard {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.dashboard h2 {
    color: #1a237e;
    font-size: 32px;
    margin-bottom: 10px;
}

.dashboard > p {
    color: #666;
    font-size: 16px;
    margin-bottom: 20px;
}

.error-message {
    background: #f8d7da;
    color: #721c24;
    padding: 15px;
    border-radius: 5px;
    border: 1px solid #f5c6cb;
    margin-bottom: 20px;
}

.dashboard-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin: 30px 0;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 15px;
    text-align: center;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
    transition: transform 0.3s;
}

.stat-card:hover {
    transform: translateY(-5px);
}

.stat-card h3 {
    color: #1a237e;
    font-size: 36px;
    margin-bottom: 5px;
}

.stat-card p {
    color: #666;
    font-size: 14px;
    margin: 0;
}

.dashboard-section {
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
    margin-top: 30px;
}

.dashboard-section h3 {
    color: #1a237e;
    margin-bottom: 20px;
    font-size: 24px;
}

.enrolled-courses {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
}

.enrolled-card {
    display: flex;
    gap: 15px;
    align-items: center;
    padding: 15px;
    border: 1px solid #eee;
    border-radius: 10px;
    transition: all 0.3s;
}

.enrolled-card:hover {
    background: #f5f5f5;
    transform: translateX(5px);
}

.enrolled-icon {
    font-size: 40px;
    min-width: 50px;
    text-align: center;
}

.enrolled-info {
    flex: 1;
}

.enrolled-info h4 {
    color: #333;
    margin-bottom: 5px;
}

.enrolled-info p {
    color: #666;
    font-size: 14px;
    margin-bottom: 8px;
}

.progress-bar {
    width: 100%;
    height: 8px;
    background: #eee;
    border-radius: 10px;
    overflow: hidden;
    margin-bottom: 10px;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #4CAF50, #8BC34A);
    border-radius: 10px;
    transition: width 0.5s ease;
}

.btn-small {
    display: inline-block;
    background: #2196F3;
    color: white;
    padding: 8px 20px;
    border-radius: 20px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
    transition: background 0.3s;
}

.btn-small:hover {
    background: #1976D2;
}

.teacher-tools {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}

.tool-card {
    display: block;
    padding: 20px;
    background: #f0f8ff;
    border-radius: 10px;
    text-align: center;
    text-decoration: none;
    color: #1a237e;
    font-weight: bold;
    transition: all 0.3s;
    border: 1px solid #e3f2fd;
}

.tool-card:hover {
    background: #e3f2fd;
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

@media (max-width: 768px) {
    .enrolled-courses {
        grid-template-columns: 1fr;
    }
    
    .teacher-tools {
        grid-template-columns: 1fr 1fr;
    }
}

@media (max-width: 480px) {
    .dashboard-stats {
        grid-template-columns: 1fr 1fr;
    }
    
    .teacher-tools {
        grid-template-columns: 1fr;
    }
}
</style>

<?php
include '../includes/footer.php';
?>