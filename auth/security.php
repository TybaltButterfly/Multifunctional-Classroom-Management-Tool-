<?php
// Security functions for admin panel

function checkAdminAccess() {
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ADMIN') {
        header('Location: login.php');
        exit();
    }
}

function checkSessionTimeout($timeout_minutes = 30) {
    if (isset($_SESSION['last_activity'])) {
        $inactive_time = time() - $_SESSION['last_activity'];
        if ($inactive_time > ($timeout_minutes * 60)) {
            session_destroy();
            header('Location: login.php?timeout=1');
            exit();
        }
    }
    $_SESSION['last_activity'] = time();
}

function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function logAuditAction($action, $target_user_id = null, $details = null) {
    global $db;
    try {
        $db->exec("
            CREATE TABLE IF NOT EXISTS audit_logs (
                id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
                admin_id VARCHAR(36) NOT NULL,
                action VARCHAR(100) NOT NULL,
                target_user_id VARCHAR(36),
                details TEXT,
                ip_address VARCHAR(45),
                user_agent TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (admin_id) REFERENCES users(id),
                FOREIGN KEY (target_user_id) REFERENCES users(id)
            )
        ");
        
        $stmt = $db->prepare("
            INSERT INTO audit_logs (admin_id, action, target_user_id, details, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            $action,
            $target_user_id,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ]);
    } catch (Exception $e) {
        error_log("Audit log failed: " . $e->getMessage());
    }
}

function requireHTTPS() {
    // Skip HTTPS redirect for ngrok and localhost
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if (strpos($host, 'ngrok') !== false || strpos($host, 'localhost') !== false) {
        return;
    }
    
    if (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on') {
        $redirect_url = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
        header("Location: $redirect_url", true, 301);
        exit();
    }
}
?>