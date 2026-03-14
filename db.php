<?php
// ============================================
// DATABASE CONFIGURATION FILE
// ============================================

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');  // Leave empty for XAMPP
define('DB_NAME', 'smart_fueling');  // Your database name

// Razorpay Test Credentials (we'll add this later)
define('RAZORPAY_KEY_ID', 'rzp_test_XXXXXXXXXXXXXX');
define('RAZORPAY_KEY_SECRET', 'XXXXXXXXXXXXXX');

// App Constants
define('SITE_NAME', 'Smart Self Fueling System');
define('SAFETY_VIEW_TIME', 15);  // Minimum seconds to view safety guidelines
define('MAX_FUEL_LIMIT', 50);    // Maximum fuel in liters per transaction
define('CURRENCY', '₹');         // Indian Rupee symbol

// ============================================
// DATABASE CONNECTION
// ============================================

// Create connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if (!$conn) {
    die("<h2 style='color: red; padding: 20px;'>Database Connection Failed!</h2>
         <p>Error: " . mysqli_connect_error() . "</p>
         <p>Please check:</p>
         <ul>
            <li>Is MySQL running in XAMPP?</li>
            <li>Is database name correct? (should be: smart_fueling)</li>
            <li>Check DB_USER and DB_PASS in config</li>
         </ul>");
}

// Set charset to UTF-8
mysqli_set_charset($conn, "utf8mb4");

// ============================================
// HELPER FUNCTIONS
// ============================================

/**
 * Execute SQL query
 */
function executeQuery($sql) {
    global $conn;
    $result = mysqli_query($conn, $sql);
    if (!$result) {
        // Log error but don't show to user in production
        error_log("SQL Error: " . mysqli_error($conn) . " | Query: " . $sql);
        return false;
    }
    return $result;
}

/**
 * Fetch single row
 */
function fetchSingle($sql) {
    global $conn;
    $result = mysqli_query($conn, $sql);
    if ($result && mysqli_num_rows($result) > 0) {
        return mysqli_fetch_assoc($result);
    }
    return null;
}

/**
 * Fetch all rows
 */
function fetchAll($sql) {
    global $conn;
    $result = mysqli_query($conn, $sql);
    $rows = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
    }
    return $rows;
}

/**
 * Escape string to prevent SQL injection
 */
function escapeString($string) {
    global $conn;
    return mysqli_real_escape_string($conn, trim($string));
}

/**
 * Get last inserted ID
 */
function getLastInsertId() {
    global $conn;
    return mysqli_insert_id($conn);
}

/**
 * Count rows in table
 */
function countRows($table, $condition = "") {
    $sql = "SELECT COUNT(*) as count FROM $table";
    if ($condition) {
        $sql .= " WHERE $condition";
    }
    $result = fetchSingle($sql);
    return $result ? $result['count'] : 0;
}

// ============================================
// USER SESSION FUNCTIONS
// ============================================

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if admin is logged in
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

/**
 * Redirect to login if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['error'] = "Please login first";
        header("Location: index.php");
        exit();
    }
}

/**
 * Redirect to admin login if not admin
 */
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        $_SESSION['error'] = "Admin access required";
        header("Location: admin/index.php");
        exit();
    }
}

/**
 * Get current user ID
 */
function getUserId() {
    return isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 0;
}

/**
 * Get current user name
 */
function getUserName() {
    return isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Guest';
}

// ============================================
// FUEL SYSTEM FUNCTIONS
// ============================================

/**
 * Get available pumps
 */
function getAvailablePumps($fuel_type = "", $station_id = null) {
    $condition = "status = 'Available'";
    if ($fuel_type) {
        $condition .= " AND fuel_type = '" . escapeString($fuel_type) . "'";
    }
    if ($station_id) {
        $condition .= " AND station_id = " . (int)$station_id;
    }
    
    $sql = "SELECT * FROM pumps WHERE $condition ORDER BY pump_number";
    return fetchAll($sql);
}

/**
 * Get available pumps for specific station
 */
function getAvailablePumpsForStation($station_id) {
    return getAvailablePumps("", $station_id);
}

/**
 * Get fuel price
 */
