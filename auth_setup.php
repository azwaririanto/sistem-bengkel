<?php
require_once 'db_connect.php';

// Create users table if it doesn't exist
$sql_users = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)";

if ($mysqli->query($sql_users) === TRUE) {
    echo "Table 'users' created successfully or already exists.<br>";

    // Check if the 'role' column exists, and add it if it doesn't
    $check_column = $mysqli->query("SHOW COLUMNS FROM `users` LIKE 'role'");
    if ($check_column->num_rows == 0) {
        $mysqli->query("ALTER TABLE `users` ADD COLUMN `role` ENUM('admin', 'user') NOT NULL DEFAULT 'user' AFTER `password`");
        echo "Column 'role' added to 'users' table.<br>";
    }

    // Check if default admin user already exists
    $check_user = $mysqli->query("SELECT id FROM users WHERE username = 'admin'");
    if ($check_user->num_rows == 0) {
        // Insert a default admin user
        $username = 'admin';
        $password = 'password'; 
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $role = 'admin';

        $stmt = $mysqli->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $hashed_password, $role);
        
        if ($stmt->execute()) {
            echo "Default admin user created successfully.<br>";
            echo "Username: admin<br>";
            echo "Password: password<br>";
        } else {
            echo "Error creating default user: " . $stmt->error . "<br>";
        }
        $stmt->close();
    } else {
        // If admin exists, ensure its role is 'admin'
        $mysqli->query("UPDATE users SET role = 'admin' WHERE username = 'admin'");
        echo "Default admin user already exists and role is set to admin.<br>";
    }
} else {
    echo "Error creating table 'users': " . $mysqli->error . "<br>";
}

$mysqli->close();
?>