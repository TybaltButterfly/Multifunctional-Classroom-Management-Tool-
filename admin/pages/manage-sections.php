<?php
// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $name = $_POST['name'];
                $grade_level = $_POST['grade_level'];
                $adviser_id = $_POST['adviser_id'] ?: null;
                $capacity = $_POST['capacity'] ?: 30;

                $stmt = $db->prepare("INSERT INTO sections (name, grade_level, adviser_id, capacity) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$name, $grade_level, $adviser_id, $capacity])) {
                    $success = "Section created successfully!";
                } else {
                    $error = "Failed to create section.";
                }
                break;

            case 'update':
                $id = $_POST['section_id'];
                $name = $_POST['name'];
                $grade_level = $_POST['grade_level'];
                $adviser_id = $_POST['adviser_id'] ?: null;
                $capacity = $_POST['capacity'];

                $stmt = $db->prepare("UPDATE sections SET name = ?, grade_level = ?, adviser_id = ?, capacity = ? WHERE id = ?");
                if ($stmt->execute([$name, $grade_level, $adviser_id, $capacity, $id])) {
                    $success = "Section updated successfully!";
                } else {
                    $error = "Failed to update section.";
                }
                break;

            case 'delete':
                $id = $_POST['section_id'];
                $stmt = $db->prepare("DELETE FROM sections WHERE id = ?");
                if ($stmt->execute([$id])) {
                    $success = "Section deleted successfully!";
                } else {
                    $error = "Failed to delete section.";
                }
                break;
        }
    }
}

// Get sections with adviser info
$page = (int)($_GET['p'] ?? 1);
$limit = 10;
$offset = ($page - 1) * $limit;
$search = $_GET['search'] ?? '';
$grade_filter = $_GET['grade'] ?? '';

$where_conditions = [];
$params = [];

if ($search) {
    $where_conditions[] = "s.name LIKE ?";
    $params[] = "%$search%";
}

if ($grade_filter) {
    $where_conditions[] = "s.grade_level = ?";
    $params[] = $grade_filter;
}

$where_clause = $where_conditions ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

$stmt = $db->prepare("SELECT COUNT(*) as total FROM sections s $where_clause");
$stmt->execute($params);
$total_sections = $stmt->fetch()['total'];
$total_pages = ceil($total_sections / $limit);

