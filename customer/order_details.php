<?php
session_start();
require_once "../config/db.php";
if(!isset($SESSION['user_id'])){
    die("Please log in to view your order details.");
}
$customer_id=$_session['user_id'];
// STEP 2: Validate the order ID
if (!isset($_GET['order_id']) || !filter_var($_GET['order_id'], FILTER_VALIDATE_INT)) {
    die("Invalid order ID.");
}

$order_id = $_GET['order_id'];


// STEP 3: Retrieve order information
$stmt = $conn->prepare(
    "SELECT orders.id,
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
    die("Database error: " . $conn->error);
}

$stmt->bind_param("ii", $order_id, $customer_id);
$stmt->execute();

$result = $stmt->get_result();
$order = $result->fetch_assoc();

$stmt->close();

if (!$order) {
    die("Order not found or you do not have permission to view it.");
}
// STEP 4: Retrieve food items in this order
$stmt = $conn->prepare(
    "SELECT food_items.food_name,
            order_items.quantity,
            order_items.unit_price,
            order_items.subtotal
     FROM order_items
     JOIN food_items
     ON order_items.food_item_id = food_items.id
     WHERE order_items.order_id = ?"
);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("i", $order_id);
$stmt->execute();

$items_result = $stmt->get_result();

$stmt->close();
// STEP 5: Display order information
echo "<h2>Order Details #" . $order['id'] . "</h2>";

echo "<p>Restaurant: " . htmlspecialchars($order['restaurant_name']) . "</p>";
echo "<p>Delivery Address: " . htmlspecialchars($order['delivery_address']) . "</p>";
echo "<p>Order Status: " . htmlspecialchars($order['order_status']) . "</p>";
echo "<p>Order Date: " . htmlspecialchars($order['created_at']) . "</p>";

echo "<h3>Ordered Food Items</h3>";

if ($items_result->num_rows === 0) {
    echo "No food items found for this order.";
} else {

    while ($item = $items_result->fetch_assoc()) {

        echo "<div>";

        echo "<strong>" . htmlspecialchars($item['food_name']) . "</strong><br>";

        echo "Quantity: " . $item['quantity'] . "<br>";

        echo "Unit Price: " . number_format($item['unit_price'], 2) . " ETB<br>";

        echo "Subtotal: " . number_format($item['subtotal'], 2) . " ETB";

        echo "</div><hr>";
    }
}
echo"<h3>Total Amout:" . number_format($order['total_amount'],2). "ETB</h3>";
?>