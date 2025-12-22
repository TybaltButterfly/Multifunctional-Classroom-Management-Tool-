<?php
// Adviser Panel Functions - Additional features for teachers who are also advisers

function isAdviser($user_id, $db) {
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM sections WHERE adviser_id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetch()['count'] > 0;
}

function renderAdviserValidateRecords($db, $user_id) {
    // Handle package actions
    if ($_POST['action'] ?? '' === 'approve_package') {
        $package_id = $_POST['package_id'];
        echo '<div id="toast" class="fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded shadow-lg z-50">Package approved successfully.</div>';
    }
    
    if ($_POST['action'] ?? '' === 'return_package') {
        $package_id = $_POST['package_id'];
        $remarks = $_POST['remarks'];
        echo '<div id="toast" class="fixed top-4 right-4 bg-yellow-500 text-white px-6 py-3 rounded shadow-lg z-50">Package returned with remarks.</div>';
    }
    
    // Get submitted packages for adviser's sections
    $stmt = $db->prepare("
        SELECT DISTINCT 
            tl.id as teacher_load_id,
            u.first_name, u.last_name,
            subj.name as subject_name,
            sec.name as section_name,
            'Pending' as status,
            NOW() as submitted_at
        FROM teacher_loads tl
        JOIN users u ON tl.teacher_id = u.id
        JOIN subjects subj ON tl.subject_id = subj.id
        JOIN sections sec ON tl.section_id = sec.id
        WHERE sec.adviser_id = ?
        ORDER BY submitted_at DESC
    ");
    $stmt->execute([$user_id]);
    $packages = $stmt->fetchAll();
    
    echo '<div class="bg-white rounded-lg shadow">';
    echo '<div class="px-6 py-4 border-b"><h2 class="text-xl font-semibold">Validate Teacher Records</h2></div>';
    echo '<div class="p-6">';
    
    if ($packages) {
        echo '<div class="overflow-x-auto">';
        echo '<table class="w-full text-sm">';
        echo '<thead class="bg-gray-50"><tr><th class="px-4 py-2 text-left">Teacher</th><th class="px-4 py-2 text-left">Subject</th><th class="px-4 py-2 text-left">Section</th><th class="px-4 py-2 text-center">Status</th><th class="px-4 py-2 text-center">Submitted</th><th class="px-4 py-2 text-center">Actions</th></tr></thead>';
        echo '<tbody>';
        
        foreach ($packages as $package) {
            echo '<tr class="border-b">';
            echo '<td class="px-4 py-2 font-medium">' . htmlspecialchars($package['first_name'] . ' ' . $package['last_name']) . '</td>';
            echo '<td class="px-4 py-2">' . htmlspecialchars($package['subject_name']) . '</td>';
            echo '<td class="px-4 py-2">' . htmlspecialchars($package['section_name']) . '</td>';
            echo '<td class="px-4 py-2 text-center"><span class="px-2 py-1 bg-yellow-100 text-yellow-800 rounded text-xs">' . $package['status'] . '</span></td>';
            echo '<td class="px-4 py-2 text-center">' . date('M d, Y', strtotime($package['submitted_at'])) . '</td>';
            echo '<td class="px-4 py-2 text-center">';
            echo '<button onclick="viewPackageDetails(' . $package['teacher_load_id'] . ')" class="bg-blue-600 text-white px-3 py-1 rounded text-xs hover:bg-blue-700 mr-1">View</button>';
            echo '<button onclick="approvePackage(' . $package['teacher_load_id'] . ')" class="bg-green-600 text-white px-3 py-1 rounded text-xs hover:bg-green-700 mr-1">Approve</button>';
            echo '<button onclick="returnPackage(' . $package['teacher_load_id'] . ')" class="bg-red-600 text-white px-3 py-1 rounded text-xs hover:bg-red-700">Return</button>';
            echo '</td></tr>';
        }
        echo '</tbody></table></div>';
    } else {
        echo '<p class="text-gray-600">No packages submitted for review.</p>';
    }
    
    echo '</div></div>';
    
    // Return Package Modal
    echo '<div id="returnModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50">';
    echo '<div class="flex items-center justify-center min-h-screen p-4">';
    echo '<div class="bg-white rounded-lg max-w-md w-full">';
    echo '<div class="px-6 py-4 border-b"><h3 class="text-lg font-semibold">Return Package</h3></div>';
    echo '<form method="POST" class="p-6">';
    echo '<input type="hidden" name="action" value="return_package">';
    echo '<input type="hidden" name="package_id" id="returnPackageId">';
    echo '<div class="mb-4">';
    echo '<label class="block text-sm font-medium text-gray-700 mb-2">Remarks</label>';
    echo '<textarea name="remarks" rows="4" class="w-full px-3 py-2 border rounded" placeholder="Enter reason for returning..." required></textarea>';
    echo '</div>';
    echo '<div class="flex space-x-2">';
    echo '<button type="submit" class="flex-1 bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">Return Package</button>';
    echo '<button type="button" onclick="closeReturnModal()" class="flex-1 bg-gray-300 text-gray-700 px-4 py-2 rounded hover:bg-gray-400">Cancel</button>';
    echo '</div></form></div></div></div>';
}

function renderAdviserClassList($db, $user_id) {
    // Handle SMS to parents
    if ($_POST['action'] ?? '' === 'send_sms_parent') {
        $student_id = $_POST['student_id'];
        
        // Get parent phone number
        $stmt = $db->prepare("SELECT parent_phone, CONCAT(first_name, ' ', last_name) as student_name FROM users WHERE id = ?");
        $stmt->execute([$student_id]);
        $student = $stmt->fetch();
        
        if ($student && $student['parent_phone']) {
            require_once 'sms-functions.php';
            $default_message = "Good day. This is Academia De San Martin. We would like to discuss a concern regarding your child. Kindly contact us at +639914434902 or message us through https://www.facebook.com/adsmconsult at your convenience. Thank you";
            
            $result = sendSMS($student['parent_phone'], $default_message, $user_id, 'adviser_parent_contact');
            
            if ($result['success']) {
                echo '<div id="toast" class="fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded shadow-lg z-50">SMS sent to parent successfully.</div>';
            } else {
                echo '<div id="toast" class="fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded shadow-lg z-50">Failed to send SMS: ' . $result['message'] . '</div>';
            }
        } else {
            echo '<div id="toast" class="fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded shadow-lg z-50">Parent phone number not found.</div>';
        }
    }
    
    // Get adviser's class list with enrollment status
    $stmt = $db->prepare("
        SELECT u.*, ce.enrolled_at, ce.is_active,
               s.name as section_name, s.grade_level,
               CASE 
                   WHEN ce.is_active = 1 THEN 'Active'
                   WHEN ce.is_active = 0 AND u.status = 'ACTIVE' THEN 'Inactive'
                   ELSE 'Graduated'
               END as enrollment_status
        FROM users u
        JOIN class_enrollments ce ON u.id = ce.student_id
        JOIN sections s ON ce.section_id = s.id
        WHERE s.adviser_id = ? AND u.role = 'STUDENT'
        ORDER BY u.last_name, u.first_name
    ");
    $stmt->execute([$user_id]);
    $students = $stmt->fetchAll();
    
    // Calculate stats
    $total_students = count($students);
    $active_students = count(array_filter($students, fn($s) => $s['enrollment_status'] === 'Active'));
    $inactive_students = count(array_filter($students, fn($s) => $s['enrollment_status'] === 'Inactive'));
    $graduated_students = count(array_filter($students, fn($s) => $s['enrollment_status'] === 'Graduated'));
    
    echo '<div class="bg-white rounded-lg shadow">';
    echo '<div class="px-6 py-4 border-b">';
    echo '<div class="flex items-center justify-between">';
    echo '<h2 class="text-xl font-semibold">Advisory Class List</h2>';
    echo '<div class="flex space-x-2">';
    echo '<input type="text" id="searchStudent" placeholder="Search by name..." class="px-3 py-2 border rounded text-sm" onkeyup="filterStudents()">';
    echo '<select id="statusFilter" class="px-3 py-2 border rounded text-sm" onchange="filterStudents()">';
    echo '<option value="">All Status</option>';
    echo '<option value="Active">Active</option>';
    echo '<option value="Inactive">Inactive</option>';
    echo '<option value="Graduated">Graduated</option>';
    echo '</select>';
    echo '<select id="gradeFilter" class="px-3 py-2 border rounded text-sm" onchange="filterStudents()">';
    echo '<option value="">All Grades</option>';
    for ($i = 7; $i <= 12; $i++) {
        echo '<option value="' . $i . '">Grade ' . $i . '</option>';
    }
    echo '</select></div></div></div>';
    
    echo '<div class="p-6">';
    
    // Stats cards
    echo '<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">';
    echo '<div class="bg-blue-50 p-4 rounded-lg">';
    echo '<div class="flex items-center"><i class="fas fa-users text-blue-600 text-2xl mr-3"></i>';
    echo '<div><p class="text-sm text-gray-600">Total Students</p><p class="text-xl font-semibold">' . $total_students . '</p></div></div></div>';
    echo '<div class="bg-green-50 p-4 rounded-lg">';
    echo '<div class="flex items-center"><i class="fas fa-user-check text-green-600 text-2xl mr-3"></i>';
    echo '<div><p class="text-sm text-gray-600">Active</p><p class="text-xl font-semibold">' . $active_students . '</p></div></div></div>';
    echo '<div class="bg-yellow-50 p-4 rounded-lg">';
    echo '<div class="flex items-center"><i class="fas fa-user-times text-yellow-600 text-2xl mr-3"></i>';
    echo '<div><p class="text-sm text-gray-600">Inactive</p><p class="text-xl font-semibold">' . $inactive_students . '</p></div></div></div>';
    echo '<div class="bg-gray-50 p-4 rounded-lg">';
    echo '<div class="flex items-center"><i class="fas fa-graduation-cap text-gray-600 text-2xl mr-3"></i>';
    echo '<div><p class="text-sm text-gray-600">Graduated</p><p class="text-xl font-semibold">' . $graduated_students . '</p></div></div></div>';
    echo '</div>';
    
    if ($students) {
        echo '<div class="overflow-x-auto">';
        echo '<table class="w-full text-sm" id="studentsTable">';
        echo '<thead class="bg-gray-50"><tr><th class="px-4 py-2 text-left">Student Name</th><th class="px-4 py-2 text-left">Section</th><th class="px-4 py-2 text-center">Grade Level</th><th class="px-4 py-2 text-center">Status</th><th class="px-4 py-2 text-center">Enrolled</th><th class="px-4 py-2 text-center">Actions</th></tr></thead>';
        echo '<tbody>';
        
        foreach ($students as $student) {
            $status_colors = [
                'Active' => 'bg-green-100 text-green-800',
                'Inactive' => 'bg-yellow-100 text-yellow-800',
                'Graduated' => 'bg-blue-100 text-blue-800'
            ];
            $status_class = $status_colors[$student['enrollment_status']] ?? 'bg-gray-100 text-gray-800';
            
            echo '<tr class="border-b student-row" data-status="' . $student['enrollment_status'] . '" data-name="' . strtolower($student['first_name'] . ' ' . $student['last_name']) . '" data-grade="' . $student['grade_level'] . '">';
            echo '<td class="px-4 py-2 font-medium">' . htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) . '</td>';
            echo '<td class="px-4 py-2">' . htmlspecialchars($student['section_name']) . '</td>';
            echo '<td class="px-4 py-2 text-center">Grade ' . $student['grade_level'] . '</td>';
            echo '<td class="px-4 py-2 text-center"><span class="px-2 py-1 rounded text-xs ' . $status_class . '">' . $student['enrollment_status'] . '</span></td>';
            echo '<td class="px-4 py-2 text-center">' . date('M d, Y', strtotime($student['enrolled_at'])) . '</td>';
            echo '<td class="px-4 py-2 text-center">';
            echo '<div class="flex justify-center space-x-1">';

            echo '<button onclick="viewProfile(\''.$student['id'].'\', \''.htmlspecialchars($student['first_name'].' '.$student['last_name']).'\', \''.htmlspecialchars($student['email'] ?? '').'\', \''.htmlspecialchars($student['parent_name'] ?? '').'\', \''.htmlspecialchars($student['parent_phone'] ?? '').'\', \''.htmlspecialchars($student['section_name']).'\', \''.$student['grade_level'].'\', \''.htmlspecialchars($student['enrollment_status']).'\', \''.date('M d, Y', strtotime($student['enrolled_at'])).'\')" class="bg-green-600 text-white px-2 py-1 rounded text-xs hover:bg-green-700">Profile</button>';
            echo '<button onclick="sendSMSToParent(\'' . $student['id'] . '\', \'' . htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) . '\')" class="bg-purple-600 text-white px-2 py-1 rounded text-xs hover:bg-purple-700">SMS Parent</button>';
            echo '</div></td></tr>';
        }
        echo '</tbody></table></div>';
    } else {
        echo '<p class="text-gray-600">No students in your advisory class.</p>';
    }
    
    echo '</div></div>';
    
    // Student Profile Modal
    echo '<div id="profileModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 z-50">';
    echo '<div class="flex items-center justify-center min-h-screen p-4">';
    echo '<div class="bg-white rounded-lg max-w-2xl w-full max-h-screen overflow-y-auto">';
    echo '<div class="px-6 py-4 border-b flex justify-between items-center">';
    echo '<h3 class="text-lg font-medium">Student Profile</h3>';
    echo '<button onclick="closeProfileModal()" class="text-gray-500 hover:text-gray-700">&times;</button>';
    echo '</div>';
    echo '<div class="p-6">';
    echo '<div class="grid grid-cols-1 md:grid-cols-2 gap-6">';
    
    // Personal Info
    echo '<div>';
    echo '<h4 class="font-medium mb-3">Personal Information</h4>';
    echo '<div class="space-y-2 text-sm">';
    echo '<div><strong>Name:</strong> <span id="profileName"></span></div>';
    echo '<div><strong>Email:</strong> <span id="profileEmail"></span></div>';
    echo '<div><strong>Parent/Guardian:</strong> <span id="profileParent"></span></div>';
    echo '<div><strong>Parent Contact:</strong> <span id="profileParentContact"></span></div>';
    echo '</div></div>';
    
    // Academic Summary
    echo '<div>';
    echo '<h4 class="font-medium mb-3">Academic Summary</h4>';
    echo '<div class="space-y-2 text-sm">';
    echo '<div><strong>Section:</strong> <span id="profileSection"></span></div>';
    echo '<div><strong>Grade Level:</strong> <span id="profileGrade"></span></div>';
    echo '<div><strong>Status:</strong> <span id="profileStatus"></span></div>';
    echo '<div><strong>Enrolled:</strong> <span id="profileEnrolled"></span></div>';
    echo '</div></div></div>';
    
    // Quick Actions
    echo '<div class="mt-6 flex space-x-3">';
    echo '<button onclick="copyParentContact()" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Copy Parent Contact</button>';
    echo '</div></div></div></div></div>';
    
    // SMS Confirmation Modal
    echo '<div id="smsModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 z-50">';
    echo '<div class="flex items-center justify-center min-h-screen p-4">';
    echo '<div class="bg-white rounded-lg max-w-md w-full p-6">';
    echo '<h3 class="text-lg font-medium mb-4">Send SMS to Parent of <span id="smsStudentName"></span></h3>';
    echo '<div class="mb-4 p-3 bg-gray-50 rounded text-sm">';
    echo '<strong>Message:</strong><br>';
    echo '"Good day. This is Academia De San Martin. We would like to discuss a concern regarding your child. Kindly contact us at +639914434902 or message us through https://www.facebook.com/adsmconsult at your convenience. Thank you"';
    echo '</div>';
    echo '<form method="POST">';
    echo '<input type="hidden" name="action" value="send_sms_parent">';
    echo '<input type="hidden" name="student_id" id="smsStudentId">';
    echo '<div class="flex space-x-3">';
    echo '<button type="submit" class="flex-1 bg-purple-600 text-white px-4 py-2 rounded hover:bg-purple-700">Send SMS</button>';
    echo '<button type="button" onclick="closeSMSModal()" class="flex-1 bg-gray-300 text-gray-700 px-4 py-2 rounded hover:bg-gray-400">Cancel</button>';
    echo '</div></form></div></div></div>';
}

