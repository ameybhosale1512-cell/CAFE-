<?php
// Timeout Cafe Management System - Admin Panel
session_start();

// Check if logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

require_once 'config.php';

// Handle AJAX requests
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    switch ($_GET['action']) {
        case 'get_menu':
            $type = $_GET['type'] ?? null;
            if ($type && $type !== 'all') {
                $stmt = $pdo->prepare("SELECT * FROM menu_items WHERE type = ? AND available = 1 ORDER BY name");
                $stmt->execute([$type]);
            } else {
                $stmt = $pdo->query("SELECT * FROM menu_items WHERE available = 1 ORDER BY type, name");
            }
            echo json_encode($stmt->fetchAll());
            exit;
            
        case 'get_employees':
            $stmt = $pdo->query("SELECT * FROM employees WHERE status = 'active' ORDER BY name");
            echo json_encode($stmt->fetchAll());
            exit;
            
        case 'add_employee':
            $data = json_decode(file_get_contents('php://input'), true);
            $stmt = $pdo->prepare("INSERT INTO employees (name, role, shift_start, shift_end, salary, phone) VALUES (?, ?, ?, ?, ?, ?)");
            $result = $stmt->execute([$data['name'], $data['role'], $data['shift_start'], $data['shift_end'], $data['salary'], $data['phone']]);
            echo json_encode(['success' => $result]);
            exit;
            
        case 'remove_employee':
            $data = json_decode(file_get_contents('php://input'), true);
            $stmt = $pdo->prepare("UPDATE employees SET status = 'inactive' WHERE id = ?");
            $result = $stmt->execute([$data['id']]);
            echo json_encode(['success' => $result]);
            exit;
            
        case 'get_orders':
            $status = $_GET['status'] ?? 'all';
            if ($status && $status !== 'all') {
                $stmt = $pdo->prepare("
                    SELECT o.*, c.name as customer_name, e.name as employee_name 
                    FROM orders o 
                    LEFT JOIN customers c ON o.customer_id = c.id 
                    LEFT JOIN employees e ON o.employee_id = e.id 
                    WHERE o.status = ?
                    ORDER BY o.order_date DESC LIMIT 50
                ");
                $stmt->execute([$status]);
            } else {
                $stmt = $pdo->query("
                    SELECT o.*, c.name as customer_name, e.name as employee_name 
                    FROM orders o 
                    LEFT JOIN customers c ON o.customer_id = c.id 
                    LEFT JOIN employees e ON o.employee_id = e.id 
                    ORDER BY o.order_date DESC LIMIT 50
                ");
            }
            echo json_encode($stmt->fetchAll());
            exit;
            
        case 'create_order':
            $data = json_decode(file_get_contents('php://input'), true);
            
            try {
                // Validate required fields
                if (empty($data['customer_name']) || empty($data['employee_id']) || empty($data['items'])) {
                    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
                    exit;
                }
                
                // Insert customer
                $stmt = $pdo->prepare("INSERT INTO customers (name, phone, email) VALUES (?, ?, ?)");
                $stmt->execute([$data['customer_name'], $data['customer_phone'] ?? '', $data['customer_email'] ?? '']);
                $customer_id = $pdo->lastInsertId();
                
                // Calculate total
                $total = 0;
                foreach ($data['items'] as $item) {
                    $total += $item['quantity'] * $item['price'];
                }
                
                // Add tax (5%)
                $tax = $total * 0.05;
                $total_with_tax = $total + $tax;
                
                // Check if table_number column exists
                try {
                    $stmt = $pdo->query("SHOW COLUMNS FROM orders LIKE 'table_number'");
                    $hasTableNumber = $stmt->rowCount() > 0;
                } catch (Exception $e) {
                    $hasTableNumber = false;
                }
                
                // Insert order (with or without table number based on column existence)
                if ($hasTableNumber) {
                    $table_number = $data['table_number'] ?? null;
                    $stmt = $pdo->prepare("INSERT INTO orders (customer_id, employee_id, total_amount, payment_method, table_number) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$customer_id, $data['employee_id'], $total_with_tax, $data['payment_method'] ?? 'cash', $table_number]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO orders (customer_id, employee_id, total_amount, payment_method) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$customer_id, $data['employee_id'], $total_with_tax, $data['payment_method'] ?? 'cash']);
                }
                $order_id = $pdo->lastInsertId();
                
                // Insert order details
                foreach ($data['items'] as $item) {
                    $stmt = $pdo->prepare("INSERT INTO order_details (order_id, menu_item_id, quantity, price) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$order_id, $item['menu_item_id'], $item['quantity'], $item['price']]);
                }
                
                echo json_encode(['success' => true, 'order_id' => $order_id]);
            } catch (Exception $e) {
                echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            }
            exit;
            
        case 'get_inventory':
            $stmt = $pdo->query("SELECT * FROM inventory ORDER BY name");
            echo json_encode($stmt->fetchAll());
            exit;
            
        case 'update_inventory':
            $data = json_decode(file_get_contents('php://input'), true);
            $stmt = $pdo->prepare("UPDATE inventory SET current_quantity = ? WHERE id = ?");
            $result = $stmt->execute([$data['quantity'], $data['id']]);
            echo json_encode(['success' => $result]);
            exit;
            
        case 'get_stats':
            $today = date('Y-m-d');
            $lastMonth = date('Y-m-d', strtotime('-30 days'));
            
            // Total sales today
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE DATE(order_date) = ?");
            $stmt->execute([$today]);
            $todaySales = $stmt->fetch()['total'];
            
            // Daily orders
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE DATE(order_date) = ?");
            $stmt->execute([$today]);
            $dailyOrders = $stmt->fetch()['count'];
            
            // Menu items count
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM menu_items WHERE available = 1");
            $menuItems = $stmt->fetch()['count'];
            
            // Active staff count
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM employees WHERE status = 'active'");
            $staffCount = $stmt->fetch()['count'];
            
            // Get percentages from last month
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE DATE(order_date) BETWEEN ? AND ?");
            $stmt->execute([$lastMonth, date('Y-m-d', strtotime('-1 day'))]);
            $lastMonthSales = $stmt->fetch()['total'];
            $salesChange = $lastMonthSales > 0 ? round((($todaySales - $lastMonthSales) / $lastMonthSales) * 100) : 0;
            
            echo json_encode([
                'total_sales' => $todaySales,
                'daily_orders' => $dailyOrders,
                'staff_count' => $staffCount,
                'sales_change' => $salesChange
            ]);
            exit;
            
        case 'get_orders':
            $stmt = $pdo->query("
                SELECT o.*, c.name as customer_name 
                FROM orders o 
                LEFT JOIN customers c ON o.customer_id = c.id 
                ORDER BY o.order_date DESC LIMIT 20
            ");
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Fetch items for each order
            foreach ($orders as $key => &$order) {
                $itemStmt = $pdo->prepare("
                    SELECT od.quantity, mi.name 
                    FROM order_details od 
                    JOIN menu_items mi ON od.menu_item_id = mi.id 
                    WHERE od.order_id = ?
                ");
                $itemStmt->execute([$order['id']]);
                $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Format items as a string
                if (count($items) > 0) {
                    $itemNames = array_map(function($item) {
                        return $item['quantity'] > 1 ? $item['name'] . ' (x' . $item['quantity'] . ')' : $item['name'];
                    }, $items);
                    $orders[$key]['items'] = implode(', ', $itemNames);
                } else {
                    $orders[$key]['items'] = 'No items';
                }
            }
            unset($order); // Break the reference
            
            echo json_encode($orders);
            exit;
            
        case 'get_staff_stats':
            $today = date('Y-m-d');
            
            // Total staff
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM employees WHERE status = 'active'");
            $total = $stmt->fetch()['count'];
            
            // Active today (simplified - all active staff)
            $activeToday = $total;
            
            // Count by role
            $stmt = $pdo->query("SELECT role, COUNT(*) as count FROM employees WHERE status = 'active' GROUP BY role");
            $roles = $stmt->fetchAll();
            $roleStats = [];
            foreach ($roles as $role) {
                $roleStats[$role['role']] = $role['count'];
            }
            
            echo json_encode([
                'total' => $total,
                'active_today' => $activeToday,
                'on_break' => 0, // Placeholder
                'baristas' => $roleStats['Barista'] ?? 0
            ]);
            exit;
            
        case 'update_order_status':
            $data = json_decode(file_get_contents('php://input'), true);
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $result = $stmt->execute([$data['status'], $data['id']]);
            echo json_encode(['success' => $result]);
            exit;
            
        case 'test_items':
            // Test endpoint to check order items
            $orderId = $_GET['order_id'] ?? 1;
            $stmt = $pdo->prepare("
                SELECT od.*, mi.name 
                FROM order_details od 
                JOIN menu_items mi ON od.menu_item_id = mi.id 
                WHERE od.order_id = ?
            ");
            $stmt->execute([$orderId]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode([
                'order_id' => $orderId,
                'items_count' => count($items),
                'items' => $items
            ]);
            exit;
            
        case 'get_report_data':
            // Get total revenue
            $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE MONTH(order_date) = MONTH(CURRENT_DATE)");
            $revenue = $stmt->fetch()['total'];
            
            // Get best selling items
            $stmt = $pdo->query("
                SELECT mi.name, SUM(od.quantity) as total_sold 
                FROM order_details od 
                JOIN menu_items mi ON od.menu_item_id = mi.id 
                GROUP BY mi.id 
                ORDER BY total_sold DESC 
                LIMIT 5
            ");
            $bestSelling = $stmt->fetchAll();
            
            // Get sales summary
            $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE DATE(order_date) = CURDATE()");
            $dailyTotal = $stmt->fetch()['total'];
            
            $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE WEEK(order_date) = WEEK(CURRENT_DATE)");
            $weeklyTotal = $stmt->fetch()['total'];
            
            $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE MONTH(order_date) = MONTH(CURRENT_DATE)");
            $monthlyTotal = $stmt->fetch()['total'];
            
            echo json_encode([
                'revenue' => $revenue,
                'bestSelling' => $bestSelling,
                'dailyTotal' => $dailyTotal,
                'weeklyTotal' => $weeklyTotal,
                'monthlyTotal' => $monthlyTotal
            ]);
            exit;
            
        case 'logout':
            session_destroy();
            echo json_encode(['success' => true]);
            exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Timeout Cafe - Management System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <p class="sidebar-title">Management</p>
        </div>
        
        <nav class="sidebar-nav">
            <a href="#" class="sidebar-link active" onclick="showPage('dashboard')">
                <i class="fas fa-th-large"></i>
                <span>Dashboard</span>
            </a>
            <a href="#" class="sidebar-link" onclick="showPage('menu')">
                <i class="fas fa-utensils"></i>
                <span>Menu</span>
            </a>
            <a href="#" class="sidebar-link" onclick="showPage('orders')">
                <i class="fas fa-shopping-cart"></i>
                <span>Orders</span>
            </a>
            <a href="#" class="sidebar-link" onclick="showPage('staff')">
                <i class="fas fa-users"></i>
                <span>Staff</span>
            </a>
            <a href="#" class="sidebar-link" onclick="showPage('reports')">
                <i class="fas fa-chart-bar"></i>
                <span>Reports</span>
            </a>
        </nav>
        
        <div class="sidebar-footer">
            <a href="#" class="sidebar-link logout-link" onclick="logout()">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Top Bar -->
        <div class="top-bar">
            <button class="menu-toggle" onclick="toggleSidebar()">
                <i class="fas fa-bars"></i>
            </button>
            <div class="top-bar-brand">
                <i class="fas fa-coffee"></i>
                <span>Timeout Cafe</span>
            </div>
        </div>
        <!-- Dashboard Page -->
        <div id="dashboard-page" class="page active">
            <div class="page-header">
                <h1>Dashboard</h1>
                <p>Welcome back! Here's what's happening at your cafe today.</p>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-label">Total Sales</span>
                        <i class="fas fa-rupee-sign stat-icon-small"></i>
                    </div>
                    <div class="stat-value">₹<span id="total-sales">0</span></div>
                    <div class="stat-footer">
                        <span class="stat-change positive"><i class="fas fa-arrow-up"></i> <span id="sales-change">12</span>% from last month</span>
                        <p class="stat-desc">Today's revenue</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-label">Daily Orders</span>
                        <i class="fas fa-shopping-cart stat-icon-small"></i>
                    </div>
                    <div class="stat-value"><span id="daily-orders">0</span></div>
                    <div class="stat-footer">
                        <span class="stat-change positive"><i class="fas fa-arrow-up"></i> 8% from last month</span>
                        <p class="stat-desc">Orders processed</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-label">Menu Items</span>
                        <i class="fas fa-coffee stat-icon-small"></i>
                    </div>
                    <div class="stat-value"><span id="menu-items">25</span></div>
                    <div class="stat-footer">
                        <span class="stat-change positive"><i class="fas fa-arrow-up"></i> 3% from last month</span>
                        <p class="stat-desc">Active items</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-label">Staff Count</span>
                        <i class="fas fa-users stat-icon-small"></i>
                    </div>
                    <div class="stat-value"><span id="staff-count">3</span></div>
                    <div class="stat-footer">
                        <span class="stat-change negative"><i class="fas fa-arrow-down"></i> 2% from last month</span>
                        <p class="stat-desc">Active staff</p>
                    </div>
                </div>
            </div>

            <div class="dashboard-grid">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-shopping-cart"></i> Recent Orders</h3>
                    </div>
                    <div class="card-body" id="recent-orders-list">
                        <!-- Recent orders will load here -->
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-bell"></i> Notifications</h3>
                    </div>
                    <div class="card-body">
                        <div class="notification-item warning">
                            <span class="notification-badge">WARNING</span>
                            <p>Low stock: Colombian Coffee Beans</p>
                        </div>
                        <div class="notification-item info">
                            <span class="notification-badge">INFO</span>
                            <p>New order from table 5</p>
                        </div>
                        <div class="notification-item info">
                            <span class="notification-badge">INFO</span>
                            <p>Staff check-in: Maria Santos</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Menu Page -->
        <div id="menu-page" class="page">
            <div class="page-header">
                <div>
                    <h1>Menu Management</h1>
                    <p>Manage your cafe's menu items and pricing</p>
                </div>
            </div>

            <div class="card">
                <div class="menu-toolbar">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Search menu items..." id="menu-search" onkeyup="searchMenu()">
                    </div>
                    <div class="filter-dropdown">
                        <i class="fas fa-filter"></i>
                        <select id="category-filter" onchange="filterMenu(this.value)">
                            <option value="all">All Categories</option>
                            <option value="Coffee">Coffee</option>
                            <option value="Food">Food</option>
                            <option value="Beverages">Beverages</option>
                            <option value="Snacks">Snacks</option>
                        </select>
                    </div>
                </div>

                <div id="menu-grid" class="menu-grid">
                    <!-- Menu items will be loaded here -->
                </div>
            </div>
        </div>

        <!-- Orders Page -->
        <div id="orders-page" class="page">
            <div class="page-header">
                <div>
                    <h1>Orders Management</h1>
                    <p>Track and manage customer orders</p>
                </div>
                <button class="btn btn-primary" onclick="showOrderModal()">
                    <i class="fas fa-plus"></i> Add Order
                </button>
            </div>

            <div class="card">
                <div class="menu-toolbar">
                    <div class="filter-dropdown">
                        <i class="fas fa-filter"></i>
                        <select id="order-filter">
                            <option value="all">All Orders</option>
                            <option value="pending">Pending</option>
                            <option value="preparing">Preparing</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                </div>

                <div class="orders-section">
                    <h3><i class="fas fa-shopping-cart"></i> Current Orders (<span id="current-orders-count">12</span>)</h3>
                    <div class="table-responsive">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>Table</th>
                                    <th>Amount</th>
                                    <th>Time</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="orders-table-body">
                                <!-- Orders will be loaded here -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Staff Page -->
        <div id="staff-page" class="page">
            <div class="page-header">
                <div>
                    <h1>Staff Management</h1>
                    <p>Manage your cafe staff and schedules</p>
                </div>
                <button class="btn btn-primary" onclick="showEmployeeModal()">
                    <i class="fas fa-plus"></i> Add Staff
                </button>
            </div>

            <div class="stats-grid-small">
                <div class="stat-card-small">
                    <i class="fas fa-users stat-icon-lg"></i>
                    <div class="stat-value-lg"><span id="total-staff">4</span></div>
                    <p>Total Staff</p>
                </div>
                <div class="stat-card-small">
                    <i class="fas fa-user-check stat-icon-lg"></i>
                    <div class="stat-value-lg"><span id="active-today">3</span></div>
                    <p>Active Today</p>
                </div>
                <div class="stat-card-small">
                    <i class="fas fa-mug-hot stat-icon-lg"></i>
                    <div class="stat-value-lg"><span id="on-break">1</span></div>
                    <p>On Break</p>
                </div>
                <div class="stat-card-small">
                    <i class="fas fa-coffee stat-icon-lg"></i>
                    <div class="stat-value-lg"><span id="baristas">1</span></div>
                    <p>Baristas</p>
                </div>
            </div>

            <div class="card">
                <h3><i class="fas fa-users"></i> Staff Members</h3>
                <div class="table-responsive">
                    <table class="staff-table">
                        <thead>
                            <tr>
                                <th>Staff Member</th>
                                <th>Role</th>
                                <th>Contact</th>
                                <th>Shift</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="staff-table-body">
                            <!-- Staff will be loaded here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Reports Page -->
        <div id="reports-page" class="page">
            <div class="page-header">
                <div>
                    <h1>Reports & Analytics</h1>
                    <p>Generate insights and export data</p>
                </div>
                <div class="page-header-actions">
                    <button class="btn btn-secondary" onclick="selectDateRange()">
                        <i class="fas fa-calendar"></i> Date Range
                    </button>
                    <button class="btn btn-primary" onclick="exportPDF()">
                        <i class="fas fa-file-pdf"></i> Export PDF
                    </button>
                </div>
            </div>

            <div class="reports-grid">
                <div class="report-card">
                    <div class="report-header">
                        <span>Revenue Report</span>
                        <i class="fas fa-rupee-sign"></i>
                    </div>
                    <div class="report-value">₹10,491.96</div>
                    <div class="report-footer">
                        <span>This month</span>
                        <span class="report-change positive"><i class="fas fa-arrow-up"></i> 12% from last month</span>
                    </div>
                </div>

                <div class="report-card">
                    <div class="report-header">
                        <span>Best Selling Items</span>
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="best-selling-list">
                        <div class="best-selling-item">
                            <span>Cappuccino</span>
                            <span class="best-selling-count">234 sold</span>
                        </div>
                        <div class="best-selling-item">
                            <span>Latte</span>
                            <span class="best-selling-count">198 sold</span>
                        </div>
                        <div class="best-selling-item">
                            <span>Croissant</span>
                            <span class="best-selling-count">156 sold</span>
                        </div>
                    </div>
                </div>

                <div class="report-card">
                    <div class="report-header">
                        <span>Peak Hours</span>
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="peak-hours-list">
                        <div class="peak-hour-item">
                            <span>8:00 - 10:00 AM</span>
                            <span class="peak-percentage">42%</span>
                        </div>
                        <div class="peak-hour-item">
                            <span>12:00 - 2:00 PM</span>
                            <span class="peak-percentage">28%</span>
                        </div>
                        <div class="peak-hour-item">
                            <span>3:00 - 5:00 PM</span>
                            <span class="peak-percentage">18%</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3>Sales Summary</h3>
                <div class="sales-summary">
                    <div class="summary-row">
                        <span>Daily Average</span>
                        <span class="summary-value">₹349.73</span>
                    </div>
                    <div class="summary-row">
                        <span>Weekly Total</span>
                        <span class="summary-value">₹2,448.12</span>
                    </div>
                    <div class="summary-row">
                        <span>Monthly Total</span>
                        <span class="summary-value">₹10,491.96</span>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3>Export Options</h3>
                <div class="export-options-grid">
                    <div class="form-group">
                        <label>Report Type</label>
                        <select id="report-type">
                            <option value="">Select report type</option>
                            <option value="sales">Sales Report</option>
                            <option value="inventory">Inventory Report</option>
                            <option value="staff">Staff Report</option>
                            <option value="customer">Customer Report</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Time Period</label>
                        <select id="time-period">
                            <option value="">Select time period</option>
                            <option value="today">Today</option>
                            <option value="week">This Week</option>
                            <option value="month">This Month</option>
                            <option value="custom">Custom Range</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Floating New Order Button -->
    <button class="floating-btn" onclick="showOrderModal()" title="New Order">
        <i class="fas fa-plus"></i>
    </button>

    <!-- Order Modal -->
    <div id="order-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-shopping-cart"></i> New Order</h3>
                <button class="modal-close" onclick="closeOrderModal()">&times;</button>
            </div>
            
            <div class="modal-body">
            <form id="order-form">
                <div class="form-group">
                    <label>Customer Name *</label>
                    <input type="text" id="customer-name" required>
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel" id="customer-phone">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" id="customer-email">
                </div>
                <div class="form-group">
                    <label>Served by *</label>
                    <select id="employee-select" required>
                        <option value="">Select Employee</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Payment Method</label>
                    <select id="payment-method">
                        <option value="cash">Cash</option>
                        <option value="card">Card</option>
                        <option value="upi">UPI</option>
                    </select>
                </div>
                
                <div style="display: flex; justify-content: space-between; align-items: center; margin: 1.5rem 0;">
                    <h4 style="color: #FFD700; margin: 0;">Order Items</h4>
                    <div style="display: flex; gap: 1rem;">
                        <button type="button" class="btn btn-secondary btn-sm" onclick="addOrderItem()">
                            <i class="fas fa-plus"></i> Add Item
                        </button>
                        <button type="button" class="btn btn-primary btn-sm" onclick="showCartItems()" id="cart-btn">
                            <i class="fas fa-shopping-cart"></i> Cart (<span id="cart-count">0</span>)
                        </button>
                    </div>
                </div>
                
                <div id="cart-items" style="background: rgba(255, 215, 0, 0.1); border-radius: 10px; padding: 1rem; margin-bottom: 1rem; display: none;">
                    <h5 style="color: #FFD700; margin-bottom: 1rem;">Items in Cart:</h5>
                    <div id="cart-items-list">
                        <!-- Cart items will be shown here -->
                    </div>
                </div>
                
                <div id="order-items" style="margin-bottom: 1rem;">
                    <!-- Manual order items will be added here -->
                </div>
                
                <div style="text-align: center; font-size: 1.4rem; color: #FFD700; margin: 1.5rem 0; padding: 1rem; background: rgba(255, 215, 0, 0.1); border-radius: 10px; border: 2px solid #FFD700;">
                    <strong>Total Amount: ₹<span id="order-total">0</span></strong>
                </div>
                
                <button type="button" class="btn btn-primary" onclick="submitOrder()" style="width: 100%;">
                    <i class="fas fa-check"></i> Place Order
                </button>
            </form>
            </div>
        </div>
    </div>

    <!-- Cart Modal -->
    <div id="cart-modal" class="modal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h3><i class="fas fa-shopping-cart"></i> Your Cart (<span id="cart-modal-count">0</span> items)</h3>
                <button class="modal-close" onclick="closeCartModal()">&times;</button>
            </div>
            
            <div class="modal-body">
                <div id="cart-modal-items">
                    <!-- Cart items will be shown here -->
                </div>
                
                <div style="border-top: 1px solid var(--border-color); padding-top: 1rem; margin-top: 1rem;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <span>Subtotal:</span>
                        <span>₹<span id="cart-subtotal">0.00</span></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 1rem;">
                        <span>Tax (5%):</span>
                        <span>₹<span id="cart-tax">0.00</span></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 1.25rem; font-weight: 700; color: var(--primary-color);">
                        <span>Total:</span>
                        <span>₹<span id="cart-total">0.00</span></span>
                    </div>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 1.5rem;">
                    <button type="button" class="btn btn-secondary" onclick="clearCart()" style="flex: 1;">
                        Clear Cart
                    </button>
                    <button type="button" class="btn btn-primary" onclick="proceedToCheckout()" style="flex: 1;">
                        Checkout
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Checkout Modal -->
    <div id="checkout-modal" class="modal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h3>Complete Your Order</h3>
                <button class="modal-close" onclick="closeCheckoutModal()">&times;</button>
            </div>
            
            <div class="modal-body">
                <form id="checkout-form">
                    <div class="form-group">
                        <label>Customer Name *</label>
                        <input type="text" id="checkout-customer-name" placeholder="Enter customer name" required style="border: 2px solid var(--primary-color);">
                    </div>
                    
                    <div class="form-group">
                        <label>Table Number (optional)</label>
                        <input type="text" id="checkout-table-number" placeholder="Enter table number">
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; font-size: 1.25rem; font-weight: 700; margin: 1.5rem 0; padding: 1rem; background: var(--bg-light); border-radius: 8px;">
                        <span>Total Amount:</span>
                        <span style="color: var(--primary-color);">₹<span id="checkout-total">0.00</span></span>
                    </div>
                    
                    <button type="button" class="btn btn-primary" onclick="placeOrder()" style="width: 100%;">
                        Place Order
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Employee Modal -->
    <div id="employee-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-plus"></i> Add Employee</h3>
                <button class="modal-close" onclick="closeEmployeeModal()">&times;</button>
            </div>
            
            <div class="modal-body">
            <form id="employee-form">
                <div class="form-group">
                    <label>Name *</label>
                    <input type="text" id="emp-name" required>
                </div>
                <div class="form-group">
                    <label>Role *</label>
                    <select id="emp-role" required>
                        <option value="">Select Role</option>
                        <option value="Manager">Manager</option>
                        <option value="Barista">Barista</option>
                        <option value="Chef">Chef</option>
                        <option value="Server">Server</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Shift Start</label>
                    <input type="time" id="emp-shift-start">
                </div>
                <div class="form-group">
                    <label>Shift End</label>
                    <input type="time" id="emp-shift-end">
                </div>
                <div class="form-group">
                    <label>Salary</label>
                    <input type="number" id="emp-salary" min="0">
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" id="emp-phone">
                </div>
                
                <button type="button" class="btn btn-primary" onclick="submitEmployee()" style="width: 100%;">
                    <i class="fas fa-save"></i> Add Employee
                </button>
            </form>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>
