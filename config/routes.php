<?php
// Route configuration - Exact match to Next.js routing structure
define('BASE_URL', 'http://localhost/testing-app/');

// Route mappings matching Next.js app router structure
$routes = [
    // Landing page (app/page.tsx)
    '/' => 'home.php',
    
    // Auth routes (app/(auth)/login/page.tsx)
    '/login' => 'login.php',
    
    // Dashboard routes (app/(dashboard)/)
    '/admin-dashboard' => 'admin-dashboard.php',
    '/teacher-dashboard' => 'teacher-dashboard.php', 
    '/student-dashboard' => 'student-dashboard.php',
    
    // Unauthorized page (app/unauthorized/page.tsx)
    '/unauthorized' => 'login.php'
];

// Role-based redirect paths (matching getRedirectPath function)
function getRedirectPath($role) {
    switch ($role) {
        case 'ADMIN':
            return '/admin-dashboard';
        case 'TEACHER':
            return '/teacher-dashboard';
        case 'STUDENT':
            return '/student-dashboard';
        default:
            return '/dashboard';
    }
}

function route($path) {
    global $routes;
    return isset($routes[$path]) ? $routes[$path] : '404.php';
}

// Check if user has required role for route
function checkRoleAccess($requiredRoles, $userRole) {
    return in_array($userRole, $requiredRoles);
}

// Redirect function
function redirect($path) {
    header('Location: ' . BASE_URL . ltrim($path, '/'));
    exit();
}
?>