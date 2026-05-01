<?php
require_once 'config.php';

header('Content-Type: application/json');

$user_id = $_GET['user_id'] ?? null;
$limit = intval($_GET['limit'] ?? 10);
$unread_only = $_GET['unread_only'] ?? 'false' === 'true';

if (!$user_id) {
    echo json_encode(['error' => 'User ID required']);
    exit;
}

try {
    $where = '';
    $params = [$user_id];
    $types = 'i';
    
    $sql = "SELECT id, title, message, type, is_read, created_at FROM notifications WHERE user_id = ?";
    
    if ($unread_only) {
        $sql .= " AND is_read = FALSE";
    }
    
    $sql .= " ORDER BY created_at DESC LIMIT ?";
    
    $params[] = $limit;
    $types .= 'i';
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $notifications = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $notifications[] = $row;
    }
    
    echo json_encode($notifications);
    
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
} finally {
    mysqli_close($conn);
}
?>
