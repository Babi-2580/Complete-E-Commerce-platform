<?php
$conn = new mysqli("localhost", "root", "", "ecommerce_db", 3306);

if ($conn->connect_error) {
  die("❌ Connection failed: " . $conn->connect_error);
}

echo "✅ Connected to MySQL successfully!<br>";
echo "✅ Database: ecommerce_db<br>";
echo "✅ Server version: " . $conn->server_info;
