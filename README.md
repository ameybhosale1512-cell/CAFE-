# ☕ Timeout Cafe Management System

A complete cafe management system with modern UI, shopping cart, and real-time reporting. Built with pure PHP, MySQL, and JavaScript.

**🔗 Access Application:** `http://localhost/Timeout%20Cafe/login.php`

**Default Login:** Username: `admin` | Password: `admin123`

---

## 📁 File Structure & Descriptions

### **Core Application Files**

#### `login.php` (Authentication Page)
**Purpose:** Secure admin login page  
**What it does:**
- Validates admin credentials (username: admin, password: admin123)
- Creates secure PHP sessions for authenticated users
- Redirects to main application after successful login
- Prevents unauthorized access to the system
- Features modern gradient design with yellow theme

**Key Functions:**
```php
- session_start(): Initiates PHP session
- $_POST validation: Checks submitted credentials
- header('Location'): Redirects after login
```

---

#### `config.php` (Database Configuration & Setup)
**Purpose:** MySQL database connection and initialization  
**What it does:**
- Connects to MySQL using PDO (PHP Data Objects)
- **Auto-creates** database `timeout_cafe` if it doesn't exist
- **Auto-creates** all required tables on first run
- Inserts sample data (24 menu items, 4 employees, 8 inventory items)
- Handles database errors with try-catch blocks

**Database Tables Created:**
1. `customers` - Customer information
2. `employees` - Staff details (roles, shifts, salaries)
3. `menu_items` - Food/beverage catalog with prices
4. `orders` - Order records with totals and status
5. `order_details` - Individual items in each order
6. `inventory` - Stock management

**Configuration Variables:**
```php
$host = 'localhost';       // MySQL server
$username = 'root';        // Database username
$password = '';            // Database password  
$database = 'timeout_cafe';// Database name
$port = 3306;             // MySQL port
```

---

#### `index.php` (Main Application)
**Purpose:** Complete admin dashboard and API backend  
**What it does:**

**1. Session Management:**
- Checks if admin is logged in
- Redirects to login.php if not authenticated
- Protects all admin routes

**2. API Endpoints (Handle AJAX Requests):**
```php
?action=get_menu           // Fetch menu items
?action=get_employees      // Fetch staff list
?action=get_orders         // Fetch orders with items
?action=create_order       // Create new order
?action=get_stats          // Dashboard statistics
?action=get_report_data    // Generate reports data
?action=update_order_status// Mark order complete
?action=logout             // Destroy session
```

**3. Frontend Pages (HTML Structure):**
- **Dashboard**: Stats cards, recent orders, notifications
- **Menu Management**: Grid view with search/filter
- **Orders Management**: Table view with actions
- **Staff Management**: Employee cards with stats
- **Reports & Analytics**: Sales data with PDF export

**4. Modal Components:**
- Cart Modal: Shopping cart with items
- Checkout Modal: Customer details form
- Order Modal: Full order creation
- Employee Modal: Add new staff

**Key Features:**
- Yellow sidebar navigation
- Responsive layout
- Real-time data loading
- Tax calculation (5%)
- Status management

---

#### `script.js` (Frontend Logic)
**Purpose:** Handle all client-side interactions  
**What it does:**

**1. Page Navigation:**
```javascript
showPage(pageId)  // Switch between dashboard/menu/orders/staff/reports
toggleSidebar()   // Mobile menu toggle
logout()          // Logout functionality
```

**2. Data Loading Functions:**
```javascript
loadDashboardStats()  // Fetch dashboard numbers
loadMenuItems()       // Load menu with filters
loadOrders()          // Load orders table
loadEmployees()       // Load staff list
loadRecentOrders()    // Dashboard recent orders
```

**3. Cart Management:**
```javascript
addToOrder()           // Add item to cart
showCartModal()        // Open cart popup
updateCartModalDisplay()// Update cart UI
increaseCartQuantity() // Increment item
decreaseCartQuantity() // Decrement item
removeCartItem()       // Delete from cart
clearCart()            // Empty cart
```

**4. Checkout Flow:**
```javascript
proceedToCheckout()  // Cart → Checkout
placeOrder()         // Submit order to backend
closeCheckoutModal() // Close checkout
```

**5. Menu Functions:**
```javascript
displayMenuItems()  // Render menu cards
searchMenu()        // Search functionality
filterMenu(type)    // Filter by category
```

**6. Order Management:**
```javascript
displayOrders()      // Render orders table
completeOrder(id)    // Mark order complete
viewOrder(id)        // View order details
```

**7. Staff Management:**
```javascript
displayEmployees()     // Show staff table
submitEmployee()       // Add new employee
removeEmployee(id)     // Delete employee
loadStaffStats()       // Load staff metrics
```

**8. Reports:**
```javascript
exportPDF()          // Generate PDF report
selectDateRange()    // Date filter
```

**9. Utilities:**
```javascript
showNotification()   // Toast messages
updateCartCount()    // Update badge
```

---

#### `style.css` (Modern Styling)
**Purpose:** Complete UI styling with yellow theme  
**What it does:**

**1. Color Scheme:**
```css
--primary-color: #FDB827  (Yellow/Gold)
--secondary-color: #10B981 (Green)
--danger-color: #EF4444   (Red)
--text-dark: #1F2937
--bg-light: #F9FAFB
```

