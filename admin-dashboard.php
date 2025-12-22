<?php
ob_start();
session_start();

require_once 'auth/session-timeout.php';
require_once 'auth/admin-guard.php';
require_once 'config/db-infinity.php';
require_once 'auth/security.php';

// Security checks
checkAdminAccess();
checkSessionTimeout(30); // 30 minute timeout

$db = getDB();
$csrf_token = generateCSRFToken();

// Get dashboard stats
$stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE role = 'STUDENT'");
$totalStudents = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE role = 'TEACHER'");
$totalTeachers = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM sections");
$totalSections = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM subjects");
$totalSubjects = $stmt->fetch()['total'];

// Get current page from URL parameter
$currentPage = $_GET['page'] ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Academia de San Martin</title>
    <link rel="icon" href="assets/images/logoadsm.jpg">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .sidebar { width: 288px; }
        .main-content { margin-left: 288px; }
        .animate-fade-in { animation: fadeIn 0.6s ease-in-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .nav-item.active { background-color: #f3f4f6; border-right: 4px solid #3b82f6; }



        /* Toast animations */
        #toast {
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        /* Shake animation */
        @keyframes shake {
          0% { transform: translateX(0); }
          20% { transform: translateX(-4px); }
          40% { transform: translateX(4px); }
          60% { transform: translateX(-4px); }
          80% { transform: translateX(4px); }
          100% { transform: translateX(0); }
        }

        .shake {
          animation: shake 0.3s;
        }

        .input-invalid {
          border-color: #f87171 !important; /* red-400 */
        }

        .input-valid {
          border-color: #34d399 !important; /* green-400 */
        }
    </style>
    <script>
        function toggleDropdown() {
            const dropdown = document.getElementById('userDropdown');
            dropdown.classList.toggle('hidden');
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
            <!-- Management Section -->
            <div class="px-4 mb-4">
                <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Management</h3>
                <div class="space-y-1">
                    <a href="?page=manage-users-reusable" class="nav-item flex items-center px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'manage-users-reusable' ? 'active' : ''; ?>">
                        <i class="fas fa-users w-5 mr-3"></i>
                        Manage Users
                    </a>
                    <a href="?page=manage-sections" class="nav-item flex items-center px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'manage-sections' ? 'active' : ''; ?>">
                        <i class="fas fa-list w-5 mr-3"></i>
                        Manage Sections
                    </a>
                    <a href="?page=manage-subjects" class="nav-item flex items-center px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'manage-subjects' ? 'active' : ''; ?>">
                        <i class="fas fa-book w-5 mr-3"></i>
                        Manage Subjects
                    </a>
                    <a href="?page=manage-class-list" class="nav-item flex items-center px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'manage-class-list' ? 'active' : ''; ?>">
                        <i class="fas fa-chalkboard w-5 mr-3"></i>
                        Manage Class List
                    </a>
                </div>
            </div>

            <!-- Academic Monitoring Section -->
            <div class="px-4 mb-4">
                <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Academic Monitoring</h3>
                <div class="space-y-1">
                    <a href="?page=teacher-loads" class="nav-item flex items-center px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'teacher-loads' ? 'active' : ''; ?>">
                        <i class="fas fa-briefcase w-5 mr-3"></i>
                        Teacher Loads
                    </a>
                    <a href="?page=monitor-records" class="nav-item flex items-center px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'monitor-records' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-bar w-5 mr-3"></i>
                        Monitor Records
                    </a>
                    <a href="?page=records-approval" class="nav-item flex items-center px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'records-approval' ? 'active' : ''; ?>">
                        <i class="fas fa-check-circle w-5 mr-3"></i>
                        Records Approval
                    </a>
                </div>
            </div>

            <!-- Communication Section -->
            <div class="px-4 mb-4">
                <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Communication</h3>
                <div class="space-y-1">
                    <a href="sms-interface.php" class="nav-item flex items-center px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100">
                        <i class="fas fa-sms w-5 mr-3"></i>
                        Send SMS
                    </a>
                </div>
            </div>

            <!-- Reports and Settings Section -->
            <div class="px-4 mb-4">
                <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Reports and Settings</h3>
                <div class="space-y-1">
                    <a href="?page=reports" class="nav-item flex items-center px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'reports' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-line w-5 mr-3"></i>
                        Reports
                    </a>
                    <a href="?page=settings" class="nav-item flex items-center px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'settings' ? 'active' : ''; ?>">
                        <i class="fas fa-cog w-5 mr-3"></i>
                        Settings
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
                            case 'manage-users-reusable': echo 'Manage Users'; break;
                            case 'manage-sections': echo 'Manage Sections'; break;
                            case 'manage-subjects': echo 'Manage Subjects'; break;
                            case 'manage-class-list': echo 'Manage Class List'; break;
                            case 'teacher-loads': echo 'Teacher Loads'; break;
                            case 'monitor-records': echo 'Monitor Records'; break;
                            case 'records-approval': echo 'Records Approval'; break;
                            case 'reports': echo 'Reports'; break;
                            case 'settings': echo 'Settings'; break;
                            default: echo 'Dashboard Overview';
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
                            <a href="#" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Account Settings</a>
                            <a href="terms-privacy.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Terms & Privacy</a>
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
                case 'manage-users-reusable':
                    include 'admin/pages/manage-users.php';
                    break;
                case 'manage-sections':
                    include 'admin/pages/manage-sections.php';
                    break;
                case 'manage-subjects':
                    include 'admin/pages/manage-subjects.php';
                    break;
                case 'manage-class-list':
                    include 'admin/pages/manage-class-list.php';
                    break;
                case 'teacher-loads':
                    include 'admin/pages/teacher-loads.php';
                    break;
                case 'monitor-records':
                    include 'admin/pages/monitor-records.php';
                    break;
                case 'records-approval':
                    include 'admin/pages/records-approval.php';
                    break;
                case 'reports':
                    include 'admin/pages/reports.php';
                    break;
                case 'settings':
                    include 'admin/pages/settings.php';
                    break;
                default:
                    ?>
            <!-- Stats Cards -->
            <div class="flex flex-col gap-4 py-4 md:gap-6 md:py-6">
                <div class="px-4 lg:px-6">
                    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                        <div class="rounded-lg border bg-white text-gray-900 shadow-sm">
                            <div class="flex flex-col space-y-1.5 p-6">
                                <div class="flex items-center justify-between space-y-0 pb-2">
                                    <h3 class="tracking-tight text-sm font-medium">Total Students</h3>
                                    <i class="fas fa-user-graduate h-4 w-4 text-gray-600"></i>
                                </div>
                                <div>
                                    <div class="text-2xl font-bold"><?php echo $totalStudents; ?></div>
                                    <p class="text-xs text-gray-600">+2.1% from last month</p>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-lg border bg-white text-gray-900 shadow-sm">
                            <div class="flex flex-col space-y-1.5 p-6">
                                <div class="flex items-center justify-between space-y-0 pb-2">
                                    <h3 class="tracking-tight text-sm font-medium">Total Teachers</h3>
                                    <i class="fas fa-chalkboard-teacher h-4 w-4 text-gray-600"></i>
                                </div>
                                <div>
                                    <div class="text-2xl font-bold"><?php echo $totalTeachers; ?></div>
                                    <p class="text-xs text-gray-600">+1 new this month</p>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-lg border bg-white text-gray-900 shadow-sm">
                            <div class="flex flex-col space-y-1.5 p-6">
                                <div class="flex items-center justify-between space-y-0 pb-2">
                                    <h3 class="tracking-tight text-sm font-medium">Total Sections</h3>
                                    <i class="fas fa-school h-4 w-4 text-gray-600"></i>
                                </div>
                                <div>
                                    <div class="text-2xl font-bold"><?php echo $totalSections; ?></div>
                                    <p class="text-xs text-gray-600">Across all grade levels</p>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-lg border bg-white text-gray-900 shadow-sm">
                            <div class="flex flex-col space-y-1.5 p-6">
                                <div class="flex items-center justify-between space-y-0 pb-2">
                                    <h3 class="tracking-tight text-sm font-medium">Total Subjects</h3>
                                    <i class="fas fa-book h-4 w-4 text-gray-600"></i>
                                </div>
                                <div>
                                    <div class="text-2xl font-bold"><?php echo $totalSubjects; ?></div>
                                    <p class="text-xs text-gray-600">Active curriculum</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Overview Tables Section -->
                <div class="px-4 lg:px-6 space-y-6">
                    <!-- Subjects Overview -->
                    <div class="rounded-lg border bg-white text-gray-900 shadow-sm w-full">
                        <div class="flex flex-col space-y-1.5 p-6">
                            <h3 class="text-2xl font-semibold leading-none tracking-tight flex items-center gap-2">
                                <i class="fas fa-book h-5 w-5"></i>
                                Overview of Subjects
                            </h3>
                            <p class="text-sm text-gray-600">Current subject assignments and coverage</p>
                        </div>
                        <div class="p-6 pt-0">
                            <div class="rounded-md border">
                                <table class="w-full caption-bottom text-sm">
                                    <thead class="[&_tr]:border-b">
                                        <tr class="border-b transition-colors hover:bg-gray-50/50">
                                            <th class="h-12 px-4 text-left align-middle font-medium text-gray-600">Subject</th>
                                            <th class="h-12 px-4 text-left align-middle font-medium text-gray-600">Grade</th>
                                            <th class="h-12 px-4 text-left align-middle font-medium text-gray-600">Teacher</th>
                                            <th class="h-12 px-4 text-left align-middle font-medium text-gray-600">Sections</th>
                                            <th class="h-12 px-4 text-left align-middle font-medium text-gray-600">Students</th>
                                        </tr>
                                    </thead>
                                    <tbody class="[&_tr:last-child]:border-0">
                                        <?php
                                        $stmt = $db->query("SELECT s.*,
                                                          CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
                                                          COUNT(DISTINCT sec.id) as section_count,
                                                          COUNT(DISTINCT ce.student_id) as student_count
                                                          FROM subjects s
                                                          LEFT JOIN teacher_loads tl ON s.id = tl.subject_id
                                                          LEFT JOIN users u ON tl.teacher_id = u.id
                                                          LEFT JOIN sections sec ON tl.section_id = sec.id
                                                          LEFT JOIN class_enrollments ce ON sec.id = ce.section_id AND ce.is_active = 1
                                                          GROUP BY s.id
                                                          ORDER BY s.name");
                                        while ($subject = $stmt->fetch()) {
                                            echo "<tr class='border-b transition-colors hover:bg-gray-50/50'>";
                                            echo "<td class='p-4 align-middle font-medium'>{$subject['name']}</td>";
                                            echo "<td class='p-4 align-middle'><span class='inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold'>Grade 7</span></td>";
                                            echo "<td class='p-4 align-middle'>" . ($subject['teacher_name'] ?: 'No Teacher') . "</td>";
                                            echo "<td class='p-4 align-middle'>{$subject['section_count']}</td>";
                                            echo "<td class='p-4 align-middle'>{$subject['student_count']}</td>";
                                            echo "</tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Sections Overview -->
                    <div class="rounded-lg border bg-white text-gray-900 shadow-sm w-full">
                        <div class="flex flex-col space-y-1.5 p-6">
                            <h3 class="text-2xl font-semibold leading-none tracking-tight flex items-center gap-2">
                                <i class="fas fa-users h-5 w-5"></i>
                                Overview of Sections
                            </h3>
                            <p class="text-sm text-gray-600">Section details and student distribution</p>
                        </div>
                        <div class="p-6 pt-0">
                            <div class="rounded-md border">
                                <table class="w-full caption-bottom text-sm">
                                    <thead class="[&_tr]:border-b">
                                        <tr class="border-b transition-colors hover:bg-gray-50/50">
                                            <th class="h-12 px-4 text-left align-middle font-medium text-gray-600">Section</th>
                                            <th class="h-12 px-4 text-left align-middle font-medium text-gray-600">Adviser</th>
                                            <th class="h-12 px-4 text-left align-middle font-medium text-gray-600">Students</th>
                                            <th class="h-12 px-4 text-left align-middle font-medium text-gray-600">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="[&_tr:last-child]:border-0">
                                        <?php
                                        $stmt = $db->query("SELECT s.*,
                                                          CONCAT(u.first_name, ' ', u.last_name) as adviser_name,
                                                          COUNT(ce.student_id) as student_count
                                                          FROM sections s
                                                          LEFT JOIN users u ON s.adviser_id = u.id
                                                          LEFT JOIN class_enrollments ce ON s.id = ce.section_id AND ce.is_active = 1
                                                          GROUP BY s.id
                                                          ORDER BY s.name");
                                        while ($section = $stmt->fetch()) {
                                            echo "<tr class='border-b transition-colors hover:bg-gray-50/50'>";
                                            echo "<td class='p-4 align-middle font-medium'><span class='inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold'>{$section['name']}</span></td>";
                                            echo "<td class='p-4 align-middle'>" . ($section['adviser_name'] ?: 'No Adviser') . "</td>";
                                            echo "<td class='p-4 align-middle'>{$section['student_count']}</td>";
                                            echo "<td class='p-4 align-middle'><span class='inline-flex items-center rounded-full bg-green-50 px-2.5 py-0.5 text-xs font-medium text-green-700'>ACTIVE</span></td>";
                                            echo "</tr>";
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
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
    <script src="assets/js/mobile-responsive-all.js"></script>
</body>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Select all inputs with confirmation keywords
    const confirmInputs = document.querySelectorAll('input[data-confirm-keyword]');

    confirmInputs.forEach(input => {
        const keyword = input.dataset.confirmKeyword;
        const form = input.closest('form');

        if (!form) return;

        form.addEventListener('submit', e => {
            if (input.value !== keyword) {
                e.preventDefault(); // stop submission

                // Remove shake to allow retrigger
                input.classList.remove('shake');
                void input.offsetWidth; // force reflow
                input.classList.add('shake', 'input-invalid');

                // Optional: clear after a few seconds
                setTimeout(() => {
                    input.classList.remove('shake');
                }, 500);
            } else {
                // If correct, ensure border is normal
                input.classList.remove('input-invalid');
            }
        });

        // Optional: live typing green border if correct
        input.addEventListener('input', () => {
            if (input.value === keyword) {
                input.classList.remove('input-invalid', 'shake');
                input.classList.add('input-valid');
            } else {
                input.classList.remove('input-valid');
            }
        });
    });
});


</script>
</html>
