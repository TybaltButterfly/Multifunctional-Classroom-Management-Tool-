<?php
session_start();
require_once 'auth-check.php';
require_once 'sms-functions.php';

// Handle SMS sending
$message = '';
if ($_POST['action'] ?? '' === 'send_sms') {
    $to = $_POST['to'] ?? '';
    $sms_message = $_POST['message'] ?? '';
    
    if ($to && $sms_message) {
        $result = sendSMS($to, $sms_message, $_SESSION['user_id'], 'manual');
        $message = $result['success'] ? 
            '<div class="alert alert-success">SMS sent successfully!</div>' : 
            '<div class="alert alert-danger">SMS failed: ' . $result['message'] . '</div>';
    } else {
        $message = '<div class="alert alert-danger">Please fill all fields</div>';
    }
}

// Handle bulk SMS
if ($_POST['action'] ?? '' === 'send_bulk') {
    $recipients = $_POST['recipients'] ?? '';
    $sms_message = $_POST['message'] ?? '';
    $recipient_type = $_POST['recipient_type'] ?? '';
    
    if ($recipients && $sms_message) {
        $phone_numbers = array_filter(array_map('trim', explode("\n", $recipients)));
        $results = sendBulkSMS($phone_numbers, $sms_message, $_SESSION['user_id'], 'bulk_' . $recipient_type);
        
        $sent = count(array_filter($results, fn($r) => $r['result']['success']));
        $total = count($results);
        
        $message = '<div class="alert alert-info">Bulk SMS completed: ' . $sent . '/' . $total . ' sent successfully</div>';
    }
}

// Get SMS log
$stmt = $conn->prepare("
    SELECT sl.*, u.first_name, u.last_name 
    FROM sms_log sl 
    LEFT JOIN users u ON sl.sender_id = u.id 
    ORDER BY sl.created_at DESC 
    LIMIT 50
");
$stmt->execute();
$sms_log = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Interface</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h2>SMS Interface</h2>
        
        <?= $message ?>
        
        <!-- Single SMS -->
        <div class="card mb-4">
            <div class="card-header">
                <h5>Send Single SMS</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="send_sms">
                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="to" class="form-control" placeholder="09171234567" required>
                        <small class="text-muted">Format: 09171234567 or +639171234567</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Message</label>
                        <textarea name="message" class="form-control" rows="3" maxlength="160" required></textarea>
                        <small class="text-muted">Max 160 characters</small>
                    </div>
                    <button type="submit" class="btn btn-primary">Send SMS</button>
                </form>
            </div>
        </div>
        
        <!-- Bulk SMS -->
        <div class="card mb-4">
            <div class="card-header">
                <h5>Send Bulk SMS</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="send_bulk">
                    <div class="mb-3">
                        <label class="form-label">Recipients</label>
                        <textarea name="recipients" class="form-control" rows="5" placeholder="09171234567&#10;09181234567&#10;09191234567" required></textarea>
                        <small class="text-muted">One phone number per line</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Recipient Type</label>
                        <select name="recipient_type" class="form-control">
                            <option value="students">Students</option>
                            <option value="parents">Parents</option>
                            <option value="teachers">Teachers</option>
                            <option value="mixed">Mixed</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Message</label>
                        <textarea name="message" class="form-control" rows="3" maxlength="160" required></textarea>
                        <small class="text-muted">Max 160 characters</small>
                    </div>
                    <button type="submit" class="btn btn-warning">Send Bulk SMS</button>
                </form>
            </div>
        </div>
        
        <!-- SMS Log -->
        <div class="card">
            <div class="card-header">
                <h5>SMS Log</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>To</th>
                                <th>Message</th>
                                <th>Status</th>
                                <th>Sender</th>
                                <th>Context</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sms_log as $log): ?>
                            <tr>
                                <td><?= date('M j, H:i', strtotime($log['created_at'])) ?></td>
                                <td><?= htmlspecialchars($log['to_number']) ?></td>
                                <td><?= htmlspecialchars(substr($log['message'], 0, 50)) ?><?= strlen($log['message']) > 50 ? '...' : '' ?></td>
                                <td>
                                    <span class="badge bg-<?= $log['status'] === 'sent' ? 'success' : ($log['status'] === 'failed' ? 'danger' : 'warning') ?>">
                                        <?= ucfirst($log['status']) ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? '')) ?></td>
                                <td><?= htmlspecialchars($log['context']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="mt-3">
            <a href="<?= $_SESSION['role'] ?>-dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
        </div>
    </div>
</body>
</html>