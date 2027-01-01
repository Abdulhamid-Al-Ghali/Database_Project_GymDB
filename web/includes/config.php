<?php
// Database configuration for SQL Server
$serverName = ".\\SQLEXPRESS";  // Local SQL Server Express instance
$database = "GymDB";

// Using Windows Authentication (no username/password needed)
$connectionOptions = array(
    "Database" => $database,
    "TrustServerCertificate" => true,
    "CharacterSet" => "UTF-8"
);

// Global connection (for legacy pages)
$conn = sqlsrv_connect($serverName, $connectionOptions);

if ($conn === false) {
    $errors = sqlsrv_errors();
    $errorMsg = "Could not connect to the database. Make sure SQL Server is running.";
    // Uncomment for debugging:
    // $errorMsg = print_r($errors, true);
}

// Function wrapper for new pages
function getConnection() {
    global $conn;
    return $conn;
}

// Clean SQL Server error messages — strips the ODBC driver prefix
function cleanSqlError($msg) {
    // Remove [Microsoft][ODBC Driver 17 for SQL Server][SQL Server] prefix
    $msg = preg_replace('/\[Microsoft\]\[.*?\]\[SQL Server\]/', '', $msg);
    return trim($msg);
}

// Get a clean error message from the last failed sqlsrv call
function getSqlError() {
    $errors = sqlsrv_errors(SQLSRV_ERR_ERRORS);
    if ($errors) {
        return cleanSqlError($errors[0]['message']);
    }
    return 'Unknown error';
}
?>
