<?php
$host = 'localhost';
$port = '3306';
$dbname = 'aismart';
$username = 'root';
$password = ''; 

// Load local database configuration if exists
if (file_exists(__DIR__ . '/../database/config.local.php')) {
    include __DIR__ . '/../database/config.local.php';
    $host = strtok($db_host, ':');
    $port = strpos($db_host, ':') !== false ? substr($db_host, strpos($db_host, ':') + 1) : '3306';
    $dbname = $db_name;
    $username = $db_user;
    $password = $db_pass;
}

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Could not connect to the database $dbname :" . $e->getMessage());
}
?>
