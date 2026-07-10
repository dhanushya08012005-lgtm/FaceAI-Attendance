<?php
date_default_timezone_set('Asia/Kolkata');

$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "aismart";

// Load local database configuration if exists
if (file_exists(__DIR__ . '/config.local.php')) {
    include __DIR__ . '/config.local.php';
}

$con = mysqli_connect($db_host, $db_user, $db_pass, $db_name);
if (mysqli_connect_error()) {
    echo 'connect to database failed';
}
?>