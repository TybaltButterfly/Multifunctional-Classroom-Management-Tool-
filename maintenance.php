<?php
/**
 * Simple maintenance script for the Academia de San Martin system
 * Run this periodically to clean up temporary data and optimize performance
 */

require_once 'config/database-local.php';

if (php_sapi_name() !== 'cli') {
    die('This script can only be run from command line');
}

$db = getDB();

echo "Starting maintenance tasks...\n";

// Clean up old notifications (older than 30 days)
try {
    $stmt = $db->prepare("DELETE FROM notifications WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $deleted = $stmt->execute();
    $count = $stmt->rowCount();
    echo "Cleaned up $count old notifications\n";
} catch (Exception $e) {
    echo "Error cleaning notifications: " . $e->getMessage() . "\n";
}

// Clean up old SMS logs (older than 90 days)
try {
    $stmt = $db->prepare("DELETE FROM sms_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");
    $deleted = $stmt->execute();
    $count = $stmt->rowCount();
    echo "Cleaned up $count old SMS logs\n";
} catch (Exception $e) {
    echo "Error cleaning SMS logs: " . $e->getMessage() . "\n";
}

// Reset failed login attempts (older than 24 hours)
try {
    $stmt = $db->prepare("UPDATE users SET login_attempts = 0, locked_until = NULL WHERE locked_until < NOW()");
    $updated = $stmt->execute();
    $count = $stmt->rowCount();
    echo "Reset $count locked user accounts\n";
} catch (Exception $e) {
    echo "Error resetting login attempts: " . $e->getMessage() . "\n";
}

// Optimize database tables
try {
    $tables = ['users', 'grades', 'attendance', 'notifications', 'sms_log'];
    foreach ($tables as $table) {
        $db->exec("OPTIMIZE TABLE $table");
    }
    echo "Optimized database tables\n";
} catch (Exception $e) {
    echo "Error optimizing tables: " . $e->getMessage() . "\n";
}

echo "Maintenance completed successfully!\n";
?>