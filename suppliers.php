<?php
session_start();
include 'config.php';

// Get search input if it exists
$search = isset($_POST['search']) ? $_POST['search'] : '';

// Fetch suppliers from database with search filter
$sql = "SELECT * FROM suppliers";
if ($search != '') {
    $sql .= " WHERE supplier_name LIKE '%" . $conn->real_escape_string($search) . "%'";
}
$result = $conn->query($sql);
?>

<!-- Supplier Page Content -->
<section class="inventory-section">
    <?php if (isset($_GET['message'])): ?>
        <p><?php echo htmlspecialchars($_GET['message']); ?></p>
    <?php endif; ?>
    <div class="search-container">
        <form method="POST" action="" id="searchForm">
            <input type="text" name="search" placeholder="Search suppliers..." value="<?php echo htmlspecialchars($search); ?>" class="search-input">
            <button type="submit" class="button search-btn">Search</button>
        </form>
        <a href="add_supplier.php" class="button add-btn">Add Supplier</a>
    </div>
    <div id="search-results">
        <table class="inventory-table table-spacing">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Supplier Name</th>
                    <th>Contact</th>
                    <th>Email</th>
                    <th>Address</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($result->num_rows > 0) {
                    while ($row = $result->fetch_assoc()) {
                        echo "<tr>";
                        echo "<td>" . $row["id"] . "</td>";
                        echo "<td>" . $row["supplier_name"] . "</td>";
                        echo "<td>" . $row["contact"] . "</td>";
                        echo "<td>" . $row["email"] . "</td>";
                        echo "<td>" . $row["address"] . "</td>";
                        echo "<td>
                                <a href='edit_supplier.php?id=" . $row["id"] . "' class='button edit-btn'>Edit</a>
                                <a href='delete_supplier.php?id=" . $row["id"] . "' class='button delete-btn' onclick='return confirm(\"Are you sure?\");'>Delete</a>
                              </td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='6'>No suppliers found</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</section>

<?php $conn->close(); ?>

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
        border-bottom: 1px solid #ddd;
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

    .edit-btn, .delete-btn {
        padding: 5px 10px;
        font-size: 14px;
        margin: 0 5px;
        background-color: #28a745;
    }

    .edit-btn:hover, .delete-btn:hover {
        background-color: #218838;
        color: white;
    }

    .inventory-table td:last-child {
        display: flex;
        gap: 5px;
        align-items: center;
    }
</style>

<script>
const baseURL = "<?php echo BASE_URL; ?>";
function initializeSupplierSearch() {
    const form = document.getElementById('searchForm');
    const searchResults = document.getElementById('search-results');

    if (!form || !searchResults) {
        console.error('Form or results container not found');
        return;
    }

    console.log('Initializing supplier search handler');

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        console.log('Form submission intercepted');

        const formData = new FormData(form);

        // Use an absolute path (adjust this to your actual server path)
        const fetchUrl = baseURL + 'suppliers.php'; // Replace with your correct absolute path, e.g., '/yourapp/suppliers.php'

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

// Run initialization immediately and after dashboard AJAX load
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM fully loaded, initializing supplier search');
    initializeSupplierSearch();
});

if (window.location.pathname.includes(baseURL + 'admin_dashboard.php')) {
    console.log('Detected dashboard context, initializing supplier search');
    initializeSupplierSearch();
}
</script>