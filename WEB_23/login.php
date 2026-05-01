<?php
// Security: Set session cookie parameters to prevent XSS and CSRF
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => isset($_SERVER['HTTPS']),
    'httponly' => true,
    'samesite' => 'Strict'
]);
session_start();
require_once 'config.php';

// Check if user is already logged in
// if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
//     if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
//         header("location: Admin_Dashboard.php");
//     } else {
//         header("location: Student_Dashboard.php");
//     }
//     exit;
// }

// Security: Prevent Clickjacking attacks
header("X-Frame-Options: DENY");

$username = $password = $role = "";
$login_err = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Get selected role
    $role = isset($_POST['role']) ? trim($_POST['role']) : 'student';
    
    // Check if username is empty
    if (empty(trim($_POST["username"]))) {
        $login_err = "Please enter username.";
    } else {
        $username = trim($_POST["username"]);
    }
    
    // Check if password is empty
    if (empty(trim($_POST["password"]))) {
        $login_err = "Please enter your password.";
    } else {
        $password = trim($_POST["password"]);
    }
    
    // Validate credentials based on selected role
    if (empty($login_err)) {
        
        if ($role === 'admin') {
            // Admin login - check admin table (allow login by admin_id or username)
            $admin_sql = "SELECT id, admin_id, username, password FROM admin WHERE admin_id = ? OR username = ?";

            $param_username = $username;
            $param_username2 = $username;

            if ($stmt = mysqli_prepare($conn, $admin_sql)) {
                mysqli_stmt_bind_param($stmt, "ss", $param_username, $param_username2);

                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_store_result($stmt);

                    if (mysqli_stmt_num_rows($stmt) == 1) {
                        mysqli_stmt_bind_result($stmt, $id, $admin_id, $admin_username, $hashed_password);
                        if (mysqli_stmt_fetch($stmt)) {
                            if (password_verify($password, $hashed_password)) {
                                session_regenerate_id(true);
                                $_SESSION["logged_in"] = true;
                                $_SESSION["id"] = $id;
                                $_SESSION["admin_id"] = $admin_id;
                                $_SESSION["fullname"] = $admin_username;
                                $_SESSION["role"] = 'admin';
                                header("location: Admin_Dashboard.php");
                                exit;
                            } else {
                                $login_err = "Invalid admin credentials.";
                            }
                        }
                    } else {
                        $login_err = "Invalid admin credentials.";
                    }
                } else {
                    $login_err = "Oops! Something went wrong. Please try again later.";
                }
                mysqli_stmt_close($stmt);
            } else {
                $login_err = "Database error. Please check the server configuration.";
            }
        } else {
            // Student login - check users table
            $sql = "SELECT id, enrollment, fullname, email, password FROM users WHERE email = ? OR enrollment = ?";
            
            if ($stmt = mysqli_prepare($conn, $sql)) {
                $param_username = $username;
                mysqli_stmt_bind_param($stmt, "ss", $param_username, $param_username);

                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_store_result($stmt);

                    if (mysqli_stmt_num_rows($stmt) == 1) {
                        mysqli_stmt_bind_result($stmt, $id, $enrollment, $fullname, $email, $hashed_password);
                        if (mysqli_stmt_fetch($stmt)) {
                            if (password_verify($password, $hashed_password)) {
                                session_regenerate_id(true);
                                $_SESSION["logged_in"] = true;
                                $_SESSION["id"] = $id;
                                $_SESSION["enrollment"] = $enrollment;
                                $_SESSION["fullname"] = $fullname;
                                $_SESSION["email"] = $email;
                                $_SESSION["role"] = 'student';
                                header("location: Student_Dashboard.php");
                                exit;
                            } else {
                                $login_err = "Invalid enrollment number or password.";
                            }
                        }
                    } else {
                        $login_err = "Invalid enrollment number or password.";
                    }
                } else {
                    $login_err = "Oops! Something went wrong. Please try again later.";
                }
                mysqli_stmt_close($stmt);
            } else {
                $login_err = "Database error. Please check the server configuration.";
            }
        }
    }
    
    // Close connection
    mysqli_close($conn);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Page</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap');

        /* Basic Reset */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Poppins', sans-serif;
        }

        /* Center the login form on the page */
        body {
            background-image: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url("Book.jpeg");
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            display: flex;
            justify-content: flex-start;
            align-items: center;
            height: 100vh;
            overflow: hidden;
            padding-left: 8%;
            position: relative;
        }

        /* Container styling */
        .login-container {
            position: relative;
            background: rgba(15, 23, 42, 0.6);
            padding: 3rem;
            border-radius: 24px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3);
            width: 100%;
            max-width: 430px;
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            animation: fadeIn 0.8s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .login-header {
            text-align: center;
            margin-bottom: 2rem;
            color: #f8fafc;
            font-weight: 700;
            font-size: 1.8rem;
        }

        /* Form Group styling */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #94a3b8;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 1rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: rgba(15, 23, 42, 0.6);
            color: #f8fafc;
        }

        .form-group input:focus, .form-group select:focus {
            border-color: #6366f1;
            background: rgba(15, 23, 42, 0.8);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15);
            outline: none;
        }

        /* Button styling */
        .login-btn {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            margin-top: 1rem;
        }

        .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(99, 102, 241, 0.4);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        /* Footer links */
        .form-footer {
            margin-top: 1.5rem;
            text-align: center;
            font-size: 0.9rem;
            color: #94a3b8;
        }

        .form-footer a {
            color: #818cf8;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }

        .form-footer a:hover {
            color: #f8fafc;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h2 class="login-header">Welcome Back</h2>
        
        <?php 
        if(!empty($login_err)){
            echo '<div style="color: #ff4d4d; background: rgba(255, 77, 77, 0.1); padding: 10px; border-radius: 8px; margin-bottom: 1.5rem; text-align: center; border: 1px solid rgba(255, 77, 77, 0.2); font-size: 0.9rem;">' . $login_err . '</div>';
        }        
        ?>
        
        <form action="login.php" method="POST">
            <div class="form-group">
                <label for="role">Select Role</label>
                <select id="role" name="role">
                    <option value="student">Student</option>
                    <option value="admin">Admin</option>
                </select>
            </div>

            <div class="form-group">
                <label for="username" id="usernameLabel">Enrollment Number</label>
                <input type="text" id="username" name="username" placeholder="Enter your enrollment number" value="<?php echo htmlspecialchars($username); ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
            </div>

            <button type="submit" class="login-btn">Sign In</button>
        </form>

        <div class="form-footer">
            <p><a href="#">Forgot Password?</a></p>
            <p style="margin-top: 5px;">Don't have an account? <a href="register.php">Sign up</a></p>
        </div>
    </div>

</body>
</html>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var roleSelect = document.getElementById('role');
    var userLabel = document.getElementById('usernameLabel');
    var usernameInput = document.getElementById('username');

    function updateLabel() {
        if (!roleSelect || !userLabel || !usernameInput) return;
        if (roleSelect.value === 'admin') {
            userLabel.textContent = 'Admin ID';
            usernameInput.placeholder = 'Enter your admin ID';
        } else {
            userLabel.textContent = 'Enrollment Number';
            usernameInput.placeholder = 'Enter your enrollment number';
        }
    }

    roleSelect.addEventListener('change', updateLabel);
    updateLabel();
});
</script>