<?php


// Detect protocol
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';

// Detect host
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

// Get current script path
// Example: /MCMT/admin/index.php
$scriptPath = $_SERVER['SCRIPT_NAME'] ?? '';

// Normalize path
$scriptPath = rtrim($scriptPath, '/');

// Strip everything from "/admin" onward
// Result: /MCMT
$appRoot = preg_replace('#/admin(/.*)?$#', '', $scriptPath);

// Safety fallback
if ($appRoot === '') {
    $appRoot = '';
}

// Build redirect URL → ALWAYS /home.php at app root
$redirectUrl = $protocol . '://' . $host . $appRoot . '/home.php';

// Authorization check
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'ADMIN'
) {
    http_response_code(403);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Unauthorized Access</title>
        <meta http-equiv="refresh" content="5;url=<?php echo htmlspecialchars($redirectUrl, ENT_QUOTES); ?>">
        <style>
            body {
                font-family: Arial, sans-serif;
                background: linear-gradient(135deg, rgba(30, 58, 138, 0.8) 0%, rgba(30, 64, 175, 0.5) 100%);
                display: flex;
                align-items: center;
                justify-content: center;
                height: 100vh;
                margin: 0;
            }
            .card {
                background: #ffffff;
                padding: 30px 40px;
                border-radius: 8px;
                box-shadow: 0 10px 25px rgba(0,0,0,0.1);
                text-align: center;
            }
            h1 {
                color: #dc2626;
                margin-bottom: 10px;
            }
            p {
                color: #374151;
                font-size: 14px;
            }
        </style>
    </head>
    <body>
        <div class="card">
            <img src="../../assets/images/logoadsm-removebg-preview.png" alt="Academia de San Martin logo" class="logo" style="width:200px; margin-bottom:20px;">
            <h1>Unauthorized Access</h1>
            <p>You do not have permission to access this page.</p>
            <p>You will be redirected to the homepage in 5 seconds.</p>
        </div>
    </body>
    </html>
    <?php
    exit;
}
