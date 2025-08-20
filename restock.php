<?php
session_start();
include 'config.php';

// Get search input if it exists
$search = isset($_POST['search']) ? $_POST['search'] : '';

// Fetch products from database with search filter
$sql = "SELECT product_name, products_unique_key, weight, stock_level FROM products";
if ($search != '') {
    $sql .= " WHERE product_name LIKE '%" . $conn->real_escape_string($search) . "%'";
}
$result = $conn->query($sql);
?>

<!-- Restock Product Content -->
<div class="container">
    <h2 class="text-center mb-4">Restock Product</h2>
    <div class="search-container mb-4">
        <form method="POST" action="" id="restockSearchForm" class="d-flex align-items-center gap-3 w-100" novalidate>
            <div class="flex-grow-1">
                <input type="text" name="search" id="searchInput" class="form-control" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
    </div>
    <div id="search-results">
        <table class="table table-bordered table-hover inventory-table">
            <thead class="table-primary">
                <tr>
                    <th>Product Name</th>
                    <th>Unique Key</th>
                    <th>Weight</th>
                    <th>Stock Level</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row["product_name"]) . "</td>";
                        echo "<td>" . htmlspecialchars($row["products_unique_key"]) . "</td>";
                        echo "<td>" . htmlspecialchars($row["weight"]) . "</td>";
                        echo "<td>" . htmlspecialchars($row["stock_level"]) . "</td>";
                        echo "<td><a href='restock_save.php?product_name=" . urlencode($row["product_name"]) . "&product_unique_key=" . urlencode($row["products_unique_key"]) . "&weight=" . urlencode($row["weight"]) . "' class='btn btn-success btn-sm'>Select</a></td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='5' class='text-center'>No products found</td></tr>";
                }
                ?>
            </tbody>
        </table>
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
        max-width: 800px;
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
</style>

<script>
const baseURL = "<?php echo BASE_URL; ?>";
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('restockSearchForm');
    const searchResults = document.getElementById('search-results');

    if (!form || !searchResults) {
        console.error('Form or results container not found');
        return;
    }

    console.log('Initializing restock search handler');

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        console.log('Form submission intercepted');

        const formData = new FormData(form);
        const fetchUrl = baseURL + 'restock.php'; // Adjust to your actual server path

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
});
</script>