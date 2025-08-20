<?php
session_start();
include 'config.php';
/**
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}
*/

// Fetch suppliers for dropdown
$sql_suppliers = "SELECT id, supplier_name FROM suppliers ORDER BY supplier_name ASC";
$result_suppliers = $conn->query($sql_suppliers);

// Handle form submission
$message = '';
$upload_dir = 'uploads/invoices/'; // Directory to store images
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true); // Create directory if it doesn’t exist
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supplier = $_POST['supplier'] ?? '';
    $invoice_date = $_POST['invoice_date'] ?? '';
    $invoice_image = $_FILES['invoice_image'] ?? null;

    if (!empty($supplier) && !empty($invoice_date) && $invoice_image && $invoice_image['error'] === UPLOAD_ERR_OK) {
        // Check file size (e.g., limit to 5MB)
        $max_size = 5 * 1024 * 1024; // 5MB in bytes
        if ($invoice_image['size'] > $max_size) {
            $message = "Error: Image file is too large. Maximum size allowed is 5MB.";
        } else {
            // Generate a unique file name
            $file_name = uniqid() . '-' . basename($invoice_image['name']);
            $file_path = $upload_dir . $file_name;

            // Move the uploaded file to the uploads directory
            if (move_uploaded_file($invoice_image['tmp_name'], $file_path)) {
                $sql = "INSERT INTO invoices (supplier, invoice_date, invoice_image) VALUES (?, ?, ?)";
                $stmt = $conn->prepare($sql);
                if ($stmt === false) {
                    $message = "Error preparing statement: " . $conn->error;
                } else {
                    $stmt->bind_param("sss", $supplier, $invoice_date, $file_name);
                    if ($stmt->execute()) {
                        $message = "Invoice added successfully!";
                        $_POST = array(); // Clear form
                    } else {
                        $message = "Error adding invoice: " . $stmt->error;
                        // Clean up the file if insertion fails
                        if (file_exists($file_path)) unlink($file_path);
                    }
                    $stmt->close();
                }
            } else {
                $message = "Error: Failed to upload the image file.";
            }
        }
    } else {
        $message = "All fields are required, and image must be uploaded!";
        if ($invoice_image && $invoice_image['error'] !== UPLOAD_ERR_OK) {
            $message .= " Upload error code: " . $invoice_image['error'];
        }
    }
}
?>

<div class="add-invoice-section">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">
            <h2 class="mb-0 text-center">Add New Invoice</h2>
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

            <!-- Add Invoice Form -->
            <form id="add-invoice-form" method="POST" enctype="multipart/form-data">
                <div class="mb-3">
                    <label for="supplier" class="form-label fw-bold">Supplier <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-shop"></i></span>
                        <select class="form-control" id="supplier" name="supplier" required>
                            <option value="">-- Select Supplier --</option>
                            <?php while ($supplier = $result_suppliers->fetch_assoc()): ?>
                                <option value="<?php echo htmlspecialchars($supplier['supplier_name']); ?>" <?php echo (($_POST['supplier'] ?? '') === $supplier['supplier_name']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($supplier['supplier_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="invalid-feedback">Please select a supplier.</div>
                </div>
                <div class="mb-3">
                    <label for="invoice_date" class="form-label fw-bold">Invoice Date <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-calendar"></i></span>
                        <input type="date" class="form-control" id="invoice_date" name="invoice_date" value="<?php echo htmlspecialchars($_POST['invoice_date'] ?? ''); ?>" required>
                    </div>
                    <div class="invalid-feedback">Please select an invoice date.</div>
                </div>
                <div class="mb-3">
                    <label for="invoice_image" class="form-label fw-bold">Invoice Image <span class="text-danger">*</span></label>
                    <input type="file" class="form-control" id="invoice_image" name="invoice_image" accept="image/*" required>
                    <small class="form-text text-muted">Max file size: 5MB</small>
                    <div class="invalid-feedback">Please upload an image.</div>
                </div>
                <div class="d-flex justify-content-between">
                    <button type="submit" class="btn btn-primary btn-lg">Add Invoice</button>
                    <a href="storekeeper_dashboard.php" class="btn btn-secondary btn-lg" data-url="invoices.php" onclick="loadContent(this.getAttribute('data-url')); return false;">Back</a>
                </div>
            </form>
        </div>
    </div>
</div>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<style>
    .add-invoice-section {
        padding: 20px;
        width: 60%;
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

    .form-control, .form-control select {
        border-left: none;
        border-radius: 0 5px 5px 0;
        transition: border-color 0.3s ease;
    }

    .form-control:focus, .form-control select:focus {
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

<?php
// Handle AJAX response
if (isset($_POST['ajax']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $supplier = $_POST['supplier'] ?? '';
    $invoice_date = $_POST['invoice_date'] ?? '';
    $invoice_image = $_FILES['invoice_image'] ?? null;

    if (!empty($supplier) && !empty($invoice_date) && $invoice_image && $invoice_image['error'] === UPLOAD_ERR_OK) {
        $max_size = 5 * 1024 * 1024; // 5MB
        if ($invoice_image['size'] > $max_size) {
            echo '<div id="message-area"><div class="alert alert-danger alert-dismissible fade show" role="alert">Error: Image file is too large. Maximum size allowed is 5MB.<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div></div>';
        } else {
            $file_name = uniqid() . '-' . basename($invoice_image['name']);
            $file_path = $upload_dir . $file_name;

            if (move_uploaded_file($invoice_image['tmp_name'], $file_path)) {
                $sql = "INSERT INTO invoices (supplier, invoice_date, invoice_image) VALUES (?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sss", $supplier, $invoice_date, $file_name);
                if ($stmt->execute()) {
                    echo '<div id="message-area"><div class="alert alert-success alert-dismissible fade show" role="alert">Invoice added successfully!<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div></div>';
                } else {
                    echo '<div id="message-area"><div class="alert alert-danger alert-dismissible fade show" role="alert">Error adding invoice: ' . $stmt->error . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div></div>';
                    if (file_exists($file_path)) unlink($file_path);
                }
                $stmt->close();
            } else {
                echo '<div id="message-area"><div class="alert alert-danger alert-dismissible fade show" role="alert">Error: Failed to upload the image file.<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div></div>';
            }
        }
    } else {
        echo '<div id="message-area"><div class="alert alert-danger alert-dismissible fade show" role="alert">All fields are required, and image must be uploaded! Error code: ' . ($invoice_image['error'] ?? 'N/A') . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div></div>';
    }
    $conn->close();
    exit;
}

$conn->close();
?>