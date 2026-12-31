
<?php

require_once "../includes/functions.php";
require_once "../config/db.php";

// STEP 1: Check customer login
if (!isLoggedIn()) {
    die("Please log in first. Authentication integration is pending.");
}

$customer_id = (int) $_SESSION['user_id'];

// STEP 2: Retrieve customer orders
$stmt = $conn->prepare(
    "SELECT
        o.id,
        r.restaurant_name,
        o.total_amount,
        o.order_status,
        o.created_at
     FROM orders o
     INNER JOIN restaurants r
        ON o.restaurant_id = r.id
     WHERE o.customer_id = ?
     ORDER BY o.created_at DESC"
);

if (!$stmt) {
    die("Unable to retrieve your order history.");
}

$stmt->bind_param("i", $customer_id);

if (!$stmt->execute()) {
    $stmt->close();
    die("Unable to load your orders. Please try again.");
}

$result = $stmt->get_result();

$orders = [];

while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}

$stmt->close();

// STEP 3: Set page title
$pageTitle = "My Orders | CampusEats";

// STEP 4: Load shared header
require_once "../includes/header.php";

// STEP 5: Determine status badge style
function orderStatusClass($status)
{
    switch ($status) {

        case "delivered":
            return "status-success";

        case "cancelled":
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
        CUSTOMER ACCOUNT
    </p>

    <h1>My Orders</h1>

    <p>
        Track your orders and view your previous purchases.
    </p>

</div>

<!-- ORDER SUMMARY -->
<div class="ui-card mb-4">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

        <div>

            <div class="stat-label">
                Total Orders
            </div>

            <div class="stat-value">
                <?= count($orders) ?>
            </div>

        </div>

        <a
            href="<?= e(url('index.php')) ?>"
            class="btn-custom btn-primary-custom"
        >
            Explore Campus Food
        </a>

    </div>

</div>

<?php if (empty($orders)): ?>

    <!-- EMPTY ORDER HISTORY -->
    <div class="ui-card text-center py-5">

        <div style="font-size: 42px;">
            🍽️
        </div>

        <h3 class="ui-card-title mt-3">
            No orders yet
        </h3>

        <p class="text-muted-custom">
            You haven't placed any orders yet.
            Explore campus restaurants and find something delicious.
        </p>

        <a
            href="<?= e(url('index.php')) ?>"
            class="btn-custom btn-primary-custom"
        >
            Browse Food
        </a>

    </div>

<?php else: ?>

    <!-- ORDER HISTORY TABLE -->
    <div class="ui-card">

        <h3 class="ui-card-title mb-4">
            Order History
        </h3>

        <div class="table-wrapper">

            <table class="table-custom">

                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Restaurant</th>
                        <th>Total</th>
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
                                <?= e($order['restaurant_name']) ?>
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

                                <span class="status <?= e(orderStatusClass($order['order_status'])) ?>">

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
                                    href="<?= e(url('customer/order_details.php?id=' . (int) $order['id'])) ?>"
                                    class="btn-custom btn-secondary-custom"
                                >
                                    View Details
                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>

<?php endif; ?>

<?php require_once "../includes/footer.php"; ?>
