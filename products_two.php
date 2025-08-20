<?php
session_start();
include 'config.php';

// Get search input if it exists (from POST or AJAX)
$search = isset($_POST['search']) ? $_POST['search'] : '';

// Fetch products from database with search filter
$sql = "SELECT * FROM products";
if ($search != '') {
    $sql .= " WHERE product_name LIKE '%" . $conn->real_escape_string($search) . "%'";
}
$result = $conn->query($sql);
?>

<!-- Inventory Section Content -->
<section class="inventory-section">
    <?php if (isset($_GET['message'])): ?>
        <p><?php echo htmlspecialchars($_GET['message']); ?></p>
    <?php endif; ?>
    <div class="card-container mb-4">
        <div class="card text-center">
            <div class="card-body">
                <h5 class="card-title">Restock</h5>
                <p class="card-text">Add new items to your stock.</p>
                <a href="restock.php" class="btn btn-primary">Go to Restock</a>
            </div>
        </div>
        <div class="card text-center">
            <div class="card-body">
                <h5 class="card-title">View Out of Stock</h5>
                <p class="card-text">See products with zero stock level.</p>
                <a href="out_of_stock.php" class="btn btn-primary">View Now</a>
            </div>
        </div>
        <div class="card text-center">
            <div class="card-body">
                <h5 class="card-title">Place Order</h5>
                <p class="card-text">Order from suppliers.</p>
                <a href="place_order.php" class="btn btn-primary">Place Order</a>
            </div>
        </div>
    </div>
    <div class="search-container">
        <form method="POST" action="" id="searchForm">
            <input type="text" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>" class="search-input">
            <button type="submit" class="button search-btn">Search</button>
        </form>
        <a href="add_product.php" class="button add-btn">Add Product</a>
    </div>
    <div id="search-results">
        <table class="inventory-table table-spacing table table-bordered">
            <thead>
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
                    while($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . $row["id"] . "</td>";
                        echo "<td>" . $row["product_name"] . "</td>";
                        echo "<td>" . $row["products_unique_key"] . "</td>";
                        echo "<td>" . $row["weight"] . "</td>";
                        echo "<td>" . $row["category"] . "</td>";
                        echo "<td>" . $row["buying_price"] . "</td>";
                        echo "<td>" . $row["selling_price"] . "</td>";
                        echo "<td>" . $row["stock_level"] . "</td>";
                        echo "<td>" . $row["supplier"] . "</td>";
                        echo "<td>" . $row["description"] . "</td>";
                        echo "<td>" . $row["company"] . "</td>";
                        echo "<td>
                              <div class='action-buttons'>
                                <a href='edit_product.php?id=" . $row["id"] . "' class='button edit-btn'>Edit</a>
                                <button class='button delete-btn' onclick='confirmDelete(" . $row["id"] . ")'>Delete</button>
                              </div>
                              </td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='12'>No products found</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
    <div class="button-container">
        <button onclick="goBack()" class="button">Show Previous Page</button>
    </div>
</section>

<?php
$conn->close();
?>

<!-- Bootstrap CSS (for standalone testing; remove if dashboard already includes it) -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    .inventory-section {
        padding: 20px;
        width: 90%;
        margin: 20px auto;
        background: white;
        border-radius: 10px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    }

    .card-container {
        display: flex;
        justify-content: space-between;
        gap: 20px;
        flex-wrap: wrap;
    }

    .card {
        flex: 1;
        min-width: 250px;
        background-color: #fff;
        border: 1px solid #007bff;
        border-radius: 5px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .card-title {
        color: #007bff;
        font-size: 1.25rem;
    }

    .card-text {
        color: #555;
        font-size: 1rem;
    }

    .btn-primary {
        background-color: #007bff;
        border: none;
    }

    .btn-primary:hover {
        background-color: #0056b3;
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
</style>

<script>
function initializeProductSearch() {
    const form = document.getElementById('searchForm');
    const searchResults = document.getElementById('search-results');

    if (!form || !searchResults) {
        console.error('Form or results container not found');
        return;
    }

    console.log('Initializing product search handler');

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        console.log('Form submission intercepted');

        const formData = new FormData(form);
        // Use a relative path or dynamically determine the base URL
        const baseUrl = window.location.origin + '/improved/';
        const fetchUrl = baseUrl + 'products_two.php'; // Adjust if in a subdirectory, e.g., '/yourapp/products_two.php'

        fetch(fetchUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(response => {
            console.log('Fetch response status:', response.status);
            if (!response.ok) {
                throw new Error(`Network response was not ok: ${response.status} ${response.statusText}`);
            }
            return response.text();
        })
        .then(html => {
            console.log('HTML response received');
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newResults = doc.querySelector('#search-results');
            if (newResults) {
                searchResults.innerHTML = newResults.innerHTML;
                console.log('Search results updated successfully');
            } else {
                searchResults.innerHTML = '<p>Error: No search results found in response</p>';
                console.error('No #search-results found in response');
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            searchResults.innerHTML = '<p>Error loading results: ' + error.message + '</p>';
        });
    });
}

// Ensure initialization runs after content is loaded
function ensureSearchInitialization() {
    if (document.getElementById('searchForm')) {
        initializeProductSearch();
    } else {
        setTimeout(ensureSearchInitialization, 100); // Retry after 100ms
    }
}

document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM fully loaded, initializing product search');
    ensureSearchInitialization();
});

if (window.location.pathname.includes('dashboard.php')) {
    console.log('Detected dashboard context, initializing product search');
    ensureSearchInitialization();
}

function confirmDelete(id) {
    if (confirm("Are you sure you want to delete this product?")) {
        window.location.href = "delete_product.php?id=" + id;
    }
}

function goBack() {
    window.history.back();
}
</script>