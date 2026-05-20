// Timeout Cafe Management System - JavaScript
let menuItems = [];
let employees = [];
let currentOrderItems = [];

// Initialize Application
document.addEventListener('DOMContentLoaded', function() {
    loadDashboardStats();
    loadMenuItems();
    loadEmployees();
    loadRecentOrders();

    const orderFilter = document.getElementById('order-filter');
    if (orderFilter) {
        orderFilter.addEventListener('change', () => {
            loadOrders(orderFilter.value || 'all');
        });
    }
});

// Page Navigation
function showPage(pageId) {
    document.querySelectorAll('.page').forEach(page => page.classList.remove('active'));
    document.getElementById(pageId + '-page').classList.add('active');
    
    document.querySelectorAll('.sidebar-link').forEach(link => link.classList.remove('active'));
    event.target.closest('.sidebar-link').classList.add('active');
    
    switch(pageId) {
        case 'dashboard': 
            loadDashboardStats(); 
            loadRecentOrders();
            break;
        case 'menu': loadMenuItems(); break;
        case 'orders':
            const orderFilterSel = document.getElementById('order-filter');
            const sel = orderFilterSel ? (orderFilterSel.value || 'all') : 'all';
            loadOrders(sel);
            break;
        case 'staff': 
            loadEmployees(); 
            loadStaffStats();
            break;
        case 'reports': break;
    }
}

function toggleSidebar() {
    document.querySelector('.sidebar').classList.toggle('active');
}

function logout() {
    if (confirm('Are you sure you want to logout?')) {
        fetch('?action=logout')
            .then(() => window.location.href = 'login.php');
    }
}

// Dashboard Functions
async function loadDashboardStats() {
    try {
        const response = await fetch('?action=get_stats');
        const stats = await response.json();
        
        document.getElementById('total-sales').textContent = stats.total_sales;
        document.getElementById('daily-orders').textContent = stats.daily_orders;
        document.getElementById('menu-items').textContent = stats.menu_items;
        document.getElementById('staff-count').textContent = stats.staff_count;
        document.getElementById('sales-change').textContent = stats.sales_change;
    } catch (error) {
        console.error('Error loading stats:', error);
    }
}

async function loadRecentOrders() {
    try {
        const response = await fetch('?action=get_recent_orders');
        const orders = await response.json();
        displayRecentOrders(orders);
    } catch (error) {
        console.error('Error loading recent orders:', error);
    }
}

function displayRecentOrders(orders) {
    const container = document.getElementById('recent-orders-list');
    if (!container) return;
    
    if (orders.length === 0) {
        container.innerHTML = '<p style="text-align: center; opacity: 0.6; padding: 2rem;">No orders yet</p>';
        return;
    }
    
    container.innerHTML = orders.map(order => `
        <div class="order-item">
            <div class="order-info">
                <h4>${order.customer_name || 'Walk-in'}</h4>
                <p>ORD-${String(order.id).padStart(3, '0')}</p>
            </div>
            <div class="order-amount">
                <div class="order-price">₹${order.total_amount}</div>
                <span class="order-status ${order.status}">${order.status}</span>
            </div>
        </div>
    `).join('');
}

async function loadStaffStats() {
    try {
        const response = await fetch('?action=get_staff_stats');
        const stats = await response.json();
        
        document.getElementById('total-staff').textContent = stats.total;
        document.getElementById('active-today').textContent = stats.active_today;
        document.getElementById('on-break').textContent = stats.on_break;
        document.getElementById('baristas').textContent = stats.baristas;
    } catch (error) {
        console.error('Error loading staff stats:', error);
    }
}

// Menu Functions
async function loadMenuItems(type = 'all') {
    try {
        const response = await fetch(`?action=get_menu&type=${type}`);
        menuItems = await response.json();
        displayMenuItems(menuItems);
    } catch (error) {
        console.error('Error loading menu:', error);
    }
}

