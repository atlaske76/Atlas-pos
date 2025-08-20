<?php
session_start();
include 'config.php';
/*
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}
*/
$invoice_id = $_GET['id'] ?? 0;
$sql = "SELECT supplier, invoice_date, invoice_image FROM invoices WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $invoice_id);
$stmt->execute();
$result = $stmt->get_result();
$invoice = $result->fetch_assoc();
$stmt->close();

$upload_dir = 'uploads/invoices/';
if (!$invoice || !file_exists($upload_dir . $invoice['invoice_image'])) {
    $error = "Invoice not found or image file is missing!";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Invoice</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f8f9fa;
            padding: 20px;
        }
        .invoice-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            padding: 20px;
        }
        .invoice-header {
            background-color: #007bff;
            color: white;
            padding: 15px;
            border-radius: 10px 10px 0 0;
            text-align: center;
        }
        .invoice-details {
            padding: 20px;
        }
        .invoice-image {
            max-width: 100%;
            height: auto;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-top: 20px;
        }
        .btn-back {
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="invoice-container">
        <div class="invoice-header">
            <h2 class="mb-0">Invoice Details</h2>
        </div>
        <div class="invoice-details">
            <?php if (isset($error)): ?>
                <div class="alert alert-danger" role="alert">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php else: ?>
                <div class="row">
                    <div class="col-md-6">
                        <h5><i class="bi bi-shop"></i> Supplier</h5>
                        <p><?php echo htmlspecialchars($invoice['supplier']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <h5><i class="bi bi-calendar"></i> Date</h5>
                        <p><?php echo htmlspecialchars($invoice['invoice_date']); ?></p>
                    </div>
                </div>
                <h5 class="mt-4"><i class="bi bi-file-image"></i> Invoice Image</h5>
                <img src="<?php echo htmlspecialchars($upload_dir . $invoice['invoice_image']); ?>" class="invoice-image" alt="Invoice Image">
            <?php endif; ?>
            <a href="javascript:window.close();" class="btn btn-secondary btn-back">Close</a>
        </div>
    </div>
</body>
</html>

<?php
$conn->close();
?>