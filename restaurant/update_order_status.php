<?php
session_start();
require_once "../config/db.php";
// STEP 1: Check restaurant owner login
if (!isset($_SESSION['user_id'])) {
    die("Please log in to update order status.");
}

$owner_id = $_SESSION['user_id'];


// STEP 2: Find the owner's restaurant
$stmt = $conn->prepare(
    "SELECT id
     FROM restaurants
     WHERE owner_id = ?
     LIMIT 1"
);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("i", $owner_id);
$stmt->execute();

$result = $stmt->get_result();
$restaurant = $result->fetch_assoc();

$stmt->close();

if (!$restaurant) {
    die("No restaurant found for your account.");
}

$restaurant_id = $restaurant['id'];


// STEP 3: Validate order ID
if (!isset($_GET['order_id']) || !filter_var($_GET['order_id'], FILTER_VALIDATE_INT)) {
    die("Invalid order ID.");
}

$order_id = $_GET['order_id'];


// STEP 4: Find the order belonging to this restaurant
$stmt = $conn->prepare(
    "SELECT id, order_status
     FROM orders
     WHERE id = ? AND restaurant_id = ?"
);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("ii", $order_id, $restaurant_id);
$stmt->execute();

$result = $stmt->get_result();
$order = $result->fetch_assoc();

$stmt->close();

if (!$order) {
    die("Order not found or you do not have permission to update it.");
}
// STEP 5: Check the submitted status
if (!isset($_POST['order_status'])) {
    die("Please select an order status.");
}

$new_status = $_POST['order_status'];


// STEP 6: Allow only valid restaurant statuses
$allowed_statuses = ['confirmed', 'preparing', 'ready'];

if (!in_array($new_status, $allowed_statuses, true)) {
    die("Invalid order status selected.");
}


// STEP 7: Check the current order status
if ($order['order_status'] === 'pending') {

    $valid_transition = ($new_status === 'confirmed');

} elseif ($order['order_status'] === 'confirmed') {

    $valid_transition = ($new_status === 'preparing');

} elseif ($order['order_status'] === 'preparing') {

    $valid_transition = ($new_status === 'ready');

} else {

    $valid_transition = false;
}

if (!$valid_transition) {
    die("This order status change is not allowed.");
}


// STEP 8: Update the database
$stmt = $conn->prepare(
    "UPDATE orders
     SET order_status = ?
     WHERE id = ? AND restaurant_id = ?"
);

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param(
    "sii",
    $new_status,
    $order_id,
    $restaurant_id
);

if (!$stmt->execute()) {
    die("Failed to update order status: " . $stmt->error);
}

if ($stmt->affected_rows === 1) {
    echo "Order status updated successfully!";
} else {
    echo "No changes were made to the order.";
}

$stmt->close();

?>