function displayMenuItems(items) {
    const container = document.getElementById('menu-grid');
    if (!container) return;
    
    container.innerHTML = items.map(item => `
        <div class="menu-item">
            <div class="menu-item-content">
                <div class="menu-item-header">
                    <div class="menu-item-icon">
                        <i class="fas fa-coffee"></i>
                    </div>
                    <h4 class="menu-item-title">${item.name}</h4>
                    <span class="menu-item-badge available">Available</span>
                </div>
                <div class="menu-item-desc">${item.description || 'Delicious item from our menu'}</div>
                <div class="menu-item-footer">
                    <div class="menu-item-price">₹${item.price}</div>
                    <div class="menu-item-type">${item.type}</div>
                </div>
                <div class="menu-item-actions">
                    <button class="btn btn-cart btn-sm" onclick="addToOrder(${item.id}, '${item.name.replace(/'/g, "\\'")}', ${item.price})">
                        <i class="fas fa-shopping-cart"></i> Add to Cart
                    </button>
                    <button class="btn btn-icon btn-sm" onclick="editMenuItem(${item.id})">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                    <button class="btn btn-icon-danger btn-sm" onclick="deleteMenuItem(${item.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
        </div>
    `).join('');
}

function searchMenu() {
    const searchTerm = document.getElementById('menu-search').value.toLowerCase();
    const filteredItems = menuItems.filter(item => 
        item.name.toLowerCase().includes(searchTerm) ||
        item.description.toLowerCase().includes(searchTerm)
    );
    displayMenuItems(filteredItems);
}

function showAddItemModal() {
    alert('Add menu item functionality - Coming soon!');
}

function editMenuItem(id) {
    alert('Edit menu item ' + id + ' - Coming soon!');
}

function deleteMenuItem(id) {
    if (confirm('Delete this menu item?')) {
        alert('Delete functionality - Coming soon!');
    }
}

function filterMenu(type) {
    document.querySelectorAll('.filter-btn').forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');
    loadMenuItems(type);
}

function addToOrder(id, name, price) {
    const existingItem = currentOrderItems.find(item => item.menu_item_id === id);
    
    if (existingItem) {
        existingItem.quantity += 1;
    } else {
        currentOrderItems.push({
            menu_item_id: id,
            name: name,
            price: price,
            quantity: 1
        });
    }
    
    showNotification(`${name} added to cart!`, 'success');
    updateCartCount();
    
    // Auto-open cart modal
    showCartModal();
}

function updateCartDisplay() {
    const cartCount = document.getElementById('cart-count');
    const cartItemsList = document.getElementById('cart-items-list');
    
    if (cartCount) {
        const totalItems = currentOrderItems.reduce((sum, item) => sum + item.quantity, 0);
        cartCount.textContent = totalItems;
    }
    
    if (cartItemsList) {
        cartItemsList.innerHTML = currentOrderItems.map((item, index) => `
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.5rem; margin-bottom: 0.5rem; background: rgba(255, 255, 255, 0.1); border-radius: 8px;">
                <div style="flex: 1;">
                    <strong>${item.name}</strong><br>
                    <small>₹${item.price} each</small>
                </div>
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <button class="btn btn-secondary btn-sm" onclick="decreaseCartItem(${index})" style="padding: 0.2rem 0.5rem;">-</button>
                    <span style="min-width: 30px; text-align: center; font-weight: bold;">${item.quantity}</span>
                    <button class="btn btn-secondary btn-sm" onclick="increaseCartItem(${index})" style="padding: 0.2rem 0.5rem;">+</button>
                    <button class="btn btn-danger btn-sm" onclick="removeFromCart(${index})" style="padding: 0.2rem 0.5rem;">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
                <div style="min-width: 60px; text-align: right; font-weight: bold;">
                    ₹${item.price * item.quantity}
                </div>
            </div>
        `).join('');
    }
}

