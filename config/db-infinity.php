<?php
// config/db-infinity.php
// Remote database connection for InfinityFree

function getDB() {
    $host = 'sql300.infinityfree.com';   // InfinityFree MySQL host
    $dbname = 'if0_40696146_academia';   // Remote database name
    $username = 'if0_40696146';          // Remote username
    $password = 'Dymmyd11';              // Remote password

    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        die("Database connection failed: " . $e->getMessage());
    }
}
?>