function getFuelPrice($fuel_type) {
    $sql = "SELECT price_per_liter FROM pumps WHERE fuel_type = '" . escapeString($fuel_type) . "' LIMIT 1";
    $result = fetchSingle($sql);
    return $result ? $result['price_per_liter'] : 0;
}

/**
 * Create transaction ID
 */
function generateTransactionId() {
    return 'TXN' . date('Ymd') . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
}

/**
 * Calculate total amount
 */
function calculateTotal($quantity, $price_per_liter) {
    return round($quantity * $price_per_liter, 2);
}

// ============================================
// LOCATION & STATION FUNCTIONS
// ============================================

/**
 * Get nearby gas stations
 */
function getNearbyStations($lat = null, $lng = null) {
    // Default stations if none in database
    $default_stations = [
        [
            'id' => 1,
            'name' => 'Shell Fuel Station',
            'address' => '123 Main Street, Downtown',
            'latitude' => 40.7128,
            'longitude' => -74.0060,
            'distance' => 0.8
        ],
        [
            'id' => 2,
            'name' => 'BP Express',
            'address' => '456 Oak Avenue, Midtown',
            'latitude' => 40.7580,
            'longitude' => -73.9855,
            'distance' => 1.2
        ],
        [
            'id' => 3,
            'name' => 'Exxon Fuel Center',
            'address' => '789 Pine Road, Uptown',
            'latitude' => 40.7831,
            'longitude' => -73.9712,
            'distance' => 2.5
        ],
        [
            'id' => 4,
            'name' => 'Chevron Gas Stop',
            'address' => '321 Elm Street, Westside',
            'latitude' => 40.6782,
            'longitude' => -73.9442,
            'distance' => 3.1
        ]
    ];
    
    // Check if stations table exists
    $table_exists = executeQuery("SHOW TABLES LIKE 'stations'");
    
    if ($table_exists && mysqli_num_rows($table_exists) > 0) {
        // Stations table exists, fetch from database
        $query = "SELECT id, name, address, latitude, longitude 
                  FROM stations 
                  WHERE status = 'active' 
                  ORDER BY id ASC 
                  LIMIT 10";
        
        $result = executeQuery($query);
        $stations = [];
        
        if ($result && mysqli_num_rows($result) > 0) {
            while($row = mysqli_fetch_assoc($result)) {
                if ($lat && $lng && $row['latitude'] && $row['longitude']) {
                    $distance = calculateDistance($lat, $lng, $row['latitude'], $row['longitude']);
                    $row['distance'] = round($distance, 2);
                } else {
                    $row['distance'] = rand(1, 10) / 10; // Random distance for demo
                }
                $stations[] = $row;
            }
            return $stations;
        }
    }
    
    // Return default stations if table doesn't exist or has no data
    return $default_stations;
}

/**
 * Get station by ID
 */
function getStationById($id) {
    // Check if stations table exists
    $table_exists = executeQuery("SHOW TABLES LIKE 'stations'");
    
    if ($table_exists && mysqli_num_rows($table_exists) > 0) {
        $sql = "SELECT * FROM stations WHERE id = " . (int)$id;
        $result = fetchSingle($sql);
        if ($result) {
            return $result;
        }
    }
    
    // Return default station if not found in database
    $default_stations = [
        1 => ['id' => 1, 'name' => 'Shell Fuel Station', 'address' => '123 Main Street, Downtown'],
        2 => ['id' => 2, 'name' => 'BP Express', 'address' => '456 Oak Avenue, Midtown'],
        3 => ['id' => 3, 'name' => 'Exxon Fuel Center', 'address' => '789 Pine Road, Uptown'],
        4 => ['id' => 4, 'name' => 'Chevron Gas Stop', 'address' => '321 Elm Street, Westside']
    ];
    
    return isset($default_stations[$id]) ? $default_stations[$id] : null;
}

/**
 * Calculate distance between two coordinates in kilometers
 */