function showCartItems() {
    const cartDiv = document.getElementById('cart-items');
    if (cartDiv.style.display === 'none') {
        cartDiv.style.display = 'block';
        updateCartDisplay();
    } else {
        cartDiv.style.display = 'none';
    }
}

function increaseCartItem(index) {
    currentOrderItems[index].quantity += 1;
    updateCartDisplay();
    updateOrderTotal();
}

function decreaseCartItem(index) {
    if (currentOrderItems[index].quantity > 1) {
        currentOrderItems[index].quantity -= 1;
        updateCartDisplay();
        updateOrderTotal();
    }
}

function removeFromCart(index) {
    const itemName = currentOrderItems[index].name;
    currentOrderItems.splice(index, 1);
    updateCartDisplay();
    updateOrderTotal();
    showNotification(`${itemName} removed from cart`, 'success');
}

// Employee Functions
async function loadEmployees() {
    try {
        const response = await fetch('?action=get_employees');
        employees = await response.json();
        displayEmployees(employees);
        populateEmployeeSelect();
    } catch (error) {
        console.error('Error loading employees:', error);
    }
}

function displayEmployees(employees) {
    const container = document.getElementById('staff-table-body');
    if (!container) return;
    
    container.innerHTML = employees.map(emp => `
        <tr>
            <td>
                <div class="staff-member">
                    <div class="staff-avatar">${emp.name.charAt(0).toUpperCase()}</div>
                    <span>${emp.name}</span>
                </div>
            </td>
            <td>
                <span class="role-badge ${emp.role.toLowerCase()}">${emp.role}</span>
            </td>
            <td>
                <i class="fas fa-phone" style="margin-right: 0.5rem; color: var(--text-light);"></i>
                ${emp.phone || 'N/A'}
            </td>
            <td>
                <i class="fas fa-clock" style="margin-right: 0.5rem; color: var(--text-light);"></i>
                ${emp.shift_start || '00:00'} - ${emp.shift_end || '00:00'}
            </td>
            <td>
                <span class="status-badge active">Active</span>
            </td>
            <td>
                <div class="table-actions">
                    <button class="btn btn-secondary btn-sm" onclick="editEmployee(${emp.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-danger btn-sm" onclick="removeEmployee(${emp.id})">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
}

function editEmployee(id) {
    alert('Edit employee ' + id + ' - Coming soon!');
}

function populateEmployeeSelect() {
    const select = document.getElementById('employee-select');
    if (!select) return;
    
    // Make sure employees are loaded
    if (employees.length === 0) {
        loadEmployees().then(() => {
            select.innerHTML = '<option value="">Select Employee</option>' +
                employees.map(emp => `<option value="${emp.id}">${emp.name} (${emp.role})</option>`).join('');
        });
    } else {
        select.innerHTML = '<option value="">Select Employee</option>' +
            employees.map(emp => `<option value="${emp.id}">${emp.name} (${emp.role})</option>`).join('');
    }
}

function showEmployeeModal() {
    document.getElementById('employee-modal').classList.add('active');
}

function closeEmployeeModal() {
    document.getElementById('employee-modal').classList.remove('active');
    document.getElementById('employee-form').reset();
}

async function submitEmployee() {
    const formData = {
        name: document.getElementById('emp-name').value,
        role: document.getElementById('emp-role').value,
        shift_start: document.getElementById('emp-shift-start').value,
        shift_end: document.getElementById('emp-shift-end').value,
        salary: document.getElementById('emp-salary').value,
        phone: document.getElementById('emp-phone').value
    };
    
    if (!formData.name || !formData.role) {
        showNotification('Please fill required fields', 'error');
        return;
    }
    
    try {
        const response = await fetch('?action=add_employee', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Employee added successfully!', 'success');
            closeEmployeeModal();
            loadEmployees();
        } else {
            showNotification('Error adding employee', 'error');
        }
    } catch (error) {
        showNotification('Error adding employee', 'error');
    }
}

async function removeEmployee(id) {
    if (!confirm('Remove this employee?')) return;
    
    try {
        const response = await fetch('?action=remove_employee', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Employee removed!', 'success');
            loadEmployees();
        } else {
            showNotification('Error removing employee', 'error');
        }
    } catch (error) {
        showNotification('Error removing employee', 'error');
    }
}

// Order Functions
async function loadOrders(status = 'all') {
    try {
        const url = status && status !== 'all' ? `?action=get_orders&status=${encodeURIComponent(status)}` : `?action=get_orders`;
        const response = await fetch(url);
        const orders = await response.json();
        console.log('Orders received:', orders); // Debug log
        displayOrders(orders);
    } catch (error) {
        console.error('Error loading orders:', error);
    }
}

function displayOrders(orders) {
    const container = document.getElementById('orders-table-body');
    if (!container) return;
    
    const countElement = document.getElementById('current-orders-count');
    if (countElement) {
        countElement.textContent = orders.length;
    }
    
    if (orders.length === 0) {
        container.innerHTML = '<tr><td colspan="7" style="text-align: center; padding: 2rem; opacity: 0.6;">No orders found</td></tr>';
        return;
    }
    
    container.innerHTML = orders.map(order => {
        return `
        <tr>
            <td><strong>ORD-${String(order.id).padStart(3, '0')}</strong></td>
            <td>${order.customer_name || 'Walk-in'}</td>
            <td>${order.table_number || 'Takeaway'}</td>
            <td><strong>₹${order.total_amount}</strong></td>
            <td>${new Date(order.order_date).toLocaleTimeString()}</td>
            <td>
                <span class="status-badge ${order.status}">${order.status}</span>
            </td>
            <td>
                <div class="table-actions">
                    <button class="btn btn-secondary btn-sm" onclick="viewOrder(${order.id})">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button class="btn btn-secondary btn-sm" onclick="editOrder(${order.id})">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-success btn-sm" onclick="completeOrder(${order.id})">
                        Complete
                    </button>
                </div>
            </td>
        </tr>
        `;
    }).join('');
}

function viewOrder(id) {
    alert('View order ' + id + ' - Coming soon!');
}

function editOrder(id) {
    alert('Edit order ' + id + ' - Coming soon!');
}

async function completeOrder(id) {
    try {
        const response = await fetch('?action=update_order_status', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id, status: 'completed' })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification('Order completed successfully!', 'success');
            loadOrders();
            loadDashboardStats();
        } else {
            showNotification('Error completing order', 'error');
        }
    } catch (error) {
        showNotification('Error completing order', 'error');
    }
}

function showOrderModal() {
    document.getElementById('order-modal').classList.add('active');
    
    // Load employees first, then populate select
    loadEmployees().then(() => {
        populateEmployeeSelect();
    });
    
    // DON'T reset cart items - keep them preserved
    updateOrderTotal();
    updateCartDisplay();
    document.getElementById('cart-items').style.display = 'none';
}

function closeOrderModal() {
    document.getElementById('order-modal').classList.remove('active');
    document.getElementById('order-form').reset();
    currentOrderItems = [];
    updateCartDisplay();
    document.getElementById('cart-items').style.display = 'none';
}

function addOrderItem() {
    const orderItems = document.getElementById('order-items');
    const itemDiv = document.createElement('div');
    itemDiv.className = 'order-item';
    
    itemDiv.innerHTML = `
        <select class="menu-item-select" onchange="updateOrderTotal()">
            <option value="">Select Item</option>
            ${menuItems.map(item => `<option value="${item.id}" data-price="${item.price}" data-name="${item.name}">${item.name} - ₹${item.price}</option>`).join('')}
        </select>
        <input type="number" class="quantity-input" min="1" value="1" onchange="updateOrderTotal()">
        <button type="button" class="btn btn-danger btn-sm" onclick="removeOrderItem(this)">
            <i class="fas fa-trash"></i>
        </button>
    `;
    
    orderItems.appendChild(itemDiv);
}

function removeOrderItem(button) {
    button.parentElement.remove();
    updateOrderTotal();
}

function updateOrderItemsDisplay() {
    const container = document.getElementById('order-items');
    container.innerHTML = currentOrderItems.map((item, index) => `
        <div class="order-item">
            <span style="flex: 2;">${item.name}</span>
            <input type="number" value="${item.quantity}" min="1" onchange="updateItemQuantity(${index}, this.value)">
            <span>₹${item.price}</span>
            <button type="button" class="btn btn-danger btn-sm" onclick="removeFromCurrentOrder(${index})">
                <i class="fas fa-trash"></i>
            </button>
        </div>
    `).join('');
}

function updateItemQuantity(index, quantity) {
    currentOrderItems[index].quantity = parseInt(quantity);
    updateOrderTotal();
}

function removeFromCurrentOrder(index) {
    currentOrderItems.splice(index, 1);
    updateOrderItemsDisplay();
    updateOrderTotal();
}

function updateOrderTotal() {
    const orderItemRows = document.querySelectorAll('.order-item');
    let total = 0;
    
    orderItemRows.forEach(row => {
        const select = row.querySelector('.menu-item-select');
        const quantityInput = row.querySelector('.quantity-input');
        
        if (select && quantityInput && select.value) {
            const price = parseFloat(select.selectedOptions[0].dataset.price);
            const quantity = parseInt(quantityInput.value);
            total += price * quantity;
        }
    });
    
    const currentOrderTotal = currentOrderItems.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    total += currentOrderTotal;
    
    const totalElement = document.getElementById('order-total');
    if (totalElement) {
        totalElement.textContent = total;
    }
}

async function submitOrder() {
    const customerName = document.getElementById('customer-name').value;
    const customerPhone = document.getElementById('customer-phone').value;
    const customerEmail = document.getElementById('customer-email').value;
    const employeeId = document.getElementById('employee-select').value;
    const paymentMethod = document.getElementById('payment-method').value;
    
    // Get manual order items from form
    const orderItemRows = document.querySelectorAll('#order-items .order-item');
    const formItems = [];
    
    orderItemRows.forEach(row => {
        const select = row.querySelector('.menu-item-select');
        const quantityInput = row.querySelector('.quantity-input');
        
        if (select && quantityInput && select.value) {
            const price = parseFloat(select.selectedOptions[0].dataset.price);
            const quantity = parseInt(quantityInput.value);
            
            formItems.push({
                menu_item_id: parseInt(select.value),
                quantity: quantity,
                price: price
            });
        }
    });
    
    // Combine cart items and manual items
    const allItems = [...currentOrderItems, ...formItems];
    
    console.log('Order Items:', allItems); // Debug log
    
    if (!customerName || !employeeId || allItems.length === 0) {
        showNotification('Please fill required fields and add items to cart or order form', 'error');
        return;
    }
    
    try {
        const response = await fetch('?action=create_order', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                customer_name: customerName,
                customer_phone: customerPhone,
                customer_email: customerEmail,
                employee_id: parseInt(employeeId),
                payment_method: paymentMethod,
                items: allItems
            })
        });
        
        const result = await response.json();
        console.log('Order Result:', result); // Debug log
        
        if (result.success) {
            showNotification(`Order #${result.order_id} created successfully!`, 'success');
            closeOrderModal();
            loadOrders();
            loadDashboardStats();
        } else {
            showNotification('Error creating order: ' + (result.error || 'Unknown error'), 'error');
        }
    } catch (error) {
        console.error('Order submission error:', error);
        showNotification('Error creating order', 'error');
    }
}

