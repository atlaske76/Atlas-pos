<?php
session_start();
include 'config.php';

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $supplier_name = trim($_POST['supplier_name']);
    $contact = trim($_POST['contact']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);

    if (empty($supplier_name) || empty($contact)) {
        $error_message = "Supplier name and contact are required.";
    } else {
        $sql = "INSERT INTO suppliers (supplier_name, contact, email, address) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ssss', $supplier_name, $contact, $email, $address);

        if ($stmt->execute()) {
            $success_message = "Supplier added successfully!";
            $_POST = array(); // Clear form fields after success
        } else {
            $error_message = "Error adding supplier: " . $conn->error;
        }

        $stmt->close();
    }
}

$conn->close();
?>

<!-- Add Supplier Form Content -->
<div class="container">
    <h2 class="text-center mb-4">Add Supplier</h2>
    <?php if ($success_message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($success_message); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <?php if ($error_message): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>
    <form method="POST" action="" id="addSupplierForm" class="needs-validation" novalidate>
        <div class="mb-3">
            <label for="supplier_name" class="form-label">Supplier Name</label>
            <input type="text" id="supplier_name" name="supplier_name" class="form-control" value="<?php echo isset($_POST['supplier_name']) ? htmlspecialchars($_POST['supplier_name']) : ''; ?>" required>
            <div class="invalid-feedback">Please enter a supplier name.</div>
        </div>
        <div class="mb-3">
            <label for="contact" class="form-label">Contact</label>
            <input type="text" id="contact" name="contact" class="form-control" value="<?php echo isset($_POST['contact']) ? htmlspecialchars($_POST['contact']) : ''; ?>" required>
            <div class="invalid-feedback">Please enter a contact number.</div>
        </div>
        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input type="email" id="email" name="email" class="form-control" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            <div class="invalid-feedback">Please enter a valid email address.</div>
        </div>
        <div class="mb-3">
            <label for="address" class="form-label">Address</label>
            <textarea id="address" name="address" class="form-control" rows="3"><?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?></textarea>
            <div class="invalid-feedback">Please enter an address.</div>
        </div>
        <div class="d-flex justify-content-between">
            <button type="submit" class="btn btn-primary">Add Supplier</button>
            <button type="button" class="btn btn-secondary" onclick="window.location.href='<?php echo BASE_URL ?>admin_dashboard.php'">Cancel</button>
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
    const form = document.getElementById('addSupplierForm');
    form.addEventListener('submit', function(event) {
        if (!form.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        form.classList.add('was-validated');
    });

    // Auto-close success message after 3 seconds and refresh parent window
    const successAlert = document.querySelector('.alert-success');
    if (successAlert) {
        setTimeout(function() {
            successAlert.classList.remove('show');
            setTimeout(() => {
                successAlert.remove();
                window.opener.location.reload(); // Refresh parent window
                window.close(); // Close this window
            }, 150); // After fade-out
        }, 3000);
    }
});
</script>