<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get search input from GET (for dashboard compatibility)
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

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
    <h2 class="text-center mb-4">Sales Inventory</h2>
    <div class="search-container mb-4">
        <form method="GET" id="searchForm">
            <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>" class="search-input">
            <button type="submit" class="button search-btn">Search</button>
        </form>
    </div>
    <div id="search-results">
        <div class="table-responsive">
            <table class="inventory-table table table-bordered table-striped table-hover">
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
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='11' class='text-center'>No products found</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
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
    }

    .button:hover {
        background-color: #0056b3;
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

    .text-center {
        color: #007bff;
        text-align: center;
    }
</style>