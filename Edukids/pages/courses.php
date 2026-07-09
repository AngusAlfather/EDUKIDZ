<?php
// pages/courses.php - Courses Listing Page for EduKids

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../includes/header.php';
include '../config/database.php';

// Fetch all courses
$query = "SELECT * FROM courses ORDER BY id";
$result = mysqli_query($conn, $query);

// Check if user is enrolled in any course
$enrolled_courses = [];
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'pupil') {
    $user_id = $_SESSION['user_id'];
    $enroll_query = "SELECT course_id FROM enrollments WHERE user_id = $user_id AND status = 'active'";
    $enroll_result = mysqli_query($conn, $enroll_query);
    while ($row = mysqli_fetch_assoc($enroll_result)) {
        $enrolled_courses[] = $row['course_id'];
    }
}

// Get success/error messages
$msg = isset($_GET['msg']) ? $_GET['msg'] : '';
?>

<section class="courses-page">
    <h2>📚 Our Courses</h2>
    <p>Explore interactive lessons designed for primary school pupils.</p>

    <!-- Enrollment Messages -->
    <?php if ($msg === 'enrolled'): ?>
        <div class="alert alert-success">
            <strong>✅ Success!</strong> You have successfully enrolled in the course! Start learning now.
        </div>
    <?php elseif ($msg === 'already_enrolled'): ?>
        <div class="alert alert-info">
            <strong>ℹ️ Info:</strong> You are already enrolled in this course.
        </div>
    <?php elseif ($msg === 'login_required'): ?>
        <div class="alert alert-warning">
            <strong>⚠️ Login Required:</strong> Please <a href="login.php">login</a> to enroll in courses.
        </div>
    <?php elseif ($msg === 'error'): ?>
        <div class="alert alert-error">
            <strong>❌ Error:</strong> Something went wrong. Please try again.
        </div>
    <?php endif; ?>

    <!-- Welcome Message for Pupils -->
    <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'pupil'): ?>
        <div class="enrollment-info">
            <p>👋 Welcome back, <strong><?php echo htmlspecialchars($_SESSION['fullname']); ?></strong>!</p>
            <p>Enroll in courses to start learning and track your progress.</p>
            <?php if (count($enrolled_courses) > 0): ?>
                <p style="margin-top:5px; color:#2e7d32;">✅ You are enrolled in <strong><?php echo count($enrolled_courses); ?></strong> course(s)</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="courses-grid">
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while ($course = mysqli_fetch_assoc($result)): ?>
                <div class="course-card <?php echo (isset($_SESSION['user_id']) && $_SESSION['role'] === 'pupil' && in_array($course['id'], $enrolled_courses)) ? 'enrolled-card' : ''; ?>">
                    <div class="course-icon"><?php echo $course['icon'] ?? '📚'; ?></div>
                    <h3><?php echo htmlspecialchars($course['title']); ?></h3>
                    <p><?php echo htmlspecialchars(substr($course['description'], 0, 100)) . '...'; ?></p>
                    <div class="course-meta">
                        <span class="level">📊 <?php echo $course['level']; ?></span>
                        <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'pupil'): ?>
                            <?php if (in_array($course['id'], $enrolled_courses)): ?>
                                <span class="badge enrolled">✅ Enrolled</span>
                            <?php else: ?>
                                <a href="enroll.php?course_id=<?php echo $course['id']; ?>" class="btn-small btn-enroll">Enroll Now</a>
                            <?php endif; ?>
                        <?php elseif (!isset($_SESSION['user_id'])): ?>
                            <a href="login.php" class="btn-small btn-login">🔑 Login to Enroll</a>
                        <?php else: ?>
                            <span class="badge disabled">🔒 Teachers/Admins</span>
                        <?php endif; ?>
                    </div>
                    <a href="course-detail.php?id=<?php echo $course['id']; ?>" class="btn-small btn-start">Start Learning →</a>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="no-courses">
                <p>📭 No courses available yet. Please check back later.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<style>
    /* ===== MAIN STYLES ===== */
    .courses-page h2 {
        text-align: center;
        color: #1a237e;
        font-size: 34px;
        margin-bottom: 10px;
    }

    .courses-page > p {
        text-align: center;
        color: #666;
        margin-bottom: 40px;
        font-size: 17px;
    }

    /* ===== ALERT MESSAGES ===== */
    .alert {
        padding: 15px 20px;
        border-radius: 10px;
        margin-bottom: 20px;
        font-weight: 500;
    }

    .alert-success {
        background: #e8f5e9;
        color: #2e7d32;
        border: 1px solid #a5d6a7;
        border-left: 5px solid #4CAF50;
    }

    .alert-info {
        background: #e3f2fd;
        color: #1a237e;
        border: 1px solid #90caf9;
        border-left: 5px solid #2196F3;
    }

    .alert-warning {
        background: #fff3e0;
        color: #e65100;
        border: 1px solid #ffcc80;
        border-left: 5px solid #FF9800;
    }

    .alert-warning a {
        color: #e65100;
        font-weight: bold;
    }

    .alert-warning a:hover {
        text-decoration: underline;
    }

    .alert-error {
        background: #ffebee;
        color: #c62828;
        border: 1px solid #ef9a9a;
        border-left: 5px solid #f44336;
    }

    /* ===== ENROLLMENT INFO ===== */
    .enrollment-info {
        text-align: center;
        background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
        padding: 20px;
        border-radius: 12px;
        margin-bottom: 30px;
        border: 1px solid #a5d6a7;
    }

    .enrollment-info p {
        margin: 5px 0;
        font-size: 16px;
        color: #1a237e;
    }

    .enrollment-info strong {
        color: #1a237e;
    }

    /* ===== COURSES GRID ===== */
    .courses-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 30px;
    }

    .course-card {
        background: white;
        border-radius: 15px;
        padding: 30px 25px;
        text-align: center;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        transition: all 0.3s ease;
        border: 2px solid transparent;
    }

    .course-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
    }

    .course-card.enrolled-card {
        border-color: #4CAF50;
        background: #fafffe;
    }

    .no-courses {
        text-align: center;
        padding: 40px;
        background: white;
        border-radius: 15px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    }

    .no-courses p {
        color: #666;
        font-size: 18px;
    }

    /* ===== COURSE CARD ELEMENTS ===== */
    .course-icon {
        font-size: 50px;
        margin-bottom: 15px;
    }

    .course-card h3 {
        color: #1a237e;
        margin-bottom: 10px;
        font-size: 22px;
    }

    .course-card p {
        color: #666;
        margin-bottom: 15px;
        font-size: 14px;
        line-height: 1.5;
    }

    .course-meta {
        margin-bottom: 18px;
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .level {
        display: inline-block;
        background: #e3f2fd;
        color: #1a237e;
        padding: 4px 15px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 500;
    }

    /* ===== BADGES ===== */
    .badge {
        display: inline-block;
        padding: 4px 15px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 500;
    }

    .badge.enrolled {
        background: #e8f5e9;
        color: #2e7d32;
    }

    .badge.disabled {
        background: #f5f5f5;
        color: #999;
    }

    /* ===== BUTTONS ===== */
    .btn-small {
        display: inline-block;
        padding: 8px 22px;
        border-radius: 25px;
        text-decoration: none;
        font-size: 14px;
        font-weight: 600;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }

    .btn-small:hover {
        transform: scale(1.05);
    }

    .btn-start {
        background: #4CAF50;
        color: white;
    }

    .btn-start:hover {
        background: #388E3C;
    }

    .btn-enroll {
        background: #2196F3;
        color: white;
    }

    .btn-enroll:hover {
        background: #1976D2;
    }

    .btn-login {
        background: #FF9800;
        color: white;
    }

    .btn-login:hover {
        background: #F57C00;
    }

    /* ===== RESPONSIVE ===== */
    @media (max-width: 768px) {
        .courses-grid {
            grid-template-columns: 1fr;
        }

        .course-meta {
            flex-direction: column;
            gap: 5px;
        }

        .courses-page h2 {
            font-size: 28px;
        }
    }
</style>

<?php
closeDatabaseConnection($conn);
include '../includes/footer.php';
?>