
<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireRole('restaurant_owner');

$owner_id = (int) $_SESSION['user_id'];

// Find the restaurant belonging to the logged-in owner.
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

// Get available food categories.
$categories = [];

if ($restaurant) {
    $result = mysqli_query(
        $conn,
        "SELECT id, category_name
         FROM categories
         ORDER BY category_name ASC"
    );

    if ($result) {
        $categories = mysqli_fetch_all($result, MYSQLI_ASSOC);
        mysqli_free_result($result);
    }
}

// Create CSRF token if one does not exist.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Read and remove flash messages.
$error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';

unset($_SESSION['error'], $_SESSION['success']);

require_once '../includes/header.php';
?>

<div class="py-4">

    <!-- Page heading -->
    <div class="page-heading mb-4">

        <h1 class="mb-1">Add Food</h1>

        <?php if ($restaurant): ?>
            <p class="text-muted-custom mb-0">
                Add a new menu item for
                <?php echo e($restaurant['restaurant_name']); ?>
            </p>
        <?php endif; ?>

    </div>

    <!-- Error message -->
    <?php if ($error !== ''): ?>
        <div class="alert-custom alert-danger-custom" role="alert">
            <?php echo e($error); ?>
        </div>
    <?php endif; ?>

    <!-- Success message -->
    <?php if ($success !== ''): ?>
        <div class="alert-custom alert-success-custom" role="alert">
            <?php echo e($success); ?>
        </div>
    <?php endif; ?>

    <?php if (!$restaurant): ?>

        <!-- No restaurant found -->
        <div class="ui-card text-center">

            <h2 class="ui-card-title">No restaurant found</h2>

            <p class="text-muted-custom">
                Your account does not have a restaurant yet,
                so food items cannot be added.
            </p>

            <a href="manage_food.php"
               class="btn-custom btn-secondary-custom">
                Back to Manage Food
            </a>

        </div>

    <?php else: ?>

        <div class="row justify-content-center">

            <div class="col-lg-8">

                <div class="ui-card">

                    <?php if (empty($categories)): ?>

                        <div class="alert-custom alert-warning-custom"
                             role="alert">

                            No categories are available yet.
                            A category is needed before you can add food.

                        </div>

                    <?php endif; ?>

                    <form
                        action="add_food_action.php"
                        method="POST"
                        enctype="multipart/form-data"
                    >

                        <!-- CSRF token -->
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php echo e($_SESSION['csrf_token']); ?>"
                        >

                        <!-- Food name -->
                        <div class="form-group">

                            <label for="food_name" class="form-label">
                                Food name
                            </label>

                            <input
                                type="text"
                                class="form-control-custom"
                                id="food_name"
                                name="food_name"
                                maxlength="150"
                                required
                            >

                        </div>

                        <!-- Category -->
                        <div class="form-group">

                            <label for="category_id" class="form-label">
                                Category
                            </label>

                            <select
                                class="form-select-custom"
                                id="category_id"
                                name="category_id"
                                required
                            >

                                <option value="">
                                    Select a category
                                </option>

                                <?php foreach ($categories as $category): ?>

                                    <option value="<?php echo (int) $category['id']; ?>">
                                        <?php echo e($category['category_name']); ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <!-- Description -->
                        <div class="form-group">

                            <label for="description" class="form-label">
                                Description (optional)
                            </label>

                            <textarea
                                class="form-control-custom"
                                id="description"
                                name="description"
                                rows="4"
                                maxlength="1000"
                            ></textarea>

                        </div>

                        <!-- Price -->
                        <div class="form-group">

                            <label for="price" class="form-label">
                                Price
                            </label>

                            <input
                                type="number"
                                class="form-control-custom"
                                id="price"
                                name="price"
                                min="0.01"
                                step="0.01"
                                required
                            >

                        </div>

                        <!-- Food image -->
                        <div class="form-group">

                            <label for="image" class="form-label">
                                Food image (optional)
                            </label>

                            <input
                                type="file"
                                class="form-control-custom"
                                id="image"
                                name="image"
                                accept=".jpg,.jpeg,.png,.webp"
                            >

                            <small class="text-muted-custom">
                                Supported formats: JPG, PNG and WEBP.
                            </small>

                        </div>

                        <!-- Availability -->
                        <div class="form-group">

                            <label for="availability" class="form-label">
                                Availability
                            </label>

                            <select
                                class="form-select-custom"
                                id="availability"
                                name="availability"
                                required
                            >

                                <option value="available" selected>
                                    Available
                                </option>

                                <option value="unavailable">
                                    Unavailable
                                </option>

                            </select>

                        </div>

                        <!-- Form actions -->
                        <div class="d-flex flex-wrap gap-2">

                            <button
                                type="submit"
                                class="btn-custom btn-primary-custom"
                                <?php echo empty($categories) ? 'disabled' : ''; ?>
                            >
                                Add Food
                            </button>

                            <a
                                href="manage_food.php"
                                class="btn-custom btn-secondary-custom"
                            >
                                Cancel
                            </a>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    <?php endif; ?>

</div>

<?php require_once '../includes/footer.php'; ?>