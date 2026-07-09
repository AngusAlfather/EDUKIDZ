<?php
// delete_message.php - Delete a message

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include '../config/database.php';

$user_id = $_SESSION['user_id'];
$message_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($message_id > 0) {
    // Delete message (only if user is sender or receiver)
    $query = "DELETE FROM messages WHERE id = $message_id AND (sender_id = $user_id OR receiver_id = $user_id)";
    
    if (mysqli_query($conn, $query)) {
        header("Location: messages.php?msg=deleted");
        exit();
    } else {
        echo "Error deleting message.";
    }
} else {
    echo "Invalid message ID.";
}

if (isset($conn)) {
    mysqli_close($conn);
}
?>