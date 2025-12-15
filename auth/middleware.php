<?php
// Authentication middleware matching Next.js withAuth and withRole HOCs
require_once '../config/routes.php';

// Check if user is authenticated (matching withAuth HOC)
function requireAuth() {
    if (!isset($_SESSION['user_id']) || !$_SESSION['is_authenticated']) {
        $currentPath = $_SERVER['REQUEST_URI'];
        $redirectUrl = "/login?redirect=" . urlencode($currentPath);
        redirect($redirectUrl);
    }
}

// Check if user has required role (matching withRole HOC)
function requireRole($requiredRoles) {
    requireAuth(); // First check authentication
    
    $userRole = $_SESSION['role'] ?? null;
    
    if (!$userRole || !in_array($userRole, $requiredRoles)) {
        redirect('/unauthorized');
    }
}

// Check if profile is complete (matching withProfile HOC)
function requireProfile() {
    requireAuth();
    
    $firstName = $_SESSION['first_name'] ?? '';
    $lastName = $_SESSION['last_name'] ?? '';
    
    if (empty($firstName) || empty($lastName)) {
        redirect('/profile-setup');
    }
}

// Get current user data (matching getCurrentUser from auth context)
function getCurrentUser() {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'email' => $_SESSION['email'],
        'role' => $_SESSION['role'],
        'firstName' => $_SESSION['first_name'],
        'lastName' => $_SESSION['last_name'],
        'isAuthenticated' => $_SESSION['is_authenticated'] ?? false
    ];
}

// Check if user is admin (matching isAdmin from auth context)
function isAdmin() {
    return ($_SESSION['role'] ?? '') === 'ADMIN';
}

// Check if user is teacher (matching isTeacher from auth context)
function isTeacher() {
    return ($_SESSION['role'] ?? '') === 'TEACHER';
}

// Check if user is student (matching isStudent from auth context)
function isStudent() {
    return ($_SESSION['role'] ?? '') === 'STUDENT';
}

// Logout function (matching logout from auth service)
function logout() {
    session_destroy();
    redirect('/login');
}
?>