<?php 
session_start();
require_once "../config/db.php";
if (!isset($_SESSION['user_id'])) {    die("Please log in before placing an order");
}
$customer_id=$_SESSION['user_id'];

$stmt = $conn->prepare(
    "SELECT id FROM carts WHERE customer_id = ? ORDER BY id DESC LIMIT 1"
);

$stmt->bind_param("i", $customer_id);
$stmt->execute();

$result = $stmt->get_result();
$cart = $result->fetch_assoc();

if (!$cart) {
    die("No shopping cart was found for your account. Please add items to your cart first.");
}
$cart_id = $cart['id'];

$stmt->close();
$stmt = $conn->prepare(
    "SELECT food_item_id, quantity
     FROM cart_items
     WHERE cart_id = ?"
);

$stmt->bind_param("i", $cart_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Your shopping cart is empty. Please browse the menu and add some food items before placing an order.");
}