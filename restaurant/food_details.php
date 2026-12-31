
<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireRole('restaurant_owner');

$owner_id = (int) $_SESSION['user_id'];
$list_page = 'restaurant/manage_food.php';

// Validate the food ID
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

$sql = "SELECT
            f.id,
            f.food_name,
            f.description,
            f.price,
            f.image,
            f.availability,
            f.created_at,
            c.category_name
        FROM food_items f
        LEFT JOIN categories c ON f.category_id = c.id
        WHERE f.id = ? AND f.restaurant_id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "ii", $food_id, $restaurant_id);
mysqli_stmt_execute($stmt);

$food = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

mysqli_stmt_close($stmt);

if (!$food) {
    $_SESSION['error'] = 'Food item not found.';
    redirectTo($list_page);
}

// Check whether the image exists
$image = basename((string) $food['image']);

$has_image = $image !== ''
    && is_file(__DIR__ . '/../uploads/food/' . $image);

// Check availability
$is_available = $food['availability'] === 'available';

// Format creation date
$date_added = 'Not recorded';

if (!empty($food['created_at'])) {
    $timestamp = strtotime((string) $food['created_at']);

    if ($timestamp !== false) {
        $date_added = date('j F Y', $timestamp);
    }
}

// Prepare description
$description = trim((string) $food['description']);

// Load shared header
require_once '../includes/header.php';
?>

<div class="page-heading mb-4">

    <h1 class="mb-1">Food Details</h1>

    <p class="text-muted-custom mb-0">
        Menu item from
        <?php echo e($restaurant['restaurant_name']); ?>
    </p>

</div>

<div class="ui-card">

    <div class="row g-4">

        <!-- Food Image -->
        <div class="col-md-5">

            <?php if ($has_image): ?>

                <img
                    src="../uploads/food/<?php echo e(rawurlencode($image)); ?>"
                    alt="<?php echo e($food['food_name']); ?>"
                    class="img-fluid rounded w-100"
                    style="max-height: 360px; object-fit: cover;">

            <?php else: ?>

                <div
                    class="surface border rounded d-flex align-items-center justify-content-center text-muted-custom"
                    style="min-height: 240px;">

                    No image available

                </div>

            <?php endif; ?>

        </div>

        <!-- Food Information -->
        <div class="col-md-7">

            <h2 class="h3 text-break mb-3">
                <?php echo e($food['food_name']); ?>
            </h2>

            <!-- Availability -->
            <div class="mb-3">
                <span class="status <?php echo $is_available ? 'status-success' : 'status-neutral'; ?>">

                    <?php echo $is_available ? 'Available' : 'Unavailable'; ?>

                </span>
            </div>

            <dl class="row mb-4">

                <!-- Category -->
                <dt class="col-sm-4">Category</dt>

                <dd class="col-sm-8">
                    <?php echo e($food['category_name'] ?? 'Uncategorized'); ?>
                </dd>

                <!-- Price -->
                <dt class="col-sm-4">Price</dt>

                <dd class="col-sm-8">
                    <?php echo e(number_format((float) $food['price'], 2)); ?> ETB
                </dd>

                <!-- Date Added -->
                <dt class="col-sm-4">Date added</dt>

                <dd class="col-sm-8">
                    <?php echo e($date_added); ?>
                </dd>

                <!-- Description -->
                <dt class="col-sm-4">Description</dt>

                <dd class="col-sm-8 text-break">

                    <?php
                    echo $description !== ''
                        ? nl2br(e($description))
                        : 'No description provided.';
                    ?>

                </dd>

            </dl>

            <!-- Action Buttons -->
            <div class="d-flex flex-wrap gap-2">

                <a
                    href="edit_food.php?id=<?php echo (int) $food['id']; ?>"
                    class="btn-custom btn-primary-custom">

                    Edit Food

                </a>

                <a
                    href="manage_food.php"
                    class="btn-custom btn-secondary-custom">

                    Back to Manage Food

                </a>

            </div>

        </div>

    </div>

</div>

<?php require_once '../includes/footer.php'; ?>
