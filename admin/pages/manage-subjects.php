<?php
// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $subject_code = $_POST['subject_code'];
                $name = $_POST['name'];

                // Check if subject code already exists
                $stmt = $db->prepare("SELECT id FROM subjects WHERE subject_code = ?");
                $stmt->execute([$subject_code]);
                if ($stmt->fetch()) {
                    $error = "Subject code already exists!";
                } else {
                    $stmt = $db->prepare("INSERT INTO subjects (subject_code, name) VALUES (?, ?)");
                    if ($stmt->execute([$subject_code, $name])) {
                        $success = "Subject created successfully!";
                    } else {
                        $error = "Failed to create subject.";
                    }
                }
                break;

            case 'update':
                $id = $_POST['subject_id'];
                $subject_code = $_POST['subject_code'];
                $name = $_POST['name'];

                // Check if subject code already exists (excluding current subject)
                $stmt = $db->prepare("SELECT id FROM subjects WHERE subject_code = ? AND id != ?");
                $stmt->execute([$subject_code, $id]);
                if ($stmt->fetch()) {
                    $error = "Subject code already exists!";
                } else {
                    $stmt = $db->prepare("UPDATE subjects SET subject_code = ?, name = ? WHERE id = ?");
                    if ($stmt->execute([$subject_code, $name, $id])) {
                        $success = "Subject updated successfully!";
                    } else {
                        $error = "Failed to update subject.";
                    }
                }
                break;

            case 'delete':
                $id = $_POST['subject_id'];

                // Check if subject has dependencies (teacher loads)
                $stmt = $db->prepare("SELECT COUNT(*) as count FROM teacher_loads WHERE subject_id = ?");
                $stmt->execute([$id]);
                $dependencies = $stmt->fetch()['count'];

                if ($dependencies > 0) {
                    $error = "Cannot delete subject. It has {$dependencies} teacher load(s) assigned.";
                } else {
                    $stmt = $db->prepare("DELETE FROM subjects WHERE id = ?");
                    if ($stmt->execute([$id])) {
                        $success = "Subject deleted successfully!";
                    } else {
                        $error = "Failed to delete subject.";
                    }
                }
                break;
        }
    }
}

// Get subjects with teacher and section counts
$page = (int)($_GET['p'] ?? 1);
$limit = 10;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';

$where_conditions = [];
$params = [];

