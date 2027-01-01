<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireRole('restaurant_owner');

// Redirect paths
$form_page = 'restaurant/add_food.php';
$list_page = 'restaurant/manage_food.php';

// Save an error message and redirect
function failWith($message, $page)
{
    $_SESSION['error'] = $message;
    redirectTo($page);
    exit;
}

// Safely read text fields
function postText($name)
{
    return isset($_POST[$name]) && is_string($_POST[$name])
        ? trim($_POST[$name])
        : '';
}

// Accept POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo($list_page);
    exit;
}

// Validate CSRF token
$token = postText('csrf_token');

if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    failWith(
        'Your request could not be verified, or the file was too large. Please try again.',
        $form_page
    );
}

// Find the restaurant belonging to the logged-in owner
$owner_id = (int) $_SESSION['user_id'];

$stmt = mysqli_prepare(
    $conn,
    "SELECT id FROM restaurants WHERE owner_id = ? LIMIT 1"
);

if (!$stmt) {
    failWith('Unable to process your request. Please try again.', $list_page);
}

mysqli_stmt_bind_param($stmt, "i", $owner_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$restaurant = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$restaurant) {
    failWith('No restaurant is linked to your account.', $list_page);
}

$restaurant_id = (int) $restaurant['id'];

// Read submitted form values
$food_name = postText('food_name');

$category_id = filter_var(
    postText('category_id'),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$description = postText('description');
$price_input = postText('price');
$availability = postText('availability');

// Validate food name
if ($food_name === '' || mb_strlen($food_name) > 150) {
    failWith('Food name is required and must be 150 characters or fewer.', $form_page);
}

// Validate category ID
if ($category_id === false) {
    failWith('Please select a valid category.', $form_page);
}

// Normalize line endings and validate description
$description = str_replace("\r\n", "\n", $description);

if (mb_strlen($description) > 1000) {
    failWith('Description must be 1000 characters or fewer.', $form_page);
}

// Validate price
if (
    !is_numeric($price_input) ||
    (float) $price_input < 0.01 ||
    (float) $price_input > 99999999.99
) {
    failWith('Please enter a valid price greater than zero.', $form_page);
}

$price = round((float) $price_input, 2);

// Validate availability
if (!in_array($availability, ['available', 'unavailable'], true)) {
    failWith('Please select a valid availability.', $form_page);
}

// Check whether the selected category exists
$stmt = mysqli_prepare(
    $conn,
    "SELECT id FROM categories WHERE id = ?"
);

if (!$stmt) {
    failWith('Unable to verify the selected category.', $form_page);
}

mysqli_stmt_bind_param($stmt, "i", $category_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$category = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$category) {
    failWith('The selected category does not exist.', $form_page);
}

// Handle optional image upload
$image_name = '';
$image_path = '';

$file = $_FILES['image'] ?? null;

if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {

    // Check upload errors
    if (
        !isset($file['error']) ||
        $file['error'] === UPLOAD_ERR_INI_SIZE ||
        $file['error'] === UPLOAD_ERR_FORM_SIZE
    ) {
        failWith('The image must be 2 MB or smaller.', $form_page);
    }

    if (
        $file['error'] !== UPLOAD_ERR_OK ||
        !isset($file['tmp_name'], $file['name'], $file['size']) ||
        !is_string($file['tmp_name']) ||
        !is_uploaded_file($file['tmp_name'])
    ) {
        failWith('The image could not be uploaded. Please try again.', $form_page);
    }

    // Check image size
    if ($file['size'] > 2 * 1024 * 1024) {
        failWith('The image must be 2 MB or smaller.', $form_page);
    }

    // Check original file extension
    $original_extension = strtolower(
        pathinfo($file['name'], PATHINFO_EXTENSION)
    );

    if (!in_array($original_extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        failWith('Only JPG, JPEG, PNG and WEBP images are allowed.', $form_page);
    }

    // Check actual MIME type
    $allowed_types = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime_type = $finfo->file($file['tmp_name']);

    if (!isset($allowed_types[$mime_type])) {
        failWith('The file is not a valid JPG, PNG or WEBP image.', $form_page);
    }

    // Create upload directory if it does not exist
    $upload_dir = __DIR__ . '/../uploads/food/';

    if (
        !is_dir($upload_dir) &&
        !mkdir($upload_dir, 0755, true) &&
        !is_dir($upload_dir)
    ) {
        failWith('The image folder could not be created.', $form_page);
    }

    // Generate a random filename
    $image_name = bin2hex(random_bytes(16)) . '.' . $allowed_types[$mime_type];

    $image_path = $upload_dir . $image_name;

    if (!move_uploaded_file($file['tmp_name'], $image_path)) {
        failWith('The image could not be saved.', $form_page);
    }
}

// Insert the food item into the database
$saved = false;

try {

    $sql = "INSERT INTO food_items
                (restaurant_id, category_id, food_name, description, price, image, availability)
            VALUES (?, ?, ?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt) {

        mysqli_stmt_bind_param(
            $stmt,
            "iissdss",
            $restaurant_id,
            $category_id,
            $food_name,
            $description,
            $price,
            $image_name,
            $availability
        );

        $saved = mysqli_stmt_execute($stmt);

        mysqli_stmt_close($stmt);
    }

} catch (mysqli_sql_exception $exception) {

    error_log('Add food failed: ' . $exception->getMessage());
}

// Remove uploaded image if database insertion fails
if (!$saved) {

    if ($image_path !== '' && is_file($image_path)) {
        unlink($image_path);
    }

    failWith('The food item could not be saved. Please try again.', $form_page);
}

// Successful insertion
$_SESSION['success'] = 'Food item added successfully.';

redirectTo($list_page);
exit;
?>