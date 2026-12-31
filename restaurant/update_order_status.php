
<?php

require_once "../includes/functions.php";
require_once "../config/db.php";

// STEP 1: Check login
if (!isLoggedIn()) {
    die("Please log in to manage orders.");
}

$owner_id = (int) $_SESSION['user_id'];

// STEP 2: Verify restaurant owner role
if (currentUserRole() !== 'restaurant_owner') {
    die("You are not authorized to manage restaurant orders.");
}

// STEP 3: Validate order ID
$order_id = filter_input(
    INPUT_GET,
    'order_id',
    FILTER_VALIDATE_INT
);

if (!$order_id || $order_id < 1) {
    die("Invalid order ID.");
}

// STEP 4: Find the owner's restaurant
$stmt = $conn->prepare(
    "SELECT id, restaurant_name
     FROM restaurants
     WHERE owner_id = ?
     LIMIT 1"
);

if (!$stmt) {
    die("Unable to access restaurant information.");
}

$stmt->bind_param("i", $owner_id);
$stmt->execute();

$restaurant = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$restaurant) {
    die("No restaurant found for your account.");
}

$restaurant_id = (int) $restaurant['id'];

// STEP 5: Retrieve the selected order
$stmt = $conn->prepare(
    "SELECT
        o.id,
        o.order_status,
        o.total_amount,
        o.delivery_address,
        o.created_at,
        u.full_name AS customer_name,
        u.phone AS customer_phone
     FROM orders o
     INNER JOIN users u ON o.customer_id = u.id
     WHERE o.id = ?
       AND o.restaurant_id = ?
     LIMIT 1"
);

if (!$stmt) {
    die("Unable to retrieve order information.");
}

$stmt->bind_param("ii", $order_id, $restaurant_id);
$stmt->execute();

$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    die("Order not found or you are not authorized to manage it.");
}

// STEP 6: Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// STEP 7: Define valid restaurant status transitions
$allowed_transitions = [
    'pending' => 'confirmed',
    'confirmed' => 'preparing',
    'preparing' => 'ready'
];

// STEP 8: Process status update
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submitted_token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submitted_token) ||
        !hash_equals($_SESSION['csrf_token'], $submitted_token)
    ) {
        die("Invalid request. Please try again.");
    }

    $new_status = $_POST['order_status'] ?? '';

    if (!is_string($new_status)) {
        die("Invalid order status.");
    }

    $current_status = $order['order_status'];

    if (
        !isset($allowed_transitions[$current_status]) ||
        $allowed_transitions[$current_status] !== $new_status
    ) {
        die("This order cannot be moved to that status.");
    }

    // Update only if the order still has its original status.
    $stmt = $conn->prepare(
        "UPDATE orders
         SET order_status = ?
         WHERE id = ?
           AND restaurant_id = ?
           AND order_status = ?"
    );

    if (!$stmt) {
        die("Unable to prepare order status update.");
    }

    $stmt->bind_param(
        "siis",
        $new_status,
        $order_id,
        $restaurant_id,
        $current_status
    );

    if (!$stmt->execute()) {
        $stmt->close();
        die("Unable to update order status.");
    }

    $updated = $stmt->affected_rows;
    $stmt->close();

    if ($updated !== 1) {
        die("The order status has changed. Refresh and try again.");
    }

    // Redirect after successful update
    header(
        "Location: " .
        url('restaurant/update_order_status.php?order_id=' . $order_id . '&updated=1')
    );
    exit;
}

// STEP 9: Load order items
$stmt = $conn->prepare(
    "SELECT
        oi.quantity,
        oi.unit_price,
        oi.subtotal,
        fi.food_name
     FROM order_items oi
     INNER JOIN food_items fi ON oi.food_item_id = fi.id
     WHERE oi.order_id = ?"
);

if (!$stmt) {
    die("Unable to retrieve order items.");
}

$stmt->bind_param("i", $order_id);
$stmt->execute();

$result = $stmt->get_result();

$order_items = [];

while ($item = $result->fetch_assoc()) {
    $order_items[] = $item;
}

$stmt->close();

// STEP 10: Set page title and load header
$pageTitle = "Update Order | CampusEats";

require_once "../includes/header.php";

?>

<!-- PAGE HEADING -->
<div class="page-heading">

    <p class="text-muted-custom mb-2">
        RESTAURANT MANAGEMENT
    </p>

    <h1>Order #<?= (int) $order['id'] ?></h1>

    <p>
        Review the order and update its progress.
    </p>

</div>

<?php if (isset($_GET['updated'])): ?>

    <div class="ui-card mb-4">
        <p class="mb-0">
            <strong>Order status updated successfully.</strong>
        </p>
    </div>

<?php endif; ?>

<!-- ORDER INFORMATION -->
<div class="ui-card mb-4">

    <h3 class="ui-card-title mb-3">
        Customer Information
    </h3>

    <p>
        <strong>Name:</strong>
        <?= e($order['customer_name']) ?>
    </p>

    <p>
        <strong>Phone:</strong>
        <?= e($order['customer_phone'] ?? 'Not provided') ?>
    </p>

    <p>
        <strong>Delivery Address:</strong>
        <?= e($order['delivery_address']) ?>
    </p>

    <p>
        <strong>Total:</strong>
        <?= number_format((float) $order['total_amount'], 2) ?> ETB
    </p>

    <p class="mb-0">
        <strong>Current Status:</strong>
        <?= e(ucwords(str_replace('_', ' ', $order['order_status']))) ?>
    </p>

</div>

<!-- ORDER ITEMS -->
<div class="ui-card mb-4">

    <h3 class="ui-card-title mb-3">
        Ordered Food
    </h3>

    <?php if (empty($order_items)): ?>

        <p class="text-muted-custom">
            No order items were found.
        </p>

    <?php else: ?>

        <div class="table-wrapper">

            <table class="table-custom">

                <thead>
                    <tr>
                        <th>Food</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($order_items as $item): ?>

                        <tr>

                            <td><?= e($item['food_name']) ?></td>

                            <td><?= (int) $item['quantity'] ?></td>

                            <td>
                                <?= number_format((float) $item['unit_price'], 2) ?> ETB
                            </td>

                            <td>
                                <?= number_format((float) $item['subtotal'], 2) ?> ETB
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>

<!-- UPDATE ORDER STATUS -->
<div class="ui-card mb-4">

    <h3 class="ui-card-title mb-3">
        Update Order Status
    </h3>

    <?php if (isset($allowed_transitions[$order['order_status']])): ?>

        <p class="text-muted-custom">
            The next available status is:
            <strong>
                <?= e(ucwords(str_replace('_', ' ', $allowed_transitions[$order['order_status']]))) ?>
            </strong>
        </p>

        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['csrf_token']) ?>"
            >

            <input
                type="hidden"
                name="order_status"
                value="<?= e($allowed_transitions[$order['order_status']]) ?>"
            >

            <button
                type="submit"
                class="btn-custom btn-primary-custom"
                onclick="return confirm('Are you sure you want to update this order?')"
            >
                Update Order Status
            </button>

        </form>

    <?php elseif ($order['order_status'] === 'ready'): ?>

        <p class="text-muted-custom">
            This order is ready. Delivery management takes over from this stage.
        </p>

    <?php else: ?>

        <p class="text-muted-custom">
            No further restaurant status updates are available for this order.
        </p>

    <?php endif; ?>

</div>

<a
    href="<?= e(url('restaurant/manage_orders.php')) ?>"
    class="btn-custom btn-secondary-custom"
>
    Back to Manage Orders
</a>

<?php require_once "../includes/footer.php"; ?>
