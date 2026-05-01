<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true) {
    http_response_code(403);
    echo json_encode([]);
    exit;
}

$user_id = $_SESSION['id'];
$uploads = [];

$sql = "SELECT id, title, subject, semester, material_type, file_name, status, rejection_message, uploaded_at FROM materials WHERE user_id = ? ORDER BY uploaded_at DESC";

if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $uploads[] = $row;
        }
    }
    mysqli_stmt_close($stmt);
}

mysqli_close($conn);

header('Content-Type: application/json');
echo json_encode($uploads);
?>