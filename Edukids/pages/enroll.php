<?php
// pages/enroll.php - Enroll in a course

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pupil') {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$course_id = isset($_GET['course_id']) ? (int)$_GET['course_id'] : 0;
$user_id = $_SESSION['user_id'];

if ($course_id > 0) {
    // Check if already enrolled
    $check_query = "SELECT * FROM enrollments WHERE user_id = $user_id AND course_id = $course_id";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) == 0) {
        // Enroll pupil
        $query = "INSERT INTO enrollments (user_id, course_id, progress, status) 
                  VALUES ($user_id, $course_id, 0, 'active')";
        
        if (mysqli_query($conn, $query)) {
            header("Location: courses.php?msg=enrolled");
            exit();
        } else {
            echo "Error enrolling: " . mysqli_error($conn);
        }
    } else {
        header("Location: courses.php?msg=already_enrolled");
        exit();
    }
}

if (isset($conn)) {
    mysqli_close($conn);
}
?>