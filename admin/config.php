<?php
// admin/config.php
ini_set('display_errors', 1);
error_reporting(E_ALL); 

$db_host = 'localhost';
$db_name = 'roindifu_roindifu_roindi_db';
$db_user = 'roindifu_roindifu_roindi_db';
$db_pass = 'N4zzSkjJyYGPKbyhSaQ9';

define('ADMIN_USER', 'roindi_admin');
define('ADMIN_PASS', 'Roindi@2025');

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

session_start();
?>