function calculateDistance($lat1, $lng1, $lat2, $lng2) {
    $earthRadius = 6371; // Earth's radius in kilometers
    
    $latDiff = deg2rad($lat2 - $lat1);
    $lngDiff = deg2rad($lng2 - $lng1);
    
    $a = sin($latDiff/2) * sin($latDiff/2) + 
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * 
         sin($lngDiff/2) * sin($lngDiff/2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return $earthRadius * $c;
}

// ============================================
// SAFETY FUNCTIONS
// ============================================

/**
 * Check if user has viewed safety guidelines
 */
function hasViewedSafety($user_id) {
    $sql = "SELECT COUNT(*) as count FROM safety_logs 
            WHERE user_id = " . (int)$user_id . "
            AND viewed_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)";
    $result = fetchSingle($sql);
    return $result && $result['count'] > 0;
}

/**
 * Log safety guideline view
 */
function logSafetyView($user_id) {
    $ip = $_SERVER['REMOTE_ADDR'];
    $sql = "INSERT INTO safety_logs (user_id, ip_address) 
            VALUES (" . (int)$user_id . ", '" . escapeString($ip) . "')";
    return executeQuery($sql);
}

// ============================================
// ERROR HANDLING
// ============================================

/**
 * Display error message
 */
function showError($message) {
    echo '<div class="alert alert-danger">' . htmlspecialchars($message) . '</div>';
}

/**
 * Display success message
 */
function showSuccess($message) {
    echo '<div class="alert alert-success">' . htmlspecialchars($message) . '</div>';
}

// ============================================
// DEBUGGING (Remove in production)
// ============================================

// Uncomment to see all SQL errors during development
// mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ============================================
// TABLE CREATION FUNCTIONS (For setup)
// ============================================

/**
 * Create stations table if not exists (for first-time setup)
 */
function createStationsTableIfNotExists() {
    $sql = "CREATE TABLE IF NOT EXISTS stations (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL,
        address VARCHAR(255) NOT NULL,
        latitude DECIMAL(10, 8),
        longitude DECIMAL(11, 8),
        phone VARCHAR(20),
        email VARCHAR(100),
        opening_hours VARCHAR(100),
        status ENUM('active', 'inactive', 'maintenance') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    executeQuery($sql);
    
    // Insert sample data if table is empty
    $count = countRows('stations');
    if ($count == 0) {
        $sample_data = [
            "INSERT INTO stations (name, address, latitude, longitude) VALUES ('Shell Fuel Station', '123 Main Street, Downtown', 40.7128, -74.0060)",
            "INSERT INTO stations (name, address, latitude, longitude) VALUES ('BP Express', '456 Oak Avenue, Midtown', 40.7580, -73.9855)",
            "INSERT INTO stations (name, address, latitude, longitude) VALUES ('Exxon Fuel Center', '789 Pine Road, Uptown', 40.7831, -73.9712)",
            "INSERT INTO stations (name, address, latitude, longitude) VALUES ('Chevron Gas Stop', '321 Elm Street, Westside', 40.6782, -73.9442)",
            "INSERT INTO stations (name, address, latitude, longitude) VALUES ('Texaco Fuel Point', '654 Maple Drive, Eastside', 40.7282, -74.0776)"
        ];
        
        foreach ($sample_data as $insert_sql) {
            executeQuery($insert_sql);
        }
    }
}

// Auto-create stations table on first run
createStationsTableIfNotExists();

// Update pumps table to include station_id if it doesn't exist
$check_column = executeQuery("SHOW COLUMNS FROM pumps LIKE 'station_id'");
if (!$check_column || mysqli_num_rows($check_column) == 0) {
    // Add station_id column to pumps table
    executeQuery("ALTER TABLE pumps ADD COLUMN station_id INT DEFAULT 1 AFTER id");
    executeQuery("UPDATE pumps SET station_id = 1 WHERE station_id IS NULL OR station_id = 0");
}

// ============================================
// SESSION CLEANUP ON LOGOUT
// ============================================

/**
 * Clear location session data on logout
 */
function clearLocationSession() {
    if (isset($_SESSION['location_confirmed'])) {
        unset($_SESSION['location_confirmed']);
    }
    if (isset($_SESSION['selected_station'])) {
        unset($_SESSION['selected_station']);
    }
    if (isset($_SESSION['station_id'])) {
        unset($_SESSION['station_id']);
    }
}
?>