// Inventory Functions
async function loadInventory() {
    try {
        const response = await fetch('?action=get_inventory');
        const inventory = await response.json();
        displayInventory(inventory);
    } catch (error) {
        console.error('Error loading inventory:', error);
    }
}

function displayInventory(items) {
    const container = document.getElementById('inventory-table');
    if (!container) return;
    
    container.innerHTML = items.map(item => {
        const isLowStock = item.current_quantity <= item.reorder_level;
        return `
            <tr style="${isLowStock ? 'background: rgba(220, 53, 69, 0.1);' : ''}">
                <td>${item.name}</td>
                <td>${item.current_quantity}</td>
                <td>${item.unit}</td>
                <td>${item.reorder_level}</td>
                <td>
                    <span class="${isLowStock ? 'status-low' : 'status-good'}">
                        ${isLowStock ? 'Low Stock' : 'Good'}
                    </span>
                </td>
                <td>
                    <button class="btn btn-secondary btn-sm" onclick="updateStock(${item.id}, '${item.name}', ${item.current_quantity})">
                        <i class="fas fa-edit"></i> Update
                    </button>
                </td>
            </tr>
        `;
    }).join('');
}

function updateStock(id, name, currentQuantity) {
    const newQuantity = prompt(`Update stock for ${name}:`, currentQuantity);
    if (newQuantity === null || newQuantity === '') return;
    
    const quantity = parseInt(newQuantity);
    if (isNaN(quantity) || quantity < 0) {
        showNotification('Please enter valid quantity', 'error');
        return;
    }
    
    fetch('?action=update_inventory', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, quantity })
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            showNotification('Stock updated successfully!', 'success');
            loadInventory();
            loadDashboardStats();
        } else {
            showNotification('Error updating stock', 'error');
        }
    })
    .catch(error => {
        showNotification('Error updating stock', 'error');
    });
}

