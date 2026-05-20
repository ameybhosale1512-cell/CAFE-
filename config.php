<?php
// MySQL Database Configuration for Timeout Cafe
// Change these settings for remote MySQL connection
$host = 'localhost';  // Change to your remote MySQL host (e.g., 'your-server-ip' or 'your-domain.com')
$username = 'root';   // Change to your MySQL username
$password = '';       // Change to your MySQL password
$database = 'timeout_cafe';
$port = 3306;         // Change if using different port

try {
    // Create database if it doesn't exist
    $pdo_temp = new PDO("mysql:host=$host;port=$port", $username, $password);
    $pdo_temp->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo_temp->exec("CREATE DATABASE IF NOT EXISTS $database CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    
    // Connect to the database
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Create tables if they don't exist
    createTables($pdo);
    
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

function createTables($pdo) {
    // Check if tables exist
    $stmt = $pdo->query("SHOW TABLES LIKE 'menu_items'");
    if ($stmt->rowCount() == 0) {
        
        // Create tables
        $pdo->exec("
        CREATE TABLE customers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            phone VARCHAR(20),
            email VARCHAR(255),
            created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        $pdo->exec("
        CREATE TABLE employees (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            role ENUM('Manager', 'Barista', 'Chef', 'Server') NOT NULL,
            shift_start TIME,
            shift_end TIME,
            salary DECIMAL(10,2),
            phone VARCHAR(20),
            status ENUM('active', 'inactive') DEFAULT 'active',
            hire_date DATE DEFAULT (CURRENT_DATE)
        )");
        
        $pdo->exec("
        CREATE TABLE menu_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            type ENUM('Coffee', 'Food', 'Beverages', 'Snacks') NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            description TEXT,
            image_url TEXT,
            available BOOLEAN DEFAULT TRUE,
            created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        $pdo->exec("
        CREATE TABLE orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            customer_id INT,
            employee_id INT,
            order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            total_amount DECIMAL(10,2) DEFAULT 0,
            status ENUM('pending', 'preparing', 'ready', 'completed', 'cancelled') DEFAULT 'pending',
            payment_method ENUM('cash', 'card', 'upi') DEFAULT 'cash',
            table_number VARCHAR(50),
            FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
            FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL
        )");
        
        $pdo->exec("
        CREATE TABLE order_details (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            menu_item_id INT NOT NULL,
            quantity INT NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE CASCADE
        )");
        
        $pdo->exec("
        CREATE TABLE inventory (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            current_quantity INT DEFAULT 0,
            unit VARCHAR(50) NOT NULL,
            reorder_level INT DEFAULT 10,
            last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )");
        
        // Insert sample data
        insertSampleData($pdo);
    }
}

function insertSampleData($pdo) {
    // Insert employees
    $pdo->exec("INSERT INTO employees (name, role, shift_start, shift_end, salary, phone) VALUES 
        ('Ravi Manager', 'Manager', '07:00', '21:00', 35000, '9988776655'),
        ('Sunita Barista', 'Barista', '07:00', '15:00', 18000, '9988776656'),
        ('Vikram Chef', 'Chef', '09:00', '21:00', 25000, '9988776657'),
        ('Meera Server', 'Server', '11:00', '19:00', 15000, '9988776658')");
    
    // Insert menu items with high-quality images
    $pdo->exec("INSERT INTO menu_items (name, type, price, description, image_url) VALUES 
        ('Cappuccino', 'Coffee', 80, 'Rich espresso with steamed milk foam', 'https://images.unsplash.com/photo-1572442388796-11668a67e53d?w=400&h=300&fit=crop'),
        ('Latte', 'Coffee', 90, 'Smooth espresso with steamed milk', 'https://images.unsplash.com/photo-1561882468-9110e03e0f78?w=400&h=300&fit=crop'),
        ('Black Coffee', 'Coffee', 60, 'Pure coffee without milk', 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?w=400&h=300&fit=crop'),
        ('Americano', 'Coffee', 70, 'Espresso diluted with hot water', 'https://images.unsplash.com/photo-1497935586351-b67a49e012bf?w=400&h=300&fit=crop'),
        ('Mocha', 'Coffee', 110, 'Espresso with chocolate and steamed milk', 'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=400&h=300&fit=crop'),
        ('Espresso', 'Coffee', 50, 'Strong concentrated coffee', 'https://images.unsplash.com/photo-1510707577719-ae7c14805e3a?w=400&h=300&fit=crop'),
        
        ('Veg Burger', 'Food', 120, 'Grilled veggie patty with fresh vegetables', 'https://images.unsplash.com/photo-1571091718767-18b5b1457add?w=400&h=300&fit=crop'),
        ('Chicken Burger', 'Food', 170, 'Juicy chicken patty with lettuce and tomato', 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=400&h=300&fit=crop'),
        ('Pasta Alfredo', 'Food', 120, 'Creamy white sauce pasta', 'https://images.unsplash.com/photo-1621996346565-e3dbc353d2e5?w=400&h=300&fit=crop'),
        ('Pizza Margherita', 'Food', 180, 'Classic pizza with tomato, mozzarella, and basil', 'https://images.unsplash.com/photo-1565299624946-b28f40a0ca4b?w=400&h=300&fit=crop'),
        ('Grilled Sandwich', 'Food', 80, 'Toasted sandwich with vegetables and cheese', 'https://images.unsplash.com/photo-1528735602780-2552fd46c7af?w=400&h=300&fit=crop'),
        ('Caesar Salad', 'Food', 90, 'Fresh lettuce with caesar dressing and croutons', 'https://images.unsplash.com/photo-1546793665-c74683f339c1?w=400&h=300&fit=crop'),
        
        ('Fresh Lime Soda', 'Beverages', 45, 'Refreshing lime with soda', 'https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?w=400&h=300&fit=crop'),
        ('Mango Shake', 'Beverages', 70, 'Thick mango milkshake', 'https://images.unsplash.com/photo-1553909489-cd47e0ef937f?w=400&h=300&fit=crop'),
        ('Fresh Orange Juice', 'Beverages', 60, 'Freshly squeezed orange juice', 'https://images.unsplash.com/photo-1621506289937-a8e4df240d0b?w=400&h=300&fit=crop'),
        ('Iced Tea', 'Beverages', 40, 'Chilled tea with lemon', 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?w=400&h=300&fit=crop'),
        ('Chocolate Milkshake', 'Beverages', 80, 'Rich chocolate milkshake', 'https://images.unsplash.com/photo-1572490122747-3968b75cc699?w=400&h=300&fit=crop'),
        ('Coconut Water', 'Beverages', 35, 'Natural coconut water', 'https://images.unsplash.com/photo-1447175008436-054170c2e979?w=400&h=300&fit=crop'),
        
        ('Samosa', 'Snacks', 25, 'Crispy fried pastry with spiced filling', 'https://images.unsplash.com/photo-1601050690597-df0568f70950?w=400&h=300&fit=crop'),
        ('French Fries', 'Snacks', 60, 'Golden crispy potato fries', 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?w=400&h=300&fit=crop'),
        ('Garlic Bread', 'Snacks', 65, 'Toasted bread with garlic butter', 'https://images.unsplash.com/photo-1619096252214-ef06c45683e3?w=400&h=300&fit=crop'),
        ('Onion Rings', 'Snacks', 55, 'Crispy battered onion rings', 'https://images.unsplash.com/photo-1639024471283-03518883512d?w=400&h=300&fit=crop'),
        ('Nachos', 'Snacks', 85, 'Tortilla chips with cheese and salsa', 'https://images.unsplash.com/photo-1513456852971-30c0b8199d4d?w=400&h=300&fit=crop'),
        ('Spring Rolls', 'Snacks', 70, 'Crispy vegetable spring rolls', 'https://images.unsplash.com/photo-1544025162-d76694265947?w=400&h=300&fit=crop')");
    
    // Insert inventory
    $pdo->exec("INSERT INTO inventory (name, current_quantity, unit, reorder_level) VALUES 
        ('Coffee Beans', 50, 'kg', 10),
        ('Milk', 25, 'liters', 5),
        ('Bread', 20, 'loaves', 8),
        ('Cheese', 12, 'kg', 3),
        ('Tomatoes', 25, 'kg', 5),
        ('Potatoes', 40, 'kg', 10),
        ('Chicken', 15, 'kg', 5),
        ('Garlic', 3, 'kg', 1)");
    
    // Insert sample customers and orders with order details
    $pdo->exec("INSERT INTO customers (name, phone, email) VALUES 
        ('Rajesh Kumar', '9876543210', 'rajesh@email.com'),
        ('Priya Singh', '9876543211', 'priya@email.com'),
        ('Amit Patel', '9876543212', 'amit@email.com'),
        ('Sneha Reddy', '9876543213', 'sneha@email.com'),
        ('Vikram Shah', '9876543214', 'vikram@email.com')");
    
    // Insert sample orders
    $pdo->exec("INSERT INTO orders (customer_id, employee_id, total_amount, payment_method, status) VALUES 
        (1, 1, 200, 'cash', 'completed'),
        (2, 2, 330, 'upi', 'pending'),
        (3, 1, 150, 'card', 'completed'),
        (4, 3, 420, 'cash', 'pending'),
        (5, 2, 180, 'upi', 'completed')");
    
    // Insert order details (items for each order)
    $pdo->exec("INSERT INTO order_details (order_id, menu_item_id, quantity, price) VALUES 
        -- Order 1: Cappuccino x2, Samosa x2
        (1, 1, 2, 80),
        (1, 19, 2, 25),
        
        -- Order 2: Latte, Veg Burger, Fresh Lime Soda
        (2, 2, 1, 90),
        (2, 7, 1, 120),
        (2, 13, 1, 45),
        
        -- Order 3: Black Coffee, Garlic Bread
        (3, 3, 1, 60),
        (3, 21, 1, 65),
        
        -- Order 4: Pizza Margherita, Mango Shake x2
        (4, 10, 1, 180),
        (4, 14, 2, 70),
        
        -- Order 5: Espresso, French Fries
        (5, 6, 1, 50),
        (5, 20, 1, 60)");
}
?>
