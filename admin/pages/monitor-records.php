<?php
// Get attendance and grade statistics
$stmt = $db->query("
    SELECT 
        COUNT(DISTINCT u.id) as total_students,
        COUNT(DISTINCT a.id) as total_attendance_records,
        COUNT(DISTINCT g.id) as total_grade_records,
        AVG(CASE WHEN a.status = 'PRESENT' THEN 1 ELSE 0 END) * 100 as attendance_rate
    FROM users u
    LEFT JOIN attendance a ON u.id = a.student_id
    LEFT JOIN grades g ON u.id = g.student_id
    WHERE u.role = 'STUDENT'
");
$stats = $stmt->fetch();

// Get recent activity
$stmt = $db->query("
    SELECT 'attendance' as type, a.attendance_date as date, 
           CONCAT(u.first_name, ' ', u.last_name) as student_name,
           s.name as section_name, a.status
    FROM attendance a
    JOIN users u ON a.student_id = u.id
    JOIN sections s ON a.section_id = s.id
    ORDER BY a.attendance_date DESC
    LIMIT 10
");
$recent_attendance = $stmt->fetchAll();

// Get grade distribution
$stmt = $db->query("
    SELECT 
        CASE 
            WHEN g.grade >= 90 THEN 'Excellent (90-100)'
            WHEN g.grade >= 85 THEN 'Very Good (85-89)'
            WHEN g.grade >= 80 THEN 'Good (80-84)'
            WHEN g.grade >= 75 THEN 'Fair (75-79)'
            ELSE 'Needs Improvement (<75)'
        END as grade_range,
        COUNT(*) as count
    FROM grades g
    GROUP BY 
        CASE 
            WHEN g.grade >= 90 THEN 'Excellent (90-100)'
            WHEN g.grade >= 85 THEN 'Very Good (85-89)'
            WHEN g.grade >= 80 THEN 'Good (80-84)'
            WHEN g.grade >= 75 THEN 'Fair (75-79)'
            ELSE 'Needs Improvement (<75)'
        END
    ORDER BY MIN(g.grade) DESC
");
$grade_distribution = $stmt->fetchAll();
?>

<div class="space-y-6">
    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-2 bg-blue-100 rounded-lg">
                    <i class="fas fa-users text-blue-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Total Students</p>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['total_students']; ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-2 bg-green-100 rounded-lg">
                    <i class="fas fa-calendar-check text-green-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Attendance Records</p>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['total_attendance_records']; ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-2 bg-yellow-100 rounded-lg">
                    <i class="fas fa-star text-yellow-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Grade Records</p>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo $stats['total_grade_records']; ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-2 bg-purple-100 rounded-lg">
                    <i class="fas fa-percentage text-purple-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-600">Attendance Rate</p>
                    <p class="text-2xl font-semibold text-gray-900"><?php echo number_format($stats['attendance_rate'] ?? 0, 1); ?>%</p>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Activity -->
        <div class="bg-white rounded-lg shadow">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">Recent Attendance</h3>
            </div>
            <div class="p-6">
                <?php if ($recent_attendance): ?>
                    <div class="space-y-3">
                        <?php foreach ($recent_attendance as $record): ?>
                        <div class="flex items-center justify-between py-2 border-b border-gray-100">
                            <div>
                                <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($record['student_name']); ?></p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($record['section_name']); ?> • <?php echo $record['date']; ?></p>
                            </div>
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full 
                                <?php echo $record['status'] === 'PRESENT' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                <?php echo $record['status']; ?>
                            </span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-sm text-gray-500 italic">No attendance records found</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Grade Distribution -->
        <div class="bg-white rounded-lg shadow">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">Grade Distribution</h3>
            </div>
            <div class="p-6">
                <?php if ($grade_distribution): ?>
                    <div class="space-y-3">
                        <?php foreach ($grade_distribution as $dist): ?>
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-gray-900"><?php echo $dist['grade_range']; ?></span>
                            <span class="text-sm text-gray-600"><?php echo $dist['count']; ?> students</span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-sm text-gray-500 italic">No grade records found</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>