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

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header("Location: staff.php");
    exit;
}

$stmt = $conn->prepare("SELECT * FROM `staff` WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    header("Location: staff.php");
    exit;
}

$staff = $result->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Staff Member | <?= htmlspecialchars($staff['name']) ?> | Mahajan Karyana Store</title>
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
        .staff-summary-pill {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 1rem 1.25rem;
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
                    <i class="fa-solid fa-arrow-left me-1"></i> Staff Directory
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
                        <li><a class="dropdown-item py-2" href="customer.php"><i class="fa-solid fa-users me-2 text-success"></i> Customer Khata</a></li>
                        <li><a class="dropdown-item py-2" href="dashboard.php#settings"><i class="fa-solid fa-gear me-2 text-secondary"></i> Store Settings</a></li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li><a class="dropdown-item py-2 text-danger" href="logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Log Out</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Page Body -->
        <main class="page-body-container">
            <!-- Header Title & Breadcrumb -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-1 small">
                            <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none text-muted">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="staff.php" class="text-decoration-none text-muted">Staff Directory</a></li>
                            <li class="breadcrumb-item active text-success fw-bold" aria-current="page">Edit <?= htmlspecialchars($staff['staff_code']) ?></li>
                        </ol>
                    </nav>
                    <h2 class="fw-bold text-dark mb-1">Edit Staff Profile ✏️</h2>
                    <p class="text-muted small mb-0">Update personal info, salary, shift schedules & status for <strong><?= htmlspecialchars($staff['name']) ?></strong>.</p>
                </div>
                <div>
                    <a href="staff.php" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold">
                        <i class="fa-solid fa-arrow-left me-1"></i> Back to Directory
                    </a>
                </div>
            </div>

            <!-- Staff Edit Form -->
            <form id="editStaffForm" autocomplete="off">
                <!-- Hidden Staff ID -->
                <input type="hidden" name="id" value="<?= $staff['id'] ?>">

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
                                           value="<?= htmlspecialchars($staff['name']) ?>" required>
                                </div>

                                <div class="col-md-5">
                                    <label for="phone" class="form-label-custom">Primary Mobile Number <span class="required-star">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0 fw-semibold text-secondary">+91</span>
                                        <input type="tel" class="form-control" id="phone" name="phone" 
                                               value="<?= htmlspecialchars($staff['phone']) ?>" required maxlength="15">
                                    </div>
                                    <small class="text-muted" style="font-size: 0.72rem;">Used for order delivery calls</small>
                                </div>

                                <div class="col-md-6">
                                    <label for="alternate_phone" class="form-label-custom">Alternate / WhatsApp Number</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light text-success border-end-0"><i class="fa-brands fa-whatsapp"></i></span>
                                        <input type="tel" class="form-control" id="alternate_phone" name="alternate_phone" 
                                               value="<?= htmlspecialchars($staff['alternate_phone']) ?>" placeholder="Family / WhatsApp phone">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label for="email" class="form-label-custom">Email Address</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light text-muted border-end-0"><i class="fa-solid fa-envelope"></i></span>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               value="<?= htmlspecialchars($staff['email']) ?>" placeholder="staff@mahajankaryana.com (Optional)">
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label for="address" class="form-label-custom">Residential Address / Mohalla</label>
                                    <textarea class="form-control" id="address" name="address" rows="2" 
                                              placeholder="e.g. Gali No. 2, Old City, Near Water Tank"><?= htmlspecialchars($staff['address']) ?></textarea>
                                </div>

                                <div class="col-md-6">
                                    <label for="id_proof_number" class="form-label-custom">Aadhaar Card / ID Proof</label>
                                    <input type="text" class="form-control" id="id_proof_number" name="id_proof_number" 
                                           value="<?= htmlspecialchars($staff['id_proof_number']) ?>" placeholder="e.g. 1234 5678 9012 (Optional)">
                                </div>

                                <div class="col-md-6">
                                    <label for="joining_date" class="form-label-custom">Date of Joining</label>
                                    <input type="date" class="form-control" id="joining_date" name="joining_date" 
                                           value="<?= htmlspecialchars($staff['joining_date'] ?: date('Y-m-d')) ?>">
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
                                        <option value="Delivery Boy" <?= ($staff['role'] === 'Delivery Boy') ? 'selected' : '' ?>>🛵 Delivery Boy (Home Ration Orders)</option>
                                        <option value="Store Helper / Packer" <?= ($staff['role'] === 'Store Helper / Packer') ? 'selected' : '' ?>>📦 Store Helper & Ration Packer</option>
                                        <option value="Counter Cashier" <?= ($staff['role'] === 'Counter Cashier') ? 'selected' : '' ?>>💵 Counter Cashier (POS & Gullak)</option>
                                        <option value="Inventory Manager" <?= ($staff['role'] === 'Inventory Manager') ? 'selected' : '' ?>>🏢 Inventory & Godown Stock Keeper</option>
                                        <option value="Store Assistant" <?= ($staff['role'] === 'Store Assistant') ? 'selected' : '' ?>>🤝 General Store Assistant</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label for="shift_timing" class="form-label-custom">Duty Shift Timing</label>
                                    <select class="form-select" id="shift_timing" name="shift_timing">
                                        <option value="Full Day (8:00 AM - 8:00 PM)" <?= ($staff['shift_timing'] === 'Full Day (8:00 AM - 8:00 PM)') ? 'selected' : '' ?>>Full Day (8:00 AM - 8:00 PM)</option>
                                        <option value="Morning Shift (7:00 AM - 3:00 PM)" <?= ($staff['shift_timing'] === 'Morning Shift (7:00 AM - 3:00 PM)') ? 'selected' : '' ?>>Morning Shift (7:00 AM - 3:00 PM)</option>
                                        <option value="Evening Shift (1:00 PM - 10:00 PM)" <?= ($staff['shift_timing'] === 'Evening Shift (1:00 PM - 10:00 PM)') ? 'selected' : '' ?>>Evening Shift (1:00 PM - 10:00 PM)</option>
                                        <option value="Flexible / On-Call Deliveries" <?= ($staff['shift_timing'] === 'Flexible / On-Call Deliveries') ? 'selected' : '' ?>>Flexible / On-Call Deliveries</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- SECTION 3: Additional Notes -->
                        <div class="form-section-card">
                            <div class="section-header-title">
                                <div class="section-icon-badge bg-secondary-subtle text-secondary">
                                    <i class="fa-solid fa-notes-medical"></i>
                                </div>
                                <div>
                                    <span>Store Remarks & Notes</span>
                                    <small class="text-muted fw-normal d-block" style="font-size: 0.78rem;">Internal background notes</small>
                                </div>
                            </div>
                            <hr class="my-3 text-muted opacity-25">

                            <div class="mb-2">
                                <label for="notes" class="form-label-custom">Store Owner's Confidential Notes</label>
                                <textarea class="form-control" id="notes" name="notes" rows="3" 
                                          placeholder="e.g. Reliable delivery rider with own bike; trustworthy for counter cash..."><?= htmlspecialchars($staff['notes']) ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Salary, Status & Action -->
                    <div class="col-lg-4">
                        <!-- Current Staff Profile Summary -->
                        <div class="staff-summary-pill mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold fs-4" style="width: 50px; height: 50px;">
                                    <?= strtoupper(substr($staff['name'], 0, 1)) ?>
                                </div>
                                <div>
                                    <h5 class="fw-bold text-dark mb-0"><?= htmlspecialchars($staff['name']) ?></h5>
                                    <span class="badge bg-secondary-subtle text-secondary fw-semibold"><?= htmlspecialchars($staff['staff_code']) ?></span>
                                    <span class="badge bg-info-subtle text-info fw-semibold"><?= htmlspecialchars($staff['role']) ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- SECTION 4: Salary & Status Card -->
                        <div class="form-section-card">
                            <div class="section-header-title">
                                <div class="section-icon-badge bg-warning-subtle text-warning-emphasis">
                                    <i class="fa-solid fa-indian-rupee-sign"></i>
                                </div>
                                <div>
                                    <span>Salary & Status</span>
                                    <small class="text-muted fw-normal d-block" style="font-size: 0.78rem;">Payroll and duty status</small>
                                </div>
                            </div>
                            <hr class="my-3 text-muted opacity-25">

                            <div class="mb-3">
                                <label for="salary" class="form-label-custom">Monthly Fixed Salary (₹) <span class="required-star">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light fw-bold text-dark">₹</span>
                                    <input type="number" step="100" min="0" class="form-control fw-bold fs-5 text-dark" 
                                           id="salary" name="salary" value="<?= htmlspecialchars($staff['salary']) ?>" required>
                                </div>
                                <small class="text-muted" style="font-size: 0.72rem;">Fixed monthly stipend or salary</small>
                            </div>

                            <div class="mb-4">
                                <label for="status" class="form-label-custom">Employment Status <span class="required-star">*</span></label>
                                <select class="form-select fw-semibold" id="status" name="status" required>
                                    <option value="Active" <?= ($staff['status'] === 'Active') ? 'selected' : '' ?>>🟢 Active (Currently on Duty)</option>
                                    <option value="On Leave" <?= ($staff['status'] === 'On Leave') ? 'selected' : '' ?>>🟡 On Leave (Temporary)</option>
                                    <option value="Inactive" <?= ($staff['status'] === 'Inactive') ? 'selected' : '' ?>>🔴 Inactive / Left Job</option>
                                </select>
                            </div>

                            <!-- Submit Buttons -->
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-success btn-lg fw-bold rounded-pill shadow-sm py-2" id="saveStaffBtn">
                                    <i class="fa-solid fa-floppy-disk me-2"></i> Update Staff Details
                                </button>
                                <a href="staff.php" class="btn btn-light border rounded-pill py-2 text-secondary fw-semibold">
                                    Cancel & Return
                                </a>
                            </div>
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

    // Handle AJAX Submission
    const editStaffForm = document.getElementById('editStaffForm');
    const saveStaffBtn = document.getElementById('saveStaffBtn');

    editStaffForm.addEventListener('submit', function (e) {
        e.preventDefault();

        const nameVal = document.getElementById('name').value.trim();
        const phoneVal = document.getElementById('phone').value.trim();

        if (!nameVal) {
            Swal.fire({
                icon: 'warning',
                title: 'Name Required',
                text: 'Please enter the staff member\'s full name.',
                confirmButtonColor: '#16a34a'
            });
            return;
        }

        if (!phoneVal || phoneVal.length < 10) {
            Swal.fire({
                icon: 'warning',
                title: 'Valid Phone Required',
                text: 'Please enter a valid 10-digit primary mobile number.',
                confirmButtonColor: '#16a34a'
            });
            return;
        }

        // Show loading state
        saveStaffBtn.disabled = true;
        saveStaffBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Updating Staff...';

        const formData = new FormData(editStaffForm);

        fetch('php_action_customer/editstaff.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network error: ' + response.statusText);
            }
            return response.json();
        })
        .then(data => {
            saveStaffBtn.disabled = false;
            saveStaffBtn.innerHTML = '<i class="fa-solid fa-floppy-disk me-2"></i> Update Staff Details';

            if (data.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: 'Staff Updated! 🎉',
                    html: `<b>${data.message}</b><br><small class="text-muted">Redirecting to staff directory...</small>`,
                    timer: 1800,
                    showConfirmButton: false,
                    customClass: {
                        popup: 'rounded-4 shadow-lg border-0'
                    }
                }).then(() => {
                    window.location.href = 'staff.php';
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Update Failed',
                    text: data.message || 'Could not update staff member. Please check duplicate numbers.',
                    confirmButtonColor: '#dc2626'
                });
            }
        })
        .catch(error => {
            saveStaffBtn.disabled = false;
            saveStaffBtn.innerHTML = '<i class="fa-solid fa-floppy-disk me-2"></i> Update Staff Details';

            Swal.fire({
                icon: 'error',
                title: 'Server Error',
                text: 'Failed to communicate with the server. Please verify your connection.',
                confirmButtonColor: '#dc2626'
            });
        });
    });
</script>

</body>
</html>
