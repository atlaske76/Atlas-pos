<?php
session_start();
include 'config.php';

// Query to fetch all suppliers from the suppliers table
$supplierQuery = "SELECT supplier_name, contact, email, address FROM suppliers";
$supplierResult = $conn->query($supplierQuery);
if (!$supplierResult) {
    die("Supplier query failed: " . $conn->error);
}

// Store selected supplier details
$selectedSupplierDetails = null;
if (isset($_GET['supplier']) && !empty($_GET['supplier'])) {
    $selectedSupplier = $conn->real_escape_string($_GET['supplier']);
    $supplierDetailsQuery = "SELECT supplier_name, contact, email, address FROM suppliers WHERE supplier_name = ?";
    $stmt = $conn->prepare($supplierDetailsQuery);
    if ($stmt === false) {
        die("Prepare failed: " . $conn->error);
    }
    $stmt->bind_param("s", $selectedSupplier);
    if (!$stmt->execute()) {
        die("Execute failed: " . $stmt->error);
    }
    $supplierDetailsResult = $stmt->get_result();
    if ($supplierDetailsResult->num_rows > 0) {
        $selectedSupplierDetails = $supplierDetailsResult->fetch_assoc();
    } else {
        echo "<div class='alert alert-danger'>Supplier not found.</div>";
    }
    $stmt->close();
}
?>

