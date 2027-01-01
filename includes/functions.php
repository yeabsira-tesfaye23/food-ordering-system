
<?php
// ==========================================
// CAMPUS EATS — SHARED PHP FUNCTIONS
// ==========================================

// Start the session only once.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Project base URL.
if (!defined('BASE_URL')) {
    define('BASE_URL', '/food_ordering_system/food_ordering_system');
}

// Safely display text in HTML.
function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Generate a URL for a project file.
function url($path = '')
{
    return BASE_URL . '/' . ltrim($path, '/');
}

// Check whether a user is logged in.
function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

// Get the logged-in user's role.
function currentUserRole()
{
    return $_SESSION['role_name']
        ?? $_SESSION['role']
        ?? null;
}

// Redirect to another project page.
function redirectTo($path)
{
    header('Location: ' . url($path));
    exit;
}
