<?php
session_start();
include 'config.php';

$product_name = $_GET['product_name'] ?? '';
$product_unique_key = $_GET['product_unique_key'] ?? '';
$weight = $_GET['weight'] ?? '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quantityChange = $_POST['restock_quantity'] ?? '';

    if (empty($quantityChange) || !is_numeric($quantityChange)) {
        $error_message = "Please enter a valid numeric quantity.";
    } else {
        $quantityChange = (int)$quantityChange; // Convert to integer

        // Update the stock_level in the products table (can be positive or negative)
        $updateSql = "UPDATE products SET stock_level = stock_level + ? WHERE products_unique_key = ?";
        $stmt = $conn->prepare($updateSql);
        $stmt->bind_param("is", $quantityChange, $product_unique_key);

        if ($stmt->execute()) {
            $message = $quantityChange >= 0 ? "Restock successful!" : "Restock successful!";
            echo "<script>alert('$message'); window.location.href ='".BASE_URL."admin_dashboard.php';</script>";
            exit; // Stop further rendering
        } else {
            $error_message = "Failed to update stock: " . $conn->error;
        }
        $stmt->close();
    }
}

$conn->close();
?>

<!-- Restock Save Content -->
<div class="container">
    <h2 class="text-center mb-4">Adjust Stock</h2>
    <?php if ($error_message): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>
    <form method="POST" action="" id="restockSaveForm" class="needs-validation" novalidate>
        <div class="mb-3">
            <label for="product_name" class="form-label">Product Name</label>
            <input type="text" id="product_name" name="product_name" class="form-control" value="<?php echo htmlspecialchars($product_name); ?>" readonly>
        </div>
        <div class="mb-3">
            <label for="product_unique_key" class="form-label">Unique Key</label>
            <input type="text" id="product_unique_key" name="product_unique_key" class="form-control" value="<?php echo htmlspecialchars($product_unique_key); ?>" readonly>
        </div>
        <div class="mb-3">
            <label for="weight" class="form-label">Weight</label>
            <input type="text" id="weight" name="weight" class="form-control" value="<?php echo htmlspecialchars($weight); ?>" readonly>
        </div>
        <div class="mb-3">
            <label for="restock_quantity" class="form-label">Stock Adjustment</label>
            <input type="number" id="restock_quantity" name="restock_quantity" class="form-control" placeholder="Enter quantity (positive to add, negative to subtract)" required>
            <div class="invalid-feedback">Please enter a valid number.</div>
            <small class="form-text text-muted">Use positive numbers to increase stock, negative to decrease.</small>
        </div>
        <div class="d-flex justify-content-between">
            <button type="submit" class="btn btn-success">Save</button>
            <button type="button" class="btn btn-secondary" onclick="window.location.href='<?php echo BASE_URL; ?>admin_dashboard.php'">Cancel</button>
        </div>
    </form>
</div>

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
        max-width: 500px;
        margin: 0 auto;
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    }
    .form-label {
        color: #555;
        font-weight: bold;
    }
    .form-control[readonly] {
        background-color: #e9ecef;
        cursor: not-allowed;
    }
    .form-control {
        border: 1px solid #007bff;
    }
    .btn-success {
        background-color: #28a745;
        border: none;
    }
    .btn-success:hover {
        background-color: #218838;
    }
    .btn-secondary {
        background-color: #6c757d;
        border: none;
    }
    .btn-secondary:hover {
        background-color: #5a6268;
    }
    .alert {
        margin-bottom: 20px;
    }
    .text-center {
        color: #007bff;
    }
    .form-text {
        font-size: 0.9em;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('restockSaveForm');
    form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        form.classList.add('was-validated');
    });
});
</script>