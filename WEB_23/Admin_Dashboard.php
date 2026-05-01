<?php
// Initialize the session
session_start();

// Check if admin is logged in
if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true || $_SESSION["role"] !== 'admin') {
    header("location: login.php");
    exit;
}

// Include config file
require_once "config.php";

// Enable strict error reporting for mysqli
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Handle AJAX requests
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => ''];
    
    $action = $_POST['action'] ?? '';
    
    try {
        switch ($action) {
            case 'approve_material':
                $material_id = intval($_POST['material_id']);
                
                // Get material info first to know who to notify
                $stmt_info = $conn->prepare("SELECT user_id, title FROM materials WHERE id = ?");
                $stmt_info->bind_param("i", $material_id);
                $stmt_info->execute();
                $res_info = $stmt_info->get_result();
                $mat_info = $res_info->fetch_assoc();
                $stmt_info->close();

                $stmt = $conn->prepare("UPDATE materials SET status = 'Approved', rejection_message = NULL WHERE id = ?");
                $stmt->bind_param("i", $material_id);
                if ($stmt->execute()) {
                    if ($mat_info) {
                        // Award credits
                        $stmt_credits = $conn->prepare("UPDATE users SET credits = credits + 5 WHERE id = ?");
                        $stmt_credits->bind_param("i", $mat_info['user_id']);
                        $stmt_credits->execute();
                        $stmt_credits->close();

                        // Send Notification to Student
                        $stmt_notif = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, 'Material Approved', ?, 'success')");
                        $notif_msg = "Your material '{$mat_info['title']}' has been approved! You earned 5 credits.";
                        $stmt_notif->bind_param("is", $mat_info['user_id'], $notif_msg);
                        $stmt_notif->execute();
                        $stmt_notif->close();
                    }
                    
                    $response['success'] = true;
                    $response['message'] = 'Material approved successfully!';
                }
                $stmt->close();
                break;
                
            case 'reject_material':
                $material_id = intval($_POST['material_id']);
                $rejection_message = trim($_POST['rejection_message'] ?? '');
                
                // Get material info
                $stmt_info = $conn->prepare("SELECT user_id, title FROM materials WHERE id = ?");
                $stmt_info->bind_param("i", $material_id);
                $stmt_info->execute();
                $res_info = $stmt_info->get_result();
                $mat_info = $res_info->fetch_assoc();
                $stmt_info->close();

                $stmt = $conn->prepare("UPDATE materials SET status = 'Rejected', rejection_message = ? WHERE id = ?");
                $stmt->bind_param("si", $rejection_message, $material_id);
                if ($stmt->execute()) {
                    if ($mat_info) {
                        // Send Notification to Student
                        $stmt_notif = $conn->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, 'Material Rejected', ?, 'error')");
                        $notif_msg = "Your material '{$mat_info['title']}' was rejected. Reason: $rejection_message";
                        $stmt_notif->bind_param("is", $mat_info['user_id'], $notif_msg);
                        $stmt_notif->execute();
                        $stmt_notif->close();
                    }
                    $response['success'] = true;
                    $response['message'] = 'Material rejected!';
                }
                $stmt->close();
                break;
                
            case 'delete_material':
                $material_id = intval($_POST['material_id']);
                // Get file path first
                $stmt_file = $conn->prepare("SELECT file_path FROM materials WHERE id = ?");
                $stmt_file->bind_param("i", $material_id);
                $stmt_file->execute();
                $result_file = $stmt_file->get_result();
                if ($row = $result_file->fetch_assoc()) {
                    // Delete file if exists
                    if (file_exists($row['file_path'])) {
                        unlink($row['file_path']);
                    }
                }
                $stmt_file->close();
                
                $stmt = $conn->prepare("DELETE FROM materials WHERE id = ?");
                $stmt->bind_param("i", $material_id);
                if ($stmt->execute()) {
                    $response['success'] = true;
                    $response['message'] = 'Material deleted!';
                }
                $stmt->close();
                break;
                
            case 'toggle_user_status':
                $user_id = intval($_POST['user_id']);
                $current_status = $_POST['current_status'];
                $new_status = ($current_status === 'Active') ? 'Blocked' : 'Active';
                $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ?");
                $stmt->bind_param("si", $new_status, $user_id);
                if ($stmt->execute()) {
                    $response['success'] = true;
                    $response['message'] = "User {$new_status}!";
                }
                $stmt->close();
                break;
                
            case 'delete_user':
                $user_id = intval($_POST['user_id']);
                $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                if ($stmt->execute()) {
                    $response['success'] = true;
                    $response['message'] = 'User deleted!';
                }
                $stmt->close();
                break;
                
            default:
                $response['message'] = 'Invalid action';
        }
    } catch (Exception $e) {
        $response['message'] = 'Error: ' . $e->getMessage();
    }
    
    echo json_encode($response);
    exit;
}

// Fetch statistics
$stats = [
    'pending' => 0,
    'approved' => 0,
    'rejected' => 0,
    'total_users' => 0
];

$result = $conn->query("SELECT status, COUNT(*) as count FROM materials GROUP BY status");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $stats[strtolower($row['status'])] = $row['count'];
    }
}

$result_users = $conn->query("SELECT COUNT(*) as count FROM users");
if ($result_users) {
    $row = $result_users->fetch_assoc();
    $stats['total_users'] = $row['count'];
}

// Fetch all materials
$materials = [];
$result = $conn->query("SELECT m.*, u.fullname as uploaded_by, u.enrollment FROM materials m LEFT JOIN users u ON m.user_id = u.id ORDER BY m.uploaded_at DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $materials[] = $row;
    }
}

// Fetch all users
$users = [];
$result = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}

