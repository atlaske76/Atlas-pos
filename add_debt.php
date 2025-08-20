<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['debt_details'])) {
    header('Location: add_sale.php');
    exit;
}

// Fetch customers for dropdown
$sql_customers = "SELECT name FROM customers ORDER BY name ASC";
$result_customers = $conn->query($sql_customers);

// Prefill debt details from session
$debt_details = $_SESSION['debt_details'];
$transaction_id = $debt_details['transaction_id'];
$transaction_date = $debt_details['transaction_date'];
$product_name = $debt_details['product_name'];
$product_unique_key = $debt_details['product_unique_key'];
$weight = $debt_details['weight'];
$quantity = $debt_details['quantity'];
$debt_amount = $debt_details['total_amount'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = $_POST['customer_name'] ?? '';

    if (empty($customer_name)) {
        $message = "Please select a customer.";
    } else {
        $sql = "INSERT INTO debts (transaction_id, customer_name, transaction_date, product_name, product_unique_key, weight, quantity, debt_amount) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssdd", $transaction_id, $customer_name, $transaction_date, $product_name, $product_unique_key, $weight, $quantity, $debt_amount);

        if ($stmt->execute()) {
            unset($_SESSION['debt_details']); // Clear session data
            echo '<script>alert("Debt recorded successfully!"); window.location.href = "'.BASE_URL.'admin_dashboard.php";</script>';
        } else {
            $message = "Error recording debt: " . $stmt->error;
        }
        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Debt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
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
</head>
<body>
    <div class="container">
        <h2 class="text-center mb-4">Record Debt</h2>

        <?php if (isset($message)): ?>
            <div class="alert <?php echo strpos($message, 'Error') !== false ? 'alert-danger' : 'alert-info'; ?> text-center">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" id="addDebtForm" class="needs-validation" novalidate>
            <div class="mb-3">
                <label for="transaction_id" class="form-label">Transaction ID</label>
                <input type="text" id="transaction_id" name="transaction_id" class="form-control" value="<?php echo htmlspecialchars($transaction_id); ?>" readonly>
            </div>
            <div class="mb-3">
                <label for="transaction_date" class="form-label">Transaction Date</label>
                <input type="text" id="transaction_date" name="transaction_date" class="form-control" value="<?php echo htmlspecialchars($transaction_date); ?>" readonly>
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
                <label for="quantity" class="form-label">Quantity</label>
                <input type="number" id="quantity" name="quantity" class="form-control" value="<?php echo htmlspecialchars($quantity); ?>" readonly>
            </div>
            <div class="mb-3">
                <label for="debt_amount" class="form-label">Debt Amount</label>
                <input type="number" id="debt_amount" name="debt_amount" class="form-control" value="<?php echo htmlspecialchars($debt_amount); ?>" readonly>
            </div>
            <div class="mb-3">
                <label for="customer_name" class="form-label">Customer Name</label>
                <select id="customer_name" name="customer_name" class="form-select" required>
                    <option value="">-- Select Customer --</option>
                    <?php while ($customer = $result_customers->fetch_assoc()): ?>
                        <option value="<?php echo htmlspecialchars($customer['name']); ?>">
                            <?php echo htmlspecialchars($customer['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <div class="invalid-feedback">Please select a customer.</div>
            </div>
            <div class="d-flex justify-content-between">
                <button type="submit" class="btn btn-success">Record Debt</button>
                <a href="/admin_dashboard.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('addDebtForm');

        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
    </script>
</body>
</html>