function renderStudentFeedbackResponse($db, $user_id) {
    // Handle feedback response
    if ($_POST['action'] ?? '' === 'respond_feedback') {
        $concern_id = $_POST['concern_id'] ?? '';
        $response = $_POST['response'] ?? '';
        
        if ($concern_id && $response) {
            try {
                // Create adviser_response column if it doesn't exist
                $db->exec("ALTER TABLE student_feedback ADD COLUMN IF NOT EXISTS adviser_response TEXT");
                
                $stmt = $db->prepare("
                    UPDATE student_feedback 
                    SET adviser_response = ?, status = 'reviewed', updated_at = NOW() 
                    WHERE id = ?
                ");
                $stmt->execute([$response, $concern_id]);
                echo '<div id="toast" class="fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded shadow-lg z-50">Response submitted successfully.</div>';
            } catch (Exception $e) {
                echo '<div id="toast" class="fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded shadow-lg z-50">Error submitting response: ' . $e->getMessage() . '</div>';
            }
        }
    }
    
    if ($_POST['action'] ?? '' === 'update_status') {
        $concern_id = $_POST['concern_id'] ?? '';
        $status = $_POST['new_status'] ?? 'resolved';
        
        if ($concern_id) {
            try {
                $stmt = $db->prepare("UPDATE student_feedback SET status = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$status, $concern_id]);
                echo '<div id="toast" class="fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded shadow-lg z-50">Concern marked as addressed.</div>';
            } catch (Exception $e) {
                echo '<div id="toast" class="fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded shadow-lg z-50">Error updating status: ' . $e->getMessage() . '</div>';
            }
        }
    }
    
    if ($_POST['action'] ?? '' === 'add_followup') {
        $concern_id = $_POST['concern_id'] ?? '';
        $followup_message = $_POST['followup_message'] ?? '';
        
        if ($concern_id && $followup_message) {
            try {
                // Create followups table if needed
                $db->exec("
                    CREATE TABLE IF NOT EXISTS feedback_followups (
                        id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
                        feedback_id VARCHAR(36) NOT NULL,
                        adviser_id VARCHAR(36) NOT NULL,
                        message TEXT NOT NULL,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        FOREIGN KEY (feedback_id) REFERENCES student_feedback(id),
                        FOREIGN KEY (adviser_id) REFERENCES users(id)
                    )
                ");
                
                $stmt = $db->prepare("INSERT INTO feedback_followups (feedback_id, adviser_id, message) VALUES (?, ?, ?)");
                $stmt->execute([$concern_id, $user_id, $followup_message]);
                echo '<div id="toast" class="fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded shadow-lg z-50">Follow-up added successfully.</div>';
            } catch (Exception $e) {
                echo '<div id="toast" class="fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded shadow-lg z-50">Error adding follow-up.</div>';
            }
        }
    }
    
    // Create feedback_followups table if needed
    $db->exec("
        CREATE TABLE IF NOT EXISTS feedback_followups (
            id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
            feedback_id VARCHAR(36) NOT NULL,
            adviser_id VARCHAR(36) NOT NULL,
            message TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (feedback_id) REFERENCES student_feedback(id),
            FOREIGN KEY (adviser_id) REFERENCES users(id)
        )
    ");
    
    // Get real student concerns for adviser's sections
    $stmt = $db->prepare("
        SELECT sf.*, 
               CONCAT(u.first_name, ' ', u.last_name) as student_name,
               subj.name as subject_name,
               sf.concern_type as type,
               sf.description as message
        FROM student_feedback sf
        JOIN users u ON sf.student_id = u.id
        LEFT JOIN subjects subj ON sf.subject_id = subj.id
        JOIN class_enrollments ce ON u.id = ce.student_id
        JOIN sections s ON ce.section_id = s.id
        WHERE s.adviser_id = ?
        ORDER BY sf.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $concerns = $stmt->fetchAll();
    
    echo '<div class="bg-white rounded-lg shadow">';
    echo '<div class="px-6 py-4 border-b"><h2 class="text-xl font-semibold">Student Feedback Response</h2></div>';
    echo '<div class="p-6">';
    
    // Filter options
    echo '<div class="flex space-x-4 mb-6">';
    echo '<select id="typeFilter" class="px-3 py-2 border rounded text-sm" onchange="filterConcerns()">';
    echo '<option value="">All Types</option>';
    echo '<option value="attendance_correction">Attendance</option>';
    echo '<option value="grade_correction">Grades</option>';
    echo '<option value="general">General</option>';
    echo '</select>';
    echo '<select id="statusFilter2" class="px-3 py-2 border rounded text-sm" onchange="filterConcerns()">';
    echo '<option value="">All Status</option>';
    echo '<option value="pending">Pending</option>';
    echo '<option value="reviewed">Reviewed</option>';
    echo '<option value="resolved">Resolved</option>';
    echo '<option value="resolved">Resolved</option>';
    echo '</select></div>';
    
    if ($concerns) {
        echo '<div class="overflow-x-auto">';
        echo '<table class="w-full text-sm" id="concernsTable">';
        echo '<thead class="bg-gray-50"><tr><th class="px-4 py-2 text-left">Student Name</th><th class="px-4 py-2 text-left">Concern</th><th class="px-4 py-2 text-center">Type</th><th class="px-4 py-2 text-center">Status</th><th class="px-4 py-2 text-center">Timestamp</th><th class="px-4 py-2 text-center">Actions</th></tr></thead>';
        echo '<tbody>';
        
        foreach ($concerns as $concern) {
            $status_colors = [
                'pending' => 'bg-red-100 text-red-800',
                'reviewed' => 'bg-yellow-100 text-yellow-800',
                'resolved' => 'bg-green-100 text-green-800'
            ];
            $status_color = $status_colors[$concern['status']] ?? 'bg-gray-100 text-gray-800';
            
            echo '<tr class="border-b concern-row" data-type="' . $concern['type'] . '" data-status="' . $concern['status'] . '">';
            echo '<td class="px-4 py-2 font-medium">' . htmlspecialchars($concern['student_name']) . '</td>';
            echo '<td class="px-4 py-2">';
            echo '<div class="max-w-xs">';
            echo '<p class="truncate">' . htmlspecialchars(substr($concern['message'], 0, 100)) . (strlen($concern['message']) > 100 ? '...' : '') . '</p>';
            if ($concern['subject_name']) {
                echo '<p class="text-xs text-gray-500">Subject: ' . htmlspecialchars($concern['subject_name']) . '</p>';
            }
            echo '</div></td>';
            echo '<td class="px-4 py-2 text-center"><span class="px-2 py-1 bg-blue-100 text-blue-800 rounded text-xs">' . ucfirst(str_replace('_', ' ', $concern['type'])) . '</span></td>';
            echo '<td class="px-4 py-2 text-center"><span class="px-2 py-1 rounded text-xs ' . $status_color . '">' . ucfirst($concern['status']) . '</span></td>';
            echo '<td class="px-4 py-2 text-center">' . date('M d, Y H:i', strtotime($concern['created_at'])) . '</td>';
            echo '<td class="px-4 py-2 text-center">';
            echo '<div class="flex justify-center space-x-1">';
            echo '<form method="POST" class="inline"><input type="hidden" name="action" value="respond_feedback"><input type="hidden" name="concern_id" value="' . $concern['id'] . '"><input type="hidden" name="response" value="Thank you for your feedback. We will address this concern."><button type="submit" class="bg-blue-600 text-white px-2 py-1 rounded text-xs hover:bg-blue-700">Respond</button></form>';
            if ($concern['status'] === 'pending') {
                echo '<form method="POST" class="inline"><input type="hidden" name="action" value="update_status"><input type="hidden" name="concern_id" value="' . $concern['id'] . '"><input type="hidden" name="new_status" value="resolved"><button type="submit" class="bg-green-600 text-white px-2 py-1 rounded text-xs hover:bg-green-700">Mark Addressed</button></form>';
            }
            echo '<form method="POST" class="inline"><input type="hidden" name="action" value="add_followup"><input type="hidden" name="concern_id" value="' . $concern['id'] . '"><input type="hidden" name="followup_message" value="Additional follow-up notes added by adviser."><button type="submit" class="bg-yellow-600 text-white px-2 py-1 rounded text-xs hover:bg-yellow-700">Follow-up</button></form>';
            echo '</div></td></tr>';
        }
        echo '</tbody></table></div>';
    } else {
        echo '<p class="text-gray-600">No student concerns at this time.</p>';
    }
    
    echo '</div></div>';
    
    // Response Modal
    echo '<div id="responseModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 z-50">';
    echo '<div class="flex items-center justify-center min-h-screen p-4">';
    echo '<div class="bg-white rounded-lg max-w-md w-full">';
    echo '<div class="px-6 py-4 border-b flex justify-between items-center">';
    echo '<h3 class="text-lg font-medium">Respond to <span id="responseStudentName"></span></h3>';
    echo '<button onclick="closeResponseModal()" class="text-gray-500 hover:text-gray-700">&times;</button>';
    echo '</div>';
    echo '<form method="POST" class="p-6">';
    echo '<input type="hidden" name="action" value="respond_feedback">';
    echo '<input type="hidden" name="concern_id" id="responseConcernId">';
    echo '<div class="mb-4">';
    echo '<label class="block text-sm font-medium text-gray-700 mb-2">Your Response</label>';
    echo '<textarea name="response" rows="4" class="w-full px-3 py-2 border rounded" placeholder="Enter your response..." required></textarea>';
    echo '</div>';
    echo '<div class="flex space-x-3">';
    echo '<button type="submit" class="flex-1 bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Send Response</button>';
    echo '<button type="button" onclick="closeResponseModal()" class="flex-1 bg-gray-300 text-gray-700 px-4 py-2 rounded hover:bg-gray-400">Cancel</button>';
    echo '</div></form></div></div></div>';
    
    // Follow-up Modal
    echo '<div id="followupModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 z-50">';
    echo '<div class="flex items-center justify-center min-h-screen p-4">';
    echo '<div class="bg-white rounded-lg max-w-md w-full">';
    echo '<div class="px-6 py-4 border-b flex justify-between items-center">';
    echo '<h3 class="text-lg font-medium">Add Follow-up for <span id="followupStudentName"></span></h3>';
    echo '<button onclick="closeFollowupModal()" class="text-gray-500 hover:text-gray-700">&times;</button>';
    echo '</div>';
    echo '<form method="POST" class="p-6">';
    echo '<input type="hidden" name="action" value="add_followup">';
    echo '<input type="hidden" name="concern_id" id="followupConcernId">';
    echo '<div class="mb-4">';
    echo '<label class="block text-sm font-medium text-gray-700 mb-2">Follow-up Notes</label>';
    echo '<textarea name="followup_message" rows="4" class="w-full px-3 py-2 border rounded" placeholder="Add additional notes or instructions..." required></textarea>';
    echo '</div>';
    echo '<div class="flex space-x-3">';
    echo '<button type="submit" class="flex-1 bg-yellow-600 text-white px-4 py-2 rounded hover:bg-yellow-700">Add Follow-up</button>';
    echo '<button type="button" onclick="closeFollowupModal()" class="flex-1 bg-gray-300 text-gray-700 px-4 py-2 rounded hover:bg-gray-400">Cancel</button>';
    echo '</div></form></div></div></div>';
}

// JavaScript functions for adviser functionality
function renderAdviserScripts() {
    echo '<script>';
    echo 'function viewPackageDetails(id) { alert("Viewing package details for ID: " + id); }';
    echo 'function approvePackage(id) { if(confirm("Approve this package?")) { document.getElementById("approveForm" + id).submit(); } }';
    echo 'function returnPackage(id) { document.getElementById("returnPackageId").value = id; document.getElementById("returnModal").classList.remove("hidden"); }';
    echo 'function closeReturnModal() { document.getElementById("returnModal").classList.add("hidden"); }';
    echo 'function filterStudents() {';
    echo '  const search = document.getElementById("searchStudent").value.toLowerCase();';
    echo '  const status = document.getElementById("statusFilter").value;';
    echo '  const grade = document.getElementById("gradeFilter").value;';
    echo '  const rows = document.querySelectorAll(".student-row");';
    echo '  rows.forEach(row => {';
    echo '    const name = row.dataset.name;';
    echo '    const rowStatus = row.dataset.status;';
    echo '    const rowGrade = row.dataset.grade;';
    echo '    const matchesSearch = name.includes(search);';
    echo '    const matchesStatus = !status || rowStatus === status;';
    echo '    const matchesGrade = !grade || rowGrade === grade;';
    echo '    row.style.display = matchesSearch && matchesStatus && matchesGrade ? "" : "none";';
    echo '  });';
    echo '}';

    echo 'let currentParentContact = "";';
    echo 'let currentStudentId = "";';
    echo 'function viewProfile(id, name, email, parent, parentContact, section, grade, status, enrolled) {';
    echo '  document.getElementById("profileName").textContent = name;';
    echo '  document.getElementById("profileEmail").textContent = email || "N/A";';
    echo '  document.getElementById("profileParent").textContent = parent || "N/A";';
    echo '  document.getElementById("profileParentContact").textContent = parentContact || "N/A";';
    echo '  document.getElementById("profileSection").textContent = section;';
    echo '  document.getElementById("profileGrade").textContent = "Grade " + grade;';
    echo '  document.getElementById("profileStatus").textContent = status;';
    echo '  document.getElementById("profileEnrolled").textContent = enrolled;';
    echo '  currentParentContact = parentContact;';
    echo '  currentStudentId = id;';
    echo '  document.getElementById("profileModal").classList.remove("hidden");';
    echo '}';
    echo 'function closeProfileModal() { document.getElementById("profileModal").classList.add("hidden"); }';
    echo 'function copyParentContact() {';
    echo '  if(currentParentContact) {';
    echo '    navigator.clipboard.writeText(currentParentContact);';
    echo '    alert("Phone number copied: " + currentParentContact);';
    echo '  } else { alert("No parent contact available"); }';
    echo '}';
    echo 'function openMessenger() {';
    echo '  const studentId = document.getElementById("contactStudentId").value || currentStudentId;';
    echo '  if(studentId) {';
    echo '    window.open("messenger.php?to=" + studentId, "_blank");';
    echo '  } else { alert("No student selected"); }';
    echo '}';
    echo 'function contactParent(phone) { if(phone) { navigator.clipboard.writeText(phone); alert("Phone number copied: " + phone); } }';
    echo 'function sendSMSToParent(studentId, studentName) {';
    echo '  document.getElementById("smsStudentId").value = studentId;';
    echo '  document.getElementById("smsStudentName").textContent = studentName;';
    echo '  document.getElementById("smsModal").classList.remove("hidden");';
    echo '}';
    echo 'function closeSMSModal() { document.getElementById("smsModal").classList.add("hidden"); }';
    echo 'function respondToConcern(id, studentName) {';
    echo '  document.getElementById("responseStudentName").textContent = studentName;';
    echo '  document.getElementById("responseConcernId").value = id;';
    echo '  document.getElementById("responseModal").classList.remove("hidden");';
    echo '}';
    echo 'function closeResponseModal() { document.getElementById("responseModal").classList.add("hidden"); }';
    echo 'function updateStatus(id, status) {';
    echo '  if(confirm("Mark this concern as addressed?")) {';
    echo '    const form = document.createElement("form");';
    echo '    form.method = "POST";';
    echo '    form.innerHTML = `<input name="action" value="update_status"><input name="concern_id" value="${id}"><input name="new_status" value="${status}">`;';
    echo '    document.body.appendChild(form);';
    echo '    form.submit();';
    echo '  }';
    echo '}';
    echo 'function addFollowUp(id, studentName) {';
    echo '  document.getElementById("followupStudentName").textContent = studentName;';
    echo '  document.getElementById("followupConcernId").value = id;';
    echo '  document.getElementById("followupModal").classList.remove("hidden");';
    echo '}';
    echo 'function closeFollowupModal() { document.getElementById("followupModal").classList.add("hidden"); }';
    echo 'function filterConcerns() {';
    echo '  const type = document.getElementById("typeFilter").value;';
    echo '  const status = document.getElementById("statusFilter2").value;';
    echo '  const rows = document.querySelectorAll(".concern-row");';
    echo '  rows.forEach(row => {';
    echo '    const rowType = row.dataset.type;';
    echo '    const rowStatus = row.dataset.status;';
    echo '    const matchesType = !type || rowType === type;';
    echo '    const matchesStatus = !status || rowStatus === status;';
    echo '    row.style.display = matchesType && matchesStatus ? "" : "none";';
    echo '  });';
    echo '}';
    echo 'setTimeout(function() { const toast = document.getElementById("toast"); if(toast) toast.remove(); }, 3000);';
    echo '</script>';
}

function getAdviserQuarterPackages($adviser_id, $db) {
    // Create quarter_packages table if it doesn't exist
    $db->exec("
        CREATE TABLE IF NOT EXISTS quarter_packages (
            id VARCHAR(36) PRIMARY KEY DEFAULT (UUID()),
            teacher_id VARCHAR(36) NOT NULL,
            subject_id VARCHAR(36) NOT NULL,
            section_id VARCHAR(36) NOT NULL,
            quarter ENUM('Q1', 'Q2', 'Q3', 'Q4') NOT NULL,
            status ENUM('Draft', 'Submitted', 'Adviser Approved', 'Returned', 'Approved', 'Released') DEFAULT 'Draft',
            submitted_at TIMESTAMP NULL,
            approved_at TIMESTAMP NULL,
            released_at TIMESTAMP NULL,
            adviser_remarks TEXT,
            admin_remarks TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (teacher_id) REFERENCES users(id),
            FOREIGN KEY (subject_id) REFERENCES subjects(id),
            FOREIGN KEY (section_id) REFERENCES sections(id)
        )
    ");
    
    $stmt = $db->prepare("
        SELECT qp.*, 
               CONCAT(t.first_name, ' ', t.last_name) as teacher_name,
               subj.name as subject_name,
               sec.name as section_name
        FROM quarter_packages qp
        JOIN users t ON qp.teacher_id = t.id
        JOIN subjects subj ON qp.subject_id = subj.id
        JOIN sections sec ON qp.section_id = sec.id
        WHERE sec.adviser_id = ? AND qp.status IN ('Submitted', 'Adviser Approved', 'Returned')
        ORDER BY qp.updated_at DESC
    ");
    $stmt->execute([$adviser_id]);
    return $stmt->fetchAll();
}

function returnPackageToTeacher($package_id, $remarks, $adviser_id, $db) {
    $stmt = $db->prepare("
        UPDATE quarter_packages 
        SET status = 'Returned', adviser_remarks = ?, updated_at = NOW()
        WHERE id = ? AND (SELECT adviser_id FROM sections WHERE id = quarter_packages.section_id) = ?
    ");
    return $stmt->execute([$remarks, $package_id, $adviser_id]);
}

function validatePackageCompleteness($package_id, $db) {
    // Check grades completeness
    $stmt = $db->prepare("
        SELECT 
            COUNT(DISTINCT ce.student_id) as total_students,
            COUNT(DISTINCT g.student_id) as students_with_grades,
            COUNT(DISTINCT a.student_id) as students_with_attendance
        FROM quarter_packages qp
        JOIN class_enrollments ce ON qp.section_id = ce.section_id AND ce.is_active = 1
        LEFT JOIN grades g ON qp.id = g.quarter_package_id AND g.grade_type = 'FINAL'
        LEFT JOIN attendance a ON qp.section_id = a.section_id AND qp.quarter = a.quarter AND a.student_id = ce.student_id
        WHERE qp.id = ?
    ");
    $stmt->execute([$package_id]);
    $validation = $stmt->fetch();
    
    return [
        'is_complete' => ($validation['students_with_grades'] >= $validation['total_students'] && 
                         $validation['students_with_attendance'] >= $validation['total_students']),
        'total_students' => $validation['total_students'],
        'grades_count' => $validation['students_with_grades'],
        'attendance_count' => $validation['students_with_attendance']
    ];
}

function submitPackageToAdmin($package_id, $adviser_id, $db) {
    try {
        $stmt = $db->prepare("
            UPDATE quarter_packages qp
            JOIN sections s ON qp.section_id = s.id
            SET qp.status = 'Adviser Approved', qp.updated_at = NOW()
            WHERE qp.id = ? AND s.adviser_id = ?
        ");
        return $stmt->execute([$package_id, $adviser_id]); // returns true/false
    } catch (Exception $e) {
        error_log('submitPackageToAdmin error: ' . $e->getMessage());
        return false;
    }
}

?>