// Reports Functions
function selectDateRange() {
    const startDate = prompt('Enter start date (YYYY-MM-DD):');
    const endDate = prompt('Enter end date (YYYY-MM-DD):');
    if (startDate && endDate) {
        showNotification(`Date range selected: ${startDate} to ${endDate}`, 'success');
    }
}

async function exportPDF() {
    showNotification('Generating PDF report...', 'success');
    
    try {
        // Fetch real data from database
        const response = await fetch('?action=get_report_data');
        const data = await response.json();
        
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();
        
        // Header with logo color
        doc.setFillColor(253, 184, 39);
        doc.rect(0, 0, 210, 35, 'F');
        
        // Title
        doc.setFontSize(24);
        doc.setTextColor(255, 255, 255);
        doc.setFont(undefined, 'bold');
        doc.text('TIMEOUT CAFE', 105, 15, { align: 'center' });
        
        doc.setFontSize(14);
        doc.setFont(undefined, 'normal');
        doc.text('Sales & Analytics Report', 105, 25, { align: 'center' });
        
        // Date
        doc.setFontSize(9);
        doc.setTextColor(255, 255, 255);
        doc.text(`Generated: ${new Date().toLocaleDateString()} ${new Date().toLocaleTimeString()}`, 105, 31, { align: 'center' });
        
        // Reset to black text
        doc.setTextColor(0, 0, 0);
        
        // Revenue Section
        doc.setFontSize(16);
        doc.setFont(undefined, 'bold');
        doc.setTextColor(253, 184, 39);
        doc.text('Revenue Report', 20, 50);
        
        doc.setFontSize(11);
        doc.setFont(undefined, 'normal');
        doc.setTextColor(0, 0, 0);
        doc.text(`Total Revenue (This Month): ₹${parseFloat(data.revenue).toFixed(2)}`, 20, 60);
        
        // Best Selling Items
        doc.setFontSize(16);
        doc.setFont(undefined, 'bold');
        doc.setTextColor(253, 184, 39);
        doc.text('Best Selling Items', 20, 80);
        
        doc.setFontSize(10);
        doc.setFont(undefined, 'normal');
        doc.setTextColor(0, 0, 0);
        
        let yPos = 90;
        if (data.bestSelling && data.bestSelling.length > 0) {
            data.bestSelling.forEach((item, index) => {
                doc.text(`${index + 1}. ${item.name} - ${item.total_sold} sold`, 25, yPos);
                yPos += 7;
            });
        } else {
            doc.text('No sales data available', 25, yPos);
            yPos += 7;
        }
        
        // Sales Summary
        yPos += 10;
        doc.setFontSize(16);
        doc.setFont(undefined, 'bold');
        doc.setTextColor(253, 184, 39);
        doc.text('Sales Summary', 20, yPos);
        
        yPos += 10;
        doc.setFontSize(11);
        doc.setFont(undefined, 'normal');
        doc.setTextColor(0, 0, 0);
        
        doc.text(`Daily Total:`, 25, yPos);
        doc.setFont(undefined, 'bold');
        doc.text(`₹${parseFloat(data.dailyTotal).toFixed(2)}`, 130, yPos);
        
        yPos += 10;
        doc.setFont(undefined, 'normal');
        doc.text(`Weekly Total:`, 25, yPos);
        doc.setFont(undefined, 'bold');
        doc.text(`₹${parseFloat(data.weeklyTotal).toFixed(2)}`, 130, yPos);
        
        yPos += 10;
        doc.setFont(undefined, 'normal');
        doc.text(`Monthly Total:`, 25, yPos);
        doc.setFont(undefined, 'bold');
        doc.text(`₹${parseFloat(data.monthlyTotal).toFixed(2)}`, 130, yPos);
        
        // Footer
        doc.setFontSize(8);
        doc.setFont(undefined, 'italic');
        doc.setTextColor(128, 128, 128);
        doc.text('This report is confidential and intended for internal use only.', 105, 280, { align: 'center' });
        doc.text('Timeout Cafe Management System', 105, 285, { align: 'center' });
        
        // Save PDF
        const fileName = `Timeout-Cafe-Report-${new Date().toISOString().split('T')[0]}.pdf`;
        doc.save(fileName);
        
        setTimeout(() => {
            showNotification('PDF downloaded successfully!', 'success');
        }, 500);
    } catch (error) {
        console.error('PDF generation error:', error);
        showNotification('Error generating PDF: ' + error.message, 'error');
    }
}

