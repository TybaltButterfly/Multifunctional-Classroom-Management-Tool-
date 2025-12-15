<?php
// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $error = "Invalid request. Please try again.";
    } elseif (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $teacher_id = sanitizeInput($_POST['teacher_id']);
                $subject_id = sanitizeInput($_POST['subject_id']);
                $section_id = sanitizeInput($_POST['section_id']);
                
                $stmt = $db->prepare("INSERT INTO teacher_loads (teacher_id, subject_id, section_id) VALUES (?, ?, ?)");
                if ($stmt->execute([$teacher_id, $subject_id, $section_id])) {
                    // Get details for audit log
                    $stmt = $db->prepare("
                        SELECT CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
                               subj.name as subject_name, sec.name as section_name
                        FROM users u, subjects subj, sections sec
                        WHERE u.id = ? AND subj.id = ? AND sec.id = ?
                    ");
                    $stmt->execute([$teacher_id, $subject_id, $section_id]);
                    $details = $stmt->fetch();
                    
                    logAuditAction('TEACHER_LOAD_ASSIGNED', $teacher_id, 
                        "Assigned {$details['teacher_name']} to {$details['subject_name']} - {$details['section_name']}");
                    $success = "Teacher load assigned successfully!";
                } else {
                    $error = "Failed to assign teacher load.";
                }
                break;
                
            case 'update':
                $load_id = sanitizeInput($_POST['load_id']);
                $teacher_id = sanitizeInput($_POST['teacher_id']);
                $subject_id = sanitizeInput($_POST['subject_id']);
                $section_id = sanitizeInput($_POST['section_id']);
                
                $stmt = $db->prepare("UPDATE teacher_loads SET teacher_id = ?, subject_id = ?, section_id = ? WHERE id = ?");
                if ($stmt->execute([$teacher_id, $subject_id, $section_id, $load_id])) {
                    logAuditAction('TEACHER_LOAD_UPDATED', $teacher_id, "Updated teacher load assignment");
                    $success = "Teacher load updated successfully!";
                } else {
                    $error = "Failed to update teacher load.";
                }
                break;
                
            case 'delete':
                $id = sanitizeInput($_POST['load_id']);
                
                // Get details before deletion for audit
                $stmt = $db->prepare("
                    SELECT CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
                           subj.name as subject_name, sec.name as section_name, tl.teacher_id
                    FROM teacher_loads tl
                    JOIN users u ON tl.teacher_id = u.id
                    JOIN subjects subj ON tl.subject_id = subj.id
                    JOIN sections sec ON tl.section_id = sec.id
                    WHERE tl.id = ?
                ");
                $stmt->execute([$id]);
                $details = $stmt->fetch();
                
                $stmt = $db->prepare("DELETE FROM teacher_loads WHERE id = ?");
                if ($stmt->execute([$id])) {
                    logAuditAction('TEACHER_LOAD_REMOVED', $details['teacher_id'], 
                        "Removed {$details['teacher_name']} from {$details['subject_name']} - {$details['section_name']}");
                    $success = "Teacher load removed successfully!";
                } else {
                    $error = "Failed to remove teacher load.";
                }
                break;
        }
    }
}

