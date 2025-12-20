<?php
session_start();

// ===== Includes =====
require_once '../config/db-infinity.php';
require_once '../auth/security.php';   // sanitizeInput, CSRF, etc.
require_once '../auth/middleware.php'; // helper functions like isStudent/isTeacher
require_once '../auth/gmail.php';      // Gmail sending functions

$pdo = getDB();
$step = $_GET['step'] ?? 'forgot';
// Handle session messages
$message = '';
if (isset($_SESSION['error_message'])) {
    $message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// Clear message on page reload (GET request)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if(isset($_SESSION['error_message'])) {
        $message = $_SESSION['error_message'];
        unset($_SESSION['error_message']);
    } elseif(isset($_SESSION['success_message'])) {
        $message = $_SESSION['success_message'];
        unset($_SESSION['success_message']);
    }
}

// Generate CSRF token for the forms
$csrf_token = generateCSRFToken();

// Password validation function
function validatePassword($password) {
    $errors = [];

    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters long.";
    }

    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = "Password must contain at least one uppercase letter.";
    }

    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = "Password must contain at least one lowercase letter.";
    }

    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number.";
    }

    if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?]/', $password)) {
        $errors[] = "Password must contain at least one special character.";
    }

    return $errors;
}

// ===== Handle POST =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRFToken($_POST['csrf_token'] ?? '')) die("Invalid CSRF token.");

    $identifier = sanitizeInput($_POST['identifier'] ?? '');
    
    if ($step === 'forgot') {
        if (strpos($identifier, '@') !== false) {
            // ===== EMAIL FLOW (TEACHER/ADMIN) =====
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :id AND role IN ('TEACHER','ADMIN') AND status='ACTIVE'");
            $stmt->execute(['id' => $identifier]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                $otp = rand(100000, 999999);
                $otp_expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                $stmt = $pdo->prepare("UPDATE users SET otp_code=?, otp_expiry=? WHERE id=?");
                $stmt->execute([$otp, $otp_expiry, $user['id']]);

                $_SESSION['otp_user_id'] = $user['id'];
                if(sendOtpEmail($user['email'], $otp)) {
                    $message = "OTP sent to your email.";
                    $step = 'otp';
                } else {
                    $message = "Failed to send OTP. Contact admin.";
                }
            } else {
                $message = "Invalid email or account not active.";
            }
        } else {
            // ===== LRN FLOW (STUDENT) =====
            $stmt = $pdo->prepare("SELECT * FROM users WHERE lrn = :id AND role='STUDENT' AND status='ACTIVE'");
            $stmt->execute(['id' => $identifier]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                $token = bin2hex(random_bytes(16));
                $expiry = date('Y-m-d H:i:s', strtotime('+30 minutes'));
                $stmt = $pdo->prepare("UPDATE users SET reset_token=?, reset_token_expiry=? WHERE id=?");
                $stmt->execute([$token, $expiry, $user['id']]);

                $_SESSION['reset_user_id'] = $user['id'];
                $_SESSION['reset_token'] = $token;
                $step = 'reset';
            } else {
                $_SESSION['error_message'] = "LRN not found or account not active.";
                $step = 'forgot'; // <-- stay on forgot page
            }
        }

    } elseif ($step === 'otp') {
        $otp_input = sanitizeInput($_POST['otp'] ?? '');
        $user_id = $_SESSION['otp_user_id'] ?? null;

        if ($user_id) {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id=? AND otp_code=? AND otp_expiry > NOW()");
            $stmt->execute([$user_id, $otp_input]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                unset($_SESSION['otp_user_id']);
                $_SESSION['reset_user_id'] = $user['id'];
                $step = 'reset';
            } else {
                $message = "Invalid or expired OTP.";
            }
        }

    } elseif ($step === 'reset') {
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm'] ?? '';
        $user_id = $_SESSION['reset_user_id'] ?? null;

        if (!$user_id) {
            $_SESSION['error_message'] = "Invalid reset session. Please start the password reset process again.";
            header('Location: ?step=forgot');
            exit();
        }

        // For students, verify reset token
        $stmt = $pdo->prepare("SELECT role, reset_token, reset_token_expiry FROM users WHERE id=?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $_SESSION['error_message'] = "User not found.";
            header('Location: ?step=forgot');
            exit();
        }

        if ($user['role'] === 'STUDENT') {
            $token = $_SESSION['reset_token'] ?? null;
            if (!$token || $token !== $user['reset_token'] || strtotime($user['reset_token_expiry']) < time()) {
                $_SESSION['error_message'] = "Invalid or expired reset token.";
                header('Location: ?step=forgot');
                exit();
            }
        }

        $validationErrors = validatePassword($password);
        if (!empty($validationErrors)) {
            $_SESSION['error_message'] = implode('<br>', $validationErrors);
            header('Location: ?step=reset');
            exit();
        } elseif ($password !== $confirm) {
            $_SESSION['error_message'] = "Passwords do not match.";
            header('Location: ?step=reset');
            exit();
        } else {
            try {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password=?, reset_token=NULL, reset_token_expiry=NULL, otp_code=NULL, otp_expiry=NULL WHERE id=?");
                $stmt->execute([$hash, $user_id]);
                if ($stmt->rowCount() > 0) {
                    unset($_SESSION['reset_user_id'], $_SESSION['reset_token']);
                    $_SESSION['success_message'] = 'Password reset successfully!';
                    $message = $_SESSION['success_message']; // important for toast
                    $step = 'done';
                } else {
                    $_SESSION['error_message'] = 'Failed to update password. User not found or no changes made.';
                    $step = 'reset';
                }
            } catch (PDOException $e) {
                $_SESSION['error_message'] = 'An error occurred while resetting the password. Please try again.';
                $step = 'reset';
            }
        }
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
    body { background: linear-gradient(to right, #f8fafc, #e9ebee); }
    .glass-card {
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(8px);
        border: 1px solid rgba(0, 0, 0, 0.05);
    }
    .animate-fade-in {
        animation: fadeIn 0.8s ease-in-out;
    }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
</style>
</head>
<body class="flex items-center justify-center min-h-screen">

<div class="w-full max-w-md p-8 glass-card rounded-2xl shadow-xl animate-fade-in">

    <div class="text-center mb-6">
        <img src="../assets/images/logoadsm.jpg" alt="Logo" class="w-20 h-20 mx-auto rounded-full shadow-md animate-pulse-slow">
        <h2 class="mt-4 text-2xl font-bold text-gray-800">Password Recovery</h2>
        <p class="text-gray-600 text-sm">Academia de San Martin</p>
    </div>

    <?php if(!empty($message)): ?>
    <div class="p-3 mb-4 text-sm <?php echo isset($_SESSION['success_message']) ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700'; ?> rounded flex items-center">
        <i class="bi <?php echo isset($_SESSION['success_message']) ? 'bi-check-circle-fill' : 'bi-exclamation-circle'; ?> mr-2"></i>
        <?php echo $message; ?>
    </div>
    <?php unset($_SESSION['success_message']); endif; ?>


    <?php if($step === 'forgot'): ?>
        <form method="POST" action="?step=forgot" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <div>
                <label for="identifier" class="sr-only">LRN (Students) or Email (Teacher/Admin)</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="bi bi-envelope text-gray-400"></i>
                    </div>
                    <input id="identifier"
                           name="identifier"
                           type="text"
                           required
                           class="w-full pl-10 pr-3 py-3 rounded-lg border border-gray-300 text-gray-900
                                  focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500
                                  transition"
                           placeholder="LRN or Email">
                </div>
            </div>
            <button type="submit" class="w-full py-2 px-4 bg-indigo-600 text-white rounded hover:bg-indigo-700 flex justify-center items-center">
                <i class="bi bi-envelope mr-2"></i> Send
            </button>
        </form>

    <?php elseif($step === 'otp'): ?>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <div>
                <label for="otp" class="sr-only">Enter OTP sent to your email</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="bi bi-key text-gray-400"></i>
                    </div>
                    <input id="otp"
                           name="otp"
                           type="text"
                           required
                           class="w-full pl-10 pr-3 py-3 rounded-lg border border-gray-300 text-gray-900
                                  focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500
                                  transition"
                           placeholder="Enter OTP">
                </div>
            </div>
            <button type="submit" class="w-full py-2 px-4 bg-indigo-600 text-white rounded hover:bg-indigo-700 flex justify-center items-center">
                <i class="bi bi-shield-lock-fill mr-2"></i> Verify OTP
            </button>
        </form>

    <?php elseif($step === 'reset'): ?>
        <form method="POST" action="?step=reset" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <div>
                <label for="password" class="sr-only">New Password</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="bi bi-lock text-gray-400"></i>
                    </div>
                    <input id="password"
                           name="password"
                           type="password"
                           required
                           class="w-full pl-10 pr-10 py-3 rounded-lg border border-gray-300 text-gray-900
                                  focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500
                                  transition"
                           placeholder="New Password">
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center">
                        <button type="button"
                                onclick="togglePassword()"
                                class="text-gray-400 hover:text-gray-600">
                            <i class="bi bi-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div>
                <label for="confirm" class="sr-only">Confirm Password</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i class="bi bi-lock text-gray-400"></i>
                    </div>
                    <input id="confirm"
                           name="confirm"
                           type="password"
                           required
                           class="w-full pl-10 pr-3 py-3 rounded-lg border border-gray-300 text-gray-900
                                  focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500
                                  transition"
                           placeholder="Confirm Password">
                </div>
            </div>
            <button type="submit" class="w-full py-2 px-4 bg-green-600 text-white rounded hover:bg-green-700 flex justify-center items-center">
                <i class="bi bi-check-circle-fill mr-2"></i> Reset Password
            </button>
        </form>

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
