<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/connection.php';

// Auth check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userName = $_SESSION['user_name'] ?? 'Store Owner';
$userRole = ucfirst($_SESSION['user_role'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Staff Member | Mahajan Karyana Store</title>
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
    <!-- Master Custom Stylesheet -->
    <link rel="stylesheet" href="style.css">
    <style>
        .form-section-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1.1rem;
            padding: 1.75rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.02);
            transition: all 0.2s ease;
        }
        .form-section-card:hover {
            border-color: #cbd5e1;
        }
        .section-header-title {
            font-size: 1.1rem;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 0.25rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .section-icon-badge {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
        }
        .form-control:focus, .form-select:focus {
            border-color: #16a34a !important;
            box-shadow: 0 0 0 4px rgba(22, 163, 74, 0.12) !important;
        }
        .required-star {
            color: #dc2626;
            font-weight: bold;
        }
    </style>
</head>
<body>

<div class="app-container">
    <!-- Sidebar Navigation -->
    <?php include_once __DIR__ . '/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="app-main">
        <!-- Top Navbar -->
        <header class="app-topbar">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="btn btn-light d-lg-none p-2 border" id="sidebarToggle" title="Toggle Navigation">
                    <i class="fa-solid fa-bars fs-4"></i>
                </button>
                <div class="topbar-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" placeholder="Search staff, delivery boys...">
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill d-none d-sm-inline-flex align-items-center gap-2">
                    <span class="spinner-grow spinner-grow-sm text-success" style="width: 8px; height: 8px;"></span>
                    <span class="fw-bold small">Mahajan Karyana: OPEN 🏪</span>
                </span>

                <a href="staff.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold d-flex align-items-center gap-1">
                    <i class="fa-solid fa-user-group me-1"></i> View Staff Directory
                </a>

                <div class="dropdown">
                    <button class="btn btn-light border-0 d-flex align-items-center gap-2 p-1 rounded-pill" type="button" data-bs-toggle="dropdown">
                        <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 38px; height: 38px;">
                            <?= strtoupper(substr($userName, 0, 1)) ?>
                        </div>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg rounded-3 mt-2">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-bold text-dark"><?= htmlspecialchars($userName) ?></div>
                            <small class="text-muted"><?= htmlspecialchars($_SESSION['user_email'] ?? 'owner@mahajankaryana.com') ?></small>
                        </li>
                        <li><a class="dropdown-item py-2" href="staff.php"><i class="fa-solid fa-user-group me-2 text-primary"></i> Staff Management</a></li>
                        <li><a class="dropdown-item py-2" href="dashboard.php#settings"><i class="fa-solid fa-gear me-2 text-secondary"></i> Store Settings</a></li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li><a class="dropdown-item py-2 text-danger" href="logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Log Out</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Page Body -->
        <main class="page-body-container">
            <!-- Header Title & Back Link -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-1 small">
                            <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none text-muted">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="staff.php" class="text-decoration-none text-muted">Staff</a></li>
                            <li class="breadcrumb-item active text-success fw-bold" aria-current="page">Add Staff</li>
                        </ol>
                    </nav>
                    <h2 class="fw-bold text-dark mb-1">Add New Staff Member 🤝</h2>
                    <p class="text-muted small mb-0">Register store assistants, delivery boys, counter cashiers & packing helpers.</p>
                </div>
                <div>
                    <a href="staff.php" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold">
                        <i class="fa-solid fa-arrow-left me-1"></i> Staff Directory
                    </a>
                </div>
            </div>

            <!-- Staff Registration Form -->
            <form id="addStaffForm" autocomplete="off">
                <div class="row">
                    <!-- Left Column: Personal, Contact & Job Details -->
                    <div class="col-lg-8">
                        <!-- SECTION 1: Personal & Contact Details -->
                        <div class="form-section-card">
                            <div class="section-header-title">
                                <div class="section-icon-badge bg-success-subtle text-success">
                                    <i class="fa-solid fa-id-card"></i>
                                </div>
                                <div>
                                    <span>Personal & Contact Information</span>
                                    <small class="text-muted fw-normal d-block" style="font-size: 0.78rem;">Staff identity and contact details</small>
                                </div>
                            </div>
                            <hr class="my-3 text-muted opacity-25">

                            <div class="row g-3">
                                <div class="col-md-7">
                                    <label for="name" class="form-label-custom">Full Name <span class="required-star">*</span></label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?= htmlspecialchars($_GET['name'] ?? '') ?>"
                                           placeholder="e.g. Suraj Sharma / Vikas Kumar" required>
                                </div>

                                <div class="col-md-5">
                                    <label for="phone" class="form-label-custom">Primary Mobile Number <span class="required-star">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0 fw-semibold text-secondary">+91</span>
                                        <input type="tel" class="form-control" id="phone" name="phone" 
                                               placeholder="98765 43210" required maxlength="15">
                                    </div>
                                    <small class="text-muted" style="font-size: 0.72rem;">Used for calling & delivery coordination</small>
                                </div>

                                <div class="col-md-6">
                                    <label for="alternate_phone" class="form-label-custom">Alternate / WhatsApp Number</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light text-success border-end-0"><i class="fa-brands fa-whatsapp"></i></span>
                                        <input type="tel" class="form-control" id="alternate_phone" name="alternate_phone" 
                                               placeholder="Family / WhatsApp phone">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label for="email" class="form-label-custom">Email Address</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light text-muted border-end-0"><i class="fa-solid fa-envelope"></i></span>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               placeholder="staff@mahajankaryana.com (Optional)">
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label for="address" class="form-label-custom">Residential Address / Mohalla</label>
                                    <textarea class="form-control" id="address" name="address" rows="2" 
                                              placeholder="e.g. Gali No. 2, Old City, Near Water Tank"></textarea>
                                </div>

                                <div class="col-md-6">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label for="id_proof_number" class="form-label-custom mb-0">Aadhaar Card / ID Proof</label>
                                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0 fw-bold btn-launch-aadhaar-modal" style="font-size: 0.72rem;">
                                            <i class="fa-solid fa-camera me-1"></i> Scan with Camera
                                        </button>
                                    </div>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light text-muted"><i class="fa-solid fa-id-card"></i></span>
                                        <input type="text" class="form-control" id="id_proof_number" name="id_proof_number" 
                                               value="<?= htmlspecialchars($_GET['id_proof_number'] ?? $_GET['aadhaar'] ?? '') ?>"
                                               placeholder="e.g. 1234 5678 9012 (Optional)">
                                        <button type="button" class="btn btn-danger btn-launch-aadhaar-modal" title="Scan Aadhaar Live via Camera">
                                            <i class="fa-solid fa-camera"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label for="joining_date" class="form-label-custom">Date of Joining</label>
                                    <input type="date" class="form-control" id="joining_date" name="joining_date" 
                                           value="<?= date('Y-m-d') ?>">
                                </div>
                            </div>
                        </div>

                        <!-- SECTION 2: Role & Shift Schedule -->
                        <div class="form-section-card">
                            <div class="section-header-title">
                                <div class="section-icon-badge bg-primary-subtle text-primary">
                                    <i class="fa-solid fa-business-time"></i>
                                </div>
                                <div>
                                    <span>Store Role & Work Schedule</span>
                                    <small class="text-muted fw-normal d-block" style="font-size: 0.78rem;">Job assignment and duty hours</small>
                                </div>
                            </div>
                            <hr class="my-3 text-muted opacity-25">

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="role" class="form-label-custom">Designation / Role <span class="required-star">*</span></label>
                                    <select class="form-select fw-semibold" id="role" name="role" required>
                                        <option value="Delivery Boy" selected>🛵 Delivery Boy (Home Ration Orders)</option>
                                        <option value="Store Helper / Packer">📦 Store Helper & Ration Packer</option>
                                        <option value="Counter Cashier">💵 Counter Cashier (POS & Gullak)</option>
                                        <option value="Inventory Manager">🏢 Inventory & Godown Stock Keeper</option>
                                        <option value="Store Assistant">🤝 General Store Assistant</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label for="shift_timing" class="form-label-custom">Duty Shift Timing</label>
                                    <select class="form-select" id="shift_timing" name="shift_timing">
                                        <option value="Full Day (8:00 AM - 8:00 PM)" selected>Full Day (8:00 AM - 8:00 PM)</option>
                                        <option value="Morning Shift (7:00 AM - 3:00 PM)">Morning Shift (7:00 AM - 3:00 PM)</option>
                                        <option value="Evening Shift (1:00 PM - 10:00 PM)">Evening Shift (1:00 PM - 10:00 PM)</option>
                                        <option value="Flexible / On-Call Deliveries">Flexible / On-Call Deliveries</option>
                                    </select>
                                </div>

                                <div class="col-12">
                                    <label for="notes" class="form-label-custom">Special Remarks / Emergency Contact Details</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="2" 
                                              placeholder="e.g. Has own bike for delivery, Emergency Contact: Brother (98765XXXXX)"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Salary & Account Status -->
                    <div class="col-lg-4">
                        <div class="form-section-card border-top border-4 border-success">
                            <div class="section-header-title">
                                <div class="section-icon-badge bg-success text-white">
                                    <i class="fa-solid fa-money-bill-wave"></i>
                                </div>
                                <div>
                                    <span>Salary & Status</span>
                                    <small class="text-muted fw-normal d-block" style="font-size: 0.78rem;">Payroll settings</small>
                                </div>
                            </div>
                            <hr class="my-3 text-muted opacity-25">

                            <!-- Monthly Salary -->
                            <div class="mb-3">
                                <label for="salary" class="form-label-custom">Monthly Salary (₹)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted">₹</span>
                                    <input type="number" step="100" class="form-control fw-bold text-dark" id="salary" name="salary" 
                                           value="12000.00" placeholder="12000.00" required>
                                </div>
                                <small class="text-muted" style="font-size: 0.72rem;">Fixed monthly stipend / wage</small>
                            </div>

                            <!-- Account Status -->
                            <div class="mb-4">
                                <label for="status" class="form-label-custom">Employment Status</label>
                                <select class="form-select fw-semibold" id="status" name="status">
                                    <option value="Active" selected>🟢 Active & On Duty</option>
                                    <option value="On Leave">🟡 On Leave / Temporary Away</option>
                                    <option value="Inactive">🔴 Inactive / Left Job</option>
                                </select>
                            </div>

                            <!-- Submit Button -->
                            <button type="submit" class="btn btn-submit-main py-3 w-100" id="btnSaveStaff" style="background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);">
                                <span id="btnSaveText"><i class="fa-solid fa-circle-check me-1"></i> Save Staff Member</span>
                                <span id="btnSaveSpinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
                            </button>

                            <button type="reset" class="btn btn-light w-100 mt-2 py-2 text-secondary fw-semibold border">
                                <i class="fa-solid fa-rotate-left me-1"></i> Clear Form
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </main>
    </div>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Mobile Sidebar Toggle
    const sidebarToggle = document.getElementById('sidebarToggle');
    const appSidebar = document.getElementById('appSidebar');
    if (sidebarToggle && appSidebar) {
        sidebarToggle.addEventListener('click', function () {
            appSidebar.classList.toggle('show');
        });
        document.addEventListener('click', function (e) {
            if (window.innerWidth < 992 && !appSidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                appSidebar.classList.remove('show');
            }
        });
    }

    // AJAX Submission with SweetAlert2
    document.getElementById('addStaffForm').addEventListener('submit', function (e) {
        e.preventDefault();

        const nameInput = document.getElementById('name').value.trim();
        const phoneInput = document.getElementById('phone').value.trim();
        const btn = document.getElementById('btnSaveStaff');
        const text = document.getElementById('btnSaveText');
        const spinner = document.getElementById('btnSaveSpinner');

        if (!nameInput || !phoneInput) {
            Swal.fire({
                icon: 'warning',
                title: 'Missing Information',
                text: 'Please enter both Staff Full Name and Primary Mobile Number.',
                confirmButtonColor: '#16a34a'
            });
            return;
        }

        btn.disabled = true;
        spinner.classList.remove('d-none');
        text.innerText = ' Saving Staff Member...';

        const formData = new FormData(this);

        fetch('php_action_customer/addstaff.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            spinner.classList.add('d-none');
            text.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> Save Staff Member';

            if (data.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: 'Staff Member Added! 🎉',
                    html: `
                        <div class="text-center">
                            <p class="text-secondary mb-2">${data.message}</p>
                            <div class="p-3 my-3 bg-light rounded-3 border text-start">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted small">Staff Code:</span>
                                    <strong class="text-success">${data.staff_code}</strong>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted small">Full Name:</span>
                                    <strong class="text-dark">${data.staff_name}</strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted small">Role:</span>
                                    <span class="badge bg-primary-subtle text-primary">${data.role}</span>
                                </div>
                            </div>
                            <small class="text-muted">What would you like to do next?</small>
                        </div>
                    `,
                    showCancelButton: true,
                    confirmButtonText: '<i class="fa-solid fa-user-group me-1"></i> View Staff Directory',
                    cancelButtonText: '<i class="fa-solid fa-plus me-1"></i> Add Another Staff',
                    confirmButtonColor: '#16a34a',
                    cancelButtonColor: '#0f172a',
                    allowOutsideClick: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'staff.php';
                    } else {
                        document.getElementById('addStaffForm').reset();
                        document.getElementById('name').focus();
                    }
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Could Not Add Staff',
                    text: data.message,
                    confirmButtonColor: '#dc2626'
                });
            }
        })
        .catch(err => {
            btn.disabled = false;
            spinner.classList.add('d-none');
            text.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> Save Staff Member';
            Swal.fire({
                icon: 'error',
                title: 'Server Connection Error',
                text: 'Could not connect to save staff member. Please verify your connection.',
                confirmButtonColor: '#dc2626'
            });
        });
    });
</script>

<?php include_once __DIR__ . '/aadhaar_scanner_modal.php'; ?>
</body>
</html>
