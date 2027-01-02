<?php

require_once "../includes/functions.php";
require_once "../config/database.php";

$conn = $con;

// STEP 1: Check customer login
if (!isLoggedIn()) {
    die("Please log in before placing an order.");
}

$customer_id = (int) $_SESSION['user_id'];

// STEP 2: Validate POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request method.");
}

// STEP 3: Validate CSRF token
$submitted_token = $_POST['csrf_token'] ?? '';

if (
    !is_string($submitted_token) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $submitted_token)
) {
    die("Invalid request. Please try again.");
}

// STEP 4: Validate delivery address
$delivery_address = $_POST['delivery_address'] ?? '';

if (!is_string($delivery_address)) {
    die("Invalid delivery address.");
}

$delivery_address = trim($delivery_address);

if ($delivery_address === '') {
    die("Please enter your delivery address.");
}

if (strlen($delivery_address) > 255) {
    die("Delivery address is too long.");
}

// STEP 5: Find customer's cart
$stmt = $conn->prepare(
    "SELECT id FROM carts
     WHERE customer_id = ?
     ORDER BY id DESC
     LIMIT 1"
);

if (!$stmt) {
    die("Unable to access your shopping cart.");
}

$stmt->bind_param("i", $customer_id);
$stmt->execute();

$cart = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$cart) {
    die("No shopping cart was found.");
}

$cart_id = (int) $cart['id'];

// STEP 6: Start transaction
$conn->begin_transaction();

try {

    // STEP 7: Retrieve and lock cart items
    $stmt = $conn->prepare(
        "SELECT
            ci.food_item_id,
            ci.quantity,
            fi.food_name,
            fi.price,
            fi.restaurant_id,
            fi.availability
         FROM cart_items ci
         JOIN food_items fi ON ci.food_item_id = fi.id
         WHERE ci.cart_id = ?
         FOR UPDATE"
    );

    if (!$stmt) {
        throw new Exception("Unable to retrieve cart items.");
    }

    $stmt->bind_param("i", $cart_id);
    $stmt->execute();

    $result = $stmt->get_result();

    $cart_items = [];

    while ($row = $result->fetch_assoc()) {

        if (
            strtolower($row['availability']) !== 'available' ||
            (int)$row['quantity'] <= 0
        ) {
            throw new Exception(
                "One or more food items are unavailable."
            );
        }

        $cart_items[] = $row;
    }

    $stmt->close();

    if (empty($cart_items)) {
        throw new Exception("Your shopping cart is empty.");
    }

    // STEP 8: Group food items by restaurant
    $restaurant_orders = [];

    foreach ($cart_items as $item) {

        $restaurant_id = (int)$item['restaurant_id'];

        if (!isset($restaurant_orders[$restaurant_id])) {
            $restaurant_orders[$restaurant_id] = [];
        }

        $restaurant_orders[$restaurant_id][] = $item;
    }

    // STEP 9: Prepare order and order item statements
    $order_stmt = $conn->prepare(
        "INSERT INTO orders
        (customer_id, total_amount, restaurant_id, delivery_address)
        VALUES (?, ?, ?, ?)"
    );

    if (!$order_stmt) {
        throw new Exception("Unable to prepare order.");
    }

    $item_stmt = $conn->prepare(
        "INSERT INTO order_items
        (order_id, food_item_id, quantity, unit_price, subtotal)
        VALUES (?, ?, ?, ?, ?)"
    );

    if (!$item_stmt) {
        throw new Exception("Unable to prepare order items.");
    }

    // STEP 10: Create orders for each restaurant
    $created_orders = [];

    foreach ($restaurant_orders as $restaurant_id => $items) {

        $total_amount = 0;

        foreach ($items as $item) {

            $subtotal = (float)$item['price'] * (int)$item['quantity'];

            $total_amount += $subtotal;
        }

        $total_amount = round($total_amount, 2);

        // Insert order
        $order_stmt->bind_param(
            "idis",
            $customer_id,
            $total_amount,
            $restaurant_id,
            $delivery_address
        );

        if (!$order_stmt->execute()) {
            throw new Exception("Unable to save your order.");
        }

        $order_id = $conn->insert_id;

        $created_orders[] = $order_id;

        // Insert individual order items
        foreach ($items as $item) {

            $food_item_id = (int)$item['food_item_id'];
            $quantity = (int)$item['quantity'];
            $unit_price = (float)$item['price'];

            $subtotal = round(
                $quantity * $unit_price,
                2
            );

            $item_stmt->bind_param(
                "iiidd",
                $order_id,
                $food_item_id,
                $quantity,
                $unit_price,
                $subtotal
            );

            if (!$item_stmt->execute()) {
                throw new Exception(
                    "Unable to save order items."
                );
            }
        }
    }

    $order_stmt->close();
    $item_stmt->close();

    // STEP 11: Clear customer's cart
    $delete_stmt = $conn->prepare(
        "DELETE FROM cart_items WHERE cart_id = ?"
    );

    if (!$delete_stmt) {
        throw new Exception("Unable to clear shopping cart.");
    }

    $delete_stmt->bind_param("i", $cart_id);

    if (!$delete_stmt->execute()) {
        throw new Exception("Unable to clear shopping cart.");
    }

    $delete_stmt->close();

    // STEP 12: Commit transaction
    $conn->commit();

    // STEP 13: Display confirmation
    ?>

    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Order Successful</title>
        <link rel="stylesheet" href="../assets/css/style.css">
    </head>

    <body>

        <div class="order-success">

            <h1>Order Placed Successfully!</h1>

            <p>Your order has been received.</p>

            <h3>Order Number(s):</h3>

            <?php foreach ($created_orders as $id): ?>

                <p>Order #<?php echo (int)$id; ?></p>

            <?php endforeach; ?>

            <p>Thank you for ordering with us!</p>

            <a href="order_history.php">
                View My Orders
            </a>

            <br><br>

            <a href="restaurants.php">
                Continue Shopping
            </a>

        </div>

    </body>

    </html>

    <?php

} catch (Throwable $error) {

    $conn->rollback();

    error_log(
        "Order placement failed: " . $error->getMessage()
    );

    die(
        "Your order could not be placed. Please check your cart and try again."
    );
}

?>