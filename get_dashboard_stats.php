<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$today = date('Y-m-d');
$sql = "SELECT 
            COALESCE(SUM(total_amount_paid), 0) as total_sales,
            COALESCE(SUM(CASE WHEN payment_method = 'cash' THEN total_amount_paid ELSE 0 END), 0) as cash_sales,
            COALESCE(SUM(CASE WHEN payment_method = 'e-money' THEN total_amount_paid ELSE 0 END), 0) as emoney_sales,
            COALESCE(SUM(CASE WHEN payment_method = 'debt' THEN total_amount_paid ELSE 0 END), 0) as debt_sales
        FROM sales 
        WHERE DATE(transaction_date) = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $today);
$stmt->execute();
$result = $stmt->get_result();
$stats = $result->fetch_assoc();

// Cast values to floats to ensure they are numbers
$stats['total_sales'] = (float)$stats['total_sales'];
$stats['cash_sales'] = (float)$stats['cash_sales'];
$stats['emoney_sales'] = (float)$stats['emoney_sales'];
$stats['debt_sales'] = (float)$stats['debt_sales'];

header('Content-Type: application/json');
echo json_encode($stats);

$stmt->close();
$conn->close();
?>