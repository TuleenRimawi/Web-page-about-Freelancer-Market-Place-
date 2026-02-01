<?php
// db_config.php
$host = 'localhost:3306';
$dbname = 'web1220211_db';
$username = 'web1220211_dbuser';
$password = 'K^u2W6D!Fm';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $GLOBALS['pdo'] = $conn;
    
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>