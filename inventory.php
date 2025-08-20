<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get search input from POST
$search = isset($_POST['search']) ? trim($_POST['search']) : '';

// Fetch products from database with search filter
$sql = "SELECT id, product_name, products_unique_key, weight, category, buying_price, selling_price, stock_level, supplier, description, company 
        FROM products";
if ($search !== '') {
    $sql .= " WHERE product_name LIKE ?";
}
$sql .= " ORDER BY id ASC";
$stmt = $conn->prepare($sql);
if ($search !== '') {
    $searchTerm = "%$search%";
    $stmt->bind_param("s", $searchTerm);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<!-- Inventory Section Content -->
<section class="inventory-section">
    <?php if (isset($_GET['message'])): ?>
        <div class="alert alert-info"><?php echo htmlspecialchars($_GET['message']); ?></div>
    <?php endif; ?>
    
    <div class="search-container">
        <form method="POST" id="searchForm">
            <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>" class="search-input">
            <button type="submit" class="button search-btn">Search</button>
        </form>
        <a href="store_addProduct.php" class="button add-btn">Add Product</a>
    </div>
    <div id="search-results">
        <div class="table-responsive">
            <table class="inventory-table table-spacing table table-bordered table-striped table-hover">
                <thead class="table-primary">
                    <tr>
                        <th>ID</th>
                        <th>Product Name</th>
                        <th>Product Unique Key</th>
                        <th>Weight</th>
                        <th>Category</th>
                        <th>Buying Price</th>
                        <th>Selling Price</th>
                        <th>Stock Level</th>
                        <th>Supplier</th>
                        <th>Description</th>
                        <th>Company</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            echo "<tr>";
                            echo "<td>" . htmlspecialchars($row["id"]) . "</td>";
                            echo "<td>" . htmlspecialchars($row["product_name"]) . "</td>";
                            echo "<td>" . htmlspecialchars($row["products_unique_key"]) . "</td>";
                            echo "<td>" . htmlspecialchars($row["weight"]) . "</td>";
                            echo "<td>" . htmlspecialchars($row["category"]) . "</td>";
                            echo "<td>" . htmlspecialchars($row["buying_price"]) . "</td>";
                            echo "<td>" . htmlspecialchars($row["selling_price"]) . "</td>";
                            echo "<td>" . htmlspecialchars($row["stock_level"]) . "</td>";
                            echo "<td>" . htmlspecialchars($row["supplier"]) . "</td>";
                            echo "<td>" . htmlspecialchars($row["description"]) . "</td>";
                            echo "<td>" . htmlspecialchars($row["company"]) . "</td>";
                            echo "<td>
                                  <div class='action-buttons'>
                                    <a href='edit_product.php?id=" . $row["id"] . "' class='button edit-btn'>Edit</a>
                                    <button class='button delete-btn' onclick='confirmDelete(" . $row["id"] . ")'>Delete</button>
                                  </div>
                                  </td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='12' class='text-center'>No products found</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="button-container">
        <button onclick="goBack()" class="button">Show Previous Page</button>
    </div>
</section>

<?php
$stmt->close();
$conn->close();
?>

<style>
    .inventory-section {
        padding: 20px;
        width: 90%;
        margin: 20px auto;
        background: white;
        border-radius: 10px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    }

    .search-container {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-bottom: 20px;
    }

    .search-input {
        padding: 8px;
        border: 1px solid #007bff;
        border-radius: 5px;
        flex-grow: 1;
    }

    .button {
        background-color: #007bff;
        color: white;
        padding: 8px 15px;
        text-decoration: none;
        border-radius: 5px;
        border: none;
        cursor: pointer;
        display: inline-block;
    }

    .button:hover {
        background-color: #0056b3;
        color: white;
    }

    .search-btn, .add-btn {
        margin-left: 0;
    }

    .inventory-table {
        width: 100%;
        border-collapse: collapse;
        background: white;
    }

    .inventory-table th,
    .inventory-table td {
        padding: 10px;
        text-align: left;
    }

    .inventory-table th {
        background-color: #007bff;
        color: white;
    }

    .inventory-table tr:hover {
        background-color: #f1f1f1;
    }

    .table-spacing {
        margin-top: 20px;
    }

    .action-buttons {
        display: flex;
        gap: 5px;
        align-items: center;
    }

    .edit-btn {
        background-color: #28a745;
    }

    .edit-btn:hover {
        background-color: #218838;
    }

    .delete-btn {
        background-color: #dc3545;
    }

    .delete-btn:hover {
        background-color: #c82333;
    }

    .button-container {
        margin-top: 20px;
        text-align: center;
    }

    .text-center {
        color: #007bff;
        text-align: center;
    }
</style>

<script>
function confirmDelete(id) {
    if (confirm("Are you sure you want to delete this product?")) {
        window.location.href = "delete_product.php?id=" + id;
    }
}

function goBack() {
    window.history.back();
}
</script>