<?php
session_start();
require_once "config.php";
header('Content-Type: application/json');

if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$id = $_SESSION["id"];

// Get POST data
$fullname = trim($_POST['fullname'] ?? '');
$course = trim($_POST['course'] ?? '');
$year = trim($_POST['year'] ?? '');
$semester = intval($_POST['semester'] ?? 0);

if (empty($fullname) || empty($course) || empty($year) || empty($semester)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required']);
    exit;
}

$sql = "UPDATE users SET fullname = ?, course = ?, year = ?, semester = ? WHERE id = ?";

if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "sssii", $fullname, $course, $year, $semester, $id);
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['fullname'] = $fullname; // Update session name
        echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
    }
    mysqli_stmt_close($stmt);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
mysqli_close($conn);
?>