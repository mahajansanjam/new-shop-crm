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

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header("Location: customer.php");
    exit;
}

$stmt = $conn->prepare("SELECT * FROM customers WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    header("Location: customer.php");
    exit;
}

$customer = $result->fetch_assoc();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Customer | Mahajan Karyana Store</title>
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
                <a href="customer.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-bold">
                    <i class="fa-solid fa-arrow-left me-1"></i> Customer Directory
                </a>
            </div>
        </header>

        <!-- Page Body -->
        <main class="page-body-container">
            <!-- Header Title -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-1 small">
                            <li class="breadcrumb-item"><a href="dashboard.php" class="text-decoration-none text-muted">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="customer.php" class="text-decoration-none text-muted">Customers</a></li>
                            <li class="breadcrumb-item active text-success fw-bold">Edit Customer</li>
                        </ol>
                    </nav>
                    <h2 class="fw-bold text-dark mb-1">Edit Customer: <?= htmlspecialchars($customer['name']) ?> ✏️</h2>
                    <p class="text-muted small mb-0">Code: <strong class="text-success"><?= htmlspecialchars($customer['customer_code'] ?? 'CUST-' . $customer['id']) ?></strong></p>
                </div>
                <div>
                    <a href="customer.php" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold">
                        <i class="fa-solid fa-xmark me-1"></i> Cancel
                    </a>
                </div>
            </div>

            <!-- Customer Edit Form -->
            <form id="editCustomerForm">
                <input type="hidden" name="id" value="<?= $customer['id'] ?>">

                <div class="row">
                    <div class="col-lg-8">
                        <!-- SECTION 1: Personal Details -->
                        <div class="form-section-card">
                            <div class="section-header-title">
                                <div class="section-icon-badge bg-success-subtle text-success">
                                    <i class="fa-solid fa-id-card"></i>
                                </div>
                                <div>
                                    <span>Personal & Contact Information</span>
                                </div>
                            </div>
                            <hr class="my-3 text-muted opacity-25">

                            <div class="row g-3">
                                <div class="col-md-7">
                                    <label for="name" class="form-label-custom">Customer Full Name</label>
                                    <input type="text" class="form-control" id="name" name="name" 
                                           value="<?= htmlspecialchars($customer['name']) ?>" required>
                                </div>

                                <div class="col-md-5">
                                    <label for="phone" class="form-label-custom">Primary Mobile Number</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           value="<?= htmlspecialchars($customer['phone']) ?>" required>
                                </div>

                                <div class="col-md-6">
                                    <label for="alternate_phone" class="form-label-custom">Alternate / WhatsApp Number</label>
                                    <input type="tel" class="form-control" id="alternate_phone" name="alternate_phone" 
                                           value="<?= htmlspecialchars($customer['alternate_phone'] ?? '') ?>">
                                </div>

                                <div class="col-md-6">
                                    <label for="email" class="form-label-custom">Email Address</label>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?= htmlspecialchars($customer['email'] ?? '') ?>">
                                </div>
                            </div>
                        </div>

                        <!-- SECTION 2: Address Details -->
                        <div class="form-section-card">
                            <div class="section-header-title">
                                <div class="section-icon-badge bg-primary-subtle text-primary">
                                    <i class="fa-solid fa-location-dot"></i>
                                </div>
                                <div>
                                    <span>Delivery Address & Location</span>
                                </div>
                            </div>
                            <hr class="my-3 text-muted opacity-25">

                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="address" class="form-label-custom">House / Street / Mohalla</label>
                                    <textarea class="form-control" id="address" name="address" rows="2"><?= htmlspecialchars($customer['address'] ?? '') ?></textarea>
                                </div>

                                <div class="col-md-5">
                                    <label for="landmark" class="form-label-custom">Landmark</label>
                                    <input type="text" class="form-control" id="landmark" name="landmark" 
                                           value="<?= htmlspecialchars($customer['landmark'] ?? '') ?>">
                                </div>

                                <div class="col-md-4">
                                    <label for="city" class="form-label-custom">City / Town</label>
                                    <input type="text" class="form-control" id="city" name="city" 
                                           value="<?= htmlspecialchars($customer['city'] ?? 'Local') ?>">
                                </div>

                                <div class="col-md-3">
                                    <label for="pincode" class="form-label-custom">Pincode</label>
                                    <input type="text" class="form-control" id="pincode" name="pincode" 
                                           value="<?= htmlspecialchars($customer['pincode'] ?? '') ?>">
                                </div>
                            </div>
                        </div>

                        <!-- SECTION 3: Grocery Preferences -->
                        <div class="form-section-card">
                            <div class="section-header-title">
                                <div class="section-icon-badge bg-warning-subtle text-warning">
                                    <i class="fa-solid fa-basket-shopping"></i>
                                </div>
                                <div>
                                    <span>Ration & Delivery Preferences</span>
                                </div>
                            </div>
                            <hr class="my-3 text-muted opacity-25">

                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="ration_preferences" class="form-label-custom">Preferred Grocery / Ration Items</label>
                                    <textarea class="form-control" id="ration_preferences" name="ration_preferences" rows="2"><?= htmlspecialchars($customer['ration_preferences'] ?? '') ?></textarea>
                                </div>

                                <div class="col-md-6">
                                    <label for="delivery_day" class="form-label-custom">Preferred Delivery Day</label>
                                    <input type="text" class="form-control" id="delivery_day" name="delivery_day" 
                                           value="<?= htmlspecialchars($customer['delivery_day'] ?? 'Anytime') ?>">
                                </div>

                                <div class="col-md-6">
                                    <label for="notes" class="form-label-custom">Instructions / Notes</label>
                                    <input type="text" class="form-control" id="notes" name="notes" 
                                           value="<?= htmlspecialchars($customer['notes'] ?? '') ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Khata Settings -->
                    <div class="col-lg-4">
                        <div class="form-section-card border-top border-4 border-success">
                            <div class="section-header-title">
                                <div class="section-icon-badge bg-success text-white">
                                    <i class="fa-solid fa-book-bookmark"></i>
                                </div>
                                <div>
                                    <span>Khata Settings</span>
                                </div>
                            </div>
                            <hr class="my-3 text-muted opacity-25">

                            <div class="mb-3">
                                <label for="khata_type" class="form-label-custom">Khata Type</label>
                                <select class="form-select fw-semibold" id="khata_type" name="khata_type">
                                    <option value="Regular Monthly" <?= ($customer['khata_type'] === 'Regular Monthly') ? 'selected' : '' ?>>📒 Regular Monthly Khata</option>
                                    <option value="Daily Cash Buyer" <?= ($customer['khata_type'] === 'Daily Cash Buyer') ? 'selected' : '' ?>>💵 Daily Cash Buyer</option>
                                    <option value="Commercial / Wholesale" <?= ($customer['khata_type'] === 'Commercial / Wholesale') ? 'selected' : '' ?>>🏢 Commercial / Wholesale</option>
                                    <option value="VIP Preferred" <?= ($customer['khata_type'] === 'VIP Preferred') ? 'selected' : '' ?>>⭐ VIP Preferred</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="credit_limit" class="form-label-custom">Credit Limit (₹)</label>
                                <div class="input-group">
                                    <span class="input-group-text">₹</span>
                                    <input type="number" step="100" class="form-control fw-bold" id="credit_limit" name="credit_limit" 
                                           value="<?= $customer['credit_limit'] ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="current_balance" class="form-label-custom">Current Pending Udhar (₹)</label>
                                <div class="input-group">
                                    <span class="input-group-text">₹</span>
                                    <input type="number" step="0.5" class="form-control fw-bold text-danger" id="current_balance" name="current_balance" 
                                           value="<?= $customer['current_balance'] ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="status" class="form-label-custom">Account Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="Active" <?= ($customer['status'] === 'Active') ? 'selected' : '' ?>>Active</option>
                                    <option value="Inactive" <?= ($customer['status'] === 'Inactive') ? 'selected' : '' ?>>Suspended</option>
                                </select>
                            </div>

                            <button type="submit" class="btn btn-submit-main py-3 w-100" id="btnUpdateCustomer" style="background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);">
                                <span id="btnUpdateText"><i class="fa-solid fa-circle-check me-1"></i> Update Customer Profile</span>
                                <span id="btnUpdateSpinner" class="spinner-border spinner-border-sm d-none" role="status"></span>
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
    document.getElementById('editCustomerForm').addEventListener('submit', function (e) {
        e.preventDefault();

        const btn = document.getElementById('btnUpdateCustomer');
        const text = document.getElementById('btnUpdateText');
        const spinner = document.getElementById('btnUpdateSpinner');

        btn.disabled = true;
        spinner.classList.remove('d-none');
        text.innerText = ' Updating...';

        const formData = new FormData(this);

        fetch('php_action_customer/editcustomer.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            spinner.classList.add('d-none');
            text.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> Update Customer Profile';

            if (data.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: 'Customer Updated! 🎉',
                    text: data.message,
                    timer: 1500,
                    showConfirmButton: false
                }).then(() => {
                    window.location.href = 'customer.php';
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Update Error',
                    text: data.message,
                    confirmButtonColor: '#dc2626'
                });
            }
        })
        .catch(err => {
            btn.disabled = false;
            spinner.classList.add('d-none');
            text.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> Update Customer Profile';
            Swal.fire({
                icon: 'error',
                title: 'Server Error',
                text: 'Could not connect to update customer.',
                confirmButtonColor: '#dc2626'
            });
        });
    });
</script>

</body>
</html>

