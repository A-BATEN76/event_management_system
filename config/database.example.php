<?php

// Database Configuration Example

$host = "127.0.0.1";
$username = "your_database_username";
$password = "your_database_password";
$database = "your_database_name";
$port = 3306;

// Connect to Database

$conn = mysqli_connect(
    $host,
    $username,
    $password,
    $database,
    $port
);

if (!$conn) {
    die("Database Connection Failed.");
}

?>