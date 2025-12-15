<?php
// Handle CSV export
if ($_GET['export'] ?? '' === 'csv') {
    $report_type = $_GET['type'] ?? 'enrollment';
    
    if ($report_type === 'enrollment') {
        $stmt = $db->query("
            SELECT 
                s.name as section_name,
                s.grade_level,
                COUNT(ce.student_id) as enrolled_students,
                s.capacity,
                CONCAT(u.first_name, ' ', u.last_name) as adviser_name
            FROM sections s
            LEFT JOIN class_enrollments ce ON s.id = ce.section_id AND ce.is_active = 1
            LEFT JOIN users u ON s.adviser_id = u.id
            GROUP BY s.id
            ORDER BY s.grade_level, s.name
        ");
        $data = $stmt->fetchAll();
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="enrollment_report.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Section', 'Grade Level', 'Enrolled Students', 'Capacity', 'Utilization %', 'Adviser']);
        
        foreach ($data as $row) {
            $utilization = $row['capacity'] > 0 ? ($row['enrolled_students'] / $row['capacity']) * 100 : 0;
            fputcsv($output, [
                $row['section_name'],
                'Grade ' . $row['grade_level'],
                $row['enrolled_students'],
                $row['capacity'],
                number_format($utilization, 1),
                $row['adviser_name'] ?: 'No Adviser'
            ]);
        }
        fclose($output);
        exit;
    } elseif ($report_type === 'teachers') {
        $stmt = $db->query("
            SELECT 
                CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
                u.email,
                COUNT(tl.id) as total_loads,
                GROUP_CONCAT(DISTINCT subj.subject_code ORDER BY subj.subject_code) as subjects
            FROM users u
            LEFT JOIN teacher_loads tl ON u.id = tl.teacher_id
            LEFT JOIN subjects subj ON tl.subject_id = subj.id
            WHERE u.role = 'TEACHER'
            GROUP BY u.id
            ORDER BY u.first_name
        ");
        $data = $stmt->fetchAll();
        
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="teacher_workload_report.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Teacher Name', 'Email', 'Total Loads', 'Subjects']);
        
        foreach ($data as $row) {
            fputcsv($output, [
                $row['teacher_name'],
                $row['email'],
                $row['total_loads'],
                $row['subjects'] ?: 'No assignments'
            ]);
        }
        fclose($output);
        exit;
    }
}

// Generate report data
$report_type = $_GET['type'] ?? 'overview';

// Get enrollment summary
$stmt = $db->query("
    SELECT 
        s.name as section_name,
        s.grade_level,
        COUNT(ce.student_id) as enrolled_students,
        s.capacity,
        CONCAT(u.first_name, ' ', u.last_name) as adviser_name
    FROM sections s
    LEFT JOIN class_enrollments ce ON s.id = ce.section_id AND ce.is_active = 1
    LEFT JOIN users u ON s.adviser_id = u.id
    GROUP BY s.id
    ORDER BY s.grade_level, s.name
");
$enrollment_report = $stmt->fetchAll();

// Get teacher workload
$stmt = $db->query("
    SELECT 
        CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
        COUNT(tl.id) as total_loads,
        GROUP_CONCAT(DISTINCT subj.subject_code ORDER BY subj.subject_code) as subjects
    FROM users u
    LEFT JOIN teacher_loads tl ON u.id = tl.teacher_id
    LEFT JOIN subjects subj ON tl.subject_id = subj.id
    WHERE u.role = 'TEACHER'
    GROUP BY u.id
    ORDER BY u.first_name
");
$teacher_workload = $stmt->fetchAll();

// Get subject coverage
$stmt = $db->query("
    SELECT 
        subj.name as subject_name,
        subj.subject_code,
        COUNT(DISTINCT tl.teacher_id) as teachers_assigned,
        COUNT(DISTINCT tl.section_id) as sections_covered
    FROM subjects subj
    LEFT JOIN teacher_loads tl ON subj.id = tl.subject_id
    GROUP BY subj.id
    ORDER BY subj.subject_code
");
$subject_coverage = $stmt->fetchAll();
?>

<div class="bg-white rounded-lg shadow-sm">
    <div class="px-6 py-4 border-b border-gray-200">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-semibold text-gray-900">Reports</h2>
            <div class="flex space-x-2">
                <a href="?page=reports&type=overview" class="px-3 py-2 text-sm <?php echo $report_type === 'overview' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700'; ?> rounded">Overview</a>
                <a href="?page=reports&type=enrollment" class="px-3 py-2 text-sm <?php echo $report_type === 'enrollment' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700'; ?> rounded">Enrollment</a>
                <a href="?page=reports&type=teachers" class="px-3 py-2 text-sm <?php echo $report_type === 'teachers' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-700'; ?> rounded">Teachers</a>
                <?php if ($report_type !== 'overview'): ?>
                <a href="?page=reports&type=<?php echo $report_type; ?>&export=csv" class="px-3 py-2 text-sm bg-green-600 text-white rounded hover:bg-green-700">
                    <i class="fas fa-download mr-1"></i>Export CSV
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="p-6">
        <?php if ($report_type === 'enrollment'): ?>
            <h3 class="text-lg font-medium mb-4">Enrollment Report by Section</h3>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Section</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Grade</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Enrolled</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Capacity</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Utilization</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Adviser</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($enrollment_report as $section): ?>
                        <tr>
                            <td class="px-4 py-2 text-sm font-medium"><?php echo htmlspecialchars($section['section_name']); ?></td>
                            <td class="px-4 py-2 text-sm">Grade <?php echo $section['grade_level']; ?></td>
                            <td class="px-4 py-2 text-sm"><?php echo $section['enrolled_students']; ?></td>
                            <td class="px-4 py-2 text-sm"><?php echo $section['capacity']; ?></td>
                            <td class="px-4 py-2 text-sm">
                                <?php 
                                $utilization = $section['capacity'] > 0 ? ($section['enrolled_students'] / $section['capacity']) * 100 : 0;
                                $color = $utilization > 90 ? 'text-red-600' : ($utilization > 75 ? 'text-yellow-600' : 'text-green-600');
                                ?>
                                <span class="<?php echo $color; ?>"><?php echo number_format($utilization, 1); ?>%</span>
                            </td>
                            <td class="px-4 py-2 text-sm"><?php echo $section['adviser_name'] ?: 'No Adviser'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($report_type === 'teachers'): ?>
            <h3 class="text-lg font-medium mb-4">Teacher Workload Report</h3>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Teacher</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Total Loads</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Subjects</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($teacher_workload as $teacher): ?>
                        <tr>
                            <td class="px-4 py-2 text-sm font-medium"><?php echo htmlspecialchars($teacher['teacher_name']); ?></td>
                            <td class="px-4 py-2 text-sm"><?php echo $teacher['total_loads']; ?></td>
                            <td class="px-4 py-2 text-sm"><?php echo $teacher['subjects'] ?: 'No assignments'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>
            <h3 class="text-lg font-medium mb-4">System Overview</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-blue-50 p-4 rounded-lg">
                    <h4 class="font-medium text-blue-900 mb-2">Subject Coverage</h4>
                    <div class="space-y-2">
                        <?php foreach ($subject_coverage as $subject): ?>
                        <div class="flex justify-between text-sm">
                            <span><?php echo htmlspecialchars($subject['subject_code']); ?></span>
                            <span><?php echo $subject['sections_covered']; ?> sections</span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="bg-green-50 p-4 rounded-lg">
                    <h4 class="font-medium text-green-900 mb-2">Quick Stats</h4>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span>Total Sections:</span>
                            <span><?php echo count($enrollment_report); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span>Total Teachers:</span>
                            <span><?php echo count($teacher_workload); ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span>Total Subjects:</span>
                            <span><?php echo count($subject_coverage); ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="bg-yellow-50 p-4 rounded-lg">
                    <h4 class="font-medium text-yellow-900 mb-2">Enrollment Summary</h4>
                    <div class="space-y-2 text-sm">
                        <?php 
                        $total_enrolled = array_sum(array_column($enrollment_report, 'enrolled_students'));
                        $total_capacity = array_sum(array_column($enrollment_report, 'capacity'));
                        ?>
                        <div class="flex justify-between">
                            <span>Total Enrolled:</span>
                            <span><?php echo $total_enrolled; ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span>Total Capacity:</span>
                            <span><?php echo $total_capacity; ?></span>
                        </div>
                        <div class="flex justify-between">
                            <span>Overall Utilization:</span>
                            <span><?php echo $total_capacity > 0 ? number_format(($total_enrolled / $total_capacity) * 100, 1) : 0; ?>%</span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>