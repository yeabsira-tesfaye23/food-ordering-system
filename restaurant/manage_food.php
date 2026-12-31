
<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireRole('restaurant_owner');

$owner_id = (int) $_SESSION['user_id'];

// Create CSRF token if it does not already exist
if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token'])
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get flash messages
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';

unset($_SESSION['success'], $_SESSION['error']);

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

// Get only this restaurant's food items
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

    <div class="page-heading d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">

        <div>
            <h1 class="mb-1">Manage Food</h1>

            <?php if ($restaurant): ?>
                <p class="text-muted-custom mb-0">
                    Menu items for <?php echo e($restaurant['restaurant_name']); ?>
                </p>
            <?php endif; ?>
        </div>

        <?php if ($restaurant): ?>
            <a href="add_food.php" class="btn btn-custom">
                Add Food
            </a>
        <?php endif; ?>

    </div>

    <!-- Flash messages -->
    <?php if ($success !== ''): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo e($success); ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert"
                    aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo e($error); ?>

            <button type="button" class="btn-close" data-bs-dismiss="alert"
                    aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (!$restaurant): ?>

        <div class="ui-card p-4 text-center">

            <h2 class="h4">No restaurant found</h2>

            <p class="text-muted-custom mb-0">
                Your account does not have a restaurant yet.
                Once a restaurant is linked to your account,
                you can manage its food items here.
            </p>

        </div>

    <?php elseif (empty($food_items)): ?>

        <div class="ui-card p-4 text-center">

            <h2 class="h4">No food items yet</h2>

            <p class="text-muted-custom">
                Add your first item to start building your menu.
            </p>

            <a href="add_food.php" class="btn btn-custom">
                Add Food
            </a>

        </div>

    <?php else: ?>

        <div class="ui-card table-wrapper">

            <div class="table-responsive">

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

                            // Check whether the food image exists
                            $image = basename((string) $food['image']);

                            $has_image = $image !== ''
                                && is_file(__DIR__ . '/../uploads/food/' . $image);

                            // Check food availability
                            $is_available = $food['availability'] === 'available';

                            // Determine the next availability value
                            $new_availability = $is_available
                                ? 'unavailable'
                                : 'available';
                            ?>

                            <tr>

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
                                            class="rounded bg-light border d-flex align-items-center justify-content-center text-center small text-muted"
                                            style="width: 70px; height: 70px;"
                                        >
                                            No image
                                        </div>

                                    <?php endif; ?>

                                </td>

                                <td class="fw-semibold">
                                    <?php echo e($food['food_name']); ?>
                                </td>

                                <td>
                                    <?php echo e($food['category_name'] ?? 'Uncategorized'); ?>
                                </td>

                                <td style="min-width: 200px;">
                                    <?php echo e((string) $food['description']); ?>
                                </td>

                                <td class="text-nowrap">
                                    <?php echo e(number_format((float) $food['price'], 2)); ?>
                                </td>

                                <td>

                                    <span class="badge <?php echo $is_available ? 'bg-success' : 'bg-secondary'; ?>">

                                        <?php echo $is_available ? 'Available' : 'Unavailable'; ?>

                                    </span>

                                </td>

                                <td>

                                    <div class="d-flex flex-wrap gap-2" style="min-width: 220px;">

                                        <a
                                            href="edit_food.php?id=<?php echo $food_id; ?>"
                                            class="btn btn-sm btn-outline-primary"
                                        >
                                            Edit
                                        </a>

                                        <a
                                            href="food_details.php?id=<?php echo $food_id; ?>"
                                            class="btn btn-sm btn-outline-secondary"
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
                                                class="btn btn-sm btn-outline-dark"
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

        </div>

    <?php endif; ?>

</div>

<?php require_once '../includes/footer.php'; ?>
