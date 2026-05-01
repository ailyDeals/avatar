<?php
$servername = "localhost";   // অথবা তোমার সার্ভার নাম
$username   = "aviatora_aviator";        // MySQL ইউজারনেম
$password   = "aviatora_aviator";            // MySQL পাসওয়ার্ড
$dbname     = "aviatora_aviator";         // ডাটাবেজের নাম

// Database connection তৈরি করা
$conn = new mysqli($servername, $username, $password, $dbname);

// যদি কানেকশন ব্যর্থ হয়
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Optional: UTF-8 fix
$conn->set_charset("utf8");
?>
