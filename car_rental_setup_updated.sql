-- Updated car_rental_setup.sql (added photo column to cars)
CREATE DATABASE IF NOT EXISTS car_rental;
USE car_rental;

CREATE TABLE IF NOT EXISTS admins (
    username VARCHAR(50) PRIMARY KEY,
    password VARCHAR(50) NOT NULL
);

CREATE TABLE IF NOT EXISTS cars (
    id INT AUTO_INCREMENT PRIMARY KEY,
    brand VARCHAR(50) NOT NULL,
    model VARCHAR(50) NOT NULL,
    year INT NOT NULL,
    price_per_day DECIMAL(10,2) NOT NULL,
    number_plate VARCHAR(20) NOT NULL UNIQUE,
    photo VARCHAR(255) DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    license_no VARCHAR(50) NOT NULL,
    password VARCHAR(50) NOT NULL
);

CREATE TABLE IF NOT EXISTS rentals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    car_id INT NOT NULL,
    customer_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    total_cost DECIMAL(10, 2) NOT NULL,
    status ENUM('active','cancelled') DEFAULT 'active',
    FOREIGN KEY (car_id) REFERENCES cars(id),
    FOREIGN KEY (customer_id) REFERENCES customers(id)
);

INSERT IGNORE INTO admins (username, password) VALUES ('admin','password123');

INSERT INTO cars (brand, model, year, price_per_day, number_plate, photo) VALUES
('Toyota','Camry',2020,50.00,'ABC123', NULL),
('Honda','Civic',2019,45.00,'XYZ789', NULL);

INSERT IGNORE INTO customers (name, email, phone, license_no, password) VALUES
('John Doe','john@example.com','1234567890','LIC123','password123'),
('Jane Smith','jane@example.com','0987654321','LIC456','password456');

INSERT INTO rentals (car_id, customer_id, start_date, end_date, total_cost, status) VALUES
(1,1,'2023-11-01','2023-11-04',150.00,'active'),
(2,2,'2023-11-05','2023-11-07',90.00,'active');
