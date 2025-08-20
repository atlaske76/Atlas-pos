<?php
session_start();
include 'config.php';



// Fetch all customers
$sql = "SELECT id, name, phone_number, created_at FROM customers ORDER BY id ASC";
$result = $conn->query($sql);
?>

<div class="customers-section">
    <h2 class="text-center mb-4">Customers</h2>

    <!-- Add New Customer Button -->
    <div class="mb-4">
        <a href="add_customer.php" class="btn btn-primary" data-url="add_customer.php" onclick="loadContent(this.getAttribute('data-url')); return false;">Add New Customer</a>
    </div>

    <!-- Customers Table -->
    <div class="table-responsive">
        <table class="customers-table table table-bordered table-striped table-hover">
            <thead class="table-primary">
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Phone Number</th>
                    <th>Customer From</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($customer = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($customer['id']); ?></td>
                            <td><?php echo htmlspecialchars($customer['name']); ?></td>
                            <td><?php echo htmlspecialchars($customer['phone_number'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($customer['created_at'] ?? 'N/A'); ?></td>
                            <td>
                                <a href="edit_customer.php?id=<?php echo $customer['id']; ?>" class="btn btn-sm btn-warning" data-url="edit_customer.php?id=<?php echo $customer['id']; ?>" onclick="loadContent(this.getAttribute('data-url')); return false;">Edit</a>
                                <a href="delete_customer.php?id=<?php echo $customer['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this customer?');">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="text-center">No customers found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
    .customers-section {
        padding: 20px;
        width: 90%;
        margin: 20px auto;
        background: white;
        border-radius: 10px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    }

    .customers-table th {
        background-color: #007bff;
        color: white;
    }

    .customers-table td {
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