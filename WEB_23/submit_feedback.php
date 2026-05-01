<?php
session_start();
require_once "config.php";
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION["id"];
$rating = intval($_POST['rating'] ?? 0);
$message = trim($_POST['message'] ?? '');

// Server-side validation
if ($rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Please select a star rating (1-5).']);
    exit;
}

if (empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Please enter your feedback message.']);
    exit;
}

// Calculate credits based on rating (Server-side to prevent tampering)
$creditsMap = [
    1 => 1,
    2 => 2,
    3 => 5,
    4 => 10,
    5 => 20
];
$creditsEarned = $creditsMap[$rating] ?? 0;

$conn->begin_transaction();

try {
    // 1. Insert feedback into database
    $stmt = $conn->prepare("INSERT INTO feedback (user_id, rating, message) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $user_id, $rating, $message);
    $stmt->execute();
    $stmt->close();

    // 2. Update User Credits
    if ($creditsEarned > 0) {
        $stmt = $conn->prepare("UPDATE users SET credits = credits + ? WHERE id = ?");
        $stmt->bind_param("ii", $creditsEarned, $user_id);
        $stmt->execute();
        $stmt->close();
    }
    
    // 3. Get new credit balance
    $stmt = $conn->prepare("SELECT credits FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($newCredits);
    $stmt->fetch();
    $stmt->close();

    $conn->commit();
    
    // Update session variable if you use it
    $_SESSION['credits'] = $newCredits;
    
    echo json_encode(['success' => true, 'message' => 'Feedback submitted!', 'creditsEarned' => $creditsEarned, 'newTotal' => $newCredits]);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
$conn->close();
?>