<?php
header('Content-Type: application/json');
include('config.php'); // Database connection

// Get company's total value
$company_value_query = "SELECT SUM(buying_price * stock_level) AS total_value FROM products";
$company_value_result = $conn->query($company_value_query);
$totalCompanyValue = 0;

if ($company_value_result && $company_value_result->num_rows > 0) {
    $row = $company_value_result->fetch_assoc();
    $totalCompanyValue = $row['total_value'];
}

// Get sales and profit for the last 6 months
$six_months_query = "
    SELECT DATE_FORMAT(transaction_date, '%Y-%m') AS month,
           SUM(total_amount_paid) AS total_sales,
           SUM(total_amount_paid - buying_price) AS total_profit
    FROM sales
    WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY month
    ORDER BY month ASC";
$six_months_result = $conn->query($six_months_query);

$months = $sales_data = $profit_data = [];
while ($row = $six_months_result->fetch_assoc()) {
    $months[] = $row['month'];
    $sales_data[] = (float) $row['total_sales'];
    $profit_data[] = (float) $row['total_profit'];
}

// Get sales and profit for the last 7 days
$seven_days_query = "
    SELECT DATE_FORMAT(transaction_date, '%Y-%m-%d') AS day,
           SUM(total_amount_paid) AS total_sales,
           SUM(total_amount_paid - buying_price) AS total_profit
    FROM sales
    WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY day
    ORDER BY day ASC";
$seven_days_result = $conn->query($seven_days_query);

$days = $sales_week_data = $profit_week_data = [];
while ($row = $seven_days_result->fetch_assoc()) {
    $days[] = $row['day'];
    $sales_week_data[] = (float) $row['total_sales'];
    $profit_week_data[] = (float) $row['total_profit'];
}

echo json_encode([
    "totalCompanyValue" => number_format($totalCompanyValue, 2),
    "months" => $months,
    "sales_data" => $sales_data,
    "profit_data" => $profit_data,
    "days" => $days,
    "sales_week_data" => $sales_week_data,
    "profit_week_data" => $profit_week_data
]);

$conn->close();
?>