if ($search) {
    $where_conditions[] = "(s.subject_code LIKE ? OR s.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$stmt = $db->prepare("SELECT COUNT(*) as total FROM subjects s $where_clause");
$stmt->execute($params);
$total_subjects = $stmt->fetch()['total'];
$total_pages = ceil($total_subjects / $limit);

$stmt = $db->prepare("
    SELECT s.*,
           COUNT(DISTINCT tl.teacher_id) as teacher_count,
           COUNT(DISTINCT tl.section_id) as section_count,
           COUNT(DISTINCT ce.student_id) as student_count
    FROM subjects s
    LEFT JOIN teacher_loads tl ON s.id = tl.subject_id
    LEFT JOIN class_enrollments ce ON tl.section_id = ce.section_id AND ce.is_active = 1
    $where_clause
    GROUP BY s.id
    ORDER BY s.subject_code
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$subjects = $stmt->fetchAll();
?>

<div class="bg-white rounded-lg shadow-sm">
    <!-- Header -->
    <div class="px-6 py-4 border-b border-gray-200">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-900">Manage Subjects</h2>
            <button onclick="openCreateModal()" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition">
                <i class="fas fa-plus mr-2"></i>Add Subject
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="px-6 py-4 bg-gray-50 border-b">
        <form method="GET" class="flex gap-4">
            <input type="hidden" name="page" value="manage-subjects">
            <input type="text" name="search" placeholder="Search subjects..." value="<?php echo htmlspecialchars($search); ?>" class="px-3 py-2 border border-gray-300 rounded-md">
            <button type="submit" class="bg-gray-600 text-white px-4 py-2 rounded-md hover:bg-gray-700">Search</button>
        </form>
    </div>

    <!-- Messages -->
    <?php if (isset($success)): ?>
        <div class="mx-6 mt-4 p-3 bg-green-100 border border-green-400 text-green-700 rounded">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="mx-6 mt-4 p-3 bg-red-100 border border-red-400 text-red-700 rounded">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <!-- Subjects Table -->
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Subject</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Subject Code</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Teachers</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sections</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Students</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($subjects as $subject): ?>
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-book text-green-600"></i>
                            </div>
                            <div class="ml-4">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($subject['name']); ?></div>
                                <div class="text-sm text-gray-500">ID: <?php echo substr($subject['id'], 0, 8); ?>...</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                            <?php echo htmlspecialchars($subject['subject_code']); ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        <?php echo $subject['teacher_count']; ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        <?php echo $subject['section_count']; ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        <?php echo $subject['student_count']; ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                        <button onclick="editSubject('<?php echo $subject['id']; ?>', '<?php echo htmlspecialchars($subject['subject_code']); ?>', '<?php echo htmlspecialchars($subject['name']); ?>')"
                                class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</button>
                        <button onclick="deleteSubject('<?php echo $subject['id']; ?>', '<?php echo htmlspecialchars($subject['name']); ?>', <?php echo $subject['teacher_count']; ?>)"
                                class="text-red-600 hover:text-red-900">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="px-6 py-4 border-t border-gray-200">
        <div class="flex items-center justify-between">
            <div class="text-sm text-gray-700">
                Showing <?php echo ($offset + 1); ?> to <?php echo min($offset + $limit, $total_subjects); ?> of <?php echo $total_subjects; ?> subjects
            </div>
            <div class="flex space-x-2">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=manage-subjects&p=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"
                       class="px-3 py-2 text-sm <?php echo $i == $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> rounded">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Create/Edit Subject Modal -->
<div id="subjectModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium text-gray-900 mb-4" id="modalTitle">Add New Subject</h3>
            <form id="subjectForm" method="POST">
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="subject_id" id="subjectId">

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Subject Code</label>
                    <input type="text" name="subject_code" id="subjectCode" required class="w-full px-3 py-2 border border-gray-300 rounded-md" placeholder="e.g., MATH07">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Subject Name</label>
                    <input type="text" name="name" id="subjectName" required class="w-full px-3 py-2 border border-gray-300 rounded-md" placeholder="e.g., Mathematics">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Type <span class="font-bold text-red-600">CHANGE</span> to confirm
                    </label>
                    <input type="text" name="confirm_text" id="resetConfirmInput"
                          data-confirm-keyword="CHANGE"
                          class="w-full px-3 py-2 border border-red-300 rounded-md"
                          placeholder="CHANGE">
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeSubjectModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteSubjectModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3 text-center">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Confirm Delete</h3>
            <p class="text-sm text-gray-500 mb-4">Are you sure you want to delete subject <span id="deleteSubjectName" class="font-medium"></span>?</p>
            <p id="deleteWarning" class="text-sm text-red-600 mb-4 hidden">This subject has teacher assignments and cannot be deleted.</p>
            <form id="deleteSubjectForm" method="POST">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="subject_id" id="deleteSubjectId">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Type <span class="font-bold text-red-600">DELETE</span> to confirm
                    </label>
                    <input type="text" name="confirm_text" id="deleteConfirmInput"
                          data-confirm-keyword="DELETE"
                          class="w-full px-3 py-2 border border-red-300 rounded-md"
                          placeholder="DELETE">
                </div>
                <div class="flex justify-center space-x-3">
                    <button type="button" onclick="closeDeleteSubjectModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">Cancel</button>
                    <button type="submit" id="deleteSubjectBtn" class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openCreateModal() {
    document.getElementById('modalTitle').textContent = 'Add New Subject';
    document.getElementById('formAction').value = 'create';
    document.getElementById('subjectForm').reset();
    document.getElementById('subjectModal').classList.remove('hidden');
}

function editSubject(id, code, name) {
    document.getElementById('modalTitle').textContent = 'Edit Subject';
    document.getElementById('formAction').value = 'update';
    document.getElementById('subjectId').value = id;
    document.getElementById('subjectCode').value = code;
    document.getElementById('subjectName').value = name;
    document.getElementById('subjectModal').classList.remove('hidden');
}

function deleteSubject(id, name, teacherCount) {
    document.getElementById('deleteSubjectId').value = id;
    document.getElementById('deleteSubjectName').textContent = name;

    const warning = document.getElementById('deleteWarning');
    const deleteBtn = document.getElementById('deleteSubjectBtn');

    if (teacherCount > 0) {
        warning.classList.remove('hidden');
        deleteBtn.disabled = true;
        deleteBtn.classList.add('opacity-50', 'cursor-not-allowed');
    } else {
        warning.classList.add('hidden');
        deleteBtn.disabled = false;
        deleteBtn.classList.remove('opacity-50', 'cursor-not-allowed');
    }

    document.getElementById('deleteSubjectModal').classList.remove('hidden');
}

function closeSubjectModal() {
    document.getElementById('subjectModal').classList.add('hidden');
}

function closeDeleteSubjectModal() {
    document.getElementById('deleteSubjectModal').classList.add('hidden');
}
</script>
<script src="../../../assets/js/mobile-responsive-all.js"></script>
