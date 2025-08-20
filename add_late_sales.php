<?php
session_start();
include 'config.php';

$product_name = isset($_GET['product_name']) ? $_GET['product_name'] : '';
$product_unique_key = isset($_GET['product_unique_key']) ? $_GET['product_unique_key'] : '';
$weight = isset($_GET['weight']) ? $_GET['weight'] : '';

// Get the current stock level and buying price from the database
$stock_level = 0;
$buying_price_per_unit = 0;
if ($product_unique_key) {
    $sql_stock = "SELECT stock_level, buying_price FROM products WHERE products_unique_key = ?";
    $stmt_stock = $conn->prepare($sql_stock);
    $stmt_stock->bind_param("s", $product_unique_key);
    $stmt_stock->execute();
    $result_stock = $stmt_stock->get_result();
    if ($result_stock->num_rows > 0) {
        $row = $result_stock->fetch_assoc();
        $stock_level = $row['stock_level'];
        $buying_price_per_unit = $row['buying_price'];
    }
    $stmt_stock->close();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $transaction_date = $_POST['transaction_date'] ?? '';
    $product_name = $_POST['product_name'] ?? '';
    $product_unique_key = $_POST['product_unique_key'] ?? '';
    $weight = $_POST['weight'] ?? '';
    $quantity = $_POST['quantity'] ?? '';
    $total_amount = $_POST['total_amount'] ?? '';
    $payment_mode = $_POST['payment_mode'] ?? '';

    if (empty($transaction_date) || empty($quantity) || empty($total_amount) || empty($payment_mode)) {
        echo '<div class="alert alert-danger text-center">All required fields must be filled.</div>';
    } elseif ($quantity > $stock_level) {
        echo '<div class="alert alert-danger text-center">Quantity exceeds available stock level (' . $stock_level . ').</div>';
    } else {
        $formatted_date = date('d-m-Y', strtotime($transaction_date));

        $sql_count = "SELECT COUNT(*) as count FROM sales WHERE DATE(transaction_date) = ?";
        $stmt_count = $conn->prepare($sql_count);
        $stmt_count->bind_param("s", $transaction_date);
        $stmt_count->execute();
        $result_count = $stmt_count->get_result();
        $count = $result_count->fetch_assoc()['count'] + 1;
        $stmt_count->close();

        $transaction_id = $formatted_date . '/' . $count;
        $total_buying_price = $buying_price_per_unit * $quantity;

        $sql = "INSERT INTO sales (transaction_id, transaction_date, product_name, product_unique_key, weight, quantity, total_amount_paid, payment_method, buying_price) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssidsd", $transaction_id, $transaction_date, $product_name, $product_unique_key, $weight, $quantity, $total_amount, $payment_mode, $total_buying_price);

        if ($stmt->execute()) {
            $new_stock_level = $stock_level - $quantity;
            $sql_update_stock = "UPDATE products SET stock_level = ? WHERE products_unique_key = ?";
            $stmt_update = $conn->prepare($sql_update_stock);
            $stmt_update->bind_param("is", $new_stock_level, $product_unique_key);
            $stmt_update->execute();
            $stmt_update->close();

            if ($payment_mode === 'debt') {
                $_SESSION['debt_details'] = [
                    'transaction_id' => $transaction_id,
                    'transaction_date' => $transaction_date,
                    'product_name' => $product_name,
                    'product_unique_key' => $product_unique_key,
                    'weight' => $weight,
                    'quantity' => $quantity,
                    'total_amount' => $total_amount
                ];
                header('Location: add_debt.php');
                exit;
            } else {
                echo '<script>alert("Late sale added successfully!"); window.location.href = "'.BASE_URL.'admin_dashboard.php";</script>';
            }
        } else {
            echo '<div class="alert alert-danger text-center">Error adding sale: ' . $stmt->error . '</div>';
        }
        $stmt->close();
    }
}

$conn->close();
?>

<!-- Add Late Sale Content -->
<div class="container">
    <h2 class="text-center mb-4">Add Late Sale</h2>
    <form method="POST" action="" id="addLateSaleForm" class="needs-validation" novalidate>
        <div class="mb-3">
            <label for="transaction_date" class="form-label">Transaction Date</label>
            <input type="date" id="transaction_date" name="transaction_date" class="form-control" required>
            <div class="invalid-feedback">Please select a transaction date.</div>
        </div>
        <div class="mb-3">
            <label for="product_name" class="form-label">Product Name</label>
            <input type="text" id="product_name" name="product_name" class="form-control" value="<?php echo htmlspecialchars($product_name); ?>" readonly>
        </div>
        <div class="mb-3">
            <label for="product_unique_key" class="form-label">Product Unique Key</label>
            <input type="text" id="product_unique_key" name="product_unique_key" class="form-control" value="<?php echo htmlspecialchars($product_unique_key); ?>" readonly>
        </div>
        <div class="mb-3">
            <label for="weight" class="form-label">Weight</label>
            <input type="text" id="weight" name="weight" class="form-control" value="<?php echo htmlspecialchars($weight); ?>" readonly>
        </div>
        <div class="mb-3">
            <label for="quantity" class="form-label">Quantity (Stock: <?php echo $stock_level; ?>)</label>
            <input type="number" id="quantity" name="quantity" class="form-control" step="0.01" min="0.01" max="<?php echo $stock_level; ?>" required>
            <div class="invalid-feedback">Please enter a quantity within stock level (max <?php echo $stock_level; ?>).</div>
        </div>
        <div class="mb-3">
            <label for="total_amount" class="form-label">Total Amount</label>
            <input type="number" id="total_amount" name="total_amount" class="form-control" step="0.01" min="0" required>
            <div class="invalid-feedback">Please enter a valid total amount.</div>
        </div>
        <div class="mb-3">
            <label for="payment_mode" class="form-label">Payment Mode</label>
            <select id="payment_mode" name="payment_mode" class="form-select" required>
                <option value="">Select Payment Mode</option>
                <option value="cash">Cash</option>
                <option value="e-money">E-Money</option>
                <option value="debt">Debt</option>
                <option value="pending">Pending</option>
            </select>
            <div class="invalid-feedback">Please select a payment mode.</div>
        </div>
        <div class="d-flex justify-content-between">
            <button type="submit" class="btn btn-success">Save Late Sale</button>
            <a href="<?php echo BASE_URL;?>admin_dashboard.php" class="btn btn-secondary">Cancel</a>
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
    const form = document.getElementById('addLateSaleForm');
    const quantityField = document.getElementById('quantity');
    const stockLevel = <?php echo $stock_level; ?>;

    form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        form.classList.add('was-validated');
    });

    quantityField.addEventListener('input', function() {
        const quantity = parseFloat(this.value);
        if (quantity > stockLevel) {
            this.setCustomValidity('Quantity exceeds stock level.');
        } else {
            this.setCustomValidity('');
        }
    });
});
</script>