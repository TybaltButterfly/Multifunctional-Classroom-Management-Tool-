<?php
ob_start();
session_start();
require_once 'auth/session-timeout.php';
require_once 'config/db-infinity.php';
require_once 'teacher-notifications.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['TEACHER', 'ADVISER', 'STUDENT'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$db = getDB();
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'unread_count':
            if ($user_role === 'STUDENT') {
                // Student notifications from basic notifications table
                $stmt = $db->prepare("
                    SELECT COUNT(*) as count
                    FROM notifications
                    WHERE user_id = ? AND is_read = FALSE
                ");
                $stmt->execute([$user_id]);
                $count = $stmt->fetch()['count'];
            } else {
                // Teacher notifications
                $count = getUnreadNotificationCount($user_id, $db);
            }
            echo json_encode(['count' => $count]);
            break;

        case 'recent':
            $limit = (int)($_GET['limit'] ?? 10);
            if ($user_role === 'STUDENT') {
                // Student notifications from basic notifications table
                $stmt = $db->prepare("
                    SELECT id, title, message, created_at, is_read
                    FROM notifications
                    WHERE user_id = ?
                    ORDER BY created_at DESC
                    LIMIT ?
                ");
                $stmt->execute([$user_id, $limit]);
                $notifications = $stmt->fetchAll();
            } else {
                // Teacher notifications
                $notifications = getRecentNotifications($user_id, $limit, $db);
            }
            echo json_encode(['notifications' => $notifications]);
            break;

        case 'mark_read':
            $notification_id = $_POST['notification_id'] ?? '';
            if (empty($notification_id)) {
                http_response_code(400);
                echo json_encode(['error' => 'Notification ID required']);
                exit();
            }

            if ($user_role === 'STUDENT') {
                // Mark student notification as read
                $stmt = $db->prepare("
                    UPDATE notifications
                    SET is_read = TRUE
                    WHERE id = ? AND user_id = ?
                ");
                $stmt->execute([$notification_id, $user_id]);
                $success = $stmt->rowCount() > 0;
            } else {
                // Mark teacher notification as read
                $success = markNotificationAsRead($notification_id, $user_id, $db);
            }
            echo json_encode(['success' => $success]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}
?>
