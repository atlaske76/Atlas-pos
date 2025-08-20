<?php
session_start();
include 'config.php';

// Query to fetch all products that are out of stock
$outOfStockQuery = "SELECT product_name, weight, supplier FROM products WHERE stock_level = 0";
$result = $conn->query($outOfStockQuery);
?>

<!-- Out of Stock Content -->
<div class="container">
    <h2 class="text-center mb-4">Out of Stock Products</h2>
    <?php if ($result && $result->num_rows > 0): ?>
        <table class="table table-bordered table-striped table-hover inventory-table">
            <thead class="table-primary">
                <tr>
                    <th>#</th>
                    <th>Product Name</th>
                    <th>Weight</th>
                    <th>Supplier</th>
                </tr>
            </thead>
            <tbody>
                <?php $count = 1; ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $count++; ?></td>
                        <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['weight']); ?></td>
                        <td><?php echo htmlspecialchars($row['supplier']); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="alert alert-warning text-center" role="alert">
            No products are currently out of stock.
        </div>
    <?php endif; ?>
    <div class="d-flex justify-content-center mt-3">
        <a href="<?php echo BASE_URL; ?>admin_dashboard.php" class="btn btn-primary">Back to Dashboard</a>
    </div>
</div>

<?php
$conn->close();
?>

<!-- Bootstrap CSS and JS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<style>
    body {
        padding: 20px;
        font-family: Arial, sans-serif;
        background-color: #f8f9fa;
    }
    .container {
        max-width: 800px;
        margin: 0 auto;
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    }
    .inventory-table th {
        background-color: #007bff;
        color: white;
    }
    .table-hover tbody tr:hover {
        background-color: #f1f1f1;
    }
    .btn-primary {
        background-color: #007bff;
        border: none;
    }
    .btn-primary:hover {
        background-color: #0056b3;
    }
    .text-center {
        color: #007bff;
    }
    .alert {
        margin-bottom: 20px;
    }
</style>