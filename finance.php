<?php
session_start();
include 'config.php';

$total_sales = 0;
$total_expense = 0;
$net_profit = 0;
$total_company_value = 0;

$start_date = isset($_POST['start_date']) ? $_POST['start_date'] : '';
$end_date = isset($_POST['end_date']) ? $_POST['end_date'] : '';

// Set default dates to today if no date range is provided
if (empty($start_date) && empty($end_date)) {
    $start_date = date('Y-m-d');
    $end_date = date('Y-m-d');
}

// Fetch total sales
$sql_sales = "SELECT SUM(total_amount_paid) as total_sales FROM sales WHERE DATE(transaction_date) BETWEEN ? AND ?";
$stmt_sales = $conn->prepare($sql_sales);
$stmt_sales->bind_param("ss", $start_date, $end_date);
$stmt_sales->execute();
$result_sales = $stmt_sales->get_result();
if ($row_sales = $result_sales->fetch_assoc()) {
    $total_sales = $row_sales['total_sales'] ?: 0; // Default to 0 if null
}

// Fetch total expense using the buying_price in the sales table
$sql_expense = "SELECT SUM(buying_price) as total_expense FROM sales WHERE DATE(transaction_date) BETWEEN ? AND ?";
$stmt_expense = $conn->prepare($sql_expense);
$stmt_expense->bind_param("ss", $start_date, $end_date);
$stmt_expense->execute();
$result_expense = $stmt_expense->get_result();
if ($row_expense = $result_expense->fetch_assoc()) {
    $total_expense = $row_expense['total_expense'] ?: 0; // Default to 0 if null
}

// Calculate net profit
$net_profit = $total_sales - $total_expense;

// Fetch total company value (sum of buying_price * stock_level from products)
$sql_company_value = "SELECT SUM(buying_price * stock_level) as total_value FROM products";
$stmt_company_value = $conn->prepare($sql_company_value);
$stmt_company_value->execute();
$result_company_value = $stmt_company_value->get_result();
if ($row_company_value = $result_company_value->fetch_assoc()) {
    $total_company_value = $row_company_value['total_value'] ?: 0; // Default to 0 if null
}

$conn->close();
?>

<!-- Financial Section Content -->
<section class="financial-section">
    <div class="form-container">
        <form method="POST" action="" id="financeSearchForm">
            <div class="form-controls">
                <div class="form-group">
                    <label for="start_date">Start Date:</label>
                    <input type="date" id="start_date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="end_date">End Date:</label>
                    <input type="date" id="end_date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>" class="form-control" required>
                </div>
                <button type="submit" class="button search-btn">Search</button>
            </div>
        </form>
    </div>
    <div class="row">
        <div class="col-md-6">
            <div id="financial-results" class="financial-card">
                <h3>Summary for <?php echo htmlspecialchars($start_date); ?> to <?php echo htmlspecialchars($end_date); ?></h3>
                <div class="financial-details">
                    <p><strong>Total Sales:</strong> <?php echo number_format($total_sales, 2); ?></p>
                    <p><strong>Total Expense:</strong> <?php echo number_format($total_expense, 2); ?></p>
                    <p><strong>Net Profit:</strong> <?php echo number_format($net_profit, 2); ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="financial-card company-value-card">
                <h3>Total Company Value</h3>
                <p><?php echo number_format($total_company_value, 2); ?></p>
            </div>
        </div>
    </div>
</section>

<!-- Bootstrap CSS (for standalone testing; remove if dashboard already includes it) -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
    .financial-section {
        padding: 20px;
        width: 90%;
        margin: 20px auto;
        background: white;
        border-radius: 10px;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
    }

    .form-container {
        margin-bottom: 20px;
    }

    .form-controls {
        display: flex;
        align-items: flex-end;
        gap: 15px;
        flex-wrap: wrap;
    }

    .form-group {
        margin: 0;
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

    .search-btn {
        margin-left: 0;
    }

    .financial-card {
        background: white;
        padding: 15px;
        border-radius: 5px;
        box-shadow: 0 0 5px rgba(0, 0, 0, 0.1);
        text-align: center;
        margin-bottom: 20px;
    }

    .financial-card h3 {
        color: #007bff;
        margin-bottom: 10px;
        font-size: 18px;
    }

    .financial-card p {
        font-size: 24px;
        margin: 5px 0;
        color: #333;
    }

    .financial-details p {
        font-size: 18px;
        text-align: left;
    }

    .financial-details strong {
        display: inline-block;
        width: 150px;
        color: #007bff;
    }

    .company-value-card p {
        font-size: 24px;
    }
</style>

<script>
const baseURL = "<?php echo BASE_URL; ?>";
// Function to initialize the form submission handler
function initializeFinanceSearch() {
    const form = document.getElementById('financeSearchForm');
    const financialResults = document.getElementById('financial-results');

    if (!form || !financialResults) {
        console.error('Form or results container not found');
        return;
    }

    console.log('Initializing finance search handler'); // Debug log

    form.addEventListener('submit', function(e) {
        e.preventDefault(); // Prevent default form submission
        console.log('Form submission intercepted'); // Debug log

        const formData = new FormData(form);
        
        // Use an absolute path (adjust this to your actual server path)
        const fetchUrl = baseURL + 'finance.php'; // Replace with your correct absolute path, e.g., '/yourapp/finance.php'

        fetch(fetchUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin' // Include cookies/session data
        })
        .then(response => {
            console.log('Fetch response status:', response.status); // Debug log
            if (!response.ok) {
                throw new Error(`Network response was not ok: ${response.status} ${response.statusText}`);
            }
            return response.text();
        })
        .then(html => {
            console.log('HTML response received'); // Debug log
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newResults = doc.querySelector('#financial-results');
            if (newResults) {
                financialResults.innerHTML = newResults.innerHTML;
                console.log('Financial results updated successfully'); // Debug log
            } else {
                financialResults.innerHTML = '<p>Error: No financial results found in response</p>';
                console.error('No #financial-results found in response'); // Debug log
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            financialResults.innerHTML = '<p>Error loading results: ' + error.message + '</p>';
        });
    });
}

// Run initialization immediately and ensure it works after dashboard AJAX load
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM fully loaded, initializing finance search'); // Debug log
    initializeFinanceSearch();
});

// For dynamic loading by dashboard AJAX
if (window.location.pathname.includes('dashboard.php')) {
    console.log('Detected dashboard context, initializing finance search'); // Debug log
    initializeFinanceSearch();
}
</script>