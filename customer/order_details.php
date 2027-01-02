<?php

require_once "../includes/functions.php";
require_once "../config/database.php";

$conn = $con;

// STEP 1: CHECK LOGIN
if (!isLoggedIn()) {
    header("Location: ../auth/login.php");
    exit;
}

$customer_id = (int) $_SESSION['user_id'];

// STEP 2: GET ORDER ID
$order_id = $_GET['order_id'] ?? $_GET['id'] ?? null;

if (
    !$order_id ||
    !filter_var($order_id, FILTER_VALIDATE_INT) ||
    $order_id <= 0
) {
    die("Invalid order ID.");
}

$order_id = (int)$order_id;

// STEP 3: GET ONLY THE CUSTOMER'S ORDER
$stmt = $conn->prepare(
    "SELECT
        orders.id,
        restaurants.restaurant_name,
        orders.total_amount,
        orders.delivery_address,
        orders.order_status,
        orders.created_at
     FROM orders
     JOIN restaurants
        ON orders.restaurant_id = restaurants.id
     WHERE orders.id = ? AND orders.customer_id = ?"
);

if (!$stmt) {
    die("Database error. Please try again later.");
}

$stmt->bind_param("ii", $order_id, $customer_id);
$stmt->execute();

$result = $stmt->get_result();
$order = $result->fetch_assoc();

$stmt->close();

if (!$order) {
    die("Order not found or you do not have permission to view it.");
}

// STEP 4: GET ORDER ITEMS
$stmt = $conn->prepare(
    "SELECT
        food_items.food_name,
        order_items.quantity,
        order_items.unit_price,
        order_items.subtotal
     FROM order_items
     JOIN food_items
        ON order_items.food_item_id = food_items.id
     WHERE order_items.order_id = ?"
);

if (!$stmt) {
    die("Database error. Please try again later.");
}

$stmt->bind_param("i", $order_id);
$stmt->execute();

$items_result = $stmt->get_result();

$items = [];

while ($item = $items_result->fetch_assoc()) {
    $items[] = $item;
}

$stmt->close();

// PAGE TITLE
$pageTitle = "Order #" . $order['id'] . " | CampusEats";

// STATUS STYLE
function orderDetailsStatusClass($status) {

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

require_once "../includes/header.php";

?>

<div class="page-heading">

    <p class="text-muted-custom mb-2">
        CUSTOMER ACCOUNT / ORDER DETAILS
    </p>

    <h1>Order #<?= (int)$order['id'] ?></h1>

    <p>Review your order information and purchased items.</p>

</div>


<div class="mb-4">

    <a href="order_history.php"
       class="btn-custom btn-secondary-custom">

        &larr; Back to My Orders

    </a>

</div>


<div class="row g-4">

    <div class="col-lg-8">

        <div class="ui-card mb-4">

            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">

                <div>

                    <p class="text-muted-custom mb-1">
                        RESTAURANT
                    </p>

                    <h3 class="ui-card-title">
                        <?= e($order['restaurant_name']) ?>
                    </h3>

                </div>

                <span class="status <?= e(orderDetailsStatusClass($order['order_status'])) ?>">

                    <?= e(ucwords(str_replace("_", " ", $order['order_status']))) ?>

                </span>

            </div>


            <div class="row g-3">

                <div class="col-md-6">

                    <p class="text-muted-custom mb-1">
                        Order Number
                    </p>

                    <strong>
                        #<?= (int)$order['id'] ?>
                    </strong>

                </div>


                <div class="col-md-6">

                    <p class="text-muted-custom mb-1">
                        Order Date
                    </p>

                    <strong>
                        <?= e(date("M d, Y - h:i A", strtotime($order['created_at']))) ?>
                    </strong>

                </div>


                <div class="col-12">

                    <p class="text-muted-custom mb-1">
                        Delivery Address
                    </p>

                    <strong>
                        <?= e($order['delivery_address']) ?>
                    </strong>

                </div>

            </div>

        </div>


        <div class="ui-card">

            <h3 class="ui-card-title mb-4">
                Ordered Items
            </h3>


            <?php if (empty($items)): ?>

                <p class="text-muted-custom">
                    No food items were found for this order.
                </p>

            <?php else: ?>

                <div class="table-wrapper">

                    <table class="table-custom">

                        <thead>

                            <tr>
                                <th>Food Item</th>
                                <th>Quantity</th>
                                <th>Unit Price</th>
                                <th>Subtotal</th>
                            </tr>

                        </thead>


                        <tbody>

                            <?php foreach ($items as $item): ?>

                                <tr>

                                    <td>
                                        <strong>
                                            <?= e($item['food_name']) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= (int)$item['quantity'] ?>
                                    </td>

                                    <td>
                                        <?= number_format((float)$item['unit_price'], 2) ?> ETB
                                    </td>

                                    <td>
                                        <strong>
                                            <?= number_format((float)$item['subtotal'], 2) ?> ETB
                                        </strong>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>

    </div>


    <div class="col-lg-4">

        <div class="ui-card">

            <h3 class="ui-card-title mb-4">
                Payment Summary
            </h3>


            <div class="d-flex justify-content-between mb-3">

                <span class="text-muted-custom">
                    Items
                </span>

                <strong>
                    <?= count($items) ?>
                </strong>

            </div>


            <div class="d-flex justify-content-between mb-3">

                <span class="text-muted-custom">
                    Order Status
                </span>

                <strong>
                    <?= e(ucwords(str_replace("_", " ", $order['order_status']))) ?>
                </strong>

            </div>


            <hr>


            <div class="d-flex justify-content-between align-items-center">

                <span>
                    <strong>Total Amount</strong>
                </span>

                <h3 class="mb-0">

                    <?= number_format((float)$order['total_amount'], 2) ?>

                    <small>ETB</small>

                </h3>

            </div>


            <p class="text-muted-custom mt-3 mb-0">

                Thank you for ordering with CampusEats.

            </p>

        </div>

    </div>

</div>


<?php require_once "../includes/footer.php"; ?>