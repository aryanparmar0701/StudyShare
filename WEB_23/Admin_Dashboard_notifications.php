<?php
session_start();

if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true || $_SESSION["role"] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once "config.php";
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$user_id = $_SESSION["id"]; // Admin ID
$limit = intval($_GET['limit'] ?? 10);

function get_notifications($conn, $user_id, $limit) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    mysqli_stmt_bind_param($stmt, 'ii', $user_id, $limit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $notifications = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $notifications[] = $row;
    }
    mysqli_stmt_close($stmt);
    return $notifications;
}

function clear_all_notifications($conn, $user_id) {
    $sql = "DELETE FROM notifications WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    
    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        return ['success' => true, 'message' => 'All notifications cleared'];
    } else {
        mysqli_stmt_close($stmt);
        return ['success' => false, 'message' => 'Database error'];
    }
}

switch ($action) {
    case 'clear_all':
        echo json_encode(clear_all_notifications($conn, $user_id));
        break;
    
    default:
        // Default: Return notifications list
        $notifications = get_notifications($conn, $user_id, $limit);
        echo json_encode($notifications);
        break;
}

mysqli_close($conn);
?>


