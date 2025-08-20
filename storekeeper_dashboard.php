<?php
session_start();
include 'config.php';

// Check if user is logged in (role validated by login.php)
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'Storekeeper';

// Fetch dashboard stats
// 1. Total out-of-stock items (stock_level = 0)
$sql_out_of_stock = "SELECT COUNT(*) as out_of_stock FROM products WHERE stock_level = 0";
$result_out_of_stock = $conn->query($sql_out_of_stock);
$out_of_stock = $result_out_of_stock->fetch_assoc()['out_of_stock'] ?? 0;

// 2. Total number of products
$sql_total_products = "SELECT COUNT(*) as total_products FROM products";
$result_total_products = $conn->query($sql_total_products);
$total_products = $result_total_products->fetch_assoc()['total_products'] ?? 0;

// 3. Total number of items (sum of stock_level)
$sql_total_items = "SELECT SUM(stock_level) as total_items FROM products";
$result_total_items = $conn->query($sql_total_items);
$total_items = $result_total_items->fetch_assoc()['total_items'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Storekeeper Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            display: flex;
        }

        .sidebar {
            width: 220px;
            background-color: #007bff;
            color: white;
            padding: 20px;
            height: 100vh;
            position: fixed;
        }

        .sidebar img {
            width: 100px;
            display: block;
            margin-bottom: 20px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            margin: 10px 0;
            padding: 8px;
            border-radius: 5px;
        }

        .sidebar a:hover {
            background-color: #0056b3;
        }

        .logout {
            background-color: #dc3545;
            padding: 5px 10px;
            border-radius: 4px;
            display: inline-block;
            margin-top: 20px;
        }

        .main-content {
            margin-left: 240px;
            padding: 20px;
            width: 100%;
        }

        .stats-container {
            width: 90%;
            margin: 20px auto;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        .stats-card {
            background: #fff;
            border: 1px solid #007bff;
            border-radius: 5px;
            padding: 15px;
            text-align: center;
        }

        .stats-card h5 {
            color: #007bff;
        }

        .stats-card .btn {
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <img src="airways_logo.jpg" alt="Agrovet Logo">
        <a href="#" class="active" data-url="default">Dashboard</a>
        <a href="#" data-url="inventory.php">Inventory</a>
        <a href="#" data-url="storekeeper_invoices.php">Invoices</a>
        <a href="#" data-url="storekeeper_restock.php">Restock</a>
        <a href="#" data-url="storekeeper_place_order.php">Place Order</a>
        <a href="#" data-url="account.php">Account</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h2>Storekeeper Dashboard</h2>

        <!-- Default Stats -->
        <div class="stats-container">
            <h5 class="text-center">Inventory Overview</h5>
            <div class="row mt-4">
                <div class="col-md-3">
                    <div class="stats-card">
                        <h5>Out of Stock Items</h5>
                        <p class="fs-4"><?php echo number_format($out_of_stock); ?></p>
                        <button class="btn btn-primary" data-url="storekeeper_out_of_stock.php" onclick="loadContent(this.getAttribute('data-url'))">View Out of Stock</button>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <h5>Total Products</h5>
                        <p class="fs-4"><?php echo number_format($total_products); ?></p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stats-card">
                        <h5>Total Items in Stock</h5>
                        <p class="fs-4"><?php echo number_format($total_items); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebarLinks = document.querySelectorAll('.sidebar a:not(.logout)');
        const mainContent = document.querySelector('.main-content');

        window.loadContent = function(url, data = {}) {
            console.log('Loading content for URL:', url, 'with data:', data);
            const formData = new FormData();
            for (const key in data) {
                formData.append(key, data[key]);
            }

            fetch(url === 'default' ? window.location.href : url, {
                method: 'POST',
                body: url === 'default' ? null : formData,
                credentials: 'same-origin'
            })
            .then(response => {
                console.log('Fetch response status for', url, ':', response.status);
                if (!response.ok) throw new Error(`Network response was not ok: ${response.status}`);
                return response.text();
            })
            .then(html => {
                mainContent.innerHTML = url === 'default' ? getDefaultContent() : html;
                reinitializeScripts();
            })
            .catch(error => {
                console.error('Error loading', url, ':', error);
                mainContent.innerHTML = '<h2>Error</h2><p>Failed to load content: ' + error.message + '</p>';
            });
        };

        function getDefaultContent() {
            return `
                <h2>Storekeeper Dashboard</h2>
                <div class="stats-container">
                    <h5 class="text-center">Inventory Overview</h5>
                    <div class="row mt-4">
                        <div class="col-md-3">
                            <div class="stats-card">
                                <h5>Out of Stock Items</h5>
                                <p class="fs-4"><?php echo number_format($out_of_stock); ?></p>
                                <button class="btn btn-primary" data-url="storekeeper_out_of_stock.php" onclick="loadContent(this.getAttribute('data-url'))">View Out of Stock</button>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stats-card">
                                <h5>Total Products</h5>
                                <p class="fs-4"><?php echo number_format($total_products); ?></p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stats-card">
                                <h5>Total Items in Stock</h5>
                                <p class="fs-4"><?php echo number_format($total_items); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        function reinitializeScripts() {
            // Handle inventory search form
            const inventorySearchForm = document.getElementById('searchForm');
            if (inventorySearchForm) {
                inventorySearchForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    console.log('Inventory search form submitted');
                    const searchValue = document.querySelector('input[name="search"]').value;
                    window.loadContent('inventory.php', { search: searchValue });
                });
            }

            // Reattach event listeners to buttons after content load
            const buttons = document.querySelectorAll('.stats-card .btn');
            buttons.forEach(button => {
                button.addEventListener('click', function() {
                    console.log('Button clicked:', this.getAttribute('data-url'));
                    window.loadContent(this.getAttribute('data-url'));
                });
            });
        }

        sidebarLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                console.log('Sidebar link clicked:', this.getAttribute('data-url'));
                sidebarLinks.forEach(l => l.classList.remove('active'));
                this.classList.add('active');
                const url = this.getAttribute('data-url');
                window.loadContent(url);
            });
        });

        reinitializeScripts(); // Initial load
    });
    </script>
</body>
</html>

<?php
$conn->close();
?>