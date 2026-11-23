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

// Ensure tables exist
$conn->query("CREATE TABLE IF NOT EXISTS `leads` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `customer_name` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `email` VARCHAR(100),
    `product_interest` VARCHAR(100),
    `expected_amount` DECIMAL(10,2) DEFAULT 0.00,
    `status` VARCHAR(50) DEFAULT 'New',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

$conn->query("CREATE TABLE IF NOT EXISTS `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_no` VARCHAR(50) NOT NULL UNIQUE,
    `customer_name` VARCHAR(100) NOT NULL,
    `items_count` INT DEFAULT 1,
    `total_amount` DECIMAL(10,2) NOT NULL,
    `payment_method` VARCHAR(50) DEFAULT 'UPI / Cash',
    `order_status` VARCHAR(50) DEFAULT 'Completed',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

$conn->query("CREATE TABLE IF NOT EXISTS `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `category` VARCHAR(50) NOT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `stock_qty` INT DEFAULT 0,
    `status` VARCHAR(50) DEFAULT 'In Stock'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// 1. Fetch Real Customer & Khata Counts
$customersCount = intval($conn->query("SELECT COUNT(*) AS count FROM `customers`")->fetch_assoc()['count'] ?? 0);
$leadsCount = intval($conn->query("SELECT COUNT(*) AS count FROM `leads`")->fetch_assoc()['count'] ?? 0);
$totalCustomers = max($customersCount, $leadsCount);
$totalLeads = $totalCustomers;

$custKhata = floatval($conn->query("SELECT SUM(current_balance) AS khata FROM `customers`")->fetch_assoc()['khata'] ?? 0);
$leadKhata = floatval($conn->query("SELECT SUM(expected_amount) AS khata FROM `leads` WHERE status != 'Completed'")->fetch_assoc()['khata'] ?? 0);
$totalKhataBalance = ($custKhata > 0) ? $custKhata : $leadKhata;

// 2. Fetch Comprehensive Sales Metrics (Kitni Sale Hui)
$todayRow = $conn->query("SELECT SUM(total_amount) AS revenue, COUNT(*) AS count FROM `orders` WHERE DATE(created_at) = CURDATE()")->fetch_assoc();
$todayRevenue = floatval($todayRow['revenue'] ?? 0);
$todayOrders = intval($todayRow['count'] ?? 0);

$yesterdayRow = $conn->query("SELECT SUM(total_amount) AS revenue, COUNT(*) AS count FROM `orders` WHERE DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)")->fetch_assoc();
$yesterdayRevenue = floatval($yesterdayRow['revenue'] ?? 0);
$yesterdayOrders = intval($yesterdayRow['count'] ?? 0);

$weekRow = $conn->query("SELECT SUM(total_amount) AS revenue, COUNT(*) AS count FROM `orders` WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)")->fetch_assoc();
$weekRevenue = floatval($weekRow['revenue'] ?? 0);
$weekOrders = intval($weekRow['count'] ?? 0);

$monthRow = $conn->query("SELECT SUM(total_amount) AS revenue, COUNT(*) AS count FROM `orders` WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())")->fetch_assoc();
$monthRevenue = floatval($monthRow['revenue'] ?? 0);
$monthOrders = intval($monthRow['count'] ?? 0);

$totalOrders = intval($conn->query("SELECT COUNT(*) AS count FROM `orders`")->fetch_assoc()['count'] ?? 0);
$totalRevenue = floatval($conn->query("SELECT SUM(total_amount) AS revenue FROM `orders`")->fetch_assoc()['revenue'] ?? 0);
$avgBillValue = ($totalOrders > 0) ? ($totalRevenue / $totalOrders) : 0;

// Percentage change vs yesterday
$salesGrowthPercent = 0;
if ($yesterdayRevenue > 0) {
    $salesGrowthPercent = round((($todayRevenue - $yesterdayRevenue) / $yesterdayRevenue) * 100, 1);
}

// 3. Rolling 7-Day Sales & Order Counts for Chart
$daysMap = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $label = ($i === 0) ? 'Today' : (($i === 1) ? 'Yesterday' : date('D, j M', strtotime("-$i days")));
    $daysMap[$d] = [
        'label' => $label,
        'sales' => 0.0,
        'orders' => 0
    ];
}

$chartQuery = $conn->query("SELECT DATE(created_at) as order_date, SUM(total_amount) as total, COUNT(*) as count FROM `orders` WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(created_at)");
if ($chartQuery) {
    while ($row = $chartQuery->fetch_assoc()) {
        $od = $row['order_date'];
        if (isset($daysMap[$od])) {
            $daysMap[$od]['sales'] = floatval($row['total']);
            $daysMap[$od]['orders'] = intval($row['count']);
        }
    }
}

$chartLabels = array_column(array_values($daysMap), 'label');
$chartSales = array_column(array_values($daysMap), 'sales');
$chartOrders = array_column(array_values($daysMap), 'orders');

// Best Day in 7 days
$maxDaySale = 0;
$bestDayName = 'Today';
foreach ($daysMap as $dInfo) {
    if ($dInfo['sales'] > $maxDaySale) {
        $maxDaySale = $dInfo['sales'];
        $bestDayName = $dInfo['label'];
    }
}

// 4. Payment Methods Distribution
$paymentQuery = $conn->query("SELECT payment_method, COUNT(*) as count, SUM(total_amount) as total FROM `orders` GROUP BY payment_method ORDER BY total DESC");
$paymentSplit = [];
if ($paymentQuery) {
    while ($pRow = $paymentQuery->fetch_assoc()) {
        $paymentSplit[] = $pRow;
    }
}

// 5. Products & Inventory Categories
$lowStockCount = intval($conn->query("SELECT COUNT(*) AS count FROM `products` WHERE stock_qty <= 10")->fetch_assoc()['count'] ?? 0);
$catQuery = $conn->query("SELECT category, COUNT(*) as count FROM products GROUP BY category");
$catLabels = [];
$catCounts = [];
if ($catQuery && $catQuery->num_rows > 0) {
    while ($row = $catQuery->fetch_assoc()) {
        $catLabels[] = $row['category'];
        $catCounts[] = intval($row['count']);
    }
}
if (empty($catLabels)) {
    $catLabels = ['Flours & Grains', 'Oils & Ghee', 'Dals & Spices', 'Beverages & Dairy'];
    $catCounts = [6, 4, 7, 5];
}

// 6. Recent Grocery Bills & POS Sales
$recentOrders = $conn->query("SELECT * FROM `orders` ORDER BY id DESC LIMIT 6");

// 7. Recent Customers & Khata
$recentCustomers = $conn->query("SELECT * FROM `customers` ORDER BY id DESC LIMIT 5");
if (!$recentCustomers || $recentCustomers->num_rows === 0) {
    $recentCustomers = $conn->query("SELECT id, customer_name AS name, phone, product_interest AS ration_preferences, expected_amount AS current_balance, status FROM `leads` ORDER BY id DESC LIMIT 5");
}

// 8. Low Stock Items
$productList = $conn->query("SELECT * FROM `products` ORDER BY stock_qty ASC LIMIT 6");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mahajan Karyana Store | Store Dashboard & Sales Analytics</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Chart.js for Store Analytics -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Master Custom Stylesheet -->
    <link rel="stylesheet" href="style.css">
    <style>
        .karyana-badge {
            background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
            color: #ffffff;
        }
        .text-karyana {
            color: #15803d !important;
        }
        .bg-karyana-subtle {
            background-color: #dcfce7 !important;
            color: #15803d !important;
        }
        .sales-highlight-row {
            padding: 0.85rem 1rem;
            border-bottom: 1px dashed #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .sales-highlight-row:last-child {
            border-bottom: none;
        }
        .sales-stat-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .metric-icon-bubble {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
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
                <!-- Mobile Sidebar Toggle Button -->
                <button type="button" class="btn btn-light d-lg-none p-2 border" id="sidebarToggle" title="Toggle Navigation">
                    <i class="fa-solid fa-bars fs-4"></i>
                </button>

                <!-- Search Input -->
                <div class="topbar-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" placeholder="Search Atta, Rice, Oil, Customer Khata...">
                </div>
            </div>

            <!-- Right Controls -->
            <div class="d-flex align-items-center gap-3">
                <!-- Karyana Store Status Badge -->
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill d-none d-sm-inline-flex align-items-center gap-2">
                    <span class="spinner-grow spinner-grow-sm text-success" style="width: 8px; height: 8px;"></span>
                    <span class="fw-bold small">Mahajan Karyana: OPEN 🏪</span>
                </span>

                <!-- Home Delivery Badge -->
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill d-none d-md-inline-flex align-items-center gap-1">
                    <i class="fa-solid fa-truck-fast"></i>
                    <span class="fw-semibold small">Free Home Delivery</span>
                </span>

                <!-- Quick Action Button -->
                <a href="addcustomer.php" class="btn btn-success btn-sm rounded-pill px-3 fw-bold d-flex align-items-center gap-1 shadow-sm">
                    <i class="fa-solid fa-user-plus"></i>
                    <span class="d-none d-md-inline">Add Customer</span>
                </a>

                <!-- User Dropdown Profile -->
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
                        <li><a class="dropdown-item py-2" href="test_mail.php"><i class="fa-solid fa-envelope me-2 text-info"></i> Mailtrap Setup</a></li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li><a class="dropdown-item py-2 text-danger" href="logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Log Out</a></li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Dashboard Page Body -->
        <main class="page-body-container">
            <!-- Welcome Header Banner -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                <div>
                    <h2 class="fw-bold text-dark mb-1">
                        Mahajan Karyana Store 🌾
                    </h2>
                    <p class="text-muted small mb-0">Daily counter sales (Gullak), ration inventory, customer khata credit & delivery tracking.</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted small"><i class="fa-solid fa-calendar-days me-1"></i> <?= date('D, d M Y') ?></span>
                    <button class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="window.location.reload();">
                        <i class="fa-solid fa-rotate-right me-1"></i> Refresh
                    </button>
                </div>
            </div>

            <!-- Karyana KPI Metric Cards Row (Real Live Data) -->
            <div class="row g-3 mb-4">
                <!-- 1. Real Today's Counter Sales (Gullak) -->
                <div class="col-xl-3 col-sm-6">
                    <div class="card-shop-metric border-start border-4 border-success p-3 bg-white rounded-3 shadow-sm">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-secondary small fw-bold text-uppercase">Today's Counter Sales</span>
                            <div class="metric-icon-bubble bg-success-subtle text-success">
                                <i class="fa-solid fa-money-bill-wave"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold text-dark mb-1">₹<?= number_format($todayRevenue, 2) ?></h3>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-success-subtle text-success rounded-pill fw-semibold">
                                <i class="fa-solid fa-receipt me-1"></i> <?= $todayOrders ?> Bills Cut
                            </span>
                            <small class="text-muted">UPI + Cash</small>
                        </div>
                    </div>
                </div>

                <!-- 2. Weekly Sales Turnover -->
                <div class="col-xl-3 col-sm-6">
                    <div class="card-shop-metric border-start border-4 border-primary p-3 bg-white rounded-3 shadow-sm">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-secondary small fw-bold text-uppercase">7-Day Sales Turnover</span>
                            <div class="metric-icon-bubble bg-primary-subtle text-primary">
                                <i class="fa-solid fa-chart-line"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold text-dark mb-1">₹<?= number_format($weekRevenue, 2) ?></h3>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-primary-subtle text-primary rounded-pill fw-semibold">
                                <i class="fa-solid fa-bag-shopping me-1"></i> <?= $weekOrders ?> Bills
                            </span>
                            <small class="text-muted">Avg ₹<?= number_format($avgBillValue, 0) ?>/bill</small>
                        </div>
                    </div>
                </div>

                <!-- 3. Customer Khata Balance (Pending Udhar) -->
                <div class="col-xl-3 col-sm-6">
                    <div class="card-shop-metric border-start border-4 border-warning p-3 bg-white rounded-3 shadow-sm">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-secondary small fw-bold text-uppercase">Customer Khata (Udhar)</span>
                            <div class="metric-icon-bubble bg-warning-subtle text-warning">
                                <i class="fa-solid fa-book-bookmark"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold text-dark mb-1">₹<?= number_format($totalKhataBalance, 2) ?></h3>
                        <div class="d-flex align-items-center gap-2">
                            <a href="customer.php" class="badge bg-warning-subtle text-warning-emphasis text-decoration-none rounded-pill fw-semibold">
                                <i class="fa-solid fa-users me-1"></i> <?= $totalCustomers ?> Customers
                            </a>
                            <small class="text-muted">Pending recovery</small>
                        </div>
                    </div>
                </div>

                <!-- 4. Ration Stock Warning Alerts -->
                <div class="col-xl-3 col-sm-6">
                    <div class="card-shop-metric border-start border-4 border-danger p-3 bg-white rounded-3 shadow-sm">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-secondary small fw-bold text-uppercase">Ration Stock Alert</span>
                            <div class="metric-icon-bubble bg-danger-subtle text-danger">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                            </div>
                        </div>
                        <h3 class="fw-bold text-dark mb-1"><?= $lowStockCount ?> Items Low</h3>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge <?= ($lowStockCount > 0) ? 'bg-danger text-white' : 'bg-success-subtle text-success' ?> rounded-pill fw-semibold">
                                <i class="<?= ($lowStockCount > 0) ? 'fa-solid fa-arrow-down' : 'fa-solid fa-check' ?> me-1"></i>
                                <?= ($lowStockCount > 0) ? 'Reorder Needed' : 'Healthy' ?>
                            </span>
                            <small class="text-muted">Items &le; 10 units</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Enhanced Sales Graph & "Kitni Sale Hui" Summary Section -->
            <div class="row g-4 mb-4">
                <!-- 1. Interactive Weekly Sales Revenue & Order Trend Chart -->
                <div class="col-lg-8">
                    <div class="dashboard-card-wrap p-4 bg-white rounded-3 shadow-sm border">
                        <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-3">
                            <div>
                                <h5 class="fw-bold text-dark mb-0">Store Sales Turnover & Daily Orders 📈</h5>
                                <p class="text-muted small mb-0">Daily counter turnover (₹) & completed grocery bills for Mahajan Karyana</p>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5 fw-bold">
                                    <i class="fa-solid fa-wallet me-1"></i> 7-Day: ₹<?= number_format($weekRevenue, 0) ?>
                                </span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1.5 fw-bold">
                                    <i class="fa-solid fa-receipt me-1"></i> <?= $weekOrders ?> Bills
                                </span>
                            </div>
                        </div>
                        <div style="height: 310px; position: relative;">
                            <canvas id="karyanaSalesChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- 2. "Kitni Sale Hui" Summary Card (Directly Alongside Graph) -->
                <div class="col-lg-4">
                    <div class="dashboard-card-wrap p-0 bg-white rounded-3 shadow-sm border overflow-hidden h-100 d-flex flex-column">
                        <div class="p-3 bg-light border-bottom d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="fw-bold text-dark mb-0">Sales Highlights & Summary 💵</h6>
                                <small class="text-muted">Total sale & counter earnings</small>
                            </div>
                            <span class="badge bg-success text-white rounded-pill px-2.5 py-1 small">Live Store</span>
                        </div>

                        <div class="p-3 flex-grow-1 d-flex flex-column justify-content-around">
                            <!-- Today's Sale -->
                            <div class="sales-highlight-row">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="sales-stat-icon bg-success-subtle text-success">
                                        <i class="fa-solid fa-sun"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark small">Today's Sales</div>
                                        <small class="text-muted"><?= $todayOrders ?> bills cut</small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold text-success fs-6">₹<?= number_format($todayRevenue, 2) ?></div>
                                    <small class="text-muted">Gullak + UPI</small>
                                </div>
                            </div>

                            <!-- Yesterday's Sale -->
                            <div class="sales-highlight-row">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="sales-stat-icon bg-secondary-subtle text-secondary">
                                        <i class="fa-solid fa-calendar-day"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark small">Yesterday's Sales</div>
                                        <small class="text-muted"><?= $yesterdayOrders ?> bills cut</small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold text-dark fs-6">₹<?= number_format($yesterdayRevenue, 2) ?></div>
                                    <small class="text-muted"><?= ($salesGrowthPercent >= 0 ? '+' : '') . $salesGrowthPercent ?>% today</small>
                                </div>
                            </div>

                            <!-- 7-Day Total Sale -->
                            <div class="sales-highlight-row">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="sales-stat-icon bg-primary-subtle text-primary">
                                        <i class="fa-solid fa-calendar-week"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark small">This Week's Turnover</div>
                                        <small class="text-muted"><?= $weekOrders ?> customer bills</small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold text-primary fs-6">₹<?= number_format($weekRevenue, 2) ?></div>
                                    <small class="text-muted">7-day gross</small>
                                </div>
                            </div>

                            <!-- This Month's Total Sale -->
                            <div class="sales-highlight-row">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="sales-stat-icon bg-warning-subtle text-warning-emphasis">
                                        <i class="fa-solid fa-coins"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark small"><?= date('F') ?> Monthly Total</div>
                                        <small class="text-muted"><?= $monthOrders ?> orders</small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold text-dark fs-6">₹<?= number_format($monthRevenue, 2) ?></div>
                                    <small class="text-muted">Monthly</small>
                                </div>
                            </div>

                            <!-- Best Sale Day & Average Bill -->
                            <div class="sales-highlight-row">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="sales-stat-icon bg-info-subtle text-info">
                                        <i class="fa-solid fa-star"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark small">Peak Day & Avg Bill</div>
                                        <small class="text-muted"><?= $bestDayName ?></small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold text-info fs-6">₹<?= number_format($maxDaySale, 0) ?> peak</div>
                                    <small class="text-muted">₹<?= number_format($avgBillValue, 0) ?> avg/bill</small>
                                </div>
                            </div>
                        </div>

                        <!-- Payment Method Split Bar -->
                        <div class="p-3 bg-light border-top">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-bold text-secondary text-uppercase" style="font-size: 0.72rem;">Payment Modes</span>
                                <span class="small text-muted" style="font-size: 0.72rem;">UPI vs Cash Gullak</span>
                            </div>
                            <div class="d-flex flex-wrap gap-1">
                                <?php if (!empty($paymentSplit)): ?>
                                    <?php foreach ($paymentSplit as $pm): ?>
                                        <span class="badge bg-white text-dark border rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                                            <i class="fa-solid fa-circle text-success me-1" style="font-size: 0.5rem;"></i>
                                            <?= htmlspecialchars($pm['payment_method']) ?>: <strong>₹<?= number_format($pm['total'], 0) ?></strong>
                                        </span>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span class="badge bg-white text-secondary border">UPI & Cash active</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Second Analytics Row: Recent POS Bills & Category Breakdown -->
            <div class="row g-4 mb-4">
                <!-- Recent Grocery Counter Bills & POS Sales -->
                <div class="col-lg-8" id="orders">
                    <div class="dashboard-card-wrap bg-white rounded-3 shadow-sm border overflow-hidden">
                        <div class="dashboard-card-header d-flex justify-content-between align-items-center p-3 border-bottom">
                            <div>
                                <h5 class="fw-bold text-dark mb-0">Recent Counter Bills & POS Sales 🧾</h5>
                                <small class="text-muted">Live grocery billing and cash receipts</small>
                            </div>
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1">
                                <i class="fa-solid fa-circle-check me-1"></i> <?= $totalOrders ?> Bills Recorded
                            </span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-custom mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Bill / Order #</th>
                                        <th>Customer</th>
                                        <th>Items</th>
                                        <th>Bill Total</th>
                                        <th>Payment Mode</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($recentOrders && $recentOrders->num_rows > 0): ?>
                                        <?php while ($ord = $recentOrders->fetch_assoc()): ?>
                                            <tr>
                                                <td>
                                                    <span class="fw-bold text-dark"><?= htmlspecialchars($ord['order_no']) ?></span>
                                                    <small class="text-muted d-block" style="font-size: 0.72rem;">
                                                        <?= date('d M, h:i A', strtotime($ord['created_at'])) ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-dark"><?= htmlspecialchars($ord['customer_name']) ?></div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-secondary border"><?= $ord['items_count'] ?> grocery items</span>
                                                </td>
                                                <td>
                                                    <span class="fw-bold text-success fs-6">₹<?= number_format($ord['total_amount'], 2) ?></span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-light text-dark border small fw-normal">
                                                        <i class="fa-solid fa-credit-card text-muted me-1"></i> <?= htmlspecialchars($ord['payment_method']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1 small">
                                                        <i class="fa-solid fa-check me-1"></i> <?= htmlspecialchars($ord['order_status']) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4 text-muted">
                                                No counter sales recorded yet.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Category Breakdown Doughnut Chart -->
                <div class="col-lg-4">
                    <div class="dashboard-card-wrap p-4 bg-white rounded-3 shadow-sm border h-100 d-flex flex-column justify-content-between">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div>
                                <h5 class="fw-bold text-dark mb-0">Ration Categories</h5>
                                <p class="text-muted small mb-0">Inventory item distribution</p>
                            </div>
                            <div class="sales-stat-icon bg-success-subtle text-success">
                                <i class="fa-solid fa-basket-shopping"></i>
                            </div>
                        </div>
                        <div style="height: 220px; position: relative;">
                            <canvas id="karyanaCategoryChart"></canvas>
                        </div>
                        <div class="mt-3 pt-2 border-top">
                            <div class="row g-1 text-center small">
                                <?php 
                                    $catColors = ['#16a34a', '#f59e0b', '#0284c7', '#8b5cf6'];
                                    foreach ($catLabels as $idx => $cLabel): 
                                        $cColor = $catColors[$idx % count($catColors)];
                                ?>
                                    <div class="col-6 text-start p-1">
                                        <span class="d-inline-block rounded-circle me-1" style="width: 8px; height: 8px; background: <?= $cColor ?>;"></span>
                                        <span class="text-dark fw-semibold" style="font-size: 0.75rem;"><?= htmlspecialchars($cLabel) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Third Row: Khata Directory & Low Stock Inventory -->
            <div class="row g-4">
                <!-- Customer Khata Inquiries -->
                <div class="col-lg-7" id="leadsSection">
                    <div class="dashboard-card-wrap bg-white rounded-3 shadow-sm border">
                        <div class="dashboard-card-header d-flex justify-content-between align-items-center p-3 border-bottom">
                            <div>
                                <h5 class="fw-bold text-dark mb-0">Customer Khata & Ration Accounts 📒</h5>
                                <small class="text-muted">Monthly ration lists & credit book entries</small>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="customer.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">View All</a>
                                <a href="addcustomer.php" class="btn btn-outline-success btn-sm rounded-pill px-3">+ Add Customer</a>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-custom mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Customer</th>
                                        <th>Ration Items / List</th>
                                        <th>Khata Balance (₹)</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($recentCustomers && $recentCustomers->num_rows > 0): ?>
                                        <?php while ($cust = $recentCustomers->fetch_assoc()): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="customer-avatar" style="background: #dcfce7; color: #15803d; width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-weight: bold;">
                                                            <?= strtoupper(substr($cust['name'] ?? ($cust['customer_name'] ?? 'C'), 0, 1)) ?>
                                                        </div>
                                                        <div>
                                                            <div class="fw-bold text-dark lh-1"><?= htmlspecialchars($cust['name'] ?? ($cust['customer_name'] ?? '')) ?></div>
                                                            <small class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($cust['phone'] ?? '') ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="fw-medium text-dark small"><?= htmlspecialchars($cust['ration_preferences'] ?? ($cust['product_interest'] ?? 'General Ration')) ?></span>
                                                </td>
                                                <td>
                                                    <span class="fw-bold text-danger">₹<?= number_format(floatval($cust['current_balance'] ?? ($cust['expected_amount'] ?? 0)), 2) ?></span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1 small">
                                                        <?= htmlspecialchars($cust['status'] ?? 'Active') ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center py-4 text-muted">
                                                No customer khata records yet.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Karyana Inventory & Low Stock Alerts -->
                <div class="col-lg-5" id="inventory">
                    <div class="dashboard-card-wrap bg-white rounded-3 shadow-sm border">
                        <div class="dashboard-card-header d-flex justify-content-between align-items-center p-3 border-bottom">
                            <div>
                                <h5 class="fw-bold text-dark mb-0">Karyana Stock & Ration</h5>
                                <small class="text-muted">Inventory tracking for grocery essentials</small>
                            </div>
                            <span class="badge bg-light text-secondary border px-2 py-1">Inventory</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-custom mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>Item Name</th>
                                        <th>Price (₹)</th>
                                        <th>Stock Left</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($productList && $productList->num_rows > 0): ?>
                                        <?php while ($prod = $productList->fetch_assoc()): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-bold text-dark small"><?= htmlspecialchars($prod['name']) ?></div>
                                                    <small class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($prod['category']) ?></small>
                                                </td>
                                                <td>
                                                    <span class="fw-bold text-dark">₹<?= number_format($prod['price'], 2) ?></span>
                                                </td>
                                                <td>
                                                    <?php if ($prod['stock_qty'] <= 10): ?>
                                                        <span class="badge bg-danger text-white rounded-pill px-2">Only <?= $prod['stock_qty'] ?> Left</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-success-subtle text-success rounded-pill px-2"><?= $prod['stock_qty'] ?> Units</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="3" class="text-center py-4 text-muted">
                                                No products found in inventory.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // 1. Mobile Sidebar Toggle Drawer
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

    // 2. Dual-Dataset Store Sales Turnover & Bills Volume Chart
    const ctxKaryana = document.getElementById('karyanaSalesChart').getContext('2d');
    
    // Create green gradient
    const greenGradient = ctxKaryana.createLinearGradient(0, 0, 0, 280);
    greenGradient.addColorStop(0, 'rgba(22, 163, 74, 0.28)');
    greenGradient.addColorStop(1, 'rgba(22, 163, 74, 0.01)');

    new Chart(ctxKaryana, {
        type: 'line',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [
                {
                    label: 'Counter Sales (₹)',
                    data: <?= json_encode($chartSales) ?>,
                    borderColor: '#16a34a',
                    backgroundColor: greenGradient,
                    fill: true,
                    tension: 0.35,
                    borderWidth: 3,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#16a34a',
                    pointBorderWidth: 2.5,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    yAxisID: 'y'
                },
                {
                    label: 'Bills Cut (Orders)',
                    data: <?= json_encode($chartOrders) ?>,
                    borderColor: '#0284c7',
                    backgroundColor: 'rgba(2, 132, 199, 0.15)',
                    borderDash: [5, 5],
                    fill: false,
                    tension: 0.3,
                    borderWidth: 2,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#0284c7',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false
            },
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: {
                        boxWidth: 12,
                        usePointStyle: true,
                        font: { family: "'Plus Jakarta Sans', sans-serif", weight: '600' }
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(15, 23, 42, 0.92)',
                    padding: 12,
                    titleFont: { size: 13, weight: '700' },
                    bodyFont: { size: 12 },
                    cornerRadius: 8,
                    callbacks: {
                        label: function(context) {
                            if (context.dataset.yAxisID === 'y') {
                                return ' 💵 Sales: ₹' + context.parsed.y.toLocaleString('en-IN', {minimumFractionDigits: 2});
                            } else {
                                return ' 🧾 Bills: ' + context.parsed.y + ' orders completed';
                            }
                        }
                    }
                }
            },
            scales: {
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    beginAtZero: true,
                    grid: { color: '#f1f5f9' },
                    ticks: {
                        callback: function(value) {
                            return '₹' + (value >= 1000 ? (value / 1000).toFixed(0) + 'k' : value);
                        },
                        font: { family: "'Plus Jakarta Sans', sans-serif" }
                    }
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    beginAtZero: true,
                    grid: { drawOnChartArea: false },
                    ticks: {
                        stepSize: 2,
                        callback: function(value) {
                            return value + ' bills';
                        },
                        font: { family: "'Plus Jakarta Sans', sans-serif" }
                    }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { family: "'Plus Jakarta Sans', sans-serif", weight: '600' } }
                }
            }
        }
    });

    // 3. Category Breakdown Doughnut Chart
    const ctxCat = document.getElementById('karyanaCategoryChart').getContext('2d');
    new Chart(ctxCat, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($catLabels) ?>,
            datasets: [{
                data: <?= json_encode($catCounts) ?>,
                backgroundColor: ['#16a34a', '#f59e0b', '#0284c7', '#8b5cf6', '#ef4444', '#64748b'],
                borderWidth: 2,
                borderColor: '#ffffff',
                hoverOffset: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '70%',
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return ' ' + context.label + ': ' + context.parsed + ' items in stock';
                        }
                    }
                }
            }
        }
    });
</script>

</body>
</html>
