<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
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

// Handle login submission
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once 'config/db-infinity.php';

    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email AND status = 'ACTIVE'");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['lrn'] = $user['lrn'] ?? '';

            // Check if user has agreed to terms
            if (!isset($user['terms_agreed']) || !$user['terms_agreed']) {
                // Redirect to terms agreement page
                header('Location: terms-privacy.php');
                exit();
            }

            // Redirect based on role
            switch ($user['role']) {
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
        } else {
            $error = 'Invalid email or password.';
        }
    } catch (PDOException $e) {
        $error = 'Database error: ' . $e->getMessage();
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Academia de San Martin</title>

    <link rel="icon" href="assets/images/logoadsm.jpg">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        /* Background */
        .gradient-bg {
            background: linear-gradient(to right, #f8fafc, #e9ebeeff);
        }

        /* Card */
        .glass-effect {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .login-container {
            min-height: 100vh;
            background: linear-gradient(135deg, rgba(30, 58, 138, 0.8) 0%, rgba(30, 64, 175, 0.5) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Animations */
        .animate-fade-in {
            animation: fadeIn 0.8s ease-in-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .animate-pulse-slow {
            animation: pulse 3s infinite;
        }
    </style>
</head>

<body class="gradient-bg">

    <!-- Back to Home -->
    <div class="fixed top-4 left-4 z-50">
        <a href="home.php" class="flex items-center text-white hover:text-gray-900 transition">
            <i class="bi bi-arrow-left mr-2"></i>
            Back to Home
        </a>
    </div>

    <div class="login-container">
        <div class="w-full max-w-md p-8 space-y-8 glass-effect rounded-2xl shadow-xl animate-fade-in">

            <!-- Logo -->
            <div class="text-center">
                <img src="assets/images/logoadsm.jpg"
                     alt="Academia de San Martin"
                     class="w-24 h-24 mx-auto rounded-full shadow-md animate-pulse-slow">
                <h2 class="mt-6 text-3xl font-bold text-gray-800">Academia de San Martin</h2>
                <p class="mt-2 text-sm text-gray-600">Classroom Management System</p>
            </div>

            <!-- Login Form -->
            <form class="mt-8 space-y-6" method="POST" action="">
                <div class="space-y-4">

                    <!-- Email -->
                    <div>
                        <label for="email" class="sr-only">Email</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="bi bi-envelope text-gray-400"></i>
                            </div>
                            <input id="email"
                                   name="email"
                                   type="email"
                                   required
                                   class="w-full pl-10 pr-3 py-3 rounded-lg border border-gray-300 text-gray-900
                                          focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500
                                          transition"
                                   placeholder="Email address">
                        </div>
                    </div>

                    <!-- Password -->
                    <div>
                        <label for="password" class="sr-only">Password</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="bi bi-lock text-gray-400"></i>
                            </div>
                            <input id="password"
                                   name="password"
                                   type="password"
                                   required
                                   class="w-full pl-10 pr-10 py-3 rounded-lg border border-gray-300 text-gray-900
                                          focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500
                                          transition"
                                   placeholder="Password">
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                                <button type="button"
                                        onclick="togglePassword()"
                                        class="text-gray-400 hover:text-gray-600">
                                    <i class="bi bi-eye" id="toggleIcon"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Remember + Forgot -->
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <input id="remember-me"
                               name="remember-me"
                               type="checkbox"
                               class="h-4 w-4 text-indigo-600 border-gray-300 rounded">
                        <label for="remember-me" class="ml-2 text-sm text-gray-600">
                            Remember me
                        </label>
                    </div>

                    <a href="auth/password.php?step=forgot"
                        class="text-sm text-indigo-600 hover:text-indigo-800 transition">
                        Forgot password?
                    </a>
                </div>

                <!-- Submit -->
                <button type="submit"
                        class="w-full flex justify-center py-3 px-4 rounded-lg text-white
                               bg-indigo-600 hover:bg-indigo-700
                               focus:outline-none focus:ring-2 focus:ring-indigo-500
                               transition transform hover:scale-105">
                    <i class="bi bi-box-arrow-in-right mr-2"></i>
                    Sign in
                </button>

                <!-- Error Message -->
                <?php if (!empty($error)): ?>
                    <div class="p-3 bg-red-100 border border-red-400 text-red-700 rounded-lg text-sm">
                        <i class="bi bi-exclamation-circle mr-1"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <!-- Success Message -->
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="p-3 bg-green-100 border border-green-400 text-green-700 rounded-lg text-sm">
                        <i class="bi bi-check-circle-fill mr-1"></i>
                        <?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
                    </div>
                <?php endif; ?>

                <!-- Session Timeout -->
                <?php if (isset($_GET['timeout'])): ?>
                    <div class="p-3 bg-yellow-100 border border-yellow-400 text-yellow-700 rounded-lg text-sm">
                        <i class="bi bi-clock-history mr-1"></i>
                        Your session has expired. Please log in again.
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <script src="assets/js/mobile-responsive-all.js"></script>
    <script>
        function togglePassword() {
            const password = document.getElementById("password");
            const icon = document.getElementById("toggleIcon");

            if (password.type === "password") {
                password.type = "text";
                icon.className = "bi bi-eye-slash";
            } else {
                password.type = "password";
                icon.className = "bi bi-eye";
            }
        }
    </script>

</body>
</html>
