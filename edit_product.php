<?php
session_start();
include 'config.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];

    // Fetch product details from the database
    $sql = "SELECT * FROM products WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
    } else {
        echo '<div class="alert alert-danger text-center">Product not found</div>';
        exit;
    }

    // Fetch suppliers from the database
    $suppliers = [];
    $supplier_sql = "SELECT supplier_name FROM suppliers";
    $supplier_result = $conn->query($supplier_sql);
    if ($supplier_result->num_rows > 0) {
        while ($row = $supplier_result->fetch_assoc()) {
            $suppliers[] = $row['supplier_name'];
        }
    }

    // Update product details
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $product_name = $_POST['product_name'] ?? '';
        $weight = $_POST['weight'] ?? '';
        $category = $_POST['category'] ?? '';
        $buying_price = $_POST['buying_price'] ?? '';
        $selling_price = $_POST['selling_price'] ?? '';
        $stock_level = $_POST['stock_level'] ?? '';
        $supplier = $_POST['supplier'] ?? '';
        $description = $_POST['description'] ?? '';
        $company = $_POST['company'] ?? '';

        // Generate new products_unique_key
        $products_unique_key = $product_name . '-' . $weight;

        if (empty($product_name) || empty($weight) || empty($category) || empty($supplier)) {
            echo '<div class="alert alert-danger text-center">All required fields must be filled.</div>';
        } else {
            // Start transaction to ensure both updates succeed or fail together
            $conn->begin_transaction();

            try {
                // Update products table
                $sql = "UPDATE products SET product_name = ?, products_unique_key = ?, weight = ?, category = ?, buying_price = ?, selling_price = ?, stock_level = ?, supplier = ?, description = ?, company = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssddisssi", $product_name, $products_unique_key, $weight, $category, $buying_price, $selling_price, $stock_level, $supplier, $description, $company, $id);
                $stmt->execute();

                // Update sales table (only name, weight, and key)
                $old_key = $product['products_unique_key']; // Original key before update
                $sales_sql = "UPDATE sales SET product_name = ?, product_unique_key = ?, weight = ? WHERE product_unique_key = ?";
                $sales_stmt = $conn->prepare($sales_sql);
                $sales_stmt->bind_param("ssss", $product_name, $products_unique_key, $weight, $old_key);
                $sales_stmt->execute();

                // Commit transaction
                $conn->commit();
                echo '<script>alert("Update successful"); window.location.href = "'.BASE_URL.'admin_dashboard.php";</script>';
            } catch (Exception $e) {
                // Rollback on error
                $conn->rollback();
                echo '<div class="alert alert-danger text-center">Error: ' . $e->getMessage() . '</div>';
            }
        }
    }

    $stmt->close();
} else {
    echo '<div class="alert alert-danger text-center">Invalid request</div>';
    exit;
}

$conn->close();
?>

<!-- Edit Product Content -->
<div class="container">
    <h2 class="text-center mb-4">Edit Product</h2>
    <form method="POST" action="" id="editProductForm" class="needs-validation" novalidate>
        <div class="mb-3">
            <label for="product_name" class="form-label">Product Name</label>
            <input type="text" id="product_name" name="product_name" class="form-control" value="<?php echo htmlspecialchars($product['product_name']); ?>" required>
            <div class="invalid-feedback">Please enter a product name.</div>
        </div>
        <div class="mb-3">
            <label for="weight" class="form-label">Weight</label>
            <input type="text" id="weight" name="weight" class="form-control" value="<?php echo htmlspecialchars($product['weight']); ?>" required>
            <div class="invalid-feedback">Please enter the weight.</div>
        </div>
        <div class="mb-3">
            <label for="category" class="form-label">Category</label>
            <select id="category" name="category" class="form-select" required>
                <option value="">Select Category</option>
                <option value="fertilizer" <?php echo $product['category'] === 'fertilizer' ? 'selected' : ''; ?>>Fertilizer</option>
                <option value="pesticide" <?php echo $product['category'] === 'pesticide' ? 'selected' : ''; ?>>Pesticide</option>
                <option value="public_health" <?php echo $product['category'] === 'public_health' ? 'selected' : ''; ?>>Public Health</option>
                <option value="seeds" <?php echo $product['category'] === 'seeds' ? 'selected' : ''; ?>>Seeds</option>
                <option value="feeds" <?php echo $product['category'] === 'feeds' ? 'selected' : ''; ?>>Feeds</option>
                <option value="medicine" <?php echo $product['category'] === 'medicine' ? 'selected' : ''; ?>>Medicine</option>
                <option value="poultry" <?php echo $product['category'] === 'poultry' ? 'selected' : ''; ?>>Poultry</option>
                <option value="fungicide" <?php echo $product['category'] === 'fungicide' ? 'selected' : ''; ?>>Fungicide</option>
                <option value="supplements" <?php echo $product['category'] === 'supplements' ? 'selected' : ''; ?>>Supplements</option>
                <option value="acaricides" <?php echo $product['category'] === 'acaricides' ? 'selected' : ''; ?>>Acaricides</option>
                <option value="equipment" <?php echo $product['category'] === 'equipment' ? 'selected' : ''; ?>>Equipment</option>
            </select>
            <div class="invalid-feedback">Please select a category.</div>
        </div>
        <div class="mb-3">
            <label for="buying_price" class="form-label">Buying Price</label>
            <input type="number" id="buying_price" name="buying_price" class="form-control" step="0.01" value="<?php echo htmlspecialchars($product['buying_price']); ?>">
        </div>
        <div class="mb-3">
            <label for="selling_price" class="form-label">Selling Price</label>
            <input type="number" id="selling_price" name="selling_price" class="form-control" step="0.01" value="<?php echo htmlspecialchars($product['selling_price']); ?>">
        </div>
        <div class="mb-3">
            <label for="stock_level" class="form-label">Stock Level</label>
            <input type="number" id="stock_level" name="stock_level" class="form-control" value="<?php echo htmlspecialchars($product['stock_level']); ?>">
        </div>
        <div class="mb-3">
            <label for="supplier" class="form-label">Supplier</label>
            <select id="supplier" name="supplier" class="form-select" required>
                <option value="">Select Supplier</option>
                <?php foreach ($suppliers as $supplier_option): ?>
                    <option value="<?php echo htmlspecialchars($supplier_option); ?>" <?php echo $product['supplier'] === $supplier_option ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($supplier_option); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="invalid-feedback">Please select a supplier.</div>
        </div>
        <div class="mb-3">
            <label for="description" class="form-label">Description</label>
            <textarea id="description" name="description" class="form-control" rows="5"><?php echo htmlspecialchars($product['description']); ?></textarea>
        </div>
        <div class="mb-3">
            <label for="company" class="form-label">Company</label>
            <input type="text" id="company" name="company" class="form-control" value="<?php echo htmlspecialchars($product['company']); ?>">
        </div>
        <div class="d-flex justify-content-between">
            <button type="submit" class="btn btn-success">Update Product</button>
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
    const form = document.getElementById('editProductForm');
    form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        form.classList.add('was-validated');
    });
});
</script>