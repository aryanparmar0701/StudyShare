<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true) {
    http_response_code(403);
    exit;
}

// Fetch approved materials
$sql = "SELECT title, subject, semester, material_type, file_name, file_path, uploaded_at FROM materials WHERE status = 'Approved' ORDER BY uploaded_at DESC";
$result = mysqli_query($conn, $sql);

$materials = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $materials[] = [
            'title' => $row['title'],
            'subject' => $row['subject'],
            'semester' => $row['semester'],
            'materialType' => $row['material_type'], // Map to camelCase for JS compatibility
            'file' => $row['file_name'],
            'filePath' => $row['file_path'], // Path needed for download
            'status' => 'Approved',
            'date' => $row['uploaded_at']
        ];
    }
}

header('Content-Type: application/json');
echo json_encode($materials);
?>