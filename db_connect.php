<?php
// db_connect.php - Native Driver (No Composer Required)
$DB_HOST = 'localhost';
$DB_PORT = '27017';
$DB_NAME = 'car_rental';

try {
    // The Manager class is built into the PHP extension itself
    $manager = new MongoDB\Driver\Manager("mongodb://$DB_HOST:$DB_PORT");
    
    // Check if connection is alive
    $command = new MongoDB\Driver\Command(['ping' => 1]);
    $manager->executeCommand('admin', $command);
    
    // We store the manager and DB name to use in other files
    $db = $DB_NAME; 
    
    // Note: This replaces the $client / $db objects
} catch (MongoDB\Driver\Exception\Exception $e) {
    die("Connection failed: " . $e->getMessage());
}
?>