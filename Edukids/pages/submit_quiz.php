<?php
// submit_quiz.php - Submit quiz answers and calculate results

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pupil') {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$user_id = $_SESSION['user_id'];
$quiz_id = isset($_POST['quiz_id']) ? (int)$_POST['quiz_id'] : 0;
$answers = isset($_POST['answers']) ? $_POST['answers'] : [];

if ($quiz_id == 0 || empty($answers)) {
    header("Location: dashboard.php");
    exit();
}

// Check if pupil already took this quiz
$check_query = "SELECT * FROM quiz_results WHERE user_id = $user_id AND quiz_id = $quiz_id";
$check_result = mysqli_query($conn, $check_query);

if (mysqli_num_rows($check_result) > 0) {
    header("Location: view_quiz_result.php?quiz_id=$quiz_id");
    exit();
}

// Get correct answers
$questions_query = "SELECT id, correct_answer FROM quiz_questions WHERE quiz_id = $quiz_id";
$questions_result = mysqli_query($conn, $questions_query);

$score = 0;
$total = mysqli_num_rows($questions_result);

while ($question = mysqli_fetch_assoc($questions_result)) {
    if (isset($answers[$question['id']])) {
        if ($answers[$question['id']] === $question['correct_answer']) {
            $score++;
        }
    }
}

// Calculate percentage
$score_percentage = ($total > 0) ? round(($score / $total) * 100) : 0;
$passed = $score_percentage >= 70;

// Get quiz details
$quiz_query = "SELECT * FROM quizzes WHERE id = $quiz_id";
$quiz_result = mysqli_query($conn, $quiz_query);
$quiz = mysqli_fetch_assoc($quiz_result);

// Save result
$insert_query = "INSERT INTO quiz_results (user_id, quiz_id, score, total_questions, passed) 
                 VALUES ($user_id, $quiz_id, $score, $total, " . ($passed ? 1 : 0) . ")";

if (mysqli_query($conn, $insert_query)) {
    // Clear saved answers from localStorage
    // Redirect to results page
    header("Location: view_quiz_result.php?quiz_id=$quiz_id");
    exit();
} else {
    echo "Error submitting quiz: " . mysqli_error($conn);
}

if (isset($conn)) { mysqli_close($conn); }
?>