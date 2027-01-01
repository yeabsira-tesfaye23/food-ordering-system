
<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireRole('restaurant_owner');

$owner_id = (int) $_SESSION['user_id'];
$list_page = 'restaurant/manage_food.php';

// Validate the food ID from the URL
$food_id = filter_var(
    $_GET['id'] ?? '',
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($food_id === false) {
    $_SESSION['error'] = 'Invalid food item.';
    redirectTo($list_page);
}

// Find the restaurant belonging to the logged-in owner
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, restaurant_name
     FROM restaurants
     WHERE owner_id = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $owner_id);
mysqli_stmt_execute($stmt);

$restaurant = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

mysqli_stmt_close($stmt);

if (!$restaurant) {
    $_SESSION['error'] = 'No restaurant is linked to your account.';
    redirectTo($list_page);
}

// Retrieve the food item belonging to this restaurant
$restaurant_id = (int) $restaurant['id'];

$sql = "SELECT id, category_id, food_name, description,
               price, image, availability
        FROM food_items
        WHERE id = ? AND restaurant_id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "ii", $food_id, $restaurant_id);
mysqli_stmt_execute($stmt);

$food = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

mysqli_stmt_close($stmt);

if (!$food) {
    $_SESSION['error'] = 'Food item not found.';
    redirectTo($list_page);
}

// Get categories for the dropdown
$stmt = mysqli_prepare(
    $conn,
    "SELECT id, category_name
     FROM categories
     ORDER BY category_name ASC"
);

mysqli_stmt_execute($stmt);

$category_result = mysqli_stmt_get_result($stmt);

$categories = $category_result
    ? mysqli_fetch_all($category_result, MYSQLI_ASSOC)
    : [];

mysqli_stmt_close($stmt);

// Create CSRF token if one does not exist
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Read flash messages
$error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';

unset($_SESSION['error'], $_SESSION['success']);

// Check whether the current image exists
$image = basename((string) $food['image']);

$has_image = $image !== ''
    && is_file(__DIR__ . '/../uploads/food/' . $image);

// Load shared header
require_once '../includes/header.php';
?>

<div class="page-heading mb-4">
    <h1 class="mb-1">Edit Food</h1>

    <p class="text-muted-custom mb-0">
        Update a menu item for
        <?php echo e($restaurant['restaurant_name']); ?>
    </p>
</div>

<?php if ($error !== ''): ?>
    <div class="alert-custom alert-danger-custom mb-3" role="alert">
        <?php echo e($error); ?>
    </div>
<?php endif; ?>

<?php if ($success !== ''): ?>
    <div class="alert-custom alert-success-custom mb-3" role="alert">
        <?php echo e($success); ?>
    </div>
<?php endif; ?>

<div class="row justify-content-center">
    <div class="col-lg-8">

        <div class="ui-card">

            <form action="update_food_action.php"
                  method="POST"
                  enctype="multipart/form-data">

                <!-- Food ID -->
                <input type="hidden"
                       name="id"
                       value="<?php echo (int) $food['id']; ?>">

                <!-- CSRF Token -->
                <input type="hidden"
                       name="csrf_token"
                       value="<?php echo e($_SESSION['csrf_token']); ?>">

                <!-- Food Name -->
                <div class="form-group mb-3">
                    <label for="food_name" class="form-label">
                        Food name
                    </label>

                    <input type="text"
                           class="form-control-custom"
                           id="food_name"
                           name="food_name"
                           maxlength="150"
                           value="<?php echo e($food['food_name']); ?>"
                           required>
                </div>

                <!-- Category -->
                <div class="form-group mb-3">
                    <label for="category_id" class="form-label">
                        Category
                    </label>

                    <select class="form-select-custom"
                            id="category_id"
                            name="category_id"
                            required>

                        <option value="">Select a category</option>

                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?php echo (int) $category['id']; ?>"
                                <?php
                                echo (int) $category['id'] === (int) $food['category_id']
                                    ? 'selected'
                                    : '';
                                ?>>

                                <?php echo e($category['category_name']); ?>

                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <!-- Description -->
                <div class="form-group mb-3">
                    <label for="description" class="form-label">
                        Description (optional)
                    </label>

                    <textarea class="form-control-custom"
                              id="description"
                              name="description"
                              rows="4"
                              maxlength="1000"><?php
                        echo e((string) $food['description']);
                    ?></textarea>
                </div>

                <!-- Price -->
                <div class="form-group mb-3">
                    <label for="price" class="form-label">
                        Price
                    </label>

                    <input type="number"
                           class="form-control-custom"
                           id="price"
                           name="price"
                           min="0.01"
                           max="99999999.99"
                           step="0.01"
                           value="<?php echo e((string) $food['price']); ?>"
                           required>
                </div>

                <!-- Current Image -->
                <div class="form-group mb-3">

                    <label class="form-label">Current image</label>

                    <?php if ($has_image): ?>

                        <div>
                            <img
                                src="../uploads/food/<?php echo e(rawurlencode($image)); ?>"
                                alt="<?php echo e($food['food_name']); ?>"
                                class="img-thumbnail"
                                style="width: 150px; height: 150px; object-fit: cover;">
                        </div>

                    <?php else: ?>

                        <p class="text-muted-custom mb-0">
                            No image uploaded.
                        </p>

                    <?php endif; ?>

                </div>

                <!-- New Image -->
                <div class="form-group mb-3">
                    <label for="image" class="form-label">
                        New image (optional)
                    </label>

                    <input type="file"
                           class="form-control-custom"
                           id="image"
                           name="image"
                           accept=".jpg,.jpeg,.png,.webp">

                    <div class="text-muted-custom mt-1">
                        Leave empty to keep the current image.
                    </div>
                </div>

                <!-- Availability -->
                <div class="form-group mb-4">
                    <label for="availability" class="form-label">
                        Availability
                    </label>

                    <select class="form-select-custom"
                            id="availability"
                            name="availability"
                            required>

                        <option value="available"
                            <?php
                            echo $food['availability'] === 'available'
                                ? 'selected'
                                : '';
                            ?>>
                            Available
                        </option>

                        <option value="unavailable"
                            <?php
                            echo $food['availability'] === 'unavailable'
                                ? 'selected'
                                : '';
                            ?>>
                            Unavailable
                        </option>

                    </select>
                </div>

                <!-- Form Buttons -->
                <div class="d-flex flex-wrap gap-2">

                    <button type="submit"
                            class="btn-custom btn-primary-custom">
                        Update Food
                    </button>

                    <a href="manage_food.php"
                       class="btn-custom btn-secondary-custom">
                        Cancel
                    </a>

                </div>

            </form>

        </div>

    </div>
</div>

<?php require_once '../includes/footer.php'; ?>