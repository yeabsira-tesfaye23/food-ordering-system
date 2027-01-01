
<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireRole('restaurant_owner');

$list_page = 'restaurant/manage_food.php';

// Save an error message, redirect and stop execution
function failWith($message, $page)
{
    $_SESSION['error'] = $message;
    redirectTo($page);
    exit;
}

// Only POST requests are allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo($list_page);
    exit;
}

// Validate the CSRF token
$token = $_POST['csrf_token'] ?? '';

if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    failWith(
        'Your request could not be verified. Please try again.',
        $list_page
    );
}

// Validate submitted values
$food_id = filter_var(
    $_POST['id'] ?? '',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$availability = $_POST['availability'] ?? '';

if ($food_id === false) {
    failWith('Invalid food item.', $list_page);
}

if (!is_string($availability) ||
    !in_array($availability, ['available', 'unavailable'], true)) {
    failWith('Invalid availability value.', $list_page);
}

$owner_id = (int) $_SESSION['user_id'];

try {
    // Find the restaurant belonging to the logged-in owner
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id FROM restaurants WHERE owner_id = ? LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, "i", $owner_id);
    mysqli_stmt_execute($stmt);

    $restaurant = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);

    if (!$restaurant) {
        failWith('No restaurant is linked to your account.', $list_page);
    }

    $restaurant_id = (int) $restaurant['id'];

    // Verify that the food item belongs to this restaurant
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id FROM food_items WHERE id = ? AND restaurant_id = ?"
    );

    mysqli_stmt_bind_param($stmt, "ii", $food_id, $restaurant_id);
    mysqli_stmt_execute($stmt);

    $food = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);

    if (!$food) {
        failWith('Food item not found.', $list_page);
    }

    // Update only the availability of the selected food item
    $stmt = mysqli_prepare(
        $conn,
        "UPDATE food_items
         SET availability = ?
         WHERE id = ? AND restaurant_id = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "sii",
        $availability,
        $food_id,
        $restaurant_id
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

} catch (mysqli_sql_exception $exception) {

    // Keep technical database details out of the user-facing message
    error_log(
        'Update food availability failed: ' .
        $exception->getMessage()
    );

    failWith(
        'A database error occurred. Please try again.',
        $list_page
    );
}

// Display success message
$_SESSION['success'] = 'Food item marked as ' . $availability . '.';

redirectTo($list_page);
exit;
