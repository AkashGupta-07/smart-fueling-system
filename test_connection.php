<?php
// Save this as test_connection.php in your project folder
require_once 'db.php';

echo "<h2 style='color: green; padding: 20px; background: #f0f0f0; border-radius: 10px;'>";
echo "✅ Smart Fueling System - Database Test";
echo "</h2>";

echo "<div style='padding: 20px; background: white; margin: 20px; border: 1px solid #ddd;'>";

// 1. Test connection
echo "<h3>1. Database Connection:</h3>";
if ($conn) {
    echo "<p style='color: green;'>✅ Connected to: " . DB_NAME . "</p>";
} else {
    echo "<p style='color: red;'>❌ Connection Failed</p>";
}

// 2. Check tables
echo "<h3>2. Database Tables:</h3>";
$tables = ['users', 'pumps', 'transactions', 'admin'];
echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>";
echo "<tr><th>Table</th><th>Records</th><th>Status</th></tr>";

foreach ($tables as $table) {
    $sql = "SHOW TABLES LIKE '$table'";
    $exists = mysqli_query($conn, $sql);
    
    if (mysqli_num_rows($exists) > 0) {
        $count_sql = "SELECT COUNT(*) as count FROM $table";
        $result = mysqli_query($conn, $count_sql);
        $row = mysqli_fetch_assoc($result);
        $count = $row['count'];
        
        echo "<tr>";
        echo "<td>$table</td>";
        echo "<td>$count</td>";
        echo "<td style='color: green;'>✅ Exists</td>";
        echo "</tr>";
    } else {
        echo "<tr>";
        echo "<td>$table</td>";
        echo "<td>0</td>";
        echo "<td style='color: red;'>❌ Missing</td>";
        echo "</tr>";
    }
}
echo "</table>";

// 3. Test sample data
echo "<h3>3. Sample Data Check:</h3>";

// Check admin
$admin_sql = "SELECT username, full_name FROM admin";
$admin_result = mysqli_query($conn, $admin_sql);
echo "<p><strong>Admin Users:</strong></p>";
if (mysqli_num_rows($admin_result) > 0) {
    echo "<ul>";
    while ($admin = mysqli_fetch_assoc($admin_result)) {
        echo "<li>" . $admin['username'] . " - " . $admin['full_name'] . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color: orange;'>⚠️ No admin users found</p>";
}

// Check pumps
$pumps_sql = "SELECT pump_number, fuel_type, price_per_liter, status FROM pumps";
$pumps_result = mysqli_query($conn, $pumps_sql);
echo "<p><strong>Fuel Pumps:</strong></p>";
if (mysqli_num_rows($pumps_result) > 0) {
    echo "<table border='1' cellpadding='8' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Pump No</th><th>Fuel Type</th><th>Price/L</th><th>Status</th></tr>";
    while ($pump = mysqli_fetch_assoc($pumps_result)) {
        $status_color = $pump['status'] == 'Available' ? 'green' : 'orange';
        echo "<tr>";
        echo "<td>" . $pump['pump_number'] . "</td>";
        echo "<td>" . $pump['fuel_type'] . "</td>";
        echo "<td>₹" . $pump['price_per_liter'] . "</td>";
        echo "<td style='color: $status_color;'>" . $pump['status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "</div>";

// Quick links
echo "<div style='margin: 20px; padding: 15px; background: #e8f4f8; border-radius: 5px;'>";
echo "<h3>Quick Links:</h3>";
echo "<p><a href='index.php'>Go to Login Page</a></p>";
echo "<p><a href='http://localhost/phpmyadmin' target='_blank'>Open phpMyAdmin</a></p>";
echo "</div>";
?>