<?php
require 'auth_guard.php'; // Ensures user is authenticated

// Restrict access to only admins
if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'owner') {
    header("Location: forbidden.php"); // Redirect if the user is not an admin
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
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
            overflow-y: auto; /* Enable vertical scrolling */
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

        .chart-container {
            width: 90%;
            margin: 20px auto;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <img src="airways_logo.jpg" alt="Agrovet Logo">
        <a href="#" class="active">Dashboard</a>
        <a href="suppliers.php">Suppliers</a>
        <a href="products_two.php">Inventory</a>
        <a href="invoices.php">Invoices</a>
        <a href="sales.php">Sales</a>
        <a href="finance.php">Financials</a>
        <a href="users.php">Users</a>
        <a href="customers.php">Customers</a>
        <a href="debts.php">Debts</a>
        <a href="user_account.php">Account</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <h2>Dashboard</h2>

        <div class="row">
            <div class="col-md-6">
                <div class="chart-container">
                    <h5 class="text-center">Total Sales (Last 6 Months)</h5>
                    <canvas id="salesBarChart"></canvas>
                </div>
            </div>
            <div class="col-md-6">
                <div class="chart-container">
                    <h5 class="text-center">Total Profit (Last 6 Months)</h5>
                    <canvas id="profitBarChart"></canvas>
                </div>
            </div>
            <div class="col-md-6">
                <div class="chart-container">
                    <h5 class="text-center">Total Sales (Last 7 Days)</h5>
                    <canvas id="salesLineChart"></canvas>
                </div>
            </div>
            <div class="col-md-6">
                <div class="chart-container">
                    <h5 class="text-center">Total Profit (Last 7 Days)</h5>
                    <canvas id="profitLineChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Fetch data from PHP backend
        fetch('fetch_dashboard_data.php')
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    alert("Error loading data: " + data.error);
                    return;
                }

                // Bar chart for total sales in the last 6 months
                new Chart(document.getElementById('salesBarChart'), {
                    type: 'bar',
                    data: {
                        labels: data.months,
                        datasets: [{
                            label: 'Total Sales',
                            data: data.sales_data,
                            backgroundColor: 'rgba(54, 162, 235, 0.5)',
                            borderColor: 'rgba(54, 162, 235, 1)',
                            borderWidth: 1
                        }]
                    },
                    options: { responsive: true, scales: { y: { beginAtZero: true } } }
                });

                // Bar chart for total profit in the last 6 months
                new Chart(document.getElementById('profitBarChart'), {
                    type: 'bar',
                    data: {
                        labels: data.months,
                        datasets: [{
                            label: 'Total Profit',
                            data: data.profit_data,
                            backgroundColor: 'rgba(75, 192, 192, 0.5)',
                            borderColor: 'rgba(75, 192, 192, 1)',
                            borderWidth: 1
                        }]
                    },
                    options: { responsive: true, scales: { y: { beginAtZero: true } } }
                });

                // Line chart for total sales in the last 7 days
                new Chart(document.getElementById('salesLineChart'), {
                    type: 'line',
                    data: {
                        labels: data.days,
                        datasets: [{
                            label: 'Total Sales',
                            data: data.sales_week_data,
                            borderColor: 'rgba(255, 99, 132, 1)',
                            backgroundColor: 'rgba(255, 99, 132, 0.2)',
                            fill: true
                        }]
                    }
                });

                // Line chart for total profit in the last 7 days
                new Chart(document.getElementById('profitLineChart'), {
                    type: 'line',
                    data: {
                        labels: data.days,
                        datasets: [{
                            label: 'Total Profit',
                            data: data.profit_week_data,
                            borderColor: 'rgba(153, 102, 255, 1)',
                            backgroundColor: 'rgba(153, 102, 255, 0.2)',
                            fill: true
                        }]
                    }
                });
            })
            .catch(error => console.error('Error fetching data:', error));
        
        // Add AJAX functionality for sidebar links
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarLinks = document.querySelectorAll('.sidebar a:not(.logout)');
            const mainContent = document.querySelector('.main-content');

            sidebarLinks.forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault(); // Prevent default link behavior

                    // Remove 'active' class from all links and add to clicked link
                    sidebarLinks.forEach(l => l.classList.remove('active'));
                    this.classList.add('active');

                    const url = this.getAttribute('href');
                    if (url && url !== '#') {
                        fetch(url)
                            .then(response => response.text())
                            .then(html => {
                                mainContent.innerHTML = html; // Load content into main area
                                // Re-run any scripts in the loaded content if needed
                                const scripts = mainContent.getElementsByTagName('script');
                                for (let script of scripts) {
                                    eval(script.innerHTML);
                                }
                            })
                            .catch(error => {
                                console.error('Error loading content:', error);
                                mainContent.innerHTML = '<h2>Error</h2><p>Failed to load content.</p>';
                            });
                    } else {
                        // Reload default dashboard content if "Dashboard" is clicked
                        location.reload();
                    }
                });
            });
        });
    </script>
</body>
</html>