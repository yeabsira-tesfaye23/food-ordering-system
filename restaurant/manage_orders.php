
<?php

require_once "../includes/functions.php";
require_once "../config/db.php";

// STEP 1: Check login
if (!isLoggedIn()) {
    die("Please log in to manage restaurant orders.");
}

$owner_id = (int) $_SESSION['user_id'];

// STEP 2: Find the restaurant belonging to this owner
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
    die(
        "No restaurant is registered under your account. " .
        "Please complete restaurant registration first."
    );
}

$restaurant_id = (int) $restaurant['id'];

// STEP 3: Retrieve restaurant orders
$stmt = $conn->prepare(
    "SELECT
        o.id,
        o.customer_id,
        u.full_name AS customer_name,
        u.phone AS customer_phone,
        o.total_amount,
        o.delivery_address,
        o.order_status,
        o.created_at
     FROM orders o
     INNER JOIN users u ON o.customer_id = u.id
     WHERE o.restaurant_id = ?
     ORDER BY o.created_at DESC"
);

if (!$stmt) {
    die("Unable to retrieve restaurant orders.");
}

$stmt->bind_param("i", $restaurant_id);

if (!$stmt->execute()) {
    $stmt->close();
    die("Unable to load restaurant orders.");
}

$result = $stmt->get_result();

$orders = [];

$total_orders = 0;
$pending_orders = 0;
$active_orders = 0;
$delivered_orders = 0;

while ($order = $result->fetch_assoc()) {

    $orders[] = $order;

    $total_orders++;

    if ($order['order_status'] === 'pending') {
        $pending_orders++;
    }

    if (in_array(
        $order['order_status'],
        ['confirmed', 'preparing', 'ready', 'out_for_delivery']
    )) {
        $active_orders++;
    }

    if ($order['order_status'] === 'delivered') {
        $delivered_orders++;
    }
}

$stmt->close();

// STEP 4: Set page title
$pageTitle = "Manage Orders | CampusEats";

// STEP 5: Load shared header
require_once "../includes/header.php";

// STEP 6: Status badge style
function restaurantOrderStatusClass($status)
{
    switch ($status) {

        case "delivered":
            return "status-success";

        case "cancelled":
        case "failed":
            return "status-danger";

        case "pending":
            return "status-warning";

        default:
            return "status-neutral";
    }
}

?>

<!-- PAGE HEADING -->
<div class="page-heading">

    <p class="text-muted-custom mb-2">
        RESTAURANT MANAGEMENT
    </p>

    <h1>Manage Orders</h1>

    <p>
        View customer orders and manage their progress.
    </p>

    <p class="text-muted-custom">
        Restaurant: <strong><?= e($restaurant['restaurant_name']) ?></strong>
    </p>

</div>

<!-- ORDER STATISTICS -->
<div class="row g-3 mb-4">

    <div class="col-md-3 col-6">
        <div class="ui-card">
            <div class="stat-label">Total Orders</div>
            <div class="stat-value"><?= $total_orders ?></div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="ui-card">
            <div class="stat-label">Pending</div>
            <div class="stat-value"><?= $pending_orders ?></div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="ui-card">
            <div class="stat-label">Active</div>
            <div class="stat-value"><?= $active_orders ?></div>
        </div>
    </div>

    <div class="col-md-3 col-6">
        <div class="ui-card">
            <div class="stat-label">Delivered</div>
            <div class="stat-value"><?= $delivered_orders ?></div>
        </div>
    </div>

</div>

<!-- ORDERS TABLE -->
<div class="ui-card">

    <h3 class="ui-card-title mb-4">
        Customer Orders
    </h3>

    <?php if (empty($orders)): ?>

        <div class="text-center py-5">

            <div style="font-size: 42px;">📦</div>

            <h3 class="ui-card-title mt-3">
                No orders yet
            </h3>

            <p class="text-muted-custom">
                New customer orders will appear here.
            </p>

        </div>

    <?php else: ?>

        <div class="table-wrapper">

            <table class="table-custom">

                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Total</th>
                        <th>Delivery Address</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($orders as $order): ?>

                        <tr>

                            <td>
                                <strong>
                                    #<?= (int) $order['id'] ?>
                                </strong>
                            </td>

                            <td>
                                <?= e($order['customer_name']) ?>
                            </td>

                            <td>
                                <?= e($order['customer_phone'] ?? 'Not provided') ?>
                            </td>

                            <td>
                                <strong>
                                    <?= number_format(
                                        (float) $order['total_amount'],
                                        2
                                    ) ?> ETB
                                </strong>
                            </td>

                            <td>
                                <?= e($order['delivery_address']) ?>
                            </td>

                            <td>
                                <span class="status <?= e(restaurantOrderStatusClass($order['order_status'])) ?>">
                                    <?= e(
                                        ucwords(
                                            str_replace(
                                                "_",
                                                " ",
                                                $order['order_status']
                                            )
                                        )
                                    ) ?>
                                </span>
                            </td>

                            <td>
                                <?php
                                $timestamp = strtotime($order['created_at']);

                                echo $timestamp !== false
                                    ? e(date("M d, Y", $timestamp))
                                    : "Date unavailable";
                                ?>
                            </td>

                            <td>
                                <a
                                    href="<?= e(url('restaurant/update_order_status.php?order_id=' . (int) $order['id'])) ?>"
                                    class="btn-custom btn-secondary-custom"
                                >
                                    Manage
                                </a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>

<?php require_once "../includes/footer.php"; ?>
