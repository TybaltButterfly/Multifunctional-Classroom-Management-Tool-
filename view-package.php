<?php
session_start();
require_once 'config/database-local.php';
require_once 'adviser-functions.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'TEACHER') {
    header('Location: login.php');
    exit();
}

$package_id = $_GET['id'] ?? null;
if (!$package_id) {
    echo 'Package not found.';
    exit();
}

$db = getDB();
$isAdviser = isAdviser($_SESSION['user_id'], $db);

// Get package details with access control for advisers
$stmt = $db->prepare("
    SELECT qp.*, subj.name as subject_name, sec.name as section_name,
           CONCAT(t.first_name, ' ', t.last_name) as teacher_name,
           COUNT(DISTINCT ce.student_id) as total_students,
           COUNT(DISTINCT g.student_id) as students_with_grades
    FROM quarter_packages qp
    JOIN subjects subj ON qp.subject_id = subj.id
    JOIN sections sec ON qp.section_id = sec.id
    JOIN users t ON qp.teacher_id = t.id
    LEFT JOIN class_enrollments ce ON sec.id = ce.section_id AND ce.is_active = 1
    LEFT JOIN grades g ON qp.id = g.quarter_package_id AND g.grade_type = 'FINAL'
    WHERE qp.id = ? AND (qp.teacher_id = ? OR (? = 1 AND sec.adviser_id = ?))
    GROUP BY qp.id
");
$stmt->execute([$package_id, $_SESSION['user_id'], $isAdviser ? 1 : 0, $_SESSION['user_id']]);
$package = $stmt->fetch();

if (!$package) {
    echo 'Package not found or access denied.';
    exit();
}

// Get grades
$stmt = $db->prepare("
    SELECT g.*, u.first_name, u.last_name
    FROM grades g
    JOIN users u ON g.student_id = u.id
    WHERE g.quarter_package_id = ?
    ORDER BY u.last_name, u.first_name
");
$stmt->execute([$package_id]);
$grades = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Package - Teacher</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-bold">Package Details</h1>
                <button onclick="window.close()" class="bg-gray-500 text-white px-4 py-2 rounded">Close</button>
            </div>
            
            <div class="grid grid-cols-2 gap-4 mb-6">
                <div><strong>Teacher:</strong> <?= htmlspecialchars($package['teacher_name']) ?></div>
                <div><strong>Subject:</strong> <?= htmlspecialchars($package['subject_name']) ?></div>
                <div><strong>Section:</strong> <?= htmlspecialchars($package['section_name']) ?></div>
                <div><strong>Quarter:</strong> <?= $package['quarter'] ?></div>
                <div><strong>Status:</strong> <?= $package['status'] ?></div>
                <div><strong>Completeness:</strong> <?= $package['students_with_grades'] ?>/<?= $package['total_students'] ?></div>
            </div>
            
            <?php if ($package['status'] === 'Returned'): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <strong>Returned for corrections</strong>
                <?php if ($package['adviser_remarks']): ?>
                    <br><strong>Adviser Remarks:</strong> <?= htmlspecialchars($package['adviser_remarks']) ?>
                <?php endif; ?>
                <?php if ($package['admin_remarks']): ?>
                    <br><strong>Admin Remarks:</strong> <?= htmlspecialchars($package['admin_remarks']) ?>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <?php if ($grades): ?>
            <h3 class="text-lg font-medium mb-3">Grades</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-sm border">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left border">Student</th>
                            <th class="px-4 py-2 text-center border">Grade</th>
                            <th class="px-4 py-2 text-left border">Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grades as $grade): ?>
                        <tr>
                            <td class="px-4 py-2 border"><?= htmlspecialchars($grade['first_name'] . ' ' . $grade['last_name']) ?></td>
                            <td class="px-4 py-2 text-center border"><?= $grade['grade'] ?></td>
                            <td class="px-4 py-2 border"><?= htmlspecialchars($grade['remarks'] ?? '') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>