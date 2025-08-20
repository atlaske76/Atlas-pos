<?php
include __DIR__ . '/config.php';
require __DIR__ . '/auth_guard.php';

// Check if this is an AJAX request
$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

// Role check (skip redirect for AJAX)
if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'owner' && $_SESSION['role'] !== 'salesperson') {
    if ($is_ajax) {
        die("<div class='alert alert-danger'>Access denied. Only admins/owners can view debts.</div>");
    } else {
        header("Location: forbidden.php");
        exit();
    }
}

// Fetch debts with optional search
$search = $_GET['search'] ?? '';
$where_clause = '';
$params = [];
if (!empty($search)) {
    $where_clause = " WHERE (customer_name LIKE ? OR transaction_id LIKE ?)";
    $search_param = "%$search%";
    $params = [$search_param, $search_param];
}

$sql = "SELECT id, transaction_id, customer_name, transaction_date, product_name, quantity, debt_amount, status 
        FROM debts" . $where_clause . " ORDER BY transaction_date DESC";
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param("ss", ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="debts-section">
    <h2 class="text-center mb-4">Debts</h2>

    <!-- Search Form -->
    <div class="mb-4">
        <form id="debt-search-form" class="d-flex justify-content-center">
            <div class="input-group" style="max-width: 400px;">
                <input type="text" name="search" class="form-control" placeholder="Search by customer or transaction ID" value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn btn-primary">Search</button>
            </div>
        </form>
    </div>

    <!-- Success/Error Messages -->
    <?php if (isset($_SESSION['debt_message'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['debt_message']; unset($_SESSION['debt_message']); ?></div>
    <?php endif; ?>
    <?php if (isset($_SESSION['debt_error'])): ?>
        <div class="alert alert-danger"><?php echo $_SESSION['debt_error']; unset($_SESSION['debt_error']); ?></div>
    <?php endif; ?>

    <!-- Debts Table -->
    <div class="table-responsive">
        <table class="debts-table table table-bordered table-striped table-hover">
            <thead class="table-primary">
                <tr>
                    <th>ID</th>
                    <th>Transaction ID</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($debt = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $debt['id']; ?></td>
                            <td><?php echo htmlspecialchars($debt['transaction_id']); ?></td>
                            <td><?php echo htmlspecialchars($debt['customer_name']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($debt['transaction_date'])); ?></td>
                            <td><?php echo htmlspecialchars($debt['product_name']); ?></td>
                            <td><?php echo $debt['quantity']; ?></td>
                            <td><?php echo number_format($debt['debt_amount'], 2); ?></td>
                            <td>
                                <span class="badge bg-<?php echo $debt['status'] === 'paid' ? 'success' : 'warning'; ?>">
                                    <?php echo ucfirst($debt['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($debt['status'] === 'unpaid'): ?>
                                    <form action="clear_debt.php" method="POST" style="display:inline;">
                                        <input type="hidden" name="transaction_id" value="<?php echo $debt['id']; ?>">
                                        <button type="submit" name="clear_debt" class="btn btn-sm btn-success" onclick="return confirm('Do you want to clear this debt?')">
                                            Clear Debt
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted">Cleared</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="9" class="text-center">No debts found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
    .debts-section {
        padding: 20px;
        background: white;
        border-radius: 10px;
        box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }
    .debts-table th {
        background-color: #007bff;
        color: white;
        position: sticky;
        top: 0;
    }
    .badge {
        font-size: 0.9em;
        padding: 5px 10px;
    }
</style>