<?php
session_start();
include 'config.php';

$error_message = '';
$supplier = null;

// Check if supplier ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $error_message = "No supplier ID provided.";
} else {
    $id = $_GET['id'];

    // Fetch supplier details
    $sql = "SELECT * FROM suppliers WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $supplier = $result->fetch_assoc();
    } else {
        $error_message = "Supplier not found.";
    }
    $stmt->close();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $supplier) {
    $supplier_name = trim($_POST['supplier_name']);
    $contact = trim($_POST['contact']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);

    if (empty($supplier_name) || empty($contact)) {
        $error_message = "Supplier name and contact are required.";
    } else {
        $sql = "UPDATE suppliers SET supplier_name = ?, contact = ?, email = ?, address = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssi", $supplier_name, $contact, $email, $address, $id);

        if ($stmt->execute()) {
            // Success: Trigger JavaScript popup and redirect
            echo "<script>alert('Update successful'); window.location.href='/admin_dashboard.php';</script>";
            exit; // Stop further rendering
        } else {
            $error_message = "Error updating supplier: " . $conn->error;
        }

        $stmt->close();
    }
}

$conn->close();
?>

<!-- Edit Supplier Form Content -->
<div class="container">
    <h2 class="text-center mb-4">Edit Supplier</h2>
    <?php if ($error_message): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>
    <?php if ($supplier): ?>
        <form method="POST" action="" id="editSupplierForm" class="needs-validation" novalidate>
            <div class="mb-3">
                <label for="supplier_name" class="form-label">Supplier Name</label>
                <input type="text" id="supplier_name" name="supplier_name" class="form-control" value="<?php echo htmlspecialchars($supplier['supplier_name']); ?>" required>
                <div class="invalid-feedback">Please enter a supplier name.</div>
            </div>
            <div class="mb-3">
                <label for="contact" class="form-label">Contact</label>
                <input type="text" id="contact" name="contact" class="form-control" value="<?php echo htmlspecialchars($supplier['contact']); ?>" required>
                <div class="invalid-feedback">Please enter a contact number.</div>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($supplier['email']); ?>">
                <div class="invalid-feedback">Please enter a valid email address.</div>
            </div>
            <div class="mb-3">
                <label for="address" class="form-label">Address</label>
                <textarea id="address" name="address" class="form-control" rows="3"><?php echo htmlspecialchars($supplier['address']); ?></textarea>
                <div class="invalid-feedback">Please enter an address.</div>
            </div>
            <div class="d-flex justify-content-between">
                <button type="submit" class="btn btn-primary">Update Supplier</button>
                <button type="button" class="btn btn-secondary" onclick="window.location.href='/suppliers.php'">Cancel</button>
            </div>
        </form>
    <?php else: ?>
        <p class="text-center">No supplier data available to edit.</p>
    <?php endif; ?>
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
    .btn-primary {
        background-color: #007bff;
        border: none;
    }
    .btn-primary:hover {
        background-color: #0056b3;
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
    .form-label {
        color: #555;
        font-weight: bold;
    }
    .form-control {
        border: 1px solid #007bff;
    }
    .text-center {
        color: #007bff;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Bootstrap form validation
    const form = document.getElementById('editSupplierForm');
    if (form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    }
});
</script>