<?php
session_start();
include 'config.php';

$transaction_id = isset($_GET['transaction_id']) ? $_GET['transaction_id'] : '';

// Initialize variables with defaults
$transaction_date = '';
$product_name = '';
$product_unique_key = '';
$weight = '';
$quantity = '';
$total_amount_paid = '';
$payment_method = '';
$original_quantity = 0;
$buying_price_per_unit = 0;
$stock_level = 0;

// Fetch original sale details
if ($transaction_id) {
    $sql = "SELECT transaction_date, product_name, product_unique_key, weight, quantity, total_amount_paid, payment_method, buying_price 
            FROM sales WHERE transaction_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $transaction_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $sale = $result->fetch_assoc();
        $transaction_date = $sale['transaction_date'];
        $product_name = $sale['product_name'];
        $product_unique_key = $sale['product_unique_key'];
        $weight = $sale['weight'];
        $quantity = $sale['quantity'];
        $original_quantity = $sale['quantity'];
        $total_amount_paid = $sale['total_amount_paid'];
        $payment_method = $sale['payment_method'];
    } else {
        echo '<div class="alert alert-danger text-center">Sale not found</div>';
        exit;
    }
    $stmt->close();

    // Fetch current stock level and buying price from products
    $sql_product = "SELECT stock_level, buying_price FROM products WHERE products_unique_key = ?";
    $stmt_product = $conn->prepare($sql_product);
    $stmt_product->bind_param("s", $product_unique_key);
    $stmt_product->execute();
    $result_product = $stmt_product->get_result();
    if ($result_product->num_rows > 0) {
        $product = $result_product->fetch_assoc();
        $stock_level = $product['stock_level'];
        $buying_price_per_unit = $product['buying_price']; // Use per-unit price from products
    }
    $stmt_product->close();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $transaction_date = $_POST['transaction_date'] ?? '';
    $product_name = $_POST['product_name'] ?? '';
    $product_unique_key = $_POST['product_unique_key'] ?? '';
    $weight = $_POST['weight'] ?? '';
    $quantity = $_POST['quantity'] ?? '';
    $total_amount_paid = $_POST['total_amount_paid'] ?? '';
    $payment_method = $_POST['payment_method'] ?? '';

    if (empty($transaction_date) || empty($quantity) || empty($total_amount_paid) || empty($payment_method)) {
        echo '<div class="alert alert-danger text-center">All required fields must be filled.</div>';
    } else {
        // Calculate quantity difference and adjust stock
        $quantity_diff = $quantity - $original_quantity;
        $new_stock_level = $stock_level - $quantity_diff;

        if ($new_stock_level < 0) {
            echo '<div class="alert alert-danger text-center">New quantity exceeds available stock (' . $stock_level . ').</div>';
        } else {
            $total_buying_price = $buying_price_per_unit * $quantity; // Total based on per-unit price from products

            // Check if buying price exceeds total amount paid
            if ($total_buying_price > $total_amount_paid) {
                echo '<div class="alert alert-warning text-center">Warning: Total buying price (' . $total_buying_price . ') exceeds total amount paid (' . $total_amount_paid . '). Please verify.</div>';
            } else {
                // Start transaction
                $conn->begin_transaction();
                try {
                    // Update sales table
                    $sql_update_sale = "UPDATE sales SET transaction_date = ?, product_name = ?, product_unique_key = ?, weight = ?, quantity = ?, total_amount_paid = ?, payment_method = ?, buying_price = ? WHERE transaction_id = ?";
                    $stmt_update_sale = $conn->prepare($sql_update_sale);
                    $stmt_update_sale->bind_param("ssssdddss", $transaction_date, $product_name, $product_unique_key, $weight, $quantity, $total_amount_paid, $payment_method, $total_buying_price, $transaction_id);
                    $stmt_update_sale->execute();

                    // Update stock level in products table
                    $sql_update_stock = "UPDATE products SET stock_level = ? WHERE products_unique_key = ?";
                    $stmt_update_stock = $conn->prepare($sql_update_stock);
                    $stmt_update_stock->bind_param("is", $new_stock_level, $product_unique_key);
                    $stmt_update_stock->execute();

                    $conn->commit();
                    echo '<script>alert("Sale updated successfully!"); window.location.href = "'.BASE_URL.'admin_dashboard.php";</script>';
                } catch (Exception $e) {
                    $conn->rollback();
                    echo '<div class="alert alert-danger text-center">Error updating sale: ' . $e->getMessage() . '</div>';
                }
            }
        }
    }
}

$conn->close();
?>