// Utility Functions
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `notification ${type}`;
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 3000);
}

// Cart Modal Functions
function showCartModal() {
    updateCartModalDisplay();
    document.getElementById('cart-modal').classList.add('active');
}

function closeCartModal() {
    document.getElementById('cart-modal').classList.remove('active');
}

function updateCartCount() {
    const totalItems = currentOrderItems.reduce((sum, item) => sum + item.quantity, 0);
    const cartCountElem = document.getElementById('cart-count');
    if (cartCountElem) {
        cartCountElem.textContent = totalItems;
    }
}

function updateCartModalDisplay() {
    const container = document.getElementById('cart-modal-items');
    const countElem = document.getElementById('cart-modal-count');
    
    const totalItems = currentOrderItems.reduce((sum, item) => sum + item.quantity, 0);
    if (countElem) {
        countElem.textContent = totalItems;
    }
    
    if (currentOrderItems.length === 0) {
        container.innerHTML = '<p style="text-align: center; opacity: 0.6; padding: 2rem;">Your cart is empty</p>';
        document.getElementById('cart-subtotal').textContent = '0.00';
        document.getElementById('cart-tax').textContent = '0.00';
        document.getElementById('cart-total').textContent = '0.00';
        return;
    }
    
    container.innerHTML = currentOrderItems.map((item, index) => `
        <div style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 0; border-bottom: 1px solid var(--border-color);">
            <div style="flex: 1;">
                <div style="font-weight: 600; margin-bottom: 0.25rem;">${item.name}</div>
                <div style="font-size: 0.875rem; color: var(--text-light);">₹${item.price} each</div>
            </div>
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <button class="btn btn-secondary btn-sm" onclick="decreaseCartQuantity(${index})" style="padding: 0.25rem 0.5rem;">
                    <i class="fas fa-minus"></i>
                </button>
                <span style="font-weight: 600; min-width: 30px; text-align: center;">${item.quantity}</span>
                <button class="btn btn-secondary btn-sm" onclick="increaseCartQuantity(${index})" style="padding: 0.25rem 0.5rem;">
                    <i class="fas fa-plus"></i>
                </button>
                <button class="btn btn-danger btn-sm" onclick="removeCartItem(${index})" style="padding: 0.25rem 0.5rem;">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </div>
    `).join('');
    
    // Calculate totals
    const subtotal = currentOrderItems.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const tax = subtotal * 0.05;
    const total = subtotal + tax;
    
    document.getElementById('cart-subtotal').textContent = subtotal.toFixed(2);
    document.getElementById('cart-tax').textContent = tax.toFixed(2);
    document.getElementById('cart-total').textContent = total.toFixed(2);
}

