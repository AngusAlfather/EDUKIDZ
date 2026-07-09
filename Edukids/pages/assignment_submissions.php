<?php
// assignment_submissions.php - Teachers review and grade submissions

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'teacher' && $_SESSION['role'] !== 'admin')) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$teacher_id = $_SESSION['user_id'];
$assignment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($assignment_id == 0) {
    header("Location: teacher_assignments.php");
    exit();
}

$error = '';
$success = '';

// Check if assignment belongs to this teacher
$check_query = "SELECT * FROM assignments WHERE id = $assignment_id AND teacher_id = $teacher_id";
$check_result = mysqli_query($conn, $check_query);

if (mysqli_num_rows($check_result) == 0) {
    header("Location: teacher_assignments.php");
    exit();
}

$assignment = mysqli_fetch_assoc($check_result);

// Handle grading
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'grade') {
    $submission_id = (int)$_POST['submission_id'];
    $grade = (int)$_POST['grade'];
    $feedback = mysqli_real_escape_string($conn, $_POST['feedback']);
    
    $update_query = "UPDATE assignment_submissions 
                     SET grade = $grade, feedback = '$feedback', status = 'graded', graded_at = NOW() 
                     WHERE id = $submission_id";
    
    if (mysqli_query($conn, $update_query)) {
        $success = "✅ Submission graded successfully!";
    } else {
        $error = "❌ Error: " . mysqli_error($conn);
    }
}

// Get submissions for this assignment
$submissions_query = "SELECT s.*, u.fullname as pupil_name, u.email 
                      FROM assignment_submissions s 
                      JOIN users u ON s.pupil_id = u.id 
                      WHERE s.assignment_id = $assignment_id 
                      ORDER BY s.submitted_at DESC";
$submissions_result = mysqli_query($conn, $submissions_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submissions - EduKids</title>
    <link rel="stylesheet" href="../main.css">
    <style>
        .container { max-width: 1000px; margin: 0 auto; padding: 20px; }
        .submission-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .submission-card .header-info { display: flex; justify-content: space-between; flex-wrap: wrap; margin-bottom: 10px; }
        .submission-card .pupil-name { font-weight: bold; color: #1a237e; font-size: 18px; }
        .submission-card .submitted-date { color: #999; font-size: 14px; }
        .form-inline { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-top: 10px; }
        .form-inline input, .form-inline textarea { padding: 8px; border: 2px solid #ddd; border-radius: 5px; }
        .form-inline input[type="number"] { width: 80px; }
        .form-inline textarea { width: 300px; }
        .btn {
            padding: 8px 20px;
            border-radius: 20px;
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
        .btn-sm { padding: 5px 15px; font-size: 12px; }
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
        }
        .badge-graded { background: #e8f5e9; color: #2e7d32; }
        .badge-pending { background: #fff3e0; color: #e65100; }
        .grade-display { font-size: 20px; font-weight: bold; color: #1a237e; }
        .feedback-display { background: #f9f9f9; padding: 10px; border-radius: 5px; margin-top: 5px; }
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        .header { background: linear-gradient(135deg, #4CAF50, #2196F3); color: white; padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        .header .logo h1 { font-size: 28px; }
        .header .logo p { font-size: 14px; opacity: 0.9; }
        .header .logo a { text-decoration: none; color: white; }
        nav { display: flex; gap: 10px; flex-wrap: wrap; }
        nav