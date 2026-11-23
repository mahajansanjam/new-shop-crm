<?php
session_start();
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
    <title>Add New Customer | Mahajan Karyana Store</title>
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
                    <input type="text" placeholder="Search customer khata, phone...">
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill d-none d-sm-inline-flex align-items-center gap-2">
                    <span class="spinner-grow spinner-grow-sm text-success" style="width: 8px; height: 8px;"></span>
                    <span class="fw-bold small">Mahajan Karyana: OPEN 🏪</span>
                </span>

                <a href="customer.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold d-flex align-items-center gap-1">
                    <i class="fa-solid fa-users me-1"></i> View Customers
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
                        <li><a class="dropdown-item py-2" href="staff.php"><i class="fa-solid fa-users me-2 text-primary"></i> Staff Management</a></li>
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
                            <li class="breadcrumb-item"><a href="customer.php" class="text-decoration-none text-muted">Customers</a></li>
                            <li class="breadcrumb-item active text-success fw-bold" aria-current="page">Add Customer</li>
                        </ol>
                    </nav>
                    <h2 class="fw-bold text-dark mb-1">Add New Customer & Open Khata 👤</h2>
                    <p class="text-muted small mb-0">Record full customer information, delivery address, monthly ration list & credit limit.</p>
                </div>
                <div>
                    <a href="customer.php" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold">
                        <i class="fa-solid fa-arrow-left me-1"></i> Customer Directory
                    </a>
                </div>
            </div>

            <!-- Customer Registration Form -->
            <form id="addCustomerForm" autocomplete="off">
                <div class="row">
                    <!-- Left Column: Personal, Address, Preferences -->
                    <div class="col-lg-8">
                        <!-- SECTION 1: Personal Contact Details -->
                        <div class="form-section-card">
                            <div class="section-header-title">
                                <div class="section-icon-badge bg-success-subtle text-success">
                                    <i class="fa-solid fa-id-card"></i>
                                </div>
                                <div>
                                    <span>Personal & Contact Information</span>
                                    <small class="text-muted fw-normal d-block" style="font-size: 0.78rem;">Customer identification and mobile numbers</small>
                                </div>
                            </div>
                            <hr class="my-3 text-muted opacity-25">

                            <div class="row g-3">
                                <div class="col-md-7">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <label for="name" class="form-label-custom mb-0">Customer Full Name <span class="required-star">*</span></label>
                                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0 fw-bold btn-launch-aadhaar-modal" style="font-size: 0.72rem;">
                                            <i class="fa-solid fa-camera me-1"></i> Scan Aadhaar
                                        </button>
                                    </div>
                                    <div class="input-group">
                                        <select class="form-select border-end-0" style="max-width: 90px;" id="nameTitle" name="title">
                                            <option value="Sh.">Sh.</option>
                                            <option value="Smt.">Smt.</option>
                                            <option value="Mr.">Mr.</option>
                                            <option value="Mrs.">Mrs.</option>
                                            <option value="M/s">M/s</option>
                                        </select>
                                        <input type="text" class="form-control" id="name" name="name" 
                                               value="<?= htmlspecialchars($_GET['name'] ?? '') ?>"
                                               placeholder="e.g. Ramesh Kumar Mahajan" required>
                                    </div>
                                </div>

                                <div class="col-md-5">
                                    <label for="phone" class="form-label-custom">Primary Mobile Number <span class="required-star">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0 fw-semibold text-secondary">+91</span>
                                        <input type="tel" class="form-control" id="phone" name="phone" 
                                               placeholder="98765 43210" required maxlength="15">
                                    </div>
                                    <small class="text-muted" style="font-size: 0.72rem;">Used for OTP, Billing SMS & WhatsApp alerts</small>
                                </div>

                                <div class="col-md-6">
                                    <label for="alternate_phone" class="form-label-custom">Alternate / WhatsApp Number</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light text-success border-end-0"><i class="fa-brands fa-whatsapp"></i></span>
                                        <input type="tel" class="form-control" id="alternate_phone" name="alternate_phone" 
                                               placeholder="Optional family / shop phone">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label for="email" class="form-label-custom">
                                        Email Address 
                                        <span class="badge bg-success-subtle text-success fw-normal ms-1" style="font-size: 0.7rem;">Sends Mailtrap Welcome Email 📬</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light text-muted border-end-0"><i class="fa-solid fa-envelope"></i></span>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               placeholder="customer@example.com (Optional)">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SECTION 2: Address & Delivery Information -->
                        <div class="form-section-card">
                            <div class="section-header-title">
                                <div class="section-icon-badge bg-primary-subtle text-primary">
                                    <i class="fa-solid fa-location-dot"></i>
                                </div>
                                <div>
                                    <span>Delivery Address & Location</span>
                                    <small class="text-muted fw-normal d-block" style="font-size: 0.78rem;">Home delivery location & neighborhood landmark</small>
                                </div>
                            </div>
                            <hr class="my-3 text-muted opacity-25">

                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="address" class="form-label-custom">House / Shop No. & Mohalla / Street</label>
                                    <textarea class="form-control" id="address" name="address" rows="2" 
                                              placeholder="e.g. House No. 42, Main Bazar, Gali No. 3"></textarea>
                                </div>

                                <div class="col-md-5">
                                    <label for="landmark" class="form-label-custom">Landmark</label>
                                    <input type="text" class="form-control" id="landmark" name="landmark" 
                                           placeholder="e.g. Near Shiv Mandir / Old Water Tank">
                                </div>

                                <div class="col-md-4">
                                    <label for="city" class="form-label-custom">City / Town</label>
                                    <input type="text" class="form-control" id="city" name="city" 
                                           value="Local" placeholder="City or Town">
                                </div>

                                <div class="col-md-3">
                                    <label for="pincode" class="form-label-custom">Pincode</label>
                                    <input type="text" class="form-control" id="pincode" name="pincode" 
                                           placeholder="e.g. 144001" maxlength="6">
                                </div>
                            </div>
                        </div>

                        <!-- SECTION 3: Grocery & Ration Preferences -->
                        <div class="form-section-card">
                            <div class="section-header-title">
                                <div class="section-icon-badge bg-warning-subtle text-warning">
                                    <i class="fa-solid fa-basket-shopping"></i>
                                </div>
                                <div>
                                    <span>Monthly Ration & Delivery Preferences</span>
                                    <small class="text-muted fw-normal d-block" style="font-size: 0.78rem;">Family grocery requirements and scheduled delivery day</small>
                                </div>
                            </div>
                            <hr class="my-3 text-muted opacity-25">

                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="ration_preferences" class="form-label-custom">Preferred Grocery / Ration Items</label>
                                    <textarea class="form-control" id="ration_preferences" name="ration_preferences" rows="2" 
                                              placeholder="e.g. Aashirvaad Atta 10kg, Fortune Mustard Oil 5L, Basmati Rice 5kg, Tata Salt, Madhur Sugar 5kg"></textarea>
                                    <small class="text-muted" style="font-size: 0.72rem;">Helps prepare monthly ration packs in advance.</small>
                                </div>

                                <div class="col-md-6">
                                    <label for="delivery_day" class="form-label-custom">Preferred Delivery Day</label>
                                    <select class="form-select" id="delivery_day" name="delivery_day">
                                        <option value="Anytime" selected>Anytime on Order</option>
                                        <option value="1st of Every Month">1st of Every Month (Monthly Khata)</option>
                                        <option value="Every Weekend (Saturday / Sunday)">Every Weekend (Saturday / Sunday)</option>
                                        <option value="Morning Delivery (8 AM - 12 PM)">Morning Delivery (8 AM - 12 PM)</option>
                                        <option value="Evening Delivery (5 PM - 8 PM)">Evening Delivery (5 PM - 8 PM)</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label for="notes" class="form-label-custom">Special Instructions / Remarks</label>
                                    <input type="text" class="form-control" id="notes" name="notes" 
                                           placeholder="e.g. Call before coming, Key at neighbor if closed">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Khata Book & Financial Settings -->
                    <div class="col-lg-4">
                        <!-- Khata & Financial Card -->
                        <div class="form-section-card border-top border-4 border-success">
                            <div class="section-header-title">
                                <div class="section-icon-badge bg-success text-white">
                                    <i class="fa-solid fa-book-bookmark"></i>
                                </div>
                                <div>
                                    <span>Khata Book (खाता बुक)</span>
                                    <small class="text-muted fw-normal d-block" style="font-size: 0.78rem;">Credit & balance terms</small>
                                </div>
                            </div>
                            <hr class="my-3 text-muted opacity-25">

                            <!-- Khata Type -->
                            <div class="mb-3">
                                <label for="khata_type" class="form-label-custom">Khata / Account Type</label>
                                <select class="form-select fw-semibold text-dark" id="khata_type" name="khata_type">
                                    <option value="Regular Monthly" selected>📒 Regular Monthly Khata</option>
                                    <option value="Daily Cash Buyer">💵 Daily Cash Buyer (No Udhar)</option>
                                    <option value="Commercial / Wholesale">🏢 Commercial / Wholesale Buyer</option>
                                    <option value="VIP Preferred">⭐ VIP Preferred Customer</option>
                                </select>
                            </div>

                            <!-- Credit Limit -->
                            <div class="mb-3">
                                <label for="credit_limit" class="form-label-custom">Credit Limit Allowed (₹)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted">₹</span>
                                    <input type="number" step="100" class="form-control fw-bold text-dark" id="credit_limit" name="credit_limit" 
                                           value="5000.00" placeholder="5000.00">
                                </div>
                                <small class="text-muted" style="font-size: 0.72rem;">Maximum allowed pending udhar</small>
                            </div>

                            <!-- Opening Balance -->
                            <div class="mb-3">
                                <label for="opening_balance" class="form-label-custom">Opening / Previous Udhar Balance (₹)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted">₹</span>
                                    <input type="number" step="0.5" class="form-control fw-bold text-danger" id="opening_balance" name="opening_balance" 
                                           value="0.00" placeholder="0.00">
                                </div>
                                <small class="text-muted" style="font-size: 0.72rem;">Enter previous balance if transferring khata</small>
                            </div>

                            <!-- Customer Tag -->
                            <div class="mb-3">
                                <label for="customer_tag" class="form-label-custom">Customer Priority Tag</label>
                                <select class="form-select" id="customer_tag" name="customer_tag">
                                    <option value="Regular Customer" selected>🟢 Regular Customer (Family)</option>
                                    <option value="Wholesale Buyer">🔵 Wholesale / Bulk Buyer</option>
                                    <option value="Prompt Payer">⭐ Prompt Payer (Timely Settlement)</option>
                                    <option value="New Resident">🟡 New Resident / Neighborhood</option>
                                </select>
                            </div>

                            <!-- Account Status -->
                            <div class="mb-4">
                                <label for="status" class="form-label-custom">Account Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="Active" selected>Active & Approved</option>
                                    <option value="Inactive">Inactive / Suspended</option>
                                </select>
                            </div>

                            <!-- Submit Button -->
                            <button type="submit" class="btn btn-submit-main py-3 w-100" id="btnSaveCustomer" style="background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);">
                                <span id="btnSaveText"><i class="fa-solid fa-circle-check me-1"></i> Save Customer & Open Khata</span>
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

    // Customer Form Submit with Best Design SweetAlert2
    document.getElementById('addCustomerForm').addEventListener('submit', function (e) {
        e.preventDefault();

        const nameInput = document.getElementById('name').value.trim();
        const phoneInput = document.getElementById('phone').value.trim();
        const btn = document.getElementById('btnSaveCustomer');
        const text = document.getElementById('btnSaveText');
        const spinner = document.getElementById('btnSaveSpinner');

        if (!nameInput || !phoneInput) {
            Swal.fire({
                icon: 'warning',
                title: 'Missing Information',
                text: 'Please enter both Customer Name and Primary Mobile Number.',
                confirmButtonColor: '#16a34a'
            });
            return;
        }

        btn.disabled = true;
        spinner.classList.remove('d-none');
        text.innerText = ' Opening Khata & Saving...';

        const formData = new FormData(this);

        fetch('php_action_customer/createcustomer.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            spinner.classList.add('d-none');
            text.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> Save Customer & Open Khata';

            if (data.status === 'success') {
                // Email status block
                let emailBadgeHtml = '';
                if (data.email_sent) {
                    emailBadgeHtml = `
                        <div class="p-2 mt-2 bg-success-subtle text-success border border-success-subtle rounded-3 text-start small d-flex align-items-center gap-2">
                            <i class="fa-solid fa-envelope-circle-check fs-4 text-success"></i>
                            <div>
                                <strong class="d-block">Welcome Email Delivered! 📬</strong>
                                <span class="text-muted" style="font-size: 0.73rem;">Sent to <b>${data.email}</b> via Mailtrap Inbox.</span>
                            </div>
                        </div>
                    `;
                } else if (data.email_needs_config) {
                    emailBadgeHtml = `
                        <div class="p-2 mt-2 bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-3 text-start small d-flex align-items-center gap-2">
                            <i class="fa-solid fa-triangle-exclamation fs-4 text-warning"></i>
                            <div>
                                <strong class="d-block">Mailtrap Setup Pending</strong>
                                <span class="text-muted" style="font-size: 0.73rem;">Add your Mailtrap username & password in <a href="test_mail.php" target="_blank" class="text-success fw-bold">Mailtrap Settings</a>.</span>
                            </div>
                        </div>
                    `;
                } else if (data.email) {
                    emailBadgeHtml = `
                        <div class="p-2 mt-2 bg-light text-secondary border rounded-3 text-start small">
                            <i class="fa-solid fa-circle-info me-1"></i> ${data.email_message || 'Email delivery skipped.'}
                        </div>
                    `;
                }

                // Best Design SweetAlert2 Popup
                Swal.fire({
                    icon: 'success',
                    title: 'Customer Added Successfully! 🎉',
                    html: `
                        <div class="text-center">
                            <p class="text-secondary mb-2">${data.message}</p>
                            <div class="p-3 my-3 bg-light rounded-3 border text-start">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted small">Customer Code:</span>
                                    <strong class="text-success">${data.customer_code}</strong>
                                </div>
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="text-muted small">Full Name:</span>
                                    <strong class="text-dark">${data.customer_name}</strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted small">Khata Status:</span>
                                    <span class="badge bg-success-subtle text-success">Active</span>
                                </div>
                                ${emailBadgeHtml}
                            </div>
                            <small class="text-muted">What would you like to do next?</small>
                        </div>
                    `,
                    showCancelButton: true,
                    confirmButtonText: '<i class="fa-solid fa-users me-1"></i> View Customer Directory',
                    cancelButtonText: '<i class="fa-solid fa-plus me-1"></i> Add Another Customer',
                    confirmButtonColor: '#16a34a',
                    cancelButtonColor: '#0f172a',
                    allowOutsideClick: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'customer.php';
                    } else {
                        document.getElementById('addCustomerForm').reset();
                        document.getElementById('name').focus();
                    }
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Could Not Add Customer',
                    text: data.message,
                    confirmButtonColor: '#dc2626'
                });
            }
        })
        .catch(err => {
            btn.disabled = false;
            spinner.classList.add('d-none');
            text.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> Save Customer & Open Khata';
            Swal.fire({
                icon: 'error',
                title: 'Server Connection Error',
                text: 'Could not connect to the server. Please verify your connection.',
                confirmButtonColor: '#dc2626'
            });
        });
    });
</script>

<?php include_once __DIR__ . '/aadhaar_scanner_modal.php'; ?>
</body>
</html>

