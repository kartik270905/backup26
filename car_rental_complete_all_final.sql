-- Create the database
CREATE DATABASE car_rental;
USE car_rental;

-- Create the admins table for admin login (simple password, no hashing)
CREATE TABLE admins (
    username VARCHAR(50) PRIMARY KEY,
    password VARCHAR(50) NOT NULL
);

-- Create the cars table to store car information, including number plate and photo
CREATE TABLE cars (
    id INT AUTO_INCREMENT PRIMARY KEY,
    brand VARCHAR(50) NOT NULL,
    model VARCHAR(50) NOT NULL,
    year INT NOT NULL,
    price_per_day DECIMAL(10, 2) NOT NULL,
    number_plate VARCHAR(20) NOT NULL UNIQUE,
    photo VARCHAR(255) DEFAULT NULL, -- path to uploaded photo
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create the customers table to store user information, including login credentials
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    license_no VARCHAR(50) NOT NULL,
    password VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create the rentals table to store booking information with total cost and status
CREATE TABLE rentals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    car_id INT NOT NULL,
    customer_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    total_cost DECIMAL(10, 2) NOT NULL,
    status ENUM('active', 'cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (car_id) REFERENCES cars(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);

-- Insert sample admin data
INSERT INTO admins (username, password) VALUES ('admin', 'password123');

-- Insert sample car data with number plates and photo (dummy paths as example)
INSERT INTO cars (brand, model, year, price_per_day, number_plate, photo) VALUES
('Toyota', 'Camry', 2020, 50.00, 'ABC123', 'photos/car_1.jpg'),
('Honda', 'Civic', 2019, 45.00, 'XYZ789', 'photos/car_2.jpg');

-- Insert sample customer data
INSERT INTO customers (name, email, phone, license_no, password) VALUES
('John Doe', 'john@example.com', '1234567890', 'LIC123', 'password123'),
('Jane Smith', 'jane@example.com', '0987654321', 'LIC456', 'password456');

-- Insert sample rental data with calculated total cost
INSERT INTO rentals (car_id, customer_id, start_date, end_date, total_cost, status) VALUES
(1, 1, '2023-11-01', '2023-11-04', 150.00, 'active'),
(2, 2, '2023-11-05', '2023-11-07', 90.00, 'active');
    