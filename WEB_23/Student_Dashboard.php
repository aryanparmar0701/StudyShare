<?php
// Initialize the session
session_start();

// Check if the user is logged in, if not then redirect him to login page
if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true || $_SESSION["role"] !== 'student') {
    header("location: login.php");
    exit;
}

// Include config file
require_once "config.php";

// Define variables and initialize with empty values
$fullname = $enrollment = $email = $course = $year = $semester = "";
$credits = 0;
$id = $_SESSION["id"];

// Prepare a select statement
$sql = "SELECT fullname, enrollment, email, course, year, semester, credits FROM users WHERE id = ?";

if ($stmt = mysqli_prepare($conn, $sql)) {
    // Bind variables to the prepared statement as parameters
    mysqli_stmt_bind_param($stmt, "i", $param_id);
    
    // Set parameters
    $param_id = $id;
    
    // Attempt to execute the prepared statement
    if (mysqli_stmt_execute($stmt)) {
        // Store result
        mysqli_stmt_bind_result($stmt, $fullname, $enrollment, $email, $course, $year, $semester, $credits);
        
        if(mysqli_stmt_fetch($stmt)){
            // Data fetched successfully
        } else {
            // Handle error - User found in session but not in DB?
            // Force logout
            session_destroy();
            header("location: login.php");
            exit;
        }
    } else {
        echo "Oops! Something went wrong. Please try again later.";
    }

    // Close statement
    mysqli_stmt_close($stmt);
}

// Fetch leaderboard data
$leaderboard_data = [];
// Removed 'WHERE u.role = student' to fix the Unknown column error
$leaderboard_sql = "SELECT u.id, u.fullname, u.enrollment, u.credits, COUNT(m.id) as approved_count FROM users u LEFT JOIN materials m ON u.id = m.user_id AND m.status = 'Approved' GROUP BY u.id ORDER BY u.credits DESC, u.fullname ASC";
if ($leaderboard_result = mysqli_query($conn, $leaderboard_sql)) {
    while ($row = mysqli_fetch_assoc($leaderboard_result)) {
        $leaderboard_data[] = $row;
    }
}

