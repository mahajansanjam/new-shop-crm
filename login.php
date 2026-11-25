<?php
session_start();
require_once __DIR__ . '/connection.php';

// Auto-create users table in 'shoping' DB if it does not exist yet
$createTableQuery = "CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `phone` VARCHAR(20) NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` VARCHAR(50) DEFAULT 'admin',
    `provider` VARCHAR(50) DEFAULT 'local',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `otp_code` VARCHAR(10) NULL,
    `otp_expiry` DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
$conn->query($createTableQuery);

// Ensure phone & OTP columns exist
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(20) NULL AFTER email;");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS otp_code VARCHAR(10) NULL;");
$conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS otp_expiry DATETIME NULL;");

// Insert default admin account if users table is empty
$checkUser = $conn->query("SELECT id FROM `users` LIMIT 1");
if ($checkUser && $checkUser->num_rows === 0) {
    $defaultPass = password_hash('admin123', PASSWORD_DEFAULT);
    $conn->query("INSERT INTO `users` (`name`, `email`, `phone`, `password`, `role`) VALUES ('Admin User', 'admin@shoping.com', '+91 98765 43210', '$defaultPass', 'admin')");
}

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = '';
$success = '';

// Handle Password Form Submission
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['password_login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $captcha = trim($_POST['captcha'] ?? '');

    if (empty($captcha)) {
        $error = "Please enter the security captcha code.";
    } elseif (!isset($_SESSION['captcha_code']) || strtoupper($captcha) !== strtoupper($_SESSION['captcha_code'])) {
        $error = "Incorrect captcha code! Please try again.";
    } elseif (empty($email) || empty($password)) {
        $error = "Please provide both email/phone and password.";
    } else {
        $cleanPhone = preg_replace('/[^0-9]/', '', $email);
        $searchParam = '%' . substr($cleanPhone, -10) . '%';
        $esc_email = $conn->real_escape_string($email);
        $esc_search = $conn->real_escape_string($searchParam);

        $sql = "SELECT id, name, email, phone, password, role FROM users WHERE email = '$esc_email' OR phone LIKE '$esc_search' LIMIT 1";
        $result = $conn->query($sql);

        if ($result && $result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Validate password
            $isPasswordCorrect = password_verify($password, $user['password']) || ($user['password'] === md5($password)) || ($user['password'] === $password);

            if ($isPasswordCorrect) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_phone'] = $user['phone'];
                $_SESSION['user_role'] = $user['role'];

                if (!empty($_POST['remember'])) {
                    setcookie('user_login', $email, time() + (86400 * 30), "/");
                }

                header("Location: dashboard.php");
                exit;
            } else {
                $error = "Invalid password. Please double-check and try again.";
            }
        } else {
            $error = "No account found with this email or mobile number.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | Mahajan Karyana Store - Grocery & Retail CRM</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Custom Stylesheet -->
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>

<div class="auth-split-wrapper">
    <!-- Left Hero Banner Side -->
    <div class="auth-banner-side">
        <!-- Top Brand Header -->
        <div class="banner-content-top">
            <div class="brand-logo-container">
                <div class="brand-icon-box brand-icon-gradient">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
                        <line x1="3" y1="6" x2="21" y2="6"/>
                        <path d="M16 10a4 4 0 0 1-8 0"/>
                    </svg>
                </div>
                <div class="brand-name-group text-white">
                    <h4 class="text-white">Mahajan Karyana Store</h4>
                    <span class="text-warning">Smart Grocery & Khata CRM</span>
                </div>
            </div>
        </div>

        <!-- Middle Hero Content -->
        <div class="banner-content-middle">
            <h1 class="banner-heading">
                Transform Your Karyana Store with <span>Smart Management</span>
            </h1>
            <p class="banner-subtext">
                All-in-one Karyana & grocery store CRM to manage customer khata, daily counter sales (Gullak), ration inventory, and instant home deliveries.
            </p>

            <!-- Feature Badges -->
            <div class="banner-badges-grid">
                <div class="banner-badge-card">
                    <div class="banner-badge-icon banner-icon-gradient">
                        <i class="fa-solid fa-mobile-screen-button"></i>
                    </div>
                    <div>
                        <p class="banner-badge-title">Instant Mobile OTP Login</p>
                        <p class="banner-badge-desc">Fast and secure 1-click OTP verification to mobile</p>
                    </div>
                </div>

                <div class="banner-badge-card">
                    <div class="banner-badge-icon banner-icon-gradient">
                        <i class="fa-solid fa-book-bookmark"></i>
                    </div>
                    <div>
                        <p class="banner-badge-title">Customer Khata & Udhar Book</p>
                        <p class="banner-badge-desc">Track customer credit & monthly family ration</p>
                    </div>
                </div>

                <div class="banner-badge-card">
                    <div class="banner-badge-icon banner-icon-gradient">
                        <i class="fa-solid fa-boxes-stacked"></i>
                    </div>
                    <div>
                        <p class="banner-badge-title">Ration Stock Warnings</p>
                        <p class="banner-badge-desc">Auto alerts on Atta, Ghee, Cooking Oils & Sugar</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Trust Badge -->
        <div class="banner-content-bottom">
            <div class="d-flex align-items-center gap-2">
                <div class="review-stars">
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                    <i class="fa-solid fa-star"></i>
                </div>
                <span class="small text-white-50"><strong>4.9 / 5.0</strong> trusted by 1,200+ local grocery stores</span>
            </div>
            <span class="small text-white-50">v2.5 Pro</span>
        </div>
    </div>

    <!-- Right Form Side -->
    <div class="auth-form-side">
        <div class="form-inner-box">
            <!-- Mobile Brand Logo (Visible on Small Screens) -->
            <div class="d-lg-none mb-4">
                <div class="brand-logo-container">
                    <div class="brand-icon-box brand-icon-gradient">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
                            <line x1="3" y1="6" x2="21" y2="6"/>
                            <path d="M16 10a4 4 0 0 1-8 0"/>
                        </svg>
                    </div>
                    <div class="brand-name-group">
                        <h4 class="text-dark">Mahajan Karyana Store</h4>
                        <span class="text-success fw-bold">Grocery & Khata Portal</span>
                    </div>
                </div>
            </div>

            <!-- Header Titles -->
            <h2 class="form-header-title">Welcome Back 👋</h2>
            <p class="form-header-sub">Sign in to your Mahajan Karyana Store dashboard.</p>

            <!-- Error Alerts (from PHP POST) -->
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center py-2 px-3 mb-3 border-0 rounded-3 shadow-sm" role="alert">
                    <i class="fa-solid fa-triangle-exclamation fs-5 me-2 text-danger"></i>
                    <div class="small flex-grow-1"><?= htmlspecialchars($error); ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Login Navigation Tabs -->
            <div class="nav-tabs-login">
                <button type="button" class="nav-link-login active" id="tabOtpBtn" onclick="switchLoginMode('otp')">
                    <i class="fa-solid fa-mobile-screen-button me-1"></i> Mobile OTP Login
                </button>
                <button type="button" class="nav-link-login" id="tabPassBtn" onclick="switchLoginMode('pass')">
                    <i class="fa-solid fa-key me-1"></i> Password Login
                </button>
            </div>

            <!-- ==========================================
                 MODE 1: MOBILE OTP SIGN-IN (DEFAULT)
            =========================================== -->
            <div id="otpLoginSection">
                <!-- Step 1: Enter Phone & Request OTP -->
                <div id="otpStepSend">
                    <form id="otpRequestForm">
                        <div class="mb-3">
                            <label for="otpPhone" class="form-label-custom">Registered Mobile Number / Email</label>
                            <div class="input-box-wrapper">
                                <span class="input-icon-left"><i class="fa-solid fa-phone"></i></span>
                                <input type="text" class="form-control" id="otpPhone" name="phone" 
                                       placeholder="e.g. 9876543210 or admin@shoping.com" required 
                                       value="<?= htmlspecialchars($_COOKIE['user_login'] ?? '+91 98765 43210') ?>">
                            </div>
                            <small class="text-muted form-field-hint">A 6-digit OTP will be dispatched to this number.</small>
                        </div>

                        <!-- Captcha Section -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label-custom mb-0">Security Captcha</label>
                                <span class="text-muted form-field-hint">Click code to refresh</span>
                            </div>
                            <div class="captcha-box-card mb-2">
                                <div class="captcha-img-holder" title="Click to refresh image" onclick="refreshCaptchaOtp()">
                                    <img src="captcha.php" alt="Captcha Code" id="captchaOtpImg">
                                </div>
                                <button type="button" class="btn-captcha-reload" onclick="refreshCaptchaOtp()" title="Refresh Captcha">
                                    <i class="fa-solid fa-rotate-right fs-5"></i>
                                </button>
                            </div>
                            <div class="input-box-wrapper">
                                <span class="input-icon-left"><i class="fa-solid fa-shield-halved"></i></span>
                                <input type="text" class="form-control" id="otpCaptcha" name="captcha" 
                                       placeholder="Type the 5 characters above" required autocomplete="off" maxlength="6">
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" class="btn btn-submit-main btn-gradient-submit" id="btnSendOtp">
                            <span id="btnSendOtpText"><i class="fa-solid fa-paper-plane me-1"></i> Send OTP to Mobile</span>
                            <span id="btnSendOtpSpinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                        </button>
                    </form>
                </div>

                <!-- Step 2: Verify OTP View (Hidden initially) -->
                <div id="otpStepVerify" class="d-none">
                    <!-- Inline OTP Display Card (No blocking modal, No blur!) -->
                    <div class="p-3 bg-success-subtle border border-success-subtle rounded-3 mb-3 text-center shadow-sm">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-success text-white px-2 py-1"><i class="fa-solid fa-circle-check me-1"></i> OTP Sent!</span>
                            <small class="text-muted">Sent to: <strong id="sentPhoneText" class="text-dark">+91 XXXXX X1234</strong></small>
                        </div>
                        <div class="py-1">
                            <small class="text-muted d-block mb-1 form-section-subtitle">Your 6-Digit OTP Code (Auto-Filled Below):</small>
                            <div class="d-flex align-items-center justify-content-center gap-2">
                                <span class="fs-1 fw-bolder font-monospace text-success otp-code-display" id="inlineOtpValue">------</span>
                                <button type="button" class="btn btn-sm btn-success rounded-pill px-3 shadow-sm py-1 fw-bold" id="btnCopyInlineOtp">
                                    <i class="fa-regular fa-copy me-1"></i> Copy
                                </button>
                            </div>
                        </div>
                        <small class="text-success fw-bold d-block mt-1 form-field-hint">
                            <i class="fa-solid fa-arrow-down me-1"></i> Code neeche box me auto-fill kar diya gaya hai!
                        </small>
                    </div>

                    <form id="otpVerifyForm">
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="otpCodeInput" class="form-label-custom mb-0">6-Digit OTP Code</label>
                                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-2 py-0 fw-semibold btn-launch-aadhaar-pill" id="btnManualPasteOtp" title="Paste OTP from clipboard">
                                    <i class="fa-regular fa-paste me-1"></i> Paste Code
                                </button>
                            </div>
                            <div class="input-box-wrapper">
                                <input type="text" class="form-control otp-input-box text-center font-monospace fw-bold fs-4" id="otpCodeInput" name="otp" 
                                       placeholder="••••••" maxlength="6" required autocomplete="one-time-code">
                            </div>
                        </div>

                        <!-- Resend & Timer -->
                        <div class="d-flex justify-content-between align-items-center mb-3 small">
                            <span class="text-muted" id="timerNotice">Resend OTP in <strong id="countdownSec" class="text-success">60</strong>s</span>
                            <a href="javascript:void(0)" id="btnResendLink" class="text-success fw-bold d-none text-decoration-none" onclick="resendOtpCode()">Resend OTP</a>
                        </div>

                        <!-- Verify Button -->
                        <button type="submit" class="btn btn-submit-main btn-gradient-submit" id="btnVerifyOtp">
                            <span id="btnVerifyText"><i class="fa-solid fa-circle-check me-1"></i> Verify OTP & Sign In</span>
                            <span id="btnVerifySpinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                        </button>

                        <div class="text-center mt-3">
                            <a href="javascript:void(0)" onclick="backToPhoneStep()" class="text-secondary small text-decoration-none">
                                <i class="fa-solid fa-arrow-left me-1"></i> Change Mobile Number
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ==========================================
                 MODE 2: PASSWORD SIGN-IN (ALTERNATIVE)
            =========================================== -->
            <div id="passLoginSection" class="d-none">
                <form action="login.php" method="POST" id="passwordLoginForm">
                    <input type="hidden" name="password_login" value="1">

                    <!-- Email / Phone Input -->
                    <div class="mb-3">
                        <label for="email" class="form-label-custom">Email or Mobile Number</label>
                        <div class="input-box-wrapper">
                            <span class="input-icon-left"><i class="fa-solid fa-envelope"></i></span>
                            <input type="text" class="form-control" id="email" name="email" 
                                   placeholder="name@mahajankaryana.com or Mobile" required 
                                   value="<?= htmlspecialchars($_POST['email'] ?? ($_COOKIE['user_login'] ?? '')) ?>">
                        </div>
                    </div>

                    <!-- Password Input -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <label for="password" class="form-label-custom">Password</label>
                            <a href="javascript:void(0)" onclick="alert('Password reset link will be sent to your registered email/phone.')" class="text-decoration-none small text-success fw-semibold">Forgot password?</a>
                        </div>
                        <div class="input-box-wrapper">
                            <span class="input-icon-left"><i class="fa-solid fa-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password" 
                                   placeholder="Enter your password" required>
                            <button type="button" class="btn-toggle-eye" id="btnTogglePass" title="Show/Hide Password">
                                <i class="fa-solid fa-eye" id="toggleIcon"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Captcha Section -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label-custom mb-0">Security Captcha</label>
                            <span class="text-muted form-field-hint">Click code to refresh</span>
                        </div>
                        <div class="captcha-box-card mb-2">
                            <div class="captcha-img-holder" title="Click to refresh image" onclick="refreshCaptchaPass()">
                                <img src="captcha.php" alt="Captcha Code" id="captchaPassImg">
                            </div>
                            <button type="button" class="btn-captcha-reload" onclick="refreshCaptchaPass()" title="Refresh Captcha">
                                <i class="fa-solid fa-rotate-right fs-5"></i>
                            </button>
                        </div>
                        <div class="input-box-wrapper">
                            <span class="input-icon-left"><i class="fa-solid fa-shield-halved"></i></span>
                            <input type="text" class="form-control" id="captchaPass" name="captcha" 
                                   placeholder="Type the 5 characters above" required autocomplete="off" maxlength="6">
                        </div>
                    </div>

                    <!-- Remember Me Checkbox -->
                    <div class="mb-4 form-check">
                        <input type="checkbox" class="form-check-input" id="remember" name="remember" checked>
                        <label class="form-check-label small text-secondary" for="remember">Keep me signed in for 30 days</label>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-submit-main btn-gradient-submit" id="submitPassBtn">
                        <span id="btnPassText"><i class="fa-solid fa-right-to-bracket me-1"></i> Sign In with Password</span>
                        <span id="btnPassSpinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                    </button>
                </form>
            </div>

            <!-- Register Link -->
            <div class="text-center mt-4 pt-2">
                <p class="small text-secondary mb-0">
                    New to Mahajan Karyana Store? 
                    <a href="register.php" class="text-success fw-bold text-decoration-none">Create an Account</a>
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // 1. Check if user just registered successfully
    <?php if (isset($_GET['registered'])): ?>
    document.addEventListener('DOMContentLoaded', function () {
        Swal.fire({
            icon: 'success',
            title: 'You are registered successfully! 🎉',
            html: '<p class="text-secondary mb-1">Welcome to <b>Mahajan Karyana Store</b>!</p><p class="small text-muted">Please enter your Mobile Number below to sign in via OTP.</p>',
            confirmButtonText: '<i class="fa-solid fa-circle-check me-1"></i> Got It, Sign In',
            confirmButtonColor: '#16a34a'
        });
    });
    <?php endif; ?>

    // 2. Switch Login Mode (Mobile OTP vs Password)
    function switchLoginMode(mode) {
        const tabOtpBtn = document.getElementById('tabOtpBtn');
        const tabPassBtn = document.getElementById('tabPassBtn');
        const otpSection = document.getElementById('otpLoginSection');
        const passSection = document.getElementById('passLoginSection');

        if (mode === 'otp') {
            tabOtpBtn.classList.add('active');
            tabPassBtn.classList.remove('active');
            otpSection.classList.remove('d-none');
            passSection.classList.add('d-none');
        } else {
            tabPassBtn.classList.add('active');
            tabOtpBtn.classList.remove('active');
            passSection.classList.remove('d-none');
            otpSection.classList.add('d-none');
        }
    }

    // 3. Captcha Refresh Functions
    function refreshCaptchaOtp() {
        const img = document.getElementById('captchaOtpImg');
        img.src = 'captcha.php?v=' + new Date().getTime();
        document.getElementById('otpCaptcha').value = '';
        document.getElementById('otpCaptcha').focus();
    }

    function refreshCaptchaPass() {
        const img = document.getElementById('captchaPassImg');
        img.src = 'captcha.php?v=' + new Date().getTime();
        document.getElementById('captchaPass').value = '';
        document.getElementById('captchaPass').focus();
    }

    // 4. Password Visibility Toggle
    const btnTogglePass = document.getElementById('btnTogglePass');
    const passwordInput = document.getElementById('password');
    const toggleIcon = document.getElementById('toggleIcon');
    if (btnTogglePass) {
        btnTogglePass.addEventListener('click', function () {
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });
    }

    // 5. Send OTP Handler
    let countdownInterval = null;

    document.getElementById('otpRequestForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const phone = document.getElementById('otpPhone').value.trim();
        const captcha = document.getElementById('otpCaptcha').value.trim();
        const btn = document.getElementById('btnSendOtp');
        const text = document.getElementById('btnSendOtpText');
        const spinner = document.getElementById('btnSendOtpSpinner');

        if (!phone || !captcha) {
            Swal.fire({ icon: 'warning', title: 'Missing Info', text: 'Please enter both your mobile number and captcha.', confirmButtonColor: '#16a34a' });
            return;
        }

        btn.disabled = true;
        spinner.classList.remove('d-none');
        text.innerText = ' Dispatching OTP...';

        const formData = new FormData();
        formData.append('phone', phone);
        formData.append('captcha', captcha);

        fetch('send_otp.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            spinner.classList.add('d-none');
            text.innerHTML = '<i class="fa-solid fa-paper-plane me-1"></i> Send OTP to Mobile';

            if (data.status === 'success') {
                // Show verification step
                document.getElementById('sentPhoneText').innerText = data.masked_phone;
                document.getElementById('inlineOtpValue').innerText = data.otp_code;
                document.getElementById('otpStepSend').classList.add('d-none');
                document.getElementById('otpStepVerify').classList.remove('d-none');

                window.lastReceivedOtp = String(data.otp_code);

                // Auto-fill OTP directly into input field
                const otpInput = document.getElementById('otpCodeInput');
                if (otpInput) {
                    otpInput.value = data.otp_code;
                }

                startCountdownTimer(60);

                window.lastReceivedOtp = String(data.otp_code);

                // 1. Also copy to clipboard silently
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(data.otp_code).catch(() => {});
                }

                // 2. Put cursor & focus directly in the input box ("wahan click rakh diya")
                function placeCursorInOtp() {
                    const inp = document.getElementById('otpCodeInput');
                    if (inp) {
                        inp.focus();
                        const len = inp.value.length;
                        inp.setSelectionRange(len, len);
                    }
                }
                placeCursorInOtp();
                setTimeout(placeCursorInOtp, 80);
                setTimeout(placeCursorInOtp, 250);

                // 3. Show non-blocking toast (NO blur, NO modal blocking screen!)
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 3500,
                    timerProgressBar: true
                });
                Toast.fire({
                    icon: 'success',
                    title: 'OTP: ' + data.otp_code + ' Auto-Filled in Login! ✨'
                });
            } else if (data.status === 'not_found') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Number Not Registered',
                    html: `${data.message}`,
                    confirmButtonText: 'Register New Account',
                    confirmButtonColor: '#16a34a',
                    showCancelButton: true,
                    cancelButtonText: 'Try Again'
                }).then(result => {
                    if (result.isConfirmed) {
                        window.location.href = 'register.php';
                    } else {
                        refreshCaptchaOtp();
                    }
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Request Failed',
                    text: data.message,
                    confirmButtonColor: '#dc2626'
                });
                refreshCaptchaOtp();
            }
        })
        .catch(err => {
            btn.disabled = false;
            spinner.classList.add('d-none');
            text.innerHTML = '<i class="fa-solid fa-paper-plane me-1"></i> Send OTP to Mobile';
            Swal.fire({ icon: 'error', title: 'Network Error', text: 'Could not connect to OTP service. Please try again.', confirmButtonColor: '#dc2626' });
            refreshCaptchaOtp();
        });
    });

    // Inline Copy button handler on OTP display card
    const btnCopyInline = document.getElementById('btnCopyInlineOtp');
    if (btnCopyInline) {
        btnCopyInline.addEventListener('click', function () {
            const code = window.lastReceivedOtp || document.getElementById('inlineOtpValue').innerText.trim();
            if (code && code !== '------') {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(code).catch(() => {});
                }
                const inp = document.getElementById('otpCodeInput');
                if (inp) {
                    inp.value = code;
                    inp.focus();
                }
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 1800
                });
                Toast.fire({ icon: 'success', title: 'OTP Copied & Filled! ✅' });
            }
        });
    }

    // Paste button handler on OTP verify form
    const btnManualPaste = document.getElementById('btnManualPasteOtp');
    if (btnManualPaste) {
        btnManualPaste.addEventListener('click', async function () {
            let pastedText = '';
            try {
                if (navigator.clipboard && navigator.clipboard.readText) {
                    pastedText = await navigator.clipboard.readText();
                }
            } catch (err) {}

            const cleanOtp = (pastedText ? pastedText.replace(/\D/g, '').slice(0, 6) : '') || window.lastReceivedOtp || '';
            if (cleanOtp) {
                const inp = document.getElementById('otpCodeInput');
                if (inp) {
                    inp.value = cleanOtp;
                    inp.focus();
                }
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 1800,
                    timerProgressBar: false
                });
                Toast.fire({
                    icon: 'success',
                    title: 'OTP Pasted! ✅'
                });
            } else {
                Swal.fire({
                    icon: 'info',
                    title: 'Clipboard Empty',
                    text: 'Koi 6-digit OTP clipboard me nahi mila. Kripya pehle code copy karein.',
                    confirmButtonColor: '#16a34a'
                });
            }
        });
    }

    // 6. Verify OTP Handler
    document.getElementById('otpVerifyForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const otp = document.getElementById('otpCodeInput').value.trim();
        const btn = document.getElementById('btnVerifyOtp');
        const text = document.getElementById('btnVerifyText');
        const spinner = document.getElementById('btnVerifySpinner');

        if (!otp || otp.length < 6) {
            Swal.fire({ icon: 'warning', title: 'Invalid OTP', text: 'Please enter all 6 digits of the OTP code.', confirmButtonColor: '#16a34a' });
            return;
        }

        btn.disabled = true;
        spinner.classList.remove('d-none');
        text.innerText = ' Verifying...';

        const formData = new FormData();
        formData.append('otp', otp);

        fetch('verify_otp.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            spinner.classList.add('d-none');
            text.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> Verify OTP & Sign In';

            if (data.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: 'OTP Verified! 🎉',
                    text: 'Welcome back! Redirecting to Mahajan Karyana Store dashboard...',
                    showConfirmButton: false,
                    timer: 1500
                }).then(() => {
                    window.location.href = data.redirect || 'dashboard.php';
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Verification Failed',
                    text: data.message,
                    confirmButtonColor: '#dc2626'
                });
            }
        })
        .catch(err => {
            btn.disabled = false;
            spinner.classList.add('d-none');
            text.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> Verify OTP & Sign In';
            Swal.fire({ icon: 'error', title: 'Error', text: 'Could not verify OTP. Please try again.', confirmButtonColor: '#dc2626' });
        });
    });

    // 7. Timer & Resend Functions
    function startCountdownTimer(seconds) {
        clearInterval(countdownInterval);
        const timerNotice = document.getElementById('timerNotice');
        const countdownSec = document.getElementById('countdownSec');
        const btnResendLink = document.getElementById('btnResendLink');

        timerNotice.classList.remove('d-none');
        btnResendLink.classList.add('d-none');

        let remaining = seconds;
        countdownSec.innerText = remaining;

        countdownInterval = setInterval(() => {
            remaining--;
            countdownSec.innerText = remaining;
            if (remaining <= 0) {
                clearInterval(countdownInterval);
                timerNotice.classList.add('d-none');
                btnResendLink.classList.remove('d-none');
            }
        }, 1000);
    }

    function resendOtpCode() {
        backToPhoneStep();
        refreshCaptchaOtp();
        Swal.fire({ icon: 'info', title: 'Resend OTP', text: 'Please enter captcha code and click Send OTP.', confirmButtonColor: '#16a34a' });
    }

    function backToPhoneStep() {
        clearInterval(countdownInterval);
        document.getElementById('otpStepVerify').classList.add('d-none');
        document.getElementById('otpStepSend').classList.remove('d-none');
        refreshCaptchaOtp();
    }
</script>

</body>
</html>