<!-- Place Order Content -->
<div class="container">
    <h2 class="text-center mb-4">Place Order</h2>

    <!-- Supplier Selection -->
    <form method="GET" action="storekeeper_place_order.php" id="supplierForm" class="mb-4">
        <label for="supplier" class="form-label fw-bold">Select Supplier:</label>
        <select name="supplier" id="supplier" class="form-select" onchange="this.form.submit()">
            <option value="">-- Select a Supplier --</option>
            <?php if ($supplierResult && $supplierResult->num_rows > 0): ?>
                <?php while ($row = $supplierResult->fetch_assoc()): ?>
                    <option value="<?php echo htmlspecialchars($row['supplier_name']); ?>"
                        <?php echo isset($_GET['supplier']) && $_GET['supplier'] === $row['supplier_name'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($row['supplier_name']); ?>
                    </option>
                <?php endwhile; ?>
            <?php endif; ?>
        </select>
    </form>

    <!-- Display Products Below Stock Level -->
    <?php
    if (isset($_GET['supplier']) && !empty($_GET['supplier'])) {
        $selectedSupplier = $conn->real_escape_string($_GET['supplier']);
        $lowStockQuery = "SELECT product_name, weight, stock_level FROM products WHERE supplier = '$selectedSupplier' AND stock_level < 10";
        $lowStockResult = $conn->query($lowStockQuery);
        if (!$lowStockResult) {
            die("Low stock query failed: " . $conn->error);
        }
    ?>

        <?php if ($lowStockResult && $lowStockResult->num_rows > 0): ?>
            <table class="table table-bordered table-striped table-hover inventory-table">
                <thead class="table-primary">
                    <tr>
                        <th>#</th>
                        <th>Product Name</th>
                        <th>Weight</th>
                        <th>Current Stock Level</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $count = 1; ?>
                    <?php while ($row = $lowStockResult->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $count++; ?></td>
                            <td><?php echo htmlspecialchars($row['product_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['weight']); ?></td>
                            <td><?php echo htmlspecialchars($row['stock_level']); ?></td>
                            <td>
                                <button class="btn btn-sm btn-warning add-to-list" 
                                        data-product="<?php echo htmlspecialchars($row['product_name']); ?>" 
                                        data-weight="<?php echo htmlspecialchars($row['weight']); ?>">Add to List</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="alert alert-warning text-center" role="alert">
                No products with stock levels below 10 for the selected supplier.
            </div>
        <?php endif; ?>

    <?php } ?>

    <div class="d-flex justify-content-center gap-3 mt-3">
        <button class="btn btn-success" id="viewOrder">View Order</button>
        <a href="<?php echo BASE_URL;?>storekeeper_dashboard.php" class="btn btn-primary">Back to Dashboard</a>
    </div>

    <!-- Modal -->
    <div class="modal fade" id="orderModal" tabindex="-1" aria-labelledby="orderModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="orderModalLabel">Order Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <ul id="orderList" class="list-group">
                        <!-- Items will be populated here -->
                    </ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" id="saveAsPdf">Save as PDF</button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$conn->close();
?>

<!-- Bootstrap CSS and JS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- jsPDF -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

<style>
    body {
        padding: 20px;
        font-family: Arial, sans-serif;
        background-color: #f8f9fa;
    }
    .container {
        max-width: 900px;
        margin: 0 auto;
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    }
    .inventory-table th {
        background-color: #007bff;
        color: white;
    }
    .table-hover tbody tr:hover {
        background-color: #f1f1f1;
    }
    .btn-primary {
        background-color: #007bff;
        border: none;
    }
    .btn-primary:hover {
        background-color: #0056b3;
    }
    .btn-success {
        background-color: #28a745;
        border: none;
    }
    .btn-success:hover {
        background-color: #218838;
    }
    .btn-warning {
        background-color: #ffc107;
        border: none;
    }
    .btn-warning:hover {
        background-color: #e0a800;
    }
    .btn-warning.added {
        background-color: #28a745 !important;
        color: white !important;
    }
    .btn-secondary {
        background-color: #6c757d;
        border: none;
    }
    .btn-secondary:hover {
        background-color: #5a6268;
    }
    .form-label {
        color: #555;
    }
    .form-select {
        border: 1px solid #007bff;
    }
    .text-center {
        color: #007bff;
    }
    .alert {
        margin-bottom: 20px;
    }
</style>

<script>
document.getElementById('supplierForm').addEventListener('submit', function(e) {
    console.log('Form submitted with supplier:', document.getElementById('supplier').value);
});

// Function to load image as base64
function getBase64Image(url, callback) {
    const img = new Image();
    img.crossOrigin = "Anonymous"; // Avoid CORS issues if hosted externally
    img.onload = function() {
        const canvas = document.createElement('canvas');
        canvas.width = img.width;
        canvas.height = img.height;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(img, 0, 0);
        const dataURL = canvas.toDataURL('image/jpeg');
        callback(dataURL);
    };
    img.onerror = function() {
        console.error('Failed to load logo image');
        callback(null); // Proceed without logo if it fails
    };
    img.src = url;
}

const order = [];
let selectedSupplier = "<?php echo isset($selectedSupplier) ? addslashes($selectedSupplier) : ''; ?>";
let supplierDetails = <?php echo $selectedSupplierDetails ? json_encode($selectedSupplierDetails) : 'null'; ?>;

document.addEventListener('DOMContentLoaded', function() {
    const addToListButtons = document.querySelectorAll('.add-to-list');
    const viewOrderButton = document.getElementById('viewOrder');
    const orderList = document.getElementById('orderList');
    const saveAsPdfButton = document.getElementById('saveAsPdf');

    addToListButtons.forEach(button => {
        button.addEventListener('click', function() {
            const productName = this.getAttribute('data-product');
            const weight = this.getAttribute('data-weight');

            const quantity = prompt(`Enter quantity for ${productName} (${weight}):`, 1);
            if (quantity && !isNaN(quantity) && quantity > 0) {
                this.classList.add('added');
                this.textContent = 'Added';
                order.push({ productName, weight, quantity });
            }
        });
    });

    viewOrderButton.addEventListener('click', function() {
        orderList.innerHTML = '';
        if (order.length === 0) {
            alert('No items in the order list.');
            return;
        }
        order.forEach(item => {
            const listItem = document.createElement('li');
            listItem.className = 'list-group-item';
            listItem.textContent = `${item.productName} (${item.weight}) -  ${item.quantity}`;
            orderList.appendChild(listItem);
        });
        const orderModal = new bootstrap.Modal(document.getElementById('orderModal'));
        orderModal.show();
    });

    saveAsPdfButton.addEventListener('click', function() {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();

        // Load logo and generate PDF
        getBase64Image('/airways_logo.jpg', function(logoData) {
            // Add company details
            doc.setFontSize(16);
            doc.text('Airways Agro and Vet Center', 10, 10);
            doc.text('Airways, Utawala', 10, 20);
            doc.text('0721891791, 0743168987', 10, 30);

            // Add logo to the far right
            if (logoData) {
                doc.addImage(logoData, 'JPEG', 150, 5, 50, 50); // x=150, y=5, width=50, height=50
            } else {
                console.warn('Logo not added to PDF due to loading error');
            }

            // Add supplier details
            doc.setFontSize(14);
            doc.text('To: ', 10, 60);
            if (supplierDetails) {
                doc.text(` ${supplierDetails.supplier_name}`, 10, 70);
                doc.text(` ${supplierDetails.contact || 'N/A'}`, 10, 80);
                doc.text(` ${supplierDetails.email || 'N/A'}`, 10, 90);
                doc.text(` ${supplierDetails.address || 'N/A'}`, 10, 100);
            } else {
                doc.text('No supplier selected', 10, 70);
            }

            // Add order details
            doc.setFontSize(14);
            let yOffset = supplierDetails ? 120 : 90;
            doc.text('Order Details:', 10, yOffset);
            yOffset += 10;

            order.forEach((item, index) => {
                doc.text(`${index + 1}. ${item.productName} (${item.weight}) -  ${item.quantity}`, 10, yOffset);
                yOffset += 10;
            });

            // Save the PDF
            doc.save(`order-${selectedSupplier || 'unknown'}.pdf`);
            alert('Order details have been saved as a PDF.');
        });
    });
});
</script>