function increaseCartQuantity(index) {
    currentOrderItems[index].quantity += 1;
    updateCartModalDisplay();
    updateCartCount();
}

function decreaseCartQuantity(index) {
    if (currentOrderItems[index].quantity > 1) {
        currentOrderItems[index].quantity -= 1;
        updateCartModalDisplay();
        updateCartCount();
    }
}

function removeCartItem(index) {
    currentOrderItems.splice(index, 1);
    updateCartModalDisplay();
    updateCartCount();
    showNotification('Item removed from cart', 'success');
}

function clearCart() {
    if (confirm('Clear all items from cart?')) {
        currentOrderItems = [];
        updateCartModalDisplay();
        updateCartCount();
        showNotification('Cart cleared', 'success');
    }
}

function proceedToCheckout() {
    if (currentOrderItems.length === 0) {
        showNotification('Your cart is empty!', 'error');
        return;
    }
    
    closeCartModal();
    
    // Calculate total with tax
    const subtotal = currentOrderItems.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    const tax = subtotal * 0.05;
    const total = subtotal + tax;
    
    document.getElementById('checkout-total').textContent = total.toFixed(2);
    document.getElementById('checkout-modal').classList.add('active');
}

function closeCheckoutModal() {
    document.getElementById('checkout-modal').classList.remove('active');
    document.getElementById('checkout-form').reset();
}

