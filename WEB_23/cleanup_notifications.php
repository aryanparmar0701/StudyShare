<?php
/**
 * Notification Cleanup Script
 * Deletes notifications older than 7 days to keep the database light.
 */

require_once "config.php";
header('Content-Type: application/json');

// Retention period in days
$days_to_keep = 7;

// Prepare DELETE query using MySQL Date arithmetic
$sql = "DELETE FROM notifications WHERE created_at < (NOW() - INTERVAL ? DAY)";

if ($stmt = mysqli_prepare($conn, $sql)) {
    // Bind the integer parameter
    mysqli_stmt_bind_param($stmt, "i", $days_to_keep);
    
    if (mysqli_stmt_execute($stmt)) {
        $deleted_count = mysqli_stmt_affected_rows($stmt);
        echo json_encode([
            "success" => true,
            "message" => "Cleanup complete. Deleted $deleted_count notifications older than $days_to_keep days."
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "Error executing cleanup: " . mysqli_error($conn)
        ]);
    }
    mysqli_stmt_close($stmt);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Database preparation error: " . mysqli_error($conn)
    ]);
}

mysqli_close($conn);
?>