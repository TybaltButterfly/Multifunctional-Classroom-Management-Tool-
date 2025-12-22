<?php
// config/db.php

function getDB() {
    $isLocalhost = in_array($_SERVER['SERVER_NAME'], ['localhost', '127.0.0.1']);

    if ($isLocalhost) {
        // Localhost database
        $host = '127.0.0.1';
        $dbname = 'academia_san_martin';
        $username = 'root';
        $password = '';
    } else {
        // Remote InfinityFree database
        $host = 'sql300.infinityfree.com';
        $dbname = 'if0_40696146_academia';
        $username = 'if0_40696146';
        $password = 'Dymmyd11';
    }

    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        die("Database connection failed: " . $e->getMessage());
    }
}
