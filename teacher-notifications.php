<?php
// Teacher notifications for student feedback

function getTeacherNotifications($teacher_id, $db) {
    try {
        // Create table if not exists
        $db->exec("
            CREATE TABLE IF NOT EXISTS teacher_notifications (
                id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
                teacher_id VARCHAR(36) NOT NULL,
                student_id VARCHAR(36) NOT NULL,
                subject_id VARCHAR(36),
                feedback_id VARCHAR(36),
                type VARCHAR(50) NOT NULL,
                message TEXT NOT NULL,
                is_addressed BOOLEAN DEFAULT FALSE,
                teacher_response TEXT,
                addressed_at TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        $stmt = $db->prepare("
            SELECT tn.id, tn.type as concern_type, tn.message as feedback_message, 
                   CASE WHEN tn.is_addressed THEN 'resolved' ELSE 'pending' END as status, 
                   tn.created_at,
                   CONCAT(u.first_name, ' ', u.last_name) as student_name,
                   subj.name as subject_name,
                   tn.is_addressed,
                   tn.teacher_response,
                   tn.feedback_id
            FROM teacher_notifications tn
            JOIN users u ON tn.student_id = u.id
            LEFT JOIN subjects subj ON tn.subject_id = subj.id
            WHERE tn.teacher_id = ?
            ORDER BY tn.created_at DESC
        ");
        $stmt->execute([$teacher_id]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

function createTeacherNotification($student_id, $subject_id, $feedback_id, $type, $message, $db) {
    try {
        // Create teacher_notifications table if it doesn't exist
        $db->exec("
            CREATE TABLE IF NOT EXISTS teacher_notifications (
                id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
                teacher_id VARCHAR(36) NOT NULL,
                student_id VARCHAR(36) NOT NULL,
                subject_id VARCHAR(36),
                feedback_id VARCHAR(36),
                type VARCHAR(50) NOT NULL,
                message TEXT NOT NULL,
                is_addressed BOOLEAN DEFAULT FALSE,
                teacher_response TEXT,
                addressed_at TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (teacher_id) REFERENCES users(id),
                FOREIGN KEY (student_id) REFERENCES users(id),
                FOREIGN KEY (subject_id) REFERENCES subjects(id)
            )
        ");
        
        // Find teacher for this subject
        $stmt = $db->prepare("
            SELECT DISTINCT teacher_id 
            FROM teacher_loads 
            WHERE subject_id = ?
        ");
        $stmt->execute([$subject_id]);
        $teachers = $stmt->fetchAll();
        
        foreach ($teachers as $teacher) {
            $stmt = $db->prepare("
                INSERT INTO teacher_notifications (teacher_id, student_id, subject_id, feedback_id, type, message, created_at)
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$teacher['teacher_id'], $student_id, $subject_id, $feedback_id, $type, $message]);
        }
    } catch (Exception $e) {
        // Silently fail if there's an error
    }
}

function respondToFeedback($notification_id, $response, $teacher_id, $db) {
    try {
        $stmt = $db->prepare("
            UPDATE teacher_notifications 
            SET teacher_response = ?, is_addressed = TRUE, addressed_at = NOW() 
            WHERE id = ? AND teacher_id = ?
        ");
        $stmt->execute([$response, $notification_id, $teacher_id]);
        
        // Update original feedback status if feedback_id exists
        $stmt = $db->prepare("
            UPDATE student_feedback sf
            JOIN teacher_notifications tn ON sf.id = tn.feedback_id
            SET sf.status = 'reviewed', sf.adviser_response = ?
            WHERE tn.id = ?
        ");
        $stmt->execute([$response, $notification_id]);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

function createRecordStatusNotification($teacher_id, $quarter_package_id, $status, $subject_name, $section_name, $db) {
    try {
        // Create table if not exists
        $db->exec("
            CREATE TABLE IF NOT EXISTS record_status_notifications (
                id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
                teacher_id VARCHAR(36) NOT NULL,
                quarter_package_id VARCHAR(36) NOT NULL,
                status VARCHAR(50) NOT NULL,
                message TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        $messages = [
            'Adviser Approved' => "Adviser has approved your submitted records for $subject_name - $section_name.",
            'Approved' => "Admin has approved your records for $subject_name - $section_name.",
            'Released' => "Final grades for $subject_name - $section_name are now released and visible to students."
        ];
        
        $message = $messages[$status] ?? "Status updated for $subject_name - $section_name.";
        
        $stmt = $db->prepare("
            INSERT INTO record_status_notifications (teacher_id, quarter_package_id, status, message, created_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$teacher_id, $quarter_package_id, $status, $message]);
    } catch (Exception $e) {
        // Silently fail
    }
}

function getRecordStatusNotifications($teacher_id, $db) {
    $stmt = $db->prepare("
        SELECT rsn.*, 
               qp.quarter,
               subj.name as subject_name,
               sec.name as section_name
        FROM record_status_notifications rsn
        JOIN quarter_packages qp ON rsn.quarter_package_id = qp.id
        JOIN subjects subj ON qp.subject_id = subj.id
        JOIN sections sec ON qp.section_id = sec.id
        WHERE rsn.teacher_id = ?
        ORDER BY rsn.created_at DESC
    ");
    $stmt->execute([$teacher_id]);
    return $stmt->fetchAll();
}

function getAllQuarterPackages($teacher_id, $db) {
    try {
        // Create quarter_packages table if it doesn't exist
        $db->exec("
            CREATE TABLE IF NOT EXISTS quarter_packages (
                id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
                teacher_id VARCHAR(36) NOT NULL,
                subject_id VARCHAR(36) NOT NULL,
                section_id VARCHAR(36) NOT NULL,
                quarter ENUM('Q1', 'Q2', 'Q3', 'Q4') NOT NULL,
                status ENUM('Draft', 'Submitted', 'Adviser Approved', 'Returned', 'Approved', 'Released') DEFAULT 'Draft',
                submitted_at TIMESTAMP NULL,
                approved_at TIMESTAMP NULL,
                released_at TIMESTAMP NULL,
                adviser_remarks TEXT,
                admin_remarks TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (teacher_id) REFERENCES users(id),
                FOREIGN KEY (subject_id) REFERENCES subjects(id),
                FOREIGN KEY (section_id) REFERENCES sections(id)
            )
        ");

        $stmt = $db->prepare("
            SELECT qp.*,
                   subj.name as subject_name,
                   sec.name as section_name
            FROM quarter_packages qp
            JOIN subjects subj ON qp.subject_id = subj.id
            JOIN sections sec ON qp.section_id = sec.id
            WHERE qp.teacher_id = ?
            ORDER BY qp.updated_at DESC
        ");
        $stmt->execute([$teacher_id]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

function getUnreadNotificationCount($teacher_id, $db) {
    try {
        // Count unread teacher notifications
        $stmt = $db->prepare("
            SELECT COUNT(*) as count
            FROM teacher_notifications
            WHERE teacher_id = ? AND is_addressed = FALSE
        ");
        $stmt->execute([$teacher_id]);
        $teacher_notifications = $stmt->fetch()['count'];

        // Count unread record status notifications (assuming they don't have a read flag, so all are unread)
        $stmt = $db->prepare("
            SELECT COUNT(*) as count
            FROM record_status_notifications
            WHERE teacher_id = ?
        ");
        $stmt->execute([$teacher_id]);
        $record_notifications = $stmt->fetch()['count'];

        return $teacher_notifications + $record_notifications;
    } catch (Exception $e) {
        return 0;
    }
}

function getRecentNotifications($teacher_id, $limit = 10, $db) {
    try {
        // Get recent teacher notifications
        $stmt = $db->prepare("
            SELECT
                tn.id,
                'feedback' as type,
                tn.type as concern_type,
                tn.message as message,
                tn.created_at,
                CONCAT(u.first_name, ' ', u.last_name) as student_name,
                subj.name as subject_name,
                tn.is_addressed as is_read,
                tn.feedback_id
            FROM teacher_notifications tn
            JOIN users u ON tn.student_id = u.id
            LEFT JOIN subjects subj ON tn.subject_id = subj.id
            WHERE tn.teacher_id = ?
            ORDER BY tn.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$teacher_id, $limit]);
        $teacher_notifications = $stmt->fetchAll();

        // Get recent record status notifications
        $stmt = $db->prepare("
            SELECT
                rsn.id,
                'status' as type,
                rsn.status as concern_type,
                rsn.message as message,
                rsn.created_at,
                '' as student_name,
                CONCAT(subj.name, ' - ', sec.name) as subject_name,
                TRUE as is_read,
                rsn.quarter_package_id as feedback_id
            FROM record_status_notifications rsn
            JOIN quarter_packages qp ON rsn.quarter_package_id = qp.id
            JOIN subjects subj ON qp.subject_id = subj.id
            JOIN sections sec ON qp.section_id = sec.id
            WHERE rsn.teacher_id = ?
            ORDER BY rsn.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$teacher_id, $limit]);
        $record_notifications = $stmt->fetchAll();

        // Combine and sort by created_at
        $all_notifications = array_merge($teacher_notifications, $record_notifications);
        usort($all_notifications, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });

        return array_slice($all_notifications, 0, $limit);
    } catch (Exception $e) {
        return [];
    }
}

function markNotificationAsRead($notification_id, $teacher_id, $db) {
    try {
        // Try to mark as read in teacher_notifications first
        $stmt = $db->prepare("
            UPDATE teacher_notifications
            SET is_addressed = TRUE, addressed_at = NOW()
            WHERE id = ? AND teacher_id = ?
        ");
        $stmt->execute([$notification_id, $teacher_id]);

        if ($stmt->rowCount() > 0) {
            return true;
        }

        // If not found in teacher_notifications, try record_status_notifications
        // For record status notifications, we'll just delete them since they're one-time
        $stmt = $db->prepare("
            DELETE FROM record_status_notifications
            WHERE id = ? AND teacher_id = ?
        ");
        $stmt->execute([$notification_id, $teacher_id]);

        return $stmt->rowCount() > 0;
    } catch (Exception $e) {
        return false;
    }
}
?>