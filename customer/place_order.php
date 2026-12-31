
<?php

require_once "../includes/functions.php";
require_once "../config/db.php";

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

if (strlen($delivery_address) > 500) {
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
            fi.availability,
            r.status AS restaurant_status
         FROM cart_items ci
         JOIN food_items fi ON ci.food_item_id = fi.id
         JOIN restaurants r ON fi.restaurant_id = r.id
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
    $total_amount = 0;
    $restaurant_id = null;

    while ($item = $result->fetch_assoc()) {

        if ($item['availability'] !== 'available') {
            throw new Exception(
                $item['food_name'] . " is currently unavailable."
            );
        }

        if ($item['restaurant_status'] !== 'approved') {
            throw new Exception(
                "This restaurant is not currently accepting orders."
            );
        }

        $quantity = (int) $item['quantity'];
        $price = (float) $item['price'];

        if ($quantity < 1 || $price < 0) {
            throw new Exception("Invalid food quantity or price.");
        }

        if ($restaurant_id === null) {
            $restaurant_id = (int) $item['restaurant_id'];
        } elseif ($restaurant_id !== (int) $item['restaurant_id']) {
            throw new Exception(
                "Your cart contains food from multiple restaurants."
            );
        }

        $subtotal = $price * $quantity;
        $total_amount += $subtotal;

        $cart_items[] = [
            'food_item_id' => (int) $item['food_item_id'],
            'quantity' => $quantity,
            'price' => $price,
            'subtotal' => $subtotal
        ];
    }

    $stmt->close();

    if (empty($cart_items)) {
        throw new Exception("Your shopping cart is empty.");
    }

    // STEP 8: Create order
    $stmt = $conn->prepare(
        "INSERT INTO orders
        (customer_id, restaurant_id, total_amount, delivery_address)
        VALUES (?, ?, ?, ?)"
    );

    if (!$stmt) {
        throw new Exception("Unable to prepare your order.");
    }

    $stmt->bind_param(
        "iids",
        $customer_id,
        $restaurant_id,
        $total_amount,
        $delivery_address
    );

    if (!$stmt->execute()) {
        throw new Exception("Failed to create your order.");
    }

    $order_id = $conn->insert_id;
    $stmt->close();

    // STEP 9: Save order items
    $stmt = $conn->prepare(
        "INSERT INTO order_items
        (order_id, food_item_id, quantity, unit_price, subtotal)
        VALUES (?, ?, ?, ?, ?)"
    );

    if (!$stmt) {
        throw new Exception("Unable to prepare order items.");
    }

    foreach ($cart_items as $item) {

        $stmt->bind_param(
            "iiidd",
            $order_id,
            $item['food_item_id'],
            $item['quantity'],
            $item['price'],
            $item['subtotal']
        );

        if (!$stmt->execute()) {
            throw new Exception("Failed to save an order item.");
        }
    }

    $stmt->close();

    // STEP 10: Clear cart
    $stmt = $conn->prepare(
        "DELETE FROM cart_items WHERE cart_id = ?"
    );

    if (!$stmt) {
        throw new Exception("Unable to clear your cart.");
    }

    $stmt->bind_param("i", $cart_id);

    if (!$stmt->execute()) {
        throw new Exception("Failed to clear your cart.");
    }

    $stmt->close();

    // STEP 11: Commit transaction
    $conn->commit();

    // Prevent reuse of checkout token
    unset($_SESSION['csrf_token']);

    // STEP 12: Redirect to order details
    header(
        "Location: order_details.php?order_id=" . $order_id
    );
    exit;

} catch (Throwable $error) {

    $conn->rollback();

    error_log("CampusEats order error: " . $error->getMessage());

    die(
        "Order failed. Please try again or contact the administrator."
    );
}

?>
