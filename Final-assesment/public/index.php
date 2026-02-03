<?php
require_once __DIR__ . '/../config/config.php';
requireLogin();

$user = getUserInfo();

// AJAX endpoint for product data
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest') {
    header('Content-Type: application/json');
    
    $search_name = $_GET['search_name'] ?? '';
    $category = $_GET['category'] ?? '';
    $min_price = $_GET['min_price'] ?? '';
    $max_price = $_GET['max_price'] ?? '';
    
    $sql = "SELECT * FROM products WHERE 1=1";
    $params = [];
    $types = "";
    
    if ($search_name !== '') {
        $sql .= " AND name LIKE ?";
        $params[] = "%$search_name%";
        $types .= "s";
    }
    
    if ($category !== '') {
        $sql .= " AND category = ?";
        $params[] = $category;
        $types .= "s";
    }
    
    if ($min_price !== '') {
        $sql .= " AND price >= ?";
        $params[] = $min_price;
        $types .= "d";
    }
    
    if ($max_price !== '') {
        $sql .= " AND price <= ?";
        $params[] = $max_price;
        $types .= "d";
    }
    
    $sql .= " ORDER BY created_at DESC";
    $stmt = $conn->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    
    echo json_encode(['success' => true, 'products' => $products]);
    exit();
}

// Regular page load
$cats = $conn->query("SELECT DISTINCT category FROM products");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Product Inventory</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f4f4f4;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        .header {
            background: #2c3e50;
            color: white;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .nav {
            margin: 15px 0;
            padding: 10px;
            background: #ecf0f1;
            border-radius: 5px;
        }
        
        .nav a {
            color: #2980b9;
            text-decoration: none;
            margin-right: 15px;
            padding: 5px 10px;
        }
        
        .nav a:hover {
            background: #bdc3c7;
            border-radius: 3px;
        }
        
        .search-form {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .search-form input, .search-form select {
            padding: 8px;
            margin: 5px;
            border: 1px solid #ddd;
            border-radius: 3px;
        }
        
        .btn {
            padding: 8px 15px;
            background: #3498db;
            color: white;
            border: none;
            border-radius: 3px;
            cursor: pointer;
        }
        
        .btn:hover {
            background: #2980b9;
        }
        
        .btn-secondary {
            background: #95a5a6;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        table th {
            background: #34495e;
            color: white;
            padding: 10px;
            text-align: left;
        }
        
        table td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }
        
        table tr:hover {
            background: #f5f5f5;
        }
        
        .actions a {
            color: #27ae60;
            text-decoration: none;
            margin-right: 10px;
        }
        
        .actions button {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 3px;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Product Inventory System</h1>
            <p>Welcome, <?php echo htmlspecialchars($user['username']); ?>!</p>
        </div>
        
        <div class="nav">
            <a href="add_product.php">➕ Add Product</a>
            <a href="logout.php">🚪 Logout</a>
        </div>
        
        <div class="search-form">
            <div id="searchFilters">
                <input type="text" id="searchName" placeholder="Search by name">
                
                <select id="category">
                    <option value="">All Categories</option>
                    <?php while ($c = $cats->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($c['category']); ?>">
                            <?php echo htmlspecialchars($c['category']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                
                <input type="number" step="0.01" id="minPrice" placeholder="Min Price">
                <input type="number" step="0.01" id="maxPrice" placeholder="Max Price">
                
                <button onclick="loadProducts()" class="btn">Search</button>
                <button onclick="resetFilters()" class="btn btn-secondary">Reset</button>
            </div>
        </div>
        
        <div id="productsContainer">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Category</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="productsTable">
                    <!-- Products will be loaded here via AJAX -->
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // Load products via AJAX
        function loadProducts() {
            const searchName = document.getElementById('searchName').value;
            const category = document.getElementById('category').value;
            const minPrice = document.getElementById('minPrice').value;
            const maxPrice = document.getElementById('maxPrice').value;
            
            const tableBody = document.getElementById('productsTable');
            
            // Build query string
            let query = '';
            if (searchName) query += `&search_name=${encodeURIComponent(searchName)}`;
            if (category) query += `&category=${encodeURIComponent(category)}`;
            if (minPrice) query += `&min_price=${encodeURIComponent(minPrice)}`;
            if (maxPrice) query += `&max_price=${encodeURIComponent(maxPrice)}`;
            
            fetch(`index.php?${query}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayProducts(data.products);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }
        
        // Reset filters
        function resetFilters() {
            document.getElementById('searchName').value = '';
            document.getElementById('category').value = '';
            document.getElementById('minPrice').value = '';
            document.getElementById('maxPrice').value = '';
            loadProducts();
        }
        
        // Display products
        function displayProducts(products) {
            const tableBody = document.getElementById('productsTable');
            
            if (products.length === 0) {
                tableBody.innerHTML = '<tr><td colspan="6">No products found</td></tr>';
                return;
            }
            
            let html = '';
            
            products.forEach(product => {
                html += `
                    <tr>
                        <td>${product.id}</td>
                        <td>${escapeHtml(product.name)}</td>
                        <td>$${parseFloat(product.price).toFixed(2)}</td>
                        <td>${product.quantity}</td>
                        <td>${escapeHtml(product.category)}</td>
                        <td class="actions">
                            <a href="edit_product.php?id=${product.id}">Edit</a>
                            <button onclick="deleteProduct(${product.id})">Delete</button>
                        </td>
                    </tr>
                `;
            });
            
            tableBody.innerHTML = html;
        }
        
        // Delete product via AJAX
        function deleteProduct(productId) {
            if (!confirm('Are you sure you want to delete this product?')) {
                return;
            }
            
            fetch('delete_product.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `id=${productId}`
            })
            .then(response => {
                if (response.ok) {
                    alert('Product deleted successfully!');
                    loadProducts(); // Refresh the list
                } else {
                    alert('Error deleting product');
                }
            })
            .catch(error => {
                alert('Network error');
                console.error('Error:', error);
            });
        }
        
        // Escape HTML to prevent XSS
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Load products on page load
        document.addEventListener('DOMContentLoaded', loadProducts);
        
        // Real-time search as user types
        let searchTimeout;
        ['searchName', 'category', 'minPrice', 'maxPrice'].forEach(id => {
            document.getElementById(id).addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(loadProducts, 500);
            });
        });
    </script>
</body>
</html>