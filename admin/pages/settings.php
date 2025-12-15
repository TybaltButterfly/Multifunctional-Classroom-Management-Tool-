<?php
// Handle settings updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_school':
                $name = $_POST['school_name'];
                $address = $_POST['school_address'];
                $contact = $_POST['contact_info'];
                
                $stmt = $db->prepare("UPDATE school_profile SET name = ?, address = ?, contact_info = ? WHERE id = 1");
                if ($stmt->execute([$name, $address, $contact])) {
                    $success = "School information updated successfully!";
                } else {
                    $error = "Failed to update school information.";
                }
                break;
        }
    }
}

// Get current school profile
$stmt = $db->query("SELECT * FROM school_profile WHERE id = 1");
$school = $stmt->fetch();

// Get system statistics
$stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'STUDENT'");
$student_count = $stmt->fetch()['count'];

$stmt = $db->query("SELECT COUNT(*) as count FROM users WHERE role = 'TEACHER'");
$teacher_count = $stmt->fetch()['count'];

$stmt = $db->query("SELECT COUNT(*) as count FROM sections");
$section_count = $stmt->fetch()['count'];

$stmt = $db->query("SELECT COUNT(*) as count FROM subjects");
$subject_count = $stmt->fetch()['count'];
?>

<div class="space-y-6">
    <!-- Messages -->
    <?php if (isset($success)): ?>
        <div class="p-3 bg-green-100 border border-green-400 text-green-700 rounded">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="p-3 bg-red-100 border border-red-400 text-red-700 rounded">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <!-- School Information -->
    <div class="bg-white rounded-lg shadow">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">School Information</h3>
        </div>
        <div class="p-6">
            <form method="POST">
                <input type="hidden" name="action" value="update_school">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">School Name</label>
                        <input type="text" name="school_name" value="<?php echo htmlspecialchars($school['name'] ?? 'Academia de San Martin'); ?>" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                        <input type="text" name="school_address" value="<?php echo htmlspecialchars($school['address'] ?? 'Daanbantayan, Cebu'); ?>" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                    </div>
                    
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Contact Information</label>
                        <input type="text" name="contact_info" value="<?php echo htmlspecialchars($school['contact_info'] ?? 'info@adsm.com'); ?>" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-md" required>
                    </div>
                </div>
                
                <div class="mt-6">
                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                        Update School Information
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- System Statistics -->
    <div class="bg-white rounded-lg shadow">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">System Statistics</h3>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="text-center">
                    <div class="text-2xl font-bold text-blue-600"><?php echo $student_count; ?></div>
                    <div class="text-sm text-gray-600">Students</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-green-600"><?php echo $teacher_count; ?></div>
                    <div class="text-sm text-gray-600">Teachers</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-yellow-600"><?php echo $section_count; ?></div>
                    <div class="text-sm text-gray-600">Sections</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl font-bold text-purple-600"><?php echo $subject_count; ?></div>
                    <div class="text-sm text-gray-600">Subjects</div>
                </div>
            </div>
        </div>
    </div>

    <!-- System Information -->
    <div class="bg-white rounded-lg shadow">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">System Information</h3>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h4 class="font-medium text-gray-900 mb-2">Database Status</h4>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span>Database:</span>
                            <span class="text-green-600">Connected</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Version:</span>
                            <span>MySQL <?php echo $db->query('SELECT VERSION()')->fetchColumn(); ?></span>
                        </div>
                    </div>
                </div>
                
                <div>
                    <h4 class="font-medium text-gray-900 mb-2">Application Info</h4>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span>PHP Version:</span>
                            <span><?php echo PHP_VERSION; ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span>System:</span>
                            <span>Academia de San Martin CMS</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="bg-white rounded-lg shadow">
        <div class="px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-medium text-gray-900">Quick Actions</h3>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <a href="?page=manage-users-reusable" class="block p-4 border border-gray-200 rounded-lg hover:bg-gray-50">
                    <div class="flex items-center">
                        <i class="fas fa-users text-blue-600 text-xl mr-3"></i>
                        <div>
                            <div class="font-medium">Manage Users</div>
                            <div class="text-sm text-gray-600">Add, edit, or remove users</div>
                        </div>
                    </div>
                </a>
                
                <a href="?page=manage-sections" class="block p-4 border border-gray-200 rounded-lg hover:bg-gray-50">
                    <div class="flex items-center">
                        <i class="fas fa-school text-green-600 text-xl mr-3"></i>
                        <div>
                            <div class="font-medium">Manage Sections</div>
                            <div class="text-sm text-gray-600">Configure class sections</div>
                        </div>
                    </div>
                </a>
                
                <a href="?page=teacher-loads" class="block p-4 border border-gray-200 rounded-lg hover:bg-gray-50">
                    <div class="flex items-center">
                        <i class="fas fa-chalkboard-teacher text-purple-600 text-xl mr-3"></i>
                        <div>
                            <div class="font-medium">Teacher Loads</div>
                            <div class="text-sm text-gray-600">Assign teaching loads</div>
                        </div>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>