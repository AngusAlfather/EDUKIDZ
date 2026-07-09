<?php
// pages/course-detail.php - Single Course Detail Page for EduKids

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../includes/header.php';
include '../config/database.php';

$course_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch course details
$query = "SELECT * FROM courses WHERE id = $course_id";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    echo "<p>Course not found.</p>";
    include '../includes/footer.php';
    exit();
}

$course = mysqli_fetch_assoc($result);

// Fetch lessons for this course
$lessons_query = "SELECT * FROM lessons WHERE course_id = $course_id ORDER BY order_number";
$lessons_result = mysqli_query($conn, $lessons_query);

// Check if user is enrolled (if logged in)
$is_enrolled = false;
$progress = 0;
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'pupil') {
    $user_id = $_SESSION['user_id'];
    $check_enrollment = "SELECT * FROM enrollments WHERE user_id = $user_id AND course_id = $course_id AND status = 'active'";
    $enrollment_result = mysqli_query($conn, $check_enrollment);
    if (mysqli_num_rows($enrollment_result) > 0) {
        $is_enrolled = true;
        $enrollment = mysqli_fetch_assoc($enrollment_result);
        $progress = $enrollment['progress'] ?? 0;
    }
}
?>

<section class="course-detail">
    <div class="course-header">
        <div class="course-icon-large"><?php echo $course['icon'] ?? '📚'; ?></div>
        <div class="course-info">
            <h2><?php echo htmlspecialchars($course['title']); ?></h2>
            <p><?php echo htmlspecialchars($course['description']); ?></p>
            <div class="course-meta-detail">
                <span class="level-badge">📊 <?php echo $course['level']; ?></span>
                <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'pupil'): ?>
                    <?php if ($is_enrolled): ?>
                        <span class="status-badge enrolled">✅ Enrolled (Progress: <?php echo $progress; ?>%)</span>
                    <?php else: ?>
                        <a href="enroll.php?course_id=<?php echo $course_id; ?>" class="btn-small btn-enroll">Enroll Now</a>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="status-badge info">🔑 Login to enroll</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="lessons-section">
        <h3>📖 Lessons</h3>
        <?php if (mysqli_num_rows($lessons_result) > 0): ?>
            <div class="lessons-list">
                <?php while ($lesson = mysqli_fetch_assoc($lessons_result)): ?>
                    <div class="lesson-item">
                        <div class="lesson-number">Lesson <?php echo $lesson['order_number']; ?></div>
                        <div class="lesson-content">
                            <h4><?php echo htmlspecialchars($lesson['title']); ?></h4>
                            <p><?php echo htmlspecialchars(substr($lesson['content'], 0, 150)) . '...'; ?></p>
                        </div>
                        <div class="lesson-action">
                            <a href="lesson.php?id=<?php echo $lesson['id']; ?>" class="btn-small">View Lesson →</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p>No lessons available for this course yet.</p>
        <?php endif; ?>
    </div>

    <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'pupil' && !$is_enrolled): ?>
        <div class="enroll-prompt">
            <p>Enroll in this course to access all lessons and track your progress!</p>
            <a href="enroll.php?course_id=<?php echo $course_id; ?>" class="btn btn-enroll">📤 Enroll Now</a>
        </div>
    <?php endif; ?>
</section>

<style>
.course-detail {
    max-width: 1000px;
    margin: 0 auto;
    padding: 20px;
}

.course-header {
    display: flex;
    gap: 30px;
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
    margin-bottom: 30px;
    align-items: center;
}

.course-icon-large {
    font-size: 80px;
    background: #f0f8ff;
    padding: 20px;
    border-radius: 15px;
    min-width: 120px;
    text-align: center;
}

.course-info {
    flex: 1;
}

.course-info h2 {
    color: #1a237e;
    margin-bottom: 10px;
    font-size: 28px;
}

.course-info p {
    color: #666;
    font-size: 16px;
    margin-bottom: 15px;
    line-height: 1.6;
}

.course-meta-detail {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
    align-items: center;
}

.level-badge, .status-badge {
    display: inline-block;
    padding: 8px 20px;
    border-radius: 25px;
    font-size: 14px;
    background: #e3f2fd;
    color: #1a237e;
}

.status-badge.enrolled {
    background: #e8f5e9;
    color: #2e7d32;
}

.status-badge.info {
    background: #fff3e0;
    color: #e65100;
}

.btn-enroll {
    background: #2196F3 !important;
    color: white !important;
}

.btn-enroll:hover {
    background: #1976D2 !important;
}

.lessons-section {
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
}

.lessons-section h3 {
    color: #1a237e;
    margin-bottom: 20px;
    font-size: 24px;
}

.lessons-list {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.lesson-item {
    display: flex;
    align-items: center;
    gap: 20px;
    padding: 20px;
    border: 1px solid #eee;
    border-radius: 10px;
    transition: background 0.3s;
}

.lesson-item:hover {
    background: #f5f5f5;
}

.lesson-number {
    font-weight: bold;
    color: #4CAF50;
    min-width: 80px;
    font-size: 14px;
}

.lesson-content {
    flex: 1;
}

.lesson-content h4 {
    color: #333;
    margin-bottom: 5px;
    font-size: 18px;
}

.lesson-content p {
    color: #666;
    font-size: 14px;
}

.lesson-action .btn-small {
    display: inline-block;
    padding: 8px 22px;
    border-radius: 25px;
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    transition: all 0.3s ease;
    background: #2196F3;
    color: white;
    border: none;
    cursor: pointer;
}

.lesson-action .btn-small:hover {
    background: #1976D2;
    transform: scale(1.05);
}

.enroll-prompt {
    background: #e8f5e9;
    padding: 25px;
    border-radius: 15px;
    text-align: center;
    margin-top: 30px;
    border: 2px dashed #4CAF50;
}

.enroll-prompt p {
    color: #1a237e;
    font-size: 18px;
    margin-bottom: 15px;
}

.btn {
    display: inline-block;
    padding: 12px 35px;
    border-radius: 30px;
    text-decoration: none;
    font-weight: bold;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
    font-size: 16px;
}

.btn-enroll {
    background: #4CAF50;
    color: white;
}

.btn-enroll:hover {
    background: #388E3C;
    transform: scale(1.05);
}

@media (max-width: 768px) {
    .course-header {
        flex-direction: column;
        text-align: center;
    }
    
    .course-meta-detail {
        justify-content: center;
    }
    
    .lesson-item {
        flex-direction: column;
        text-align: center;
    }

    .lesson-number {
        min-width: auto;
    }
}
</style>

<?php
closeDatabaseConnection($conn);
include '../includes/footer.php';
?>