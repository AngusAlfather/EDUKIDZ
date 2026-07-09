<?php
// download_material.php - Download learning material

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$material_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($material_id > 0) {
    // Get material details
    $query = "SELECT * FROM learning_materials WHERE id = $material_id";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $material = mysqli_fetch_assoc($result);
        
        // Update download count
        $update_query = "UPDATE learning_materials SET downloads = downloads + 1 WHERE id = $material_id";
        mysqli_query($conn, $update_query);
        
        $file_path = $material['file_path'];
        
        if (file_exists($file_path)) {
            // Force download
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($file_path) . '"');
            header('Expires: 0');
            header('Cache-Control: must-revalidate');
            header('Pragma: public');
            header('Content-Length: ' . filesize($file_path));
            readfile($file_path);
            exit();
        } else {
            echo "File not found.";
        }
    } else {
        echo "Material not found.";
    }
} else {
    echo "Invalid request.";
}

if (isset($conn)) { mysqli_close($conn); }
?>