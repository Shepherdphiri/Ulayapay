<?php
session_start();

// If user is already logged in, redirect to dashboard
if (isset($_SESSION['user_id']) && $_SESSION['logged_in'] === true) {
    header('Location: dashboard.php');
    exit();
}

require_once 'includes/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

// Get error messages from session or URL
$errors = [];
if (isset($_SESSION['registration_errors'])) {
    $errors = $_SESSION['registration_errors'];
    unset($_SESSION['registration_errors']);
}

// Get form data from session (to repopulate form)
$formData = [];
if (isset($_SESSION['form_data'])) {
    $formData = $_SESSION['form_data'];
    unset($_SESSION['form_data']);
}

// Map error codes to messages
$errorMessages = [
    'first_name_required' => 'First name is required',
    'first_name_min' => 'First name must be at least 2 characters',
    'first_name_invalid' => 'First name can only contain letters, spaces, hyphens and apostrophes',
    'last_name_required' => 'Last name is required',
    'last_name_min' => 'Last name must be at least 2 characters',
    'last_name_invalid' => 'Last name can only contain letters, spaces, hyphens and apostrophes',
    'email_required' => 'Email address is required',
    'email_invalid' => 'Please enter a valid email address',
    'email_exists' => 'This email address is already registered',
    'phone_required' => 'Phone number is required',
    'phone_invalid' => 'Please enter a valid phone number (10-15 digits)',
    'country_required' => 'Please select your country',
    'password_required' => 'Password is required',
    'password_min' => 'Password must be at least 8 characters long',
    'password_uppercase' => 'Password must contain at least one uppercase letter',
    'password_lowercase' => 'Password must contain at least one lowercase letter',
    'password_number' => 'Password must contain at least one number',
    'password_special' => 'Password must contain at least one special character',
    'password_mismatch' => 'Passwords do not match',
    'terms_required' => 'You must agree to the Terms of Service and Privacy Policy',
    'registration_failed' => 'Registration failed. Please try again.',
    'system_error' => 'A system error occurred. Please try again later.'
];

