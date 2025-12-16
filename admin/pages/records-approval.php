<?php
// Session already started in admin-dashboard.php
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'ADMIN') {
    header('Location: ../../login.php');
    exit();
}

$db = getDB();

// Handle package actions
if ($_POST['action'] ?? '' === 'return_to_adviser') {
    $package_id = $_POST['package_id'] ?? '';
    $remarks = trim($_POST['remarks'] ?? '');

    if ($package_id && $remarks) {
        // Update status safely
        $stmt = $db->prepare("
            UPDATE quarter_packages 
            SET status = 'Returned', admin_remarks = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([$remarks, $package_id]);

        // Store toast message in session
        $_SESSION['toast'] = [
            'type' => 'success',
            'message' => 'Package returned to adviser successfully.'
        ];

        // Redirect to prevent double submission
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    } else {
        $_SESSION['toast'] = [
            'type' => 'error',
            'message' => 'Remarks are required to return the package.'
        ];
        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }
}

if ($_POST['action'] ?? '' === 'approve_records') {
    $package_id = $_POST['package_id'] ?? '';
    
    if ($package_id) {
        $stmt = $db->prepare("UPDATE quarter_packages SET status = 'Approved', approved_at = NOW(), updated_at = NOW() WHERE id = ?");
        $stmt->execute([$package_id]);
        
        echo '<div id="toast" class="fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded shadow-lg z-50">Records approved successfully.</div>';
    }
}

if ($_POST['action'] ?? '' === 'release_records') {
    $package_id = $_POST['package_id'] ?? '';
    
    if ($package_id) {
        $stmt = $db->prepare("UPDATE quarter_packages SET status = 'Released', released_at = NOW(), updated_at = NOW() WHERE id = ?");
        $stmt->execute([$package_id]);
        
        // Create notifications for students
        $stmt = $db->prepare("
            SELECT DISTINCT ce.student_id, qp.quarter, subj.name as subject_name
            FROM quarter_packages qp
            JOIN class_enrollments ce ON qp.section_id = ce.section_id
            JOIN subjects subj ON qp.subject_id = subj.id
            WHERE qp.id = ? AND ce.is_active = 1
        ");
        $stmt->execute([$package_id]);
        $students = $stmt->fetchAll();
        
        // Create notifications table if it doesn't exist
        $db->exec("
            CREATE TABLE IF NOT EXISTS notifications (
                id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
                user_id VARCHAR(36) NOT NULL,
                title VARCHAR(255) NOT NULL,
                message TEXT NOT NULL,
                is_read BOOLEAN DEFAULT FALSE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id)
            )
        ");
        
        foreach ($students as $student) {
            $stmt = $db->prepare("
                INSERT INTO notifications (user_id, title, message, created_at)
                VALUES (?, 'Grades Released', ?, NOW())
            ");
            $message = "Your {$student['quarter']} grades for {$student['subject_name']} have been released and are now available for viewing.";
            $stmt->execute([$student['student_id'], $message]);
        }
        
        echo '<div id="toast" class="fixed top-4 right-4 bg-blue-500 text-white px-6 py-3 rounded shadow-lg z-50">Final grades released to students.</div>';
    }
}

// Get adviser-approved packages
$stmt = $db->prepare("
    SELECT qp.*, 
           CONCAT(t.first_name, ' ', t.last_name) as teacher_name,
           subj.name as subject_name,
           sec.name as section_name,
           COUNT(DISTINCT g.id) as grade_count,
           COUNT(DISTINCT ce.student_id) as total_students
    FROM quarter_packages qp
    JOIN users t ON qp.teacher_id = t.id
    JOIN subjects subj ON qp.subject_id = subj.id
    JOIN sections sec ON qp.section_id = sec.id
    LEFT JOIN grades g ON qp.id = g.quarter_package_id
    LEFT JOIN class_enrollments ce ON sec.id = ce.section_id AND ce.is_active = 1
    WHERE qp.status IN ('Adviser Approved', 'Approved')
    GROUP BY qp.id
    ORDER BY qp.updated_at DESC
");
$stmt->execute();
$packages = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Records Approval - Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50">
    <?php if (!empty($_SESSION['toast'])): ?>
    <?php 
        $toast = $_SESSION['toast'];
        unset($_SESSION['toast']);
        $bg = $toast['type'] === 'success' ? 'bg-green-500' : 'bg-red-500';
    ?>
    <div id="toast" class="fixed top-4 right-4 <?= $bg ?> text-white px-6 py-3 rounded shadow-lg z-50">
        <?= htmlspecialchars($toast['message']) ?>
    </div>

    <script>
        setTimeout(() => {
            const toast = document.getElementById('toast');
            if(toast) toast.remove();
        }, 3000);
    </script>
<?php endif; ?>

    <div class="container mx-auto px-4 py-6">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900">Records Approval</h1>
        </div>

        <div class="bg-white rounded-lg shadow">
            <div class="px-6 py-4 border-b">
                <h2 class="text-xl font-semibold">Adviser-Approved Records</h2>
                <p class="text-gray-600">Review and approve records before releasing to students</p>
            </div>
            
            <div class="p-6">
                <?php if ($packages): ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left">Teacher</th>
                                    <th class="px-4 py-2 text-left">Section/Subject</th>
                                    <th class="px-4 py-2 text-center">Quarter</th>
                                    <th class="px-4 py-2 text-center">Status</th>
                                    <th class="px-4 py-2 text-center">Completeness</th>
                                    <th class="px-4 py-2 text-center">Last Updated</th>
                                    <th class="px-4 py-2 text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($packages as $package): ?>
                                    <?php
                                    $status_colors = [
                                        'Adviser Approved' => 'bg-yellow-100 text-yellow-800',
                                        'Approved' => 'bg-green-100 text-green-800'
                                    ];
                                    $status_color = $status_colors[$package['status']] ?? 'bg-gray-100 text-gray-800';
                                    $completeness = $package['total_students'] > 0 ? ($package['grade_count'] / $package['total_students']) * 100 : 0;
                                    ?>
                                    <tr class="border-b">
                                        <td class="px-4 py-2 font-medium"><?= htmlspecialchars($package['teacher_name']) ?></td>
                                        <td class="px-4 py-2"><?= htmlspecialchars($package['section_name'] . ' - ' . $package['subject_name']) ?></td>
                                        <td class="px-4 py-2 text-center"><?= $package['quarter'] ?></td>
                                        <td class="px-4 py-2 text-center">
                                            <span class="px-2 py-1 rounded text-xs <?= $status_color ?>"><?= $package['status'] ?></span>
                                        </td>
                                        <td class="px-4 py-2 text-center">
                                            <span class="<?= $completeness >= 100 ? 'text-green-600' : 'text-red-600' ?>">
                                                <?= $package['grade_count'] ?>/<?= $package['total_students'] ?> (<?= number_format($completeness, 0) ?>%)
                                            </span>
                                        </td>
                                        <td class="px-4 py-2 text-center"><?= date('M d, Y H:i', strtotime($package['updated_at'])) ?></td>
                                        <td class="px-4 py-2 text-center">
                                            <div class="flex justify-center space-x-1">
                                                <button onclick="viewPackage('<?= $package['id'] ?>')" class="bg-blue-600 text-white px-2 py-1 rounded text-xs hover:bg-blue-700">View</button>
                                                <?php if ($package['status'] === 'Adviser Approved'): ?>
                                                    <button onclick="returnToAdviser('<?= $package['id'] ?>')" class="bg-red-600 text-white px-2 py-1 rounded text-xs hover:bg-red-700">Return to Adviser</button>
                                                    <button onclick="approveRecords('<?= $package['id'] ?>')" class="bg-green-600 text-white px-2 py-1 rounded text-xs hover:bg-green-700">Approve</button>
                                                <?php elseif ($package['status'] === 'Approved'): ?>
                                                    <button onclick="releaseRecords('<?= $package['id'] ?>')" class="bg-purple-600 text-white px-2 py-1 rounded text-xs hover:bg-purple-700">Release</button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-8">
                        <i class="fas fa-clipboard-check text-gray-400 text-4xl mb-4"></i>
                        <h3 class="text-lg font-medium text-gray-900 mb-2">No Records for Review</h3>
                        <p class="text-gray-600">No adviser-approved records are currently pending review.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Return Modal -->
    <div id="returnModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg max-w-md w-full p-6">
                <h3 class="text-lg font-medium mb-4">Return to Adviser</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="return_to_adviser">
                    <input type="hidden" name="package_id" id="returnPackageId">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Remarks for Correction</label>
                        <textarea name="remarks" rows="4" class="w-full px-3 py-2 border rounded" placeholder="Enter specific corrections needed..." required></textarea>
                    </div>
                    <div class="flex space-x-3">
                        <button type="submit" class="flex-1 bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">Return to Adviser</button>
                        <button type="button" onclick="closeReturnModal()" class="flex-1 bg-gray-300 text-gray-700 px-4 py-2 rounded hover:bg-gray-400">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function viewPackage(id) {
            window.open('view-package.php?id=' + id, '_blank');
        }

        function returnToAdviser(id) {
            document.getElementById('returnPackageId').value = id;
            document.getElementById('returnModal').classList.remove('hidden');
        }

        function closeReturnModal() {
            document.getElementById('returnModal').classList.add('hidden');
        }

        function approveRecords(id) {
            if (confirm('Approve these records? They will be ready for release to students.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `<input name="action" value="approve_records"><input name="package_id" value="${id}">`;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function releaseRecords(id) {
            if (confirm('Release final grades to students? This action cannot be undone.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `<input name="action" value="release_records"><input name="package_id" value="${id}">`;
                document.body.appendChild(form);
                form.submit();
            }
        }

        setTimeout(() => {
            const toast = document.getElementById('toast');
            if (toast) toast.remove();
        }, 3000);
    </script>
</body>
</html>