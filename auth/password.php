<?php
session_start();

// ===== Includes =====
require_once '../config/db-infinity.php';
require_once '../auth/security.php';   // sanitizeInput, CSRF, etc.
require_once '../auth/middleware.php'; // helper functions like isStudent/isTeacher
require_once '../auth/gmail.php';      // Gmail sending functions

$pdo = getDB();
$step = $_GET['step'] ?? 'forgot';

// Set proper timezone
date_default_timezone_set('Asia/Manila');

// ===== Handle session messages =====
$message = '';
$messageType = 'info';
if (isset($_SESSION['error_message'])) {
    $message = $_SESSION['error_message'];
    $messageType = 'error';
    unset($_SESSION['error_message']);
} elseif (isset($_SESSION['success_message'])) {
    $message = $_SESSION['success_message'];
    $messageType = 'success';
    unset($_SESSION['success_message']);
}

// ===== Generate CSRF token =====
$csrf_token = generateCSRFToken();


// ===== Handle POST =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) die("Invalid CSRF token.");

    $identifier = sanitizeInput($_POST['identifier'] ?? '');

    // ---- FORGOT STEP ----
    if ($step === 'forgot') {

        if (strpos($identifier, '@') !== false) {
            // ----- TEACHER/ADMIN FLOW -----
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :id AND role IN ('TEACHER','ADMIN') AND status='ACTIVE'");
            $stmt->execute(['id' => $identifier]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                $otp = rand(100000, 999999);
                $otp_expiry = date('Y-m-d H:i:s', time() + 10 * 60); // 10 minutes from now
                $stmt = $pdo->prepare("UPDATE users SET otp_code=?, otp_expiry=? WHERE id=?");
                $stmt->execute([$otp, $otp_expiry, $user['id']]);

                $_SESSION['otp_user_id'] = $user['id'];
                if(sendOtpEmail($user['email'], $otp)) {
                    $_SESSION['success_message'] = "OTP sent to your email.";
                    header('Location: ?step=otp'); exit();
                } else {
                    $_SESSION['error_message'] = "Failed to send OTP. Contact admin.";
                    header('Location: ?step=forgot'); exit();
                }
            } else {
                $_SESSION['error_message'] = "Invalid email or account not active.";
                header('Location: ?step=forgot'); exit();
            }

        } else {
            // ----- STUDENT LRN FLOW -----
            $stmt = $pdo->prepare("SELECT * FROM users WHERE lrn = :id AND role='STUDENT' AND status='ACTIVE'");
            $stmt->execute(['id' => $identifier]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                $token = bin2hex(random_bytes(16));
                $expiry = date('Y-m-d H:i:s', time() + 30 * 60); // 30 minutes from now
                $stmt = $pdo->prepare("UPDATE users SET reset_token=?, reset_token_expiry=? WHERE id=?");
                $stmt->execute([$token, $expiry, $user['id']]);

                $_SESSION['reset_user_id'] = $user['id'];
                $_SESSION['reset_token'] = $token;
                header('Location: ?step=reset'); exit();
            } else {
                $_SESSION['error_message'] = "LRN not found or account not active.";
                header('Location: ?step=forgot'); exit();
            }
        }
    }

    // ---- OTP STEP ----
    elseif ($step === 'otp') {
        $otp_input = sanitizeInput($_POST['otp'] ?? '');
        $user_id = $_SESSION['otp_user_id'] ?? null;

        if ($user_id) {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id=? AND otp_code=? AND otp_expiry >= ?");
            $stmt->execute([$user_id, $otp_input, date('Y-m-d H:i:s')]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                unset($_SESSION['otp_user_id']);
                $_SESSION['reset_user_id'] = $user['id'];
                header('Location: ?step=reset'); exit();
            } else {
                $_SESSION['error_message'] = "Invalid or expired OTP.";
                header('Location: ?step=otp'); exit();
            }
        } else {
            $_SESSION['error_message'] = "OTP session expired. Start over.";
            header('Location: ?step=forgot'); exit();
        }
    }

    // ---- RESET PASSWORD STEP ----
    elseif ($step === 'reset') {
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm'] ?? '';
        $user_id = $_SESSION['reset_user_id'] ?? null;

        if (!$user_id) {
            $_SESSION['error_message'] = "Invalid reset session. Please start again.";
            header('Location: ?step=forgot'); exit();
        }

        // Get user info
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            $_SESSION['error_message'] = "User not found.";
            header('Location: ?step=forgot'); exit();
        }

        // For students, validate reset token
        if ($user['role'] === 'STUDENT') {
            $token = $_SESSION['reset_token'] ?? null;
            if (!$token || $token !== $user['reset_token'] || strtotime($user['reset_token_expiry']) < time()) {
                $_SESSION['error_message'] = "Invalid or expired reset token.";
                header('Location: ?step=forgot'); exit();
            }
        }
        // Validate password server-side (in case JS is bypassed)
        $validationErrors = [];
        if (strlen($password) < 8) $validationErrors[] = "Password must be at least 8 characters.";
        if (!preg_match('/[A-Z]/', $password)) $validationErrors[] = "Password must contain at least one uppercase letter.";
        if (!preg_match('/[a-z]/', $password)) $validationErrors[] = "Password must contain at least one lowercase letter.";
        if (!preg_match('/[0-9]/', $password)) $validationErrors[] = "Password must contain at least one number.";
        if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?]/', $password)) $validationErrors[] = "Password must contain at least one special character.";

        if (!empty($validationErrors)) {
            $_SESSION['error_message'] = implode('<br>', $validationErrors);
            header('Location: ?step=reset'); exit();
        }

        if ($password !== $confirm) {
            $_SESSION['error_message'] = "Passwords do not match.";
            header('Location: ?step=reset'); exit();
        }

        // Update password
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password=?, reset_token=NULL, reset_token_expiry=NULL, otp_code=NULL, otp_expiry=NULL WHERE id=?");
        $stmt->execute([$hash, $user_id]);

        // Clear session and redirect
        unset($_SESSION['reset_user_id'], $_SESSION['reset_token']);
        $_SESSION['success_message'] = "Password reset successfully!";
        header('Location: ?step=done'); exit();
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Password Recovery - Academia de San Martin</title>
<link rel="icon" href="../assets/images/logoadsm.jpg">
<link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
<style>
    body {
        background: linear-gradient(135deg, rgba(30,58,138,0.8) 0%, rgba(30,64,175,0.5) 100%);
    }
    .glass-card {
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(0, 0, 0, 0.05);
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
<body class="flex items-center justify-center min-h-screen">

<div class="w-full max-w-md p-8 glass-card rounded-2xl shadow-xl animate-fade-in">

    <div class="text-center mb-6">
        <img src="../assets/images/logoadsm.jpg" alt="Logo" class="w-20 h-20 mx-auto rounded-full shadow-md">
        <h2 class="mt-4 text-2xl font-bold text-gray-800">Password Recovery</h2>
        <p class="text-gray-600 text-sm">Academia de San Martin</p>
    </div>

    <!-- Message Display -->
    <?php if(!empty($message)): ?>
        <div class="p-3 mb-4 text-sm <?php echo isset($_SESSION['success_message']) ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700'; ?> rounded flex items-center">
            <i class="bi <?php echo isset($_SESSION['success_message']) ? 'bi-check-circle-fill' : 'bi-exclamation-circle'; ?> mr-2"></i>
            <?php echo $message; ?>
        </div>
    <?php unset($_SESSION['success_message']); endif; ?>

    <!-- FORGOT STEP -->
    <?php if($step === 'forgot'): ?>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="bi bi-envelope text-gray-400"></i>
                </div>
                <input type="text" name="identifier" placeholder="LRN or Email" required
                    class="w-full pl-10 pr-3 py-3 rounded-lg border border-gray-300 text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>
            <button type="submit" class="w-full py-2 px-4 bg-indigo-600 text-white rounded hover:bg-indigo-700 flex justify-center items-center">
                <i class="bi bi-envelope mr-2"></i> Send
            </button>
        </form>

    <!-- OTP STEP -->
    <?php elseif($step === 'otp'): ?>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="bi bi-key text-gray-400"></i>
                </div>
                <input type="text" name="otp" placeholder="Enter OTP" required
                    class="w-full pl-10 pr-3 py-3 rounded-lg border border-gray-300 text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
            </div>
            <button type="submit" class="w-full py-2 px-4 bg-indigo-600 text-white rounded hover:bg-indigo-700 flex justify-center items-center">
                <i class="bi bi-shield-lock-fill mr-2"></i> Verify OTP
            </button>
        </form>

    <!-- RESET PASSWORD STEP -->
    <?php elseif($step === 'reset'): ?>
        <form method="POST" class="space-y-4" id="resetForm">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="bi bi-lock text-gray-400"></i>
                </div>
                <input id="password" type="password" name="password" placeholder="New Password" required
                    class="w-full pl-10 pr-10 py-3 rounded-lg border border-gray-300 text-gray-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500">
                <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                    <button type="button" onclick="togglePassword()" class="text-gray-400 hover:text-gray-600">
                        <i class="bi bi-eye" id="toggleIcon"></i>
                    </button>
                </div>
            </div>

            <!-- Error message container -->
            <div id="passwordErrors" class="text-sm text-red-600"></div>

            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="bi bi-lock text-gray-400"></i>
                </div>
                <input id="confirm" type="password" name="confirm" placeholder="Confirm Password" required
                    class="w-full pl-10 pr-3 py-3 rounded-lg border border-gray-300 text-gray-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500">
            </div>
            <div id="confirmError" class="text-sm text-red-600"></div>

            <button type="submit" class="w-full py-2 px-4 bg-green-600 text-white rounded hover:bg-green-700 flex justify-center items-center">
                <i class="bi bi-check-circle-fill mr-2"></i> Reset Password
            </button>
        </form>

    <!-- DONE STEP -->
    <?php elseif($step === 'done'): ?>
        <div class="text-center text-green-700 font-semibold">
            <i class="bi bi-check-circle-fill text-3xl mb-2"></i>
            <p>Password has been reset successfully!</p>
            <a href="../login.php" class="text-indigo-600 hover:underline mt-2 inline-block">Go to Login</a>
        </div>
    <?php endif; ?>

    <div class="text-center mt-4">
        <a href="../home.php" class="text-indigo-600 hover:underline">Back to Home</a>
    </div>

</div>

<script>
    function togglePassword() {
        const password = document.getElementById("password");
        const icon = document.getElementById("toggleIcon");
        if(password.type === "password"){
            password.type = "text";
            icon.className = "bi bi-eye-slash";
        } else {
            password.type = "password";
            icon.className = "bi bi-eye";
        }
    }

    // Real-time validation
    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('confirm');
    const passwordErrors = document.getElementById('passwordErrors');
    const confirmError = document.getElementById('confirmError');

    function checkPassword() {
        const val = passwordInput.value;
        let errors = [];

        if(val.length < 8) errors.push("At least 8 characters");
        if(!/[A-Z]/.test(val)) errors.push("At least one uppercase letter");
        if(!/[a-z]/.test(val)) errors.push("At least one lowercase letter");
        if(!/[0-9]/.test(val)) errors.push("At least one number");
        if(!/[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(val)) errors.push("At least one special character");

        passwordErrors.innerHTML = errors.join('<br>');

        // Check confirmation
        if(confirmInput.value && val !== confirmInput.value){
            confirmError.textContent = "Passwords do not match";
        } else {
            confirmError.textContent = "";
        }
    }

    function checkConfirm() {
        if(confirmInput.value !== passwordInput.value){
            confirmError.textContent = "Passwords do not match";
        } else {
            confirmError.textContent = "";
        }
    }

    passwordInput.addEventListener('input', checkPassword);
    confirmInput.addEventListener('input', checkConfirm);
</script>

</body>
</html>
