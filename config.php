<?php
// Database configuration
$servername = "localhost"; // or your server name, e.g., "127.0.0.1"
$username = "root"; // your database username
$password = ""; // your database password
$dbname = "airways_agro_&_vet_center"; // your database name
define('BASE_URL', '/improved/');


// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
