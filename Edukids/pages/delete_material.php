<?php
// delete_material.php - Delete learning material

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'teacher' && $_SESSION['role'] !== 'admin')) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$material_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$teacher_id = $_SESSION['user_id'];

if ($material_id > 0) {
    // Check if material belongs to this teacher
    $check_query = "SELECT * FROM learning_materials WHERE id = $material_id AND teacher_id = $teacher_id";
    $check_result = mysqli_query($conn, $check_query);
    
    if (mysqli_num_rows($check_result) > 0) {
        $material = mysqli_fetch_assoc($check_result);
        
        // Delete file from server
        if (file_exists($material['file_path'])) {
            unlink($material['file_path']); // Delete file
        }
        
        // Delete from database
        $delete_query = "DELETE FROM learning_materials WHERE id = $material_id";
        if (mysqli_query($conn, $delete_query)) {
            header("Location: teacher_materials.php?msg=deleted");
            exit();
        } else {
            echo "Error deleting material.";
        }
    } else {
        echo "You don't have permission to delete this material.";
    }
} else {
    echo "Invalid request.";
}

if (isset($conn)) {
    mysqli_close($conn);
}
?>