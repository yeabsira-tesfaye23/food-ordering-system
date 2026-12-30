<?php

session_start();

include("../config/database.php");

if (empty($_SESSION['cart'])) {
    die("Your cart is empty.");
}

if (!isset($_POST['payment_method'])) {
    die("Please select a payment method.");
}

$payment_method = $_POST['payment_method'];

if (!in_array($payment_method, ['Cash', 'Online'])) {
    die("Invalid payment method.");
}

mysqli_begin_transaction($con);

try {

    $total = 0;
    
    foreach ($_SESSION['cart'] as $food_id => $quantity) {

        $sql = "SELECT price FROM food_items WHERE food_id = ?";

        $stmt = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($stmt, "i", $food_id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $food = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        if (!$food) {
            throw new Exception("Food not found.");
        }

        $total += $food['price'] * $quantity;
    }

 
    $sql = "INSERT INTO orders (total_amount, payment_method)
            VALUES (?, ?)";

    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "ds", $total, $payment_method);
    mysqli_stmt_execute($stmt);

    $order_id = mysqli_insert_id($con);

    mysqli_stmt_close($stmt);

   
    foreach ($_SESSION['cart'] as $food_id => $quantity) {

        $sql = "SELECT price FROM food_items WHERE food_id = ?";

        $stmt = mysqli_prepare($con, $sql);
        mysqli_stmt_bind_param($stmt, "i", $food_id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $food = mysqli_fetch_assoc($result);

        mysqli_stmt_close($stmt);

        $price = $food['price'];

        $sql = "INSERT INTO order_items
                (order_id, food_id, quantity, price)
                VALUES (?, ?, ?, ?)";

        $stmt = mysqli_prepare($con, $sql);

        mysqli_stmt_bind_param(
            $stmt, "iiid",
            $order_id, $food_id, $quantity, $price
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    mysqli_commit($con);

    unset($_SESSION['cart']);

    echo "<h1>Order Placed Successfully!</h1>";
    echo "<p>Your Order ID: " . $order_id . "</p>";
    echo "<p>Total: " . $total . " ETB</p>";
    echo "<p>Payment: " . htmlspecialchars($payment_method) . "</p>";
    echo "<a href='index.php'>Back to Home</a>";

} catch (Exception $e) {

    mysqli_rollback($con);

    echo "Order failed: " . htmlspecialchars($e->getMessage());
}

?>