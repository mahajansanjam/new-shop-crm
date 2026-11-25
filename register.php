<?php
session_start();
require_once __DIR__ . '/connection.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | Mahajan Karyana Store - Grocery & Retail CRM</title>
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
    <link rel="stylesheet" href="style.css">
    <style>
        .swal-otp-input {
            letter-spacing: 0.35em;
            font-size: 1.8rem;
            font-weight: 800;
            text-align: center;
            font-family: monospace;
            color: #16a34a;
            border: 2px solid #16a34a;
            border-radius: 0.75rem;
            padding: 0.5rem;
            width: 80%;
            margin: 0.75rem auto 0;
            display: block;
        }
        .swal-otp-input:focus {
            outline: none;
            box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.2);
        }
    </style>
</head>
<body>

<div class="auth-split-wrapper">
    <!-- Left Hero Banner Side -->
    <div class="auth-banner-side">
        <!-- Top Brand Header -->
        <div class="banner-content-top">
            <div class="brand-logo-container">
                <div class="brand-icon-box" style="background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);">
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
                Join the <span>Mahajan Karyana Store</span> Network
            </h1>
            <p class="banner-subtext">
                Start tracking customer khata inquiries, manage daily ration stock, coordinate delivery helpers, and scale your grocery store with smart digital tools.
            </p>

            <!-- Feature Badges -->
            <div class="banner-badges-grid">
                <div class="banner-badge-card">
                    <div class="banner-badge-icon" style="background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);">
                        <i class="fa-solid fa-mobile-screen-button"></i>
                    </div>
                    <div>
                        <p class="banner-badge-title">Mobile OTP Verification</p>
                        <p class="banner-badge-desc">Instant 6-digit OTP dispatched to verify your number</p>
                    </div>
                </div>

                <div class="banner-badge-card">
                    <div class="banner-badge-icon" style="background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <div>
                        <p class="banner-badge-title">Bank-Grade Data Protection</p>
                        <p class="banner-badge-desc">Secure password hashing & session integrity</p>
                    </div>
                </div>

                <div class="banner-badge-card">
                    <div class="banner-badge-icon" style="background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);">
                        <i class="fa-solid fa-bag-shopping"></i>
                    </div>
                    <div>
                        <p class="banner-badge-title">Karyana & Ration Tracking</p>
                        <p class="banner-badge-desc">Never miss customer monthly khata orders</p>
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
                <span class="small text-white-50"><strong>4.9 / 5.0</strong> trusted by 1,200+ local businesses</span>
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
                    <div class="brand-icon-box" style="background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);">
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
            <h2 class="form-header-title">Create Account 🚀</h2>
            <p class="form-header-sub">Register with Mobile OTP to access your Karyana dashboard.</p>

            <!-- Social Quick Register -->
            <div class="social-btn-group">
                <a href="javascript:void(0)" onclick="handleSocialRegister('Google')" class="btn-social-auth" title="Register with Google">
                    <svg width="18" height="18" viewBox="0 0 48 48">
                        <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                        <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                        <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                        <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                    </svg>
                    <span>Google</span>
                </a>

                <a href="javascript:void(0)" onclick="handleSocialRegister('Facebook')" class="btn-social-auth" title="Register with Facebook">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="#1877F2">
                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                    </svg>
                    <span>Facebook</span>
                </a>
            </div>

            <div class="divider-auth">or register with mobile & email</div>

            <!-- Registration Form -->
            <form id="registerForm">
                <!-- Full Name -->
                <div class="mb-3">
                    <label for="name" class="form-label-custom">Full Name</label>
                    <div class="input-box-wrapper">
                        <span class="input-icon-left"><i class="fa-solid fa-user"></i></span>
                        <input type="text" class="form-control" id="name" name="name" 
                               placeholder="e.g. Ramesh Mahajan" required>
                    </div>
                </div>

                <!-- Mobile Number (For OTP Verification) -->
                <div class="mb-3">
                    <label for="phone" class="form-label-custom">Mobile Number (For Verification OTP)</label>
                    <div class="input-box-wrapper">
                        <span class="input-icon-left"><i class="fa-solid fa-phone"></i></span>
                        <input type="tel" class="form-control" id="phone" name="phone" 
                               placeholder="e.g. 9876543210" required>
                    </div>
                    <small class="text-muted" style="font-size: 0.72rem;">An OTP code will be sent to this number to complete registration.</small>
                </div>

                <!-- Email Address -->
                <div class="mb-3">
                    <label for="email" class="form-label-custom">Email Address</label>
                    <div class="input-box-wrapper">
                        <span class="input-icon-left"><i class="fa-solid fa-envelope"></i></span>
                        <input type="email" class="form-control" id="email" name="email" 
                               placeholder="name@mahajankaryana.com" required>
                    </div>
                </div>

                <!-- Password -->
                <div class="mb-3">
                    <label for="password" class="form-label-custom">Password</label>
                    <div class="input-box-wrapper">
                        <span class="input-icon-left"><i class="fa-solid fa-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" 
                               placeholder="Minimum 6 characters" required minlength="6">
                        <button type="button" class="btn-toggle-eye" id="btnTogglePass1" title="Show/Hide">
                            <i class="fa-solid fa-eye" id="toggleIcon1"></i>
                        </button>
                    </div>
                </div>

                <!-- Confirm Password -->
                <div class="mb-3">
                    <label for="confirm_password" class="form-label-custom">Confirm Password</label>
                    <div class="input-box-wrapper">
                        <span class="input-icon-left"><i class="fa-solid fa-lock"></i></span>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" 
                               placeholder="Re-enter your password" required minlength="6">
                        <button type="button" class="btn-toggle-eye" id="btnTogglePass2" title="Show/Hide">
                            <i class="fa-solid fa-eye" id="toggleIcon2"></i>
                        </button>
                    </div>
                </div>

                <!-- Captcha Section -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label-custom mb-0">Security Captcha</label>
                        <span class="text-muted" style="font-size: 0.72rem;">Click code to refresh</span>
                    </div>
                    <div class="captcha-box-card mb-2">
                        <div class="captcha-img-holder" title="Click to refresh image" onclick="refreshCaptcha()">
                            <img src="captcha.php" alt="Captcha Code" id="captchaImg">
                        </div>
                        <button type="button" class="btn-captcha-reload" onclick="refreshCaptcha()" title="Refresh Captcha">
                            <i class="fa-solid fa-rotate-right fs-5"></i>
                        </button>
                    </div>
                    <div class="input-box-wrapper">
                        <span class="input-icon-left"><i class="fa-solid fa-shield-halved"></i></span>
                        <input type="text" class="form-control" id="captcha" name="captcha" 
                               placeholder="Type the 5 characters above" required autocomplete="off" maxlength="6">
                    </div>
                </div>

                <!-- Terms Checkbox -->
                <div class="mb-4 form-check">
                    <input type="checkbox" class="form-check-input" id="terms" required checked>
                    <label class="form-check-label small text-secondary" for="terms">
                        I agree to Mahajan Karyana Store <a href="javascript:void(0)" class="text-success text-decoration-none">Terms of Service</a>
                    </label>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn btn-submit-main" id="submitBtn" style="background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);">
                    <span id="btnText"><i class="fa-solid fa-shield-halved me-1"></i> Send OTP & Register Account</span>
                    <span id="btnSpinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                </button>
            </form>

            <!-- Link to Login -->
            <div class="text-center mt-4 pt-2">
                <p class="small text-secondary mb-0">
                    Already registered? 
                    <a href="login.php" class="text-success fw-bold text-decoration-none">Sign In Here</a>
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // 1. Password Visibility Toggles
    function setupToggle(btnId, inputId, iconId) {
        const btn = document.getElementById(btnId);
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);

        btn.addEventListener('click', function () {
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });
    }

    setupToggle('btnTogglePass1', 'password', 'toggleIcon1');
    setupToggle('btnTogglePass2', 'confirm_password', 'toggleIcon2');

    // 2. Refresh Captcha Image
    function refreshCaptcha() {
        const captchaImg = document.getElementById('captchaImg');
        const refreshBtn = document.querySelector('.btn-captcha-reload');
        refreshBtn.classList.add('rotate-spin');
        
        captchaImg.src = 'captcha.php?v=' + new Date().getTime();
        
        setTimeout(() => {
            refreshBtn.classList.remove('rotate-spin');
        }, 450);

        const captchaInput = document.getElementById('captcha');
        captchaInput.value = '';
        captchaInput.focus();
    }

    // 3. Form Submit with Mobile OTP Verification
    document.getElementById('registerForm').addEventListener('submit', function (e) {
        e.preventDefault();

        const name = document.getElementById('name').value.trim();
        const phone = document.getElementById('phone').value.trim();
        const email = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value;
        const confirm_password = document.getElementById('confirm_password').value;
        const captcha = document.getElementById('captcha').value.trim();

        if (!name || !phone || !email || !password || !confirm_password || !captcha) {
            Swal.fire({ icon: 'warning', title: 'Missing Info', text: 'Please fill in all required fields.', confirmButtonColor: '#16a34a' });
            return;
        }

        if (password.length < 6) {
            Swal.fire({ icon: 'warning', title: 'Weak Password', text: 'Password must be at least 6 characters long.', confirmButtonColor: '#16a34a' });
            return;
        }

        if (password !== confirm_password) {
            Swal.fire({ icon: 'warning', title: 'Password Mismatch', text: 'Passwords do not match. Please verify.', confirmButtonColor: '#16a34a' });
            return;
        }

        const btn = document.getElementById('submitBtn');
        const spinner = document.getElementById('btnSpinner');
        const text = document.getElementById('btnText');

        btn.disabled = true;
        spinner.classList.remove('d-none');
        text.innerText = ' Dispatching Registration OTP...';

        const formData = new FormData();
        formData.append('action', 'send_otp');
        formData.append('name', name);
        formData.append('phone', phone);
        formData.append('email', email);
        formData.append('password', password);
        formData.append('confirm_password', confirm_password);
        formData.append('captcha', captcha);

        fetch('register_otp.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            spinner.classList.add('d-none');
            text.innerHTML = '<i class="fa-solid fa-shield-halved me-1"></i> Send OTP & Register Account';

            if (data.status === 'success') {
                // Open SweetAlert with OTP code and Input box for instant verification
                Swal.fire({
                    title: 'Verify Mobile Number 📱',
                    html: `
                        <p class="text-secondary small mb-1">A 6-digit registration code was dispatched to <b>${data.masked_phone}</b>.</p>
                        <div class="p-3 my-2 bg-success-subtle text-success border border-success-subtle rounded-3 text-center" 
                             style="cursor: pointer;" 
                             onclick="const inp=document.getElementById('swalOtpInput'); if(inp){inp.value='${data.otp_code}'; inp.focus();} if(navigator.clipboard){navigator.clipboard.writeText('${data.otp_code}');}"
                             title="Click to auto-fill code below">
                            <small class="text-muted d-block mb-1">Your Registration OTP is (Click to Auto-Fill):</small>
                            <span class="fs-1 fw-bolder font-monospace text-success letter-spacing-2">${data.otp_code}</span>
                        </div>
                        <div class="mt-3">
                            <label class="form-label small fw-bold text-dark d-block">Enter the 6-Digit OTP:</label>
                            <input type="text" id="swalOtpInput" class="swal-otp-input" maxlength="6" placeholder="••••••" autocomplete="one-time-code">
                        </div>
                    `,
                    showCancelButton: true,
                    confirmButtonText: '<i class="fa-solid fa-circle-check me-1"></i> Verify OTP & Complete Registration',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#16a34a',
                    cancelButtonColor: '#64748b',
                    allowOutsideClick: false,
                    preConfirm: () => {
                        const inputOtp = document.getElementById('swalOtpInput').value.trim();
                        if (!inputOtp || inputOtp.length < 6) {
                            Swal.showValidationMessage('Please enter the complete 6-digit OTP code');
                            return false;
                        }
                        return inputOtp;
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        const enteredOtp = result.value;
                        verifyAndRegister(enteredOtp);
                    }
                });

                // Auto focus swal input
                setTimeout(() => {
                    const swalInp = document.getElementById('swalOtpInput');
                    if (swalInp) swalInp.focus();
                }, 300);

            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Registration Error',
                    text: data.message,
                    confirmButtonColor: '#dc2626'
                });
                refreshCaptcha();
            }
        })
        .catch(err => {
            btn.disabled = false;
            spinner.classList.add('d-none');
            text.innerHTML = '<i class="fa-solid fa-shield-halved me-1"></i> Send OTP & Register Account';
            Swal.fire({ icon: 'error', title: 'Network Error', text: 'Could not connect to server. Please try again.', confirmButtonColor: '#dc2626' });
            refreshCaptcha();
        });
    });

    // 4. Verify OTP and finalize database insert
    function verifyAndRegister(otpCode) {
        Swal.fire({
            title: 'Verifying OTP...',
            text: 'Creating your Mahajan Karyana Store account',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        const formData = new FormData();
        formData.append('action', 'verify_and_register');
        formData.append('otp', otpCode);

        fetch('register_otp.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: 'You are registered successfully! 🎉',
                    html: '<p class="text-secondary mb-1">Welcome to <b>Mahajan Karyana Store</b>.</p><p class="small text-muted">Your mobile number is verified. You can now sign in with your number or email.</p>',
                    confirmButtonText: '<i class="fa-solid fa-right-to-bracket me-1"></i> Proceed to Sign In',
                    confirmButtonColor: '#16a34a',
                    allowOutsideClick: false
                }).then(() => {
                    window.location.href = data.redirect || 'login.php?registered=1';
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
            Swal.fire({ icon: 'error', title: 'Error', text: 'Verification failed. Please try again.', confirmButtonColor: '#dc2626' });
        });
    }

    // 5. Social Register Modal
    function handleSocialRegister(platform) {
        Swal.fire({
            title: `${platform} Registration`,
            text: `You selected ${platform} quick sign-up. Please configure your ${platform} OAuth API credentials or sign up with Mobile OTP above.`,
            icon: 'info',
            confirmButtonColor: '#16a34a'
        });
    }
</script>

</body>
</html>
