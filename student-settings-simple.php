<?php
session_start();
require_once 'config/database-local.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'STUDENT') {
    header('Location: login.php');
    exit();
}

$db = getDB();

// Handle parent contact update
if ($_POST['action'] ?? '' === 'update_parent_contact') {
    $parent_name = $_POST['parent_name'] ?? '';
    $parent_phone = $_POST['parent_phone'] ?? '';
    $parent_email = $_POST['parent_email'] ?? '';
    
    try {
        // First try to add columns if they don't exist
        try {
            $db->exec("ALTER TABLE users ADD COLUMN parent_name VARCHAR(255)");
        } catch (Exception $e) {}
        try {
            $db->exec("ALTER TABLE users ADD COLUMN parent_email VARCHAR(255)");
        } catch (Exception $e) {}
        
        $stmt = $db->prepare("UPDATE users SET parent_name = ?, parent_phone = ?, parent_email = ? WHERE id = ?");
        $stmt->execute([$parent_name, $parent_phone, $parent_email, $_SESSION['user_id']]);
        $success_message = "Parent contact updated successfully!";
    } catch (Exception $e) {
        $error_message = "Error updating parent contact: " . $e->getMessage();
    }
}

// Get current user data
try {
    $stmt = $db->prepare("SELECT parent_name, parent_phone, parent_email FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_data = $stmt->fetch() ?: ['parent_name' => '', 'parent_phone' => '', 'parent_email' => ''];
} catch (Exception $e) {
    $user_data = ['parent_name' => '', 'parent_phone' => '', 'parent_email' => ''];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Settings - Academia de San Martin</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-2xl mx-auto">
            <div class="bg-white rounded-lg shadow p-6">
                <h1 class="text-2xl font-bold mb-6">Student Settings</h1>
                
                <?php if (isset($success_message)): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                        <?= $success_message ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error_message)): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                        <?= $error_message ?>
                    </div>
                <?php endif; ?>
                
                <div class="mb-6">
                    <h3 class="text-lg font-medium mb-3">Profile Information</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
                            <input type="text" value="<?= htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']) ?>" class="w-full px-3 py-2 border rounded-md bg-gray-100" readonly>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                            <input type="email" value="<?= htmlspecialchars($_SESSION['email']) ?>" class="w-full px-3 py-2 border rounded-md bg-gray-100" readonly>
                        </div>
                    </div>
                </div>
                
                <form method="POST">
                    <input type="hidden" name="action" value="update_parent_contact">
                    <div class="mb-6">
                        <h3 class="text-lg font-medium mb-3">Parent/Guardian Contact</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Parent/Guardian Name</label>
                                <input type="text" name="parent_name" value="<?= htmlspecialchars($user_data['parent_name'] ?? '') ?>" class="w-full px-3 py-2 border rounded-md" placeholder="Enter parent/guardian name">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Parent Phone Number</label>
                                <input type="text" name="parent_phone" value="<?= htmlspecialchars($user_data['parent_phone'] ?? '') ?>" class="w-full px-3 py-2 border rounded-md" placeholder="09171234567">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Parent Email (optional)</label>
                                <input type="email" name="parent_email" value="<?= htmlspecialchars($user_data['parent_email'] ?? '') ?>" class="w-full px-3 py-2 border rounded-md" placeholder="parent@email.com">
                            </div>
                        </div>
                        <button type="submit" class="mt-4 bg-green-600 text-white px-6 py-2 rounded hover:bg-green-700">Update Parent Contact</button>
                    </div>
                </form>
                
                <div class="mt-6">
                    <a href="student-dashboard.php" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Back to Dashboard</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>