<?php
session_start();
require_once 'config/database-local.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$db = getDB();
$current_user = $_SESSION['user_id'];
$recipient_id = $_GET['to'] ?? null;

// Handle message sending
if ($_POST['action'] ?? '' === 'send_message') {
    $to_user = $_POST['to_user'];
    $message = $_POST['message'];
    
    if ($to_user && $message) {
        $stmt = $db->prepare("INSERT INTO messages (from_user, to_user, message, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$current_user, $to_user, $message]);
        echo json_encode(['success' => true]);
        exit();
    }
}

// Get conversations
$stmt = $db->prepare("
    SELECT DISTINCT 
        CASE WHEN from_user = ? THEN to_user ELSE from_user END as contact_id,
        u.first_name, u.last_name, u.role,
        (SELECT message FROM messages m2 WHERE 
         (m2.from_user = ? AND m2.to_user = contact_id) OR 
         (m2.from_user = contact_id AND m2.to_user = ?) 
         ORDER BY m2.created_at DESC LIMIT 1) as last_message,
        (SELECT created_at FROM messages m2 WHERE 
         (m2.from_user = ? AND m2.to_user = contact_id) OR 
         (m2.from_user = contact_id AND m2.to_user = ?) 
         ORDER BY m2.created_at DESC LIMIT 1) as last_time
    FROM messages m
    JOIN users u ON u.id = CASE WHEN from_user = ? THEN to_user ELSE from_user END
    WHERE from_user = ? OR to_user = ?
    ORDER BY last_time DESC
");
$stmt->execute([$current_user, $current_user, $current_user, $current_user, $current_user, $current_user, $current_user, $current_user]);
$conversations = $stmt->fetchAll();

// Get messages for selected conversation
$messages = [];
if ($recipient_id) {
    $stmt = $db->prepare("
        SELECT m.*, 
               uf.first_name as from_name, uf.last_name as from_surname,
               ut.first_name as to_name, ut.last_name as to_surname
        FROM messages m
        JOIN users uf ON m.from_user = uf.id
        JOIN users ut ON m.to_user = ut.id
        WHERE (from_user = ? AND to_user = ?) OR (from_user = ? AND to_user = ?)
        ORDER BY created_at ASC
    ");
    $stmt->execute([$current_user, $recipient_id, $recipient_id, $current_user]);
    $messages = $stmt->fetchAll();
    
    // Mark messages as read
    $stmt = $db->prepare("UPDATE messages SET is_read = 1 WHERE from_user = ? AND to_user = ?");
    $stmt->execute([$recipient_id, $current_user]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messenger - Academia de San Martin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .chat-container { height: calc(100vh - 120px); }
        .messages-area { height: calc(100% - 80px); }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="w-1/3 bg-white border-r">
            <div class="p-4 border-b">
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-semibold">Messages</h2>
                    <a href="javascript:history.back()" class="text-blue-600 hover:text-blue-800">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                </div>
            </div>
            
            <div class="overflow-y-auto" style="height: calc(100vh - 80px);">
                <?php foreach ($conversations as $conv): ?>
                <a href="?to=<?= $conv['contact_id'] ?>" 
                   class="block p-4 border-b hover:bg-gray-50 <?= $recipient_id == $conv['contact_id'] ? 'bg-blue-50' : '' ?>">
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center text-white font-medium">
                            <?= strtoupper(substr($conv['first_name'], 0, 1)) ?>
                        </div>
                        <div class="ml-3 flex-1">
                            <div class="flex justify-between">
                                <h3 class="font-medium"><?= htmlspecialchars($conv['first_name'] . ' ' . $conv['last_name']) ?></h3>
                                <span class="text-xs text-gray-500"><?= date('M d', strtotime($conv['last_time'])) ?></span>
                            </div>
                            <p class="text-sm text-gray-600 truncate"><?= htmlspecialchars($conv['last_message']) ?></p>
                            <span class="text-xs text-blue-600"><?= ucfirst(strtolower($conv['role'])) ?></span>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Chat Area -->
        <div class="flex-1 flex flex-col">
            <?php if ($recipient_id): ?>
                <?php
                $stmt = $db->prepare("SELECT first_name, last_name, role FROM users WHERE id = ?");
                $stmt->execute([$recipient_id]);
                $recipient = $stmt->fetch();
                ?>
                
                <!-- Chat Header -->
                <div class="p-4 border-b bg-white">
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center text-white font-medium">
                            <?= strtoupper(substr($recipient['first_name'], 0, 1)) ?>
                        </div>
                        <div class="ml-3">
                            <h3 class="font-medium"><?= htmlspecialchars($recipient['first_name'] . ' ' . $recipient['last_name']) ?></h3>
                            <span class="text-sm text-gray-600"><?= ucfirst(strtolower($recipient['role'])) ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Messages -->
                <div class="flex-1 overflow-y-auto p-4 space-y-4" id="messagesContainer">
                    <?php foreach ($messages as $msg): ?>
                    <div class="flex <?= $msg['from_user'] == $current_user ? 'justify-end' : 'justify-start' ?>">
                        <div class="max-w-xs lg:max-w-md px-4 py-2 rounded-lg <?= $msg['from_user'] == $current_user ? 'bg-blue-500 text-white' : 'bg-gray-200' ?>">
                            <p><?= htmlspecialchars($msg['message']) ?></p>
                            <p class="text-xs mt-1 <?= $msg['from_user'] == $current_user ? 'text-blue-100' : 'text-gray-500' ?>">
                                <?= date('M d, H:i', strtotime($msg['created_at'])) ?>
                            </p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Message Input -->
                <div class="p-4 border-t bg-white">
                    <form id="messageForm" class="flex space-x-2">
                        <input type="hidden" name="action" value="send_message">
                        <input type="hidden" name="to_user" value="<?= $recipient_id ?>">
                        <input type="text" name="message" placeholder="Type a message..." 
                               class="flex-1 px-4 py-2 border rounded-full focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        <button type="submit" class="px-6 py-2 bg-blue-500 text-white rounded-full hover:bg-blue-600">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <div class="flex-1 flex items-center justify-center">
                    <div class="text-center">
                        <i class="fas fa-comments text-gray-400 text-6xl mb-4"></i>
                        <h3 class="text-xl font-medium text-gray-600">Select a conversation</h3>
                        <p class="text-gray-500">Choose a contact to start messaging</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        document.getElementById('messageForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const messageInput = this.querySelector('input[name="message"]');
            const message = messageInput.value.trim();
            
            if (!message) return;
            
            fetch('messenger.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        });
        
        // Auto-scroll to bottom
        const container = document.getElementById('messagesContainer');
        if (container) {
            container.scrollTop = container.scrollHeight;
        }
    </script>
</body>
</html>