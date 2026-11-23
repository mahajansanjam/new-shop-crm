<?php
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$userName = $_SESSION['user_name'] ?? 'Store Owner';
$userRole = ucfirst($_SESSION['user_role'] ?? 'Admin');
$userEmail = $_SESSION['user_email'] ?? 'admin@mahajankaryana.com';
?>

<aside class="app-sidebar" id="appSidebar">
    <div>
        <div class="sidebar-header">
            <a href="dashboard.php" class="brand-logo-container">
                <div class="brand-icon-box" style="width: 42px; height: 42px; border-radius: 12px; background: linear-gradient(135deg, #16a34a 0%, #15803d 100%); box-shadow: 0 8px 18px -4px rgba(22, 163, 74, 0.4);">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/>
                        <line x1="3" y1="6" x2="21" y2="6"/>
                        <path d="M16 10a4 4 0 0 1-8 0"/>
                    </svg>
                </div>
                <div class="brand-name-group">
                    <h4 class="text-dark fs-5 fw-bold mb-0">Mahajan Karyana</h4>
                    <span class="text-success fw-bold" style="font-size: 0.68rem; letter-spacing: 0.05em;">KARYANA & GROCERY CRM</span>
                </div>
            </a>
        </div>

        <div class="sidebar-menu">
            <div class="sidebar-heading">Main Overview</div>
            <a href="dashboard.php" class="nav-link-custom <?= ($currentPage === 'dashboard.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-shop text-success"></i>
                <span>Store Dashboard</span>
            </a>

            <div class="sidebar-heading mt-2">Khata & Customers</div>
            <a href="customer.php" class="nav-link-custom <?= in_array($currentPage, ['customer.php', 'lead.php', 'editcustomer.php', 'editlead.php']) ? 'active' : '' ?>">
                <i class="fa-solid fa-users text-success"></i>
                <span>Customer Directory & Khata</span>
                <span class="badge bg-success-subtle text-success rounded-pill ms-auto small">Live</span>
            </a>
            <a href="addcustomer.php" class="nav-link-custom <?= in_array($currentPage, ['addcustomer.php', 'addlead.php']) ? 'active' : '' ?>">
                <i class="fa-solid fa-user-plus text-warning"></i>
                <span>Add New Customer</span>
            </a>
            <a href="verify_aadhaar.php" class="nav-link-custom <?= ($currentPage === 'verify_aadhaar.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-camera-retro text-danger"></i>
                <span>Aadhaar Live KYC</span>
                <span class="badge bg-danger text-white rounded-pill ms-auto small" style="font-size: 0.65rem;">Camera</span>
            </a>

            <div class="sidebar-heading mt-2">Ration & Stock Inventory</div>
            <a href="dashboard.php#inventory" class="nav-link-custom">
                <i class="fa-solid fa-boxes-stacked text-info"></i>
                <span>Grocery & Ration Stock</span>
            </a>
            <a href="dashboard.php#orders" class="nav-link-custom">
                <i class="fa-solid fa-receipt text-primary"></i>
                <span>Counter Bills & POS</span>
            </a>

            <div class="sidebar-heading mt-2">Team & Shop Management</div>
            <a href="staff.php" class="nav-link-custom <?= in_array($currentPage, ['staff.php', 'editstaff.php']) ? 'active' : '' ?>">
                <i class="fa-solid fa-user-group text-secondary"></i>
                <span>Staff & Delivery Boys</span>
            </a>
            <a href="addstaff.php" class="nav-link-custom <?= ($currentPage === 'addstaff.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-user-plus text-primary"></i>
                <span>Add Staff Member</span>
            </a>
            <a href="test_mail.php" class="nav-link-custom <?= ($currentPage === 'test_mail.php') ? 'active' : '' ?>">
                <i class="fa-solid fa-envelope-open-text text-info"></i>
                <span>Mailtrap Setup & Test</span>
            </a>
            <a href="dashboard.php#settings" class="nav-link-custom">
                <i class="fa-solid fa-gear text-muted"></i>
                <span>Store Settings</span>
            </a>
        </div>
    </div>

    <!-- Sidebar Bottom User Profile -->
    <div class="sidebar-footer">
        <div class="d-flex align-items-center justify-content-between p-2 rounded-3 bg-light border">
            <div class="d-flex align-items-center gap-2 overflow-hidden">
                <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold" style="width: 36px; height: 36px; flex-shrink: 0; font-size: 0.85rem;">
                    <?= strtoupper(substr($userName, 0, 1)) ?>
                </div>
                <div class="overflow-hidden">
                    <div class="fw-bold text-dark text-truncate small lh-1"><?= htmlspecialchars($userName) ?></div>
                    <span class="badge bg-success-subtle text-success p-0" style="font-size: 0.7rem;"><?= htmlspecialchars($userRole) ?></span>
                </div>
            </div>
            <a href="logout.php" class="text-secondary p-1 rounded hover-bg" title="Logout">
                <i class="fa-solid fa-right-from-bracket fs-5 text-danger"></i>
            </a>
        </div>
    </div>
</aside>
