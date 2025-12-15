<?php
// Hostinger Database Configuration Template
// Replace with your actual Hostinger database credentials

function getDB() {
    $host = 'localhost';  // Usually localhost for Hostinger
    $dbname = 'u123456789_yourdb';  // Format: username_databasename
    $username = 'u123456789_user';  // Your Hostinger database username
    $password = 'your_password';    // Your Hostinger database password
    
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch(PDOException $e) {
        die("Connection failed: " . $e->getMessage());
    }
}
?>