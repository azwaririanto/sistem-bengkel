<?php
require_once 'db_connect.php';

// Create customers table
$sql_customers = "CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    phone VARCHAR(50),
    address TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";
if ($mysqli->query($sql_customers) === TRUE) {
    echo "Table customers created successfully or already exists.<br>";
} else {
    echo "Error creating table customers: " . $mysqli->error . "<br>";
}

// Create inventory_items table
$sql_inventory_items = "CREATE TABLE IF NOT EXISTS inventory_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    category VARCHAR(100),
    price DECIMAL(10, 2) NOT NULL,
    stock INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";
if ($mysqli->query($sql_inventory_items) === TRUE) {
    echo "Table inventory_items created successfully or already exists.<br>";
} else {
    echo "Error creating table inventory_items: " . $mysqli->error . "<br>";
}

// Create invoices table
$sql_invoices = "CREATE TABLE IF NOT EXISTS invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(100) NOT NULL UNIQUE,
    customer_id INT,
    invoice_date DATE NOT NULL,
    description TEXT,
    amount DECIMAL(10, 2) NOT NULL,
    status VARCHAR(50),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id)
)";
if ($mysqli->query($sql_invoices) === TRUE) {
    echo "Table invoices created successfully or already exists.<br>";
} else {
    echo "Error creating table invoices: " . $mysqli->error . "<br>";
}

// Create stock_transactions table
$sql_stock_transactions = "CREATE TABLE IF NOT EXISTS stock_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT,
    type ENUM('masuk', 'keluar') NOT NULL,
    quantity INT NOT NULL,
    transaction_date DATE NOT NULL,
    note TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id) REFERENCES inventory_items(id)
)";
if ($mysqli->query($sql_stock_transactions) === TRUE) {
    echo "Table stock_transactions created successfully or already exists.<br>";
} else {
    echo "Error creating table stock_transactions: " . $mysqli->error . "<br>";
}

$mysqli->close();
?>