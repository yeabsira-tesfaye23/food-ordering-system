
<?php

session_start();

require_once "../config/db.php";

// STEP 1: Check customer login
if (!isset($_SESSION['user_id'])) {
    die("Please log in before placing an order.");
}

$customer_id = $_SESSION['user_id'];


// STEP 2: Find the customer's shopping cart
$stmt = $conn->prepare(
    "SELECT id FROM carts
     WHERE customer_id = ?
     ORDER BY id DESC
     LIMIT 1"
);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("i", $customer_id);
$stmt->execute();

$result = $stmt->get_result();
$cart = $result->fetch_assoc();

$stmt->close();

if (!$cart) {
    die("No shopping cart was found. Please add items first.");
}

$cart_id = $cart['id'];


// STEP 3: Retrieve food items and their details
$stmt = $conn->prepare(
    "SELECT cart_items.food_item_id,
            cart_items.quantity,
            food_items.food_name,
            food_items.price
     FROM cart_items
     JOIN food_items
     ON cart_items.food_item_id = food_items.id
     WHERE cart_items.cart_id = ?"
);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("i", $cart_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    die("Your shopping cart is empty.");
}


// STEP 4: Calculate the total amount
$cart_items = [];
$total_amount = 0;

while ($item = $result->fetch_assoc()) {

    $subtotal = $item['price'] * $item['quantity'];

    $total_amount = $total_amount + $subtotal;

    $item['subtotal'] = $subtotal;

    $cart_items[] = $item;
}

$stmt->close();


// STEP 5: Identify the restaurant
$stmt = $conn->prepare(
    "SELECT DISTINCT food_items.restaurant_id
     FROM food_items
     JOIN cart_items
     ON food_items.id = cart_items.food_item_id
     WHERE cart_items.cart_id = ?"
);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("i", $cart_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    die("No restaurant was found for your cart items.");
}

if ($result->num_rows > 1) {
    $stmt->close();
    die("Your cart contains food from multiple restaurants. Please order from one restaurant at a time.");
}

$restaurant = $result->fetch_assoc();

$restaurant_id = $restaurant['restaurant_id'];

$stmt->close();


// STEP 6: Validate delivery address
if (
    !isset($_POST['delivery_address']) ||
    empty(trim($_POST['delivery_address']))
) {
    die("Please enter your delivery address.");
}

$delivery_address = trim($_POST['delivery_address']);


// STEP 7: Start database transaction
$conn->begin_transaction();


// STEP 8: Create the order
$stmt = $conn->prepare(
    "INSERT INTO orders
    (customer_id, restaurant_id, total_amount, delivery_address)
    VALUES (?, ?, ?, ?)"
);

if (!$stmt) {
    $conn->rollback();
    die("Failed to prepare order: " . $conn->error);
}

$stmt->bind_param(
    "iids",
    $customer_id,
    $restaurant_id,
    $total_amount,
    $delivery_address
);

if (!$stmt->execute()) {

    $error = $stmt->error;

    $stmt->close();

    $conn->rollback();

    die("Failed to create order: " . $error);
}

$order_id = $conn->insert_id;

$stmt->close();


// STEP 9: Save individual order items
foreach ($cart_items as $item) {

    $stmt = $conn->prepare(
        "INSERT INTO order_items
        (order_id, food_item_id, quantity, unit_price, subtotal)
        VALUES (?, ?, ?, ?, ?)"
    );

    if (!$stmt) {
        $error = $conn->error;
        $conn->rollback();
        die("Failed to prepare order item: " . $error);
    }

    $stmt->bind_param(
        "iiidd",
        $order_id,
        $item['food_item_id'],
        $item['quantity'],
        $item['price'],
        $item['subtotal']
    );

    if (!$stmt->execute()) {

        $error = $stmt->error;

        $stmt->close();

        $conn->rollback();

        die("Failed to save order item: " . $error);
    }

    $stmt->close();
}


// STEP 10: Clear the shopping cart
$stmt = $conn->prepare(
    "DELETE FROM cart_items
     WHERE cart_id = ?"
);

if (!$stmt) {
    $error = $conn->error;
    $conn->rollback();
    die("Failed to prepare cart clearing: " . $error);
}

$stmt->bind_param("i", $cart_id);

if (!$stmt->execute()) {

    $error = $stmt->error;

    $stmt->close();

    $conn->rollback();

    die("Failed to clear shopping cart: " . $error);
}

$stmt->close();


// STEP 11: Save all database changes
if (!$conn->commit()) {
    $conn->rollback();
    die("Failed to complete your order.");
}


// STEP 12: Confirm successful order
echo "Order placed successfully! Your Order ID is: " . $order_id;

?>
