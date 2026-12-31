<?php
require_once '../includes/auth.php';
require_once '../config/db.php';

requireRole('admin');

// Only accept POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: manage_users.php');
    exit();
}

// Verify the CSRF token.
if (
    !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    exit('Invalid request. Please return to the user management page.');
}

$user_id = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);

if (!$user_id || $user_id <= 0) {
    exit('Invalid user ID.');
}

// Prevent an administrator from deactivating their own account.
if ($user_id == $_SESSION['user_id']) {
    exit('You cannot change the status of your own account here.');
}

// Get the current account status.
$stmt = $conn->prepare(
    "SELECT status FROM users WHERE id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    exit('User not found.');
}

// Switch between active and inactive.
$new_status = ($user['status'] === 'active')
    ? 'inactive'
    : 'active';

// Update the account status.
$stmt = $conn->prepare(
    "UPDATE users SET status = ? WHERE id = ?"
);
$stmt->bind_param("si", $new_status, $user_id);
$stmt->execute();
$stmt->close();

header('Location: manage_users.php');
exit();
?>