<?php

session_start();

include("../config/database.php");

$total = 0;

if (empty($_SESSION['cart'])) {
    die("Your cart is empty. Please add food first.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout</title>
</head>

<body>

<h1>Checkout</h1>

<h2>Order Summary</h2>

<?php

foreach ($_SESSION['cart'] as $food_id => $quantity) {

    $sql = "SELECT * FROM food_items WHERE food_id = ?";

    $stmt = mysqli_prepare($con, $sql);

    mysqli_stmt_bind_param($stmt, "i", $food_id);

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $food = mysqli_fetch_assoc($result);

    if ($food) {

        $subtotal = $food['price'] * $quantity;

        $total += $subtotal;

        echo "<p>" . htmlspecialchars($food['food_name']) . "</p>";

        echo "<p>Quantity: " . $quantity . "</p>";

        echo "<p>Subtotal: " . $subtotal . " ETB</p>";

    }

    mysqli_stmt_close($stmt);
}

echo "<h2>Total: " . $total . " ETB</h2>";

?>

<h2>Select Payment Method</h2>

<form action="place_order.php" method="POST">

    <label>
        <input type="radio" name="payment_method" value="Cash" required>
        Cash
    </label>

    <br><br>

    <label>
        <input type="radio" name="payment_method" value="Online" required>
        Online Payment
    </label>

    <br><br>

    <button type="submit">Place Order</button>

</form>

<br>

<a href="cart.php">Back to Cart</a>

</body>
</html>