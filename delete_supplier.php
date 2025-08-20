<?php
session_start();
include 'config.php';

$error_message = '';

// Check if supplier ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    $error_message = "No supplier ID provided.";
} else {
    $id = $_GET['id'];

    // Verify supplier exists
    $check_sql = "SELECT id FROM suppliers WHERE id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();

    if ($result->num_rows == 0) {
        $error_message = "Supplier not found.";
    } else {
        // Delete supplier
        $sql = "DELETE FROM suppliers WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            // Success: Trigger popup and redirect
            echo "<script>alert('Supplier deleted successfully'); window.location.href='".BASE_URL."admin_dashboard.php';</script>";
            exit; // Stop further rendering
        } else {
            $error_message = "Error deleting supplier: " . $conn->error;
        }

        $stmt->close();
    }

    $check_stmt->close();
}

$conn->close();
?>

<!-- Delete Supplier Content -->
<div class="container">
    <h2 class="text-center mb-4">Delete Supplier</h2>
    <?php if ($error_message): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
        <div class="d-flex justify-content-center">
            <button type="button" class="btn btn-secondary" onclick="window.location.href='/suppliers.php'">Back to Suppliers</button>
        </div>
    <?php endif; ?>
</div>

<!-- Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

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