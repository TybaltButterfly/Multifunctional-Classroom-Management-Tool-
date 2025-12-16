<?php
ob_start();
session_start();
require_once 'config/database-local.php';
require_once 'adviser-functions.php';
require_once 'workflow-rules.php';
require_once 'teacher-notifications.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['TEACHER', 'ADVISER'])) {
    header('Location: login.php');
    exit();
}

$db = getDB();
$currentPage = $_GET['page'] ?? 'dashboard';
$isAdviser = isAdviser($_SESSION['user_id'], $db);

// ----------------------------
// Handle POST actions first
// ----------------------------
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'submit_to_admin') {
        $package_id = $_POST['package_id'] ?? null;
        if ($package_id) {
            if (submitPackageToAdmin($package_id, $_SESSION['user_id'], $db)) {
                $message = '<div class="bg-green-500 text-white p-3 rounded mb-4">Package submitted to Admin successfully.</div>';
            } else {
                $message = '<div class="bg-red-500 text-white p-3 rounded mb-4">Failed to submit package to Admin.</div>';
            }
        } else {
            $message = '<div class="bg-red-500 text-white p-3 rounded mb-4">Invalid package ID.</div>';
        }
    }

    // You can add other POST actions here, like 'returnPackage'
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - Academia de San Martin</title>
    <link rel="icon" href="assets/images/logoadsm.jpg">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .sidebar { width: 288px; }
        .main-content { margin-left: 288px; }
        .nav-item.active { background-color: #f3f4f6; border-right: 4px solid #3b82f6; }
        
        /* Mobile responsive */
        @media (max-width: 768px) {
            .sidebar { 
                width: 100%; 
                position: fixed; 
                transform: translateX(-100%); 
                transition: transform 0.3s ease;
                z-index: 1000;
            }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; }
            .grid { grid-template-columns: 1fr !important; }
            .overflow-x-auto { -webkit-overflow-scrolling: touch; }
            table { min-width: 600px; }
            .px-6 { padding-left: 1rem; padding-right: 1rem; }
            .py-6 { padding-top: 1rem; padding-bottom: 1rem; }
            .text-xl { font-size: 1.125rem; }
            .space-x-4 > * { margin-left: 0 !important; margin-top: 0.5rem; }
            .space-x-4 > *:first-child { margin-top: 0; }
            .flex { flex-direction: column !important; }
            .justify-between { justify-content: flex-start !important; }
            #attendanceDropdown, #gradesDropdown { position: static !important; }
        }
        
        /* Toast animations */
        #toast {
            animation: slideIn 0.3s ease-out;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        /* Form validation styles */
        .error { border-color: #ef4444; }
        .error-message { color: #ef4444; font-size: 0.75rem; }
    </style>
    <script>
        function toggleDropdown() {
            const dropdown = document.getElementById('userDropdown');
            dropdown.classList.toggle('hidden');
        }
        
        function toggleAttendanceDropdown() {
            const dropdown = document.getElementById('attendanceDropdown');
            dropdown.classList.toggle('hidden');
        }
        
        function toggleGradesDropdown() {
            const dropdown = document.getElementById('gradesDropdown');
            dropdown.classList.toggle('hidden');
        }
        
        // Unified class selection system
        function selectClass(classId, className) {
            // Store selected class in localStorage
            localStorage.setItem('selectedClassId', classId);
            localStorage.setItem('selectedClassName', className);
            
            // Update all dropdowns and navigation
            updateClassSelection(classId, className);
            
            // Show success message
            showToast('Selected: ' + className, 'success');
        }
        
        function updateClassSelection(classId, className) {
            // Show selected class indicator
            const indicator = document.getElementById('selectedClassIndicator');
            const classText = document.getElementById('selectedClassText');
            if (indicator && classText) {
                indicator.classList.remove('hidden');
                classText.textContent = className;
            }
            
            // Update all class links to show selection
            const allClassLinks = document.querySelectorAll('.class-link');
            allClassLinks.forEach(link => {
                if (link.dataset.classId === classId) {
                    link.classList.add('bg-blue-100', 'text-blue-800', 'font-medium', 'border-l-2', 'border-blue-500');
                } else {
                    link.classList.remove('bg-blue-100', 'text-blue-800', 'font-medium', 'border-l-2', 'border-blue-500');
                }
            });
        }
        
        function clearSelection() {
            localStorage.removeItem('selectedClassId');
            localStorage.removeItem('selectedClassName');
            
            // Hide indicator
            const indicator = document.getElementById('selectedClassIndicator');
            if (indicator) indicator.classList.add('hidden');
            
            // Clear all highlights
            const allClassLinks = document.querySelectorAll('.class-link');
            allClassLinks.forEach(link => {
                link.classList.remove('bg-blue-100', 'text-blue-800', 'font-medium', 'border-l-2', 'border-blue-500');
            });
            
            showToast('Class selection cleared', 'info');
        }
        
        function showToast(message, type = 'info') {
            const existingToast = document.getElementById('unifiedToast');
            if (existingToast) existingToast.remove();
            
            const toast = document.createElement('div');
            toast.id = 'unifiedToast';
            toast.className = `fixed top-4 right-4 px-6 py-3 rounded shadow-lg z-50 text-white ${
                type === 'success' ? 'bg-green-500' : 
                type === 'error' ? 'bg-red-500' : 'bg-blue-500'
            }`;
            toast.textContent = message;
            document.body.appendChild(toast);
            
            setTimeout(() => toast.remove(), 3000);
        }
        
        function quickNavigate(page, classId) {
            if (!classId) {
                const selectedClassId = localStorage.getItem('selectedClassId');
                if (selectedClassId) {
                    classId = selectedClassId;
                } else {
                    showToast('Please select a class first', 'error');
                    return;
                }
            }
            window.location.href = `?page=${page}&class_id=${classId}`;
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            // Mobile menu toggle
            const mobileBtn = document.getElementById('mobileMenuBtn');
            const sidebar = document.querySelector('.sidebar');
            
            if (mobileBtn && sidebar) {
                mobileBtn.addEventListener('click', function() {
                    sidebar.classList.toggle('open');
                });
                
                // Close sidebar when clicking outside
                document.addEventListener('click', function(e) {
                    if (!sidebar.contains(e.target) && !mobileBtn.contains(e.target)) {
                        sidebar.classList.remove('open');
                    }
                });
            }
            
            // User dropdown
            document.addEventListener('click', function(event) {
                const dropdown = document.getElementById('userDropdown');
                const button = event.target.closest('button[onclick="toggleDropdown()"]');
                
                if (!button && !dropdown.contains(event.target)) {
                    dropdown.classList.add('hidden');
                }
            });
            
            // Initialize class selection from localStorage
            const selectedClassId = localStorage.getItem('selectedClassId');
            const selectedClassName = localStorage.getItem('selectedClassName');
            if (selectedClassId && selectedClassName) {
                updateClassSelection(selectedClassId, selectedClassName);
            }
            
            // Auto-select class from URL if present
            setTimeout(() => {
                const urlParams = new URLSearchParams(window.location.search);
                const urlClassId = urlParams.get('class_id');
                if (urlClassId && !selectedClassId) {
                    // Find class name from dropdown links or select elements
                    let classLink = document.querySelector(`[data-class-id="${urlClassId}"]`);
                    if (!classLink) {
                        // Try to find from select options
                        const selectElements = document.querySelectorAll('select option');
                        for (let option of selectElements) {
                            if (option.value === urlClassId) {
                                classLink = { textContent: option.textContent };
                                break;
                            }
                        }
                    }
                    if (classLink) {
                        const className = classLink.textContent.trim();
                        selectClass(urlClassId, className);
                    }
                }
            }, 100);
        });
    </script>
</head>
<body class="bg-gray-50">
    <!-- Sidebar -->
    <div class="sidebar fixed inset-y-0 left-0 z-50 bg-white shadow-lg border-r">
        <!-- Header -->
        <div class="flex items-center justify-center h-16 px-4 border-b cursor-pointer" onclick="window.location.href='?page=dashboard'">
            <img src="assets/images/logo1.jpg" alt="Academia de San Martin logo" class="w-8 h-8 rounded">
            <span class="ml-3 text-lg font-semibold">MCMT Dashboard</span>
        </div>
        
        <!-- Navigation -->
        <nav class="mt-4">
            <!-- Academic Monitoring Section -->
            <div class="px-4 mb-4">
                <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Academic Monitoring</h3>
                
                <!-- Selected Class Indicator -->
                <div id="selectedClassIndicator" class="hidden mb-3 p-2 bg-blue-50 border border-blue-200 rounded text-xs">
                    <div class="font-medium text-blue-800">Selected Class:</div>
                    <div id="selectedClassText" class="text-blue-600 truncate"></div>
                    <button onclick="clearSelection()" class="mt-1 text-blue-500 hover:text-blue-700 underline">Clear Selection</button>
                </div>
                
                <div class="space-y-1">
                    <div class="relative">
                        <button onclick="toggleAttendanceDropdown()" class="nav-item flex items-center justify-between w-full px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'daily-attendance' ? 'active' : ''; ?>">
                            <div class="flex items-center">
                                <i class="fas fa-calendar w-5 mr-3"></i>
                                <span>Daily Attendance</span>
                            </div>
                            <i class="fas fa-chevron-down text-xs"></i>
                        </button>
                        <div id="attendanceDropdown" class="hidden ml-8 mt-1 space-y-1">
                            <div class="mb-2 pb-2 border-b border-gray-200">
                                <button onclick="quickNavigate('daily-attendance')" class="w-full text-left px-3 py-2 text-xs bg-blue-600 text-white rounded hover:bg-blue-700 font-medium">📋 Go to Selected Class</button>
                            </div>
                            <?php
                            $stmt = $db->prepare("SELECT tl.*, subj.name as subject_name, sec.name as section_name FROM teacher_loads tl JOIN subjects subj ON tl.subject_id = subj.id JOIN sections sec ON tl.section_id = sec.id WHERE tl.teacher_id = ?");
                            $stmt->execute([$_SESSION['user_id']]);
                            $classes = $stmt->fetchAll();
                            foreach ($classes as $class) {
                                $class_display_name = htmlspecialchars($class['subject_name'] . ' - ' . $class['section_name']);
                                echo '<a href="?page=daily-attendance&class_id=' . $class['id'] . '" onclick="selectClass(' . $class['id'] . ', \'' . addslashes($class_display_name) . '\'); return true;" class="block px-3 py-1 text-xs text-gray-600 hover:text-blue-600 hover:bg-blue-50 rounded class-link" data-class-id="' . $class['id'] . '">' . $class_display_name . '</a>';
                            }
                            ?>
                        </div>
                    </div>
                    <div class="relative">
                        <button onclick="toggleGradesDropdown()" class="nav-item flex items-center justify-between w-full px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'encode-records' ? 'active' : ''; ?>">
                            <div class="flex items-center">
                                <i class="fas fa-chart-bar w-5 mr-3"></i>
                                <span>Encode Records</span>
                            </div>
                            <i class="fas fa-chevron-down text-xs"></i>
                        </button>
                        <div id="gradesDropdown" class="hidden ml-8 mt-1 space-y-1">
                            <div class="mb-2 pb-2 border-b border-gray-200">
                                <button onclick="quickNavigate('encode-records')" class="w-full text-left px-3 py-2 text-xs bg-green-600 text-white rounded hover:bg-green-700 font-medium">📊 Go to Selected Class</button>
                            </div>
                            <?php
                            foreach ($classes as $class) {
                                $class_display_name = htmlspecialchars($class['subject_name'] . ' - ' . $class['section_name']);
                                echo '<a href="?page=encode-records&class_id=' . $class['id'] . '" onclick="selectClass(' . $class['id'] . ', \'' . addslashes($class_display_name) . '\'); return true;" class="block px-3 py-1 text-xs text-gray-600 hover:text-green-600 hover:bg-green-50 rounded class-link" data-class-id="' . $class['id'] . '">' . $class_display_name . '</a>';
                            }
                            ?>
                        </div>
                    </div>
                    <a href="?page=my-quarter-package" class="nav-item flex items-center px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'my-quarter-package' ? 'active' : ''; ?>">
                        <i class="fas fa-box w-5 mr-3"></i>
                        <span>My Quarter Package</span>
                    </a>
                    <a href="?page=notifications" class="nav-item flex items-center px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'notifications' ? 'active' : ''; ?>">
                        <i class="fas fa-bell w-5 mr-3"></i>
                        <span>Student Feedback</span>
                    </a>
                </div>
            </div>

            <?php if ($isAdviser): ?>
            <!-- Adviser Panel Section -->
            <div class="px-4 mb-4">
                <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Adviser Panel</h3>
                <div class="space-y-1">
                    <a href="?page=validate-records" class="nav-item flex items-center px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'validate-records' ? 'active' : ''; ?>">
                        <i class="fas fa-check-circle w-5 mr-3"></i>
                        <span>Validate Records</span>
                    </a>
                    <a href="?page=adviser-class-list" class="nav-item flex items-center px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'adviser-class-list' ? 'active' : ''; ?>">
                        <i class="fas fa-users w-5 mr-3"></i>
                        <span>Advisory Class List</span>
                    </a>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Reports and Settings Section -->
            <div class="px-4 mb-4">
                <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Reports and Settings</h3>
                <div class="space-y-1">
                    <a href="?page=reports" class="nav-item flex items-center px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'reports' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-line w-5 mr-3"></i>
                        <span>Reports</span>
                    </a>
                    <a href="?page=settings" class="nav-item flex items-center px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'settings' ? 'active' : ''; ?>">
                        <i class="fas fa-cog w-5 mr-3"></i>
                        <span>Settings</span>
                    </a>
                </div>
            </div>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Mobile Menu Button -->
        <button id="mobileMenuBtn" class="md:hidden fixed top-4 left-4 z-50 bg-blue-600 text-white p-2 rounded">
            <i class="fas fa-bars"></i>
        </button>
        
        <!-- Header -->
        <header class="bg-white shadow-sm border-b h-16">
            <div class="flex items-center justify-between px-6 md:px-6 px-16 h-full">
                <div>
                    <h1 class="text-xl font-semibold text-gray-900">
                        <?php 
                        switch($currentPage) {
                            case 'daily-attendance': echo 'Daily Attendance'; break;
                            case 'encode-records': echo 'Encode Records'; break;
                            case 'my-quarter-package': echo 'My Quarter Package'; break;
                            case 'notifications': echo 'Student Feedback Notifications'; break;
                            case 'package-review': echo 'Package Review'; break;
                            case 'reports': echo 'Reports'; break;
                            case 'settings': echo 'Settings'; break;
                            case 'validate-records': echo 'Validate Teacher Records'; break;
                            case 'adviser-class-list': echo 'Advisory Class List'; break;
                            default: echo 'Teacher Dashboard Overview';
                        }
                        ?>
                    </h1>
                </div>
                <div class="flex items-center space-x-4">
                    <button class="p-2 text-gray-400 hover:text-gray-600">
                        <i class="fas fa-bell text-lg"></i>
                    </button>
                    <div class="relative">
                        <button onclick="toggleDropdown()" class="flex items-center space-x-2 text-sm bg-white border border-gray-300 rounded-md px-3 py-2 hover:bg-gray-50">
                            <img src="assets/images/logoadsm.jpg" alt="Profile" class="w-8 h-8 rounded-full">
                            <span class="font-medium text-gray-700"><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                        <div id="userDropdown" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg py-1 z-10">
                            <div class="px-4 py-3 border-b border-gray-200">
                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></div>
                                <div class="text-xs text-gray-500"><?php echo htmlspecialchars($_SESSION['email']); ?></div>
                                <div class="text-xs text-blue-600 font-medium mt-1"><?php echo $_SESSION['role']; ?></div>
                            </div>
                            <a href="?page=account-settings" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Account Settings</a>
                            <a href="logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50">Logout</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="p-6">
            <?php
            switch($currentPage) {
                case 'select-class-subject':
                    $stmt = $db->prepare("
                        SELECT tl.*, subj.name as subject_name, subj.subject_code,
                               sec.name as section_name, sec.grade_level,
                               COUNT(ce.student_id) as student_count
                        FROM teacher_loads tl
                        JOIN subjects subj ON tl.subject_id = subj.id
                        JOIN sections sec ON tl.section_id = sec.id
                        LEFT JOIN class_enrollments ce ON sec.id = ce.section_id AND ce.is_active = 1
                        WHERE tl.teacher_id = ?
                        GROUP BY tl.id
                        ORDER BY subj.name, sec.name
                    ");
                    $stmt->execute([$_SESSION['user_id']]);
                    $classes = $stmt->fetchAll();
                    
                
                    echo '<div class="bg-white rounded-lg shadow">';
                    echo '<div class="px-6 py-4 border-b"><h2 class="text-xl font-semibold">Select Class/Subject from Timetable</h2></div>';
                    echo '<div class="p-6">';
                    if ($classes) {
                        echo '<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">';
                        foreach ($classes as $class) {
                            $class_display_name = htmlspecialchars($class['subject_name'] . ' - ' . $class['section_name']);
                            echo '<div class="border rounded-lg p-4 hover:shadow-md transition cursor-pointer" onclick="selectClass(' . $class['id'] . ', \'' . addslashes($class_display_name) . '\')" data-class-id="' . $class['id'] . '">'; 
                            echo '<h3 class="font-medium text-gray-900">' . htmlspecialchars($class['subject_name']) . '</h3>';
                            echo '<p class="text-sm text-gray-600">' . htmlspecialchars($class['subject_code']) . '</p>';
                            echo '<p class="text-sm text-gray-600">Section: ' . htmlspecialchars($class['section_name']) . ' (Grade ' . $class['grade_level'] . ')</p>';
                            echo '<p class="text-sm text-gray-600">Students: ' . $class['student_count'] . '</p>';
                            echo '<div class="mt-3 flex space-x-2">';
                            echo '<button onclick="event.stopPropagation(); quickNavigate(\'daily-attendance\', ' . $class['id'] . ')" class="flex-1 text-center bg-blue-600 text-white px-3 py-2 rounded text-sm hover:bg-blue-700">Attendance</button>';
                            echo '<button onclick="event.stopPropagation(); quickNavigate(\'encode-records\', ' . $class['id'] . ')" class="flex-1 text-center bg-green-600 text-white px-3 py-2 rounded text-sm hover:bg-green-700">Grades</button>';
                            echo '</div></div>';
                        }
                        echo '</div>';
                    } else {
                        echo '<p class="text-gray-600">No classes assigned. Contact administrator for class assignments.</p>';
                    }
                    echo '</div></div>';
                    
                    
                    echo '<script>';
                    echo 'document.addEventListener("DOMContentLoaded", function() {';
                    echo '  const selectedClassId = localStorage.getItem("selectedClassId");';
                    echo '  if (selectedClassId) {';
                    echo '    const classCards = document.querySelectorAll("[onclick*=\"selectClass\"]");';
                    echo '    classCards.forEach(card => {';
                    echo '      if (card.onclick.toString().includes(selectedClassId)) {';
                    echo '        card.classList.add("ring-2", "ring-blue-500", "bg-blue-50");';
                    echo '      }';
                    echo '    });';
                    echo '  }';
                    echo '});';
                    echo '</script>';
                    break;
                    
                case 'daily-attendance':
                    // Handle attendance submission
                    if ($_POST['action'] ?? '' === 'mark_attendance') {
                        $class_id = $_POST['class_id'];
                        $date = $_POST['attendance_date'];
                        $attendance_data = $_POST['attendance'] ?? [];
                        $remarks = $_POST['remarks'] ?? [];
                        
                        // Validate all students have status selected
                        $stmt = $db->prepare("
                            SELECT COUNT(*) as student_count
                            FROM users u
                            JOIN class_enrollments ce ON u.id = ce.student_id
                            JOIN teacher_loads tl ON ce.section_id = tl.section_id
                            WHERE tl.id = ? AND ce.is_active = 1
                        ");
                        $stmt->execute([$class_id]);
                        $total_students = $stmt->fetch()['student_count'];
                        
                        if (count($attendance_data) < $total_students) {
                            echo '<div id="toast" class="fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded shadow-lg z-50">Please select an attendance status for all students.</div>';
                        } else {
                            try {
                                $db->beginTransaction();
                                foreach ($attendance_data as $student_id => $status) {
                                    $remark = $remarks[$student_id] ?? '';
                                    $stmt = $db->prepare("
                                        INSERT INTO attendance (student_id, section_id, attendance_date, status, quarter, remarks, created_at)
                                        VALUES (?, (SELECT section_id FROM teacher_loads WHERE id = ?), ?, ?, 'Q1', ?, NOW())
                                        ON DUPLICATE KEY UPDATE 
                                        status = VALUES(status), 
                                        remarks = VALUES(remarks),
                                        updated_at = NOW()
                                    ");
                                    $stmt->execute([$student_id, $class_id, $date, $status, $remark]);
                                }
                                $db->commit();
                                echo '<div id="toast" class="fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded shadow-lg z-50">Attendance saved successfully.</div>';
                            } catch (Exception $e) {
                                $db->rollBack();
                                echo '<div id="toast" class="fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded shadow-lg z-50">Unable to save attendance. Please try again.</div>';
                            }
                        }
                    }
                    
                    // Get teacher's classes
                    $stmt = $db->prepare("
                        SELECT tl.*, subj.name as subject_name, sec.name as section_name
                        FROM teacher_loads tl
                        JOIN subjects subj ON tl.subject_id = subj.id
                        JOIN sections sec ON tl.section_id = sec.id
                        WHERE tl.teacher_id = ?
                    ");
                    $stmt->execute([$_SESSION['user_id']]);
                    $teacher_classes = $stmt->fetchAll();
                    
                    $selected_class = $_GET['class_id'] ?? null;
                    $students = [];
                    
                    if ($selected_class) {
                        $stmt = $db->prepare("
                            SELECT u.id, u.first_name, u.last_name
                            FROM users u
                            JOIN class_enrollments ce ON u.id = ce.student_id
                            JOIN teacher_loads tl ON ce.section_id = tl.section_id
                            WHERE tl.id = ? AND ce.is_active = 1
                            ORDER BY u.last_name, u.first_name
                        ");
                        $stmt->execute([$selected_class]);
                        $students = $stmt->fetchAll();
                    }
                    
                    echo '<div class="bg-white rounded-lg shadow">';
                    echo '<div class="px-6 py-4 border-b"><h2 class="text-xl font-semibold">Daily Attendance</h2></div>';
                    echo '<div class="p-6">';
                    
                    // Class selection with sync
                    echo '<div class="mb-6">';
                    echo '<label class="block text-sm font-medium text-gray-700 mb-2">Select Class</label>';
                    echo '<select id="attendanceClassSelect" onchange="handleClassChange(this.value, \'daily-attendance\')" class="w-full px-3 py-2 border rounded">';
                    echo '<option value="">Choose a class...</option>';
                    foreach ($teacher_classes as $class) {
                        $selected = ($class['id'] == $selected_class) ? 'selected' : '';
                        echo '<option value="' . $class['id'] . '" ' . $selected . '>' . htmlspecialchars($class['subject_name'] . ' - ' . $class['section_name']) . '</option>';
                    }
                    echo '</select>';
                    if (!$selected_class) {
                        echo '<div class="mt-2">';
                        echo '<button onclick="useSelectedClass(\'daily-attendance\')" class="text-sm bg-blue-100 text-blue-700 px-3 py-1 rounded hover:bg-blue-200">📋 Use Previously Selected Class</button>';
                        echo '</div>';
                    }
                    echo '</div>';
                    
                    echo '<script>';
                    echo 'function handleClassChange(classId, page) {';
                    echo '  if (classId) {';
                    echo '    const select = document.getElementById("attendanceClassSelect");';
                    echo '    if (select && select.selectedIndex >= 0) {';
                    echo '      const selectedOption = select.options[select.selectedIndex];';
                    echo '      selectClass(classId, selectedOption.text);';
                    echo '    }';
                    echo '    window.location.href = "?page=" + page + "&class_id=" + classId;';
                    echo '  }';
                    echo '}';
                    echo 'function useSelectedClass(page) {';
                    echo '  const classId = localStorage.getItem("selectedClassId");';
                    echo '  if (classId) {';
                    echo '    window.location.href = "?page=" + page + "&class_id=" + classId;';
                    echo '  } else {';
                    echo '    showToast("No class selected. Please select from timetable first.", "error");';
                    echo '  }';
                    echo '}';
                    echo '</script>';
                    
                    if ($selected_class && $students) {
                        // Get existing attendance for the selected date
                        $selected_date = $_GET['date'] ?? date('Y-m-d');
                        try {
                            $stmt = $db->prepare("
                                SELECT a.student_id, a.status, COALESCE(a.remarks, '') as remarks
                                FROM attendance a
                                JOIN teacher_loads tl ON a.section_id = tl.section_id
                                WHERE tl.id = ? AND a.attendance_date = ?
                            ");
                            $stmt->execute([$selected_class, $selected_date]);
                            $existing_attendance = [];
                            foreach ($stmt->fetchAll() as $row) {
                                $existing_attendance[$row['student_id']] = ['status' => $row['status'], 'remarks' => $row['remarks'] ?? ''];
                            }
                        } catch (Exception $e) {
                            // Handle missing remarks column
                            $stmt = $db->prepare("
                                SELECT a.student_id, a.status
                                FROM attendance a
                                JOIN teacher_loads tl ON a.section_id = tl.section_id
                                WHERE tl.id = ? AND a.attendance_date = ?
                            ");
                            $stmt->execute([$selected_class, $selected_date]);
                            $existing_attendance = [];
                            foreach ($stmt->fetchAll() as $row) {
                                $existing_attendance[$row['student_id']] = ['status' => $row['status'], 'remarks' => ''];
                            }
                        }
                        
                        echo '<form method="POST" class="space-y-4" id="attendanceForm">';
                        echo '<input type="hidden" name="action" value="mark_attendance">';
                        echo '<input type="hidden" name="class_id" value="' . $selected_class . '">';
                        echo '<div><label class="block text-sm font-medium text-gray-700 mb-2">Date</label>';
                        echo '<input type="date" name="attendance_date" value="' . $selected_date . '" class="px-3 py-2 border rounded" required onchange="window.location.href=\"?page=daily-attendance&class_id=' . $selected_class . '&date=\" + this.value"></div>';
                        
                        echo '<div class="overflow-x-auto" style="-webkit-overflow-scrolling: touch;">';
                        echo '<table class="w-full text-sm min-w-full">';
                        echo '<thead class="bg-gray-50"><tr><th class="px-2 py-2 text-left min-w-32">Student Name</th><th class="px-2 py-2 text-center">ID</th><th class="px-2 py-2 text-center">Present</th><th class="px-2 py-2 text-center">Absent</th><th class="px-2 py-2 text-center">Late</th><th class="px-2 py-2 text-center">Excused</th><th class="px-2 py-2 text-left min-w-24">Remarks</th></tr></thead>';
                        echo '<tbody>';
                        foreach ($students as $student) {
                            $existing = $existing_attendance[$student['id']] ?? ['status' => '', 'remarks' => ''];
                            echo '<tr class="border-b">';
                            echo '<td class="px-2 py-2 font-medium">' . htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) . '</td>';
                            echo '<td class="px-2 py-2 text-center text-xs">' . substr($student['id'], 0, 8) . '</td>';
                            foreach (['PRESENT', 'ABSENT', 'LATE', 'EXCUSED'] as $status) {
                                $checked = ($existing['status'] === $status) ? 'checked' : '';
                                echo '<td class="px-2 py-2 text-center"><input type="radio" name="attendance[' . $student['id'] . ']" value="' . $status . '" ' . $checked . ' required></td>';
                            }
                            echo '<td class="px-2 py-2"><input type="text" name="remarks[' . $student['id'] . ']" value="' . htmlspecialchars($existing['remarks']) . '" class="w-full px-1 py-1 text-xs border rounded" placeholder="Optional"></td>';
                            echo '</tr>';
                        }
                        echo '</tbody></table></div>';
                        echo '<button type="submit" id="saveBtn" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">Save Attendance</button>';
                        echo '</form>';
                        
                        echo '<script>';
                        echo 'document.getElementById("attendanceForm").addEventListener("submit", function() {';
                        echo '  document.getElementById("saveBtn").disabled = true;';
                        echo '  document.getElementById("saveBtn").textContent = "Saving...";';
                        echo '});';
                        echo 'setTimeout(function() { const toast = document.getElementById("toast"); if(toast) toast.remove(); }, 3000);';
                        echo '</script>';
                    } elseif ($selected_class) {
                        echo '<p class="text-gray-600">No students found in this class.</p>';
                    }
                    echo '</div></div>';
                    break;
                    
                case 'encode-records':
                    // Handle grade and feedback submission
                    if ($_POST['action'] ?? '' === 'submit_records') {
                        $class_id = $_POST['class_id'];
                        $quarter = $_POST['quarter'];
                        $grades = $_POST['grades'] ?? [];
                        $feedback = $_POST['feedback'] ?? [];
                        
                        // Check if teacher can modify records
                        if (!canModifyRecords($_SESSION['user_id'], $class_id, $quarter, $db)) {
                            echo '<div id="toast" class="fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded shadow-lg z-50">Cannot modify records. Package already submitted or approved.</div>';
                            break;
                        }
                        
                        $errors = [];
                        foreach ($grades as $student_id => $grade) {
                            if (empty($grade)) {
                                $errors[] = "Grade cannot be empty for student ID: $student_id";
                            } elseif (!is_numeric($grade) || $grade < 0 || $grade > 100) {
                                $errors[] = "Grade must be a number between 0 and 100 for student ID: $student_id";
                            }
                        }
                        
                        if (empty($errors)) {
                            try {
                                $db->beginTransaction();
                                $stmt = $db->prepare("SELECT subject_id, section_id FROM teacher_loads WHERE id = ?");
                                $stmt->execute([$class_id]);
                                $class_info = $stmt->fetch();
                                
                                if (!$class_info) {
                                    throw new Exception('Class not found');
                                }
                                
                                // Create or get quarter package
                                $stmt = $db->prepare("
                                    SELECT id FROM quarter_packages 
                                    WHERE teacher_id = ? AND subject_id = ? AND section_id = ? AND quarter = ?
                                ");
                                $stmt->execute([$_SESSION['user_id'], $class_info['subject_id'], $class_info['section_id'], $quarter]);
                                $existing_package = $stmt->fetch();
                                
                                if ($existing_package) {
                                    $package_id = $existing_package['id'];
                                    $stmt = $db->prepare("UPDATE quarter_packages SET updated_at = NOW() WHERE id = ?");
                                    $stmt->execute([$package_id]);
                                } else {
                                    $stmt = $db->prepare("
                                        INSERT INTO quarter_packages (teacher_id, subject_id, section_id, quarter, status, created_at, updated_at)
                                        VALUES (?, ?, ?, ?, 'Draft', NOW(), NOW())
                                    ");
                                    $stmt->execute([$_SESSION['user_id'], $class_info['subject_id'], $class_info['section_id'], $quarter]);
                                    $package_id = $db->lastInsertId();
                                    if (!$package_id) {
                                        $stmt = $db->prepare("
                                            SELECT id FROM quarter_packages 
                                            WHERE teacher_id = ? AND subject_id = ? AND section_id = ? AND quarter = ?
                                        ");
                                        $stmt->execute([$_SESSION['user_id'], $class_info['subject_id'], $class_info['section_id'], $quarter]);
                                        $package_id = $stmt->fetch()['id'];
                                    }
                                }
                                
                                foreach ($grades as $student_id => $grade) {
                                    $feedback_text = $feedback[$student_id] ?? '';
                                    
                                    // Save final grade with package reference
                                    $stmt = $db->prepare("
                                        INSERT INTO grades (student_id, subject_id, teacher_id, section_id, grade_type, grade, quarter, remarks, quarter_package_id, graded_at)
                                        VALUES (?, ?, ?, ?, 'FINAL', ?, ?, ?, ?, NOW())
                                        ON DUPLICATE KEY UPDATE 
                                        grade = VALUES(grade),
                                        remarks = VALUES(remarks),
                                        quarter_package_id = VALUES(quarter_package_id),
                                        updated_at = NOW()
                                    ");
                                    $stmt->execute([$student_id, $class_info['subject_id'], $_SESSION['user_id'], $class_info['section_id'], $grade, $quarter, $feedback_text, $package_id]);
                                }
                                $db->commit();
                                echo '<div id="toast" class="fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded shadow-lg z-50">Records submitted successfully. Records will be visible to students after admin approval.</div>';
                            } catch (Exception $e) {
                                $db->rollBack();
                                echo '<div id="toast" class="fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded shadow-lg z-50">Unable to submit records. Try again.</div>';
                            }
                        } else {
                            foreach ($errors as $error) {
                                echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded mb-2 text-sm">' . $error . '</div>';
                            }
                        }
                    }
                    
                    // Get teacher's classes and subjects
                    $stmt = $db->prepare("
                        SELECT tl.*, subj.name as subject_name, subj.id as subject_id, sec.name as section_name
                        FROM teacher_loads tl
                        JOIN subjects subj ON tl.subject_id = subj.id
                        JOIN sections sec ON tl.section_id = sec.id
                        WHERE tl.teacher_id = ?
                    ");
                    $stmt->execute([$_SESSION['user_id']]);
                    $teacher_classes = $stmt->fetchAll();
                    
                    $selected_class = $_GET['class_id'] ?? null;
                    $students = [];
                    
                    if ($selected_class) {
                        $stmt = $db->prepare("
                            SELECT u.id, u.first_name, u.last_name
                            FROM users u
                            JOIN class_enrollments ce ON u.id = ce.student_id
                            JOIN teacher_loads tl ON ce.section_id = tl.section_id
                            WHERE tl.id = ? AND ce.is_active = 1
                            ORDER BY u.last_name, u.first_name
                        ");
                        $stmt->execute([$selected_class]);
                        $students = $stmt->fetchAll();
                    }
                    
                    echo '<div class="bg-white rounded-lg shadow">';
                    echo '<div class="px-6 py-4 border-b"><h2 class="text-xl font-semibold">Encode Records</h2></div>';
                    echo '<div class="p-6">';
                    
                    // Class selection with sync
                    echo '<div class="mb-6">';
                    echo '<label class="block text-sm font-medium text-gray-700 mb-2">Select Class</label>';
                    echo '<select id="gradesClassSelect" onchange="handleClassChange(this.value, \'encode-records\')" class="w-full px-3 py-2 border rounded">';
                    echo '<option value="">Choose a class...</option>';
                    foreach ($teacher_classes as $class) {
                        $selected = ($class['id'] == $selected_class) ? 'selected' : '';
                        echo '<option value="' . $class['id'] . '" ' . $selected . '>' . htmlspecialchars($class['subject_name'] . ' - ' . $class['section_name']) . '</option>';
                    }
                    echo '</select>';
                    if (!$selected_class) {
                        echo '<div class="mt-2">';
                        echo '<button onclick="useSelectedClass(\'encode-records\')" class="text-sm bg-green-100 text-green-700 px-3 py-1 rounded hover:bg-green-200">📊 Use Previously Selected Class</button>';
                        echo '</div>';
                    }
                    echo '</div>';
                    
                    echo '<script>';
                    echo 'function handleClassChange(classId, page) {';
                    echo '  if (classId) {';
                    echo '    const select = document.getElementById("gradesClassSelect");';
                    echo '    if (select && select.selectedIndex >= 0) {';
                    echo '      const selectedOption = select.options[select.selectedIndex];';
                    echo '      selectClass(classId, selectedOption.text);';
                    echo '    }';
                    echo '    window.location.href = "?page=" + page + "&class_id=" + classId;';
                    echo '  }';
                    echo '}';
                    echo 'function useSelectedClass(page) {';
                    echo '  const classId = localStorage.getItem("selectedClassId");';
                    echo '  if (classId) {';
                    echo '    window.location.href = "?page=" + page + "&class_id=" + classId;';
                    echo '  } else {';
                    echo '    showToast("No class selected. Please select from timetable first.", "error");';
                    echo '  }';
                    echo '}';
                    echo '</script>';
                    
                    if ($selected_class && $students) {
                        $filtered_classes = array_filter($teacher_classes, fn($c) => $c['id'] == $selected_class);
                        $selected_class_info = !empty($filtered_classes) ? array_values($filtered_classes)[0] : null;
                        
                        if (!$selected_class_info) {
                            echo '<p class="text-red-600">Class not found.</p>';
                            break;
                        }
                        $current_quarter = $_GET['quarter'] ?? 'Q1';
                        
                        // Check if records can be modified
                        $canModify = canModifyRecords($_SESSION['user_id'], $selected_class, $current_quarter, $db);
                        
                        if (!$canModify) {
                            echo '<div class="bg-yellow-100 border border-yellow-400 text-yellow-700 px-4 py-3 rounded mb-4">';
                            echo '<strong>Records Locked:</strong> This quarter package has been submitted and is under review. You cannot modify grades until it is returned by the adviser or admin.';
                            echo '</div>';
                        }
                        
                        // Get existing grades and feedback
                        $stmt = $db->prepare("
                            SELECT g.student_id, g.grade, g.remarks
                            FROM grades g
                            WHERE g.subject_id = ? AND g.teacher_id = ? AND g.quarter = ? AND g.grade_type = 'FINAL'
                        ");
                        $stmt->execute([$selected_class_info['subject_id'], $_SESSION['user_id'], $current_quarter]);
                        $existing_data = [];
                        foreach ($stmt->fetchAll() as $row) {
                            $existing_data[$row['student_id']] = ['grade' => $row['grade'], 'feedback' => $row['remarks']];
                        }
                        
                        echo '<div class="mb-4">';
                        echo '<label class="block text-sm font-medium text-gray-700 mb-2">Quarter</label>';
                        echo '<select onchange="window.location.href=\"?page=encode-records&class_id=' . $selected_class . '&quarter=\" + this.value" class="px-3 py-2 border rounded">';
                        foreach (['Q1', 'Q2', 'Q3', 'Q4'] as $q) {
                            $selected = ($q === $current_quarter) ? 'selected' : '';
                            echo '<option value="' . $q . '" ' . $selected . '>' . $q . '</option>';
                        }
                        echo '</select></div>';
                        
                        // Combined Records Form
                        echo '<form method="POST" id="recordsForm">';
                        echo '<input type="hidden" name="action" value="submit_records">';
                        echo '<input type="hidden" name="class_id" value="' . $selected_class . '">';
                        echo '<input type="hidden" name="quarter" value="' . $current_quarter . '">';
                        
                        echo '<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">';
                        
                        // Grades Section
                        echo '<div class="bg-gray-50 p-4 rounded-lg">';
                        echo '<h3 class="font-medium mb-4">Final Quarterly Grades</h3>';
                        echo '<div class="space-y-3">';
                        foreach ($students as $student) {
                            $existing = $existing_data[$student['id']] ?? ['grade' => '', 'feedback' => ''];
                            echo '<div class="flex items-center space-x-3">';
                            echo '<label class="w-32 text-sm font-medium truncate">' . htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) . '</label>';
                            $disabled = $canModify ? '' : 'disabled';
                            echo '<input type="number" name="grades[' . $student['id'] . ']" value="' . $existing['grade'] . '" min="0" max="100" step="0.01" class="w-20 px-2 py-1 border rounded text-center" placeholder="0-100" required ' . $disabled . '>';
                            echo '</div>';
                        }
                        echo '</div></div>';
                        
                        // Feedback Section
                        echo '<div class="bg-gray-50 p-4 rounded-lg">';
                        echo '<h3 class="font-medium mb-4">Student Feedback</h3>';
                        echo '<div class="space-y-3">';
                        foreach ($students as $student) {
                            $existing = $existing_data[$student['id']] ?? ['grade' => '', 'feedback' => ''];
                            echo '<div>';
                            echo '<label class="block text-sm font-medium mb-1">' . htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) . '</label>';
                            $disabled = $canModify ? '' : 'disabled';
                            echo '<textarea name="feedback[' . $student['id'] . ']" rows="2" class="w-full px-2 py-1 border rounded text-sm" placeholder="Enter feedback..." ' . $disabled . '>' . htmlspecialchars($existing['feedback']) . '</textarea>';
                            echo '</div>';
                        }
                        echo '</div></div></div>';
                        
                        // Single Submit Button
                        $btnDisabled = $canModify ? '' : 'disabled';
                        echo '<div class="mt-6 text-center">';
                        echo '<button type="submit" id="submitRecordsBtn" class="bg-blue-600 text-white px-8 py-3 rounded-lg hover:bg-blue-700 disabled:opacity-50 font-medium" ' . $btnDisabled . '>Submit Records</button>';
                        echo '</div></form>';
                        
                        echo '<script>';
                        echo 'document.addEventListener("DOMContentLoaded", function() {';
                        echo '  const form = document.getElementById("recordsForm");';
                        echo '  const btn = document.getElementById("submitRecordsBtn");';
                        echo '  if (form && btn) {';
                        echo '    form.addEventListener("submit", function() {';
                        echo '      btn.disabled = true;';
                        echo '      btn.textContent = "Submitting...";';
                        echo '    });';
                        echo '  }';
                        echo '});';
                        echo 'setTimeout(function() { const toast = document.getElementById("toast"); if(toast) toast.remove(); }, 3000);';
                        echo '</script>';
                        
                        // Show existing grades
                        $stmt = $db->prepare("
                            SELECT g.*, u.first_name, u.last_name
                            FROM grades g
                            JOIN users u ON g.student_id = u.id
                            WHERE g.subject_id = ? AND g.teacher_id = ?
                            ORDER BY u.last_name, g.graded_at DESC
                        ");
                        $stmt->execute([$selected_class_info['subject_id'], $_SESSION['user_id']]);
                        $existing_grades = $stmt->fetchAll();
                        
                        if ($existing_grades) {
                            echo '<div class="mt-8"><h3 class="text-lg font-medium mb-4">Recent Grades</h3>';
                            echo '<div class="overflow-x-auto"><table class="w-full text-sm">';
                            echo '<thead class="bg-gray-50"><tr><th class="px-4 py-2 text-left">Student</th><th class="px-4 py-2">Type</th><th class="px-4 py-2">Grade</th><th class="px-4 py-2">Quarter</th><th class="px-4 py-2">Date</th></tr></thead><tbody>';
                            foreach ($existing_grades as $grade) {
                                echo '<tr class="border-b">';
                                echo '<td class="px-4 py-2">' . htmlspecialchars($grade['first_name'] . ' ' . $grade['last_name']) . '</td>';
                                echo '<td class="px-4 py-2">' . $grade['grade_type'] . '</td>';
                                echo '<td class="px-4 py-2 font-medium">' . $grade['grade'] . '</td>';
                                echo '<td class="px-4 py-2">' . $grade['quarter'] . '</td>';
                                echo '<td class="px-4 py-2">' . date('M d, Y', strtotime($grade['graded_at'])) . '</td>';
                                echo '</tr>';
                            }
                            echo '</tbody></table></div></div>';
                        }
                    } elseif ($selected_class) {
                        echo '<p class="text-gray-600">No students found in this class.</p>';
                    }
                    echo '</div></div>';
                    break;
                    
                case 'my-quarter-package':
                    // Get all quarter packages
                    $quarter_packages = getAllQuarterPackages($_SESSION['user_id'], $db);
                    
                    $current_quarter = $_GET['quarter'] ?? '';
                    $status_filter = $_GET['status'] ?? '';
                    
                    // Filter packages
                    $filtered_packages = $quarter_packages;
                    if ($current_quarter) {
                        $filtered_packages = array_filter($filtered_packages, fn($p) => $p['quarter'] === $current_quarter);
                    }
                    if ($status_filter) {
                        $filtered_packages = array_filter($filtered_packages, fn($p) => $p['status'] === $status_filter);
                    }
                    
                    echo '<div class="bg-white rounded-lg shadow">';
                    echo '<div class="px-6 py-4 border-b">';
                    echo '<div class="flex items-center justify-between">';
                    echo '<h2 class="text-xl font-semibold">My Quarter Package</h2>';
                    echo '<div class="flex space-x-2">';
                    echo '<select onchange="window.location.href=\"?page=my-quarter-package&quarter=\" + this.value + \"&status=' . $status_filter . '\"" class="px-3 py-2 border rounded text-sm">';
                    echo '<option value="">All Quarters</option>';
                    foreach (['Q1', 'Q2', 'Q3', 'Q4'] as $q) {
                        $selected = ($q === $current_quarter) ? 'selected' : '';
                        echo '<option value="' . $q . '" ' . $selected . '>' . $q . '</option>';
                    }
                    echo '</select>';
                    echo '<select onchange="window.location.href=\"?page=my-quarter-package&quarter=' . $current_quarter . '&status=\" + this.value" class="px-3 py-2 border rounded text-sm">';
                    echo '<option value="">All Status</option>';
                    foreach (['Draft', 'Submitted', 'Adviser Approved', 'Returned', 'Approved', 'Released'] as $s) {
                        $selected = ($s === $status_filter) ? 'selected' : '';
                        echo '<option value="' . $s . '" ' . $selected . '>' . $s . '</option>';
                    }
                    echo '</select></div></div></div>';
                    
                    echo '<div class="p-6">';
                    
                    if ($filtered_packages) {
                        echo '<div class="overflow-x-auto">';
                        echo '<table class="w-full text-sm">';
                        echo '<thead class="bg-gray-50"><tr><th class="px-4 py-2 text-left">Section Name</th><th class="px-4 py-2 text-left">Subject Name</th><th class="px-4 py-2 text-center">Quarter</th><th class="px-4 py-2 text-center">Status</th><th class="px-4 py-2 text-center">Last Updated</th><th class="px-4 py-2 text-center">Actions</th></tr></thead>';
                        echo '<tbody>';
                        
                        foreach ($filtered_packages as $package) {
                            $statusColors = [
                                'Draft' => 'bg-gray-100 text-gray-800',
                                'Submitted' => 'bg-blue-100 text-blue-800',
                                'Adviser Approved' => 'bg-yellow-100 text-yellow-800',
                                'Returned' => 'bg-red-100 text-red-800',
                                'Approved' => 'bg-green-100 text-green-800',
                                'Released' => 'bg-purple-100 text-purple-800'
                            ];
                            $status_color = $statusColors[$package['status']] ?? 'bg-gray-100 text-gray-800';
                            
                            echo '<tr class="border-b">';
                            echo '<td class="px-4 py-2 font-medium">' . htmlspecialchars($package['section_name']) . '</td>';
                            echo '<td class="px-4 py-2">' . htmlspecialchars($package['subject_name']) . '</td>';
                            echo '<td class="px-4 py-2 text-center">' . $package['quarter'] . '</td>';
                            echo '<td class="px-4 py-2 text-center"><span class="px-2 py-1 rounded text-xs ' . $status_color . '">' . $package['status'] . '</span></td>';
                            echo '<td class="px-4 py-2 text-center">' . date('M d, Y', strtotime($package['updated_at'])) . '</td>';
                            echo '<td class="px-4 py-2 text-center">';
                            echo '<a href="?page=package-review&id=' . $package['id'] . '" class="bg-blue-600 text-white px-3 py-1 rounded text-xs hover:bg-blue-700">View Package</a>';
                            echo '</td></tr>';
                        }
                        echo '</tbody></table></div>';
                    } else {
                        echo '<div class="text-center py-8">';
                        echo '<i class="fas fa-box text-gray-400 text-4xl mb-4"></i>';
                        echo '<h3 class="text-lg font-medium text-gray-900 mb-2">No Quarter Packages</h3>';
                        echo '<p class="text-gray-600">Start by encoding grades to create quarter packages.</p>';
                        echo '<a href="?page=encode-records" class="mt-4 inline-block bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Encode Grades</a>';
                        echo '</div>';
                    }
                    echo '</div></div>';
                    break;
                    
                case 'notifications':
                    // Show for all teachers (including advisers) but filter by their subjects
                        // Get student feedback responses from View Records
                        try {
                            $stmt = $db->prepare("
                                SELECT sfr.*, g.grade, g.remarks as teacher_feedback,
                                       CONCAT(u.first_name, ' ', u.last_name) as student_name,
                                       subj.name as subject_name
                                FROM student_feedback_responses sfr
                                JOIN grades g ON sfr.grade_id = g.id
                                JOIN users u ON sfr.student_id = u.id
                                JOIN subjects subj ON g.subject_id = subj.id
                                WHERE g.teacher_id = ?
                                ORDER BY sfr.created_at DESC
                            ");
                            $stmt->execute([$_SESSION['user_id']]);
                            $feedback_responses = $stmt->fetchAll();
                        } catch (Exception $e) {
                            $feedback_responses = [];
                        }
                        
                        echo '<div class="bg-white rounded-lg shadow">';
                        echo '<div class="px-6 py-4 border-b"><h2 class="text-xl font-semibold">Student Feedback</h2></div>';
                        echo '<div class="p-6">';
                        
                        if ($feedback_responses) {
                            foreach ($feedback_responses as $response) {
                                echo '<div class="bg-blue-50 border rounded-lg p-4 mb-4">';
                                echo '<div class="flex justify-between items-start mb-2">';
                                echo '<div>';
                                echo '<h4 class="font-medium">' . htmlspecialchars($response['student_name']) . '</h4>';
                                echo '<p class="text-sm text-gray-600">' . htmlspecialchars($response['subject_name']) . ' - Grade: ' . $response['grade'] . '</p>';
                                echo '</div>';
                                echo '<span class="text-xs text-gray-500">' . date('M d, H:i', strtotime($response['created_at'])) . '</span>';
                                echo '</div>';
                                
                                echo '<div class="mb-3">';
                                echo '<p class="text-sm font-medium">Your Feedback:</p>';
                                echo '<p class="text-sm bg-gray-100 p-2 rounded">' . htmlspecialchars($response['teacher_feedback']) . '</p>';
                                echo '</div>';
                                
                                echo '<div>';
                                echo '<p class="text-sm font-medium">Student Response:</p>';
                                echo '<p class="text-sm">' . htmlspecialchars($response['response']) . '</p>';
                                echo '</div></div>';
                            }
                        } else {
                            echo '<p class="text-gray-600">No student feedback responses yet.</p>';
                        }
                        echo '</div></div>';

                    break;
                    
                case 'package-review':
                    $package_id = $_GET['id'] ?? null;
                    if (!$package_id) {
                        echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">Package not found.</div>';
                        break;
                    }
                    
                    // Handle package actions
                    if ($_POST['action'] ?? '' === 'save_draft') {
                        // Only update timestamp, keep status as Draft
                        $stmt = $db->prepare("UPDATE quarter_packages SET updated_at = NOW() WHERE id = ? AND teacher_id = ? AND status IN ('Draft', 'Returned')");
                        $stmt->execute([$package_id, $_SESSION['user_id']]);
                        echo '<div id="toast" class="fixed top-4 right-4 bg-blue-500 text-white px-6 py-3 rounded shadow-lg z-50">Draft saved successfully.</div>';
                    }
                    
                    if ($_POST['action'] ?? '' === 'submit_package') {
                        // Validate package completeness
                        $stmt = $db->prepare("
                            SELECT COUNT(DISTINCT g.student_id) as students_with_grades, COUNT(DISTINCT ce.student_id) as total_students
                            FROM quarter_packages qp
                            JOIN class_enrollments ce ON qp.section_id = ce.section_id AND ce.is_active = 1
                            LEFT JOIN grades g ON qp.id = g.quarter_package_id AND g.grade_type = 'FINAL'
                            WHERE qp.id = ? AND qp.teacher_id = ?
                        ");
                        $stmt->execute([$package_id, $_SESSION['user_id']]);
                        $validation = $stmt->fetch();
                        
                        if ($validation['students_with_grades'] >= $validation['total_students'] && $validation['total_students'] > 0) {
                            $stmt = $db->prepare("UPDATE quarter_packages SET status = 'Submitted', submitted_at = NOW(), updated_at = NOW() WHERE id = ? AND teacher_id = ?");
                            $stmt->execute([$package_id, $_SESSION['user_id']]);
                            echo '<div id="toast" class="fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded shadow-lg z-50">Package submitted to Adviser successfully.</div>';
                        } else {
                            echo '<div id="toast" class="fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded shadow-lg z-50">Cannot submit incomplete package.</div>';
                        }
                    }
                    
                    // Get package details
                    $stmt = $db->prepare("
                        SELECT qp.*, subj.name as subject_name, sec.name as section_name,
                               COUNT(DISTINCT ce.student_id) as total_students,
                               COUNT(DISTINCT g.student_id) as students_with_grades
                        FROM quarter_packages qp
                        JOIN subjects subj ON qp.subject_id = subj.id
                        JOIN sections sec ON qp.section_id = sec.id
                        LEFT JOIN class_enrollments ce ON sec.id = ce.section_id AND ce.is_active = 1
                        LEFT JOIN grades g ON qp.id = g.quarter_package_id AND g.grade_type = 'FINAL'
                        WHERE qp.id = ? AND qp.teacher_id = ?
                        GROUP BY qp.id
                    ");
                    $stmt->execute([$package_id, $_SESSION['user_id']]);
                    $package = $stmt->fetch();
                    
                    if (!$package) {
                        echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">Package not found or access denied.</div>';
                        break;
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
                    
                    // Get attendance
                    $stmt = $db->prepare("
                        SELECT a.*, u.first_name, u.last_name
                        FROM attendance a
                        JOIN users u ON a.student_id = u.id
                        WHERE a.section_id = ? AND a.quarter = ?
                        ORDER BY u.last_name, u.first_name, a.attendance_date
                    ");
                    $stmt->execute([$package['section_id'], $package['quarter']]);
                    $attendance = $stmt->fetchAll();
                    
                    echo '<div class="space-y-6">';
                    
                    // Return banner
                    if ($package['status'] === 'Returned') {
                        echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">';
                        echo '<strong>Returned</strong> – please revise and resubmit.';
                        if ($package['adviser_remarks']) {
                            echo '<br><strong>Adviser Remarks:</strong> ' . htmlspecialchars($package['adviser_remarks']);
                        }
                        if ($package['admin_remarks']) {
                            echo '<br><strong>Admin Remarks:</strong> ' . htmlspecialchars($package['admin_remarks']);
                        }
                        echo '</div>';
                    }
                    
                    // Package Summary
                    echo '<div class="bg-white rounded-lg shadow">';
                    echo '<div class="px-6 py-4 border-b">';
                    echo '<h2 class="text-xl font-semibold">Package Summary</h2>';
                    echo '<p class="text-gray-600">' . htmlspecialchars($package['subject_name'] . ' - ' . $package['section_name'] . ' (' . $package['quarter'] . ')') . '</p>';
                    echo '</div>';
                    
                    echo '<div class="p-6">';
                    echo '<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">';
                    echo '<div class="bg-blue-50 p-4 rounded">';
                    echo '<h4 class="font-medium">Grades Submitted</h4>';
                    echo '<p class="text-2xl font-bold text-blue-600">' . ($package['students_with_grades'] ?? 0) . '/' . ($package['total_students'] ?? 0) . '</p>';
                    echo '</div>';
                    echo '<div class="bg-green-50 p-4 rounded">';
                    echo '<h4 class="font-medium">Status</h4>';
                    echo '<p class="text-lg font-bold text-green-600">' . $package['status'] . '</p>';
                    echo '</div>';
                    echo '<div class="bg-yellow-50 p-4 rounded">';
                    echo '<h4 class="font-medium">Last Updated</h4>';
                    echo '<p class="text-sm font-medium">' . date('M d, Y H:i', strtotime($package['updated_at'])) . '</p>';
                    echo '</div></div>';
                    
                    // Final Grades Table
                    if ($grades) {
                        echo '<div class="mb-6">';
                        echo '<h3 class="text-lg font-medium mb-3">Final Grades</h3>';
                        echo '<div class="overflow-x-auto">';
                        echo '<table class="w-full text-sm border">';
                        echo '<thead class="bg-gray-50"><tr><th class="px-4 py-2 text-left border">Student</th><th class="px-4 py-2 text-center border">Grade</th><th class="px-4 py-2 text-left border">Remarks</th></tr></thead>';
                        echo '<tbody>';
                        foreach ($grades as $grade) {
                            $remarks = $grade['grade'] >= 75 ? 'Passed' : 'Failed';
                            echo '<tr><td class="px-4 py-2 border">' . htmlspecialchars($grade['first_name'] . ' ' . $grade['last_name']) . '</td>';
                            echo '<td class="px-4 py-2 text-center border font-medium">' . $grade['grade'] . '</td>';
                            echo '<td class="px-4 py-2 border"><span class="px-2 py-1 text-xs rounded ' . ($grade['grade'] >= 75 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800') . '">' . $remarks . '</span></td></tr>';
                        }
                        echo '</tbody></table></div></div>';
                    }
                    
                    // Attendance Summary
                    if ($attendance) {
                        $attendance_summary = [];
                        foreach ($attendance as $att) {
                            $student_name = $att['first_name'] . ' ' . $att['last_name'];
                            if (!isset($attendance_summary[$student_name])) {
                                $attendance_summary[$student_name] = ['PRESENT' => 0, 'ABSENT' => 0, 'LATE' => 0, 'EXCUSED' => 0];
                            }
                            $attendance_summary[$student_name][$att['status']]++;
                        }
                        
                        echo '<div class="mb-6">';
                        echo '<h3 class="text-lg font-medium mb-3">Attendance Summary</h3>';
                        echo '<div class="overflow-x-auto">';
                        echo '<table class="w-full text-sm border">';
                        echo '<thead class="bg-gray-50"><tr><th class="px-4 py-2 text-left border">Student</th><th class="px-4 py-2 text-center border">Present</th><th class="px-4 py-2 text-center border">Absent</th><th class="px-4 py-2 text-center border">Late</th><th class="px-4 py-2 text-center border">Excused</th></tr></thead>';
                        echo '<tbody>';
                        foreach ($attendance_summary as $student => $summary) {
                            echo '<tr><td class="px-4 py-2 border">' . htmlspecialchars($student) . '</td>';
                            echo '<td class="px-4 py-2 text-center border">' . $summary['PRESENT'] . '</td>';
                            echo '<td class="px-4 py-2 text-center border">' . $summary['ABSENT'] . '</td>';
                            echo '<td class="px-4 py-2 text-center border">' . $summary['LATE'] . '</td>';
                            echo '<td class="px-4 py-2 text-center border">' . $summary['EXCUSED'] . '</td></tr>';
                        }
                        echo '</tbody></table></div></div>';
                    }
                    
                    // Status Tracker
                    echo '<div class="mb-6">';
                    echo '<h3 class="text-lg font-medium mb-3">Status Tracker</h3>';
                    echo '<div class="bg-gray-50 p-4 rounded">';
                    
                    $workflow = ['Draft', 'Submitted', 'Adviser Approved', 'Approved', 'Released'];
                    $currentStatus = $package['status'];
                    $currentIndex = array_search($currentStatus, $workflow);
                    
                    echo '<div class="flex items-center justify-between">';
                    foreach ($workflow as $index => $status) {
                        $isActive = ($status === $currentStatus);
                        $isCompleted = ($index <= $currentIndex && $currentStatus !== 'Returned');
                        
                        $color = $isActive ? 'text-blue-600 bg-blue-100' : ($isCompleted ? 'text-green-600 bg-green-100' : 'text-gray-400 bg-gray-100');
                        
                        echo '<div class="flex flex-col items-center">';
                        echo '<div class="w-8 h-8 rounded-full ' . $color . ' flex items-center justify-center font-medium text-sm">' . ($index + 1) . '</div>';
                        echo '<span class="text-xs mt-1 text-center">' . $status . '</span>';
                        
                        // Show timestamp
                        if ($status === 'Submitted' && $package['submitted_at']) {
                            echo '<span class="text-xs text-gray-500">' . date('M d, H:i', strtotime($package['submitted_at'])) . '</span>';
                        } elseif ($status === 'Approved' && $package['approved_at']) {
                            echo '<span class="text-xs text-gray-500">' . date('M d, H:i', strtotime($package['approved_at'])) . '</span>';
                        } elseif ($status === 'Released' && $package['released_at']) {
                            echo '<span class="text-xs text-gray-500">' . date('M d, H:i', strtotime($package['released_at'])) . '</span>';
                        }
                        echo '</div>';
                        
                        if ($index < count($workflow) - 1) {
                            $lineColor = ($index < $currentIndex) ? 'border-green-400' : 'border-gray-300';
                            echo '<div class="flex-1 border-t-2 ' . $lineColor . ' mx-2"></div>';
                        }
                    }
                    echo '</div>';
                    
                    if ($package['status'] === 'Returned') {
                        echo '<div class="mt-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">';
                        echo '<i class="fas fa-exclamation-triangle mr-2"></i>';
                        echo 'Package returned by Adviser. See remarks above.';
                        echo '</div>';
                    }
                    
                    echo '</div></div>';
                    
                    // Actions
                    $canEdit = in_array($package['status'], ['Draft', 'Returned']);
                    if ($canEdit) {
                        echo '<div class="flex space-x-4">';
                        echo '<button onclick="saveDraft(' . $package['id'] . ')" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Save Draft</button>';
                        
                        echo '<button onclick="confirmSubmit()" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">Submit to Adviser</button>';
                        echo '<form id="submitForm" method="POST" style="display:none;">';
                        echo '<input type="hidden" name="action" value="submit_package">';
                        echo '</form>';
                        echo '</div>';
                    } else {
                        echo '<div class="bg-gray-100 p-4 rounded">';
                        echo '<p class="text-gray-600">Package is ' . strtolower($package['status']) . ' and cannot be modified.</p>';
                        echo '</div>';
                    }
                    
                    echo '</div></div></div>';
                    
                    echo '<script>';
                    echo 'function saveDraft(packageId) {';
                    echo '  const toast = document.createElement("div");';
                    echo '  toast.id = "toast";';
                    echo '  toast.className = "fixed top-4 right-4 bg-blue-500 text-white px-6 py-3 rounded shadow-lg z-50";';
                    echo '  toast.textContent = "Draft saved successfully.";';
                    echo '  document.body.appendChild(toast);';
                    echo '  setTimeout(() => toast.remove(), 3000);';
                    echo '}';
                    echo 'function confirmSubmit() {';
                    echo '  if (confirm("Are you sure you want to submit to Adviser? You will not be able to edit after submission.")) {';
                    echo '    document.getElementById("submitForm").submit();';
                    echo '  }';
                    echo '}';
                    echo 'setTimeout(() => { const toast = document.getElementById("toast"); if(toast) toast.remove(); }, 3000);';
                    echo '</script>';
                    break;
                    
                case 'reports':
                    // Handle report generation
                    if ($_POST['action'] ?? '' === 'generate_report') {
                        $report_type = $_POST['report_type'];
                        $class_id = $_POST['class_id'] ?? null;
                        $quarter = $_POST['quarter'] ?? null;
                        $student_name = $_POST['student_name'] ?? '';
                        $format = $_POST['format'] ?? 'csv';
                        
                        try {
                            switch($report_type) {
                                case 'attendance':
                                    if ($class_id) {
                                        $sql = "
                                            SELECT a.*, u.first_name, u.last_name, s.name as section_name
                                            FROM attendance a
                                            JOIN users u ON a.student_id = u.id
                                            JOIN sections s ON a.section_id = s.id
                                            JOIN teacher_loads tl ON s.id = tl.section_id
                                            WHERE tl.id = ? AND tl.teacher_id = ?
                                        ";
                                        $params = [$class_id, $_SESSION['user_id']];
                                        
                                        if ($quarter) {
                                            $sql .= " AND a.quarter = ?";
                                            $params[] = $quarter;
                                        }
                                        if ($student_name) {
                                            $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ?)";
                                            $params[] = "%$student_name%";
                                            $params[] = "%$student_name%";
                                        }
                                        $sql .= " ORDER BY a.attendance_date DESC, u.last_name";
                                        
                                        $stmt = $db->prepare($sql);
                                        $stmt->execute($params);
                                        $attendance_data = $stmt->fetchAll();
                                        
                                        if ($format === 'csv') {
                                            ob_end_clean();
                                            header('Content-Type: text/csv');
                                            header('Content-Disposition: attachment; filename="attendance_report_' . date('Y-m-d') . '.csv"');
                                            $output = fopen('php://output', 'w');
                                            fputcsv($output, ['Date', 'Student Name', 'Section', 'Status', 'Quarter', 'Remarks']);
                                            foreach ($attendance_data as $record) {
                                                fputcsv($output, [
                                                    $record['attendance_date'],
                                                    $record['first_name'] . ' ' . $record['last_name'],
                                                    $record['section_name'],
                                                    $record['status'],
                                                    $record['quarter'],
                                                    $record['remarks'] ?? ''
                                                ]);
                                            }
                                            fclose($output);
                                            exit;
                                        }
                                    }
                                    break;
                                case 'grades':
                                    if ($class_id) {
                                        $sql = "
                                            SELECT g.*, u.first_name, u.last_name, subj.name as subject_name, s.name as section_name
                                            FROM grades g
                                            JOIN users u ON g.student_id = u.id
                                            JOIN subjects subj ON g.subject_id = subj.id
                                            JOIN sections s ON g.section_id = s.id
                                            JOIN teacher_loads tl ON g.subject_id = tl.subject_id AND g.section_id = tl.section_id
                                            WHERE tl.id = ? AND g.teacher_id = ?
                                        ";
                                        $params = [$class_id, $_SESSION['user_id']];
                                        
                                        if ($quarter) {
                                            $sql .= " AND g.quarter = ?";
                                            $params[] = $quarter;
                                        }
                                        if ($student_name) {
                                            $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ?)";
                                            $params[] = "%$student_name%";
                                            $params[] = "%$student_name%";
                                        }
                                        $sql .= " ORDER BY u.last_name, g.quarter";
                                        
                                        $stmt = $db->prepare($sql);
                                        $stmt->execute($params);
                                        $grade_data = $stmt->fetchAll();
                                        
                                        if ($format === 'csv') {
                                            ob_end_clean();
                                            header('Content-Type: text/csv');
                                            header('Content-Disposition: attachment; filename="grades_report_' . date('Y-m-d') . '.csv"');
                                            $output = fopen('php://output', 'w');
                                            fputcsv($output, ['Student Name', 'Subject', 'Section', 'Grade Type', 'Grade', 'Quarter', 'Remarks']);
                                            foreach ($grade_data as $record) {
                                                fputcsv($output, [
                                                    $record['first_name'] . ' ' . $record['last_name'],
                                                    $record['subject_name'],
                                                    $record['section_name'],
                                                    $record['grade_type'],
                                                    $record['grade'],
                                                    $record['quarter'],
                                                    $record['remarks'] ?? ''
                                                ]);
                                            }
                                            fclose($output);
                                            exit;
                                        }
                                    }
                                    break;
                                case 'analytics':
                                    if ($class_id) {
                                        $stmt = $db->prepare("
                                            SELECT 
                                                u.first_name, u.last_name,
                                                AVG(CASE WHEN g.grade_type = 'FINAL' THEN g.grade END) as avg_grade,
                                                COUNT(CASE WHEN a.status = 'PRESENT' THEN 1 END) as present_count,
                                                COUNT(CASE WHEN a.status = 'ABSENT' THEN 1 END) as absent_count,
                                                COUNT(a.id) as total_days
                                            FROM users u
                                            JOIN class_enrollments ce ON u.id = ce.student_id
                                            JOIN teacher_loads tl ON ce.section_id = tl.section_id
                                            LEFT JOIN grades g ON u.id = g.student_id AND g.teacher_id = tl.teacher_id
                                            LEFT JOIN attendance a ON u.id = a.student_id AND a.section_id = tl.section_id
                                            WHERE tl.id = ? AND tl.teacher_id = ? AND ce.is_active = 1
                                            GROUP BY u.id
                                            ORDER BY u.last_name
                                        ");
                                        $stmt->execute([$class_id, $_SESSION['user_id']]);
                                        $analytics_data = $stmt->fetchAll();
                                        
                                        if ($format === 'csv') {
                                            ob_end_clean();
                                            header('Content-Type: text/csv');
                                            header('Content-Disposition: attachment; filename="student_analytics_' . date('Y-m-d') . '.csv"');
                                            $output = fopen('php://output', 'w');
                                            fputcsv($output, ['Student Name', 'Average Grade', 'Present Days', 'Absent Days', 'Total Days', 'Attendance Rate']);
                                            foreach ($analytics_data as $record) {
                                                $attendance_rate = $record['total_days'] > 0 ? ($record['present_count'] / $record['total_days']) * 100 : 0;
                                                fputcsv($output, [
                                                    $record['first_name'] . ' ' . $record['last_name'],
                                                    number_format($record['avg_grade'] ?? 0, 2),
                                                    $record['present_count'],
                                                    $record['absent_count'],
                                                    $record['total_days'],
                                                    number_format($attendance_rate, 1) . '%'
                                                ]);
                                            }
                                            fclose($output);
                                            exit;
                                        }
                                    }
                                    break;
                            }
                            echo '<div id="toast" class="fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded shadow-lg z-50">Report exported successfully.</div>';
                        } catch (Exception $e) {
                            echo '<div id="toast" class="fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded shadow-lg z-50">Unable to export report.</div>';
                        }
                    }
                    
                    // Get teacher's classes for report selection
                    $stmt = $db->prepare("
                        SELECT tl.*, subj.name as subject_name, sec.name as section_name
                        FROM teacher_loads tl
                        JOIN subjects subj ON tl.subject_id = subj.id
                        JOIN sections sec ON tl.section_id = sec.id
                        WHERE tl.teacher_id = ?
                    ");
                    $stmt->execute([$_SESSION['user_id']]);
                    $teacher_classes = $stmt->fetchAll();
                    
                    echo '<div class="bg-white rounded-lg shadow">';
                    echo '<div class="px-6 py-4 border-b"><h2 class="text-xl font-semibold">Teacher Reports</h2></div>';
                    echo '<div class="p-6">';
                    
                    if ($teacher_classes) {
                        echo '<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">';
                        
                        // Attendance Report
                        echo '<div class="border rounded-lg p-4">';
                        echo '<h3 class="font-medium mb-2">Attendance Summary</h3>';
                        echo '<p class="text-sm text-gray-600 mb-3">Generate attendance reports with filters</p>';
                        echo '<form method="POST" class="space-y-3">';
                        echo '<input type="hidden" name="action" value="generate_report">';
                        echo '<input type="hidden" name="report_type" value="attendance">';
                        echo '<select name="class_id" class="w-full px-3 py-2 border rounded text-sm" required>';
                        echo '<option value="">Select Section</option>';
                        foreach ($teacher_classes as $class) {
                            echo '<option value="' . $class['id'] . '">' . htmlspecialchars($class['subject_name'] . ' - ' . $class['section_name']) . '</option>';
                        }
                        echo '</select>';
                        echo '<select name="quarter" class="w-full px-3 py-2 border rounded text-sm">';
                        echo '<option value="">All Quarters</option>';
                        echo '<option value="Q1">Q1</option><option value="Q2">Q2</option><option value="Q3">Q3</option><option value="Q4">Q4</option>';
                        echo '</select>';
                        echo '<input type="text" name="student_name" placeholder="Student Name (optional)" class="w-full px-3 py-2 border rounded text-sm">';
                        echo '<select name="format" class="w-full px-3 py-2 border rounded text-sm">';
                        echo '<option value="csv">CSV Export</option>';
                        echo '</select>';
                        echo '<button type="submit" class="w-full bg-blue-600 text-white px-4 py-2 rounded text-sm hover:bg-blue-700">Generate Report</button>';
                        echo '</form></div>';
                        
                        // Grade Report
                        echo '<div class="border rounded-lg p-4">';
                        echo '<h3 class="font-medium mb-2">Grade Summary</h3>';
                        echo '<p class="text-sm text-gray-600 mb-3">Generate grade reports with filters</p>';
                        echo '<form method="POST" class="space-y-3">';
                        echo '<input type="hidden" name="action" value="generate_report">';
                        echo '<input type="hidden" name="report_type" value="grades">';
                        echo '<select name="class_id" class="w-full px-3 py-2 border rounded text-sm" required>';
                        echo '<option value="">Select Section</option>';
                        foreach ($teacher_classes as $class) {
                            echo '<option value="' . $class['id'] . '">' . htmlspecialchars($class['subject_name'] . ' - ' . $class['section_name']) . '</option>';
                        }
                        echo '</select>';
                        echo '<select name="quarter" class="w-full px-3 py-2 border rounded text-sm">';
                        echo '<option value="">All Quarters</option>';
                        echo '<option value="Q1">Q1</option><option value="Q2">Q2</option><option value="Q3">Q3</option><option value="Q4">Q4</option>';
                        echo '</select>';
                        echo '<input type="text" name="student_name" placeholder="Student Name (optional)" class="w-full px-3 py-2 border rounded text-sm">';
                        echo '<select name="format" class="w-full px-3 py-2 border rounded text-sm">';
                        echo '<option value="csv">CSV Export</option>';
                        echo '</select>';
                        echo '<button type="submit" class="w-full bg-green-600 text-white px-4 py-2 rounded text-sm hover:bg-green-700">Generate Report</button>';
                        echo '</form></div>';
                        
                        // Student Analytics
                        echo '<div class="border rounded-lg p-4">';
                        echo '<h3 class="font-medium mb-2">Student Analytics</h3>';
                        echo '<p class="text-sm text-gray-600 mb-3">Comprehensive student performance data</p>';
                        echo '<form method="POST" class="space-y-3">';
                        echo '<input type="hidden" name="action" value="generate_report">';
                        echo '<input type="hidden" name="report_type" value="analytics">';
                        echo '<select name="class_id" class="w-full px-3 py-2 border rounded text-sm" required>';
                        echo '<option value="">Select Section</option>';
                        foreach ($teacher_classes as $class) {
                            echo '<option value="' . $class['id'] . '">' . htmlspecialchars($class['subject_name'] . ' - ' . $class['section_name']) . '</option>';
                        }
                        echo '</select>';
                        echo '<input type="text" name="student_name" placeholder="Student Name (optional)" class="w-full px-3 py-2 border rounded text-sm">';
                        echo '<select name="format" class="w-full px-3 py-2 border rounded text-sm">';
                        echo '<option value="csv">CSV Export</option>';
                        echo '</select>';
                        echo '<button type="submit" class="w-full bg-purple-600 text-white px-4 py-2 rounded text-sm hover:bg-purple-700">Generate Report</button>';
                        echo '</form></div>';
                        
                        echo '</div>';
                        
                        echo '<script>';
                        echo 'setTimeout(function() { const toast = document.getElementById("toast"); if(toast) toast.remove(); }, 3000);';
                        echo '</script>';
                    } else {
                        echo '<p class="text-gray-600">No classes assigned. Contact administrator for class assignments.</p>';
                    }
                    echo '</div></div>';
                    break;
                    
                case 'settings':
                    // Handle password change
                    if ($_POST['action'] ?? '' === 'change_password') {
                        $current_password = $_POST['current_password'];
                        $new_password = $_POST['new_password'];
                        $confirm_password = $_POST['confirm_password'];
                        
                        if (empty($new_password) || strlen($new_password) < 8) {
                            echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">Password must be at least 8 characters long.</div>';
                        } elseif ($new_password !== $confirm_password) {
                            echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">New passwords do not match.</div>';
                        } else {
                            // Verify current password
                            $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
                            $stmt->execute([$_SESSION['user_id']]);
                            $user = $stmt->fetch();
                            
                            if (password_verify($current_password, $user['password'])) {
                                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                                $stmt = $db->prepare("UPDATE users SET password = ?, password_changed_at = NOW() WHERE id = ?");
                                $stmt->execute([$hashed_password, $_SESSION['user_id']]);
                                echo '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">Password changed successfully!</div>';
                            } else {
                                echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">Current password is incorrect.</div>';
                            }
                        }
                    }
                    
                    // Handle profile update
                    if ($_POST['action'] ?? '' === 'update_profile') {
                        $phone = $_POST['phone'] ?? '';
                        $address = $_POST['address'] ?? '';
                        
                        try {
                            $stmt = $db->prepare("
                                INSERT INTO teacher_profiles (user_id, phone, address)
                                VALUES (?, ?, ?)
                                ON DUPLICATE KEY UPDATE phone = VALUES(phone), address = VALUES(address)
                            ");
                            $stmt->execute([$_SESSION['user_id'], $phone, $address]);
                            echo '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">Profile updated successfully!</div>';
                        } catch (Exception $e) {
                            $db->exec("
                                CREATE TABLE IF NOT EXISTS teacher_profiles (
                                    user_id VARCHAR(36) PRIMARY KEY,
                                    phone VARCHAR(20),
                                    address TEXT,
                                    FOREIGN KEY (user_id) REFERENCES users(id)
                                )
                            ");
                            $stmt->execute([$_SESSION['user_id'], $phone, $address]);
                            echo '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">Profile updated successfully!</div>';
                        }
                    }
                    
                    // Get teacher profile
                    try {
                        $stmt = $db->prepare("SELECT * FROM teacher_profiles WHERE user_id = ?");
                        $stmt->execute([$_SESSION['user_id']]);
                        $profile = $stmt->fetch() ?: ['phone' => '', 'address' => ''];
                    } catch (Exception $e) {
                        // Create table if it doesn't exist
                        $db->exec("
                            CREATE TABLE IF NOT EXISTS teacher_profiles (
                                user_id VARCHAR(36) PRIMARY KEY,
                                phone VARCHAR(20),
                                address TEXT,
                                FOREIGN KEY (user_id) REFERENCES users(id)
                            )
                        ");
                        $profile = ['phone' => '', 'address' => ''];
                    }
                    
                    echo '<div class="space-y-6">';
                    
                    // Profile Information
                    echo '<div class="bg-white rounded-lg shadow">';
                    echo '<div class="px-6 py-4 border-b"><h2 class="text-xl font-semibold">Profile Information</h2></div>';
                    echo '<div class="p-6">';
                    echo '<form method="POST" class="space-y-4">';
                    echo '<input type="hidden" name="action" value="update_profile">';
                    echo '<div class="grid grid-cols-1 gap-4">';
                    echo '<div class="grid grid-cols-1 md:grid-cols-2 gap-4">';
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">Name</label>';
                    echo '<input type="text" value="' . htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']) . '" class="w-full px-3 py-2 border rounded-md bg-gray-50" readonly></div>';
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">Email</label>';
                    echo '<input type="email" value="' . htmlspecialchars($_SESSION['email']) . '" class="w-full px-3 py-2 border rounded-md bg-gray-50" readonly></div>';
                    echo '</div>';
                    echo '<div class="grid grid-cols-1 md:grid-cols-2 gap-4">';
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>';
                    echo '<input type="text" name="phone" value="' . htmlspecialchars($profile['phone']) . '" class="w-full px-3 py-2 border rounded-md" placeholder="Enter phone number"></div>';
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">Role</label>';
                    echo '<input type="text" value="' . $_SESSION['role'] . '" class="w-full px-3 py-2 border rounded-md bg-gray-50" readonly></div>';
                    echo '</div>';
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">Address</label>';
                    echo '<textarea name="address" class="w-full px-3 py-2 border rounded-md" rows="3" placeholder="Enter address">' . htmlspecialchars($profile['address']) . '</textarea></div>';
                    echo '</div>';
                    echo '<button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">Update Profile</button>';
                    echo '</form></div></div>';
                    
                    // Change Password
                    echo '<div class="bg-white rounded-lg shadow">';
                    echo '<div class="px-6 py-4 border-b"><h2 class="text-xl font-semibold">Change Password</h2></div>';
                    echo '<div class="p-6">';
                    echo '<form method="POST" class="space-y-4">';
                    echo '<input type="hidden" name="action" value="change_password">';
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">Current Password</label>';
                    echo '<input type="password" name="current_password" class="w-full px-3 py-2 border rounded-md" required></div>';
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">New Password</label>';
                    echo '<input type="password" name="new_password" class="w-full px-3 py-2 border rounded-md" required></div>';
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>';
                    echo '<input type="password" name="confirm_password" class="w-full px-3 py-2 border rounded-md" required></div>';
                    echo '<button type="submit" class="bg-red-600 text-white px-6 py-2 rounded hover:bg-red-700">Change Password</button>';
                    echo '</form></div></div></div>';
                    break;
                    
                case 'validate-records':
                    if ($isAdviser) {
                        // Handle package actions
                        if ($_POST['action'] ?? '' === 'return_package') {
                            $package_id = $_POST['package_id'] ?? '';
                            $remarks = $_POST['remarks'] ?? '';
                            
                            if ($package_id && $remarks) {
                                $stmt = $db->prepare("UPDATE quarter_packages SET status = 'Returned', adviser_remarks = ?, updated_at = NOW() WHERE id = ?");
                                if ($stmt->execute([$remarks, $package_id])) {
                                    echo '<div id="toast" class="fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded shadow-lg z-50">Package returned to teacher successfully.</div>';
                                }
                            }
                        }
                        
                    if ($_POST['action'] ?? '' === 'submit_to_admin') {
                        $package_id = $_POST['package_id'];
                        
                        // Check completeness
                        $stmt = $db->prepare("
                            SELECT COUNT(DISTINCT g.student_id) as grades_count, COUNT(DISTINCT ce.student_id) as total_students
                            FROM quarter_packages qp
                            JOIN class_enrollments ce ON qp.section_id = ce.section_id AND ce.is_active = 1
                            LEFT JOIN grades g ON qp.id = g.quarter_package_id AND g.grade_type = 'FINAL'
                            WHERE qp.id = ?
                        ");
                        $stmt->execute([$package_id]);
                        $validation = $stmt->fetch();
                        
                        if ($validation['grades_count'] >= $validation['total_students'] && $validation['total_students'] > 0) {
                            $stmt = $db->prepare("UPDATE quarter_packages SET status = 'Adviser Approved', adviser_approved_at = NOW(), updated_at = NOW() WHERE id = ?");
                            $stmt->execute([$package_id]);
                            echo '<div id="toast" class="fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded shadow-lg z-50">Package submitted to Admin successfully.</div>';
                        } else {
                            echo '<div id="toast" class="fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded shadow-lg z-50">Cannot submit incomplete package.</div>';
                        }

                        // Auto-hide toast after 3 seconds
                        echo '<script>
                            setTimeout(() => {
                                const toast = document.getElementById("toast");
                                if(toast) toast.style.display = "none";
                            }, 3000);
                        </script>';
                    }
                        
                        // Get adviser packages
                        $packages = getAdviserQuarterPackages($_SESSION['user_id'], $db);
                        
                        echo '<div class="bg-white rounded-lg shadow">';
                        echo '<div class="px-6 py-4 border-b"><h2 class="text-xl font-semibold">Validate Teacher Records</h2></div>';
                        echo '<div class="p-6">';
                        
                        if ($packages) {
                            echo '<div class="overflow-x-auto">';
                            echo '<table class="w-full text-sm">';
                            echo '<thead class="bg-gray-50"><tr><th class="px-4 py-2 text-left">Teacher</th><th class="px-4 py-2 text-left">Section/Subject</th><th class="px-4 py-2 text-center">Quarter</th><th class="px-4 py-2 text-center">Status</th><th class="px-4 py-2 text-center">Last Updated</th><th class="px-4 py-2 text-center">Actions</th></tr></thead>';
                            echo '<tbody>';
                            
                            foreach ($packages as $package) {
                                $statusColors = [
                                    'Submitted' => 'bg-blue-100 text-blue-800',
                                    'Adviser Approved' => 'bg-green-100 text-green-800',
                                    'Returned' => 'bg-red-100 text-red-800'
                                ];
                                $statusColor = $statusColors[$package['status']] ?? 'bg-gray-100 text-gray-800';
                                
                                echo '<tr class="border-b">';
                                echo '<td class="px-4 py-2 font-medium">' . htmlspecialchars($package['teacher_name']) . '</td>';
                                echo '<td class="px-4 py-2">' . htmlspecialchars($package['section_name'] . ' - ' . $package['subject_name']) . '</td>';
                                echo '<td class="px-4 py-2 text-center">' . $package['quarter'] . '</td>';
                                echo '<td class="px-4 py-2 text-center"><span class="px-2 py-1 rounded text-xs ' . $statusColor . '">' . $package['status'] . '</span></td>';
                                echo '<td class="px-4 py-2 text-center">' . date('M d, Y', strtotime($package['updated_at'])) . '</td>';
                                echo '<td class="px-4 py-2 text-center">';
                                echo '<a href="?page=package-review&id=' . $package['id'] . '" class="bg-blue-600 text-white px-2 py-1 rounded text-xs hover:bg-blue-700 mr-1">View</a>';
                                
                                if ($package['status'] === 'Submitted') {
                                    // Return button (calls JavaScript function)
                                    echo '<button onclick="returnPackage(\'' . $package['id'] . '\')" class="bg-red-600 text-white px-2 py-1 rounded text-xs hover:bg-red-700 mr-1">Return</button>';
                                
                                    // Submit to Admin form
                                    // 1. The form uses POST
                                    // 2. Hidden inputs send the package ID and action
                                    // 3. Confirmation popup before submitting
                                    echo '<form method="POST" action="?page=adviser_panel" class="inline" onsubmit="return confirm(\'Submit package to Admin?\');">';
                                    echo '<input type="hidden" name="action" value="submit_to_admin">';
                                    echo '<input type="hidden" name="package_id" value="' . htmlspecialchars($package['id']) . '">';
                                    echo '<button type="submit" class="bg-green-600 text-white px-2 py-1 rounded text-xs hover:bg-green-700">Submit to Admin</button>';
                                    echo '</form>';
                                }
                                                                echo '</td></tr>';
                            }
                            echo '</tbody></table></div>';
                        } else {
                            echo '<p class="text-gray-600">No packages submitted for review.</p>';
                        }
                        
                        echo '</div></div>';
                        
                        // Return Modal
                        echo '<div id="returnModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 z-50">';
                        echo '<div class="flex items-center justify-center min-h-screen p-4">';
                        echo '<div class="bg-white rounded-lg max-w-md w-full p-6">';
                        echo '<h3 class="text-lg font-medium mb-4">Return to Teacher</h3>';
                        echo '<form method="POST">';
                        echo '<input type="hidden" name="action" value="return_package">';
                        echo '<input type="hidden" name="package_id" id="returnPackageId">';
                        echo '<div class="mb-4">';
                        echo '<label class="block text-sm font-medium text-gray-700 mb-2">Remarks for Correction</label>';
                        echo '<textarea name="remarks" rows="4" class="w-full px-3 py-2 border rounded" placeholder="Enter specific corrections needed..." required></textarea>';
                        echo '</div>';
                        echo '<div class="flex space-x-3">';
                        echo '<button type="submit" class="flex-1 bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">Return</button>';
                        echo '<button type="button" onclick="closeReturnModal()" class="flex-1 bg-gray-300 text-gray-700 px-4 py-2 rounded hover:bg-gray-400">Cancel</button>';
                        echo '</div></form></div></div></div>';
                        
                        echo '<script>';
                        echo 'function returnPackage(id) { document.getElementById("returnPackageId").value = id; document.getElementById("returnModal").classList.remove("hidden"); }';
                        echo 'function closeReturnModal() { document.getElementById("returnModal").classList.add("hidden"); }';
                        echo 'function submitToAdmin(id) { if(confirm("Submit package to Admin?")) { const form = document.createElement("form"); form.method = "POST"; form.innerHTML = `<input name="action" value="submit_to_admin"><input name="package_id" value="${id}">`; document.body.appendChild(form); form.submit(); } }';
                        echo 'setTimeout(() => { const toast = document.getElementById("toast"); if(toast) toast.remove(); }, 3000);';
                        echo '</script>';
                    } else {
                        echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">Access denied. You are not an adviser.</div>';
                    }
                    break;
                    
                case 'adviser-class-list':
                    if ($isAdviser) {
                        renderAdviserClassList($db, $_SESSION['user_id']);
                        renderAdviserScripts();
                    } else {
                        echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">Access denied. You are not an adviser.</div>';
                    }
                    break;
                    

                    
                case 'account-settings':
                    echo '<div class="bg-white rounded-lg shadow">';
                    echo '<div class="px-6 py-4 border-b"><h2 class="text-xl font-semibold">Account Settings</h2></div>';
                    echo '<div class="p-6">';
                    echo '<div class="space-y-4">';
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">Name</label>';
                    echo '<input type="text" value="' . htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']) . '" class="w-full px-3 py-2 border rounded-md bg-gray-50" readonly></div>';
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">Email</label>';
                    echo '<input type="email" value="' . htmlspecialchars($_SESSION['email']) . '" class="w-full px-3 py-2 border rounded-md bg-gray-50" readonly></div>';
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">Role</label>';
                    echo '<input type="text" value="' . $_SESSION['role'] . '" class="w-full px-3 py-2 border rounded-md bg-gray-50" readonly></div>';
                    echo '</div></div></div>';
                    break;
                    
                default:
                    ?>
            <!-- Teacher Dashboard Overview -->
            <?php
            // Get teacher's assigned classes
            $stmt = $db->prepare("
                SELECT tl.*, 
                       subj.name as subject_name, subj.subject_code,
                       sec.name as section_name, sec.grade_level,
                       COUNT(ce.student_id) as student_count
                FROM teacher_loads tl
                JOIN subjects subj ON tl.subject_id = subj.id
                JOIN sections sec ON tl.section_id = sec.id
                LEFT JOIN class_enrollments ce ON sec.id = ce.section_id AND ce.is_active = 1
                WHERE tl.teacher_id = ?
                GROUP BY tl.id
                ORDER BY subj.name, sec.name
            ");
            $stmt->execute([$_SESSION['user_id']]);
            $teacher_classes = $stmt->fetchAll();
            
            $total_classes = count($teacher_classes);
            $total_students = array_sum(array_column($teacher_classes, 'student_count'));
            ?>
            <div class="space-y-6">
                <div class="bg-white rounded-lg shadow p-6">
                    <h2 class="text-2xl font-bold text-gray-900 mb-4">Welcome, <?php echo htmlspecialchars($_SESSION['first_name']); ?>!</h2>
                    <p class="text-gray-600 mb-6">Manage your classes, track attendance, and encode student records.</p>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="bg-blue-50 p-4 rounded-lg">
                            <div class="flex items-center">
                                <i class="fas fa-chalkboard text-blue-600 text-2xl mr-3"></i>
                                <div>
                                    <p class="text-sm text-gray-600">My Classes</p>
                                    <p class="text-xl font-semibold text-gray-900"><?php echo $total_classes; ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-green-50 p-4 rounded-lg">
                            <div class="flex items-center">
                                <i class="fas fa-users text-green-600 text-2xl mr-3"></i>
                                <div>
                                    <p class="text-sm text-gray-600">Total Students</p>
                                    <p class="text-xl font-semibold text-gray-900"><?php echo $total_students; ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-yellow-50 p-4 rounded-lg">
                            <div class="flex items-center">
                                <i class="fas fa-calendar-check text-yellow-600 text-2xl mr-3"></i>
                                <div>
                                    <p class="text-sm text-gray-600">Today's Date</p>
                                    <p class="text-xl font-semibold text-gray-900"><?php echo date('M d'); ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="bg-purple-50 p-4 rounded-lg">
                            <div class="flex items-center">
                                <i class="fas fa-star text-purple-600 text-2xl mr-3"></i>
                                <div>
                                    <p class="text-sm text-gray-600">Active Quarter</p>
                                    <p class="text-xl font-semibold text-gray-900">Q1</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- My Classes -->
                <div class="bg-white rounded-lg shadow">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">My Classes</h3>
                    </div>
                    <div class="p-6">
                        <?php if ($teacher_classes): ?>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                <?php foreach ($teacher_classes as $class): ?>
                                <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition">
                                    <div class="flex items-start justify-between mb-3">
                                        <div>
                                            <h4 class="font-medium text-gray-900"><?php echo htmlspecialchars($class['subject_name']); ?></h4>
                                            <p class="text-sm text-gray-600"><?php echo htmlspecialchars($class['subject_code']); ?></p>
                                        </div>
                                        <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                                            <?php echo htmlspecialchars($class['section_name']); ?>
                                        </span>
                                    </div>
                                    <div class="space-y-2">
                                        <div class="flex justify-between text-sm">
                                            <span class="text-gray-600">Grade Level:</span>
                                            <span class="font-medium">Grade <?php echo $class['grade_level']; ?></span>
                                        </div>
                                        <div class="flex justify-between text-sm">
                                            <span class="text-gray-600">Students:</span>
                                            <span class="font-medium"><?php echo $class['student_count']; ?></span>
                                        </div>
                                    </div>
                                    <div class="mt-4 flex space-x-2">
                                        <button class="flex-1 text-xs bg-blue-600 text-white px-3 py-2 rounded hover:bg-blue-700" disabled>
                                            Attendance
                                        </button>
                                        <button class="flex-1 text-xs bg-green-600 text-white px-3 py-2 rounded hover:bg-green-700" disabled>
                                            Grades
                                        </button>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-8">
                                <i class="fas fa-chalkboard text-gray-400 text-4xl mb-4"></i>
                                <h3 class="text-lg font-medium text-gray-900 mb-2">No Classes Assigned</h3>
                                <p class="text-gray-600">You don't have any classes assigned yet. Contact your administrator to get class assignments.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
                    <?php
                    break;
            }
            ?>
        </main>
    </div>
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/mobile-responsive.css" rel="stylesheet">
    <script src="assets/js/mobile-responsive.js"></script>
</body>
</html>