<?php
session_start();
require_once "../config/db.php";
// STEP 1: Check customer login
if (!isset($_SESSION['user_id'])) {
    die("Please log in before cancelling an order.");
}

$customer_id = $_SESSION['user_id'];


// STEP 2: Validate order ID
if (!isset($_GET['order_id']) || !filter_var($_GET['order_id'], FILTER_VALIDATE_INT)) {
    die("Invalid order ID.");
}

$order_id = $_GET['order_id'];


// STEP 3: Find the customer's order
$stmt = $conn->prepare(
    "SELECT id, order_status
     FROM orders
     WHERE id = ? AND customer_id = ?"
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
    die("Order not found or you do not have permission to cancel it.");
}
// STEP 4: Check whether the order can be cancelled
if ($order['order_status'] !== 'pending') {
    die("This order cannot be cancelled because it is already being processed.");
}


// STEP 5: Update the order status
$stmt = $conn->prepare(
    "UPDATE orders
     SET order_status = 'cancelled'
     WHERE id = ? AND customer_id = ? AND order_status = 'pending'"
);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("ii", $order_id, $customer_id);

if (!$stmt->execute()) {
    die("Failed to cancel order: " . $stmt->error);
}

if ($stmt->affected_rows === 1) {
    echo "Your order has been cancelled successfully.";
} else {
    echo "The order could not be cancelled. Please try again.";
}

$stmt->close();

?>