async function placeOrder() {
    const customerName = document.getElementById('checkout-customer-name').value.trim();
    const tableNumber = document.getElementById('checkout-table-number').value.trim();
    
    if (!customerName) {
        showNotification('Please enter customer name', 'error');
        return;
    }
    
    if (currentOrderItems.length === 0) {
        showNotification('Cart is empty!', 'error');
        return;
    }
    
    try {
        // Get first employee as default
        if (employees.length === 0) {
            await loadEmployees();
        }
        
        const employeeId = employees.length > 0 ? employees[0].id : 1;
        
        const response = await fetch('?action=create_order', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                customer_name: customerName,
                customer_phone: '',
                customer_email: '',
                employee_id: employeeId,
                payment_method: 'cash',
                items: currentOrderItems,
                table_number: tableNumber
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            showNotification(`Order #${result.order_id} placed successfully!`, 'success');
            closeCheckoutModal();
            currentOrderItems = [];
            updateCartCount();
            loadOrders();
            loadDashboardStats();
        } else {
            showNotification('Error placing order: ' + (result.error || 'Unknown error'), 'error');
        }
    } catch (error) {
        console.error('Order placement error:', error);
        showNotification('Error placing order', 'error');
    }
}

// Add missing modal functions
function showModal(modalId) {
    document.getElementById(modalId).classList.add('active');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('active');
}
