<?php
session_start();

// Check if user is logged in and needs to agree to terms
$require_agreement = false;
if (isset($_SESSION['user_id'])) {
    require_once 'config/db-infinity.php';
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT terms_agreed, terms_version FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !$user['terms_agreed']) {
        $require_agreement = true;
    }
}

// Handle agreement submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agree'])) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }

    require_once 'config/db-infinity.php';
    $pdo = getDB();

    // Update user agreement status
    $stmt = $pdo->prepare("UPDATE users SET terms_agreed = 1, terms_version = '1.0', terms_agreed_at = NOW() WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);

    // Log agreement in audit table
    $stmt = $pdo->prepare("INSERT INTO terms_agreements (user_id, version, agreed_at, ip_address) VALUES (?, '1.0', NOW(), ?)");
    $stmt->execute([$_SESSION['user_id'], $_SERVER['REMOTE_ADDR']]);

    // Redirect to appropriate dashboard
    $role = $_SESSION['role'];
    switch ($role) {
        case 'ADMIN':
            header('Location: admin-dashboard.php');
            exit();
        case 'TEACHER':
            header('Location: teacher-dashboard.php');
            exit();
        case 'STUDENT':
            header('Location: student-dashboard.php');
            exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms of Use and Privacy Policy - Academia de San Martin</title>

    <link rel="icon" href="assets/images/logoadsm.jpg">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        .gradient-bg {
            background: linear-gradient(to right, #f8fafc, #e9ebeeff);
        }

        .glass-effect {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .terms-content {
            max-height: 60vh;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: #cbd5e0 #f7fafc;
        }

        .terms-content::-webkit-scrollbar {
            width: 6px;
        }

        .terms-content::-webkit-scrollbar-track {
            background: #f7fafc;
            border-radius: 3px;
        }

        .terms-content::-webkit-scrollbar-thumb {
            background: #cbd5e0;
            border-radius: 3px;
        }

        .terms-content::-webkit-scrollbar-thumb:hover {
            background: #a0aec0;
        }

        .animate-fade-in {
            animation: fadeIn 0.8s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>

<body class="gradient-bg">
    <!-- Header -->
    <header class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center">
                    <img src="assets/images/logo2.png" alt="School Logo" class="w-10 h-10 rounded-md object-contain mr-3">
                    <span class="text-lg font-semibold text-gray-900">Academia de San Martin</span>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="home.php" class="text-gray-600 hover:text-gray-900 transition">Home</a>
                    <?php if (!isset($_SESSION['user_id'])): ?>
                        <a href="login.php" class="text-blue-600 hover:text-blue-800 transition">Login</a>
                    <?php else: ?>
                        <span class="text-gray-600">Welcome, <?php echo htmlspecialchars($_SESSION['first_name']); ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <div class="min-h-screen py-8 px-4 sm:px-6 lg:px-8">
        <div class="max-w-4xl mx-auto">
            <div class="glass-effect rounded-2xl shadow-xl overflow-hidden animate-fade-in">

                <!-- Header Section -->
                <div class="bg-gradient-to-r from-blue-600 to-indigo-600 px-8 py-6">
                    <div class="text-center">
                        <img src="assets/images/logoadsm.jpg" alt="Academia de San Martin" class="w-16 h-16 mx-auto rounded-full shadow-md mb-4">
                        <h1 class="text-2xl font-bold text-white">Terms of Use and Data Privacy Agreement</h1>
                        <p class="text-blue-100 mt-2">Multifunctional Classroom Management Tool (MCMT)</p>
                        <div class="flex justify-center space-x-6 mt-4 text-sm text-blue-100">
                            <span><strong>Effective Date:</strong> <?php echo date('F j, Y'); ?></span>
                            <span><strong>Version:</strong> 1.0</span>
                        </div>
                    </div>
                </div>

                <!-- Terms Content -->
                <div class="p-8">
                    <div class="terms-content bg-gray-50 rounded-lg p-6 mb-6 border">
                        <div class="prose prose-sm max-w-none text-gray-800">

                            <?php
                            $userRole = isset($_SESSION['role']) ? $_SESSION['role'] : 'GENERAL';
                            ?>

                            <p class="mb-4">
                                <?php if ($userRole === 'ADMIN'): ?>
                                    These terms apply specifically to Administrators of the Multifunctional Classroom Management Tool (MCMT). As an Administrator, you have elevated access to manage users, sections, subjects, and system-wide academic records. By using this system, you agree to the terms below and acknowledge your additional responsibilities for data management and system integrity.
                                <?php elseif ($userRole === 'TEACHER'): ?>
                                    These terms apply specifically to Teachers and Advisers of the Multifunctional Classroom Management Tool (MCMT). As a Teacher, you are responsible for encoding grades, attendance, and providing feedback for your assigned subjects and sections. By using this system, you agree to the terms below and acknowledge your role in maintaining accurate academic records.
                                <?php elseif ($userRole === 'STUDENT'): ?>
                                    These terms apply specifically to Students of the Multifunctional Classroom Management Tool (MCMT). As a Student, you can view your released academic records including grades, attendance, and teacher feedback. By using this system, you agree to the terms below and acknowledge how your academic information is handled.
                                <?php else: ?>
                                    These terms apply to all MCMT users, including Administrators, Teachers, Advisers, and Students. MCMT is an official school system used to manage academic records such as grades, attendance, and teacher feedback. By using this system, you agree to the terms below and acknowledge how your information is handled.
                                <?php endif; ?>
                            </p>

                            <h3 class="text-lg font-semibold text-gray-900 mt-6 mb-3">1. Proper Use</h3>
                            <p class="mb-4">
                                <?php if ($userRole === 'ADMIN'): ?>
                                    As an Administrator, you will use MCMT for school management purposes only. You are responsible for maintaining system integrity and may not share administrative credentials, access unauthorized data, or misuse administrative privileges. You must ensure all user actions comply with school policies.
                                <?php elseif ($userRole === 'TEACHER'): ?>
                                    As a Teacher, you will use MCMT for academic record management purposes only. You will not share your account, access records outside your assigned subjects/sections, or misuse any system feature. You are responsible for the accuracy of data you input.
                                <?php elseif ($userRole === 'STUDENT'): ?>
                                    As a Student, you will use MCMT for viewing your academic records only. You will not share your account credentials, attempt to access other students' records, or misuse any system feature.
                                <?php else: ?>
                                    You will use MCMT for school purposes only. You will not share your account, pretend to be another user, try to access records that are not assigned to you, or misuse any system feature.
                                <?php endif; ?>
                            </p>

                            <h3 class="text-lg font-semibold text-gray-900 mt-6 mb-3">2. Accounts and Access</h3>
                            <p class="mb-4">
                                <?php if ($userRole === 'ADMIN'): ?>
                                    As an Administrator, you have full system access including user management, section/subject administration, and academic record oversight. You may perform all system functions and are responsible for maintaining appropriate access controls for other users.
                                <?php elseif ($userRole === 'TEACHER'): ?>
                                    As a Teacher, you have access to encode and manage academic records for your assigned subjects and sections. You may view student information within your assigned classes and submit records for approval.
                                <?php elseif ($userRole === 'STUDENT'): ?>
                                    As a Student, you can only view your own released academic records including grades, attendance, and teacher feedback. You cannot modify any data or access other students' information.
                                <?php else: ?>
                                    Access is based on role. You may only view and perform actions allowed for your assigned role. Students can view released academic records only.
                                <?php endif; ?>
                            </p>

                            <h3 class="text-lg font-semibold text-gray-900 mt-6 mb-3">3. Data Collected</h3>
                            <p class="mb-4">
                                <?php if ($userRole === 'ADMIN'): ?>
                                    MCMT collects and stores comprehensive system data including all user accounts, academic records, system logs, and administrative actions. This includes personal information of all users and detailed academic performance data.
                                <?php elseif ($userRole === 'TEACHER'): ?>
                                    MCMT collects and stores your account information and academic records you create/manage, including grades, attendance, teacher feedback, and student performance data for your assigned classes.
                                <?php elseif ($userRole === 'STUDENT'): ?>
                                    MCMT collects and stores your account information and academic records, including your grades, attendance records, and teacher feedback responses.
                                <?php else: ?>
                                    MCMT may collect and store account information and academic records, including grades, attendance, teacher feedback, and student feedback responses (if applicable).
                                <?php endif; ?>
                            </p>

                            <h3 class="text-lg font-semibold text-gray-900 mt-6 mb-3">4. Purpose of Processing</h3>
                            <p class="mb-4">
                                <?php if ($userRole === 'ADMIN'): ?>
                                    Your data is processed to support comprehensive school administration including user management, academic oversight, system maintenance, and ensuring compliance with educational standards and privacy regulations.
                                <?php elseif ($userRole === 'TEACHER'): ?>
                                    Your data is processed to support the encoding, validation, and management of academic records for your assigned subjects and sections, enabling proper student assessment and progress tracking.
                                <?php elseif ($userRole === 'STUDENT'): ?>
                                    Your data is processed to support the recording, validation, approval, and viewing of your academic records within the school system.
                                <?php else: ?>
                                    Your data is processed to support the encoding, validation, approval, release, and viewing of academic records within the school.
                                <?php endif; ?>
                            </p>

                            <h3 class="text-lg font-semibold text-gray-900 mt-6 mb-3">5. Data Sharing and Communication</h3>
                            <p class="mb-4">
                                <?php if ($userRole === 'ADMIN'): ?>
                                    As an Administrator, you have access to all system data. You are responsible for ensuring appropriate data sharing within the school and maintaining confidentiality. The system does not provide external communications.
                                <?php elseif ($userRole === 'TEACHER'): ?>
                                    Your data is accessible to authorized school personnel including administrators and other teachers with oversight responsibilities. Student data is shared appropriately within the educational context.
                                <?php elseif ($userRole === 'STUDENT'): ?>
                                    Your academic data is accessible to authorized school personnel including your teachers, advisers, and administrators. The system does not provide a parent portal and does not send external notifications.
                                <?php else: ?>
                                    MCMT data is accessible only to authorized school users based on role permissions. The system does not provide a parent portal and does not send SMS or email notifications.
                                <?php endif; ?>
                            </p>

                            <h3 class="text-lg font-semibold text-gray-900 mt-6 mb-3">6. Security Responsibilities</h3>
                            <p class="mb-4">
                                <?php if ($userRole === 'ADMIN'): ?>
                                    As an Administrator, you are responsible for system security and must maintain the highest standards of data protection. You must ensure all users follow security protocols and report any security concerns immediately.
                                <?php elseif ($userRole === 'TEACHER'): ?>
                                    You are responsible for maintaining the security of academic records. Keep your login credentials confidential, log out after use (especially on shared devices), and report any security concerns to administrators.
                                <?php elseif ($userRole === 'STUDENT'): ?>
                                    You are responsible for keeping your login credentials confidential and logging out after use, especially on shared devices. Report any security concerns to your teacher or administrator.
                                <?php else: ?>
                                    The system uses access controls to protect data. You are responsible for keeping your login credentials confidential and logging out after use, especially on shared devices.
                                <?php endif; ?>
                            </p>

                            <h3 class="text-lg font-semibold text-gray-900 mt-6 mb-3">7. Violations and School Discipline</h3>
                            <p class="mb-4">
                                <?php if ($userRole === 'ADMIN'): ?>
                                    As an Administrator, you are held to the highest standards. Misuse of administrative privileges may result in immediate account suspension and referral to school authorities for disciplinary action.
                                <?php elseif ($userRole === 'TEACHER'): ?>
                                    Teacher misconduct including unauthorized data access, inaccurate record keeping, or sharing confidential information may result in account suspension, performance reviews, and disciplinary action per school policies.
                                <?php elseif ($userRole === 'STUDENT'): ?>
                                    Student violations including account sharing, unauthorized access attempts, or inappropriate use may result in account suspension, academic penalties, and disciplinary action per school rules.
                                <?php else: ?>
                                    If a user misuses MCMT (for example: sharing an account, trying to view other people's records, changing data without permission, or posting inappropriate content), the school may do any of the following based on school rules:
                                <?php endif; ?>
                            </p>
                            <ul class="list-disc list-inside ml-4 mb-4 space-y-1">
                                <li>Give a warning and require the user to correct the behavior</li>
                                <li>Temporarily block the user's MCMT account</li>
                                <li>Permanently deactivate the user's MCMT account</li>
                                <li>Refer the case to school authorities (Principal/Discipline Office) for proper disciplinary or administrative action</li>
                            </ul>

                            <h3 class="text-lg font-semibold text-gray-900 mt-6 mb-3">8. Updates to Terms</h3>
                            <p class="mb-4">
                                The school may update these terms when needed. You may be required to accept a new version to continue using MCMT. <?php if ($userRole === 'ADMIN'): ?>As an Administrator, you will be responsible for communicating term updates to other users.<?php endif; ?>
                            </p>

                        </div>
                    </div>

                    <!-- Agreement Section -->
                    <?php if ($require_agreement || !isset($_SESSION['user_id'])): ?>
                        <form method="POST" action="" class="space-y-4">
                            <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                <div class="flex items-start space-x-3">
                                    <input type="checkbox"
                                           id="agree_terms"
                                           name="agree_terms"
                                           required
                                           class="mt-1 h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                                    <label for="agree_terms" class="text-sm text-gray-700">
                                        <strong>I have read and agree to the MCMT Terms of Use.</strong>
                                    </label>
                                </div>

                                <div class="flex items-start space-x-3 mt-3">
                                    <input type="checkbox"
                                           id="agree_privacy"
                                           name="agree_privacy"
                                           required
                                           class="mt-1 h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                                    <label for="agree_privacy" class="text-sm text-gray-700">
                                        <strong>I acknowledge the Data Privacy Notice and consent to the processing of my data for academic record purposes.</strong>
                                    </label>
                                </div>
                            </div>

                            <div class="flex justify-center space-x-4">
                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <button type="submit"
                                            name="agree"
                                            class="bg-blue-600 text-white px-8 py-3 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition transform hover:scale-105">
                                        <i class="bi bi-check-circle mr-2"></i>
                                        Agree and Continue
                                    </button>
                                <?php else: ?>
                                    <a href="login.php" class="bg-gray-600 text-white px-8 py-3 rounded-lg hover:bg-gray-700 transition">
                                        <i class="bi bi-arrow-left mr-2"></i>
                                        Back to Login
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="text-center">
                            <div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-4">
                                <i class="bi bi-check-circle-fill text-green-600 text-2xl mb-2"></i>
                                <p class="text-green-800 font-medium">You have already agreed to the Terms of Use and Privacy Policy.</p>
                                <p class="text-green-600 text-sm mt-1">Last agreed: Version 1.0</p>
                            </div>
                            <a href="<?php
                                switch ($_SESSION['role']) {
                                    case 'ADMIN': echo 'admin-dashboard.php'; break;
                                    case 'TEACHER': echo 'teacher-dashboard.php'; break;
                                    case 'STUDENT': echo 'student-dashboard.php'; break;
                                    default: echo 'home.php';
                                }
                            ?>" class="inline-flex items-center bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition">
                                <i class="bi bi-house-door mr-2"></i>
                                Go to Dashboard
                            </a>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gray-100 border-t mt-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
            <div class="text-center text-sm text-gray-600">
                <p>&copy; <?php echo date('Y'); ?> Academia de San Martin. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="assets/js/mobile-responsive-all.js"></script>
    <script>
        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            if (form) {
                form.addEventListener('submit', function(e) {
                    const termsCheckbox = document.getElementById('agree_terms');
                    const privacyCheckbox = document.getElementById('agree_privacy');

                    if (!termsCheckbox.checked || !privacyCheckbox.checked) {
                        e.preventDefault();
                        alert('Please check both agreement boxes to continue.');
                        return false;
                    }
                });
            }
        });
    </script>

</body>
</html>
