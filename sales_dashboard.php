<?php
session_start();
include __DIR__ . '/config.php';

// Redirect unauthorized users
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Fetch dashboard stats
function getDashboardStats($conn) {
    $today = date('Y-m-d');
    $sql = "SELECT 
                COALESCE(SUM(total_amount_paid), 0) as total_sales,
                COALESCE(SUM(CASE WHEN payment_method = 'cash' THEN total_amount_paid ELSE 0 END), 0) as cash_sales,
                COALESCE(SUM(CASE WHEN payment_method = 'e-money' THEN total_amount_paid ELSE 0 END), 0) as emoney_sales,
                COALESCE(SUM(CASE WHEN payment_method = 'debt' THEN total_amount_paid ELSE 0 END), 0) as debt_sales
            FROM sales 
            WHERE DATE(transaction_date) = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats = $result->fetch_assoc();
    // Cast to floats to ensure consistency
    $stats['total_sales'] = (float)$stats['total_sales'];
    $stats['cash_sales'] = (float)$stats['cash_sales'];
    $stats['emoney_sales'] = (float)$stats['emoney_sales'];
    $stats['debt_sales'] = (float)$stats['debt_sales'];
    return $stats;
}

$stats = getDashboardStats($conn);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: Arial, sans-serif; background-color: #f8f9fa; display: flex; }
        .sidebar { width: 220px; background-color: #007bff; color: white; padding: 20px; height: 100vh; position: fixed; }
        .sidebar img { width: 100px; display: block; margin-bottom: 20px; }
        .sidebar a { display: block; color: white; text-decoration: none; margin: 10px 0; padding: 8px; border-radius: 5px; }
        .sidebar a:hover { background-color: #0056b3; }
        .logout { background-color: #dc3545; padding: 5px 10px; border-radius: 4px; display: inline-block; margin-top: 20px; }
        .main-content { margin-left: 240px; padding: 20px; width: 100%; }
        .sales-container { width: 90%; margin: 20px auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 0 10px rgba(0, 0, 0, 0.1); }
        .sales-card { background: #fff; border: 1px solid #007bff; border-radius: 5px; padding: 15px; text-align: center; }
        .sales-card h5 { color: #007bff; }
        .spinner-container { display: flex; justify-content: center; padding: 20px; }
        .alert { margin: 10px 0; }
    </style>
</head>
<body>
    <!-- Sidebar (fixed, loads once) -->
    <div class="sidebar">
        <img src="airways_logo.jpg" alt="Agrovet Logo">
        <a href="#" class="active" data-url="dashboard">Dashboard</a>
        <a href="#" data-url="sales_inventory.php">Inventory</a>
        <a href="#" data-url="salesperson_sales.php">Sales</a>
        <a href="#" data-url="sales_debts.php">Debts</a>
        <a href="#" data-url="user_account.php">Account</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>

    <!-- Main Content (dynamically updated) -->
    <div class="main-content" id="main-content">
        <!-- Default dashboard content -->
        <h2>Sales Dashboard</h2>
        <div class="sales-container">
            <h5 class="text-center">Today's Sales (<?= date('Y-m-d') ?>)</h5>
            <div class="row mt-4">
                <div class="col-md-3">
                    <div class="sales-card">
                        <h5>Total Sales</h5>
                        <p class="fs-4"><?= number_format($stats['total_sales'] ?? 0, 2) ?></p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="sales-card">
                        <h5>Cash Sales</h5>
                        <p class="fs-4"><?= number_format($stats['cash_sales'] ?? 0, 2) ?></p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="sales-card">
                        <h5>E-Money Sales</h5>
                        <p class="fs-4"><?= number_format($stats['emoney_sales'] ?? 0, 2) ?></p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="sales-card">
                        <h5>Debt Sales</h5>
                        <p class="fs-4"><?= number_format($stats['debt_sales'] ?? 0, 2) ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebarLinks = document.querySelectorAll('.sidebar a:not(.logout)');
        const mainContent = document.getElementById('main-content');

        // Load content via AJAX
        function loadContent(url) {
            // Show loading spinner
            mainContent.innerHTML = `
                <div class="spinner-container">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            `;

            // Dashboard (special case - no AJAX needed)
            if (url === 'dashboard') {
                fetchDashboardStats();
                return;
            }

            // Other pages (Debts, Inventory, etc.)
            fetch(url, {
                method: 'GET',
                headers: { 'Accept': 'text/html', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
            .then(response => {
                console.log('Fetch response status for', url, ':', response.status);
                if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
                return response.text();
            })
            .then(html => {
                mainContent.innerHTML = html;
                reinitializeScripts();
            })
            .catch(error => {
                console.error('Error loading', url, ':', error);
                mainContent.innerHTML = `
                    <div class="alert alert-danger">
                        Failed to load content.<br>
                        ${error.message}
                    </div>
                `;
            });
        }

        // Fetch dashboard stats
        function fetchDashboardStats() {
            fetch('get_dashboard_stats.php')
                .then(response => {
                    console.log('Dashboard stats response status:', response.status);
                    if (!response.ok) throw new Error(`HTTP error! Status: ${response.status}`);
                    return response.json();
                })
                .then(stats => {
                    console.log('Dashboard stats received:', stats);
                    // Convert strings to numbers
                    const total_sales = parseFloat(stats.total_sales || 0);
                    const cash_sales = parseFloat(stats.cash_sales || 0);
                    const emoney_sales = parseFloat(stats.emoney_sales || 0);
                    const debt_sales = parseFloat(stats.debt_sales || 0);
                    mainContent.innerHTML = `
                        <h2>Sales Dashboard</h2>
                        <div class="sales-container">
                            <h5 class="text-center">Today's Sales (${new Date().toISOString().split('T')[0]})</h5>
                            <div class="row mt-4">
                                <div class="col-md-3">
                                    <div class="sales-card">
                                        <h5>Total Sales</h5>
                                        <p class="fs-4">${total_sales.toFixed(2)}</p>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="sales-card">
                                        <h5>Cash Sales</h5>
                                        <p class="fs-4">${cash_sales.toFixed(2)}</p>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="sales-card">
                                        <h5>E-Money Sales</h5>
                                        <p class="fs-4">${emoney_sales.toFixed(2)}</p>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="sales-card">
                                        <h5>Debt Sales</h5>
                                        <p class="fs-4">${debt_sales.toFixed(2)}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                })
                .catch(error => {
                    console.error('Error loading dashboard stats:', error);
                    mainContent.innerHTML = '<div class="alert alert-danger">Failed to load dashboard data: ' + error.message + '</div>';
                });
        }

        // Reinitialize scripts for dynamically loaded content
        function reinitializeScripts() {
            // Handle inventory search form
            const inventorySearchForm = document.getElementById('searchForm');
            if (inventorySearchForm) {
                inventorySearchForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    console.log('Inventory search form submitted');
                    const searchValue = document.querySelector('input[name="search"]').value;
                    loadContent(`sales_inventory.php?search=${encodeURIComponent(searchValue)}`);
                });
            }

            // Handle debts search form
            const debtSearchForm = document.getElementById('debt-search-form');
            if (debtSearchForm) {
                debtSearchForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    console.log('Debt search form submitted');
                    const searchValue = document.querySelector('input[name="search"]').value;
                    loadContent(`sales_debts.php?search=${encodeURIComponent(searchValue)}`);
                });
            }
        }

        // Sidebar link click handlers
        sidebarLinks.forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                console.log('Sidebar link clicked:', this.getAttribute('data-url'));
                sidebarLinks.forEach(l => l.classList.remove('active'));
                this.classList.add('active');
                const url = this.getAttribute('data-url');
                loadContent(url);
            });
        });
    });
    </script>
</body>
</html>