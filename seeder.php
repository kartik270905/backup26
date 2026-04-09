<?php
// seeder.php - Native MongoDB Seeder (No Composer)
include 'db_connect.php'; 

try {
    // 1. Seed ADMIND
    $adminBulk = new MongoDB\Driver\BulkWrite;
    $adminBulk->insert(['username' => 'admin', 'password' => 'password123']);
    $manager->executeBulkWrite("$db.admins", $adminBulk);

    // 2. Seed CARS
    $carsBulk = new MongoDB\Driver\BulkWrite;
    // We store the IDs to use them for rentals later
    $car1_id = new MongoDB\BSON\ObjectId();
    $car2_id = new MongoDB\BSON\ObjectId();

    $carsBulk->insert([
        '_id' => $car1_id,
        'brand' => 'Toyota',
        'model' => 'Camry',
        'year' => 2020,
        'price_per_day' => 50.00,
        'number_plate' => 'ABC123',
        'photo' => 'photos/car_1.jpg',
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ]);
    $carsBulk->insert([
        '_id' => $car2_id,
        'brand' => 'Honda',
        'model' => 'Civic',
        'year' => 2019,
        'price_per_day' => 45.00,
        'number_plate' => 'XYZ789',
        'photo' => 'photos/car_2.jpg',
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ]);
    $manager->executeBulkWrite("$db.cars", $carsBulk);

    // 3. Seed CUSTOMERS
    $custBulk = new MongoDB\Driver\BulkWrite;
    $cust1_id = new MongoDB\BSON\ObjectId();
    $cust2_id = new MongoDB\BSON\ObjectId();

    $custBulk->insert([
        '_id' => $cust1_id,
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'phone' => '1234567890',
        'license_no' => 'LIC123',
        'password' => 'password123',
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ]);
    $custBulk->insert([
        '_id' => $cust2_id,
        'name' => 'Jane Smith',
        'email' => 'jane@example.com',
        'phone' => '0987654321',
        'license_no' => 'LIC456',
        'password' => 'password456',
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ]);
    $manager->executeBulkWrite("$db.customers", $custBulk);

    // 4. Seed RENTALS (Using the ObjectIds from above)
    $rentalBulk = new MongoDB\Driver\BulkWrite;
    $rentalBulk->insert([
        'car_id' => $car1_id,
        'customer_id' => $cust1_id,
        'start_date' => new MongoDB\BSON\UTCDateTime(strtotime('2023-11-01') * 1000),
        'end_date' => new MongoDB\BSON\UTCDateTime(strtotime('2023-11-04') * 1000),
        'total_cost' => 150.00,
        'status' => 'active',
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ]);
    $rentalBulk->insert([
        'car_id' => $car2_id,
        'customer_id' => $cust2_id,
        'start_date' => new MongoDB\BSON\UTCDateTime(strtotime('2023-11-05') * 1000),
        'end_date' => new MongoDB\BSON\UTCDateTime(strtotime('2023-11-07') * 1000),
        'total_cost' => 90.00,
        'status' => 'active',
        'created_at' => new MongoDB\BSON\UTCDateTime()
    ]);
    $manager->executeBulkWrite("$db.rentals", $rentalBulk);

    echo "Database seeded successfully!";

} catch (MongoDB\Driver\Exception\Exception $e) {
    echo "Error seeding database: " . $e->getMessage();
}
?>