<!-- Edit Sale Content -->
<div class="container">
    <h2 class="text-center mb-4">Edit Sale</h2>
    <form method="POST" action="" id="editSaleForm" class="needs-validation" novalidate>
        <input type="hidden" name="transaction_id" value="<?php echo htmlspecialchars($transaction_id); ?>">
        <div class="mb-3">
            <label for="transaction_date" class="form-label">Transaction Date</label>
            <input type="date" id="transaction_date" name="transaction_date" class="form-control" value="<?php echo htmlspecialchars($transaction_date); ?>" required>
            <div class="invalid-feedback">Please select a transaction date.</div>
        </div>
        <div class="mb-3">
            <label for="product_name" class="form-label">Product Name</label>
            <input type="text" id="product_name" name="product_name" class="form-control" value="<?php echo htmlspecialchars($product_name); ?>" required>
            <div class="invalid-feedback">Please enter a product name.</div>
        </div>
        <div class="mb-3">
            <label for="product_unique_key" class="form-label">Product Unique Key</label>
            <input type="text" id="product_unique_key" name="product_unique_key" class="form-control" value="<?php echo htmlspecialchars($product_unique_key); ?>" required>
            <div class="invalid-feedback">Please enter a product unique key.</div>
        </div>
        <div class="mb-3">
            <label for="weight" class="form-label">Weight</label>
            <input type="text" id="weight" name="weight" class="form-control" value="<?php echo htmlspecialchars($weight); ?>" required>
            <div class="invalid-feedback">Please enter the weight.</div>
        </div>
        <div class="mb-3">
            <label for="quantity" class="form-label">Quantity (Current Stock: <?php echo $stock_level; ?>)</label>
            <input type="number" id="quantity" name="quantity" class="form-control" step="0.01" min="0" value="<?php echo htmlspecialchars($quantity); ?>" required>
            <div class="invalid-feedback">Please enter a valid quantity.</div>
        </div>
        <div class="mb-3">
            <label for="total_amount_paid" class="form-label">Total Amount Paid</label>
            <input type="number" id="total_amount_paid" name="total_amount_paid" class="form-control" step="0.01" min="0" value="<?php echo htmlspecialchars($total_amount_paid); ?>" required>
            <div class="invalid-feedback">Please enter a valid total amount.</div>
        </div>
        <div class="mb-3">
            <label for="payment_method" class="form-label">Payment Method</label>
            <select id="payment_method" name="payment_method" class="form-select" required>
                <option value="">Select Payment Method</option>
                <option value="cash" <?php if ($payment_method == 'cash') echo 'selected'; ?>>Cash</option>
                <option value="e-money" <?php if ($payment_method == 'e-money') echo 'selected'; ?>>E-Money</option>
                <option value="debt" <?php if ($payment_method == 'debt') echo 'selected'; ?>>Debt</option>
                <option value="pending" <?php if ($payment_method == 'pending') echo 'selected'; ?>>Pending</option>
            </select>
            <div class="invalid-feedback">Please select a payment method.</div>
        </div>
        <div class="d-flex justify-content-between">
            <button type="submit" class="btn btn-success">Save Changes</button>
            <a href="/admin_dashboard.php" class="btn btn-secondary">Cancel</a>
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
        max-width: 600px;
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
    .form-control, .form-select {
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
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('editSaleForm');
    const quantityField = document.getElementById('quantity');
    const totalAmountField = document.getElementById('total_amount_paid');
    const stockLevel = <?php echo $stock_level; ?>;
    const originalQuantity = <?php echo $original_quantity; ?>;
    const buyingPricePerUnit = <?php echo $buying_price_per_unit; ?>;

    form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        form.classList.add('was-validated');
    });

    quantityField.addEventListener('input', function() {
        const newQuantity = parseFloat(this.value) || 0;
        const quantityDiff = newQuantity - originalQuantity;
        const newStockLevel = stockLevel - quantityDiff;
        const totalBuyingPrice = buyingPricePerUnit * newQuantity;
        const totalAmountPaid = parseFloat(totalAmountField.value) || 0;

        if (newStockLevel < 0) {
            this.setCustomValidity('New quantity would reduce stock below zero.');
        } else if (totalBuyingPrice > totalAmountPaid && totalAmountPaid > 0) {
            this.setCustomValidity('Total buying price (' + totalBuyingPrice + ') exceeds total amount paid (' + totalAmountPaid + ').');
        } else {
            this.setCustomValidity('');
        }
    });

    totalAmountField.addEventListener('input', function() {
        const totalAmountPaid = parseFloat(this.value) || 0;
        const newQuantity = parseFloat(quantityField.value) || 0;
        const totalBuyingPrice = buyingPricePerUnit * newQuantity;

        if (totalBuyingPrice > totalAmountPaid && totalAmountPaid > 0) {
            quantityField.setCustomValidity('Total buying price (' + totalBuyingPrice + ') exceeds total amount paid (' + totalAmountPaid + ').');
        } else {
            quantityField.setCustomValidity('');
        }
    });
});
</script>