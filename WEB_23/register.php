<?php
/**
 * Registration Handler
 * Digital Knowledge Hub - Process user registration
 */

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    require_once 'config.php';

    // Enable error reporting for debugging (remove in production)
    error_reporting(E_ALL);
    ini_set('display_errors', 1);

    // Response array
    $response = [
        'success' => false,
        'message' => '',
        'errors' => []
    ];

    // Get and sanitize input data
    $enrollment = trim($_POST['enrollment'] ?? '');
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $course = trim($_POST['course'] ?? '');
    $year = trim($_POST['year'] ?? '');
    $semester = intval($_POST['semester'] ?? 0);
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';

    // Validation
    if (empty($enrollment)) {
        $response['errors'][] = 'Enrollment number is required';
    }
    if (empty($fullname)) {
        $response['errors'][] = 'Full name is required';
    }
    if (empty($email)) {
        $response['errors'][] = 'Email is required';
    }
    if (empty($course)) {
        $response['errors'][] = 'Course is required';
    }
    if (empty($year)) {
        $response['errors'][] = 'Year is required';
    }
    if ($semester < 1 || $semester > 6) {
        $response['errors'][] = 'Valid semester is required';
    }
    if (empty($password)) {
        $response['errors'][] = 'Password is required';
    }

    // Validate email format
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response['errors'][] = 'Invalid email format';
    }

    // Validate password length
    if (strlen($password) < 6) {
        $response['errors'][] = 'Password must be at least 6 characters';
    }

    // Validate password contains number
    if (!preg_match('/[0-9]/', $password)) {
        $response['errors'][] = 'Password must contain at least one number';
    }

    // Check password match
    if ($password !== $confirmPassword) {
        $response['errors'][] = 'Passwords do not match';
    }

    // If there are validation errors
    if (!empty($response['errors'])) {
        $response['message'] = 'Validation failed';
        echo json_encode($response);
        exit;
    }

    // Check if enrollment already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE enrollment = ?");
    $stmt->bind_param("s", $enrollment);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $response['message'] = 'Enrollment number already registered';
        $stmt->close();
        echo json_encode($response);
        exit;
    }
    $stmt->close();

    // Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $response['message'] = 'Email already registered';
        $stmt->close();
        echo json_encode($response);
        exit;
    }
    $stmt->close();

    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Insert new user
    $stmt = $conn->prepare("INSERT INTO users (enrollment, fullname, email, course, year, semester, password, credits, status) VALUES (?, ?, ?, ?, ?, ?, ?, 20, 'Active')");
    $stmt->bind_param("sssssis", $enrollment, $fullname, $email, $course, $year, $semester, $hashedPassword);

    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Registration successful!';
        
        // Start session and store user data
        session_start();
        $_SESSION['id'] = $stmt->insert_id;
        $_SESSION['enrollment'] = $enrollment;
        $_SESSION['fullname'] = $fullname;
        $_SESSION['email'] = $email;
        $_SESSION['course'] = $course;
        $_SESSION['semester'] = $semester;
        $_SESSION['credits'] = 20;
        $_SESSION['role'] = 'student';
        $_SESSION['logged_in'] = true;
    } else {
        $response['message'] = 'Registration failed: ' . $stmt->error;
    }

    $stmt->close();
    $conn->close();

    // Return JSON response
    echo json_encode($response);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Digital Knowledge Hub</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        :root {
            --primary: #6366f1;
            --primary-light: #818cf8;
            --secondary: #ec4899;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --dark: #0f172a;
            --dark-soft: #1e293b;
            --text: #f1f5f9;
            --text-muted: #94a3b8;
            --glass-bg: rgba(30, 41, 59, 0.65);
            --glass-border: rgba(255, 255, 255, 0.1);
        }

        body {
            min-height: 100vh;
            background-image: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url("Book.jpeg");
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            display: flex;
            justify-content: flex-start;
            align-items: center;
            padding: 1rem;
            padding-left: 8%;
            overflow: hidden;
            position: relative;
        }

        /* Animated Background */
        .bg-shapes {
            display: none;
        }

        @keyframes float {
            0%, 100% { transform: translate(0, 0) scale(1); }
            25% { transform: translate(-30px, 30px) scale(1.05); }
            50% { transform: translate(20px, -20px) scale(0.95); }
            75% { transform: translate(-20px, -30px) scale(1.02); }
        }

        /* Glassmorphism Card */
        .register-container {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 480px;
            background: transparent;
            backdrop-filter: none;
            -webkit-backdrop-filter: none;
            border-radius: 24px;
            border: none;
            padding: 2rem;
            box-shadow: none;
            animation: card-enter 0.8s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes card-enter {
            from { 
                opacity: 0; 
                transform: translateY(40px) scale(0.95); 
            }
            to { 
                opacity: 1; 
                transform: translateY(0) scale(1); 
            }
        }

        .register-container::before {
            display: none;
        }

        .register-header {
            text-align: center;
            margin-bottom: 1.5rem;
        }

        .register-logo {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--secondary), var(--primary));
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.75rem;
            box-shadow: 0 10px 30px rgba(236, 72, 153, 0.3);
        }

        .register-header h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 0.25rem;
        }

        .register-header p {
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        /* Progress Steps */
        .progress-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2rem;
            position: relative;
        }

        .progress-steps::before {
            content: '';
            position: absolute;
            top: 18px;
            left: 15%;
            right: 15%;
            height: 3px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 2px;
        }

        .progress-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
            position: relative;
            z-index: 1;
        }

        .step-number {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--dark-soft);
            border: 2px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.85rem;
            color: var(--text-muted);
            transition: all 0.3s ease;
        }

        .progress-step.active .step-number {
            background: linear-gradient(135deg, var(--primary), #8b5cf6);
            border-color: var(--primary);
            color: white;
            box-shadow: 0 0 20px rgba(99, 102, 241, 0.4);
        }

        .progress-step.completed .step-number {
            background: var(--success);
            border-color: var(--success);
            color: white;
        }

        .step-label {
            font-size: 0.75rem;
            color: var(--text-muted);
            font-weight: 500;
        }

        .progress-step.active .step-label,
        .progress-step.completed .step-label {
            color: var(--text);
        }

        /* Form Steps */
        .form-step {
            display: none;
            animation: step-fade 0.4s ease;
        }

        .form-step.active {
            display: block;
        }

        @keyframes step-fade {
            from { opacity: 0; transform: translateX(20px); }
            to { opacity: 1; transform: translateX(0); }
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 1rem;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.4rem;
            color: var(--text-muted);
            font-size: 0.8rem;
            font-weight: 500;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.85rem 1rem 0.85rem 2.75rem;
            background: rgba(15, 23, 42, 0.6);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            font-size: 0.9rem;
            color: var(--text);
            transition: all 0.3s ease;
        }

        .form-group input::placeholder {
            color: rgba(255, 255, 255, 0.3);
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            background: rgba(15, 23, 42, 0.8);
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15);
        }

        .form-group select {
            appearance: none;
            cursor: pointer;
        }

        .form-group select option {
            background: var(--dark-soft);
            color: var(--text);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.75rem;
        }

        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 40px;
        }

        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--text-muted);
            transition: color 0.3s ease;
            background: none;
            border: none;
            font-size: 0.9rem;
        }

        .password-toggle:hover {
            color: var(--primary);
        }

        /* Password Strength */
        .password-strength {
            margin-top: 0.5rem;
            display: none;
        }

        .password-strength.active {
            display: block;
        }

        .strength-bar {
            height: 4px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 2px;
            overflow: hidden;
        }

        .strength-fill {
            height: 100%;
            width: 0;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .strength-fill.weak { width: 33%; background: var(--danger); }
        .strength-fill.medium { width: 66%; background: var(--warning); }
        .strength-fill.strong { width: 100%; background: var(--success); }

        .strength-text {
            font-size: 0.7rem;
            margin-top: 4px;
            color: var(--text-muted);
        }

        /* Password Match */
        .password-match {
            font-size: 0.7rem;
            margin-top: 4px;
            display: none;
        }

        .password-match.show { display: block; }
        .password-match.match { color: var(--success); }
        .password-match.no-match { color: var(--danger); }

        /* Buttons */
        .btn-group {
            display: flex;
            gap: 0.75rem;
            margin-top: 1.5rem;
        }

        .btn {
            flex: 1;
            padding: 0.85rem 1.5rem;
            border-radius: 12px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            border: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), #8b5cf6);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(99, 102, 241, 0.4);
        }

        .btn-secondary {
            background: rgba(255, 255, 255, 0.1);
            color: var(--text);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .btn-secondary:hover {
            background: rgba(255, 255, 255, 0.15);
        }

        /* Footer */
        .form-footer {
            margin-top: 1.5rem;
            text-align: center;
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        .form-footer a {
            color: var(--primary-light);
            text-decoration: none;
            font-weight: 500;
        }

        .form-footer a:hover {
            color: var(--text);
            text-decoration: underline;
        }

        /* Error Message */
        .error-message {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #ef4444;
            padding: 0.75rem 1rem;
            border-radius: 10px;
            font-size: 0.8rem;
            margin-bottom: 1rem;
            display: none;
            align-items: center;
            gap: 0.5rem;
        }

        .error-message.show { display: flex; }

        /* Success Animation */
        .success-animation {
            text-align: center;
            padding: 2rem;
        }

        .success-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--success), #34d399);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 2.5rem;
            animation: success-pop 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        }

        @keyframes success-pop {
            0% { transform: scale(0); }
            100% { transform: scale(1); }
        }

        .success-animation h3 {
            color: var(--text);
            margin-bottom: 0.5rem;
        }

        .success-animation p {
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        /* Responsive */
        @media (max-width: 480px) {
            .register-container {
                padding: 1.5rem;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .progress-steps {
                transform: scale(0.85);
            }
        }
    </style>
</head>
<body>

    <!-- Register Card -->
    <div class="register-container">
        <div class="register-header">
            <div class="register-logo">📚</div>
            <h2>StudyShare</h2>
            <p>Join the digital learning community</p>
        </div>

        <!-- Progress Steps -->
        <div class="progress-steps" id="progressSteps">
            <div class="progress-step active" data-step="1">
                <div class="step-number">1</div>
                <span class="step-label">Account</span>
            </div>
            <div class="progress-step" data-step="2">
                <div class="step-number">2</div>
                <span class="step-label">Details</span>
            </div>
            <div class="progress-step" data-step="3">
                <div class="step-number">3</div>
                <span class="step-label">Security</span>
            </div>
        </div>

        <!-- Error Message -->
        <div class="error-message" id="errorMessage">
            <i class="fas fa-exclamation-circle"></i>
            <span id="errorText"></span>
        </div>

        <!-- Step 1: Account Info -->
        <form id="registerForm" onsubmit="handleRegister(event)">
            <div class="form-step active" data-step="1">
                <div class="form-group">
                    <label>Enrollment Number</label>
                    <div class="input-wrapper">
                        <input type="text" id="enrollment" name="enrollment" placeholder="e.g., 23CI201" required oninput="autoFillCourse()">
                        <i class="fas fa-id-card"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label>Full Name</label>
                    <div class="input-wrapper">
                        <input type="text" id="fullname" name="fullname" placeholder="Enter your full name" required>
                        <i class="fas fa-user"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <div class="input-wrapper">
                        <input type="email" id="email" name="email" placeholder="your.email@example.com" required>
                        <i class="fas fa-envelope"></i>
                    </div>
                </div>

                <div class="btn-group">
                    <button type="button" class="btn btn-primary" onclick="nextStep(2)">
                        Next <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
            </div>

            <!-- Step 2: Academic Details -->
            <div class="form-step" data-step="2">
                <div class="form-row">
                    <div class="form-group">
                        <label>Course</label>
                        <div class="input-wrapper">
                            <select id="course" name="course" required>
                                <option value="">Select</option>
                                <option value="BCA">BCA</option>
                                <option value="IMCA">IMCA</option>
                                <option value="BBA">BBA</option>
                            </select>
                            <i class="fas fa-graduation-cap" style="left: 0.75rem; transform: none;"></i>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Year</label>
                        <div class="input-wrapper">
                            <select id="year" name="year" required onchange="updateSemesters()">
                                <option value="">Select</option>
                                <option value="FY">FY</option>
                                <option value="SY">SY</option>
                                <option value="TY">TY</option>
                            </select>
                            <i class="fas fa-calendar" style="left: 0.75rem; transform: none;"></i>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Semester</label>
                    <div class="input-wrapper">
                        <select id="semester" name="semester" required>
                            <option value="">Select Year First</option>
                        </select>
                        <i class="fas fa-book" style="left: 0.75rem; transform: none;"></i>
                    </div>
                </div>

                <div class="btn-group">
                    <button type="button" class="btn btn-secondary" onclick="prevStep(1)">
                        <i class="fas fa-arrow-left"></i> Back
                    </button>
                    <button type="button" class="btn btn-primary" onclick="nextStep(3)">
                        Next <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
            </div>

            <!-- Step 3: Security -->
            <div class="form-step" data-step="3">
                <div class="form-group">
                    <label>Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" placeholder="Create a strong password" required oninput="checkPasswordStrength(this.value)">
                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                            <i class="fas fa-eye" id="eyeIcon1"></i>
                        </button>
                    </div>
                    <div class="password-strength" id="passwordStrength">
                        <div class="strength-bar">
                            <div class="strength-fill" id="strengthFill"></div>
                        </div>
                        <span class="strength-text" id="strengthText"></span>
                    </div>
                </div>

                <div class="form-group">
                    <label>Confirm Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Confirm your password" required oninput="checkPasswordMatch()">
                        <button type="button" class="password-toggle" onclick="togglePassword('confirmPassword')">
                            <i class="fas fa-eye" id="eyeIcon2"></i>
                        </button>
                    </div>
                    <div class="password-match" id="passwordMatch">
                        <span id="matchText"></span>
                    </div>
                </div>

                <div class="btn-group">
                    <button type="button" class="btn btn-secondary" onclick="prevStep(2)">
                        <i class="fas fa-arrow-left"></i> Back
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i> Create Account
                    </button>
                </div>
            </div>
        </form>

        <div class="form-footer">
            <p>Already have an account? <a href="login.php">Sign in</a></p>
        </div>
    </div>

    <script>
        let currentStep = 1;

        function updateProgress(step) {
            document.querySelectorAll('.progress-step').forEach((el, index) => {
                el.classList.remove('active', 'completed');
                if (index + 1 < step) {
                    el.classList.add('completed');
                    el.querySelector('.step-number').innerHTML = '<i class="fas fa-check"></i>';
                } else if (index + 1 === step) {
                    el.classList.add('active');
                    el.querySelector('.step-number').textContent = index + 1;
                } else {
                    el.querySelector('.step-number').textContent = index + 1;
                }
            });
        }

        function nextStep(step) {
            // Validate current step
            if (!validateStep(currentStep)) return;

            currentStep = step;
            showStep(step);
        }

        function prevStep(step) {
            currentStep = step;
            showStep(step);
        }

        function showStep(step) {
            document.querySelectorAll('.form-step').forEach(el => el.classList.remove('active'));
            document.querySelector(`.form-step[data-step="${step}"]`).classList.add('active');
            updateProgress(step);
        }

        function validateStep(step) {
            const currentStepEl = document.querySelector(`.form-step[data-step="${step}"]`);
            const inputs = currentStepEl.querySelectorAll('input[required], select[required]');
            let valid = true;

            inputs.forEach(input => {
                if (!input.value.trim()) {
                    valid = false;
                    input.style.borderColor = 'var(--danger)';
                } else {
                    input.style.borderColor = '';
                }
            });

            if (!valid) {
                showError('Please fill in all required fields');
            }

            return valid;
        }

        function showError(message) {
            const errorDiv = document.getElementById('errorMessage');
            document.getElementById('errorText').textContent = message;
            errorDiv.classList.add('show');
            setTimeout(() => errorDiv.classList.remove('show'), 4000);
        }

        // Auto-fill course based on enrollment
        function autoFillCourse() {
            const enrollment = document.getElementById('enrollment').value.toUpperCase();
            const courseSelect = document.getElementById('course');
            const yearSelect = document.getElementById('year');

            if (enrollment.includes('CI20')) courseSelect.value = 'IMCA';
            else if (enrollment.includes('CI10')) courseSelect.value = 'BCA';
            else if (enrollment.includes('MG20')) courseSelect.value = 'BBA';

            if (enrollment.startsWith('23')) { yearSelect.value = 'TY'; updateSemesters(); }
            else if (enrollment.startsWith('24')) { yearSelect.value = 'SY'; updateSemesters(); }
            else if (enrollment.startsWith('25')) { yearSelect.value = 'FY'; updateSemesters(); }
        }

        // Update semesters based on year
        function updateSemesters() {
            const year = document.getElementById('year').value;
            const semesterSelect = document.getElementById('semester');
            
            let semesters = [];
            if (year === 'FY') semesters = ['1', '2'];
            else if (year === 'SY') semesters = ['3', '4'];
            else if (year === 'TY') semesters = ['5', '6'];

            semesterSelect.innerHTML = '<option value="">Select</option>';
            semesters.forEach(s => {
                semesterSelect.innerHTML += `<option value="${s}">Semester ${s}</option>`;
            });
        }

        // Toggle password visibility
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = input.parentElement.querySelector('.password-toggle i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        // Password strength checker
        function checkPasswordStrength(password) {
            const strengthDiv = document.getElementById('passwordStrength');
            const strengthFill = document.getElementById('strengthFill');
            const strengthText = document.getElementById('strengthText');

            if (password.length > 0) {
                strengthDiv.classList.add('active');
                let strength = 0;
                if (password.length >= 6) strength++;
                if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
                if (password.match(/[0-9]/)) strength++;
                if (password.match(/[^a-zA-Z0-9]/)) strength++;

                strengthFill.className = 'strength-fill';
                if (strength <= 1) {
                    strengthFill.classList.add('weak');
                    strengthText.textContent = 'Weak - Add more characters';
                } else if (strength <= 3) {
                    strengthFill.classList.add('medium');
                    strengthText.textContent = 'Medium - Add special chars';
                } else {
                    strengthFill.classList.add('strong');
                    strengthText.textContent = 'Strong password!';
                }
            } else {
                strengthDiv.classList.remove('active');
            }
            checkPasswordMatch();
        }

        // Password match checker
        function checkPasswordMatch() {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const matchDiv = document.getElementById('passwordMatch');
            const matchText = document.getElementById('matchText');

            if (confirmPassword.length > 0) {
                matchDiv.classList.add('show');
                if (password === confirmPassword) {
                    matchDiv.className = 'password-match show match';
                    matchText.innerHTML = '<i class="fas fa-check-circle"></i> Passwords match';
                } else {
                    matchDiv.className = 'password-match show no-match';
                    matchText.innerHTML = '<i class="fas fa-times-circle"></i> Passwords do not match';
                }
            } else {
                matchDiv.classList.remove('show');
            }
        }

        // Handle registration - PHP Backend
        async function handleRegister(e) {
            e.preventDefault();
            
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirmPassword').value;
            const email = document.getElementById('email').value;

            // Validate all steps before submission
            if (!validateStep(1) || !validateStep(2) || !validateStep(3)) {
                return; // Errors are shown by validateStep
            }

            // Final validation for security step
            if (password !== confirmPassword) {
                showError('Passwords do not match');
                return;
            }

            if (password.length < 6) {
                showError('Password must be at least 6 characters');
                return;
            }

            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                showError('Please enter a valid email address');
                return;
            }

            if (!/[0-9]/.test(password)) {
                showError('Password must contain at least one number');
                return;
            }

            // Collect form data
            const formData = new URLSearchParams();
            formData.append('enrollment', document.getElementById('enrollment').value);
            formData.append('fullname', document.getElementById('fullname').value);
            formData.append('course', document.getElementById('course').value);
            formData.append('year', document.getElementById('year').value);
            formData.append('semester', document.getElementById('semester').value);
            formData.append('email', email);
            formData.append('password', password);
            formData.append('confirmPassword', confirmPassword);

            try {
                // Send data to PHP backend
                const response = await fetch('register.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: formData.toString()
                });

                const result = await response.json();

                if (result.success) {
                    // PHP handles session, just redirect.
                    alert('🎉 Registration successful! Welcome to Digital Knowledge Hub!');
                    window.location.href = 'Student_Dashboard.php';
                } else {
                    // Show error message from PHP
                    if (result.errors && result.errors.length > 0) {
                        showError(result.errors.join(', '));
                    } else {
                        showError(result.message || 'An unknown error occurred.');
                    }
                }

            } catch (error) {
                showError('Registration failed. Please try again.');
                console.error('Registration Error:', error);
            }
        }
    </script>
</body>
</html>
