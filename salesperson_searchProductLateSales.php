<?php
session_start();
include 'config.php';

// Get search input if it exists
$search = isset($_POST['search']) ? $_POST['search'] : '';

// Fetch products from database with search filter
$sql = "SELECT * FROM products";
if ($search != '') {
    $sql .= " WHERE product_name LIKE '%" . $conn->real_escape_string($search) . "%'";
}
$result = $conn->query($sql);
?>

<!-- Search Product Content -->
<div class="container">
    <h2 class="text-center mb-4">Search Product for Late Sale</h2>
    <div class="search-container mb-4">
        <form method="POST" action="" id="searchForm" class="d-flex w-100">
            <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>" class="form-control me-2">
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
    </div>
    <div id="search-results">
        <table class="table table-bordered table-striped table-hover inventory-table">
            <thead class="table-primary">
                <tr>
                    <th>ID</th>
                    <th>Product Name</th>
                    <th>Unique Key</th>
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
                        echo "<td>" . $row["id"] . "</td>";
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
                        if ($row["stock_level"] > 0) {
                            echo "<td><a href='salesperson_addLateSales.php?product_name=" . urlencode($row["product_name"]) . "&product_unique_key=" . urlencode($row["products_unique_key"]) . "&weight=" . urlencode($row["weight"]) . "' class='btn btn-success btn-sm'>Select</a></td>";
                        } else {
                            echo "<td><span class='text-danger fw-bold'>Out of Stock</span></td>";
                        }
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='12' class='text-center'>No products found</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
    <div class="text-center mt-3">
        <a href="<?php echo BASE_URL;?>sales_dashboard.php" class="btn btn-secondary">Back to Sales</a>
    </div>
</div>

<?php
$conn->close();
?>

<!-- Bootstrap CSS and JS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<style>
    body {
        padding: 20px;
        font-family: Arial, sans-serif;
        background-color: #f8f9fa;
    }
    .container {
        max-width: 1200px;
        margin: 0 auto;
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    }
    .search-container {
        display: flex;
        justify-content: center;
    }
    .form-control {
        border: 1px solid #007bff;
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
    .btn-secondary {
        background-color: #6c757d;
        border: none;
    }
    .btn-secondary:hover {
        background-color: #5a6268;
    }
    .inventory-table th {
        background-color: #007bff;
        color: white;
    }
    .table-hover tbody tr:hover {
        background-color: #f1f1f1;
    }
    .text-center {
        color: #007bff;
    }
    .text-danger {
        color: #dc3545;
    }
</style>

<script>
const baseURL = "<?php echo BASE_URL; ?>";
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('searchForm');
    const searchResults = document.getElementById('search-results');

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(form);

        fetch(baseURL + 'salesperson_searchProductLateSales.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(response => {
            if (!response.ok) throw new Error('Network response was not ok');
            return response.text();
        })
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newResults = doc.querySelector('#search-results');
            if (newResults) {
                searchResults.innerHTML = newResults.innerHTML;
            } else {
                searchResults.innerHTML = '<p class="text-center text-danger">Error loading results</p>';
            }
        })
        .catch(error => {
            searchResults.innerHTML = '<p class="text-center text-danger">Error: ' + error.message + '</p>';
        });
    });
});
</script>