<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'STUDENT') {
    header('Location: login.php');
    exit();
}

$db = getDB();
$currentPage = $_GET['page'] ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Academia de San Martin</title>
    <link rel="icon" href="assets/images/logoadsm.jpg">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        function toggleDropdown() {
            const dropdown = document.getElementById('userDropdown');
            dropdown.classList.toggle('hidden');
        }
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
            <!-- Student Dashboard Section -->
            <div class="px-4 mb-4">
                <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-2">Student Dashboard</h3>
                <div class="space-y-1">
                    <a href="?page=dashboard" class="nav-item flex items-center px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'dashboard' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-bar w-5 mr-3"></i>
                        <span>Dashboard Overview</span>
                    </a>
                    <a href="?page=view-records" class="nav-item flex items-center px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'view-records' ? 'active' : ''; ?>">
                        <i class="fas fa-file-alt w-5 mr-3"></i>
                        <span>View Records</span>
                    </a>

                    <a href="?page=notifications" class="nav-item flex items-center px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'notifications' ? 'active' : ''; ?>">
                        <i class="fas fa-bell w-5 mr-3"></i>
                        <span>Notifications</span>
                    </a>
                    <a href="?page=settings" class="nav-item flex items-center px-3 py-2 text-sm text-gray-700 rounded-md hover:bg-gray-100 <?php echo $currentPage === 'settings' ? 'active' : ''; ?>">
                        <i class="fas fa-cog w-5 mr-3"></i>
                        <span>Settings</span>
                    </a>
                </div>
            </div>
        </nav>
        
        <!-- Logout -->
        <div class="absolute bottom-0 w-full p-4 border-t">
            <a href="logout.php" class="flex items-center px-3 py-2 text-sm text-red-600 hover:bg-red-50 rounded-md">
                <i class="fas fa-sign-out-alt w-5 mr-3"></i>
                Logout
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Mobile Menu Button -->
        <button id="mobileMenuBtn" class="md:hidden fixed top-4 left-4 z-50 bg-blue-600 text-white p-2 rounded">
            <i class="fas fa-bars"></i>
        </button>
        
        <!-- Header -->
        <header class="bg-white shadow-sm border-b h-16">
            <div class="flex items-center justify-between px-6 h-full">
                <div>
                    <h1 class="text-xl font-semibold text-gray-900">
                        <?php 
                        switch($currentPage) {
                            case 'view-records': echo 'View Records'; break;
                            case 'notifications': echo 'Notifications'; break;
                            case 'settings': echo 'Settings'; break;
                            default: echo 'Student Dashboard Overview';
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
                            <a href="?page=settings" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Account Settings</a>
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
                case 'settings':
                    // Handle parent contact update
                    if ($_POST['action'] ?? '' === 'update_parent_contact') {
                        $parent_name = $_POST['parent_name'] ?? '';
                        $parent_phone = $_POST['parent_phone'] ?? '';
                        $parent_email = $_POST['parent_email'] ?? '';
                        
                        try {
                            // Add columns if they don't exist
                            try {
                                $db->exec("ALTER TABLE users ADD COLUMN parent_name VARCHAR(255)");
                            } catch (Exception $e) {}
                            try {
                                $db->exec("ALTER TABLE users ADD COLUMN parent_email VARCHAR(255)");
                            } catch (Exception $e) {}
                            
                            $stmt = $db->prepare("UPDATE users SET parent_name = ?, parent_phone = ?, parent_email = ? WHERE id = ?");
                            $stmt->execute([$parent_name, $parent_phone, $parent_email, $_SESSION['user_id']]);
                            echo '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">Parent contact updated successfully!</div>';
                        } catch (Exception $e) {
                            echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">Error updating parent contact.</div>';
                        }
                    }
                    
                    // Get current user data
                    try {
                        $stmt = $db->prepare("SELECT parent_name, parent_phone, parent_email FROM users WHERE id = ?");
                        $stmt->execute([$_SESSION['user_id']]);
                        $user_data = $stmt->fetch() ?: ['parent_name' => '', 'parent_phone' => '', 'parent_email' => ''];
                    } catch (Exception $e) {
                        $user_data = ['parent_name' => '', 'parent_phone' => '', 'parent_email' => ''];
                    }
                    
                    echo '<div class="bg-white rounded-lg shadow">';
                    echo '<div class="px-6 py-4 border-b"><h2 class="text-xl font-semibold">Student Settings</h2></div>';
                    echo '<div class="p-6">';
                    
                    // Profile Information
                    echo '<div class="mb-6">';
                    echo '<h3 class="text-lg font-medium mb-3">Profile Information</h3>';
                    echo '<div class="grid grid-cols-1 md:grid-cols-2 gap-4">';
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">Name</label>';
                    echo '<input type="text" value="' . htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']) . '" class="w-full px-3 py-2 border rounded-md bg-gray-100" readonly></div>';
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">Email</label>';
                    echo '<input type="email" value="' . htmlspecialchars($_SESSION['email']) . '" class="w-full px-3 py-2 border rounded-md bg-gray-100" readonly></div>';
                    echo '</div></div>';
                    
                    // Parent Contact Form
                    echo '<form method="POST">';
                    echo '<input type="hidden" name="action" value="update_parent_contact">';
                    echo '<div class="mb-6">';
                    echo '<h3 class="text-lg font-medium mb-3">Parent/Guardian Contact</h3>';
                    echo '<div class="grid grid-cols-1 md:grid-cols-2 gap-4">';
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">Parent/Guardian Name</label>';
                    echo '<input type="text" name="parent_name" value="' . htmlspecialchars($user_data['parent_name'] ?? '') . '" class="w-full px-3 py-2 border rounded-md" placeholder="Enter parent/guardian name"></div>';
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">Parent Phone Number</label>';
                    echo '<input type="text" name="parent_phone" value="' . htmlspecialchars($user_data['parent_phone'] ?? '') . '" class="w-full px-3 py-2 border rounded-md" placeholder="09171234567"></div>';
                    echo '<div class="md:col-span-2"><label class="block text-sm font-medium text-gray-700 mb-1">Parent Email (optional)</label>';
                    echo '<input type="email" name="parent_email" value="' . htmlspecialchars($user_data['parent_email'] ?? '') . '" class="w-full px-3 py-2 border rounded-md" placeholder="parent@email.com"></div>';
                    echo '</div><button type="submit" class="mt-4 bg-green-600 text-white px-6 py-2 rounded hover:bg-green-700">Update Parent Contact</button>';
                    echo '</div></form></div></div>';
                    break;
                    
                default:
                    echo '<div class="bg-white rounded-lg shadow p-6">';
                    echo '<h2 class="text-xl font-semibold mb-4">Welcome to Student Dashboard</h2>';
                    echo '<p class="text-gray-600">Use the navigation menu to access your records, notifications, and settings.</p>';
                    echo '</div>';
                    break;
            }
            ?>
            <?php
            // Get student's enrollment info (needed for all pages)
            $stmt = $db->prepare("
                SELECT ce.*, s.name as section_name, s.grade_level,
                       CONCAT(u.first_name, ' ', u.last_name) as adviser_name
                FROM class_enrollments ce
                JOIN sections s ON ce.section_id = s.id
                LEFT JOIN users u ON s.adviser_id = u.id
                WHERE ce.student_id = ? AND ce.is_active = 1
            ");
            $stmt->execute([$_SESSION['user_id']]);
            $enrollment = $stmt->fetch();
            
            switch($currentPage) {
                case 'view-records':
                    // Handle feedback response
                    if ($_POST['action'] ?? '' === 'respond_feedback') {
                        $grade_id = $_POST['grade_id'] ?? '';
                        $response = $_POST['response'] ?? '';
                        
                        if ($grade_id && $response) {
                            try {
                                $db->exec("
                                    CREATE TABLE IF NOT EXISTS student_feedback_responses (
                                        id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
                                        student_id VARCHAR(36) NOT NULL,
                                        grade_id VARCHAR(36) NOT NULL,
                                        response TEXT NOT NULL,
                                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                                        FOREIGN KEY (student_id) REFERENCES users(id)
                                    )
                                ");
                                
                                $stmt = $db->prepare("
                                    INSERT INTO student_feedback_responses (student_id, grade_id, response, created_at)
                                    VALUES (?, ?, ?, NOW())
                                ");
                                $stmt->execute([$_SESSION['user_id'], $grade_id, $response]);
                                echo '<div id="toast" class="fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded shadow-lg z-50">Response submitted successfully.</div>';
                            } catch (Exception $e) {
                                echo '<div id="toast" class="fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded shadow-lg z-50">Error submitting response.</div>';
                            }
                        }
                    }
                    
                    // Get only released grades (admin approved and released)
                    $stmt = $db->prepare("
                        SELECT g.*, subj.name as subject_name, subj.subject_code,
                               CONCAT(u.first_name, ' ', u.last_name) as teacher_name
                        FROM grades g
                        JOIN subjects subj ON g.subject_id = subj.id
                        JOIN users u ON g.teacher_id = u.id
                        JOIN quarter_packages qp ON g.quarter_package_id = qp.id
                        WHERE g.student_id = ? AND qp.status = 'Released'
                        ORDER BY subj.name, g.quarter, g.graded_at DESC
                    ");
                    $stmt->execute([$_SESSION['user_id']]);
                    $grades = $stmt->fetchAll();
                    
                    echo '<div class="bg-white rounded-lg shadow">';
                    echo '<div class="px-6 py-4 border-b"><h2 class="text-xl font-semibold">My Grades</h2></div>';
                    echo '<div class="p-6">';
                    if ($grades) {
                        echo '<div class="overflow-x-auto">';
                        echo '<table class="w-full text-sm">';
                        echo '<thead class="bg-gray-50"><tr>';
                        echo '<th class="px-4 py-2 text-left">Subject</th>';
                        echo '<th class="px-4 py-2 text-left">Grade</th>';
                        echo '<th class="px-4 py-2 text-left">Remarks</th>';
                        echo '<th class="px-4 py-2 text-left">Quarter</th>';
                        echo '<th class="px-4 py-2 text-left">Teacher</th>';
                        echo '<th class="px-4 py-2 text-left">Feedback</th>';
                        echo '</tr></thead><tbody>';
                        foreach ($grades as $grade) {
                            $remarks = $grade['grade'] >= 75 ? 'Passed' : 'Failed';
                            echo '<tr class="border-b">';
                            echo '<td class="px-4 py-2">' . htmlspecialchars($grade['subject_name']) . '</td>';
                            echo '<td class="px-4 py-2 font-medium">' . $grade['grade'] . '</td>';
                            echo '<td class="px-4 py-2"><span class="px-2 py-1 text-xs rounded ' . ($grade['grade'] >= 75 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800') . '">' . $remarks . '</span></td>';
                            echo '<td class="px-4 py-2">' . $grade['quarter'] . '</td>';
                            echo '<td class="px-4 py-2">' . htmlspecialchars($grade['teacher_name']) . '</td>';
                            echo '<td class="px-4 py-2">';
                            if ($grade['remarks']) {
                                $feedback = htmlspecialchars($grade['remarks']);
                                $short_feedback = strlen($feedback) > 30 ? substr($feedback, 0, 30) . '...' : $feedback;
                                echo '<button onclick="viewFeedback(\'' . $grade['id'] . '\', \'' . addslashes($feedback) . '\')" class="text-blue-600 hover:text-blue-800 text-xs flex items-center">';
                                echo '<i class="fas fa-comment-dots mr-1"></i>' . $short_feedback;
                                echo '</button>';
                            } else {
                                echo '<span class="text-gray-400 text-xs">No feedback</span>';
                            }
                            echo '</td></tr>';
                        }
                        echo '</tbody></table></div>';
                    } else {
                        echo '<p class="text-gray-600">No grades available yet.</p>';
                    }
                    echo '</div></div>';
                    
                    // Feedback Modal
                    echo '<div id="feedbackModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 z-50">';
                    echo '<div class="flex items-center justify-center min-h-screen p-4">';
                    echo '<div class="bg-white rounded-lg max-w-md w-full p-6">';
                    echo '<h3 class="text-lg font-medium mb-4">Teacher Feedback</h3>';
                    echo '<div id="feedbackContent" class="mb-4 p-3 bg-gray-50 rounded"></div>';
                    echo '<form method="POST">';
                    echo '<input type="hidden" name="action" value="respond_feedback">';
                    echo '<input type="hidden" name="grade_id" id="responseGradeId">';
                    echo '<textarea name="response" rows="3" class="w-full px-3 py-2 border rounded mb-3" placeholder="Your response to teacher feedback..."></textarea>';
                    echo '<div class="flex space-x-3">';
                    echo '<button type="submit" class="flex-1 bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Respond</button>';
                    echo '<button type="button" onclick="closeFeedbackModal()" class="flex-1 bg-gray-300 text-gray-700 px-4 py-2 rounded hover:bg-gray-400">Close</button>';
                    echo '</div></form></div></div></div>';
                    
                    echo '<script>';
                    echo 'function viewFeedback(gradeId, feedback) {';
                    echo '  document.getElementById("feedbackContent").textContent = feedback;';
                    echo '  document.getElementById("responseGradeId").value = gradeId;';
                    echo '  document.getElementById("feedbackModal").classList.remove("hidden");';
                    echo '}';
                    echo 'function closeFeedbackModal() {';
                    echo '  document.getElementById("feedbackModal").classList.add("hidden");';
                    echo '}';
                    echo 'setTimeout(() => { const toast = document.getElementById("toast"); if(toast) toast.remove(); }, 3000);';
                    echo '</script>';
                    break;
                    

                    // Handle feedback/correction submission
                    if ($_POST['action'] ?? '' === 'submit_feedback') {
                        $concern_type = $_POST['concern_type'];
                        $subject_id = $_POST['subject_id'] ?? null;
                        $description = $_POST['description'];
                        $attachment = $_FILES['attachment'] ?? null;
                        
                        try {
                            $db->beginTransaction();
                            
                            // Create table if it doesn't exist
                            $db->exec("
                                CREATE TABLE IF NOT EXISTS student_feedback (
                                    id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
                                    student_id VARCHAR(36) NOT NULL,
                                    concern_type ENUM('attendance', 'grade', 'behavior', 'general') NOT NULL,
                                    subject_id VARCHAR(36),
                                    description TEXT NOT NULL,
                                    attachment_path VARCHAR(255),
                                    status ENUM('pending', 'reviewed', 'resolved') DEFAULT 'pending',
                                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                                    FOREIGN KEY (student_id) REFERENCES users(id),
                                    FOREIGN KEY (subject_id) REFERENCES subjects(id)
                                )
                            ");
                            
                            $attachment_path = null;
                            if ($attachment && $attachment['error'] === UPLOAD_ERR_OK) {
                                $upload_dir = 'uploads/feedback/';
                                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                                $attachment_path = $upload_dir . uniqid() . '_' . basename($attachment['name']);
                                move_uploaded_file($attachment['tmp_name'], $attachment_path);
                            }
                            
                            $stmt = $db->prepare("
                                INSERT INTO student_feedback (student_id, concern_type, subject_id, description, attachment_path, created_at)
                                VALUES (?, ?, ?, ?, ?, NOW())
                            ");
                            $stmt->execute([$_SESSION['user_id'], $concern_type, $subject_id, $description, $attachment_path]);
                            
                            // Get the feedback ID
                            $feedback_id = $db->lastInsertId();
                            if (!$feedback_id) {
                                $stmt = $db->prepare("SELECT id FROM student_feedback WHERE student_id = ? ORDER BY created_at DESC LIMIT 1");
                                $stmt->execute([$_SESSION['user_id']]);
                                $feedback_id = $stmt->fetch()['id'];
                            }
                            
                            // Create teacher notification directly
                            if ($subject_id && $feedback_id) {
                                $db->exec("
                                    CREATE TABLE IF NOT EXISTS teacher_notifications (
                                        id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
                                        teacher_id VARCHAR(36) NOT NULL,
                                        student_id VARCHAR(36) NOT NULL,
                                        subject_id VARCHAR(36),
                                        feedback_id VARCHAR(36),
                                        type VARCHAR(50) NOT NULL,
                                        message TEXT NOT NULL,
                                        is_addressed BOOLEAN DEFAULT FALSE,
                                        teacher_response TEXT,
                                        addressed_at TIMESTAMP NULL,
                                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                                    )
                                ");
                                
                                $stmt = $db->prepare("
                                    INSERT INTO teacher_notifications (teacher_id, student_id, subject_id, feedback_id, type, message, created_at)
                                    SELECT DISTINCT tl.teacher_id, ?, ?, ?, ?, ?, NOW()
                                    FROM teacher_loads tl
                                    WHERE tl.subject_id = ?
                                ");
                                $message = "Student feedback: " . substr($description, 0, 100);
                                $stmt->execute([$_SESSION['user_id'], $subject_id, $feedback_id, $concern_type, $message, $subject_id]);
                            }
                            
                            $db->commit();
                            echo '<div id="toast" class="fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded shadow-lg z-50">Feedback submitted successfully.</div>';
                        } catch (Exception $e) {
                            if ($db->inTransaction()) {
                                $db->rollBack();
                            }
                            echo '<div id="toast" class="fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded shadow-lg z-50">Unable to submit feedback. Try again.</div>';
                        }
                    }
                    
                    // Get student's subjects
                    $stmt = $db->prepare("
                        SELECT DISTINCT subj.id, subj.name as subject_name
                        FROM subjects subj
                        JOIN teacher_loads tl ON subj.id = tl.subject_id
                        JOIN class_enrollments ce ON tl.section_id = ce.section_id
                        WHERE ce.student_id = ? AND ce.is_active = 1
                    ");
                    $stmt->execute([$_SESSION['user_id']]);
                    $subjects = $stmt->fetchAll();
                    
                    // Get previous feedback
                    try {
                        $stmt = $db->prepare("
                            SELECT sf.*, subj.name as subject_name
                            FROM student_feedback sf
                            LEFT JOIN subjects subj ON sf.subject_id = subj.id
                            WHERE sf.student_id = ?
                            ORDER BY sf.created_at DESC
                        ");
                        $stmt->execute([$_SESSION['user_id']]);
                        $feedback_list = $stmt->fetchAll();
                    } catch (Exception $e) {
                        $feedback_list = [];
                    }
                    
                    echo '<div class="bg-white rounded-lg shadow">';
                    echo '<div class="px-6 py-4 border-b"><h2 class="text-xl font-semibold">Feedback / Record Correction Request</h2></div>';
                    echo '<div class="p-6">';
                    echo '<div class="mb-6"><p class="text-gray-600">Submit feedback to teachers or request record corrections.</p></div>';
                    
                    echo '<form method="POST" enctype="multipart/form-data" class="space-y-4" id="feedbackForm">';
                    echo '<input type="hidden" name="action" value="submit_feedback">';
                    
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-2">Concern Type</label>';
                    echo '<select name="concern_type" class="w-full px-3 py-2 border rounded-md" required>';
                    echo '<option value="">Select concern type</option>';
                    echo '<option value="attendance">Attendance</option>';
                    echo '<option value="grade">Grade</option>';
                    echo '<option value="behavior">Behavior</option>';
                    echo '<option value="general">General</option>';
                    echo '</select></div>';
                    
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-2">Subject (optional)</label>';
                    echo '<select name="subject_id" class="w-full px-3 py-2 border rounded-md">';
                    echo '<option value="">Select subject</option>';
                    foreach ($subjects as $subject) {
                        echo '<option value="' . $subject['id'] . '">' . htmlspecialchars($subject['subject_name']) . '</option>';
                    }
                    echo '</select></div>';
                    
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-2">Description</label>';
                    echo '<textarea name="description" class="w-full px-3 py-2 border rounded-md" rows="4" placeholder="Describe your concern or correction request..." required></textarea></div>';
                    
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-2">Attachment (optional)</label>';
                    echo '<input type="file" name="attachment" class="w-full px-3 py-2 border rounded-md" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx"></div>';
                    
                    echo '<button type="submit" id="submitBtn" class="bg-blue-600 text-white px-6 py-2 rounded-md hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">Submit Feedback</button>';
                    echo '</form>';
                    
                    // Show previous feedback with status
                    if ($feedback_list) {
                        echo '<div class="mt-8"><h3 class="text-lg font-medium mb-4">Submitted Feedback</h3>';
                        echo '<div class="space-y-3">';
                        foreach ($feedback_list as $feedback) {
                            $status_colors = [
                                'pending' => 'bg-yellow-100 text-yellow-800',
                                'reviewed' => 'bg-blue-100 text-blue-800',
                                'resolved' => 'bg-green-100 text-green-800'
                            ];
                            $status_color = $status_colors[$feedback['status']] ?? 'bg-gray-100 text-gray-800';
                            
                            echo '<div class="border rounded-lg p-4">';
                            echo '<div class="flex justify-between items-start mb-2">';
                            echo '<div><h4 class="font-medium capitalize">' . $feedback['concern_type'] . ' Concern</h4>';
                            if ($feedback['subject_name']) echo '<p class="text-sm text-gray-600">Subject: ' . htmlspecialchars($feedback['subject_name']) . '</p>';
                            echo '</div>';
                            echo '<span class="px-2 py-1 text-xs rounded-full ' . $status_color . '">' . ucfirst($feedback['status']) . '</span>';
                            echo '</div>';
                            echo '<p class="text-sm text-gray-700 mb-2">' . htmlspecialchars($feedback['description']) . '</p>';
                            echo '<p class="text-xs text-gray-500">Submitted: ' . date('M d, Y g:i A', strtotime($feedback['created_at'])) . '</p>';
                            if ($feedback['attachment_path']) {
                                echo '<p class="text-xs text-blue-600 mt-1"><i class="fas fa-paperclip"></i> Attachment included</p>';
                            }
                            echo '</div>';
                        }
                        echo '</div></div>';
                    }
                    
                    echo '</div></div>';
                    
                    echo '<script>';
                    echo 'document.getElementById("feedbackForm").addEventListener("submit", function() {';
                    echo '  document.getElementById("submitBtn").disabled = true;';
                    echo '  document.getElementById("submitBtn").textContent = "Submitting...";';
                    echo '});';
                    echo 'setTimeout(function() { const toast = document.getElementById("toast"); if(toast) toast.remove(); }, 3000);';
                    echo '</script>';
                    break;
                    
                case 'notifications':
                    // Handle mark as read
                    if ($_POST['action'] ?? '' === 'mark_read') {
                        $notification_id = $_POST['notification_id'];
                        $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
                        $stmt->execute([$notification_id, $_SESSION['user_id']]);
                    }
                    
                    // Get real notifications from database
                    try {
                        $stmt = $db->prepare("
                            SELECT * FROM notifications 
                            WHERE user_id = ? 
                            ORDER BY created_at DESC
                        ");
                        $stmt->execute([$_SESSION['user_id']]);
                        $notifications = $stmt->fetchAll();
                    } catch (Exception $e) {
                        // Create notifications table and add sample data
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
                        
                        // Add sample notifications
                        $stmt = $db->prepare("
                            INSERT INTO notifications (user_id, title, message, is_read, created_at) VALUES
                            (?, 'New grade posted', 'Your quiz score has been recorded', 0, NOW() - INTERVAL 2 HOUR),
                            (?, 'Attendance reminder', 'Please ensure regular attendance', 1, NOW() - INTERVAL 1 DAY),
                            (?, 'Quarter package available', 'Q1 grades are now available for download', 1, NOW() - INTERVAL 3 DAY)
                        ");
                        $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id']]);
                        
                        $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
                        $stmt->execute([$_SESSION['user_id']]);
                        $notifications = $stmt->fetchAll();
                    }
                    
                    echo '<div class="bg-white rounded-lg shadow">';
                    echo '<div class="px-6 py-4 border-b"><h2 class="text-xl font-semibold">Notifications</h2></div>';
                    echo '<div class="p-6">';
                    
                    if ($notifications) {
                        echo '<div class="space-y-3">';
                        foreach ($notifications as $notification) {
                            $bgColor = !$notification['is_read'] ? 'bg-blue-50 border-blue-200' : 'bg-gray-50 border-gray-200';
                            $time_ago = date('M d, Y g:i A', strtotime($notification['created_at']));
                            echo '<div class="p-4 border rounded-lg ' . $bgColor . '">';
                            echo '<div class="flex items-start justify-between">';
                            echo '<div class="flex-1"><h4 class="font-medium text-gray-900">' . htmlspecialchars($notification['title']) . '</h4>';
                            echo '<p class="text-sm text-gray-600 mt-1">' . htmlspecialchars($notification['message']) . '</p></div>';
                            echo '<div class="flex flex-col items-end">';
                            echo '<span class="text-xs text-gray-500">' . $time_ago . '</span>';
                            if (!$notification['is_read']) {
                                echo '<form method="POST" class="mt-2"><input type="hidden" name="action" value="mark_read"><input type="hidden" name="notification_id" value="' . $notification['id'] . '">';
                                echo '<button type="submit" class="text-xs text-blue-600 hover:text-blue-800">Mark as read</button></form>';
                            }
                            echo '</div></div></div>';
                        }
                        echo '</div>';
                    } else {
                        echo '<p class="text-gray-600">No notifications yet.</p>';
                    }
                    echo '</div></div>';
                    break;
                    
                case 'settings':
                    // Handle parent contact update
                    if ($_POST['action'] ?? '' === 'update_parent_contact') {
                        $parent_name = $_POST['parent_name'] ?? '';
                        $parent_phone = $_POST['parent_phone'] ?? '';
                        $parent_email = $_POST['parent_email'] ?? '';
                        
                        try {
                            $stmt = $db->prepare("UPDATE users SET parent_name = ?, parent_phone = ?, parent_email = ? WHERE id = ?");
                            $stmt->execute([$parent_name, $parent_phone, $parent_email, $_SESSION['user_id']]);
                            echo '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">Parent contact updated successfully!</div>';
                        } catch (Exception $e) {
                            // Add columns if they don't exist
                            try {
                                $db->exec("ALTER TABLE users ADD COLUMN parent_name VARCHAR(255)");
                                $db->exec("ALTER TABLE users ADD COLUMN parent_email VARCHAR(255)");
                                $stmt->execute([$parent_name, $parent_phone, $parent_email, $_SESSION['user_id']]);
                                echo '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">Parent contact updated successfully!</div>';
                            } catch (Exception $e2) {
                                echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">Error updating parent contact.</div>';
                            }
                        }
                    }
                    
                    // Handle settings update
                    if ($_POST['action'] ?? '' === 'update_preferences') {
                        $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
                        $sms_reminders = isset($_POST['sms_reminders']) ? 1 : 0;
                        $weekly_reports = isset($_POST['weekly_reports']) ? 1 : 0;
                        
                        try {
                            $stmt = $db->prepare("
                                INSERT INTO user_preferences (user_id, email_notifications, sms_reminders, weekly_reports)
                                VALUES (?, ?, ?, ?)
                                ON DUPLICATE KEY UPDATE 
                                email_notifications = VALUES(email_notifications),
                                sms_reminders = VALUES(sms_reminders),
                                weekly_reports = VALUES(weekly_reports)
                            ");
                            $stmt->execute([$_SESSION['user_id'], $email_notifications, $sms_reminders, $weekly_reports]);
                            echo '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">Preferences updated successfully!</div>';
                        } catch (Exception $e) {
                            // Create table if it doesn't exist
                            $db->exec("
                                CREATE TABLE IF NOT EXISTS user_preferences (
                                    user_id VARCHAR(36) PRIMARY KEY,
                                    email_notifications BOOLEAN DEFAULT TRUE,
                                    sms_reminders BOOLEAN DEFAULT FALSE,
                                    weekly_reports BOOLEAN DEFAULT TRUE,
                                    FOREIGN KEY (user_id) REFERENCES users(id)
                                )
                            ");
                            $stmt->execute([$_SESSION['user_id'], $email_notifications, $sms_reminders, $weekly_reports]);
                            echo '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">Preferences updated successfully!</div>';
                        }
                    }
                    
                    // Get current user data including parent info
                    $stmt = $db->prepare("SELECT parent_name, parent_phone, parent_email FROM users WHERE id = ?");
                    $stmt->execute([$_SESSION['user_id']]);
                    $user_data = $stmt->fetch() ?: ['parent_name' => '', 'parent_phone' => '', 'parent_email' => ''];
                    
                    // Get current preferences
                    try {
                        $stmt = $db->prepare("SELECT * FROM user_preferences WHERE user_id = ?");
                        $stmt->execute([$_SESSION['user_id']]);
                        $prefs = $stmt->fetch() ?: ['email_notifications' => 1, 'sms_reminders' => 0, 'weekly_reports' => 1];
                    } catch (Exception $e) {
                        $prefs = ['email_notifications' => 1, 'sms_reminders' => 0, 'weekly_reports' => 1];
                    }
                    
                    echo '<div class="bg-white rounded-lg shadow">';
                    echo '<div class="px-6 py-4 border-b"><h2 class="text-xl font-semibold">Student Settings</h2></div>';
                    echo '<div class="p-6">';
                    echo '<div class="space-y-6">';
                    
                    echo '<div><h3 class="font-medium mb-3">Profile Information</h3>';
                    echo '<div class="grid grid-cols-1 md:grid-cols-2 gap-4">';
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">Name</label>';
                    echo '<input type="text" value="' . htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']) . '" class="w-full px-3 py-2 border rounded-md" readonly></div>';
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">Email</label>';
                    echo '<input type="email" value="' . htmlspecialchars($_SESSION['email']) . '" class="w-full px-3 py-2 border rounded-md" readonly></div>';
                    if ($enrollment) {
                        echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">Section</label>';
                        echo '<input type="text" value="' . htmlspecialchars($enrollment['section_name']) . '" class="w-full px-3 py-2 border rounded-md" readonly></div>';
                        echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">Grade Level</label>';
                        echo '<input type="text" value="Grade ' . $enrollment['grade_level'] . '" class="w-full px-3 py-2 border rounded-md" readonly></div>';
                    }
                    echo '</div></div>';
                    
                    // Parent Contact Information
                    echo '<form method="POST"><input type="hidden" name="action" value="update_parent_contact">';
                    echo '<div><h3 class="font-medium mb-3">Parent/Guardian Contact</h3>';
                    echo '<div class="grid grid-cols-1 md:grid-cols-2 gap-4">';
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">Parent/Guardian Name</label>';
                    echo '<input type="text" name="parent_name" value="' . htmlspecialchars($user_data['parent_name'] ?? '') . '" class="w-full px-3 py-2 border rounded-md" placeholder="Enter parent/guardian name"></div>';
                    echo '<div><label class="block text-sm font-medium text-gray-700 mb-1">Parent Phone Number</label>';
                    echo '<input type="text" name="parent_phone" value="' . htmlspecialchars($user_data['parent_phone'] ?? '') . '" class="w-full px-3 py-2 border rounded-md" placeholder="09171234567"></div>';
                    echo '<div class="md:col-span-2"><label class="block text-sm font-medium text-gray-700 mb-1">Parent Email (optional)</label>';
                    echo '<input type="email" name="parent_email" value="' . htmlspecialchars($user_data['parent_email'] ?? '') . '" class="w-full px-3 py-2 border rounded-md" placeholder="parent@email.com"></div>';
                    echo '</div><button type="submit" class="mt-4 bg-green-600 text-white px-6 py-2 rounded hover:bg-green-700">Update Parent Contact</button></div></form>';
                    
                    echo '<form method="POST"><input type="hidden" name="action" value="update_preferences">';
                    echo '<div><h3 class="font-medium mb-3">Notification Preferences</h3>';
                    echo '<div class="space-y-3">';
                    $checked1 = $prefs['email_notifications'] ? 'checked' : '';
                    $checked2 = $prefs['sms_reminders'] ? 'checked' : '';
                    $checked3 = $prefs['weekly_reports'] ? 'checked' : '';
                    echo '<label class="flex items-center"><input type="checkbox" name="email_notifications" class="mr-2" ' . $checked1 . '> Email notifications for new grades</label>';
                    echo '<label class="flex items-center"><input type="checkbox" name="sms_reminders" class="mr-2" ' . $checked2 . '> SMS reminders for assignments</label>';
                    echo '<label class="flex items-center"><input type="checkbox" name="weekly_reports" class="mr-2" ' . $checked3 . '> Weekly progress reports</label>';
                    echo '</div><button type="submit" class="mt-4 bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700">Save Preferences</button></div></form></div></div></div>';
                    break;
                default:
                    ?>
            <!-- Student Dashboard Overview -->
            <?php
            
            // Get student's subjects with ONLY RELEASED grades and feedback
            $stmt = $db->prepare("
                SELECT DISTINCT subj.id, subj.name as subject_name, subj.subject_code,
                       CONCAT(u.first_name, ' ', u.last_name) as teacher_name,
                       AVG(CASE WHEN g.grade_type = 'FINAL' AND qp.status = 'Released' THEN g.grade END) as final_grade,
                       GROUP_CONCAT(DISTINCT CASE WHEN g.grade_type != 'FINAL' AND qp.status = 'Released' THEN CONCAT(g.grade_type, ': ', g.grade) END SEPARATOR ', ') as component_grades,
                       MAX(CASE WHEN qp.status = 'Released' THEN g.remarks END) as feedback
                FROM teacher_loads tl
                JOIN subjects subj ON tl.subject_id = subj.id
                JOIN users u ON tl.teacher_id = u.id
                JOIN class_enrollments ce ON tl.section_id = ce.section_id
                LEFT JOIN grades g ON subj.id = g.subject_id AND g.student_id = ce.student_id
                LEFT JOIN quarter_packages qp ON g.quarter_package_id = qp.id
                WHERE ce.student_id = ? AND ce.is_active = 1
                GROUP BY subj.id, subj.name, subj.subject_code, u.first_name, u.last_name
                ORDER BY subj.name
            ");
            $stmt->execute([$_SESSION['user_id']]);
            $subjects = $stmt->fetchAll();
            
            // Get attendance stats
            $stmt = $db->prepare("
                SELECT 
                    COUNT(*) as total_records,
                    SUM(CASE WHEN status = 'PRESENT' THEN 1 ELSE 0 END) as present_count,
                    SUM(CASE WHEN status = 'ABSENT' THEN 1 ELSE 0 END) as absent_count,
                    SUM(CASE WHEN status = 'LATE' THEN 1 ELSE 0 END) as late_count
                FROM attendance 
                WHERE student_id = ?
            ");
            $stmt->execute([$_SESSION['user_id']]);
            $attendance_stats = $stmt->fetch();
            $attendance_rate = $attendance_stats['total_records'] > 0 ? 
                ($attendance_stats['present_count'] / $attendance_stats['total_records']) * 100 : 0;
            
            // Get grade average (final grades only - RELEASED ONLY)
            $stmt = $db->prepare("
                SELECT AVG(g.grade) as avg_grade 
                FROM grades g
                JOIN quarter_packages qp ON g.quarter_package_id = qp.id
                WHERE g.student_id = ? AND g.grade_type = 'FINAL' AND qp.status = 'Released'
            ");
            $stmt->execute([$_SESSION['user_id']]);
            $grade_avg = $stmt->fetch()['avg_grade'] ?? 0;
            
            // Get advisory suggestions
            try {
                $stmt = $db->prepare("
                    SELECT * FROM advisory_suggestions 
                    WHERE student_id = ? AND status = 'active'
                    ORDER BY created_at DESC LIMIT 3
                ");
                $stmt->execute([$_SESSION['user_id']]);
                $suggestions = $stmt->fetchAll();
            } catch (Exception $e) {
                $suggestions = [];
            }
            ?>
            <div class="space-y-6">
                <!-- Welcome Section -->
                <div class="bg-white rounded-lg shadow">
                    <div class="px-6 py-4 border-b">
                        <h2 class="text-xl font-semibold">Welcome, <?php echo htmlspecialchars($_SESSION['first_name']); ?>!</h2>
                    </div>
                    <div class="p-6">
                        <p class="text-gray-600 mb-6">View your academic records, attendance, and grades.</p>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div class="bg-blue-50 p-4 rounded-lg">
                                <div class="flex items-center">
                                    <i class="fas fa-graduation-cap text-blue-600 text-2xl mr-3"></i>
                                    <div>
                                        <p class="text-sm text-gray-600">Current Section</p>
                                        <p class="text-xl font-semibold text-gray-900"><?php echo $enrollment ? htmlspecialchars($enrollment['section_name']) : 'Not Enrolled'; ?></p>
                                    </div>
                                </div>
                            </div>
                            <div class="bg-green-50 p-4 rounded-lg">
                                <div class="flex items-center">
                                    <i class="fas fa-calendar-check text-green-600 text-2xl mr-3"></i>
                                    <div>
                                        <p class="text-sm text-gray-600">Attendance Rate</p>
                                        <p class="text-xl font-semibold text-gray-900"><?php echo number_format($attendance_rate, 1); ?>%</p>
                                    </div>
                                </div>
                            </div>
                            <div class="bg-yellow-50 p-4 rounded-lg">
                                <div class="flex items-center">
                                    <i class="fas fa-star text-yellow-600 text-2xl mr-3"></i>
                                    <div>
                                        <p class="text-sm text-gray-600">Overall Average</p>
                                        <p class="text-xl font-semibold text-gray-900"><?php echo $grade_avg ? number_format($grade_avg, 1) : 'N/A'; ?></p>
                                    </div>
                                </div>
                            </div>
                            <div class="bg-purple-50 p-4 rounded-lg">
                                <div class="flex items-center">
                                    <i class="fas fa-book text-purple-600 text-2xl mr-3"></i>
                                    <div>
                                        <p class="text-sm text-gray-600">Subjects</p>
                                        <p class="text-xl font-semibold text-gray-900"><?php echo count($subjects); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if ($enrollment): ?>
                <!-- Enrollment Information -->
                <div class="bg-white rounded-lg shadow">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">Enrollment Information</h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Section</label>
                                <p class="mt-1 text-sm text-gray-900"><?php echo htmlspecialchars($enrollment['section_name']); ?></p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Grade Level</label>
                                <p class="mt-1 text-sm text-gray-900">Grade <?php echo $enrollment['grade_level']; ?></p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Class Adviser</label>
                                <p class="mt-1 text-sm text-gray-900"><?php echo $enrollment['adviser_name'] ?: 'No Adviser Assigned'; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- My Subjects with Grades and Feedback -->
                <div class="bg-white rounded-lg shadow">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">My Subjects</h3>
                    </div>
                    <div class="p-6">
                        <?php if ($subjects): ?>
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-2 text-left">Subject</th>
                                            <th class="px-4 py-2 text-left">Teacher</th>
                                            <th class="px-4 py-2 text-center">Grade</th>
                                            <th class="px-4 py-2 text-left">Quarter</th>
                                            <th class="px-4 py-2 text-left">Feedback</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($subjects as $subject): ?>
                                        <tr class="border-b">
                                            <td class="px-4 py-2">
                                                <div>
                                                    <p class="font-medium"><?php echo htmlspecialchars($subject['subject_name']); ?></p>
                                                    <p class="text-xs text-gray-500"><?php echo htmlspecialchars($subject['subject_code']); ?></p>
                                                </div>
                                            </td>
                                            <td class="px-4 py-2"><?php echo htmlspecialchars($subject['teacher_name']); ?></td>
                                            <td class="px-4 py-2 text-center">
                                                <?php if ($subject['final_grade']): ?>
                                                    <span class="font-medium text-lg"><?php echo number_format($subject['final_grade'], 1); ?></span>
                                                <?php else: ?>
                                                    <span class="text-gray-400">No grade</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-4 py-2">Q1</td>
                                            <td class="px-4 py-2">
                                                <?php if ($subject['feedback']): ?>
                                                    <div class="text-xs max-w-xs truncate" title="<?php echo htmlspecialchars($subject['feedback']); ?>">
                                                        <?php echo htmlspecialchars($subject['feedback']); ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-gray-400">No feedback</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-8">
                                <i class="fas fa-book text-gray-400 text-4xl mb-4"></i>
                                <h4 class="text-lg font-medium text-gray-900 mb-2">No Subjects</h4>
                                <p class="text-gray-600">No subjects assigned yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Attendance Summary -->
                <div class="bg-white rounded-lg shadow">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">Attendance Summary</h3>
                    </div>
                    <div class="p-6">
                        <?php if ($attendance_stats['total_records'] > 0): ?>
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                                <div class="text-center">
                                    <div class="text-2xl font-bold text-green-600"><?php echo $attendance_stats['present_count']; ?></div>
                                    <div class="text-sm text-gray-600">Present</div>
                                </div>
                                <div class="text-center">
                                    <div class="text-2xl font-bold text-red-600"><?php echo $attendance_stats['absent_count']; ?></div>
                                    <div class="text-sm text-gray-600">Absent</div>
                                </div>
                                <div class="text-center">
                                    <div class="text-2xl font-bold text-yellow-600"><?php echo $attendance_stats['late_count']; ?></div>
                                    <div class="text-sm text-gray-600">Late</div>
                                </div>
                                <div class="text-center">
                                    <div class="text-2xl font-bold text-blue-600"><?php echo number_format($attendance_rate, 1); ?>%</div>
                                    <div class="text-sm text-gray-600">Attendance Rate</div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-8">
                                <i class="fas fa-calendar-check text-gray-400 text-4xl mb-4"></i>
                                <h4 class="text-lg font-medium text-gray-900 mb-2">No Attendance Records</h4>
                                <p class="text-gray-600">No attendance data available yet.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Advisory Suggestions -->
                <?php if ($suggestions): ?>
                <div class="bg-white rounded-lg shadow">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">Advisory Suggestions</h3>
                    </div>
                    <div class="p-6">
                        <div class="space-y-3">
                            <?php foreach ($suggestions as $suggestion): ?>
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                <h4 class="font-medium text-blue-900"><?php echo htmlspecialchars($suggestion['title']); ?></h4>
                                <p class="text-sm text-blue-700 mt-1"><?php echo htmlspecialchars($suggestion['description']); ?></p>
                                <p class="text-xs text-blue-600 mt-2">From your adviser • <?php echo date('M d, Y', strtotime($suggestion['created_at'])); ?></p>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php else: ?>
                <!-- Not Enrolled Message -->
                <div class="bg-white rounded-lg shadow">
                    <div class="p-6 text-center">
                        <i class="fas fa-user-graduate text-gray-400 text-4xl mb-4"></i>
                        <h3 class="text-lg font-medium text-gray-900 mb-2">Not Enrolled</h3>
                        <p class="text-gray-600">You are not currently enrolled in any section. Please contact your administrator for enrollment assistance.</p>
                    </div>
                </div>
                <?php endif; ?>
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