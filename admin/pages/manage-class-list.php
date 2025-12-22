<?php
// Handle student enrollment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'enroll') {
        $student_id = $_POST['student_id'];
        $section_id = $_POST['section_id'];

        $stmt = $db->prepare("INSERT INTO class_enrollments (student_id, section_id, is_active) VALUES (?, ?, 1)");
        if ($stmt->execute([$student_id, $section_id])) {
            $success = "Student enrolled successfully!";
        } else {
            $error = "Failed to enroll student.";
        }
    } elseif ($_POST['action'] === 'unenroll') {
        $enrollment_id = $_POST['enrollment_id'];
        $stmt = $db->prepare("DELETE FROM class_enrollments WHERE id = ?");
        if ($stmt->execute([$enrollment_id])) {
            $success = "Student unenrolled successfully!";
        } else {
            $error = "Failed to unenroll student.";
        }
    }
}

// Get sections with enrolled students
$stmt = $db->query("
    SELECT s.*,
           CONCAT(u.first_name, ' ', u.last_name) as adviser_name,
           COUNT(ce.student_id) as student_count
    FROM sections s
    LEFT JOIN users u ON s.adviser_id = u.id
    LEFT JOIN class_enrollments ce ON s.id = ce.section_id AND ce.is_active = 1
    GROUP BY s.id
    ORDER BY s.grade_level, s.name
");
$sections = $stmt->fetchAll();

// Get students not enrolled in any section
$stmt = $db->query("
    SELECT u.* FROM users u
    WHERE u.role = 'STUDENT'
    AND u.id NOT IN (SELECT student_id FROM class_enrollments WHERE is_active = 1)
    ORDER BY u.first_name, u.last_name
");
$unassigned_students = $stmt->fetchAll();
?>

<div class="bg-white rounded-lg shadow-sm">
    <div class="px-6 py-4 border-b border-gray-200">
        <h2 class="text-xl font-semibold text-gray-900">Manage Class Lists</h2>
    </div>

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

    <!-- Unassigned Students -->
    <?php if ($unassigned_students): ?>
    <div class="px-6 py-4 border-b bg-yellow-50">
        <h3 class="text-lg font-medium text-gray-900 mb-3">Unassigned Students (<?php echo count($unassigned_students); ?>)</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
            <?php foreach ($unassigned_students as $student): ?>
            <div class="bg-white p-3 rounded border">
                <div class="text-sm font-medium"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></div>
                <div class="text-xs text-gray-500"><?php echo htmlspecialchars($student['email']); ?></div>
                <button onclick="enrollStudent('<?php echo $student['id']; ?>', '<?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>')"
                        class="mt-2 text-xs bg-blue-600 text-white px-2 py-1 rounded hover:bg-blue-700">Enroll</button>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Sections with Students -->
    <div class="p-6">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <?php foreach ($sections as $section): ?>
            <div class="border rounded-lg">
                <div class="px-4 py-3 bg-gray-50 border-b">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="font-medium"><?php echo htmlspecialchars($section['name']); ?> (Grade <?php echo $section['grade_level']; ?>)</h3>
                            <p class="text-sm text-gray-600">Adviser: <?php echo $section['adviser_name'] ?: 'No Adviser'; ?></p>
                        </div>
                        <span class="bg-blue-100 text-blue-800 text-xs font-medium px-2 py-1 rounded">
                            <?php echo $section['student_count']; ?>/<?php echo $section['capacity']; ?>
                        </span>
                    </div>
                </div>
                <div class="p-4">
                    <?php
                    $stmt = $db->prepare("
                        SELECT ce.id as enrollment_id, u.*
                        FROM class_enrollments ce
                        JOIN users u ON ce.student_id = u.id
                        WHERE ce.section_id = ? AND ce.is_active = 1
                        ORDER BY u.first_name, u.last_name
                    ");
                    $stmt->execute([$section['id']]);
                    $students = $stmt->fetchAll();
                    ?>

                    <?php if ($students): ?>
                        <div class="space-y-2">
                            <?php foreach ($students as $student): ?>
                            <div class="flex items-center justify-between py-2 border-b border-gray-100">
                                <div>
                                    <div class="text-sm font-medium"><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo htmlspecialchars($student['email']); ?></div>
                                </div>
                                <button onclick="unenrollStudent('<?php echo $student['enrollment_id']; ?>', '<?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>')"
                                        class="text-xs text-red-600 hover:text-red-800">Remove</button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-sm text-gray-500 italic">No students enrolled</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Enrollment Modal -->
<div id="enrollModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-medium text-gray-900 mb-4">Enroll Student</h3>
        <form method="POST">
            <input type="hidden" name="action" value="enroll">
            <input type="hidden" name="student_id" id="enrollStudentId">

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Student</label>
                <div id="enrollStudentName" class="px-3 py-2 bg-gray-100 rounded-md text-sm"></div>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 mb-2">Section</label>
                <select name="section_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    <option value="">Select Section</option>
                    <?php foreach ($sections as $section): ?>
                        <option value="<?php echo $section['id']; ?>">
                            <?php echo htmlspecialchars($section['name'] . ' (Grade ' . $section['grade_level'] . ') - ' . $section['student_count'] . '/' . $section['capacity']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeEnrollModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md">Enroll</button>
            </div>
        </form>
    </div>
</div>
<!-- Unenroll Confirmation Modal -->
<div id="unenrollModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <div class="mt-3 text-center">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Confirm Removal</h3>
            <p class="text-sm text-gray-500 mb-4">
                Are you sure you want to remove <span id="unenrollStudentName" class="font-medium"></span> from this section?
            </p>
            <form id="unenrollForm" method="POST">
                <input type="hidden" name="action" value="unenroll">
                <input type="hidden" name="enrollment_id" id="unenrollStudentId">

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Type <span class="font-bold text-red-600">REMOVE</span> to confirm
                    </label>
                    <input type="text" name="confirm_text" id="unenrollConfirmInput"
                        data-confirm-keyword="REMOVE"
                        class="w-full px-3 py-2 border border-red-300 rounded-md"
                        placeholder="REMOVE">
                </div>

                <div class="flex justify-center space-x-3">
                    <button type="button" onclick="closeUnenrollModal()" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-md hover:bg-gray-400">Cancel</button>
                    <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700">Remove</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function enrollStudent(id, name) {
    document.getElementById('enrollStudentId').value = id;
    document.getElementById('enrollStudentName').textContent = name;
    document.getElementById('enrollModal').classList.remove('hidden');
}

function closeEnrollModal() {
    document.getElementById('enrollModal').classList.add('hidden');
}
function unenrollStudent(enrollmentId, name) {
    document.getElementById('unenrollStudentId').value = enrollmentId;
    document.getElementById('unenrollStudentName').textContent = name;
    document.getElementById('unenrollConfirmInput').value = '';
    document.getElementById('unenrollModal').classList.remove('hidden');
}

function closeUnenrollModal() {
    document.getElementById('unenrollModal').classList.add('hidden');
}

</script>
<script src="../../../assets/js/mobile-responsive-all.js"></script>
