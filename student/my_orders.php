<?php

include("../config/database.php");

$sql = "SELECT * FROM orders ORDER BY order_date DESC";

$result = mysqli_query($con, $sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders</title>
</head>

<body>

<h1>My Orders</h1>

<?php

if (mysqli_num_rows($result) > 0) {

    while ($order = mysqli_fetch_assoc($result)) {

        echo "<h2>Order #" . $order['order_id'] . "</h2>";

        echo "<p>Total: " . $order['total_amount'] . " ETB</p>";

        echo "<p>Payment: " . htmlspecialchars($order['payment_method']) . "</p>";

        echo "<p>Status: " . htmlspecialchars($order['order_status']) . "</p>";

        echo "<p>Date: " . $order['order_date'] . "</p>";

        echo "<h3>Ordered Foods</h3>";

        $order_id = $order['order_id'];

        $item_sql = "SELECT order_items.*, food_items.food_name
                     FROM order_items
                     JOIN food_items
                     ON order_items.food_id = food_items.food_id
                     WHERE order_items.order_id = ?";

        $stmt = mysqli_prepare($con, $item_sql);

        mysqli_stmt_bind_param($stmt, "i", $order_id);

        mysqli_stmt_execute($stmt);

        $items = mysqli_stmt_get_result($stmt);

        while ($item = mysqli_fetch_assoc($items)) {

            echo "<p>" . htmlspecialchars($item['food_name']);

            echo " - Quantity: " . $item['quantity'] . "</p>";
        }

        mysqli_stmt_close($stmt);

        echo "<hr>";
    }

} else {

    echo "<p>You have not placed any orders yet.</p>";
}

?>

<a href="index.php">Back to Home</a>

</body>
</html>