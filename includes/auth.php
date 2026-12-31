<?php

// Load the team's shared functions.
require_once __DIR__ . '/functions.php';

// Require the user to log in.
function requireLogin()
{
    if (!isLoggedIn()) {
        redirectTo('auth/login.php');
    }
}

// Check the user's role.
function hasRole($role)
{
    return isLoggedIn()
        && currentUserRole() === $role;
}

// Restrict access to a specific role.
function requireRole($role)
{
    requireLogin();

    if (!hasRole($role)) {
        http_response_code(403);
        exit("Access denied. You do not have permission to view this page.");
    }
}
