<?php
include 'config.php'; // Ensure this file connects to your database

// Admin details
$full_name = "Admin";
$id_number = "0000000";
$phone_number = "0000000";
$username = "admin";
$role = "admin";
$passcode = "admin1234"; // Plain text password

// Hash the passcode securely
$hashed_passcode = password_hash($passcode, PASSWORD_DEFAULT);

// Check if the admin user already exists
$check_sql = "SELECT * FROM users WHERE username = ?";
$stmt = $conn->prepare($check_sql);
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    echo "Admin user already exists!";
} else {
    // Insert the admin user into the database
    $sql = "INSERT INTO users (full_name, id_number, phone_number, username, passcode, role) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssss", $full_name, $id_number, $phone_number, $username, $hashed_passcode, $role);

    if ($stmt->execute()) {
        echo "Admin user created successfully!";
    } else {
        echo "Error creating admin user: " . $stmt->error;
    }
}

$stmt->close();
$conn->close();
?>