// Fetch leaderboard data - users sorted by credits with approved material count
$leaderboard = [];
$leaderboard_query = $conn->query("
    SELECT u.id, u.fullname, u.enrollment, u.credits, COUNT(m.id) as approved_count 
    FROM users u 
    LEFT JOIN materials m ON u.id = m.user_id AND m.status = 'Approved' 
    GROUP BY u.id 
    ORDER BY u.credits DESC, u.fullname ASC
");
if ($leaderboard_query) {
    while ($row = $leaderboard_query->fetch_assoc()) {
        $leaderboard[] = $row;
    }
}

// Fetch all feedback
$feedbacks = [];
$result_feedback = $conn->query("SELECT f.*, u.fullname, u.enrollment FROM feedback f LEFT JOIN users u ON f.user_id = u.id ORDER BY f.created_at DESC");
if ($result_feedback) {
    while ($row = $result_feedback->fetch_assoc()) {
        $feedbacks[] = $row;
    }
}

mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>✨ StudyShare - Admin Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --secondary: #ec4899;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --dark: #0f172a;
            --dark-card: #1e293b;
            --dark-input: #334155;
            --light: #f8fafc;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --gradient-primary: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
            --gradient-success: linear-gradient(135deg, #10b981 0%, #34d399 100%);
            --gradient-pink: linear-gradient(135deg, #ec4899 0%, #f472b6 100%);
            --gradient-gold: linear-gradient(135deg, #f59e0b 0%, #fbbf24 100%);
            --shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            --shadow-sm: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        [data-theme="light"] {
            --dark: #f0f2f5;
            --dark-card: #ffffff;
            --dark-input: #e2e8f0;
            --text-primary: #1e293b;
            --text-secondary: #64748b;
            --shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            --shadow-sm: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        [data-theme="light"] header {
            background: rgba(255, 255, 255, 0.8);
            border-bottom-color: rgba(0, 0, 0, 0.1);
        }

        [data-theme="light"] .header-btn,
        [data-theme="light"] .admin-badge {
            background: rgba(0, 0, 0, 0.05);
            border-color: rgba(0, 0, 0, 0.05);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background: var(--dark);
            color: var(--text-primary);
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        .bg-animation {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            overflow: hidden;
        }
        
        .bg-animation::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(99, 102, 241, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(236, 72, 153, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(16, 185, 129, 0.1) 0%, transparent 50%);
            animation: bgMove 20s ease-in-out infinite;
        }
        
        @keyframes bgMove {
            0%, 100% { transform: translate(0, 0) rotate(0deg); }
            33% { transform: translate(30px, -30px) rotate(5deg); }
            66% { transform: translate(-20px, 20px) rotate(-5deg); }
        }
        
        header {
            background: rgba(30, 41, 59, 0.8);
            backdrop-filter: blur(20px);
            padding: 1rem 2rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .logo-icon {
            width: 45px;
            height: 45px;
            background: var(--gradient-primary);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .logo h1 {
            font-size: 1.5rem;
            font-weight: 700;
            background: var(--gradient-primary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .header-actions {
            display: flex;
            gap: 0.75rem;
            align-items: center;
        }
        
        .admin-badge {
            background: rgba(245, 158, 11, 0.2);
            color: #f59e0b;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .header-btn {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            padding: 0.6rem 1rem;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
        }
        
.header-btn:hover {
background: var(--primary);
transform: translateY(-2px);
}
.notification-btn {
position: relative;
}
.notification-count {
position: absolute;
top: -5px;
right: -5px;
background: var(--danger);
color: white;
font-size: 0.65rem;
padding: 0.15rem 0.4rem;
border-radius: 50%;
display: none;
}
.notification-count.show {
display: block;
}
.notification-dropdown {
display: none;
position: absolute;
top: 100%;
right: 0;
width: 350px;
max-height: 400px;
background: var(--dark-card);
border-radius: 16px;
box-shadow: var(--shadow);
border: 1px solid rgba(255, 255, 255, 0.1);
overflow: hidden;
z-index: 1001;
}
.notification-dropdown.show {
display: block;
animation: dropdownIn 0.3s ease-out;
}
@keyframes dropdownIn {
from { opacity: 0; transform: translateY(-10px); }
to { opacity: 1; transform: translateY(0); }
}
.notification-list {
max-height: 350px;
overflow-y: auto;
}
.notification-item {
padding: 1rem;
border-bottom: 1px solid rgba(255, 255, 255, 0.05);
transition: all 0.3s ease;
}
.notification-item:hover {
background: rgba(255, 255, 255, 0.03);
}
.notification-item.unread {
background: rgba(99, 102, 241, 0.1);
font-weight: 500;
}
.notification-message {
margin-bottom: 0.25rem;
}
.notification-close-btn {
background: transparent;
border: none;
color: var(--text-secondary);
cursor: pointer;
font-size: 0.9rem;
padding: 0.2rem 0.5rem;
border-radius: 5px;
transition: all 0.3s ease;
float: right;
}
.notification-close-btn:hover {
background: var(--danger);
color: white;
}
.notification-date {
font-size: 0.75rem;
color: var(--text-secondary);
}
.header-btn:hover {
background: var(--primary);
transform: translateY(-2px);
}
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        .tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .tab-btn {
            padding: 1rem 2rem;
            background: var(--dark-card);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .tab-btn:hover {
            background: rgba(255, 255, 255, 0.1);
        }
        
        .tab-btn.active {
            background: var(--gradient-primary);
            border-color: transparent;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .card {
            background: var(--dark-card);
            border-radius: 20px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
            box-shadow: var(--shadow);
            animation: fadeInUp 0.6s ease-out;
        }
        
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .card-title {
            font-size: 1.25rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .card-icon {
            width: 36px;
            height: 36px;
            background: var(--gradient-primary);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        th {
            background: var(--dark-input);
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        tr:hover {
            background: rgba(255, 255, 255, 0.03);
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .status-pending {
            background: rgba(245, 158, 11, 0.2);
            color: #f59e0b;
        }
        
        .status-approved {
            background: rgba(16, 185, 129, 0.2);
            color: #10b981; 
        }
        
        .status-rejected {
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
        }
        
        .status-active {
            background: rgba(16, 185, 129, 0.2);
            color: #10b981;
        }
        
        .status-blocked {
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
        }
        
        .action-btn {
            padding: 0.5rem 0.8rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            font-size: 0.8rem;
            transition: all 0.3s ease;
            margin-right: 0.3rem;
            margin-bottom: 0.3rem;
        }
        
        .view-btn {
            background: var(--primary);
            color: white;
        }
        
        .view-btn:hover {
            background: #4f46e5;
            transform: translateY(-2px);
        }
        
        .approve-btn {
            background: var(--success);
            color: white;
        }
        
        .approve-btn:hover {
            background: #059669;
            transform: translateY(-2px);
        }
        
        .reject-btn {
            background: var(--danger);
            color: white;
        }
        
        .reject-btn:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }
        
        .block-btn {
            background: rgba(245, 158, 11, 0.2);
            color: #f59e0b;
        }
        
        .block-btn:hover {
            background: #f59e0b;
            color: white;
        }
        
        .delete-btn {
            background: rgba(239, 68, 68, 0.2);
            color: var(--danger);
        }
        
        .delete-btn:hover {
            background: var(--danger);
            color: white;
        }
        
        .filter-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            padding: 0.6rem 1.2rem;
            background: var(--dark-card);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-secondary);
            border-radius: 50px;
            cursor: pointer;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        
        .filter-btn:hover {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
        }
        
        .filter-btn.active {
            background: var(--gradient-primary);
            border-color: transparent;
            color: white;
        }
        
        .filter-btn .count {
            background: rgba(255, 255, 255, 0.2);
            padding: 0.1rem 0.5rem;
            border-radius: 20px;
            font-size: 0.8rem;
            margin-left: 0.5rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--dark-card);
            border-radius: 16px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .stat-info h3 {
            font-size: 1.8rem;
            font-weight: 700;
        }
        
        .stat-info p {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
            justify-content: center;
            align-items: center;
            padding: 1rem;
        }
        
        .modal-content {
            background: var(--dark-card);
            border-radius: 24px;
            padding: 2rem;
            max-width: 600px;
            width: 100%;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 255, 255, 0.1);
            animation: modalIn 0.3s ease-out;
        }
        
        @keyframes modalIn {
            from { opacity: 0; transform: scale(0.9) translateY(20px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .modal-header h3 {
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .close-btn {
            background: rgba(255, 255, 255, 0.1);
            border: none;
            color: var(--text-secondary);
            width: 36px;
            height: 36px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 1.2rem;
            transition: all 0.3s ease;
        }
        
        .close-btn:hover {
            background: var(--danger);
            color: white;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
        
        .form-group textarea {
            width: 100%;
            background: var(--dark-input);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            padding: 0.85rem 1rem;
            border-radius: 12px;
            font-size: 0.95rem;
            resize: vertical;
            min-height: 100px;
            font-family: 'Poppins', sans-serif;
        }
        
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
        }
        
        .modal-actions {
            display: flex;
            gap: 0.75rem;
            margin-top: 1.5rem;
        }
        
        .submit-btn {
            flex: 1;
            background: var(--gradient-primary);
            color: white;
            border: none;
            padding: 1rem;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(99, 102, 241, 0.4);
        }
        
        .cancel-btn {
            flex: 1;
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            border: none;
            padding: 1rem;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .cancel-btn:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-secondary);
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        ::-webkit-scrollbar {
            width: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: var(--dark);
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--dark-input);
            border-radius: 4px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        .toast-container {
            position: fixed;
            bottom: 30px;
            left: 30px;
            z-index: 1003;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .toast {
            background: var(--dark-card);
            padding: 1rem 1.5rem;
            border-radius: 12px;
            box-shadow: var(--shadow);
            border-left: 4px solid var(--primary);
            min-width: 280px;
            animation: toastIn 0.4s ease-out;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        @keyframes toastIn {
            from { opacity: 0; transform: translateX(-100%); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        .toast.success { border-left-color: var(--success); }
        .toast.error { border-left-color: var(--danger); }
        .toast.info { border-left-color: var(--primary); }
        
        .status-cell {
            text-align: center;
            padding: 5px;
        }
        
        .action-buttons-cell {
            white-space: nowrap;
        }
        
        .action-buttons-cell .action-btn {
            display: inline-block;
        }
        
        /* Leaderboard Table Styles */
        .leaderboard-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
            font-size: 0.95rem;
        }
        
        .leaderboard-table th,
        .leaderboard-table td {
            padding: 1rem 0.75rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            vertical-align: middle;
        }
        
        .leaderboard-table th:nth-child(1),
        .leaderboard-table td:nth-child(1) { /* Rank */
            width: 80px;
            text-align: center;
            font-weight: 700;
        }
        
        .leaderboard-table th:nth-child(2),
        .leaderboard-table td:nth-child(2) { /* Name */
            text-align: left;
            min-width: 150px;
        }
        
        .leaderboard-table th:nth-child(3),
        .leaderboard-table td:nth-child(3) { /* Enrollment */
            width: 120px;
            text-align: center;
        }
        
        .leaderboard-table th:nth-child(4),
        .leaderboard-table td:nth-child(4) { /* Credits */
            text-align: right;
            font-weight: 600;
        }
        
        .leaderboard-table th:nth-child(5),
        .leaderboard-table td:nth-child(5) { /* Count */
            text-align: center;
            width: 140px;
        }
        
        /* Mobile responsiveness for leaderboard */
        @media (max-width: 768px) {
            .leaderboard-table {
                font-size: 0.85rem;
            }
            
            .leaderboard-table th,
            .leaderboard-table td {
                padding: 0.75rem 0.5rem;
            }
            
            .leaderboard-table th:nth-child(1),
            .leaderboard-table td:nth-child(1) { width: 60px; }
            .leaderboard-table th:nth-child(3),
            .leaderboard-table td:nth-child(3) { width: 100px; }
        }
        
        /* Leaderboard Styles */
        .top-winners {
            display: flex;
            justify-content: center;
            gap: 1.5rem;
            margin-bottom: 2rem;
            align-items: center;
            gap: 2rem;
            margin-bottom: 3rem;
            flex-wrap: wrap;
            padding-top: 1rem;
        }
        
        .winner-card {
            background: var(--dark-card);
            border-radius: 16px;
            padding: 1.5rem;
            border-radius: 24px;
            padding: 2rem 1.5rem;
            text-align: center;
            width: 150px;
            border: 2px solid;
            width: 200px;
            border: 2px solid transparent;
            position: relative;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .winner-card:nth-child(2) {
             transform: scale(1.15);
             z-index: 10;
             box-shadow: 0 20px 50px rgba(0,0,0,0.4);
             background: linear-gradient(145deg, var(--dark-card), rgba(251, 191, 36, 0.05));
        }

        .winner-card:hover {
            transform: translateY(-10px) scale(1.05);
        }

        .winner-card:nth-child(2):hover {
            transform: translateY(-10px) scale(1.2);
        }

        .winner-rank {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            font-size: 2.5rem;
            margin-bottom: 0.75rem;
            filter: drop-shadow(0 4px 6px rgba(0,0,0,0.3));
        }
        
        .winner-avatar {
            width: 50px;
            height: 50px;
            width: 70px;
            height: 70px;
            background: var(--gradient-primary);
            border-radius: 50%;
            margin: 0 auto 0.5rem;
            margin: 0 auto 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-size: 2rem;
            border: 4px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }
        
        .winner-name {
            font-weight: 600;
            font-size: 0.9rem;
            font-weight: 700;
            font-size: 1.1rem;
            margin-bottom: 0.25rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            color: var(--text-primary);
        }
        
        .winner-enrollment {
            font-size: 0.7rem;
            font-size: 0.8rem;
            color: var(--text-secondary);
            margin-bottom: 0.5rem;
            margin-bottom: 1rem;
            letter-spacing: 0.5px;
        }
        
        .winner-credits {
            background: rgba(16, 185, 129, 0.2);
            background: rgba(16, 185, 129, 0.15);
            color: #10b981;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
            padding: 0.5rem 1rem;
            border-radius: 50px;
            font-weight: 700;
            font-size: 0.9rem;
            display: inline-block;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.1);
        }
        
        .star-rating-display {
            color: #fbbf24;
            letter-spacing: 2px;
            font-size: 1.1rem;
        }
        
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 1rem;
            }
            
            .tabs {
                flex-wrap: wrap;
            }
            
            .table-container {
                font-size: 0.9rem;
            }
            
            th, td {
                padding: 0.75rem 0.5rem;
            }
            
            /* Mobile Leaderboard Fix */
            .top-winners {
                flex-direction: column;
                gap: 1.5rem;
            }
            
            .winner-card {
                width: 100%;
                max-width: 280px;
            }
            
            .winner-card:nth-child(2) {
                order: -1;
                transform: none; /* Reset scaling on mobile */
            }

            .winner-card:hover {
                /* Simplify hover for mobile */
                transform: translateY(-5px);
            }

            .winner-card:nth-child(2):hover {
                /* Ensure hover on mobile doesn't use the large desktop scale */
                transform: translateY(-5px);
            }
        }
    </style>
</head>
<body>
    <div class="bg-animation"></div>

    <header>
        <div class="header-content">
            <div class="logo">
                <div class="logo-icon">📚</div>
                <h1>StudyShare</h1>
            </div>
            
            <div class="header-actions">
                <div class="admin-badge">👑 Admin</div>

                <button class="header-btn theme-btn" onclick="toggleTheme()" title="Toggle Theme">
                    <i class="fas fa-sun"></i>
                </button>

<div style="position: relative;">
<button class="header-btn notification-btn" onclick="toggleNotifications()">
🔔 <span class="notification-count" id="notificationCount">0</span>
</button>
<div class="notification-dropdown" id="notificationDropdown">
<div class="notification-list" id="notificationList">
<div class="notification-item" style="justify-content: space-between; display: flex; align-items: center; background: rgba(255,255,255,0.05); padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
    <span style="font-weight: 600;">🔔 Notifications (<span id="notificationListCount">0</span>)</span>
    <button class="notification-close-btn" onclick="clearAllAdminNotifications(event)" title="Clear All Notifications">🗑️ Clear All</button>
</div>
<div id="notificationItemsContainer">
    <div class="notification-item" style="text-align: center; color: var(--text-secondary);">
        No notifications yet ✨
    </div>
</div>
</div>
</div>
</div>
<button class="header-btn" onclick="logout()">
<i class="fas fa-sign-out-alt"></i> Logout
</button>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(245, 158, 11, 0.2);">⏳</div>
                <div class="stat-info">
                    <h3 id="pendingCount"><?php echo $stats['pending']; ?></h3>
                    <p>Pending Approvals</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(16, 185, 129, 0.2);">✅</div>
                <div class="stat-info">
                    <h3 id="approvedCount"><?php echo $stats['approved']; ?></h3>
                    <p>Approved Materials</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon" style="background: rgba(99, 102, 241, 0.2);">👥</div>
                <div class="stat-info">
                    <h3 id="usersCount"><?php echo $stats['total_users']; ?></h3>
                    <p>Total Users</p>
                </div>
            </div>
        </div>

        <div class="tabs">
            <button class="tab-btn active" onclick="switchTab('materials')">
                📋 Material Verification
            </button>
            <button class="tab-btn" onclick="switchTab('users')">
                👥 User Management
            </button>
            <button class="tab-btn" onclick="switchTab('leaderboard')">
                🏆 Leaderboard
            </button>
            <button class="tab-btn" onclick="switchTab('feedback')">
                💬 Feedback
            </button>
            <button class="tab-btn" onclick="switchTab('messages')">
                📬 Messages
            </button>
        </div>

        <div id="materialsTab" class="tab-content active">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <div class="card-icon">📋</div>
                        All Materials
                    </h2>
                </div>
                
                <div class="filter-tabs">
                    <button class="filter-btn active" onclick="filterMaterials('all')">
                        📋 All <span class="count" id="countAll"><?php echo count($materials); ?></span>
                    </button>
                    <button class="filter-btn" onclick="filterMaterials('Pending')">
                        ⏳ Pending <span class="count" id="countPending"><?php echo $stats['pending']; ?></span>
                    </button>
                    <button class="filter-btn" onclick="filterMaterials('Approved')">
                        ✅ Approved <span class="count" id="countApproved"><?php echo $stats['approved']; ?></span>
                    </button>
                    <button class="filter-btn" onclick="filterMaterials('Rejected')">
                        ❌ Rejected <span class="count" id="countRejected"><?php echo $stats['rejected']; ?></span>
                    </button>
                </div>
                
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Subject</th>
                                <th>Semester</th>
                                <th>Type</th>
                                <th>Uploaded By</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="materialsList">
                            <?php foreach ($materials as $material): ?>
                            <tr data-status="<?php echo $material['status']; ?>">
                                <td><strong><?php echo htmlspecialchars($material['title']); ?></strong></td>
                                <td><?php echo htmlspecialchars($material['subject']); ?></td>
                                <td>Semester <?php echo htmlspecialchars($material['semester']); ?></td>
                                <td><?php echo htmlspecialchars($material['material_type']); ?></td>
                                <td><?php echo htmlspecialchars($material['uploaded_by'] ?? 'Unknown'); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($material['uploaded_at'])); ?></td>
                                <td class="status-cell">
                                    <span class="status-badge status-<?php echo strtolower($material['status']); ?>">
                                        <?php echo $material['status'] === 'Pending' ? '⏳' : ($material['status'] === 'Approved' ? '✅' : '❌'); ?> 
                                        <?php echo $material['status']; ?>
                                    </span>
                                </td>
                                <td class="action-buttons-cell">
                                    <?php if ($material['status'] === 'Pending'): ?>
                                    <button class="action-btn view-btn" onclick="viewMaterial(<?php echo $material['id']; ?>, '<?php echo htmlspecialchars($material['title']); ?>', '<?php echo htmlspecialchars($material['subject']); ?>', '<?php echo $material['semester']; ?>', '<?php echo htmlspecialchars($material['material_type']); ?>', '<?php echo htmlspecialchars($material['file_name']); ?>', '<?php echo htmlspecialchars($material['file_path']); ?>', '<?php echo htmlspecialchars($material['uploaded_by']); ?>', '<?php echo date('d/m/Y', strtotime($material['uploaded_at'])); ?>')">👁️ View</button>
                                    <button class="action-btn approve-btn" onclick="approveMaterial(<?php echo $material['id']; ?>)">✓ Approve</button>
                                    <button class="action-btn reject-btn" onclick="openRejectModal(<?php echo $material['id']; ?>, '<?php echo htmlspecialchars($material['title']); ?>')">✕ Reject</button>
                                    <?php else: ?>
                                    <button class="action-btn view-btn" onclick="viewMaterial(<?php echo $material['id']; ?>, '<?php echo htmlspecialchars($material['title']); ?>', '<?php echo htmlspecialchars($material['subject']); ?>', '<?php echo $material['semester']; ?>', '<?php echo htmlspecialchars($material['material_type']); ?>', '<?php echo htmlspecialchars($material['file_name']); ?>', '<?php echo htmlspecialchars($material['file_path']); ?>', '<?php echo htmlspecialchars($material['uploaded_by']); ?>', '<?php echo date('d/m/Y', strtotime($material['uploaded_at'])); ?>')">👁️ View</button>
                                    <button class="action-btn delete-btn" onclick="deleteMaterial(<?php echo $material['id']; ?>)">🗑️ Delete</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div id="noMaterials" class="empty-state" style="<?php echo count($materials) > 0 ? 'display: none;' : ''; ?>">
                    <i>📭</i>
                    <p>No materials found!</p>
                </div>
            </div>
        </div>

        <div id="usersTab" class="tab-content">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <div class="card-icon">👥</div>
                        All Users
                    </h2>
                </div>
                
                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <input type="text" id="userSearch" placeholder="🔍 Search by name or enrollment number..." oninput="filterUsers()" 
                        style="width: 100%; background: var(--dark-input); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--text-primary); padding: 0.75rem 1rem; border-radius: 12px; font-size: 0.95rem; outline: none;">
                </div>
                
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Student Name</th>
                                <th>Enrollment Number</th>
                                <th>Email</th>
                                <th>Semester</th>
                                <th>Credits</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="usersList">
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($user['fullname']); ?></strong></td>
                                <td><?php echo htmlspecialchars($user['enrollment']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>Semester <?php echo htmlspecialchars($user['semester']); ?></td>
                                <td><?php echo htmlspecialchars($user['credits']); ?> Credits</td>
                                <td>
                                    <span class="status-badge <?php echo $user['status'] === 'Active' ? 'status-active' : 'status-blocked'; ?>">
                                        <?php echo $user['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="action-btn block-btn" onclick="toggleUserStatus(<?php echo $user['id']; ?>, '<?php echo $user['status']; ?>')">
                                        <?php echo $user['status'] === 'Blocked' ? '✓ Unblock' : '⛔ Block'; ?>
                                    </button>
                                    <button class="action-btn delete-btn" onclick="deleteUser(<?php echo $user['id']; ?>)">🗑️</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div id="noUsers" class="empty-state" style="<?php echo count($users) > 0 ? 'display: none;' : ''; ?>">
                    <i>👥</i>
                    <p>No users registered yet!</p>
                </div>
            </div>
        </div>

        <!-- Leaderboard Tab -->
        <div id="leaderboardTab" class="tab-content">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <div class="card-icon">🏆</div>
                        Leaderboard
                    </h2>
                    <span style="color: var(--text-secondary);"><?php echo count($leaderboard); ?> Users</span>
                </div>
                

                
                <!-- Full Leaderboard Table -->
                <div class="table-container">
<table class="leaderboard-table">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Student Name</th>
                                <th>Enrollment Number</th>
                                <th>Credits</th>
                                <th>Approved Materials</th>
                            </tr>
                        </thead>
                        <tbody id="leaderboardList">
                            <?php foreach ($leaderboard as $index => $user): ?>
                            <tr style="<?php echo $index < 5 ? 'background: rgba(99, 102, 241, 0.05);' : ''; ?>">
                                <td>
                                    <?php if ($index === 0): ?>
                                        <span style="font-size: 1.2rem;">🥇</span>
                                    <?php elseif ($index === 1): ?>
                                        <span style="font-size: 1.2rem;">🥈</span>
                                    <?php elseif ($index === 2): ?>
                                        <span style="font-size: 1.2rem;">🥉</span>
                                    <?php else: ?>
                                        <span style="font-weight: 600; color: var(--text-secondary);"><?php echo $index + 1; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?php echo htmlspecialchars($user['fullname']); ?></strong></td>
                                <td><?php echo htmlspecialchars($user['enrollment']); ?></td>
                                <td>
                                    <span style="color: #10b981; font-weight: 600;"><?php echo htmlspecialchars($user['credits']); ?> 💳</span>
                                </td>
                                <td>
                                    <span class="status-badge status-approved">✅ <?php echo htmlspecialchars($user['approved_count']); ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div id="noLeaderboard" class="empty-state" style="<?php echo count($leaderboard) > 0 ? 'display: none;' : ''; ?>">
                    <i>🏆</i>
                    <p>No users on leaderboard yet!</p>
                </div>
            </div>
        </div>

        <!-- Feedback Tab -->
        <div id="feedbackTab" class="tab-content">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <div class="card-icon">💬</div>
                        Student Feedback
                    </h2>
                    <span style="color: var(--text-secondary);"><?php echo count($feedbacks); ?> Reviews</span>
                </div>
                
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Rating</th>
                                <th>Message</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody id="feedbackList">
                            <?php foreach ($feedbacks as $feedback): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($feedback['fullname'] ?? 'Unknown'); ?></strong><br>
                                    <span style="font-size: 0.8rem; color: var(--text-secondary);"><?php echo htmlspecialchars($feedback['enrollment'] ?? '-'); ?></span>
                                </td>
                                <td>
                                    <div class="star-rating-display">
                                        <?php 
                                        $rating = intval($feedback['rating']);
                                        for($i=1; $i<=5; $i++) {
                                            echo ($i <= $rating) ? '★' : '☆';
                                        }
                                        ?>
                                        <span style="font-size: 0.85rem; color: var(--text-secondary); margin-left: 5px;">(<?php echo $rating; ?>)</span>
                                    </div>
                                </td>
                                <td>
                                    <div style="max-width: 400px; white-space: pre-wrap;"><?php echo htmlspecialchars($feedback['message']); ?></div>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($feedback['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div id="noFeedback" class="empty-state" style="<?php echo count($feedbacks) > 0 ? 'display: none;' : ''; ?>">
                    <i>💬</i>
                    <p>No feedback received yet!</p>
                </div>
            </div>
        </div>

        <!-- Messages Tab -->
        <div id="messagesTab" class="tab-content">
            <div class="card" style="height: 80vh; display: grid; grid-template-columns: 300px 1fr; gap: 0; padding: 0; overflow: hidden;">
                
                <div style="background: rgba(0,0,0,0.2); border-right: 1px solid rgba(255,255,255,0.1); display: flex; flex-direction: column;">
                    <div style="padding: 1rem; border-bottom: 1px solid rgba(255,255,255,0.1); font-weight: 600;">Conversations</div>
                    <div id="chatUserList" style="flex: 1; overflow-y: auto;">

                    </div>
                </div>
                
                <!-- Chat Area -->
                <div style="display: flex; flex-direction: column; background: var(--dark-card);">
                    <div id="chatHeader" style="padding: 1rem; border-bottom: 1px solid rgba(255,255,255,0.1); font-weight: 600;">
                        Select a student to chat
                    </div>
                    
                    <div id="adminMsgList" style="flex: 1; overflow-y: auto; padding: 1rem; display: flex; flex-direction: column; gap: 0.5rem; background: rgba(0,0,0,0.2);">
                
                    </div>
                    
                    <div id="chatInputArea" style="padding: 1rem; border-top: 1px solid rgba(255,255,255,0.1); display: none; gap: 0.5rem;">
                        <input type="text" id="adminChatInput" placeholder="Type reply..." 
                            style="flex: 1; background: var(--dark-input); border: 1px solid rgba(255,255,255,0.1); color: white; padding: 0.8rem; border-radius: 20px; outline: none;">
                        <button onclick="sendReply()" 
                            style="background: var(--gradient-primary); border: none; width: 45px; height: 45px; border-radius: 50%; color: white; cursor: pointer;">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </div>
                </div>
            </div>
            <style>
                .chat-user-item { padding: 1rem; cursor: pointer; transition: background 0.2s; border-bottom: 1px solid rgba(255,255,255,0.05); }
                .chat-user-item:hover, .chat-user-item.active { background: rgba(99, 102, 241, 0.1); }
                .unread-badge { background: var(--danger); color: white; padding: 2px 6px; border-radius: 10px; font-size: 0.7rem; margin-left: 5px; }
                
                .msg-bubble {
                    max-width: 70%;
                    padding: 0.6rem 1rem;
                    border-radius: 12px;
                    font-size: 0.95rem;
                    line-height: 1.4;
                }
                .msg-student { align-self: flex-start; background: var(--dark-input); color: var(--text-primary); border-bottom-left-radius: 2px; }
                .msg-admin { align-self: flex-end; background: var(--gradient-primary); color: white; border-bottom-right-radius: 2px; }
            </style>
        </div>

    <div id="rejectModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>❌ Reject Material</h3>
                <button class="close-btn" onclick="closeModal('rejectModal')">✕</button>
            </div>
            
            <p id="rejectMaterialTitle" style="margin-bottom: 1rem; color: var(--text-secondary);"></p>
            
            <div class="form-group">
                <label>Rejection Message (visible to student):</label>
                <textarea id="rejectReason" placeholder="Enter reason for rejection..."></textarea>
            </div>
            
            <div class="modal-actions">
                <button class="submit-btn" onclick="confirmReject()">❌ Reject</button>
                <button class="cancel-btn" onclick="closeModal('rejectModal')">Cancel</button>
            </div>
        </div>
    </div>

    <div id="viewModal" class="modal">
        <div class="modal-content" id="viewModalContent">
        </div>
    </div>

    <!-- Notification Sound -->
    <audio id="chatNotificationSound" src="assets/notification.mp3" preload="auto"></audio>

    <div id="toastContainer" class="toast-container"></div>

    <script>
        let currentRejectMaterial = null;
        let currentFilter = 'all';
        
        // --- MESSAGING LOGIC ---
        let activeChatUserId = null;
        let msgPollInterval;
        let previousTotalUnread = 0;

        function loadChatUsers() {
            fetch('get_chat_users.php')
                .then(res => res.json())
                .then(users => {
                    // Check for new messages and play sound
                    const newTotalUnread = users.reduce((sum, user) => sum + parseInt(user.unread_count), 0);
                    if (newTotalUnread > previousTotalUnread) {
                        const sound = document.getElementById('chatNotificationSound');
                        if (sound) {
                            sound.play().catch(e => console.log("Audio play failed: User interaction may be required."));
                        }
                    }
                    previousTotalUnread = newTotalUnread; // Update for next poll

                    const list = document.getElementById('chatUserList');
                    if (!list) return;

                    list.innerHTML = users.map(u => `
                        <div class="chat-user-item ${activeChatUserId == u.id ? 'active' : ''}" onclick="openChat(${u.id}, '${u.fullname}')">
                            <div style="font-weight: 600;">${u.fullname} ${u.unread_count > 0 ? `<span class="unread-badge">${u.unread_count}</span>` : ''}</div>
                            <div style="font-size: 0.8rem; color: var(--text-secondary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${u.enrollment}</div>
                        </div>
                    `).join('');
                });
        }

        function openChat(userId, name) {
            activeChatUserId = userId;
            document.getElementById('chatHeader').textContent = `Chat with ${name}`;
            document.getElementById('chatInputArea').style.display = 'flex';
            loadMessages();
            loadChatUsers(); // Refresh to clear unread
        }

        function loadMessages() {
            if(!activeChatUserId) return;
            fetch(`get_messages.php?student_id=${activeChatUserId}`)
                .then(res => res.json())
                .then(msgs => {
                    const list = document.getElementById('adminMsgList');
                    list.innerHTML = msgs.map(m => `
                        <div class="msg-bubble ${m.sender === 'student' ? 'msg-student' : 'msg-admin'}">
                            ${m.message}
                            <div style="font-size: 0.65rem; opacity: 0.7; text-align: right; margin-top: 2px; display: flex; align-items: center; justify-content: flex-end; gap: 4px;">
                                ${new Date(m.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}
                                ${m.sender === 'admin' ? 
                                    (m.is_read == 1 
                                        ? '<i class="fas fa-check-double" style="color: #3b82f6;" title="Read"></i>' 
                                        : '<i class="fas fa-check" style="color: rgba(255,255,255,0.6);" title="Sent"></i>'
                                    ) : ''}
                            </div>
                        </div>
                    `).join('');
                    if (list.scrollTop + list.clientHeight >= list.scrollHeight - 100) {
                        list.scrollTop = list.scrollHeight;
                    }
                });
        }

        function sendReply() {
            if(!activeChatUserId) return;
            const input = document.getElementById('adminChatInput');
            const text = input.value.trim();
            if(!text) return;
            
            const formData = new FormData();
            formData.append('student_id', activeChatUserId);
            formData.append('message', text);
            
            fetch('send_message.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if(data.success) {
                        input.value = '';
                        loadMessages();
                    }
                });
        }

        function switchTab(tabName) {
            // Use event.currentTarget to reliably get the button element
            const clickedBtn = event.currentTarget || event.target.closest('.tab-btn');
            
            clearInterval(msgPollInterval);
            
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            if(clickedBtn) clickedBtn.classList.add('active');
            
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            if (tabName === 'materials') {
                document.getElementById('materialsTab').classList.add('active');
            } else if (tabName === 'users') {
                document.getElementById('usersTab').classList.add('active');
            } else if (tabName === 'leaderboard') {
                document.getElementById('leaderboardTab').classList.add('active');
            } else if (tabName === 'feedback') {
                document.getElementById('feedbackTab').classList.add('active');
            } else if (tabName === 'messages') {
                document.getElementById('messagesTab').classList.add('active');
                // Initialize unread count before starting poll
                fetch('get_chat_users.php').then(r => r.json()).then(users => {
                    previousTotalUnread = users.reduce((sum, user) => sum + parseInt(user.unread_count), 0);
                });
                loadChatUsers();
                msgPollInterval = setInterval(() => { loadChatUsers(); loadMessages(); }, 3000);
            }
        }

        function filterMaterials(filter) {
            currentFilter = filter;
            
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            
            const rows = document.querySelectorAll('#materialsList tr');
            let visibleCount = 0;
            
            rows.forEach(row => {
                const status = row.getAttribute('data-status');
                if (filter === 'all' || status === filter) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });
            
            document.getElementById('noMaterials').style.display = visibleCount === 0 ? 'block' : 'none';
        }

        function filterUsers() {
            const searchText = document.getElementById('userSearch').value.toLowerCase();
            const rows = document.querySelectorAll('#usersList tr');
            let visibleCount = 0;
            
            rows.forEach(row => {
                const name = row.cells[0].textContent.toLowerCase();
                const enrollment = row.cells[1].textContent.toLowerCase();
                
                if (name.includes(searchText) || enrollment.includes(searchText)) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });
            
            document.getElementById('noUsers').style.display = visibleCount === 0 ? 'block' : 'none';
        }

        function viewMaterial(id, title, subject, semester, type, file, filePath, uploadedBy, date) {
            const ext = file.split('.').pop().toLowerCase();
            let fileDisplay = '';

            // Check if file is previewable in browser
            if (['pdf', 'txt', 'jpg', 'jpeg', 'png', 'gif'].includes(ext)) {
                fileDisplay = `<iframe src="${filePath}" style="width: 100%; height: 60vh; border: none; background: white;"></iframe>`;
            } else {
                fileDisplay = `
                    <div style="text-align: center; padding: 3rem;">
                        <p style="font-size: 4rem; margin-bottom: 1rem;">📄</p>
                        <p style="margin-bottom: 1rem;">This file type (.${ext}) cannot be previewed directly.</p>
                        <a href="${filePath}" target="_blank" class="action-btn view-btn" style="display: inline-block; text-decoration: none; padding: 0.8rem 1.5rem; font-size: 1rem;">📂 Open File</a>
                    </div>
                `;
            }

            let contentHtml = `
                <div class="modal-header">
                    <h3>👁️ ${title}</h3>
                    <button class="close-btn" onclick="closeModal('viewModal')">✕</button>
                </div>
                <div style="margin-bottom: 1rem; color: var(--text-secondary); font-size: 0.9rem;">
                    <p><strong>Subject:</strong> ${subject} | <strong>Type:</strong> ${type} | <strong>By:</strong> ${uploadedBy} | <strong>Date:</strong> ${date}</p>
                </div>
                <div style="background: var(--dark-input); border-radius: 12px; overflow: hidden;">
                    ${fileDisplay}
                </div>
                <div class="modal-actions">
                    <button class="cancel-btn" onclick="closeModal('viewModal')">Close</button>
                </div>
            `;
            
            document.getElementById('viewModalContent').innerHTML = contentHtml;
            document.getElementById('viewModal').style.display = 'flex';
        }

        function deleteMaterial(id) {
            if (!confirm('Are you sure you want to delete this material?')) {
                return;
            }
            
            sendRequest({ action: 'delete_material', material_id: id })
                .then(response => {
                    if (response.success) {
                        showToast('🗑️ Material deleted!', 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showToast(response.message || 'Error deleting material', 'error');
                    }
                });
        }

        function approveMaterial(id) {
            sendRequest({ action: 'approve_material', material_id: id })
                .then(response => {
                    if (response.success) {
                        showToast('✅ Material approved! +5 Credits awarded', 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showToast(response.message || 'Error approving material', 'error');
                    }
                });
        }

        function openRejectModal(id, title) {
            currentRejectMaterial = { id, title };
            document.getElementById('rejectMaterialTitle').textContent = `Material: ${title}`;
            document.getElementById('rejectReason').value = '';
            document.getElementById('rejectModal').style.display = 'flex';
        }

        function confirmReject() {
            const reason = document.getElementById('rejectReason').value.trim();
            
            if (!reason) {
                showToast('Please enter a rejection message', 'error');
                return;
            }
            
            sendRequest({ 
                action: 'reject_material', 
                material_id: currentRejectMaterial.id,
                rejection_message: reason
            })
                .then(response => {
                    if (response.success) {
                        showToast('❌ Material rejected', 'success');
                        closeModal('rejectModal');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showToast(response.message || 'Error rejecting material', 'error');
                    }
                });
            
            currentRejectMaterial = null;
        }

        function toggleUserStatus(userId, currentStatus) {
            sendRequest({ 
                action: 'toggle_user_status', 
                user_id: userId,
                current_status: currentStatus
            })
                .then(response => {
                    if (response.success) {
                        showToast(response.message, 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showToast(response.message || 'Error updating user status', 'error');
                    }
                });
        }

        function deleteUser(userId) {
            if (!confirm('Delete this user? This action cannot be undone.')) {
                return;
            }
            
            sendRequest({ action: 'delete_user', user_id: userId })
                .then(response => {
                    if (response.success) {
                        showToast('User deleted', 'success');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showToast(response.message || 'Error deleting user', 'error');
                    }
                });
        }

        function sendRequest(data) {
            return fetch('Admin_Dashboard.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams(data)
            })
            .then(response => response.json())
            .catch(error => {
                console.error('Error:', error);
                return { success: false, message: 'Network error' };
            });
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function showToast(message, type = 'info') {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.innerHTML = `
                <span>${type === 'success' ? '✅' : type === 'error' ? '❌' : 'ℹ️'}</span>
                <span>${message}</span>
            `;
            container.appendChild(toast);
            
            setTimeout(() => {
                toast.style.animation = 'toastIn 0.4s ease-out reverse';
                setTimeout(() => toast.remove(), 400);
            }, 3000);
        }

function logout() {
window.location.href = 'login.php';
}

// Notification functions
function toggleNotifications() {
    const dropdown = document.getElementById('notificationDropdown');
    dropdown.classList.toggle('show');
}

function updateNotificationCount(count) {
    const badge = document.getElementById('notificationCount');
    badge.textContent = count;
    if (count > 0) badge.classList.add('show');
    else badge.classList.remove('show');
}

async function loadAdminNotifications() {
    try {
        const response = await fetch('Admin_Dashboard_notifications.php?limit=10');
        const notifications = await response.json();
        updateNotificationCount(notifications.length);
        updateNotificationListCount(notifications.length);
        
        const container = document.getElementById('notificationItemsContainer');
        if (notifications.length > 0) {
            container.innerHTML = notifications.map(n => `
                <div class="notification-item">
                    <div style="font-weight: 600; margin-bottom: 4px; color: var(--primary);">${n.title}</div>
                    <div class="notification-message" style="margin-bottom: 4px;">${n.message}</div>
                    <div class="notification-date" style="font-size: 0.75rem; color: var(--text-secondary);">${new Date(n.created_at).toLocaleString()}</div>
                </div>
            `).join('');
        } else {
            container.innerHTML = '<div class="notification-item" style="text-align: center; color: var(--text-secondary);">No notifications yet ✨</div>';
        }
    } catch (error) {
        console.error('Error loading notifications:', error);
    }
}

function updateNotificationListCount(count) {
    const countEl = document.getElementById('notificationListCount');
    if (countEl) countEl.textContent = count;
}

async function clearAllAdminNotifications(event) {
    event.stopPropagation();
    if (!confirm('🗑️ Clear all notifications? This action cannot be undone.')) return;
    
    try {
        const response = await fetch('Admin_Dashboard_notifications.php?action=clear_all');
        const result = await response.json();
        
        if (result.success) {
            updateNotificationCount(0);
            updateNotificationListCount(0);
            document.getElementById('notificationItemsContainer').innerHTML = 
                '<div class="notification-item" style="text-align: center; color: var(--text-secondary);">No notifications yet ✨</div>';
            showToast('✅ All notifications cleared!', 'success');
            toggleNotifications(); // Close dropdown
        } else {
            showToast('❌ ' + (result.message || 'Error clearing notifications'), 'error');
        }
    } catch (error) {
        console.error('Clear notifications error:', error);
        showToast('❌ Network error. Please try again.', 'error');
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    loadAdminNotifications();
    
    // Initialize Theme
    const savedTheme = localStorage.getItem('dks_theme') || 'dark';
    document.documentElement.setAttribute('data-theme', savedTheme);
    updateThemeIcon(savedTheme);
});

function toggleTheme() {
    const html = document.documentElement;
    const currentTheme = html.getAttribute('data-theme');
    const newTheme = currentTheme === 'light' ? 'dark' : 'light';
    
    html.setAttribute('data-theme', newTheme);
    localStorage.setItem('dks_theme', newTheme);
    updateThemeIcon(newTheme);
}

function updateThemeIcon(theme) {
    const icon = document.querySelector('.theme-btn i');
    if(icon) {
        icon.className = theme === 'light' ? 'fas fa-moon' : 'fas fa-sun';
    }
}

window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
    // Close notification dropdown if clicked outside
    if (!event.target.closest('.notification-btn') && !event.target.closest('.notification-dropdown')) {
        document.getElementById('notificationDropdown').classList.remove('show');
    }
}
    </script>
</body>
</html>
