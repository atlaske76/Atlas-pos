<?php
session_start();
include 'config.php';

$start_date = '';
$end_date = '';
$sales = [];

// Check if form is submitted and filter by date range
if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['search'])) {
    $start_date = $_GET['start_date'];
    $end_date = $_GET['end_date'];
    // Sort by transaction date and transaction number extracted from transaction_id
    $sql = "SELECT * FROM sales 
            WHERE DATE(transaction_date) BETWEEN '$start_date' AND '$end_date'
            ORDER BY DATE(transaction_date) DESC, 
            CAST(SUBSTRING_INDEX(transaction_id, '/', -1) AS UNSIGNED) DESC";
} else {
    // Default query to fetch all sales, sorted by transaction date and transaction number
    $sql = "SELECT * FROM sales WHERE transaction_date = CURDATE()
            ORDER BY DATE(transaction_date) DESC, 
            CAST(SUBSTRING_INDEX(transaction_id, '/', -1) AS UNSIGNED) DESC";
}

$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $sales[] = $row;
    }
}

$conn->close();
?>

<!-- Sales Section Content -->
<section class="sales-section">
    <div class="sales-controls">
        <form method="GET" action="" id="salesSearchForm">
            <div class="form-container">
                <div class="form-group">
                    <label for="start-date">Start Date</label>
                    <input type="date" id="start-date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>" class="form-control">
                </div>
                <div class="form-group">
                    <label for="end-date">End Date</label>
                    <input type="date" id="end-date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>" class="form-control">
                </div>
                <div class="form-actions">
                    <button type="submit" name="search" class="button search-btn">Search</button>
                    <button type="button" class="button add-sale-btn" onclick="location.href='salesperson_searchProduct.php'">Add Sale</button>
                    <button type="button" class="button add-late-sale-btn" onclick="location.href='salesperson_searchProductLateSales.php'">Add Late Sale</button>
                </div>
            </div>
        </form>
    </div>
    <div id="sales-results">
        <table class="sales-table table table-bordered table-spacing">
            <thead>
                <tr>
                    <th>Transaction ID</th>
                    <th>Date</th>
                    <th>Product</th>
                    <th>Product Unique Key</th>
                    <th>Weight</th>
                    <th>Quantity</th>
                    <th>Total Amount Paid</th>
                    <th>Payment Method</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if (!empty($sales)) {
                    foreach ($sales as $sale) {
                        echo "<tr>";
                        echo "<td>" . $sale["transaction_id"] . "</td>";
                        echo "<td>" . $sale["transaction_date"] . "</td>";
                        echo "<td>" . $sale["product_name"] . "</td>";
                        echo "<td>" . $sale["product_unique_key"] . "</td>";
                        echo "<td>" . $sale["weight"] . "</td>";
                        echo "<td>" . $sale["quantity"] . "</td>";
                        echo "<td>" . $sale["total_amount_paid"] . "</td>";
                        echo "<td>" . $sale["payment_method"] . "</td>";
                        echo "<td>
                                <button class='button edit-btn' onclick=\"location.href='edit_sales.php?transaction_id={$sale['transaction_id']}&transaction_date={$sale['transaction_date']}&product_name={$sale['product_name']}&product_unique_key={$sale['product_unique_key']}&weight={$sale['weight']}&quantity={$sale['quantity']}&total_amount_paid={$sale['total_amount_paid']}&payment_method={$sale['payment_method']}'\">Edit</button>
                              </td>";
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='9'>No sales found</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Bootstrap CSS (for standalone testing; remove if dashboard already includes it) -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    .sales-section {
        padding: 20px;
        width: 90%;
        margin: 20px auto;
        background: white;
        border-radius: 10px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    }

    .sales-controls {
        margin-bottom: 20px;
    }

    .form-container {
        display: flex;
        align-items: flex-end; /* Align items at the bottom for consistent button height */
        gap: 15px; /* Space between elements */
        flex-wrap: wrap; /* Allow wrapping on small screens */
    }

    .form-group {
        margin: 0; /* Remove default margin */
    }

    .form-group label {
        display: block;
        color: #007bff;
        margin-bottom: 5px;
    }

    .form-control {
        padding: 8px;
        border: 1px solid #007bff;
        border-radius: 5px;
        width: 200px;
    }

    .form-actions {
        display: flex;
        gap: 10px;
        align-items: center;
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

    .search-btn, .add-sale-btn, .add-late-sale-btn {
        margin-left: 0;
    }

    .sales-table {
        width: 100%;
        border-collapse: collapse;
        background: white;
    }

    .sales-table th,
    .sales-table td {
        padding: 10px;
        text-align: left;
    }

    .sales-table th {
        background-color: #007bff;
        color: white;
    }

    .sales-table tr:hover {
        background-color: #f1f1f1;
    }

    .table-spacing {
        margin-top: 20px;
    }

    .edit-btn {
        padding: 5px 10px;
        font-size: 14px;
        background-color: #28a745;
    }

    .edit-btn:hover {
        background-color: #218838;
    }
</style>

<script>
    // Handle form submission with AJAX
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('salesSearchForm');
        const salesResults = document.getElementById('sales-results');

        form.addEventListener('submit', function(e) {
            e.preventDefault(); // Prevent default form submission

            const formData = new FormData(form);
            formData.append('search', 'true'); // Ensure 'search' is included

            // Convert FormData to URL query string for GET request
            const url = 'sales.php?' + new URLSearchParams(formData).toString();

            fetch(url, {
                method: 'GET'
            })
            .then(response => response.text())
            .then(html => {
                // Parse the response HTML and extract the updated table
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newResults = doc.querySelector('#sales-results');
                if (newResults) {
                    salesResults.innerHTML = newResults.innerHTML;
                } else {
                    salesResults.innerHTML = '<p>Error loading results</p>';
                }
            })
            .catch(error => {
                console.error('Error fetching sales results:', error);
                salesResults.innerHTML = '<p>Error loading results</p>';
            });
        });
    });
</script>