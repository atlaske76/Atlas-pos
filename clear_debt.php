<?php
session_start();
include 'config.php';
require 'auth_guard.php';

// Restrict access to admins and owners
if ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'owner') {
    header("Location: forbidden.php");
    exit();
}

// Handle debt clearing via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_debt'])) {
    $transaction_id = filter_input(INPUT_POST, 'transaction_id', FILTER_VALIDATE_INT);

    if (!$transaction_id || $transaction_id <= 0) {
        $_SESSION['debt_error'] = 'Invalid transaction ID.';
        header("Location: admin_dashboard.php");
        exit();
    }

    try {
        // Update the debt status for this specific transaction
        $sql = "UPDATE debts 
                SET status = 'paid'
                WHERE id = ? 
                AND status = 'unpaid'";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $transaction_id);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $_SESSION['debt_message'] = 'Debt marked as paid successfully!';
            } else {
                $_SESSION['debt_error'] = 'No unpaid debts found for this transaction or already paid.';
            }
        } else {
            $_SESSION['debt_error'] = 'Database error: ' . $stmt->error;
        }
        
        $stmt->close();
    } catch (Exception $e) {
        $_SESSION['debt_error'] = 'Error: ' . $e->getMessage();
    }
    
    $conn->close();
    header("Location: admin_dashboard.php");
    exit();
}

// If accessed directly or not via POST, redirect to debts page
header("Location: admin_dashboard.php");
exit();
?>