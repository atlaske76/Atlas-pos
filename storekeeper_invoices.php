<?php
session_start();
include 'config.php';
/**
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}
*/
// Fetch all invoices
$sql = "SELECT id, supplier, invoice_date FROM invoices ORDER BY invoice_date DESC";
$result = $conn->query($sql);
?>

<div class="invoices-section">
    <h2 class="text-center mb-4">Invoices</h2>

    <!-- Add New Invoice Button -->
    <div class="mb-4">
        <a href="storekeeper_addInvoice.php" class="btn btn-primary" data-url="add_invoice.php" onclick="loadContent(this.getAttribute('data-url')); return false;">Add New Invoice</a>
    </div>

    <!-- Invoices Table -->
    <div class="table-responsive">
        <table class="invoices-table table table-bordered table-striped table-hover">
            <thead class="table-primary">
                <tr>
                    <th>ID</th>
                    <th>Supplier</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($invoice = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($invoice['id']); ?></td>
                            <td><?php echo htmlspecialchars($invoice['supplier']); ?></td>
                            <td><?php echo htmlspecialchars($invoice['invoice_date']); ?></td>
                            <td>
                                <a href="view_invoice_full.php?id=<?php echo $invoice['id']; ?>" class="btn btn-sm btn-info" target="_blank">View Invoice</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="text-center">No invoices found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Bootstrap CSS (optional if in admin_dashboard.php) -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    .invoices-section {
        padding: 20px;
        width: 90%;
        margin: 20px auto;
        background: white;
        border-radius: 10px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    }

    .invoices-table th {
        background-color: #007bff;
        color: white;
    }

    .invoices-table td {
        padding: 10px;
    }

    .table-hover tbody tr:hover {
        background-color: #f1f1f1;
    }

    .text-center {
        color: #007bff;
    }
</style>

<?php
$conn->close();
?>