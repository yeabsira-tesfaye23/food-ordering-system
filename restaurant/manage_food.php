
<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireRole('restaurant_owner');

$owner_id = (int) $_SESSION['user_id'];

// Create CSRF token if it does not already exist.
if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token'])
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get flash messages.
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';

unset($_SESSION['success'], $_SESSION['error']);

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

// Get only this restaurant's food items.
$food_items = [];

if ($restaurant) {
    $restaurant_id = (int) $restaurant['id'];

    $sql = "SELECT
                f.id,
                f.food_name,
                f.description,
                f.price,
                f.image,
                f.availability,
                c.category_name
            FROM food_items f
            LEFT JOIN categories c ON f.category_id = c.id
            WHERE f.restaurant_id = ?
            ORDER BY f.food_name ASC";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "i", $restaurant_id);
    mysqli_stmt_execute($stmt);

    $food_items = mysqli_fetch_all(
        mysqli_stmt_get_result($stmt),
        MYSQLI_ASSOC
    );

    mysqli_stmt_close($stmt);
}

require_once '../includes/header.php';
?>

<div class="py-4">

    <!-- Page heading -->
    <div class="page-heading d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">

        <div>
            <h1 class="mb-1">Manage Food</h1>

            <?php if ($restaurant): ?>
                <p class="text-muted-custom mb-0">
                    Menu items for <?php echo e($restaurant['restaurant_name']); ?>
                </p>
            <?php endif; ?>
        </div>

        <?php if ($restaurant): ?>
            <a href="add_food.php" class="btn-custom btn-primary-custom">
                Add Food
            </a>
        <?php endif; ?>

    </div>

    <!-- Success message -->
    <?php if ($success !== ''): ?>
        <div class="alert-custom alert-success-custom alert-dismissible fade show"
             role="alert">

            <?php echo e($success); ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Close">
            </button>

        </div>
    <?php endif; ?>

    <!-- Error message -->
    <?php if ($error !== ''): ?>
        <div class="alert-custom alert-danger-custom alert-dismissible fade show"
             role="alert">

            <?php echo e($error); ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Close">
            </button>

        </div>
    <?php endif; ?>

    <?php if (!$restaurant): ?>

        <!-- No restaurant found -->
        <div class="ui-card text-center">

            <h2 class="ui-card-title">No restaurant found</h2>

            <p class="text-muted-custom mb-0">
                Your account does not have a restaurant yet.
                Once a restaurant is linked to your account,
                you can manage its food items here.
            </p>

        </div>

    <?php elseif (empty($food_items)): ?>

        <!-- Empty menu -->
        <div class="ui-card text-center">

            <h2 class="ui-card-title">No food items yet</h2>

            <p class="text-muted-custom">
                Add your first item to start building your menu.
            </p>

            <a href="add_food.php" class="btn-custom btn-primary-custom">
                Add Food
            </a>

        </div>

    <?php else: ?>

        <!-- Food items table -->
        <div class="table-wrapper">

            <table class="table table-custom align-middle mb-0">

                <thead>
                    <tr>
                        <th scope="col">Image</th>
                        <th scope="col">Name</th>
                        <th scope="col">Category</th>
                        <th scope="col">Description</th>
                        <th scope="col">Price</th>
                        <th scope="col">Availability</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($food_items as $food): ?>

                        <?php
                        $food_id = (int) $food['id'];

                        // Check whether the food image exists.
                        $image = basename((string) $food['image']);

                        $has_image = $image !== ''
                            && is_file(__DIR__ . '/../uploads/food/' . $image);

                        // Check food availability.
                        $is_available = $food['availability'] === 'available';

                        // Determine the next availability value.
                        $new_availability = $is_available
                            ? 'unavailable'
                            : 'available';
                        ?>

                        <tr>

                            <!-- Food image -->
                            <td>

                                <?php if ($has_image): ?>

                                    <img
                                        src="../uploads/food/<?php echo e(rawurlencode($image)); ?>"
                                        alt="<?php echo e($food['food_name']); ?>"
                                        class="rounded"
                                        style="width: 70px; height: 70px; object-fit: cover;"
                                    >

                                <?php else: ?>

                                    <div
                                        class="surface d-flex align-items-center justify-content-center text-muted-custom small text-center"
                                        style="width: 70px; height: 70px;"
                                    >
                                        No image
                                    </div>

                                <?php endif; ?>

                            </td>

                            <!-- Food name -->
                            <td class="fw-semibold">
                                <?php echo e($food['food_name']); ?>
                            </td>

                            <!-- Category -->
                            <td>
                                <?php echo e($food['category_name'] ?? 'Uncategorized'); ?>
                            </td>

                            <!-- Description -->
                            <td style="min-width: 200px;">
                                <?php echo e((string) $food['description']); ?>
                            </td>

                            <!-- Price -->
                            <td class="text-nowrap">
                                <?php echo e(number_format((float) $food['price'], 2)); ?>
                            </td>

                            <!-- Availability -->
                            <td>

                                <span class="status <?php echo $is_available ? 'status-success' : 'status-neutral'; ?>">
                                    <?php echo $is_available ? 'Available' : 'Unavailable'; ?>
                                </span>

                            </td>

                            <!-- Actions -->
                            <td>

                                <div class="d-flex flex-wrap gap-2"
                                     style="min-width: 220px;">

                                    <a
                                        href="edit_food.php?id=<?php echo $food_id; ?>"
                                        class="btn-custom btn-secondary-custom"
                                    >
                                        Edit
                                    </a>

                                    <a
                                        href="food_details.php?id=<?php echo $food_id; ?>"
                                        class="btn-custom btn-secondary-custom"
                                    >
                                        Details
                                    </a>

                                    <!-- Availability update uses POST -->
                                    <form
                                        action="update_food_availability.php"
                                        method="POST"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?php echo $food_id; ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="availability"
                                            value="<?php echo e($new_availability); ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?php echo e($_SESSION['csrf_token']); ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn-custom btn-secondary-custom"
                                        >
                                            <?php echo $is_available
                                                ? 'Mark unavailable'
                                                : 'Mark available'; ?>
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>

<?php require_once '../includes/footer.php'; ?>