// Get teacher loads with grade levels 7-12
$stmt = $db->query("
    SELECT tl.*, 
           CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
           u.id as teacher_id_display,
           subj.name as subject_name,
           subj.subject_code,
           sec.name as section_name,
           sec.grade_level
    FROM teacher_loads tl
    JOIN users u ON tl.teacher_id = u.id
    JOIN subjects subj ON tl.subject_id = subj.id
    JOIN sections sec ON tl.section_id = sec.id
    WHERE sec.grade_level IN ('7', '8', '9', '10', '11', '12')
    ORDER BY sec.grade_level, u.first_name, subj.name
");
$teacher_loads = $stmt->fetchAll();

// Get dropdowns data
$teachers = $db->query("SELECT id, first_name, last_name FROM users WHERE role = 'TEACHER' ORDER BY first_name")->fetchAll();
$subjects = $db->query("SELECT id, subject_code, name FROM subjects ORDER BY subject_code")->fetchAll();
$sections = $db->query("SELECT id, name, grade_level FROM sections ORDER BY grade_level, name")->fetchAll();
?>

<div class="bg-white rounded-lg shadow-sm">
    <div class="px-6 py-4 border-b border-gray-200">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-900">Teacher Loads</h2>
            <button onclick="openModal()" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700">
                <i class="fas fa-plus mr-2"></i>Assign Load
            </button>
        </div>
    </div>

    <?php if (isset($success)): ?>
        <div id="toast" class="fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded shadow-lg z-50">
            <?php echo htmlspecialchars($success); ?>
        </div>
        <script>setTimeout(function() { const toast = document.getElementById('toast'); if(toast) toast.remove(); }, 3000);</script>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div id="toast" class="fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded shadow-lg z-50">
            <?php echo htmlspecialchars($error); ?>
        </div>
        <script>setTimeout(function() { const toast = document.getElementById('toast'); if(toast) toast.remove(); }, 3000);</script>
    <?php endif; ?>

    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Teacher Name / ID</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Section Name</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Subject Name</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Grade Level</th>
                    <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($teacher_loads as $load): ?>
                <tr>
                    <td class="px-4 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($load['teacher_name']); ?></div>
                        <div class="text-xs text-gray-500">ID: <?php echo substr($load['teacher_id_display'], 0, 8); ?>...</div>
                    </td>
                    <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">
                        <?php echo htmlspecialchars($load['section_name']); ?>
                    </td>
                    <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900">
                        <?php echo htmlspecialchars($load['subject_name']); ?>
                    </td>
                    <td class="px-4 py-4 whitespace-nowrap text-center">
                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                            <?php echo $load['grade_level']; ?>
                        </span>
                    </td>
                    <td class="px-4 py-4 whitespace-nowrap text-center">
                        <div class="flex flex-col md:flex-row justify-center space-y-1 md:space-y-0 md:space-x-2">
                            <button onclick="editLoad('<?php echo $load['id']; ?>', '<?php echo $load['teacher_id']; ?>', '<?php echo $load['subject_id']; ?>', '<?php echo $load['section_id']; ?>')" 
                                    class="text-indigo-600 hover:text-indigo-900 text-xs">Edit</button>
                            <button onclick="deleteLoad('<?php echo $load['id']; ?>')" 
                                    class="text-red-600 hover:text-red-900 text-xs">Remove</button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div id="modal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <h3 id="modalTitle" class="text-lg font-medium text-gray-900 mb-4">Assign Teacher Load</h3>
        <form id="loadForm" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <input type="hidden" name="action" id="formAction" value="create">
            <input type="hidden" name="load_id" id="loadId">
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Teacher</label>
                <select name="teacher_id" id="teacherId" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <option value="">Select Teacher</option>
                    <?php foreach ($teachers as $teacher): ?>
                        <option value="<?php echo $teacher['id']; ?>"><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Subject</label>
                <select name="subject_id" id="subjectId" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <option value="">Select Subject</option>
                    <?php foreach ($subjects as $subject): ?>
                        <option value="<?php echo $subject['id']; ?>"><?php echo htmlspecialchars($subject['subject_code'] . ' - ' . $subject['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Section</label>
                <select name="section_id" id="sectionId" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <option value="">Select Section</option>
                    <?php foreach ($sections as $section): ?>
                        <option value="<?php echo $section['id']; ?>"><?php echo htmlspecialchars($section['name'] . ' (Grade ' . $section['grade_level'] . ')'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md">Cancel</button>
                <button type="submit" id="submitBtn" class="px-4 py-2 bg-blue-600 text-white rounded-md disabled:opacity-50">Assign</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal() {
    document.getElementById('modalTitle').textContent = 'Assign Teacher Load';
    document.getElementById('formAction').value = 'create';
    document.getElementById('loadForm').reset();
    document.getElementById('submitBtn').textContent = 'Assign';
    document.getElementById('modal').classList.remove('hidden');
}

function editLoad(id, teacherId, subjectId, sectionId) {
    document.getElementById('modalTitle').textContent = 'Edit Teacher Load';
    document.getElementById('formAction').value = 'update';
    document.getElementById('loadId').value = id;
    document.getElementById('teacherId').value = teacherId;
    document.getElementById('subjectId').value = subjectId;
    document.getElementById('sectionId').value = sectionId;
    document.getElementById('submitBtn').textContent = 'Update';
    document.getElementById('modal').classList.remove('hidden');
}

function closeModal() {
    document.getElementById('modal').classList.add('hidden');
}

function deleteLoad(id) {
    if (confirm('Remove this teacher load assignment?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = '<input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="load_id" value="' + id + '">';
        document.body.appendChild(form);
        form.submit();
    }
}

// Form submission handling
document.getElementById('loadForm').addEventListener('submit', function() {
    document.getElementById('submitBtn').disabled = true;
    document.getElementById('submitBtn').textContent = 'Processing...';
});
</script>