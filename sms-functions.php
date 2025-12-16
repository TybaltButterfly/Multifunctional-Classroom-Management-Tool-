<?php
require_once 'sms-config.php';
require_once 'config/database-local.php';

// Download Twilio SDK from: https://github.com/twilio/twilio-php
// Extract to: twilio-php folder in your project root
require_once 'twilio-php/src/Twilio/autoload.php';
use Twilio\Rest\Client;

/**
 * Send SMS using Twilio
 */
function sendSMS($to, $message, $sender_id = null, $context = 'general') {
    if (!SMS_ENABLED) {
        return ['success' => false, 'message' => 'SMS is disabled'];
    }

    // Format phone number
    $formattedTo = formatPhoneNumber($to);
    if (!$formattedTo) {
        return ['success' => false, 'message' => 'Invalid phone number format'];
    }

    try {
        // Initialize Twilio client
        $client = new Client(TWILIO_ACCOUNT_SID, TWILIO_AUTH_TOKEN);

        // Send SMS
        $twilioMessage = $client->messages->create(
            $formattedTo,
            [
                'from' => TWILIO_PHONE_NUMBER,
                'body' => $message
            ]
        );

        // Log SMS success
        if (SMS_LOG_ENABLED) {
            logSMS($formattedTo, $message, 'sent', $sender_id, $context, $twilioMessage->sid);
        }

        return [
            'success' => true,
            'message' => 'SMS sent successfully',
            'sid' => $twilioMessage->sid
        ];

    } catch (\Twilio\Exceptions\RestException $e) {
        // This catches Twilio-specific errors
        $errorMsg = "Twilio Error ({$e->getCode()}): {$e->getMessage()}";

        if (SMS_LOG_ENABLED) {
            logSMS($formattedTo, $message, 'failed', $sender_id, $context, null, $errorMsg);
        }

        return [
            'success' => false,
            'message' => "SMS failed: $errorMsg"
        ];

    } catch (Exception $e) {
        // General PHP errors
        if (SMS_LOG_ENABLED) {
            logSMS($formattedTo, $message, 'failed', $sender_id, $context, null, $e->getMessage());
        }

        return [
            'success' => false,
            'message' => 'SMS failed: ' . $e->getMessage()
        ];
    }
}


/**
 * Format phone number for Twilio
 */
function formatPhoneNumber($phone) {
    // Remove all non-digits
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    // Convert Philippine numbers
    if (strlen($phone) == 11 && substr($phone, 0, 1) == '0') {
        return '+63' . substr($phone, 1); // 09171234567 -> +639171234567
    } elseif (strlen($phone) == 10) {
        return '+63' . $phone; // 9171234567 -> +639171234567
    } elseif (substr($phone, 0, 3) == '+63') {
        return $phone; // Already formatted
    }
    
    return false; // Invalid format
}

/**
 * Log SMS activity
 */
function logSMS($to, $message, $status, $sender_id, $context, $twilio_sid = null, $error = null) {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        INSERT INTO sms_log 
        (to_number, message, status, sender_id, context, twilio_sid, error_message, created_at)
        VALUES (:to, :msg, :status, :sender, :context, :sid, :error, NOW())
    ");
    $stmt->execute([
        ':to' => $to,
        ':msg' => $message,
        ':status' => $status,
        ':sender' => $sender_id,
        ':context' => $context,
        ':sid' => $twilio_sid,
        ':error' => $error
    ]);
}

/**
 * Send notification SMS to teacher about student feedback
 */
function sendTeacherFeedbackNotification($teacher_id, $student_name, $subject, $feedback) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT phone, CONCAT(first_name, ' ', last_name) AS name FROM users WHERE id = :id");
    $stmt->execute([':id' => $teacher_id]);
    $teacher = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$teacher || !$teacher['phone']) {
        return ['success' => false, 'message' => 'Teacher phone not found'];
    }

    $message = "New student feedback from {$student_name} for {$subject}: " . 
               substr($feedback, 0, 100) . (strlen($feedback) > 100 ? '...' : '');
    return sendSMS($teacher['phone'], $message, $teacher_id, 'teacher_feedback');
}

/**
 * Send grade release notification to student/parent
 */
function sendGradeReleaseNotification($student_id, $quarter, $subject = null) {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT phone, parent_phone, CONCAT(first_name, ' ', last_name) AS name
        FROM users WHERE id = :id
    ");
    $stmt->execute([':id' => $student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$student) {
        return ['success' => false, 'message' => 'Student not found'];
    }

    $subject_text = $subject ? " for {$subject}" : "";
    $message = "Grades for {$student['name']} - Quarter {$quarter}{$subject_text} have been released. Check the student portal.";

    $results = [];
    if ($student['phone']) {
        $results['student'] = sendSMS($student['phone'], $message, $student_id, 'grade_release');
    }
    if ($student['parent_phone']) {
        $results['parent'] = sendSMS($student['parent_phone'], $message, $student_id, 'grade_release');
    }
    return $results;
}

/**
 * Send bulk SMS (for announcements)
 */
function sendBulkSMS($recipients, $message, $sender_id, $context = 'announcement') {
    $results = [];
    foreach ($recipients as $recipient) {
        $phone = is_array($recipient) ? $recipient['phone'] : $recipient;
        $name = is_array($recipient) ? $recipient['name'] : '';
        if ($phone) {
            $results[] = [
                'phone' => $phone,
                'name' => $name,
                'result' => sendSMS($phone, $message, $sender_id, $context)
            ];
        }
    }
    return $results;
}
?>