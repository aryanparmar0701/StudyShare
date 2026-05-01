<?php
// Initialize the session
session_start();

// Check if the user is logged in, if not then return an error
if (!isset($_SESSION["logged_in"]) || $_SESSION["logged_in"] !== true || $_SESSION["role"] !== 'student') {
    http_response_code(403); // Forbidden
    echo json_encode(['success' => false, 'message' => 'You must be logged in to upload materials.']);
    exit;
}

// Include config file
require_once "config.php";

// Enable strict error reporting for mysqli to catch database errors as exceptions
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Response array
$response = [
    'success' => false,
    'message' => ''
];

// Define constants for upload
define('UPLOAD_DIR', 'uploads/');
define('MAX_FILE_SIZE', 50 * 1024 * 1024); // 5 MB
define('ALLOWED_TYPES', ['pdf', 'ppt', 'pptx', 'doc', 'docx', 'txt']);
const UPLOAD_CREDIT_REWARD = 5;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Check if file was uploaded without errors
    if (isset($_FILES['file']) && $_FILES['file']['error'] == 0) {
        $semester = trim($_POST['semester'] ?? '');
        $course = trim($_POST['course'] ?? '');
        $title = trim($_POST['title'] ?? '');
        $subject = trim($_POST['subjectName'] ?? '');
        $materialType = trim($_POST['materialType'] ?? '');
        $userId = $_SESSION['id'];

        // --- Validation ---
        if (empty($semester) || empty($course) || empty($title) || empty($subject) || empty($materialType)) {
            $response['message'] = 'Please fill all the required fields.';
            echo json_encode($response);
            exit;
        }

        $file_name = $_FILES['file']['name'];
        $file_size = $_FILES['file']['size'];
        $file_tmp = $_FILES['file']['tmp_name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        // Check file size
        if ($file_size > MAX_FILE_SIZE) {
            $response['message'] = 'File size exceeds the 50MB limit.';
            echo json_encode($response);
            exit;
        }

        // Check file type
        if (!in_array($file_ext, ALLOWED_TYPES)) {
            $response['message'] = 'Invalid file type. Allowed types: ' . implode(', ', ALLOWED_TYPES);
            echo json_encode($response);
            exit;
        }

        // --- File Handling ---
        // Create a unique filename to prevent overwriting
        $new_file_name = uniqid('', true) . '.' . $file_ext;
        $upload_path = UPLOAD_DIR . $new_file_name;

        // Create uploads directory if it doesn't exist
        if (!is_dir(UPLOAD_DIR)) {
            mkdir(UPLOAD_DIR, 0777, true);
        }

        // Move the file to the uploads directory
        if (move_uploaded_file($file_tmp, $upload_path)) {
            
            // --- Database Interaction ---
            $conn->begin_transaction();

            try {
                // 1. Insert material metadata
                $sql_material = "INSERT INTO materials (user_id, title, subject, course, semester, material_type, file_name, file_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt_material = $conn->prepare($sql_material);
                $stmt_material->bind_param("isssisss", $userId, $title, $subject, $course, $semester, $materialType, $file_name, $upload_path);
                $stmt_material->execute();
                $stmt_material->close();
                
                // --- Notify Admin ---
                // Fetch the first admin to receive the notification
                $sql_admin = "SELECT id FROM admin LIMIT 1";
                $res_admin = $conn->query($sql_admin);
                if ($res_admin && $row_admin = $res_admin->fetch_assoc()) {
                    $admin_id = $row_admin['id'];
                    $notif_msg = "Student (ID: $userId) uploaded: $title";
                    $sql_notif = "INSERT INTO notifications (user_id, title, message, type) VALUES (?, 'New Upload Pending', ?, 'info')";
                    $stmt_notif = $conn->prepare($sql_notif);
                    $stmt_notif->bind_param("is", $admin_id, $notif_msg);
                    $stmt_notif->execute();
                    $stmt_notif->close();
                }

                $conn->commit();

                $response['success'] = true;
                $response['message'] = 'Material uploaded successfully! It is now pending review by an admin.';

            } catch (Throwable $e) {
                $conn->rollback();
                if (file_exists($upload_path)) unlink($upload_path);
                // Show specific error message for debugging
                $response['message'] = 'Database error: ' . $e->getMessage();
            }
        } else {
            $response['message'] = 'Failed to move uploaded file.';
        }
    } else {
        $response['message'] = 'No file uploaded or an error occurred during upload.';
    }
}

header('Content-Type: application/json');
echo json_encode($response);
?>