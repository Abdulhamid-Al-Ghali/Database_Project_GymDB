<?php
// Database configuration for SQL Server
$serverName = "localhost"; // Change to your SQL Server instance (e.g., "localhost\SQLEXPRESS")
$database = "GymDB";

// Using SQL Server Authentication
$username = "sa";       // Change to your SQL Server username
$password = "your_password"; // Change to your SQL Server password

$connectionOptions = array(
    "Database" => $database,
    "Uid" => $username,
    "PWD" => $password,
    "TrustServerCertificate" => true
);

$conn = sqlsrv_connect($serverName, $connectionOptions);

if ($conn === false) {
    die("Connection failed: " . print_r(sqlsrv_errors(), true));
}
?>