**2. Layout Components:**
- **Sidebar**: Fixed 220px yellow sidebar with navigation
- **Top Bar**: Mobile-friendly header
- **Main Content**: Responsive grid layouts
- **Cards**: Modern card designs with shadows
- **Tables**: Clean data tables

**3. Form Styling:**
- Rounded inputs (10px border-radius)
- Yellow focus states with glow
- Custom dropdowns with arrows
- 2px borders for clarity

**4. Button Styles:**
```css
.btn-primary   // Yellow gradient buttons
.btn-secondary // White bordered buttons
.btn-danger    // Red delete buttons
.btn-success   // Green action buttons
```

**5. Modal Design:**
- 16px rounded corners
- Smooth scrollbar (appears on hover)
- Gradient header background
- Professional close button

**6. Special Features:**
- **Menu Cards**: No images, icon-based design
- **Status Badges**: Color-coded (pending/completed)
- **Role Badges**: Staff role indicators
- **Stat Cards**: Dashboard metrics design
- **Responsive**: Mobile breakpoints at 768px

**7. Animations:**
```css
- Fade in pages
- Hover lift effects
- Smooth transitions
- Transform animations
```

---

### **Optional Files**

#### `sql/database_schema.sql`
**Purpose:** Manual database setup (optional)  
**What it does:**
- Contains SQL commands to create all tables
- Use only if automatic setup fails
- Can be imported via phpMyAdmin

**Note:** Not needed normally - `config.php` handles auto-setup

---

## 🚀 Installation & Setup

### **Step 1: Start XAMPP**
1. Open XAMPP Control Panel
2. Click **Start** on Apache
3. Click **Start** on MySQL

### **Step 2: Access Application**
1. Open browser
2. Go to: `http://localhost/Timeout%20Cafe/login.php`
3. Login: `admin` / `admin123`

### **Step 3: Automatic Setup**
- Database creates automatically
- Tables populate with sample data
- Ready to use immediately!

---

## 🎯 How The System Works

### **Flow Diagram**
```
1. Login (login.php)
   ↓
2. Session Check (index.php)
   ↓
3. Dashboard Loads (script.js calls APIs)
   ↓
4. User Actions (Menu/Orders/Staff)
   ↓
5. AJAX Requests (script.js → index.php)
   ↓
6. Database Operations (config.php PDO connection)
   ↓
7. JSON Response (index.php returns data)
   ↓
8. UI Updates (script.js renders results)
```

### **Example: Placing an Order**
```
1. User clicks "Add to Cart" on menu item
   → script.js: addToOrder() adds item to currentOrderItems[]
   
2. User clicks cart icon
   → script.js: showCartModal() displays cart
   
3. User clicks "Checkout"
   → script.js: proceedToCheckout() opens checkout form
   
4. User enters name and clicks "Place Order"
   → script.js: placeOrder() sends AJAX to ?action=create_order
   
5. Backend processes order
   → index.php: Creates customer, order, order_details records
   
6. Response sent back
   → index.php: Returns JSON with success/order_id
   
7. UI updates
   → script.js: Shows success notification, clears cart
```

---

## 🗄️ Database Details

**Database Name:** `timeout_cafe`

**Tables:**
- `customers` (4 columns) - Stores customer info
- `employees` (9 columns) - Staff management
- `menu_items` (7 columns) - Food/beverage catalog
- `orders` (9 columns) - Order records
- `order_details` (5 columns) - Order line items
- `inventory` (6 columns) - Stock tracking

**Sample Data Included:**
- 24 menu items (Coffee, Food, Beverages, Snacks)
- 4 employees (Manager, Barista, Chef, Server)
- 8 inventory items
- 5 sample orders with order details

---

## 🔒 Security Features

- ✅ PHP session-based authentication
- ✅ Admin-only access (no customer portal)
- ✅ PDO prepared statements (SQL injection prevention)
- ✅ Password-protected login page
- ✅ Session timeout on logout

---

## 💡 Key Features

- ✅ **Shopping Cart**: Add to cart with auto-open modal
- ✅ **Tax Calculation**: Auto 5% tax on all orders
- ✅ **Real-time Stats**: Live dashboard updates
- ✅ **PDF Reports**: Export sales reports
- ✅ **Order Tracking**: Status management (pending/completed)
- ✅ **Staff Management**: Employee CRUD operations
- ✅ **Responsive Design**: Works on all devices
- ✅ **Clean UI**: Modern yellow-themed interface

---

## 🛠️ Customization

**Change Admin Password:**
Edit `login.php` line 19:
```php
if ($username === 'admin' && $password === 'YOUR_NEW_PASSWORD') {
```

**Change Database Credentials:**
Edit `config.php` lines 4-8

**Change Theme Color:**
Edit `style.css` line 14:
```css
--primary-color: #YOUR_COLOR;
```

---

## ⚡ Performance Notes

- **No External Dependencies**: All code is local
- **Minimal HTTP Requests**: Single page application style
- **Optimized Queries**: Efficient SQL with JOINs
- **Lazy Loading**: Data loads on demand
- **Lightweight**: Total size < 200KB

---


