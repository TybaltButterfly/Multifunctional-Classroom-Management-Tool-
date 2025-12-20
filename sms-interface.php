<?php
session_start();
require_once 'auth-check.php';
require_once 'sms-functions.php';
$pdo = getDB();

// Determine dashboard URL based on role
$dashboard_url = 'login.php'; // default fallback
if (isset($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'ADMIN':
            $dashboard_url = 'admin-dashboard.php';
            break;
        case 'TEACHER':
        case 'ADVISER':
            $dashboard_url = 'teacher-dashboard.php';
            break;
        case 'STUDENT':
            $dashboard_url = 'student-dashboard.php';
            break;
    }
}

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

// Handle delete SMS log
if ($_POST['action'] ?? '' === 'delete_sms' && !empty($_POST['sms_id'])) {
    $stmt = $pdo->prepare("DELETE FROM sms_log WHERE id = ?");
    $stmt->execute([$_POST['sms_id']]);
    $message = '<div class="alert alert-warning">SMS log deleted successfully!</div>';
}

// Get SMS log
$stmt = $pdo->prepare("
    SELECT sl.*, u.first_name, u.last_name 
    FROM sms_log sl 
    LEFT JOIN users u ON sl.sender_id = u.id 
    ORDER BY sl.created_at DESC 
    LIMIT 50
");
$stmt->execute();
$sms_log = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
$stmt = null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SMS Interface</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        h2 { font-weight: 600; }
        .card { margin-bottom: 20px; }
        .table td, .table th { vertical-align: middle; }
        .btn-sm { padding: 0.25rem 0.5rem; font-size: 0.8rem; }
    </style>
</head>
<body>
<div class="container py-4">

    <!-- Back to Dashboard -->
    <div class="mb-3">
        <a href="<?= $dashboard_url ?>" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>

    <h2 class="mb-4">SMS Interface</h2>
    
    <?= $message ?>

    <div class="row g-4">
        <!-- Single SMS -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">Send Single SMS</div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="action" value="send_sms">
                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="text" name="to" class="form-control" placeholder="09171234567" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Message</label>
                            <textarea name="message" class="form-control" rows="3" maxlength="160" required></textarea>
                            <small class="text-muted">Max 160 characters</small>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Send SMS</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Bulk SMS -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">Send Bulk SMS</div>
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
                            <select name="recipient_type" class="form-select">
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
                        <button type="submit" class="btn btn-warning w-100">Send Bulk SMS</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- SMS Log -->
    <div class="card mt-3">
        <div class="card-header">SMS Log</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>To</th>
                        <th>Message</th>
                        <th>Status</th>
                        <th>Sender</th>
                        <th>Context</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sms_log as $log): ?>
                    <tr>
                        <td><?= date('M j, H:i', strtotime($log['created_at'])) ?></td>
                        <td><?= htmlspecialchars($log['to_number']) ?></td>
                        <td><?= htmlspecialchars(substr($log['message'], 0, 50)) ?><?= strlen($log['message']) > 50 ? '...' : '' ?></td>
                        <td>
                            <span class="badge bg-<?= $log['status'] === 'sent' ? 'success' : ($log['status'] === 'failed' ? 'danger' : 'secondary') ?>">
                                <?= ucfirst($log['status']) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? '')) ?></td>
                        <td><?= htmlspecialchars($log['context']) ?></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Are you sure to delete this SMS log?');">
                                <input type="hidden" name="action" value="delete_sms">
                                <input type="hidden" name="sms_id" value="<?= $log['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>
</body>
</html>