$stmt = $db->prepare("
    SELECT s.*,
           CONCAT(u.first_name, ' ', u.last_name) as adviser_name,
           COUNT(ce.student_id) as student_count
    FROM sections s
    LEFT JOIN users u ON s.adviser_id = u.id
    LEFT JOIN class_enrollments ce ON s.id = ce.section_id AND ce.is_active = 1
    $where_clause
    GROUP BY s.id
    ORDER BY s.grade_level, s.name
    LIMIT $limit OFFSET $offset
");
$stmt->execute($params);
$sections = $stmt->fetchAll();

// Get available teachers for adviser dropdown
$stmt = $db->query("SELECT id, first_name, last_name FROM users WHERE role = 'TEACHER' ORDER BY first_name, last_name");
$teachers = $stmt->fetchAll();
?>

<div class="bg-white rounded-lg shadow-sm">
    <!-- Header -->
    <div class="px-6 py-4 border-b border-gray-200">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-900">Manage Sections</h2>
            <button onclick="openCreateModal()" class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 transition">
                <i class="fas fa-plus mr-2"></i>Add Section
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="px-6 py-4 bg-gray-50 border-b">
        <form method="GET" class="flex gap-4">
            <input type="hidden" name="page" value="manage-sections">
            <input type="text" name="search" placeholder="Search sections..." value="<?php echo htmlspecialchars($search); ?>" class="px-3 py-2 border border-gray-300 rounded-md">
            <select name="grade" class="px-3 py-2 border border-gray-300 rounded-md">
                <option value="">All Grades</option>
                <option value="7" <?php echo $grade_filter === '7' ? 'selected' : ''; ?>>Grade 7</option>
                <option value="8" <?php echo $grade_filter === '8' ? 'selected' : ''; ?>>Grade 8</option>
                <option value="9" <?php echo $grade_filter === '9' ? 'selected' : ''; ?>>Grade 9</option>
                <option value="10" <?php echo $grade_filter === '10' ? 'selected' : ''; ?>>Grade 10</option>
                <option value="10" <?php echo $grade_filter === '11' ? 'selected' : ''; ?>>Grade 11</option>
                <option value="10" <?php echo $grade_filter === '12' ? 'selected' : ''; ?>>Grade 12</option>
            </select>
            <button type="submit" class="bg-gray-600 text-white px-4 py-2 rounded-md hover:bg-gray-700">Filter</button>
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

    <!-- Sections Table -->
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Section</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Grade Level</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Adviser</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Students</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Capacity</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php foreach ($sections as $section): ?>
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-users text-blue-600"></i>
                            </div>
                            <div class="ml-4">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($section['name']); ?></div>
                                <div class="text-sm text-gray-500">ID: <?php echo substr($section['id'], 0, 8); ?>...</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">
                            Grade <?php echo $section['grade_level']; ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        <?php echo $section['adviser_name'] ?: 'No Adviser'; ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        <?php echo $section['student_count']; ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        <?php echo $section['capacity']; ?>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                        <button onclick="editSection('<?php echo $section['id']; ?>', '<?php echo htmlspecialchars($section['name']); ?>', '<?php echo $section['grade_level']; ?>', '<?php echo $section['adviser_id']; ?>', '<?php echo $section['capacity']; ?>')"
                                class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</button>
                        <button onclick="deleteSection('<?php echo $section['id']; ?>', '<?php echo htmlspecialchars($section['name']); ?>')"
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
                Showing <?php echo ($offset + 1); ?> to <?php echo min($offset + $limit, $total_sections); ?> of <?php echo $total_sections; ?> sections
            </div>
            <div class="flex space-x-2">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=manage-sections&p=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&grade=<?php echo urlencode($grade_filter); ?>"
                       class="px-3 py-2 text-sm <?php echo $i == $page ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> rounded">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Create/Edit Section Modal -->
<div id="sectionModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium text-gray-900 mb-4" id="modalTitle">Add New Section</h3>
            <form id="sectionForm" method="POST">
                <input type="hidden" name="action" id="formAction" value="create">
                <input type="hidden" name="section_id" id="sectionId">

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Section Name</label>
                    <input type="text" name="name" id="sectionName" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Grade Level</label>
                    <select name="grade_level" id="sectionGrade" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="7">Grade 7</option>
                        <option value="8">Grade 8</option>
                        <option value="9">Grade 9</option>
                        <option value="10">Grade 10</option>
                        <option value="11">Grade 11</option>
                        <option value="12">Grade 12</option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Adviser (Optional)</label>
                    <select name="adviser_id" id="sectionAdviser" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                        <option value="">No Adviser</option>
                        <?php foreach ($teachers as $teacher): ?>
                            <option value="<?php echo $teacher['id']; ?>"><?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Capacity</label>
                    <input type="number" name="capacity" id="sectionCapacity" value="30" min="1" max="50" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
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
                    <button type="button" onclick="closeSectionModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteSectionModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3 text-center">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Confirm Delete</h3>
            <p class="text-sm text-gray-500 mb-4">Are you sure you want to delete section <span id="deleteSectionName" class="font-medium"></span>?</p>
            <form id="deleteSectionForm" method="POST">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="section_id" id="deleteSectionId">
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
                    <button type="button" onclick="closeDeleteSectionModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openCreateModal() {
    document.getElementById('modalTitle').textContent = 'Add New Section';
    document.getElementById('formAction').value = 'create';
    document.getElementById('sectionForm').reset();
    document.getElementById('sectionCapacity').value = '30';
    document.getElementById('sectionModal').classList.remove('hidden');
}

function editSection(id, name, grade, adviserId, capacity) {
    document.getElementById('modalTitle').textContent = 'Edit Section';
    document.getElementById('formAction').value = 'update';
    document.getElementById('sectionId').value = id;
    document.getElementById('sectionName').value = name;
    document.getElementById('sectionGrade').value = grade;
    document.getElementById('sectionAdviser').value = adviserId || '';
    document.getElementById('sectionCapacity').value = capacity;
    document.getElementById('sectionModal').classList.remove('hidden');
}

function deleteSection(id, name) {
    document.getElementById('deleteSectionId').value = id;
    document.getElementById('deleteSectionName').textContent = name;
    document.getElementById('deleteSectionModal').classList.remove('hidden');
}

function closeSectionModal() {
    document.getElementById('sectionModal').classList.add('hidden');
}

function closeDeleteSectionModal() {
    document.getElementById('deleteSectionModal').classList.add('hidden');
}
</script>
<script src="../../../assets/js/mobile-responsive-all.js"></script>
