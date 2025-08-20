<?php
session_start();
include 'config.php';
/** 
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}
*/
// Handle form submission (for non-AJAX fallback)
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['ajax'])) {
    $name = $_POST['name'] ?? '';
    $phone_number = !empty($_POST['phone_number']) ? $_POST['phone_number'] : NULL;

    if (!empty($name)) {
        $sql = "INSERT INTO customers (name, phone_number, created_at) VALUES (?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $name, $phone_number);
        if ($stmt->execute()) {
            $message = "Customer added successfully!";
            $_POST = array(); // Clear form fields
        } else {
            $message = "Error adding customer: " . $conn->error;
        }
        $stmt->close();
    } else {
        $message = "Name is required!";
    }
}
?>

<div class="add-customer-section">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">
            <h2 class="mb-0 text-center">Add New Customer</h2>
        </div>
        <div class="card-body">
            <!-- Message Display -->
            <div id="message-area" class="mb-4">
                <?php if (!empty($message)): ?>
                    <div class="alert <?php echo strpos($message, 'success') !== false ? 'alert-success' : 'alert-danger'; ?> alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Add Customer Form -->
            <form id="add-customer-form" method="POST" action="">
                <div class="mb-3">
                    <label for="name" class="form-label fw-bold">Name <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required placeholder="Enter customer name">
                    </div>
                    <div class="invalid-feedback">Please enter a customer name.</div>
                </div>
                <div class="mb-3">
                    <label for="phone_number" class="form-label fw-bold">Phone Number</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                        <input type="tel" class="form-control" id="phone_number" name="phone_number" value="<?php echo htmlspecialchars($_POST['phone_number'] ?? ''); ?>" placeholder="e.g., 123-456-7890">
                    </div>
                </div>
                <div class="d-flex justify-content-between">
                    <button type="submit" class="btn btn-primary btn-lg">Add Customer</button>
                    <a href="<?php echo BASE_URL;?>admin_dashboard.php" class="btn btn-secondary btn-lg" data-url="customers.php" onclick="loadContent(this.getAttribute('data-url')); return false;">Back to Customers</a>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bootstrap CSS and JS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<style>
    .add-customer-section {
        padding: 20px;
        width: 60%; /* Reduced from 90% */
        margin: 20px auto;
    }

    .card {
        border: none;
        border-radius: 10px;
        overflow: hidden;
    }

    .card-header {
        background-color: #007bff;
        padding: 15px;
    }

    .card-body {
        padding: 25px;
    }

    .form-label {
        color: #007bff;
    }

    .input-group-text {
        background-color: #f8f9fa;
        border-right: none;
    }

    .form-control {
        border-left: none;
        border-radius: 0 5px 5px 0;
        transition: border-color 0.3s ease;
    }

    .form-control:focus {
        box-shadow: 0 0 5px rgba(0, 123, 255, 0.5);
        border-color: #007bff;
    }

    .btn-primary {
        background-color: #007bff;
        border: none;
        padding: 10px 20px;
        transition: background-color 0.3s ease;
    }

    .btn-primary:hover {
        background-color: #0056b3;
    }

    .btn-secondary {
        padding: 10px 20px;
        transition: background-color 0.3s ease;
    }

    .alert {
        margin-bottom: 20px;
        border-radius: 5px;
    }

    .invalid-feedback {
        display: none;
    }

    .was-validated .form-control:invalid ~ .invalid-feedback {
        display: block;
    }
</style>

<script>
// Moved to admin_dashboard.php's reinitializeScripts()
</script>

<?php
// Handle AJAX response
if (isset($_POST['ajax']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $phone_number = $_POST['phone_number'] ?? '';

    if (!empty($name)) {
        $sql = "INSERT INTO customers (name, phone_number, created_at) VALUES (?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $name, $phone_number);
        if ($stmt->execute()) {
            echo '<div id="message-area"><div class="alert alert-success alert-dismissible fade show" role="alert">Customer added successfully!<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div></div>';
        } else {
            echo '<div id="message-area"><div class="alert alert-danger alert-dismissible fade show" role="alert">Error adding customer: ' . $conn->error . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div></div>';
        }
        $stmt->close();
    } else {
        echo '<div id="message-area"><div class="alert alert-danger alert-dismissible fade show" role="alert">Name is required!<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div></div>';
    }
    $conn->close();
    exit;
}

$conn->close();
?>