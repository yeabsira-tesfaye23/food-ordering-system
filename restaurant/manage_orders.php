<?php

session_start();

require_once "../config/db.php";


// STEP 1: Check login
if (!isset($_SESSION['user_id'])) {
    die("Please log in to manage restaurant orders.");
}

$owner_id = $_SESSION['user_id'];


// STEP 2: Find the owner's restaurant
$stmt = $conn->prepare(
    "SELECT id, restaurant_name
     FROM restaurants
     WHERE owner_id = ?
     LIMIT 1"
);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("i", $owner_id);

if (!$stmt->execute()) {
    die("Failed to find restaurant: " . $stmt->error);
}

$result = $stmt->get_result();
$restaurant = $result->fetch_assoc();

$stmt->close();

if (!$restaurant) {
    die("No restaurant is registered under your account.");
}

$restaurant_id = $restaurant['id'];


// STEP 3: Retrieve orders for this restaurant
$stmt = $conn->prepare(
    "SELECT orders.id,
            users.full_name,
            orders.total_amount,
            orders.delivery_address,
            orders.order_status,
            orders.created_at
     FROM orders
     JOIN users
     ON orders.customer_id = users.id
     WHERE orders.restaurant_id = ?
     ORDER BY orders.created_at DESC"
);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("i", $restaurant_id);

if (!$stmt->execute()) {
    die("Failed to retrieve orders: " . $stmt->error);
}

$orders_result = $stmt->get_result();

$stmt->close();


// STEP 4: Display restaurant orders
echo "<h2>Orders for " . htmlspecialchars($restaurant['restaurant_name']) . "</h2>";

if ($orders_result->num_rows === 0) {

    echo "No orders have been received yet.";

} else {

    while ($order = $orders_result->fetch_assoc()) {

        echo "<div>";

        echo "<h3>Order #" . (int)$order['id'] . "</h3>";

        echo "Customer: " . htmlspecialchars($order['full_name']) . "<br>";

        echo "Total Amount: " . number_format($order['total_amount'], 2) . " ETB<br>";

        echo "Delivery Address: " . htmlspecialchars($order['delivery_address']) . "<br>";

        echo "Status: " . htmlspecialchars($order['order_status']) . "<br>";

        echo "Date: " . htmlspecialchars($order['created_at']) . "<br>";

        echo "<a href='update_order_status.php?order_id=" . (int)$order['id'] . "'>Update Order Status</a>";

        echo "</div><hr>";
    }
}

?>
