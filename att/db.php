<?php

// Set PHP time zone to Kolkata
date_default_timezone_set('Asia/Kolkata');

// Create a new connection to MySQL
$conn = new mysqli("localhost", "root", "", "u200522966_bengalnet");

// Check if the connection was successful
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set MySQL time zone to Kolkata
$conn->query("SET time_zone = '+05:30'");

?>