// Close connection
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudyShare - Student Dashboard</title>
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
            --gradient-bronze: linear-gradient(135deg, #cd7f32 0%, #da8a67 100%);
            --gradient-silver: linear-gradient(135deg, #94a3b8 0%, #cbd5e1 100%);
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
        [data-theme="light"] .profile-menu-btn {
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
        
        /* Header */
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
            box-shadow: var(--shadow-sm);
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
        
        .credit-display {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.3);
            padding: 0.6rem 1.2rem;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
        }
        
        .credit-display:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 20px rgba(16, 185, 129, 0.3);
        }
        
        .credit-display span {
            color: #10b981;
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
        
        /* Profile Menu Dropdown */
        .profile-menu {
            position: relative;
        }
        
        .profile-menu-btn {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            padding: 0.5rem 1rem;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            min-width: 140px;
        }
        
        .profile-menu-btn:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
        }
        
        .profile-menu-avatar {
            width: 32px;
            height: 32px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            overflow: hidden;
        }
        
        .profile-menu-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .profile-menu-name {
            flex: 1;
            text-align: left;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 80px;
        }
        
        .profile-menu-arrow {
            font-size: 0.7rem;
            transition: transform 0.3s ease;
        }
        
        .profile-menu-btn.active .profile-menu-arrow {
            transform: rotate(180deg);
        }
        
        .profile-dropdown {
            display: none;
            position: absolute;
            top: calc(100% + 8px);
            right: 0;
            width: 220px;
            background: var(--dark-card);
            border-radius: 16px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 255, 255, 0.1);
            overflow: hidden;
            z-index: 1001;
            animation: dropdownIn 0.3s ease-out;
        }
        
        .profile-dropdown.show {
            display: block;
        }
        
        .profile-dropdown-header {
            padding: 1.25rem;
            background: linear-gradient(135deg, rgba(99, 102, 241, 0.2) 0%, rgba(139, 92, 246, 0.2) 100%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .profile-dropdown-avatar {
            width: 48px;
            height: 48px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            overflow: hidden;
            border: 2px solid rgba(255, 255, 255, 0.2);
        }
        
        .profile-dropdown-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .profile-dropdown-info h4 {
            font-size: 0.95rem;
            font-weight: 600;
            margin-bottom: 0.15rem;
        }
        
        .profile-dropdown-info p {
            font-size: 0.75rem;
            color: var(--text-secondary);
        }
        
        .profile-dropdown-menu {
            padding: 0.5rem;
        }
        
        .profile-dropdown-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: var(--text-primary);
            font-weight: 500;
        }
        
        .profile-dropdown-item:hover {
            background: rgba(99, 102, 241, 0.15);
        }
        
        .profile-dropdown-item i {
            width: 20px;
            text-align: center;
            font-size: 1rem;
        }
        
        .profile-dropdown-item.logout {
            color: var(--danger);
        }
        
        .profile-dropdown-item.logout:hover {
            background: rgba(239, 68, 68, 0.15);
        }
        
        .profile-dropdown-divider {
            height: 1px;
            background: rgba(255, 255, 255, 0.1);
            margin: 0.5rem 0;
        }
        
        /* Main Container */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        
        /* Tabs Container */
        .tabs-container {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        /* Tabs */
        .tabs {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }
        
        .tab-btn {
            padding: 1rem 1.5rem;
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
        
        .dashboard {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 2rem;
        }
        
        @media (max-width: 1024px) {
            .dashboard {
                grid-template-columns: 1fr;
            }
        }
        
        /* Cards */
        .card {
            background: var(--dark-card);
            border-radius: 20px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
            box-shadow: var(--shadow);
            animation: fadeInUp 0.6s ease-out;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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
        
        /* Sidebar */
        .sidebar {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            height: fit-content;
        }
        
        /* Leaderboard Card - Bottom Left */
        .leaderboard-card {
            background: linear-gradient(145deg, #1e293b 0%, #0f172a 100%);
            border-radius: 16px;
            padding: 0.75rem;
            border: 1px solid rgba(99, 102, 241, 0.3);
            box-shadow: 0 4px 20px rgba(99, 102, 241, 0.15), 0 0 30px rgba(99, 102, 241, 0.1) inset;
        }
        
        .leaderboard-header {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
            font-weight: 700;
            color: #8b5cf6;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 0.4rem;
            border-radius: 8px;
            background: rgba(99, 102, 241, 0.15);
            border: 1px solid rgba(99, 102, 241, 0.2);
        }
        
        /* Leaderboard List Items */
        .leaderboard-list {
            list-style: none;
        }
        
        .leaderboard-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.5rem 0.6rem;
            border-radius: 10px;
            margin-bottom: 0.4rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid transparent;
        }
        
        .leaderboard-item:hover {
            background: rgba(99, 102, 241, 0.1);
            transform: translateX(3px);
            border-color: rgba(99, 102, 241, 0.2);
        }
        
        .leaderboard-item.current-user {
            background: rgba(99, 102, 241, 0.2);
            border: 1px solid rgba(99, 102, 241, 0.4);
        }
        
        .rank {
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            font-weight: 700;
            font-size: 0.7rem;
        }
        
        .rank-1 { background: var(--gradient-gold); color: #000; }
        .rank-2 { background: var(--gradient-silver); color: #000; }
        .rank-3 { background: var(--gradient-bronze); color: #000; }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex: 1;
        }
        
        .user-avatar {
            width: 28px;
            height: 28px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
        }
        
        .user-name {
            font-weight: 500;
            font-size: 0.85rem;
        }
        
        .user-credits {
            display: flex;
            align-items: center;
            gap: 0.2rem;
            color: #10b981;
            font-weight: 600;
            font-size: 0.8rem;
        }
        
        .badge-icon {
            font-size: 0.9rem;
        }
        
        /* Status Badges */
        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.8rem;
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
        
        /* Rejection Message */
        .rejection-message {
            margin-top: 0.5rem;
            padding: 0.5rem;
            background: rgba(239, 68, 68, 0.1);
            border-radius: 8px;
            font-size: 0.85rem;
            color: #ef4444;
        }
        
        /* Main Content */
        .main-content {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        /* Dashboard Layout - Leaderboard at bottom left */
        .dashboard {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 1.5rem;
        }
        
        .dashboard .sidebar {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 1.5rem;
        }
        
        .dashboard .right-section {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .leaderboard-card {
            background: var(--dark-card);
            border-radius: 20px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
            box-shadow: var(--shadow);
        }
        
        .leaderboard-header {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
            font-size: 1.1rem;
            font-weight: 600;
        }
        
        /* Download Filters */
        .download-filters {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-secondary);
            font-size: 0.85rem;
            font-weight: 500;
        }
        
        .filter-group select {
            width: 100%;
            background: var(--dark-input);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            padding: 0.75rem 1rem;
            border-radius: 12px;
            font-size: 0.95rem;
        }
        
        .filter-group select:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        /* Materials List */
        .materials-list {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        
        .material-item {
            background: var(--dark-card);
            border-radius: 16px;
            padding: 1.25rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
            animation: fadeInUp 0.5s ease-out;
            animation-fill-mode: both;
        }
        
        .material-item:nth-child(1) { animation-delay: 0.1s; }
        .material-item:nth-child(2) { animation-delay: 0.2s; }
        .material-item:nth-child(3) { animation-delay: 0.3s; }
        .material-item:nth-child(4) { animation-delay: 0.4s; }
        .material-item:nth-child(5) { animation-delay: 0.5s; }
        
        .material-item:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-sm);
            border-color: rgba(99, 102, 241, 0.3);
        }
        
        .material-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .material-icon {
            width: 50px;
            height: 50px;
            background: var(--gradient-primary);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .material-details h3 {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .material-meta {
            display: flex;
            gap: 1rem;
            font-size: 0.85rem;
            color: var(--text-secondary);
        }
        
        .material-meta span {
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        
        .material-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .action-btn {
            padding: 0.4rem 0.7rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            transition: all 0.3s ease;
        }
        
        .download-btn {
            background: var(--gradient-success);
            color: white;
        }
        
        .download-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(16, 185, 129, 0.4);
        }
        
        /* Modals */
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
            max-width: 500px;
            width: 100%;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255, 255, 255, 0.1);
            animation: modalIn 0.3s ease-out;
        }
        
        @keyframes modalIn {
            from {
                opacity: 0;
                transform: scale(0.9) translateY(20px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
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
        
        /* Wallet Modal */
        .wallet-balance {
            text-align: center;
            margin: 1.5rem 0;
        }
        
        .wallet-balance .amount {
            font-size: 3.5rem;
            font-weight: 700;
            background: var(--gradient-success);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .wallet-balance .label {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
        
        .modal-actions {
            display: flex;
            gap: 0.75rem;
            margin-top: 1.5rem;
        }
        
        .cancel-btn-modal {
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
        
        .cancel-btn-modal:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        /* Profile Modal */
        .profile-avatar {
            width: 80px;
            height: 80px;
            background: var(--gradient-primary);
            border-radius: 50%;
            margin: 0 auto 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
        }
        
        .profile-form {
            margin: 1.5rem 0;
        }
        
        .profile-form label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
        
        .profile-form input,
        .profile-form select {
            width: 100%;
            background: var(--dark-input);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            padding: 0.85rem 1rem;
            border-radius: 12px;
            font-size: 1rem;
        }
        
        .profile-form input:focus,
        .profile-form select:focus {
            outline: none;
            border-color: var(--primary);
        }
        
        .profile-form input:disabled,
        .profile-form select:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            background: rgba(128, 128, 128, 0.1);
        }

        .save-btn {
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
        
        .save-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(99, 102, 241, 0.4);
        }
        
        /* Toast Notifications */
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
            from {
                opacity: 0;
                transform: translateX(-100%);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        .toast.success { border-left-color: var(--success); }
        .toast.error { border-left-color: var(--danger); }
        .toast.info { border-left-color: var(--primary); }
        
        /* Notifications Dropdown */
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
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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
        }

        .notification-close-btn:hover {
            background: var(--danger);
            color: white;
        }

        .notification-date {
            font-size: 0.75rem;
            color: var(--text-secondary);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-secondary);
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            display: block;
        }
        
/* Upload Material Card - Custom Styles */
.upload-card {
    background: var(--dark-card);
    border-radius: 24px;
    padding: 2rem;
    border: 2px solid rgba(99, 102, 241, 0.4);
    box-shadow: var(--shadow), 0 0 30px rgba(99, 102, 241, 0.1) inset;
    animation: fadeInUp 0.6s ease-out;
}

.upload-card .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    padding-bottom: 1.5rem;
    border-bottom: 2px solid rgba(99, 102, 241, 0.2);
}

.upload-card .card-title {
    font-size: 1.5rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    color: var(--text-primary);
}

.upload-card .card-icon {
    width: 48px;
    height: 48px;
    background: var(--gradient-primary);
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    box-shadow: 0 4px 15px rgba(99, 102, 241, 0.4);
}

/* Upload Form Styles */
.upload-form {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.upload-form .form-group {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.upload-form .form-group label {
    font-size: 0.95rem;
    font-weight: 600;
    color: var(--text-secondary);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.upload-form .form-group label::before {
    content: '';
    width: 4px;
    height: 20px;
    background: var(--gradient-primary);
    border-radius: 2px;
}

.upload-form .form-group select,
.upload-form .form-group input[type="text"] {
    background: var(--dark-input);
    border: 2px solid rgba(99, 102, 241, 0.2);
    color: var(--text-primary);
    padding: 1rem 1.25rem;
    border-radius: 14px;
    font-size: 1rem;
    font-weight: 500;
    transition: all 0.3s ease;
    outline: none;
}

.upload-form .form-group select:focus,
.upload-form .form-group input[type="text"]:focus {
    border-color: rgba(99, 102, 241, 0.6);
    box-shadow: 0 0 20px rgba(99, 102, 241, 0.2);
    transform: translateY(-2px);
}

.upload-form .form-group select:hover,
.upload-form .form-group input[type="text"]:hover {
    border-color: rgba(99, 102, 241, 0.4);
    background: var(--dark-input);
}

/* File Input Custom Styling */
.upload-form .file-input-wrapper {
    position: relative;
}

.upload-form .file-input-wrapper input[type="file"] {
    position: absolute;
    width: 100%;
    height: 100%;
    opacity: 0;
    cursor: pointer;
    z-index: 2;
}

.upload-form .file-input-display {
    background: var(--dark-input);
    border: 2px dashed rgba(99, 102, 241, 0.4);
    border-radius: 14px;
    padding: 2rem;
    text-align: center;
    transition: all 0.3s ease;
    cursor: pointer;
}

.upload-form .file-input-display:hover {
    border-color: rgba(99, 102, 241, 0.8);
    background: rgba(99, 102, 241, 0.1);
    transform: scale(1.02);
}

.upload-form .file-input-display i {
    font-size: 3rem;
    display: block;
    margin-bottom: 0.75rem;
}

.upload-form .file-input-display span {
    color: var(--text-secondary);
    font-weight: 500;
    font-size: 1rem;
}

/* Upload Button */
.upload-form .upload-btn {
    background: var(--gradient-primary);
    color: white;
    border: none;
    padding: 1.25rem 2rem;
    border-radius: 14px;
    font-size: 1.1rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
    margin-top: 1rem;
    text-transform: uppercase;
    letter-spacing: 1px;
    box-shadow: 0 4px 20px rgba(99, 102, 241, 0.4);
}

.upload-form .upload-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 30px rgba(99, 102, 241, 0.6);
    background: linear-gradient(135deg, #818cf8 0%, #a78bfa 100%);
}

.upload-form .upload-btn:active {
    transform: translateY(-1px);
    box-shadow: 0 4px 15px rgba(99, 102, 241, 0.4);
}

/* Form row for side-by-side fields */
.upload-form .form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.5rem;
}

@media (max-width: 600px) {
    .upload-form .form-row {
        grid-template-columns: 1fr;
    }
}

/* Input placeholder styling */
.upload-form ::placeholder {
    color: #64748b;
    opacity: 0.7;
}

/* Select dropdown arrow custom styling */
.upload-form .form-group select {
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='%2394a3b8' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 1rem center;
    background-size: 1.2rem;
    padding-right: 3rem;
}

/* ========== LEADERBOARD STYLES (From Admin Dashboard) ========== */
/* Table */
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
.leaderboard-table td:nth-child(1) { width: 80px; text-align: center; font-weight: 700; }
.leaderboard-table th:nth-child(2),
.leaderboard-table td:nth-child(2) { text-align: left; min-width: 150px; }
.leaderboard-table th:nth-child(3),
.leaderboard-table td:nth-child(3) { width: 120px; text-align: center; }
.leaderboard-table th:nth-child(4),
.leaderboard-table td:nth-child(4) { text-align: right; font-weight: 600; }
.leaderboard-table th:nth-child(5),
.leaderboard-table td:nth-child(5) { text-align: center; width: 140px; }

.leaderboard-table th {
    background: var(--dark-input);
    font-weight: 600;
    color: var(--text-secondary);
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    text-align: left; /* Default align */
}

/* Top Winners Cards */
.top-winners {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 2rem;
    margin-bottom: 3rem;
    flex-wrap: wrap;
    padding-top: 1rem;
}

.winner-card {
    background: var(--dark-card);
    border-radius: 24px;
    padding: 2rem 1.5rem;
    text-align: center;
    width: 200px;
    border: 2px solid transparent;
    position: relative;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}

/* 1st Place Styling (Middle Card) */
.winner-card.rank-1-card {
    transform: scale(1.15);
    z-index: 10;
    box-shadow: 0 20px 50px rgba(0,0,0,0.4);
    background: linear-gradient(145deg, var(--dark-card), rgba(251, 191, 36, 0.05));
    border-color: rgba(251, 191, 36, 0.2);
}

.winner-card:hover { transform: translateY(-10px) scale(1.05); }
.winner-card.rank-1-card:hover { transform: translateY(-10px) scale(1.2); }

.winner-rank {
    font-size: 2.5rem;
    margin-bottom: 0.75rem;
    filter: drop-shadow(0 4px 6px rgba(0,0,0,0.3));
}

.winner-avatar {
    width: 70px;
    height: 70px;
    background: var(--gradient-primary);
    border-radius: 50%;
    margin: 0 auto 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    border: 4px solid rgba(255, 255, 255, 0.1);
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
}

.winner-name {
    font-weight: 700;
    font-size: 1.1rem;
    margin-bottom: 0.25rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    color: var(--text-primary);
}

.winner-credits {
    background: rgba(16, 185, 129, 0.15);
    color: #10b981;
    padding: 0.5rem 1rem;
    border-radius: 50px;
    font-weight: 700;
    font-size: 0.9rem;
    display: inline-block;
    box-shadow: 0 4px 10px rgba(16, 185, 129, 0.1);
}

/* Scrollbar */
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
        
        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 1rem;
            }
            
            .header-actions {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .dashboard {
                grid-template-columns: 1fr;
            }
            
            .material-item {
                flex-direction: column;
                gap: 1rem;
            }
            
            .material-actions {
                width: 100%;
            }
            
            .action-btn {
                flex: 1;
                justify-content: center;
            }

            /* Mobile Leaderboard */
            .top-winners { flex-direction: column; gap: 1.5rem; }
            .winner-card { width: 100%; max-width: 280px; }
            .winner-card.rank-1-card { order: -1; transform: none; }
            .winner-card:hover { transform: translateY(-5px); }
            .winner-card.rank-1-card:hover { transform: translateY(-5px); }
            }
            
            .tabs {
                flex-direction: column;
            }
        }
        
        /* Mobile Menu Button (Hamburger) */
        .menu-btn {
            display: flex !important;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            padding: 0.6rem 1rem;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            width: 42px;
            height: 42px;
        }
        
        .menu-btn:hover {
            background: var(--primary);
            transform: translateY(-2px);
        }
        
        /* Star Rating Styles */
        .star-rating {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .star-rating .star {
            font-size: 2rem;
            cursor: pointer;
            color: #64748b;
            transition: all 0.2s ease;
        }
        
        .star-rating .star:hover,
        .star-rating .star.active {
            color: #fbbf24;
            transform: scale(1.1);
        }
        
        .star-rating .star:hover ~ .star {
            color: #64748b;
        }
        
        .star-rating .star.active ~ .star {
            color: #64748b;
        }
        
        .rating-text {
            color: var(--text-secondary);
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }
        
        .credit-reward-info {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.3);
            padding: 0.75rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            text-align: center;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }

        /* Static Chatbot Styles */
        .chatbot-static {
            display: flex;
            flex-direction: column;
            height: 80vh; /* Adjust height as needed */
            background: var(--dark-card);
            border-radius: 15px;
            overflow: hidden;
            position: relative;
            border: 1px solid var(--dark-input);
        }

        .chatbot-static header {
            padding: 16px 0;
            position: relative;
            text-align: center;
            color: var(--text-primary);
            background: var(--primary);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            flex-shrink: 0;
        }

        .chatbot-static header h2 {
            font-size: 1.2rem;
        }

        .chatbot-static .chatbox {
            overflow-y: auto;
            padding: 20px;
            flex-grow: 1;
        }

        .chatbox .chat {
            display: flex;
            list-style: none;
        }

        .chatbox .outgoing {
            margin: 20px 0;
            justify-content: flex-end;
        }

        .chatbox .incoming span {
            width: 32px;
            height: 32px;
            color: var(--text-primary);
            text-align: center;
            line-height: 32px;
            align-self: flex-end;
            background: var(--primary);
            border-radius: 4px;
            margin: 0 10px 7px 0;
            flex-shrink: 0;
        }

        .chatbox .chat p {
            white-space: pre-wrap;
            padding: 12px 16px;
            border-radius: 10px 10px 0 10px;
            max-width: 75%;
            color: var(--light);
            font-size: 0.95rem;
            background: var(--primary);
        }

        .chatbox .incoming p {
            border-radius: 10px 10px 10px 0;
            background: var(--dark-input);
            color: var(--text-primary);
        }

        .chatbot-static .chat-input {
            display: flex;
            gap: 5px;
            width: 100%;
            background: var(--dark-card);
            padding: 10px 20px;
            border-top: 1px solid var(--dark-input);
            flex-shrink: 0;
            flex-wrap: wrap; /* Allow buttons to wrap */
        }
        .chat-input textarea {
            height: 55px;
            width: 100%;
            border: none;
            outline: none;
            resize: none;
            max-height: 180px;
            padding: 15px;
            font-size: 0.95rem;
            background: var(--dark-input);
            color: var(--text-primary);
            border-radius: 8px;
        }
        .chat-input span {
            align-self: flex-end;
            color: var(--primary);
            cursor: pointer;
            height: 10px;
            display: flex;
            align-items: center;
            font-size: 1.35rem;
        }

        /* Chat Options Styles */
        .chat-options {
            padding: 10px 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            overflow-y: auto;
            max-height: 150px;
            flex-shrink: 0; /* Prevents shrinking */
            border-top: 1px solid var(--dark-input);
            background: rgba(0, 0, 0, 0.2);
        }

        .chat-option-btn {
            background: var(--dark-input);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            padding: 8px 16px;
            border-radius: 50px; /* Increased for a more "bubble" or "pill" shape */
            cursor: pointer;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            white-space: nowrap;
            flex-shrink: 0;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2); /* Add a subtle shadow for depth */
        }

        .chat-option-btn:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }

        .clear-chat-btn {
            position: absolute;
            right: 20px;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255, 255, 255, 0.2);
            padding: 5px 12px;
            border-radius: 12px;
            font-size: 0.8rem;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        .clear-chat-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="bg-animation"></div>

    <!-- Header -->
    <header>
        <div class="header-content">
            <div class="logo">
                <div class="logo-icon">📚</div>
                <h1>StudyShare</h1>
            </div>
            
            <div class="header-actions">
                
                <button class="header-btn theme-btn" onclick="toggleTheme()" title="Toggle Theme">
                    <i class="fas fa-sun"></i>
                </button>

                <div class="credit-display" onclick="openWallet()">
                    💳 <span id="creditCount"><?php echo htmlspecialchars($credits); ?></span> Credits
                </div>
                
                <div style="position: relative;">
                    <button class="header-btn notification-btn" onclick="toggleNotifications()">
                        🔔 <span class="notification-count" id="notificationCount">0</span>
                    </button>
                    <div class="notification-dropdown" id="notificationDropdown">
                        <div class="notification-list" id="notificationList">
                            <div class="notification-item" style="text-align: center; color: var(--text-secondary);">
                                No notifications yet ✨
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Profile Menu -->
                <div class="profile-menu">
                    <button class="profile-menu-btn" onclick="toggleProfileMenu()">
                        <div class="profile-menu-avatar" id="profileMenuAvatar">
                            <img id="profileMenuAvatarImg" src="" alt="" style="display: none;">
                            <span id="profileMenuAvatarFallback">👤</span>
                        </div>
                        <span class="profile-menu-name" id="profileMenuName"><?php echo htmlspecialchars($fullname); ?></span>
                        <span class="profile-menu-arrow">▼</span>
                    </button>
                    <div class="profile-dropdown" id="profileDropdown">
                        <div class="profile-dropdown-header">
                            <div class="profile-dropdown-avatar" id="profileDropdownAvatar">
                                <img id="profileDropdownAvatarImg" src="" alt="" style="display: none;">
                                <span id="profileDropdownAvatarFallback">👤</span>
                            </div>
                            <div class="profile-dropdown-info">
                                <h4 id="profileDropdownName"><?php echo htmlspecialchars($fullname); ?></h4>
                                <p>Student Account</p>
                            </div>
                        </div>
                        <div class="profile-dropdown-menu">
                            <div class="profile-dropdown-item" onclick="openProfileFromMenu()">
                                <i>👤</i>
                                <span>Edit Profile</span>
                            </div>
                           
                            <div class="profile-dropdown-divider"></div>
                            <div class="profile-dropdown-item logout" onclick="logoutFromMenu()">
                                <i>🚪</i>
                                <span>Logout</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container">
        <div class="dashboard">
            <!-- Left Side - Tab Navigation + Leaderboard at Bottom -->
            <div class="sidebar">
                <div class="tabs-container">
                    <button class="tab-btn active" onclick="switchTab('download')">
                        📥 Download Materials
                    </button>
                    <button class="tab-btn" onclick="switchTab('myDownloads')">
                        📂 My Downloads
                    </button>
                    <button class="tab-btn" onclick="switchTab('leaderboard')">
                        🏆 Leaderboard
                    </button>
                    <button class="tab-btn" onclick="switchTab('upload')">
                        📤 Upload Material
                    </button>
                    <button class="tab-btn" onclick="switchTab('status')">
                        📋 My Uploads
                    </button>
                    <button class="tab-btn" onclick="switchTab('feedback')">
                        💬 Feedback
                    </button>
                    <button class="tab-btn" onclick="switchTab('chatbot')">
                        🤖 Chat Assistant
                    </button>
                    <button class="tab-btn" onclick="switchTab('adminChat')">
                        💬 Chat with Admin
                    </button>
                </div>
                
                <!-- Leaderboard Card - Bottom Left -->
                <div class="leaderboard-card">
                    <div class="leaderboard-header">
                        🏆 Leaderboard
                    </div>
                    <ul class="leaderboard-list" id="leaderboardList"></ul>
                </div>
            </div>

            <!-- Right Side -->
            <div class="right-section">
                <!-- Tab Content Area -->
                <div class="main-content">
                    <!-- Download Materials Tab -->
                    <div id="downloadTab" class="tab-content active">
                        <div class="card">
                        <div class="card-header">
                            <h2 class="card-title">
                                <div class="card-icon">📥</div>
                                Download Materials
                            </h2>
                        </div>
                        
                        <div class="download-filters">
                            <div class="filter-group" style="grid-column: 1 / -1;">
                                <label>🔍 Search Materials</label>
                                <input type="text" id="downloadSearch" placeholder="Search by title or subject..." oninput="filterDownloadMaterials()" 
                                    style="width: 100%; background: var(--dark-input); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--text-primary); padding: 0.75rem 1rem; border-radius: 12px; font-size: 0.95rem; outline: none; transition: border-color 0.3s;" onfocus="this.style.borderColor='var(--primary)'" onblur="this.style.borderColor='rgba(255, 255, 255, 0.1)'">
                            </div>
                            
                            <div class="filter-group">
                                <label>📚 Select Semester</label>
                                <select id="downloadSemester" onchange="filterDownloadMaterials()">
                                    <option value="">All Semesters</option>
                                    <option value="1">Semester 1</option>
                                    <option value="2">Semester 2</option>
                                    <option value="3">Semester 3</option>
                                    <option value="4">Semester 4</option>
                                    <option value="5">Semester 5</option>
                                    <option value="6">Semester 6</option>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <label>📖 Select Subject</label>
                                <select id="downloadSubject" onchange="filterDownloadMaterials()">
                                    <option value="">All Subjects</option>
                                </select>
                            </div>
                            
                            <div class="filter-group">
                                <label>📋 Select Material Type</label>
                                <select id="downloadType" onchange="filterDownloadMaterials()">
                                    <option value="">All Types</option>
                                    <option value="PPT">PPT</option>
                                    <option value="Assignment">Assignment</option>
                                    <option value="Question Paper">Question Paper</option>
                                    <option value="Lab Report">Lab Report</option>
                                    <option value="Notes">Notes</option>
                                </select>
                            </div>
                        </div>
                        
                        <ul class="materials-list" id="downloadMaterialsList"></ul>
                    </div>
                </div>

                <!-- Upload Material Tab -->
                <div id="uploadTab" class="tab-content">
                    <div class="upload-card">
                        <div class="card-header">
                            <h2 class="card-title">
                                <div class="card-icon">📤</div>
                                Upload New Material
                            </h2>
                        </div>
                        <form class="upload-form" id="uploadForm">
                        <div class="form-group">
                                <label>📚 Course</label>
                                <select id="course" required onchange="updateUploadSemesters()">
                                    <option value="">Select Course</option>
                                    <option value="BCA">BCA</option>
                                    <option value="BBA">BBA</option>
                                    <option value="IMCA">IMCA</option>
                                </select>
                            </div>
                        
                        
                            <div class="form-group">
                                <label>📚 Semester</label>
                                <select id="semester" required onchange="updateUploadSubjects()">
                                    <option value="">Select Semester</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>📝 Title</label>
                                <input type="text" id="title" placeholder="Enter material title" required>
                            </div>
                            
                            <div class="form-group">
                                <label>📖 Subject Name</label>
                                <select id="subjectName" required>
                                    <option value="">Select Course & Semester First</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>📋 Material Type</label>
                                <select id="materialType" required>
                                    <option value="">Select Type</option>
                                    <option value="PPT">📊 PPT</option>
                                    <option value="Assignment">📝 Assignment</option>
                                    <option value="Question Paper">📄 Question Paper</option>
                                    <option value="Lab Report">🔬 Lab Report</option>
                                    <option value="Notes">📝 Notes</option>
                                </select>
                            </div>
                            
                            
                            
                            <div class="form-group">
                                <label>📎 File</label>
                                <div class="file-input-wrapper">
                                    <input type="file" id="file" accept=".pdf,.ppt,.pptx,.doc,.docx,.txt" required>
                                    <div class="file-input-display">
                                        <i>📁</i>
                                        <span id="fileName">Click to upload file</span>
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" class="upload-btn">
                                🚀 Upload Material
                            </button>
                        </form>
                    </div>
                </div>

                <!-- My Uploads Status Tab -->
                <div id="statusTab" class="tab-content">
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title">
                                <div class="card-icon">📋</div>
                                My Upload Status
                            </h2>
                            <span style="color: var(--text-secondary);" id="uploadStatusCount">0 uploads</span>
                        </div>
                        
                        <ul class="materials-list" id="uploadStatusList"></ul>
                        
                        <div id="noUploads" class="empty-state" style="display: none;">
                            <i>📭</i>
                            <p>You haven't uploaded any materials yet.</p>
                        </div>
                    </div>
                </div>

                <!-- My Downloads Tab -->
                <div id="myDownloadsTab" class="tab-content">
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title">
                                <div class="card-icon">📂</div>
                                My Downloaded Materials
                            </h2>
                            <span style="color: var(--text-secondary);" id="downloadCount">0 downloads</span>
                        </div>
                        
                        <ul class="materials-list" id="myDownloadsList"></ul>
                        
                        <div id="noDownloads" class="empty-state" style="display: none;">
                            <i>📥</i>
                            <p>You haven't downloaded any materials yet.</p>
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
                            <span style="color: var(--text-secondary);" id="totalLeaderboardUsers">Loading...</span>
                        </div>
                        
                        <!-- Top 3 Winners Display -->
                        <div class="top-winners" id="topWinners">
                            <!-- Injected by JS -->
                        </div>

                        <!-- Full Table -->
                        <div class="table-container">
                            <table class="leaderboard-table">
                                <thead>
                                    <tr>
                                        <th>Rank</th>
                                        <th>Student Name</th>
                                        <th>Enrollment</th>
                                        <th>Credits</th>
                                        <th>Approved Materials</th>
                                    </tr>
                                </thead>
                                <tbody id="fullLeaderboardList">
                                    <!-- Injected by JS -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Feedback Tab -->
                <div id="feedbackTab" class="tab-content">
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title">
                                <div class="card-icon">💬</div>
                                Send Feedback
                            </h2>
                        </div>
                        
                        <!-- Star Rating -->
                        <div class="form-group">
                            <label style="display: block; margin-bottom: 0.75rem; color: var(--text-secondary); font-size: 0.95rem; font-weight: 600;">⭐ Rate Your Experience</label>
                            <div class="star-rating" id="starRating">
                                <span class="star" data-rating="1" onclick="setRating(1)">☆</span>
                                <span class="star" data-rating="2" onclick="setRating(2)">☆</span>
                                <span class="star" data-rating="3" onclick="setRating(3)">☆</span>
                                <span class="star" data-rating="4" onclick="setRating(4)">☆</span>
                                <span class="star" data-rating="5" onclick="setRating(5)">☆</span>
                            </div>
                            <div class="rating-text" id="ratingText">Click to rate</div>
                        </div>
                        
                        <!-- Credit Reward Info -->
                        <div class="credit-reward-info" id="creditRewardInfo" style="display: none;">
                            <span style="color: #10b981; font-weight: 600;">💳 +<span id="potentialCredits">0</span> Credits Reward!</span>
                        </div>
                        
                        <div class="profile-form">
                            <label>Your Feedback</label>
                            <textarea id="feedbackTextTab" placeholder="Write your feedback here..." rows="5" style="width: 100%; background: var(--dark-input); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--text-primary); padding: 0.85rem 1rem; border-radius: 12px; font-size: 1rem; resize: vertical; font-family: 'Poppins', sans-serif;"></textarea>
                        </div>
                        
                        <button class="save-btn" onclick="submitFeedbackTab()" style="width: 100%;">📤 Submit Feedback</button>
                    </div>
                </div>

                <!-- Admin Chat Tab -->
                <div id="adminChatTab" class="tab-content">
                    <div class="card" style="height: 80vh; display: flex; flex-direction: column;">
                        <div class="card-header">
                            <h2 class="card-title">
                                <div class="card-icon">📞</div>
                                Chat with Admin
                            </h2>
                        </div>
                        
                        <div class="chat-container" style="flex: 1; display: flex; flex-direction: column; overflow: hidden; background: rgba(0,0,0,0.2); border-radius: 12px;">
                            <div id="msgList" style="flex: 1; overflow-y: auto; padding: 1rem; display: flex; flex-direction: column; gap: 0.5rem;">
                                <!-- Messages go here -->
                                <div style="text-align: center; color: var(--text-secondary); margin-top: 2rem;">
                                    <p>Start a conversation with the admin here.</p>
                                </div>
                            </div>
                            
                            <div style="padding: 1rem; background: var(--dark-card); border-top: 1px solid rgba(255,255,255,0.1); display: flex; gap: 0.5rem;">
                                <input type="text" id="msgInput" placeholder="Type a message..." 
                                    style="flex: 1; background: var(--dark-input); border: 1px solid rgba(255,255,255,0.1); color: white; padding: 0.8rem; border-radius: 20px; outline: none;">
                                <button onclick="sendAdminMessage()" 
                                    style="background: var(--gradient-primary); border: none; width: 45px; height: 45px; border-radius: 50%; color: white; cursor: pointer; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-paper-plane"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <style>
                        .msg-bubble {
                            max-width: 70%;
                            padding: 0.6rem 1rem;
                            border-radius: 12px;
                            font-size: 0.95rem;
                            line-height: 1.4;
                            position: relative;
                        }
                        .msg-student { align-self: flex-end; background: var(--gradient-primary); color: white; border-bottom-right-radius: 2px; }
                        .msg-admin { align-self: flex-start; background: var(--dark-input); color: var(--text-primary); border-bottom-left-radius: 2px; }
                    </style>
                </div>

                <!-- Chatbot Tab -->
                <div id="chatbotTab" class="tab-content">
                    <div class="card" style="padding: 0; overflow: hidden;">
                        <div class="chatbot-static">
                            <header>
                                <h2>🤖 INFOMATE</h2>
                                <span class="clear-chat-btn" onclick="clearChat()">Clear Chat</span>
                            </header>
                            <ul class="chatbox" id="chatbox">
                                <li class="chat incoming">
                                    <span><i class="fa-solid fa-robot"></i></span>
                                    <p>Hi <?php echo htmlspecialchars($fullname); ?> 👋<br>I'm INFOMATE, your virtual assistant! Click on a question below to get quick answers.</p>
                                </li>
                            </ul>
                            <div class="chat-options" id="chatOptions">
                                <!-- Options will be loaded dynamically -->
                            </div>
                            <div class="chat-input">
                                <button class="chat-option-btn" onclick="ask('How can I upload study material?')">Upload Material</button>
                                <button class="chat-option-btn" onclick="ask('How can I download study material?')">Download Material</button>
                                <button class="chat-option-btn" onclick="ask('How does the coin system work?')">Coin System</button>
                                <button class="chat-option-btn" onclick="ask('How do I check my upload status?')">Check Upload Status</button>
                                <button class="chat-option-btn" onclick="ask('How can I edit my profile?')">Edit Profile</button>
                                <button class="chat-option-btn" onclick="ask('What is the leaderboard?')">Leaderboard Info</button>
                                <button class="chat-option-btn" onclick="ask('What file types are allowed?')">Allowed File Types</button>
                                <button class="chat-option-btn" onclick="ask('Is re-downloading free?')">Free Re-download?</button>
                                <button class="chat-option-btn" onclick="ask('How do I give feedback?')">Give Feedback</button>
                                <button class="chat-option-btn" onclick="ask('How can I see my credit balance?')">Credit Balance</button>
                                <button class="chat-option-btn" onclick="ask('What is StudyShare?')">About StudyShare</button>
                                <!-- <textarea id="chatMessage" placeholder="Type your question here..." required></textarea> -->
                                <!-- <span id="sendChatBtn"><i class="fas fa-paper-plane"></i></span> -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script>

    function ask(question){
        let chat = document.getElementById("chatbox");
        
        // Create User Message (Outgoing)
        let userLi = document.createElement("li");
        userLi.className = "chat outgoing";
        userLi.innerHTML = `<p>${question}</p>`;
        chat.appendChild(userLi);

        let answer="";
        if(question=="How can I upload study material?"){
            answer="To upload study material go to the Upload section, select your file and click upload. After uploading you will receive 5 coins.";
        }

        else if(question=="How can I download study material?"){
            answer="Search the required study material and click the download button. 1 coin will be deducted from your account.";
        }

        else if(question=="How does the coin system work?"){
            answer="You earn 5 coins when uploading material and spend 1 coin when downloading material.";
        }
        else if(question=="How do I check my upload status?"){
            answer="You can check the status of your uploads (Pending, Approved, or Rejected) in the 'My Uploads' tab.";
        }
        else if(question=="How can I edit my profile?"){
            answer="Click your name in the top-right corner, select 'Edit Profile' from the dropdown menu, make your changes, and click 'Save'.";
        }
        else if(question=="What is the leaderboard?"){
            answer="The leaderboard shows the top students based on credits earned. Keep contributing to climb the ranks!";
        }
        else if(question=="What file types are allowed?"){
            answer="You can upload PDF, PPT, PPTX, DOC, DOCX, and TXT files. The maximum file size is 5MB.";
        }
        else if(question=="Is re-downloading free?"){
            answer="Yes! Downloading a file costs 1 credit the first time, but you can re-download it as many times as you want for free.";
        }
        else if(question=="How do I give feedback?"){
            answer="Go to the 'Feedback' tab. You can rate your experience and write a message to the admins. You can even earn credits for helpful feedback!";
        }
        else if(question=="How can I see my credit balance?"){
            answer="Your credit balance is always visible in the header at the top of the page, next to the credit card icon. Click it to see more details.";
        }
        else if(question=="What is StudyShare?"){
            answer="StudyShare is a collaborative platform for students to share and download study materials. Upload your notes to earn credits, and download materials from peers to excel in your studies.";
        }
        else{
        answer="More information will be available soon.";
        }
        setTimeout(()=>{

        // Create Bot Message (Incoming)
        let botLi = document.createElement("li");
        botLi.className = "chat incoming";
        botLi.innerHTML = `<span><i class="fa-solid fa-robot"></i></span><p>${answer}</p>`;
        chat.appendChild(botLi);

        chat.scrollTop = chat.scrollHeight;

        },500);

    }

    function clearChat(){
        let chat = document.getElementById("chatbox");
        chat.innerHTML = `
            <li class="chat incoming">
                <span><i class="fa-solid fa-robot"></i></span>
                <p>Hi <?php echo htmlspecialchars($fullname); ?> 👋<br>I'm INFOMATE, your virtual assistant! Click on a question below to get quick answers.</p>
            </li>
        `;
    }

    </script>

    <!-- Profile Modal -->
    <div id="profileModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>👤 Edit Profile</h3>
                <button class="close-btn" onclick="closeModal('profileModal')">✕</button>
            </div>
            
            <div class="profile-avatar" id="profileAvatarContainer" onclick="triggerProfilePicUpload()">
                <img id="profileAvatarImg" src="" alt="Profile" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover; display: none;">
                <span id="profileAvatarFallback">👤</span>
            </div>
            <input type="file" id="profilePicInput" accept="image/*" style="display: none;" onchange="handleProfilePicUpload(event)">
            
            <div class="profile-form">
                <label>Display Name</label>
                <input type="text" id="usernameInput" placeholder="Enter your name" value="<?php echo htmlspecialchars($fullname); ?>">
            </div>

            <div class="profile-form">
                <label>Enrollment Number</label>
                <input type="text" id="enrollmentInput" placeholder="Enter enrollment number" value="<?php echo htmlspecialchars($enrollment); ?>" readonly>

            </div>

            <div class="profile-form" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                <div>
                    <label>Course</label>
                    <select id="courseInput" disabled>
                        <option value="BCA" <?php echo ($course == 'BCA') ? 'selected' : ''; ?>>BCA</option>
                        <option value="IMCA" <?php echo ($course == 'IMCA') ? 'selected' : ''; ?>>IMCA</option>
                        <option value="BBA" <?php echo ($course == 'BBA') ? 'selected' : ''; ?>>BBA</option>
                    </select>
                </div>
                <div>
                    <label>Year</label>
                    <select id="yearInput">
                        <option value="FY" <?php echo ($year == 'FY') ? 'selected' : ''; ?>>FY</option>
                        <option value="SY" <?php echo ($year == 'SY') ? 'selected' : ''; ?>>SY</option>
                        <option value="TY" <?php echo ($year == 'TY') ? 'selected' : ''; ?>>TY</option>
                    </select>
                </div>
            </div>

            <div class="profile-form">
                <label>Semester</label>
                <select id="semesterInput">
                    <option value="1" <?php echo ($semester == '1') ? 'selected' : ''; ?>>Semester 1</option>
                    <option value="2" <?php echo ($semester == '2') ? 'selected' : ''; ?>>Semester 2</option>
                    <option value="3" <?php echo ($semester == '3') ? 'selected' : ''; ?>>Semester 3</option>
                    <option value="4" <?php echo ($semester == '4') ? 'selected' : ''; ?>>Semester 4</option>
                    <option value="5" <?php echo ($semester == '5') ? 'selected' : ''; ?>>Semester 5</option>
                    <option value="6" <?php echo ($semester == '6') ? 'selected' : ''; ?>>Semester 6</option>
                </select>
            </div>
            
            <div class="modal-actions">
                <button class="save-btn" onclick="saveProfile()">💾 Save Changes</button>
              
            </div>
        </div>
    </div>

    <!-- Wallet Modal -->
    <div id="walletModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>💳 My Credits</h3>
                <button class="close-btn" onclick="closeModal('walletModal')">✕</button>
            </div>
            
            <div class="wallet-balance">
                <div class="label">Credit Balance</div>
                <div class="amount" id="walletBalance"><?php echo htmlspecialchars($credits); ?></div>
                <div style="color: var(--text-secondary);">💳 Credits</div>
            </div>
            
            <div style="text-align: center; margin-top: 1.5rem; color: var(--text-secondary);">
                <p>📥 Download: -1 Credit</p>
                <p>✅ Approved Upload: +5 Credits</p>
            </div>
            
            <div class="modal-actions">
                <button class="cancel-btn-modal" onclick="closeModal('walletModal')">Close</button>
            </div>
        </div>
    </div>

    <!-- Feedback Modal -->
    <div id="feedbackModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>💬 Send Feedback</h3>
                <button class="close-btn" onclick="closeModal('feedbackModal')">✕</button>
            </div>
            
           
            
            <div class="profile-form">
                <label>Your Feedback</label>
                <textarea id="feedbackText" placeholder="Write your feedback here..." rows="5" style="width: 100%; background: var(--dark-input); border: 1px solid rgba(255, 255, 255, 0.1); color: var(--text-primary); padding: 0.85rem 1rem; border-radius: 12px; font-size: 1rem; resize: vertical; font-family: 'Poppins', sans-serif;"></textarea>
            </div>
            
            <div class="modal-actions">
                <button class="save-btn" onclick="submitFeedback()">📤 Submit Feedback</button>
                <button class="cancel-btn-modal" onclick="closeModal('feedbackModal')">Cancel</button>
            </div>
        </div>
    </div>

    <!-- Notification Sound -->
    <audio id="chatNotificationSound" src="assets/notification.mp3" preload="auto"></audio>

    <!-- Toast Container -->
    <div id="toastContainer" class="toast-container"></div>

    <script>
        // ========== DATA & STATE ==========
        // Initialize data from PHP
        let credits = <?php echo $credits; ?>;
        let username = "<?php echo htmlspecialchars($fullname); ?>";
        let currentUserEnrollment = "<?php echo htmlspecialchars($enrollment); ?>";
        const leaderboardData = <?php echo json_encode($leaderboard_data); ?>;

        // Materials data (fetched from server)
        let materials = [];
        
        // Credits system
        const UPLOAD_CREDIT_REWARD = 5; // Only on approval
        const DOWNLOAD_COST = 1;
        
        // Track user's uploads
        let downloadedFiles = JSON.parse(localStorage.getItem('dks_downloaded')) || [];
        let notifications = [];
        let chatPollInterval;
        let previousMessageCount = 0;
        
        // ========== INITIALIZATION ==========
        document.addEventListener('DOMContentLoaded', () => {
            // Load materials from database
            fetchApprovedMaterials();
            
            updateCreditDisplay();
            updateLeaderboard();
            fetchNotifications(); // Fetch real notifications
            initFileInput();
            displayUploadStatus();
            updateProfileMenuDisplay();
            initializeChatbot();

            // Initialize Theme
            const savedTheme = localStorage.getItem('dks_theme') || 'dark';
            document.documentElement.setAttribute('data-theme', savedTheme);
            updateThemeIcon(savedTheme);
        });

        async function fetchNotifications() {
            try {
                // We pass current user ID via GET parameter logic in notifications.php
                const response = await fetch(`get_notifications.php?user_id=<?php echo $id; ?>`);
                if (response.ok) {
                    notifications = await response.json();
                    updateNotificationCount();
                }
            } catch (error) {
                console.error("Error loading notifications", error);
            }
        }

        async function fetchApprovedMaterials() {
            try {
                const response = await fetch('get_approved_materials.php');
                if (response.ok) {
                    materials = await response.json();
                    populateSubjectDropdown();
                    filterDownloadMaterials();
                    displayMyDownloads();
                } else {
                    console.error('Failed to fetch materials');
                }
            } catch (error) {
                console.error('Error fetching materials:', error);
            }
        }

        async function loadAdminChat() {
            try {
                const response = await fetch('get_messages.php');
                if (!response.ok) return;
                const msgs = await response.json();

                // Check for new message from admin and play sound
                if (msgs.length > previousMessageCount && msgs[msgs.length - 1].sender === 'admin') {
                    const sound = document.getElementById('chatNotificationSound');
                    if (sound) {
                        sound.play().catch(e => console.log("Audio play failed: User interaction may be required."));
                    }
                }
                previousMessageCount = msgs.length; // Update the count for the next poll
                
                const list = document.getElementById('msgList');
                if (list) {
                    list.innerHTML = msgs.map(m => `
                        <div class="msg-bubble ${m.sender === 'student' ? 'msg-student' : 'msg-admin'}">
                            ${m.message}
                            <div style="font-size: 0.65rem; opacity: 0.7; text-align: right; margin-top: 2px; display: flex; align-items: center; justify-content: flex-end; gap: 4px;">
                                ${new Date(m.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}
                                ${m.sender === 'student' ? 
                                    (m.is_read == 1 
                                            ? '<i class="fas fa-check-double" style="color: #3b82f6;" title="Read"></i>' // Read (Blue)
                                            : '<i class="fas fa-check" style="color: rgba(255,255,255,0.6);" title="Sent"></i>' // Sent (Grey Single)
                                    ) : ''}
                            </div>
                        </div>
                    `).join('');
                    // Only scroll if we are not manually scrolling up to read history
                    if (list.scrollTop + list.clientHeight >= list.scrollHeight - 100) {
                        list.scrollTop = list.scrollHeight;
                    }
                }
            } catch (error) {
                console.error("Chat error:", error);
            }
        }

        async function sendAdminMessage() {
            const input = document.getElementById('msgInput');
            const text = input.value.trim();
            if(!text) return;
            
            const formData = new FormData();
            formData.append('message', text);
            
            try {
                const response = await fetch('send_message.php', { method: 'POST', body: formData });
                const data = await response.json();
                
                if(data.success) {
                    input.value = '';
                    loadAdminChat();
                }
            } catch (error) {
                console.error("Send error:", error);
            }
        }

        // ========== TAB SWITCHING ==========
        function switchTab(tabName) {
            // Update tab buttons
            if (tabName === 'adminChat') {
                // Reset count when tab is opened, so we don't get a sound for old messages
                fetch('get_messages.php').then(r => r.json()).then(msgs => {
                    previousMessageCount = msgs.length;
                });
                loadAdminChat();
                if (typeof chatPollInterval !== 'undefined' && chatPollInterval) clearInterval(chatPollInterval);
                chatPollInterval = setInterval(loadAdminChat, 3000);
            } else {
                if (typeof chatPollInterval !== 'undefined' && chatPollInterval) clearInterval(chatPollInterval);
            }
            
            const clickedBtn = event.currentTarget || event.target.closest('.tab-btn');
            
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            if (clickedBtn) clickedBtn.classList.add('active');
            
            // Update tab content
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            document.getElementById(tabName + 'Tab').classList.add('active');
        }

        // ========== CREDITS SYSTEM ==========
        function updateCreditDisplay() {
            document.getElementById('creditCount').textContent = credits;
            document.getElementById('walletBalance').textContent = credits;
            localStorage.setItem('dks_credits', credits);
            updateLeaderboard();
        }

        function addCredits(amount) {
            credits += amount;
            updateCreditDisplay();
        }

        function deductCredits(amount) {
            if (credits >= amount) {
                credits -= amount;
                updateCreditDisplay();
                return true;
            }
            return false;
        }

        // ========== DOWNLOAD MATERIALS ==========
        function populateSubjectDropdown() {
            const subjectSet = new Set();
            materials.forEach(m => {
                if (m.status === 'Approved' && m.subject) {
                    subjectSet.add(m.subject);
                }
            });
            
            const subjectSelect = document.getElementById('downloadSubject');
            subjectSelect.innerHTML = '<option value="">All Subjects</option>';
            subjectSet.forEach(subject => {
                subjectSelect.innerHTML += `<option value="${subject}">${subject}</option>`;
            });
        }

        function filterDownloadMaterials() {
            const searchText = document.getElementById('downloadSearch').value.toLowerCase();
            const semester = document.getElementById('downloadSemester').value;
            const subject = document.getElementById('downloadSubject').value;
            const type = document.getElementById('downloadType').value;
            
            // Filter only approved materials
            let filtered = materials.filter(m => m.status === 'Approved');
            
            if (searchText) {
                filtered = filtered.filter(m => 
                    m.title.toLowerCase().includes(searchText) || 
                    m.subject.toLowerCase().includes(searchText)
                );
            }
            
            if (semester) {
                filtered = filtered.filter(m => m.semester === semester);
            }
            if (subject) {
                filtered = filtered.filter(m => m.subject === subject);
            }
            if (type) {
                filtered = filtered.filter(m => m.materialType === type);
            }
            
            displayDownloadMaterials(filtered);
        }

        function displayDownloadMaterials(downloadMaterials) {
            const list = document.getElementById('downloadMaterialsList');
            list.innerHTML = '';
            
            if (downloadMaterials.length === 0) {
                list.innerHTML = `
                    <div class="empty-state">
                        <i>📭</i>
                        <p>No materials found. Try different filters.</p>
                    </div>
                `;
                return;
            }
            
            const typeIcons = {
                'PPT': '📊',
                'Assignment': '📝',
                'Question Paper': '📄',
                'Lab Report': '🔬',
                'Notes': '📝'
            };
            
            downloadMaterials.forEach((material, index) => {
                const li = document.createElement('li');
                li.className = 'material-item';
                li.style.animationDelay = `${index * 0.1}s`;
                
                const isDownloaded = downloadedFiles.includes(material.file);
                
                li.innerHTML = `
                    <div class="material-info">
                        <div class="material-icon">${typeIcons[material.materialType] || '📁'}</div>
                        <div class="material-details">
                            <h3>${material.title}</h3>
                            <div class="material-meta">
                                <span>📚 ${material.subject}</span>
                                <span>📅 Semester ${material.semester}</span>
                                <span>📋 ${material.materialType}</span>
                            </div>
                        </div>
                    </div>
                    <div class="material-actions">
                        <button class="action-btn view-btn" onclick="viewMaterial('${material.file}', '${material.title}', '${material.subject}', '${material.semester}', '${material.materialType}')" style="background: var(--gradient-primary);">
                            👁️ View
                        </button>
                        <button class="action-btn download-btn" onclick="downloadMaterial('${material.file}', '${material.title}', '${material.filePath}')">
                            ⬇️ Download
                        </button>
                    </div>
                `;
                list.appendChild(li);
            });
        }

        function downloadMaterial(fileName, title, filePath) {
            const isDownloaded = downloadedFiles.includes(fileName);
            
            if (!isDownloaded) {
                // First time download costs 1 credit
                if (!deductCredits(DOWNLOAD_COST)) {
                    showToast(`❌ Not enough credits! Need ${DOWNLOAD_COST} credit.`, 'error');
                    return;
                }
                
                downloadedFiles.push(fileName);
                localStorage.setItem('dks_downloaded', JSON.stringify(downloadedFiles));
                showToast(`⬇️ Downloading "${title}" (-${DOWNLOAD_COST} Credit)`, 'success');
            } else {
                // Re-download is free
                showToast(`⬇️ Downloading "${title}" (Free)`, 'success');
            }

            // Trigger actual download
            if (filePath) {
                const link = document.createElement('a');
                link.href = filePath;
                link.setAttribute('download', fileName);
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            }
            
            // Refresh the list
            setTimeout(filterDownloadMaterials, 100);
            
            // Update My Downloads display
            displayMyDownloads();
        }

        function displayMyDownloads() {
            const list = document.getElementById('myDownloadsList');
            const noDownloads = document.getElementById('noDownloads');
            const countLabel = document.getElementById('downloadCount');
            
            // Filter materials that are in the downloadedFiles array
            const myDownloads = materials.filter(m => downloadedFiles.includes(m.file));
            
            if (countLabel) countLabel.textContent = `${myDownloads.length} download${myDownloads.length !== 1 ? 's' : ''}`;
            
            if (myDownloads.length === 0) {
                if (list) list.innerHTML = '';
                if (noDownloads) noDownloads.style.display = 'block';
                return;
            }
            
            if (noDownloads) noDownloads.style.display = 'none';
            if (list) {
                list.innerHTML = '';
                
                const typeIcons = {
                    'PPT': '📊',
                    'Assignment': '📝',
                    'Question Paper': '📄',
                    'Lab Report': '🔬',
                    'Notes': '📝'
                };
                
                myDownloads.forEach((material, index) => {
                    const li = document.createElement('li');
                    li.className = 'material-item';
                    li.style.animationDelay = `${index * 0.1}s`;
                    
                    li.innerHTML = `
                        <div class="material-info">
                            <div class="material-icon">${typeIcons[material.materialType] || '📁'}</div>
                            <div class="material-details">
                                <h3>${material.title}</h3>
                                <div class="material-meta">
                                    <span>📚 ${material.subject}</span>
                                    <span>📅 Semester ${material.semester}</span>
                                    <span>📋 ${material.materialType}</span>
                                </div>
                            </div>
                        </div>
                        <div class="material-actions">
                            <button class="action-btn download-btn" onclick="downloadMaterial('${material.file}', '${material.title}', '${material.filePath}')">
                                ⬇️ Download Again
                            </button>
                        </div>
                    `;
                    list.appendChild(li);
                });
            }
        }

        // View Material Function
        function viewMaterial(fileName, title, subject, semester, materialType) {
            showToast(`👁️ Viewing "${title}"`, 'info');
            // Show material details in a modal or alert
            alert(`📄 Material Details\n\nTitle: ${title}\nSubject: ${subject}\nSemester: ${semester}\nType: ${materialType}\n\nThis is a preview of the material.`);
        }

        // ========== UPLOAD MATERIAL ==========
        function initFileInput() {
            const fileInput = document.getElementById('file');
            const fileNameDisplay = document.getElementById('fileName');
            
            if (fileInput && fileNameDisplay) {
                fileInput.addEventListener('change', function() {
                    if (this.files && this.files[0]) {
                        fileNameDisplay.textContent = `✅ ${this.files[0].name}`;
                    }
                });
            }
        }

        const uploadForm = document.getElementById('uploadForm'); if(uploadForm) uploadForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const form = e.target;
            const formData = new FormData();
            const submitButton = form.querySelector('.upload-btn');

            // Append file and other data to FormData
            formData.append('file', document.getElementById('file').files[0]);
            formData.append('semester', document.getElementById('semester').value);
            formData.append('course', document.getElementById('course').value);
            formData.append('title', document.getElementById('title').value);
            formData.append('subjectName', document.getElementById('subjectName').value);
            formData.append('materialType', document.getElementById('materialType').value);

            // Basic frontend validation
            if (!formData.get('file') || !formData.get('semester') || !formData.get('course') || !formData.get('title') || !formData.get('subjectName') || !formData.get('materialType')) {
                showToast('❌ Please fill all fields and select a file.', 'error');
                return;
            }

            submitButton.disabled = true;
            submitButton.innerHTML = '<span>Uploading...</span>';

            try {
                const response = await fetch('upload_material.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    showToast(`✅ ${result.message}`, 'success');
                    
                    // Update credits on the frontend
                    if (result.newCredits) {
                        credits = result.newCredits;
                        updateCreditDisplay();
                    }
                    
                    form.reset();
                    document.getElementById('fileName').textContent = 'Click to upload file';
                    
                    displayUploadStatus();
                    switchTab('status');

                } else {
                    showToast(`❌ ${result.message || 'An unknown error occurred.'}`, 'error');
                }

            } catch (error) {
                showToast('❌ Network error. Could not upload file.', 'error');
            } finally {
                submitButton.disabled = false;
                submitButton.innerHTML = '🚀 Upload Material';
            }
        });

        // ========== UPLOAD STATUS ==========
        async function displayUploadStatus() {
            const list = document.getElementById('uploadStatusList');
            const countEl = document.getElementById('uploadStatusCount');
            const noUploads = document.getElementById('noUploads');
            
            list.innerHTML = '<li>Loading...</li>';

            try {
                const response = await fetch('get_my_uploads.php');
                const myUploads = await response.json();

                // Save to localStorage so checkAndApplyCredits can use it
                localStorage.setItem('dks_my_uploads', JSON.stringify(myUploads));

                list.innerHTML = '';
                
                if (myUploads.length === 0) {
                    list.style.display = 'none';
                    noUploads.style.display = 'block';
                    countEl.textContent = '0 uploads';
                    return;
                }
                
                list.style.display = 'flex';
                noUploads.style.display = 'none';
                countEl.textContent = `${myUploads.length} upload${myUploads.length !== 1 ? 's' : ''}`;
                
                const typeIcons = {
                    'PPT': '📊',
                    'Assignment': '📝',
                    'Question Paper': '📄',
                    'Lab Report': '🔬',
                    'Notes': '📝'
                };
                
                myUploads.forEach((upload, index) => {
                    const li = document.createElement('li');
                    li.className = 'material-item';
                    li.style.animationDelay = `${index * 0.1}s`;
                    
                    const statusClass = upload.status === 'Approved' ? 'status-approved' : 
                                    upload.status === 'Rejected' ? 'status-rejected' : 'status-pending';
                    
                    const statusIcon = upload.status === 'Approved' ? '✅' : 
                                    upload.status === 'Rejected' ? '❌' : '⏳';
                    
                    li.innerHTML = `
                        <div class="material-info">
                            <div class="material-icon">${typeIcons[upload.material_type] || '📁'}</div>
                            <div class="material-details">
                                <h3>${upload.title}</h3>
                                <div class="material-meta">
                                    <span>📚 ${upload.subject}</span>
                                    <span>📅 Semester ${upload.semester}</span>
                                    <span>📋 ${upload.material_type}</span>
                                </div>
                                ${upload.rejection_message ? `<div class="rejection-message">📝 Rejection Reason: ${upload.rejection_message}</div>` : ''}
                            </div>
                        </div>
                        <div class="material-actions">
                            <span class="status-badge ${statusClass}">${statusIcon} ${upload.status}</span>
                        </div>
                    `;
                    list.appendChild(li);
                });
            } catch (error) {
                list.innerHTML = '<li>Error loading uploads.</li>';
                console.error('Error fetching uploads:', error);
            }
        }

        // ========== LEADERBOARD ==========
        function getBadge(credits) {
            if (credits >= 100) return '🥇 Gold';
            if (credits >= 50) return '🥈 Silver';
            if (credits >= 20) return '🥉 Bronze';
            return '';
        }
        
        async function updateLeaderboard() {
            const sidebarList = document.getElementById('leaderboardList');
            const fullList = document.getElementById('fullLeaderboardList');
            const topWinnersDiv = document.getElementById('topWinners');
            const countLabel = document.getElementById('totalLeaderboardUsers');
            
            let usersWithCredits = leaderboardData || [];

            // Safety check if data is not an array
            if (!Array.isArray(usersWithCredits)) {
                usersWithCredits = [];
            }

            usersWithCredits = usersWithCredits.map(u => {
                const enrollment = u.enrollment ? String(u.enrollment).toLowerCase() : '';
                const current = currentUserEnrollment ? String(currentUserEnrollment).toLowerCase() : '';
                return { ...u, isCurrentUser: (enrollment && current && enrollment === current) };
            });
            
            if (countLabel) countLabel.textContent = `${usersWithCredits.length} Users`;

            // 1. UPDATE SIDEBAR (Mini Leaderboard)
            if (sidebarList) {
                sidebarList.innerHTML = '';
                usersWithCredits.slice(0, 5).forEach((user, index) => {
                    const li = document.createElement('li');
                    li.className = 'leaderboard-item';
                    if (user.isCurrentUser) li.classList.add('current-user');
                    
                    const rankClass = index < 3 ? `rank-${index + 1}` : '';
                    const rankIcon = index === 0 ? '🥇' : index === 1 ? '🥈' : index === 2 ? '🥉' : `${index + 1}.`;
                    
                    const badge = getBadge(user.credits);
                    const badgeHtml = badge ? `<span class="badge-icon">${badge.split(' ')[0]}</span>` : '';
                    
                    li.innerHTML = `
                        <div class="user-info">
                            <div class="rank ${rankClass}" style="background: ${index === 0 ? 'var(--gradient-gold)' : index === 1 ? 'var(--gradient-silver)' : index === 2 ? 'var(--gradient-bronze)' : 'var(--dark-input)'}">${rankIcon}</div>
                            <div class="user-avatar">👤</div>
                            <span class="user-name">${user.fullname}</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <span class="user-credits">💳 ${user.credits}</span>
                            ${badgeHtml}
                        </div>
                    `;
                    sidebarList.appendChild(li);
                });

                if (usersWithCredits.length === 0) {
                    sidebarList.innerHTML = `<li class="empty-state" style="padding: 1rem;"><p>No users found.</p></li>`;
                }
            }

            // 2. UPDATE MAIN TAB (Top Winners & Full Table)
            if (fullList && topWinnersDiv) {
                // --- Render Top Winners (Rank 2, Rank 1, Rank 3) ---
                topWinnersDiv.innerHTML = '';
                const top3 = usersWithCredits.slice(0, 3);
                
                // Reorder for display: [Rank 2, Rank 1, Rank 3] to match CSS visual hierarchy
                let displayOrder = [];
                if (top3[1]) displayOrder.push({ ...top3[1], rank: 2 });
                if (top3[0]) displayOrder.push({ ...top3[0], rank: 1 });
                if (top3[2]) displayOrder.push({ ...top3[2], rank: 3 });

                displayOrder.forEach(user => {
                    const isRank1 = user.rank === 1;
                    const medal = user.rank === 1 ? '🥇' : user.rank === 2 ? '🥈' : '🥉';
                    const card = document.createElement('div');
                    card.className = `winner-card ${isRank1 ? 'rank-1-card' : ''}`;
                    card.innerHTML = `
                        <div class="winner-rank">${medal}</div>
                        <div class="winner-avatar">👤</div>
                        <div class="winner-name">${user.fullname}</div>
                        <div class="winner-enrollment" style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 1rem; letter-spacing: 0.5px;">${user.enrollment || '-'}</div>
                        <div class="winner-credits">${user.credits} Credits</div>
                    `;
                    topWinnersDiv.appendChild(card);
                });

                if (displayOrder.length === 0) {
                    topWinnersDiv.innerHTML = '<p style="color:var(--text-secondary)">No leaderboard data available.</p>';
                }

                // --- Render Full Table ---
                fullList.innerHTML = '';
                usersWithCredits.forEach((user, index) => {
                    const tr = document.createElement('tr');
                    // Highlight current user
                    if (user.isCurrentUser) {
                        tr.style.background = 'rgba(99, 102, 241, 0.15)';
                        tr.style.borderLeft = '3px solid var(--primary)';
                    }

                    let rankDisplay = index + 1;
                    if (index === 0) rankDisplay = '🥇';
                    else if (index === 1) rankDisplay = '🥈';
                    else if (index === 2) rankDisplay = '🥉';

                    tr.innerHTML = `
                        <td style="text-align:center; font-size: 1.1rem;">${rankDisplay}</td>
                        <td>
                            <strong>${user.fullname}</strong>
                            ${user.isCurrentUser ? '<span style="font-size:0.75rem; color:var(--primary); margin-left:5px;">(You)</span>' : ''}
                        </td>
                        <td style="text-align:center; color:var(--text-secondary);">${user.enrollment || '-'}</td>
                        <td style="text-align:right; color:#10b981; font-weight:700;">${user.credits} 💳</td>
                        <td style="text-align:center;">
                            <span class="status-badge status-approved">✅ ${user.approved_count || 0}</span>
                        </td>
                    `;
                    fullList.appendChild(tr);
                });
            }
        }

        // ========== NOTIFICATIONS ==========
        function updateNotificationCount() {
            const count = notifications.length;
            const badge = document.getElementById('notificationCount');
            badge.textContent = count;
            badge.classList.toggle('show', count > 0);
        }

        function toggleNotifications() {
            const dropdown = document.getElementById('notificationDropdown');
            dropdown.classList.toggle('show');
            
            if (dropdown.classList.contains('show')) {
                const list = document.getElementById('notificationList');
                if (notifications.length === 0) {
                    list.innerHTML = '<div class="notification-item" style="text-align: center; color: var(--text-secondary);">No notifications yet ✨</div>';
                } else {
                    list.innerHTML = `
                        <div class="notification-item" style="justify-content: space-between; display: flex; background: rgba(255,255,255,0.05);">
                            <span style="font-weight: 600;">Notifications (${notifications.length})</span>
                            <button class="notification-close-btn" onclick="clearAllNotifications(event)">🗑️ Clear All</button>
                        </div>
                    ` + notifications.map((n) => `
                        <div class="notification-item">
                            <div style="font-weight: 600; margin-bottom: 2px; color: ${n.type === 'success' ? 'var(--success)' : (n.type === 'error' ? 'var(--danger)' : 'var(--primary)')}">
                                ${n.type === 'success' ? '✅' : (n.type === 'error' ? '❌' : 'ℹ️')} ${n.title}
                            </div>
                            <div class="notification-message">${n.message}</div>
                            <div class="notification-date">${new Date(n.created_at).toLocaleString()}</div>
                        </div>
                    `).join('');
                }
            }
        }

        async function clearAllNotifications(event) {
            event.stopPropagation();
            notifications = [];
            localStorage.setItem('dks_notifications', JSON.stringify(notifications));
            updateNotificationCount();
            toggleNotifications();
            showToast('✅ All notifications cleared', 'success');
        }

        function removeNotification(index) {
            notifications.splice(index, 1);
            localStorage.setItem('dks_notifications', JSON.stringify(notifications));
            updateNotificationCount();
            toggleNotifications(); // Refresh the dropdown
            showToast('✅ Notification removed', 'success');
        }

        // Close notifications when clicking outside
        document.addEventListener('click', function(e) {
            const dropdown = document.getElementById('notificationDropdown');
            const btn = document.querySelector('.notification-btn');
            if (!dropdown.contains(e.target) && !btn.contains(e.target)) {
                dropdown.classList.remove('show');
            }
        });

        // ========== PROFILE MENU FUNCTIONS ==========
        function toggleProfileMenu() {
            const btn = document.querySelector('.profile-menu-btn');
            const dropdown = document.getElementById('profileDropdown');
            btn.classList.toggle('active');
            dropdown.classList.toggle('show');
            
            // Update profile info in dropdown
            updateProfileMenuDisplay();
        }
        
        function updateProfileMenuDisplay() {
            // Update menu name
            document.getElementById('profileMenuName').textContent = username;
            document.getElementById('profileDropdownName').textContent = username;
            
            // Update profile picture in menu
            const picData = localStorage.getItem('dks_profile_picture');
            if (picData) {
                // Menu button avatar
                const menuImg = document.getElementById('profileMenuAvatarImg');
                const menuFallback = document.getElementById('profileMenuAvatarFallback');
                menuImg.src = picData;
                menuImg.style.display = 'block';
                menuFallback.style.display = 'none';
                
                // Dropdown header avatar
                const dropdownImg = document.getElementById('profileDropdownAvatarImg');
                const dropdownFallback = document.getElementById('profileDropdownAvatarFallback');
                dropdownImg.src = picData;
                dropdownImg.style.display = 'block';
                dropdownFallback.style.display = 'none';
            }
        }
        
        function openProfileFromMenu() {
            toggleProfileMenu(); // Close dropdown
            openProfile();
        }
        
        function openFeedbackFromMenu() {
            toggleProfileMenu(); // Close dropdown
            openFeedback();
        }
        
        function logoutFromMenu() {
            toggleProfileMenu(); // Close dropdown
            logout();
        }
        
        // Close profile menu when clicking outside
        document.addEventListener('click', function(e) {
            const profileMenu = document.querySelector('.profile-menu');
            const profileDropdown = document.getElementById('profileDropdown');
            if (profileMenu && !profileMenu.contains(e.target)) {
                profileDropdown.classList.remove('show');
                document.querySelector('.profile-menu-btn').classList.remove('active');
            }
        });

        // ========== MODAL FUNCTIONS ==========
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function openWallet() {
            document.getElementById('walletModal').style.display = 'flex';
        }

        function openProfile() {
            // Values are pre-filled by PHP now
            document.getElementById('profileModal').style.display = 'flex';
            loadProfilePicture();
        }

        function openFeedback() {
            document.getElementById('feedbackModal').style.display = 'flex';
        }
        
        function submitFeedback() {
            const feedbackType = document.getElementById('feedbackType') ? document.getElementById('feedbackType').value : 'General';
            const feedbackText = document.getElementById('feedbackText').value.trim();
            
            if (feedbackText) {
                // Store feedback in localStorage (for demo purposes)
                const feedback = {
                    type: feedbackType,
                    text: feedbackText,
                    date: new Date().toLocaleDateString(),
                    username: username
                };
                
                let allFeedback = JSON.parse(localStorage.getItem('dks_feedback')) || [];
                allFeedback.push(feedback);
                localStorage.setItem('dks_feedback', JSON.stringify(allFeedback));
                
                showToast('✅ Feedback submitted successfully!', 'success');
                document.getElementById('feedbackText').value = '';
                closeModal('feedbackModal');
            } else {
                showToast('❌ Please enter your feedback', 'error');
            }
        }

        // Profile Picture Functions
        function triggerProfilePicUpload() {
            document.getElementById('profilePicInput').click();
        }

        function handleProfilePicUpload(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const profilePicData = e.target.result;
                    localStorage.setItem('dks_profile_picture', profilePicData);
                    displayProfilePicture(profilePicData);
                    showToast('✅ Profile picture updated!', 'success');
                };
                reader.readAsDataURL(file);
            }
        }

        function displayProfilePicture(picData) {
            const img = document.getElementById('profileAvatarImg');
            const fallback = document.getElementById('profileAvatarFallback');
            if (picData) {
                img.src = picData;
                img.style.display = 'block';
                fallback.style.display = 'none';
            }
        }

        function loadProfilePicture() {
            const picData = localStorage.getItem('dks_profile_picture');
            if (picData) {
                displayProfilePicture(picData);
            } else {
                document.getElementById('profileAvatarImg').style.display = 'none';
                document.getElementById('profileAvatarFallback').style.display = 'block';
            }
        }

        function autoFillProfileDetails() {
            const enrollment = document.getElementById('enrollmentInput').value.toUpperCase();
            const courseSelect = document.getElementById('courseInput');
            const yearSelect = document.getElementById('yearInput');

            // Course Logic
            if (enrollment.includes('CI20')) courseSelect.value = 'IMCA';
            else if (enrollment.includes('CI10')) courseSelect.value = 'BCA';
            else if (enrollment.includes('MG20')) courseSelect.value = 'BBA';

            // Year Logic
            if (enrollment.startsWith('23')) yearSelect.value = 'TY';
            else if (enrollment.startsWith('24')) yearSelect.value = 'SY';
            else if (enrollment.startsWith('25')) yearSelect.value = 'FY';
        }

        async function saveProfile() {
            const newName = document.getElementById('usernameInput').value.trim();
            const newEnrollment = document.getElementById('enrollmentInput').value.trim();

            const newCourse = document.getElementById('courseInput').value;
            const newYear = document.getElementById('yearInput').value;
            const newSemester = document.getElementById('semesterInput').value;

            // Validation for Enrollment Number (Format: 23CI201)
            const enrollmentRegex = /^\d{2}[A-Z]{2}\d{3}$/;
            if (newEnrollment && !enrollmentRegex.test(newEnrollment)) {
                showToast('❌ Invalid Enrollment Number! Format: YYCCXXX (e.g. 23CI201)', 'error');
                return;
            }

            if (newName) {
                const formData = new FormData();
                formData.append('fullname', newName);
                formData.append('course', newCourse);
                formData.append('year', newYear);
                formData.append('semester', newSemester);

                try {
                    const response = await fetch('update_profile.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    if (result.success) {
                        username = newName;
                        document.getElementById('profileMenuName').textContent = username;
                        document.getElementById('profileDropdownName').textContent = username;
                        
                        updateProfileMenuDisplay();
                        updateLeaderboard(); // Refresh leaderboard to show new name
                        showToast('✅ ' + result.message, 'success');
                        closeModal('profileModal');
                    } else {
                        showToast('❌ ' + result.message, 'error');
                    }
                } catch (e) {
                    showToast('❌ Error updating profile', 'error');
                }
            }
        }

        // ========== TOAST NOTIFICATIONS ==========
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

        // Close modal on outside click
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }

        // ========== CHECK FOR APPROVED UPLOADS (Called by Admin) ==========
        function checkAndApplyCredits() {
            const storedUploads = localStorage.getItem('dks_my_uploads');
            if (!storedUploads) return;
            
            let myUploads = JSON.parse(storedUploads);
            let hasNewApproval = false;
            
            myUploads.forEach(upload => {
                if (upload.status === 'Approved' && !upload.creditsAwarded) {
                    addCredits(UPLOAD_CREDIT_REWARD);
                    upload.creditsAwarded = true;
                    hasNewApproval = true;
                }
            });
            
            if (hasNewApproval) {
                localStorage.setItem('dks_my_uploads', JSON.stringify(myUploads));
                updateCreditDisplay();
                displayUploadStatus();
            }
        }
        
        // Check for approvals on load
        checkAndApplyCredits();

        // ========== LOGOUT ==========
        function logout() {
            // Redirect to logout.php (or login for now since logout.php isn't defined in context)
            window.location.href = 'login.php';
        }
        
        // ========== MOBILE MENU ==========
        function toggleMobileMenu() {
            const sidebar = document.querySelector('.sidebar');
            sidebar.classList.toggle('mobile-open');
        }

        // ========== FEEDBACK TAB ==========
        // Star Rating System
        let currentRating = 0;
        
        // Credit rewards based on rating
        const RATING_CREDITS = {
            1: 1,   // 1 star = 1 credit
            2: 2,   // 2 stars = 2 credits
            3: 5,   // 3 stars = 5 credits
            4: 10,  // 4 stars = 10 credits
            5: 20   // 5 stars = 20 credits
        };
        
        function setRating(rating) {
            currentRating = rating;
            const stars = document.querySelectorAll('#starRating .star');
            const ratingText = document.getElementById('ratingText');
            const creditRewardInfo = document.getElementById('creditRewardInfo');
            const potentialCredits = document.getElementById('potentialCredits');
            
            // Update star display
            stars.forEach((star, index) => {
                if (index < rating) {
                    star.textContent = '★';
                    star.classList.add('active');
                } else {
                    star.textContent = '☆';
                    star.classList.remove('active');
                }
            });
            
            // Update rating text
            const ratingLabels = ['', 'Poor', 'Fair', 'Good', 'Very Good', 'Excellent!'];
            ratingText.textContent = ratingLabels[rating];
            
            // Show credit reward info
            const credits = RATING_CREDITS[rating] || 0;
            potentialCredits.textContent = credits;
            if (rating > 0) {
                creditRewardInfo.style.display = 'block';
            } else {
                creditRewardInfo.style.display = 'none';
            }
        }
        
        async function submitFeedbackTab() {
            const feedbackText = document.getElementById('feedbackTextTab').value.trim();
            
            if (!feedbackText) {
                showToast('❌ Please enter your feedback', 'error');
                return;
            }

            if (currentRating === 0) {
                showToast('❌ Please select a star rating', 'error');
                return;
            }

            const formData = new FormData();
            formData.append('rating', currentRating);
            formData.append('message', feedbackText);

            try {
                const response = await fetch('submit_feedback.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (result.success) {
                    // Update local credits with the official total from server
                    credits = result.newTotal;
                    updateCreditDisplay();
                    
                    showToast(`✅ Feedback submitted! +${result.creditsEarned} Credits earned!`, 'success');
                    
                    // Reset form
                    document.getElementById('feedbackTextTab').value = '';
                    currentRating = 0;
                    setRating(0);
                } else {
                    showToast('❌ ' + result.message, 'error');
                }
            } catch (error) {
                console.error(error);
                showToast('❌ Error submitting feedback', 'error');
            }
        }

        // ========== CHATBOT ==========
        function initializeChatbot() {
            const chatbox = document.getElementById('chatbox');
            const chatMessage = document.getElementById('chatMessage');
            const sendChatBtn = document.getElementById('sendChatBtn');
            const chatOptions = document.getElementById('chatOptions');

            if (!chatbox || !chatMessage || !sendChatBtn || !chatOptions) {
                console.error("Chatbot elements not found!");
                return;
            }

            // Load chatbot options from backend
            async function loadChatbotOptions() {
                chatOptions.innerHTML = `<div class="chat-loading" style="padding: 10px; text-align: center; color: var(--text-secondary);"><i class="fas fa-spinner fa-spin"></i> Loading options...</div>`;
                try {
                    const response = await fetch('chatbot.php?action=getOptions');
                    const result = await response.json();
                    
                    if (result.success && result.data && result.data.length > 0) {
                        let optionsHTML = '';
                        result.data.forEach(qa => {
                            let label = qa.question.replace(/\?/g, '');
                            if (label.length > 25) label = label.substring(0, 22) + '...';
                            optionsHTML += `<button class="chat-option-btn" data-question="${qa.question}">${label}</button>`;
                        });
                        chatOptions.innerHTML = optionsHTML;
                    } else {
                        chatOptions.innerHTML = `<p style="color: var(--text-secondary); font-size: 0.8rem; text-align: center;">Could not load options.</p>`;
                    }
                } catch (error) {
                    console.error('Error loading chatbot options:', error);
                    chatOptions.innerHTML = `<p style="color: var(--danger); font-size: 0.8rem; text-align: center;">Error loading options.</p>`;
                }
            }

            // Handle chat submission
            async function handleChatSubmit() {
                const userMessage = chatMessage.value.trim();
                if (!userMessage) return;

                addMessageToChat(userMessage, 'outgoing');
                chatMessage.value = '';
                
                const typingIndicator = addTypingIndicator();

                try {
                    const response = await fetch(`chatbot.php?action=search&q=${encodeURIComponent(userMessage)}`);
                    const result = await response.json();
                    
                    if (typingIndicator) typingIndicator.remove();
                    
                    if (result.success && result.data && result.data.answer) {
                        addMessageToChat(result.data.answer, 'incoming');
                    } else {
                        addMessageToChat("I'm sorry, I couldn't find an answer. Please try rephrasing or use the Feedback tab.", 'incoming');
                    }
                } catch (error) {
                    console.error('Chatbot error:', error);
                    if (typingIndicator) typingIndicator.remove();
                    addMessageToChat("Sorry, I'm having trouble connecting. Please try again later.", 'incoming');
                }
            }

            // Add message to chat UI
            function addMessageToChat(message, type) {
                const li = document.createElement('li');
                li.className = `chat ${type}`;
                li.innerHTML = (type === 'incoming') 
                    ? `<span><i class="fa-solid fa-robot"></i></span><p>${message.replace(/\n/g, '<br>')}</p>`
                    : `<p>${message}</p>`;
                chatbox.appendChild(li);
                chatbox.scrollTo({ top: chatbox.scrollHeight, behavior: 'smooth' });
            }

            // Show typing indicator
            function addTypingIndicator() {
                const li = document.createElement('li');
                li.className = 'chat incoming';
                li.id = 'typing-indicator';
                li.innerHTML = `<span><i class="fa-solid fa-robot"></i></span><p><i class="fas fa-ellipsis-h"></i></p>`;
                chatbox.appendChild(li);
                chatbox.scrollTo({ top: chatbox.scrollHeight, behavior: 'smooth' });
                return li;
            }

            // Event Listeners
            sendChatBtn.addEventListener('click', handleChatSubmit);
            chatMessage.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    handleChatSubmit();
                }
            });

            // Event delegation for option buttons
            chatOptions.addEventListener('click', (e) => {
                if (e.target && e.target.classList.contains('chat-option-btn')) {
                    const question = e.target.getAttribute('data-question');
                    chatMessage.value = question;
                    handleChatSubmit();
                }
            });

            // Initial load
            loadChatbotOptions();
        }

        // ========== DYNAMIC DROPDOWN LOGIC ==========
        const courseData = {
            "BCA": {
                semesters: 6,
                subjects: {
                    "1": ["C Programming", "Web Technologies", "Mathematics-I", "Communication Skills"],
                    "2": ["Advanced C", "Data Structures", "Mathematics-II", "Environmental Science"],
                    "3": ["Database Management Systems", "Operating Systems", "C++ Programming", "Statistics"],
                    "4": ["Java Programming", "Computer Networks", "Software Engineering", "E-Commerce"],
                    "5": ["Python Programming", "Android Development", "Web Services", "Project-I"],
                    "6": ["Cloud Computing", "IoT", "Information Security", "Project-II"]
                }
            },
            "BBA": {
                semesters: 6,
                subjects: {
                    "1": ["Principles of Management", "Business Economics", "Financial Accounting", "Business Communication"],
                    "2": ["Organizational Behavior", "Business Mathematics", "Marketing Management", "Macro Economics"],
                    "3": ["Human Resource Management", "Business Law", "Cost Accounting", "Production Management"],
                    "4": ["Financial Management", "Research Methodology", "Business Ethics", "MIS"],
                    "5": ["Entrepreneurship Development", "International Business", "Taxation Laws", "Summer Project"],
                    "6": ["Strategic Management", "Operations Research", "Project Work", "Viva Voce"]
                }
            },
            "IMCA": {
                semesters: 10,
                subjects: {
                    "1": ["IT Fundamentals", "C Programming", "Mathematics-I", "English"],
                    "2": ["Digital Electronics", "Web Designing", "Mathematics-II", "Environmental Studies"],
                    "3": ["Data Structures", "DBMS", "Discrete Mathematics", "Accounting"],
                    "4": ["Core Java", "Operating Systems", "Computer Networks", "Organizational Behavior"],
                    "5": ["Python", "Software Engineering", "Computer Graphics", "Multimedia"],
                    "6": ["Android", "Linux Shell Programming", "PHP", "Project-I"],
                    "7": ["Advanced Java", "Machine Learning", "Compiler Design", "Cyber Security"],
                    "8": ["Full Stack Development", "Artificial Intelligence", "Cloud Computing", "Data Science"],
                    "9": ["Major Project Phase-I", "Research Paper", "Industrial Training"],
                    "10": ["Major Project Phase-II", "Final Viva", "Dissertation"]
                }
            }
        };

        function updateUploadSemesters() {
            const course = document.getElementById('course').value;
            const semesterSelect = document.getElementById('semester');
            const subjectSelect = document.getElementById('subjectName');

            semesterSelect.innerHTML = '<option value="">Select Semester</option>';
            subjectSelect.innerHTML = '<option value="">Select Semester First</option>';

            if (course && courseData[course]) {
                for (let i = 1; i <= courseData[course].semesters; i++) {
                    const option = document.createElement("option");
                    option.value = i;
                    option.textContent = `Semester ${i}`;
                    semesterSelect.appendChild(option);
                }
            }
        }

        function updateUploadSubjects() {
            const course = document.getElementById('course').value;
            const semester = document.getElementById('semester').value;
            const subjectSelect = document.getElementById('subjectName');

            subjectSelect.innerHTML = '<option value="">Select Subject</option>';

            if (course && semester && courseData[course] && courseData[course].subjects[semester]) {
                courseData[course].subjects[semester].forEach(subject => {
                    const option = document.createElement("option");
                    option.value = subject;
                    option.textContent = subject;
                    subjectSelect.appendChild(option);
                });
            }
        }
        
        // ========== THEME TOGGLE ==========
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

        // Initialize Chat Input Listener
        document.addEventListener('DOMContentLoaded', () => {
            const msgInput = document.getElementById('msgInput');
            if (msgInput) {
                msgInput.addEventListener('keypress', function (e) {
                    if (e.key === 'Enter') sendAdminMessage();
                });
            }
        });
    </script>
</body>
</html>