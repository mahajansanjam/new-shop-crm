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

// Fetch counts
$totalCustomers = intval($conn->query("SELECT COUNT(*) AS total FROM customers")->fetch_assoc()['total'] ?? 0);
$totalUdhar = floatval($conn->query("SELECT SUM(current_balance) AS total FROM customers")->fetch_assoc()['total'] ?? 0);
$activeKhata = intval($conn->query("SELECT COUNT(*) AS total FROM customers WHERE status = 'Active'")->fetch_assoc()['total'] ?? 0);

// Search & Filter
$search = trim($_GET['search'] ?? '');
$filterType = trim($_GET['khata_type'] ?? '');

$sql = "SELECT * FROM customers WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $sql .= " AND (name LIKE ? OR phone LIKE ? OR customer_code LIKE ? OR landmark LIKE ?)";
    $searchWild = '%' . $search . '%';
    $params = array_merge($params, [$searchWild, $searchWild, $searchWild, $searchWild]);
    $types .= "ssss";
}

if (!empty($filterType)) {
    $sql .= " AND khata_type = ?";
    $params[] = $filterType;
    $types .= "s";
}

$sql .= " ORDER BY id DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$customersResult = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Directory & Khata | Mahajan Karyana Store</title>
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
                    <form action="customer.php" method="GET" class="m-0">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" name="search" placeholder="Search customer, phone, code..." value="<?= htmlspecialchars($search) ?>">
                    </form>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill d-none d-sm-inline-flex align-items-center gap-2">
                    <span class="spinner-grow spinner-grow-sm text-success" style="width: 8px; height: 8px;"></span>
                    <span class="fw-bold small">Mahajan Karyana: OPEN 🏪</span>
                </span>

                <a href="addcustomer.php" class="btn btn-success btn-sm rounded-pill px-3 fw-bold d-flex align-items-center gap-1 shadow-sm">
                    <i class="fa-solid fa-user-plus me-1"></i> Add Customer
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
            <!-- Header Title -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <h2 class="fw-bold text-dark mb-1">Customer Directory & Khata 📒</h2>
                    <p class="text-muted small mb-0">Manage customer accounts, monthly family ration profiles, delivery landmarks & credit limits.</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="addcustomer.php" class="btn btn-success rounded-pill px-3 fw-semibold shadow-sm">
                        <i class="fa-solid fa-plus me-1"></i> Add New Customer
                    </a>
                </div>
            </div>

            <!-- Metric Cards -->
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <div class="card-shop-metric border-start border-4 border-success">
                        <span class="text-secondary small fw-bold text-uppercase">Total Customers</span>
                        <h3 class="fw-bold text-dark mt-2 mb-0"><?= $totalCustomers ?> Profiles</h3>
                        <small class="text-muted">Registered neighborhood accounts</small>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card-shop-metric border-start border-4 border-primary">
                        <span class="text-secondary small fw-bold text-uppercase">Active Khata Accounts</span>
                        <h3 class="fw-bold text-dark mt-2 mb-0"><?= $activeKhata ?> Khatas</h3>
                        <small class="text-muted">Monthly billing & ration accounts</small>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card-shop-metric border-start border-4 border-warning">
                        <span class="text-secondary small fw-bold text-uppercase">Total Pending Udhar</span>
                        <h3 class="fw-bold text-dark mt-2 mb-0">₹<?= number_format($totalUdhar, 2) ?></h3>
                        <small class="text-muted">Current credit balance across all customers</small>
                    </div>
                </div>
            </div>

            <!-- Customer Search & Filter Bar -->
            <div class="dashboard-card-wrap mb-4 p-3 bg-white">
                <form action="customer.php" method="GET" class="row g-2 align-items-center">
                    <div class="col-md-6">
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                            <input type="text" name="search" class="form-control" placeholder="Search by name, phone, code, landmark..." value="<?= htmlspecialchars($search) ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <select class="form-select" name="khata_type" onchange="this.form.submit()">
                            <option value="">All Khata Types</option>
                            <option value="Regular Monthly" <?= ($filterType === 'Regular Monthly') ? 'selected' : '' ?>>Regular Monthly Khata</option>
                            <option value="Daily Cash Buyer" <?= ($filterType === 'Daily Cash Buyer') ? 'selected' : '' ?>>Daily Cash Buyer</option>
                            <option value="Commercial / Wholesale" <?= ($filterType === 'Commercial / Wholesale') ? 'selected' : '' ?>>Commercial / Wholesale</option>
                            <option value="VIP Preferred" <?= ($filterType === 'VIP Preferred') ? 'selected' : '' ?>>VIP Preferred Customer</option>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-outline-success w-100 fw-semibold">Filter</button>
                        <?php if (!empty($search) || !empty($filterType)): ?>
                            <a href="customer.php" class="btn btn-light border" title="Clear Filters"><i class="fa-solid fa-xmark"></i></a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Customer Directory Table -->
            <div class="dashboard-card-wrap">
                <div class="dashboard-card-header">
                    <div>
                        <h5 class="fw-bold text-dark mb-0">Registered Customers</h5>
                        <small class="text-muted">Showing all customer profiles</small>
                    </div>
                    <span class="badge bg-light text-dark border"><?= $customersResult->num_rows ?> Found</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-custom mb-0">
                        <thead>
                            <tr>
                                <th>Customer Details</th>
                                <th>Contact & WhatsApp</th>
                                <th>Address & Landmark</th>
                                <th>Khata Type & Limit</th>
                                <th>Current Balance</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($customersResult && $customersResult->num_rows > 0): ?>
                                <?php while ($cust = $customersResult->fetch_assoc()): ?>
                                    <tr id="row-<?= $cust['id'] ?>">
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="customer-avatar" style="background: #dcfce7; color: #15803d; width: 40px; height: 40px;">
                                                    <?= strtoupper(substr($cust['name'], 0, 1)) ?>
                                                </div>
                                                <div>
                                                    <div class="fw-bold text-dark"><?= htmlspecialchars($cust['name']) ?></div>
                                                    <span class="badge bg-light text-secondary border fw-normal" style="font-size: 0.72rem;"><?= htmlspecialchars($cust['customer_code'] ?? 'CUST-' . $cust['id']) ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark"><i class="fa-solid fa-phone text-muted me-1"></i> <?= htmlspecialchars($cust['phone']) ?></div>
                                            <?php if (!empty($cust['alternate_phone'])): ?>
                                                <small class="text-success d-block"><i class="fa-brands fa-whatsapp me-1"></i> <?= htmlspecialchars($cust['alternate_phone']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="text-dark small text-truncate" style="max-width: 200px;"><?= htmlspecialchars($cust['address'] ?: 'Local') ?></div>
                                            <?php if (!empty($cust['landmark'])): ?>
                                                <small class="text-muted"><i class="fa-solid fa-location-dot me-1"></i> <?= htmlspecialchars($cust['landmark']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($cust['khata_type']) ?></div>
                                            <small class="text-muted">Limit: ₹<?= number_format($cust['credit_limit'], 2) ?></small>
                                        </td>
                                        <td>
                                            <?php if ($cust['current_balance'] > 0): ?>
                                                <span class="badge bg-danger-subtle text-danger fs-6 fw-bold">₹<?= number_format($cust['current_balance'], 2) ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-success-subtle text-success fs-6 fw-bold">₹0.00</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($cust['status'] === 'Active'): ?>
                                                <span class="badge bg-success-subtle text-success rounded-pill px-2">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger-subtle text-danger rounded-pill px-2">Suspended</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group">
                                                <a href="https://wa.me/91<?= preg_replace('/[^0-9]/', '', $cust['alternate_phone'] ?: $cust['phone']) ?>" target="_blank" class="btn btn-sm btn-outline-success" title="WhatsApp Customer">
                                                    <i class="fa-brands fa-whatsapp"></i>
                                                </a>
                                                <a href="editcustomer.php?id=<?= $cust['id'] ?>" class="btn btn-sm btn-outline-primary" title="Edit Customer">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="confirmDeleteCustomer(<?= $cust['id'] ?>, '<?= htmlspecialchars(addslashes($cust['name'])) ?>')" title="Delete Customer">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <i class="fa-solid fa-user-slash fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                        <div class="fw-bold text-dark mb-1">No Customers Found</div>
                                        <p class="small text-muted mb-3">No customer records matching your search or filters.</p>
                                        <a href="addcustomer.php" class="btn btn-sm btn-success rounded-pill px-3">+ Add New Customer</a>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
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

    // Best Design SweetAlert2 Delete Confirmation
    function confirmDeleteCustomer(customerId, customerName) {
        Swal.fire({
            title: 'Delete Customer?',
            html: `Are you sure you want to remove <b>${customerName}</b> from Mahajan Karyana Store directory?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: '<i class="fa-solid fa-trash-can me-1"></i> Yes, Delete Account',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                // Call delete endpoint
                const formData = new FormData();
                formData.append('id', customerId);

                fetch('php_action_customer/deletecustomer.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        Swal.fire({
                            icon: 'success',
                            title: 'Customer Deleted',
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            const row = document.getElementById('row-' + customerId);
                            if (row) row.remove();
                            window.location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message,
                            confirmButtonColor: '#dc2626'
                        });
                    }
                })
                .catch(err => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Server Error',
                        text: 'Could not connect to delete customer.',
                        confirmButtonColor: '#dc2626'
                    });
                });
            }
        });
    }
</script>

</body>
</html>