$success = isset($_GET['success']) ? $_GET['success'] : '';
$successMessages = [
    'verification_sent' => 'Registration successful! Please check your email to verify your account.'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - UlayaPay</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --secondary: #7c3aed;
            --accent: #06b6d4;
            --dark: #0f172a;
            --light: #f8fafc;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --gradient: linear-gradient(135deg, var(--primary), var(--secondary));
            --gradient-accent: linear-gradient(135deg, var(--secondary), var(--accent));
        }

        * {
            font-family: 'Inter', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            position: relative;
        }

        .floating-shape {
            position: fixed;
            width: 300px;
            height: 300px;
            background: var(--gradient);
            border-radius: 50%;
            filter: blur(100px);
            opacity: 0.2;
            z-index: -1;
        }

        .shape-1 {
            top: -100px;
            left: -100px;
        }

        .shape-2 {
            bottom: -100px;
            right: -100px;
        }

        .register-wrapper {
            width: 100%;
            max-width: 550px;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }

        .register-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            padding: 2.5rem;
            box-shadow: 0 50px 100px -20px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: slideUp 0.5s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .brand {
            text-align: center;
            margin-bottom: 2rem;
        }

        .brand a {
            font-size: 2.5rem;
            font-weight: 800;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            text-decoration: none;
            letter-spacing: -0.5px;
        }

        .brand p {
            color: #6b7280;
            font-size: 0.95rem;
            margin-top: 0.5rem;
        }

        .welcome-text {
            text-align: center;
            margin-bottom: 2rem;
        }

        .welcome-text h2 {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }

        .welcome-text p {
            color: #6b7280;
            font-size: 0.95rem;
        }

        .input-group {
            position: relative;
            margin-bottom: 1.5rem;
        }

        .input-group i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary);
            font-size: 1.2rem;
            z-index: 1;
        }

        .form-control, .form-select {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            border: 2px solid #e2e8f0;
            border-radius: 15px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%236b7280' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 1rem;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
            outline: none;
        }

        .form-control.is-invalid, .form-select.is-invalid {
            border-color: var(--danger);
        }

        .invalid-feedback {
            display: block;
            width: 100%;
            margin-top: 0.25rem;
            font-size: 0.875rem;
            color: var(--danger);
            padding-left: 1rem;
        }

        .password-toggle {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            cursor: pointer;
            transition: color 0.3s ease;
            z-index: 1;
        }

        .password-toggle:hover {
            color: var(--primary);
        }

        .password-strength {
            margin-top: 0.5rem;
            padding: 0.75rem;
            border-radius: 10px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            animation: slideIn 0.3s ease;
        }

        .strength-weak {
            background: #fee2e2;
            color: #991b1b;
        }

        .strength-medium {
            background: #fef3c7;
            color: #92400e;
        }

        .strength-strong {
            background: #d1fae5;
            color: #065f46;
        }

        .terms-check {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
            color: #4b5563;
            font-size: 0.95rem;
        }

        .terms-check input[type="checkbox"] {
            width: 1.2rem;
            height: 1.2rem;
            margin-top: 0.1rem;
            accent-color: var(--primary);
        }

        .terms-check a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }

        .terms-check a:hover {
            text-decoration: underline;
        }

        .btn-register {
            width: 100%;
            padding: 1rem;
            background: var(--gradient);
            border: none;
            border-radius: 15px;
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(37, 99, 235, 0.4);
        }

        .btn-register:active {
            transform: translateY(0);
        }

        .btn-register:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        .btn-register i {
            margin-right: 0.5rem;
        }

        .divider {
            position: relative;
            text-align: center;
            margin: 2rem 0;
        }

        .divider::before,
        .divider::after {
            content: '';
            position: absolute;
            top: 50%;
            width: 45%;
            height: 1px;
            background: #e2e8f0;
        }

        .divider::before {
            left: 0;
        }

        .divider::after {
            right: 0;
        }

        .divider span {
            background: white;
            padding: 0 1rem;
            color: #6b7280;
            font-size: 0.9rem;
        }

        .social-register {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .social-btn {
            flex: 1;
            padding: 0.8rem;
            border: 2px solid #e2e8f0;
            border-radius: 15px;
            background: white;
            color: #4b5563;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .social-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .social-btn i {
            font-size: 1.2rem;
        }

        .login-link {
            text-align: center;
            color: #6b7280;
            font-size: 0.95rem;
        }

        .login-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .login-link a:hover {
            color: var(--secondary);
            text-decoration: underline;
        }

        .alert {
            padding: 1rem 1.5rem;
            border-radius: 15px;
            margin-bottom: 1.5rem;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success {
            background: #d1fae5;
            border: 1px solid #a7f3d0;
            color: #065f46;
        }

        .alert-danger {
            background: #fee2e2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }

        .alert-warning {
            background: #fef3c7;
            border: 1px solid #fde68a;
            color: #92400e;
        }

        .alert-info {
            background: #dbeafe;
            border: 1px solid #bfdbfe;
            color: #1e40af;
        }

        .alert i {
            font-size: 1.2rem;
        }

        .row {
            display: flex;
            gap: 1rem;
            margin-bottom: 0;
        }

        .row .input-group {
            flex: 1;
        }

        @media (max-width: 480px) {
            .register-card {
                padding: 1.5rem;
            }

            .row {
                flex-direction: column;
                gap: 0;
            }

            .social-register {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- Floating Shapes -->
    <div class="floating-shape shape-1"></div>
    <div class="floating-shape shape-2"></div>

    <div class="register-wrapper">
        <div class="register-card" data-aos="fade-up">
            <!-- Brand -->
            <div class="brand">
                <a href="index.php">UlayaPay</a>
                <p>Join Africa's fastest growing payment platform</p>
            </div>

            <!-- Welcome Text -->
            <div class="welcome-text">
                <h2>Create Account 🚀</h2>
                <p>Fill in your details to get started</p>
            </div>

            <!-- Success Messages -->
            <?php if (!empty($success) && isset($successMessages[$success])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo $successMessages[$success]; ?></span>
                </div>
            <?php endif; ?>

            <!-- Error Messages -->
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <div>
                        <strong>Please fix the following errors:</strong>
                        <ul class="mb-0 mt-2">
                            <?php foreach ($errors as $error): ?>
                                <?php if (isset($errorMessages[$error])): ?>
                                    <li><?php echo $errorMessages[$error]; ?></li>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Registration Form -->
            <form method="POST" action="process-registration.php" id="registerForm">
                <!-- Name Fields -->
                <div class="row">
                    <div class="input-group">
                        <i class="fas fa-user"></i>
                        <input type="text" 
                               class="form-control <?php echo in_array('first_name_required', $errors) || in_array('first_name_min', $errors) || in_array('first_name_invalid', $errors) ? 'is-invalid' : ''; ?>" 
                               name="first_name" 
                               placeholder="First Name" 
                               value="<?php echo isset($formData['first_name']) ? htmlspecialchars($formData['first_name']) : ''; ?>"
                               required 
                               id="firstName">
                    </div>

                    <div class="input-group">
                        <i class="fas fa-user"></i>
                        <input type="text" 
                               class="form-control <?php echo in_array('last_name_required', $errors) || in_array('last_name_min', $errors) || in_array('last_name_invalid', $errors) ? 'is-invalid' : ''; ?>" 
                               name="last_name" 
                               placeholder="Last Name" 
                               value="<?php echo isset($formData['last_name']) ? htmlspecialchars($formData['last_name']) : ''; ?>"
                               required 
                               id="lastName">
                    </div>
                </div>

                <!-- Email Field -->
                <div class="input-group">
                    <i class="fas fa-envelope"></i>
                    <input type="email" 
                           class="form-control <?php echo in_array('email_required', $errors) || in_array('email_invalid', $errors) || in_array('email_exists', $errors) ? 'is-invalid' : ''; ?>" 
                           name="email" 
                           placeholder="Email Address" 
                           value="<?php echo isset($formData['email']) ? htmlspecialchars($formData['email']) : ''; ?>"
                           required 
                           id="email"
                           autocomplete="email">
                </div>

                <!-- Phone Field -->
                <div class="input-group">
                    <i class="fas fa-phone-alt"></i>
                    <input type="tel" 
                           class="form-control <?php echo in_array('phone_required', $errors) || in_array('phone_invalid', $errors) ? 'is-invalid' : ''; ?>" 
                           name="phone" 
                           placeholder="Phone Number (e.g., +265 XXX XXX XXX)" 
                           value="<?php echo isset($formData['phone']) ? htmlspecialchars($formData['phone']) : ''; ?>"
                           required 
                           id="phone">
                </div>

                <!-- Country Selection -->
                <div class="input-group">
                    <i class="fas fa-globe-africa"></i>
                    <select name="country" class="form-select <?php echo in_array('country_required', $errors) ? 'is-invalid' : ''; ?>" required id="country">
                        <option value="" disabled <?php echo !isset($formData['country']) ? 'selected' : ''; ?>>Select your country</option>
                        <option value="Malawi" <?php echo (isset($formData['country']) && $formData['country'] == 'Malawi') ? 'selected' : ''; ?>>Malawi</option>
                        <option value="South Africa" <?php echo (isset($formData['country']) && $formData['country'] == 'South Africa') ? 'selected' : ''; ?>>South Africa</option>
                        <option value="Zambia" <?php echo (isset($formData['country']) && $formData['country'] == 'Zambia') ? 'selected' : ''; ?>>Zambia</option>
                        <option value="Mozambique" <?php echo (isset($formData['country']) && $formData['country'] == 'Mozambique') ? 'selected' : ''; ?>>Mozambique</option>
                        <option value="Tanzania" <?php echo (isset($formData['country']) && $formData['country'] == 'Tanzania') ? 'selected' : ''; ?>>Tanzania</option>
                        <option value="Eswatini" <?php echo (isset($formData['country']) && $formData['country'] == 'Eswatini') ? 'selected' : ''; ?>>Eswatini</option>
                        <option value="Kenya" <?php echo (isset($formData['country']) && $formData['country'] == 'Kenya') ? 'selected' : ''; ?>>Kenya</option>
                        <option value="Uganda" <?php echo (isset($formData['country']) && $formData['country'] == 'Uganda') ? 'selected' : ''; ?>>Uganda</option>
                        <option value="United Kingdom" <?php echo (isset($formData['country']) && $formData['country'] == 'United Kingdom') ? 'selected' : ''; ?>>United Kingdom</option>
                        <option value="United States" <?php echo (isset($formData['country']) && $formData['country'] == 'United States') ? 'selected' : ''; ?>>United States</option>
                    </select>
                </div>

                <!-- Password Field -->
                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" 
                           class="form-control <?php echo in_array('password_required', $errors) || in_array('password_min', $errors) || in_array('password_uppercase', $errors) || in_array('password_lowercase', $errors) || in_array('password_number', $errors) || in_array('password_special', $errors) ? 'is-invalid' : ''; ?>" 
                           name="password" 
                           placeholder="Password" 
                           required 
                           id="password">
                    <i class="fas fa-eye password-toggle" id="togglePassword"></i>
                </div>

                <!-- Password Strength Indicator -->
                <div class="password-strength" id="passwordStrength" style="display: none;">
                    <i class="fas fa-info-circle"></i>
                    <span id="strengthText"></span>
                </div>

                <!-- Confirm Password Field -->
                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" 
                           class="form-control <?php echo in_array('password_mismatch', $errors) ? 'is-invalid' : ''; ?>" 
                           name="confirm_password" 
                           placeholder="Confirm Password" 
                           required 
                           id="confirmPassword">
                    <i class="fas fa-eye password-toggle" id="toggleConfirmPassword"></i>
                </div>

                <!-- Terms and Conditions -->
                <div class="terms-check">
                    <input type="checkbox" name="terms" required id="terms" <?php echo isset($formData['terms']) ? 'checked' : ''; ?>>
                    <label for="terms">
                        I agree to the <a href="#" data-bs-toggle="modal" data-bs-target="#termsModal">Terms of Service</a> 
                        and <a href="#" data-bs-toggle="modal" data-bs-target="#privacyModal">Privacy Policy</a>
                    </label>
                </div>

                <!-- Register Button -->
                <button type="submit" class="btn-register" id="registerBtn">
                    <i class="fas fa-user-plus"></i>
                    <span>Create Account</span>
                </button>
            </form>

            <!-- Divider -->
            <div class="divider">
                <span>Or sign up with</span>
            </div>

            <!-- Social Registration -->
            <div class="social-register">
                <button class="social-btn google" onclick="window.location.href='google-auth.php'">
                    <i class="fab fa-google"></i>
                    <span>Google</span>
                </button>
                <button class="social-btn facebook" onclick="window.location.href='facebook-auth.php'">
                    <i class="fab fa-facebook-f"></i>
                    <span>Facebook</span>
                </button>
            </div>

            <!-- Login Link -->
            <div class="login-link">
                Already have an account? <a href="login.php">Sign in here</a>
            </div>
        </div>
    </div>

    <!-- Terms Modal -->
    <div class="modal fade" id="termsModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Terms of Service</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6>1. Acceptance of Terms</h6>
                    <p>By accessing and using UlayaPay, you agree to be bound by these Terms of Service.</p>
                    
                    <h6>2. Eligibility</h6>
                    <p>You must be at least 18 years old to use UlayaPay.</p>
                    
                    <h6>3. Account Registration</h6>
                    <p>You must provide accurate and complete information during registration.</p>
                    
                    <h6>4. Fees and Charges</h6>
                    <p>UlayaPay charges competitive fees for transactions. Please review our fee schedule.</p>
                    
                    <h6>5. Prohibited Activities</h6>
                    <p>You may not use UlayaPay for any illegal activities.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">I Understand</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Privacy Modal -->
    <div class="modal fade" id="privacyModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Privacy Policy</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <h6>Data Collection</h6>
                    <p>We collect information you provide during registration and transaction history.</p>
                    
                    <h6>Data Usage</h6>
                    <p>Your data is used to provide and improve our services.</p>
                    
                    <h6>Data Protection</h6>
                    <p>We implement industry-standard security measures to protect your data.</p>
                    
                    <h6>Third Party Sharing</h6>
                    <p>We do not sell your personal information to third parties.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">I Understand</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true
        });

        // Password Toggle
        const togglePassword = document.getElementById('togglePassword');
        const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirmPassword');

        togglePassword.addEventListener('click', function() {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });

        toggleConfirmPassword.addEventListener('click', function() {
            const type = confirmPassword.getAttribute('type') === 'password' ? 'text' : 'password';
            confirmPassword.setAttribute('type', type);
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });

        // Password Strength Checker
        password.addEventListener('input', function() {
            const strength = checkPasswordStrength(this.value);
            updatePasswordStrength(strength);
        });

        function checkPasswordStrength(password) {
            let score = 0;
            
            if (password.length >= 8) score++;
            if (password.match(/[a-z]+/)) score++;
            if (password.match(/[A-Z]+/)) score++;
            if (password.match(/[0-9]+/)) score++;
            if (password.match(/[$@#&!]+/)) score++;
            
            return score;
        }

        function updatePasswordStrength(score) {
            const strengthDiv = document.getElementById('passwordStrength');
            const strengthText = document.getElementById('strengthText');
            
            if (password.value.length === 0) {
                strengthDiv.style.display = 'none';
                return;
            }
            
            strengthDiv.style.display = 'flex';
            strengthDiv.className = 'password-strength';
            
            if (score < 2) {
                strengthDiv.classList.add('strength-weak');
                strengthText.textContent = 'Weak password';
            } else if (score < 4) {
                strengthDiv.classList.add('strength-medium');
                strengthText.textContent = 'Medium password';
            } else {
                strengthDiv.classList.add('strength-strong');
                strengthText.textContent = 'Strong password';
            }
        }

        // Form Validation
        const registerForm = document.getElementById('registerForm');
        const registerBtn = document.getElementById('registerBtn');

        registerForm.addEventListener('submit', function(e) {
            const firstName = document.getElementById('firstName');
            const lastName = document.getElementById('lastName');
            const email = document.getElementById('email');
            const phone = document.getElementById('phone');
            const country = document.getElementById('country');
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirmPassword');
            const terms = document.getElementById('terms');
            
            let isValid = true;

            // Remove existing error states
            document.querySelectorAll('.is-invalid').forEach(el => {
                el.classList.remove('is-invalid');
            });

            // Name validation
            if (firstName.value.length < 2) {
                firstName.classList.add('is-invalid');
                isValid = false;
            }

            if (lastName.value.length < 2) {
                lastName.classList.add('is-invalid');
                isValid = false;
            }

            // Email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email.value)) {
                email.classList.add('is-invalid');
                isValid = false;
            }

            // Phone validation
            const phoneDigits = phone.value.replace(/\D/g, '');
            if (phoneDigits.length < 10 || phoneDigits.length > 15) {
                phone.classList.add('is-invalid');
                isValid = false;
            }

            // Country validation
            if (!country.value) {
                country.classList.add('is-invalid');
                isValid = false;
            }

            // Password validation
            if (password.value.length < 8) {
                password.classList.add('is-invalid');
                isValid = false;
            } else {
                if (!/[A-Z]/.test(password.value)) {
                    password.classList.add('is-invalid');
                    isValid = false;
                }
                if (!/[a-z]/.test(password.value)) {
                    password.classList.add('is-invalid');
                    isValid = false;
                }
                if (!/[0-9]/.test(password.value)) {
                    password.classList.add('is-invalid');
                    isValid = false;
                }
                if (!/[!@#$%^&*(),.?":{}|<>]/.test(password.value)) {
                    password.classList.add('is-invalid');
                    isValid = false;
                }
            }

            // Confirm password
            if (password.value !== confirmPassword.value) {
                confirmPassword.classList.add('is-invalid');
                isValid = false;
            }

            // Terms validation
            if (!terms.checked) {
                showNotification('You must agree to the Terms and Conditions', 'warning');
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
                showNotification('Please check your input fields', 'error');
            } else {
                // Show loading state
                registerBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating account...';
                registerBtn.disabled = true;
            }
        });

        // Notification function
        function showNotification(message, type = 'success') {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type === 'success' ? 'success' : (type === 'warning' ? 'warning' : 'danger')}`;
            alertDiv.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : (type === 'warning' ? 'exclamation-triangle' : 'exclamation-circle')}"></i>
                <span>${message}</span>
            `;
            
            const registerCard = document.querySelector('.register-card');
            registerCard.insertBefore(alertDiv, registerCard.firstChild.nextSibling);
            
            setTimeout(() => {
                alertDiv.style.transition = 'opacity 0.5s ease';
                alertDiv.style.opacity = '0';
                setTimeout(() => alertDiv.remove(), 500);
            }, 5000);
        }

        // Phone number formatting
        document.getElementById('phone').addEventListener('input', function(e) {
            let x = e.target.value.replace(/\D/g, '').match(/(\d{0,4})(\d{0,3})(\d{0,4})/);
            e.target.value = !x[2] ? x[1] : '+' + x[1] + ' ' + x[2] + (x[3] ? ' ' + x[3] : '');
        });

        // Input focus effects
        document.querySelectorAll('.form-control, .form-select').forEach(input => {
            input.addEventListener('focus', function() {
                if (this.parentElement.querySelector('i:first-child')) {
                    this.parentElement.querySelector('i:first-child').style.color = 'var(--primary)';
                }
            });

            input.addEventListener('blur', function() {
                if (!this.value && this.parentElement.querySelector('i:first-child')) {
                    this.parentElement.querySelector('i:first-child').style.color = '#9ca3af';
                }
            });
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'opacity 0.5s ease';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>