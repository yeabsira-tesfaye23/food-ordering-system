
<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireRole('restaurant_owner');

$list_page = 'restaurant/manage_food.php';

// Save an error message and redirect
function failWith($message, $page)
{
    $_SESSION['error'] = $message;
    redirectTo($page);
}

// Safely read text fields
function postText($name)
{
    return isset($_POST[$name]) && is_string($_POST[$name])
        ? trim($_POST[$name])
        : '';
}

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo($list_page);
}

// Validate food ID
$food_id = filter_var(
    postText('id'),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$edit_page = $food_id !== false
    ? 'restaurant/edit_food.php?id=' . $food_id
    : $list_page;

// Verify CSRF token
$token = postText('csrf_token');

if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    failWith(
        'Your request could not be verified, or the file was too large. Please try again.',
        $edit_page
    );
}

if ($food_id === false) {
    failWith('Invalid food item.', $list_page);
}

// Get the logged-in owner ID
$owner_id = (int) $_SESSION['user_id'];

// Find the owner's restaurant
$stmt = mysqli_prepare(
    $conn,
    "SELECT id FROM restaurants WHERE owner_id = ? LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $owner_id);
mysqli_stmt_execute($stmt);

$restaurant = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

mysqli_stmt_close($stmt);

if (!$restaurant) {
    failWith('No restaurant is linked to your account.', $list_page);
}

$restaurant_id = (int) $restaurant['id'];

// Verify that the food belongs to this restaurant
$stmt = mysqli_prepare(
    $conn,
    "SELECT image FROM food_items WHERE id = ? AND restaurant_id = ?"
);

mysqli_stmt_bind_param($stmt, "ii", $food_id, $restaurant_id);
mysqli_stmt_execute($stmt);

$food = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

mysqli_stmt_close($stmt);

if (!$food) {
    failWith('Food item not found.', $list_page);
}

// Read submitted form values
$food_name = postText('food_name');

$category_id = filter_var(
    postText('category_id'),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$description = str_replace(
    "\r\n",
    "\n",
    postText('description')
);

$price_input = postText('price');
$availability = postText('availability');

// Validate food name
if ($food_name === '' || mb_strlen($food_name) > 150) {
    failWith(
        'Food name is required and must be 150 characters or fewer.',
        $edit_page
    );
}

// Validate category ID
if ($category_id === false) {
    failWith('Please select a category.', $edit_page);
}

// Validate description
if (mb_strlen($description) > 1000) {
    failWith(
        'Description must be 1000 characters or fewer.',
        $edit_page
    );
}

// Validate price
if (
    !is_numeric($price_input) ||
    (float) $price_input < 0.01 ||
    (float) $price_input > 99999999.99
) {
    failWith(
        'Price must be between 0.01 and 99999999.99.',
        $edit_page
    );
}

$price = round((float) $price_input, 2);

// Validate availability
if (!in_array($availability, ['available', 'unavailable'], true)) {
    failWith('Please select a valid availability.', $edit_page);
}

// Check whether the selected category exists
$stmt = mysqli_prepare(
    $conn,
    "SELECT id FROM categories WHERE id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $category_id);
mysqli_stmt_execute($stmt);

$category = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

mysqli_stmt_close($stmt);

if (!$category) {
    failWith('The selected category does not exist.', $edit_page);
}

// Image upload settings
$upload_dir = __DIR__ . '/../uploads/food/';

$old_image = (string) $food['image'];
$image_name = $old_image;
$new_image_path = '';

$file = $_FILES['image'] ?? null;

// Process image only if a new one was selected
if ($file !== null) {

    // Check the upload array structure
    if (
        !is_array($file) ||
        !isset(
            $file['name'],
            $file['tmp_name'],
            $file['error'],
            $file['size']
        ) ||
        !is_string($file['name']) ||
        !is_string($file['tmp_name']) ||
        !is_int($file['error']) ||
        !is_int($file['size'])
    ) {
        failWith('Invalid image upload.', $edit_page);
    }

    // No new image selected
    if ($file['error'] !== UPLOAD_ERR_NO_FILE) {

        // Check upload errors
        if (
            $file['error'] === UPLOAD_ERR_INI_SIZE ||
            $file['error'] === UPLOAD_ERR_FORM_SIZE
        ) {
            failWith('The image must be 2 MB or smaller.', $edit_page);
        }

        if (
            $file['error'] !== UPLOAD_ERR_OK ||
            !is_uploaded_file($file['tmp_name'])
        ) {
            failWith(
                'The image could not be uploaded. Please try again.',
                $edit_page
            );
        }

        // Check file size
        if ($file['size'] > 2 * 1024 * 1024) {
            failWith('The image must be 2 MB or smaller.', $edit_page);
        }

        // Check extension
        $extension = strtolower(
            pathinfo($file['name'], PATHINFO_EXTENSION)
        );

        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            failWith(
                'Only JPG, JPEG, PNG and WEBP images are allowed.',
                $edit_page
            );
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
            failWith(
                'The uploaded file is not a valid JPG, PNG or WEBP image.',
                $edit_page
            );
        }

        // Create upload directory if necessary
        if (
            !is_dir($upload_dir) &&
            !mkdir($upload_dir, 0755, true) &&
            !is_dir($upload_dir)
        ) {
            failWith(
                'The image folder could not be created.',
                $edit_page
            );
        }

        // Generate a unique filename
        $image_name = bin2hex(random_bytes(16))
            . '.'
            . $allowed_types[$mime_type];

        $new_image_path = $upload_dir . $image_name;

        // Move uploaded image into the upload folder
        if (!move_uploaded_file($file['tmp_name'], $new_image_path)) {
            failWith(
                'The image could not be saved.',
                $edit_page
            );
        }
    }
}

// Update the food item
$updated = false;

try {

    $sql = "UPDATE food_items
            SET category_id = ?,
                food_name = ?,
                description = ?,
                price = ?,
                image = ?,
                availability = ?
            WHERE id = ? AND restaurant_id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "issdssii",
        $category_id,
        $food_name,
        $description,
        $price,
        $image_name,
        $availability,
        $food_id,
        $restaurant_id
    );

    $updated = mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

} catch (mysqli_sql_exception $exception) {

    error_log(
        'Update food failed: ' . $exception->getMessage()
    );
}

// Handle database update failure
if (!$updated) {

    // Remove the newly uploaded image if the update failed
    if (
        $new_image_path !== '' &&
        is_file($new_image_path)
    ) {
        unlink($new_image_path);
    }

    failWith(
        'The food item could not be updated. Please try again.',
        $edit_page
    );
}

// Database update succeeded.
// Now it is safe to delete the previous image.
if ($new_image_path !== '' && $old_image !== '') {

    $old_file = basename($old_image);
    $old_path = $upload_dir . $old_file;

    if (
        $old_file !== $image_name &&
        is_file($old_path)
    ) {
        unlink($old_path);
    }
}

// Set success message
$_SESSION['success'] = 'Food item updated successfully.';

redirectTo($list_page);
